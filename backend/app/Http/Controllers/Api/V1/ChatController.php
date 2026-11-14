<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Models\ChatChannel;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    /**
     * Salons accessibles, avec le nombre de messages non lus.
     */
    public function channels(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => $this->chat->channelsFor($user)->map(function (ChatChannel $channel) use ($user) {
            $membership = $channel->memberships()->where('user_id', $user->id)->first();
            $pinned = $channel->messages()->where('is_pinned', true)->whereNull('deleted_at')->with('user', 'replyTo.user', 'channel')->first();

            return [
                'id' => $channel->ulid,
                'type' => $channel->type,
                'name' => $channel->name,
                'group_id' => $channel->group?->ulid,
                'color' => $channel->group?->color,
                'is_archived' => $channel->is_archived,
                'unread_count' => $this->chat->unreadCount($user, $channel),
                'muted' => $membership?->muted_until !== null && $membership->muted_until > now(),
                'can_write' => $this->chat->canWrite($user, $channel),
                'can_moderate' => $this->chat->canModerate($user, $channel),
                'pinned_message' => $pinned ? new MessageResource($pinned) : null,
            ];
        })]);
    }

    /**
     * Messages d'un salon : 30 par page, du plus récent au plus ancien (pagination par curseur).
     */
    public function messages(Request $request, ChatChannel $channel): JsonResponse
    {
        abort_unless($this->chat->canRead($request->user(), $channel), 403);
        $data = $request->validate(['before' => ['nullable', 'string']]);

        $beforeId = isset($data['before']) ? $channel->messages()->where('ulid', $data['before'])->value('id') : null;
        $messages = $channel->messages()
            ->when($beforeId, fn ($query, $id) => $query->where('id', '<', $id))
            ->with('user', 'replyTo.user', 'channel')
            ->orderByDesc('id')->limit(ChatService::PAGE_SIZE + 1)->get();

        $hasMore = $messages->count() > ChatService::PAGE_SIZE;
        $page = $messages->take(ChatService::PAGE_SIZE);

        return response()->json([
            'data' => MessageResource::collection($page),
            'next_cursor' => $hasMore ? $page->last()->ulid : null,
        ]);
    }

    /**
     * Envoyer un message : texte, photo (5 Mo), message vocal (60 secondes) ou sondage (2 à 4 réponses).
     */
    public function send(Request $request, ChatChannel $channel): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->chat->canRead($user, $channel), 403);
        abort_unless($this->chat->canWrite($user, $channel), 403, __('chat.cannot_write'));

        $data = $request->validate([
            'type' => ['sometimes', Rule::in(['text', 'image', 'audio', 'poll'])],
            'body' => ['nullable', 'string', 'max:2000', 'required_if:type,text', 'required_if:type,poll', 'required_without:type'],
            'attachment' => ['required_if:type,image', 'required_if:type,audio', 'file', 'max:5120'],
            'duration' => ['nullable', 'integer', 'min:1', 'max:60', 'required_if:type,audio'],
            'options' => ['required_if:type,poll', 'array', 'min:2', 'max:4'],
            'options.*' => ['string', 'max:120'],
            'reply_to_id' => ['nullable', 'string'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);
        $type = $data['type'] ?? 'text';

        if ($type === 'image') {
            $request->validate(['attachment' => ['mimes:jpg,jpeg,png']]);
        } elseif ($type === 'audio') {
            $request->validate(['attachment' => ['mimes:m4a,mp4,aac', 'mimetypes:audio/mp4,audio/x-m4a,audio/aac,video/mp4,audio/m4a']]);
        }

        $restricted = $type === 'poll' || ! empty($data['is_urgent']);
        if ($restricted && ! $this->chat->canModerate($user, $channel)) {
            abort(403);
        }
        if (! empty($data['is_urgent']) && $channel->type !== 'group') {
            throw ValidationException::withMessages(['is_urgent' => [__('chat.urgent_group_only')]]);
        }

        $message = $this->chat->send($channel, $user, $data, in_array($type, ['image', 'audio'], true) ? $request->file('attachment') : null);

        return (new MessageResource($message))->response()->setStatusCode(201);
    }

    /**
     * Marquer le salon comme lu (dernier message lu).
     */
    public function read(Request $request, ChatChannel $channel): JsonResponse
    {
        abort_unless($this->chat->canRead($request->user(), $channel), 403);

        $channel->membershipFor($request->user())->update(['last_read_message_id' => $channel->messages()->max('id')]);

        return response()->json(status: 204);
    }

    /**
     * Mettre le salon en sourdine pour soi (les messages urgents passent quand même).
     */
    public function mute(Request $request, ChatChannel $channel): JsonResponse
    {
        abort_unless($this->chat->canRead($request->user(), $channel), 403);
        $data = $request->validate(['hours' => ['required', 'integer', 'min:0', 'max:8760']]);

        $channel->membershipFor($request->user())->update(['muted_until' => $data['hours'] > 0 ? now()->addHours($data['hours']) : null]);

        return response()->json(status: 204);
    }

    /**
     * Modération : empêcher un utilisateur d'écrire dans ce salon pendant une durée donnée.
     */
    public function blockUser(Request $request, ChatChannel $channel): JsonResponse
    {
        abort_unless($this->chat->canModerate($request->user(), $channel), 403);
        $data = $request->validate([
            'user_id' => ['required', 'string', Rule::exists('users', 'ulid')],
            'minutes' => ['required', 'integer', 'min:0', 'max:43200'],
        ]);

        $target = User::where('ulid', $data['user_id'])->firstOrFail();
        abort_if($target->isAdmin(), 403);
        $channel->membershipFor($target)->update(['blocked_until' => $data['minutes'] > 0 ? now()->addMinutes($data['minutes']) : null]);

        activity('chat')->causedBy($request->user())->performedOn($target)->event('muted')
            ->withProperties(['channel' => $channel->ulid, 'minutes' => $data['minutes']])->log('Utilisateur mis en sourdine');

        return response()->json(status: 204);
    }

    public function pin(Request $request, Message $message): JsonResponse
    {
        abort_unless($this->chat->canModerate($request->user(), $message->channel), 403);
        abort_if($message->isDeleted(), 404);

        return response()->json(['data' => new MessageResource($this->chat->togglePin($message)->load('user', 'replyTo.user', 'channel'))]);
    }

    public function report(Request $request, Message $message): JsonResponse
    {
        abort_unless($this->chat->canRead($request->user(), $message->channel), 403);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $message->reports()->firstOrCreate(['reported_by' => $request->user()->id], ['reason' => $data['reason'] ?? null]);

        return response()->json(status: 204);
    }

    public function vote(Request $request, Message $message): JsonResponse
    {
        abort_unless($this->chat->canRead($request->user(), $message->channel), 403);
        abort_unless($message->type === 'poll' && ! $message->isDeleted(), 404);
        $data = $request->validate(['option_index' => ['required', 'integer', 'min:0', 'max:'.(count($message->meta['options'] ?? []) - 1)]]);

        $message->votes()->updateOrCreate(['user_id' => $request->user()->id], ['option_index' => $data['option_index']]);

        return response()->json(['data' => new MessageResource($message->load('user', 'replyTo.user', 'channel'))]);
    }

    public function destroy(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        abort_unless($message->user_id === $user->id || $this->chat->canModerate($user, $message->channel), 403);

        $this->chat->delete($message, $user);

        return response()->json(status: 204);
    }
}
