<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Events\MessageDeleted;
use App\Events\MessagePinned;
use App\Events\MessageSent;
use App\Http\Resources\MessageResource;
use App\Models\BannedWord;
use App\Models\ChatChannel;
use App\Models\Message;
use App\Models\Registration;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * Chat par salons. Le type du salon décide qui peut le lire ; les droits sont
 * toujours calculés côté serveur à partir des inscriptions et des groupes.
 */
class ChatService
{
    public const PAGE_SIZE = 30;

    /** @var array<int, array{races: list<int>, parent: bool, volunteer: bool, groups: list<int>, leads: list<int>}> */
    private array $contexts = [];

    public function __construct(private readonly Notifier $notifier) {}

    /**
     * Salons créés automatiquement (parents, bénévoles).
     */
    public function ensureSystemChannels(): void
    {
        ChatChannel::firstOrCreate(['type' => 'parents'], ['name' => ['fr' => 'Parents', 'en' => 'Parents', 'es' => 'Padres', 'ar' => 'الآباء', 'ary' => 'الوالدين']]);
        ChatChannel::firstOrCreate(['type' => 'volunteers'], ['name' => ['fr' => 'Bénévoles', 'en' => 'Volunteers', 'es' => 'Voluntarios', 'ar' => 'المتطوعون', 'ary' => 'المتطوعين']]);
    }

    /**
     * @return array{races: list<int>, parent: bool, volunteer: bool, groups: list<int>, leads: list<int>}
     */
    private function context(User $user): array
    {
        return $this->contexts[$user->id] ??= (function () use ($user) {
            $registrations = Registration::where('user_id', $user->id)
                ->whereIn('status', [RegistrationStatus::Paid, RegistrationStatus::Confirmed])
                ->with('participant:id,is_self')->get(['race_id', 'participant_id']);
            $profiles = VolunteerProfile::where('user_id', $user->id)->whereIn('status', ['approved', 'assigned'])->with('groups')->get();
            $groups = $profiles->flatMap->groups;

            return [
                'races' => $registrations->pluck('race_id')->unique()->values()->all(),
                'parent' => $registrations->contains(fn ($registration) => ! $registration->participant?->is_self),
                'volunteer' => $profiles->isNotEmpty(),
                'groups' => $groups->pluck('id')->all(),
                'leads' => $groups->where('membership.role', 'lead')->pluck('id')->all(),
            ];
        })();
    }

    public function canRead(User $user, ChatChannel $channel): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $context = $this->context($user);

        return match ($channel->type) {
            'public', 'announcement' => true,
            'race' => in_array($channel->race_id, $context['races'], true),
            'parents' => $context['parent'],
            'volunteers' => $context['volunteer'],
            'group' => in_array($channel->group_id, $context['groups'], true),
            default => false,
        };
    }

    public function canWrite(User $user, ChatChannel $channel): bool
    {
        if (! $this->canRead($user, $channel) || $channel->is_archived || $user->isChatMuted()) {
            return false;
        }
        if ($channel->type === 'announcement') {
            return $user->isAdmin();
        }

        $blockedUntil = $channel->memberships()->where('user_id', $user->id)->value('blocked_until');

        return $blockedUntil === null || now()->gte($blockedUntil);
    }

    /**
     * Modération, épinglage, message urgent, sondage : admins, et responsable dans son groupe.
     */
    public function canModerate(User $user, ChatChannel $channel): bool
    {
        return $user->isAdmin()
            || ($channel->type === 'group' && in_array($channel->group_id, $this->context($user)['leads'], true));
    }

    /**
     * @return Collection<int, ChatChannel>
     */
    public function channelsFor(User $user): Collection
    {
        $this->ensureSystemChannels();

        return ChatChannel::with('group')->orderBy('id')->get()
            ->filter(fn (ChatChannel $channel) => $this->canRead($user, $channel))
            ->values();
    }

    public function unreadCount(User $user, ChatChannel $channel): int
    {
        $lastRead = (int) $channel->memberships()->where('user_id', $user->id)->value('last_read_message_id');

        return $channel->messages()->where('id', '>', $lastRead)->whereNull('deleted_at')
            ->where('user_id', '!=', $user->id)->count();
    }

    /**
     * Comptes qui reçoivent les notifications d'un salon de groupe.
     *
     * @return list<int>
     */
    public function groupAudienceIds(ChatChannel $channel): array
    {
        return $channel->group ? $channel->group->members()->pluck('volunteer_profiles.user_id')->all() : [];
    }

    /**
     * Filtre de mots interdits (liste modifiable par l'admin, en 5 langues).
     */
    public function filter(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        foreach (BannedWord::pluck('word') as $word) {
            $text = preg_replace('/'.preg_quote($word, '/').'/iu', str_repeat('*', mb_strlen($word)), $text) ?? $text;
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function send(ChatChannel $channel, User $user, array $data, ?UploadedFile $file = null): Message
    {
        $type = $data['type'] ?? 'text';
        $meta = null;

        if ($type === 'poll') {
            $meta = ['options' => array_map(fn ($option) => $this->filter($option), array_values($data['options']))];
        } elseif ($type === 'audio') {
            $meta = ['duration' => (int) ($data['duration'] ?? 0)];
        }

        $message = $channel->messages()->create([
            'user_id' => $user->id,
            'body' => $this->filter($data['body'] ?? null),
            'type' => $type,
            'attachment_path' => $file?->store('chat/'.$channel->ulid, 'local'),
            'meta' => $meta,
            'reply_to_id' => isset($data['reply_to_id'])
                ? $channel->messages()->where('ulid', $data['reply_to_id'])->value('id')
                : null,
            'is_urgent' => (bool) ($data['is_urgent'] ?? false),
        ]);

        $channel->membershipFor($user)->update(['last_read_message_id' => $message->id]);
        $message->load('user', 'replyTo.user', 'channel');
        MessageSent::dispatch($channel->ulid, (new MessageResource($message))->resolve());

        $this->notifyGroup($channel, $message, $user);

        return $message;
    }

    /**
     * Un message urgent arrive en notification prioritaire même si le salon est en sourdine.
     */
    private function notifyGroup(ChatChannel $channel, Message $message, User $sender): void
    {
        if ($channel->type !== 'group') {
            return;
        }

        $audience = array_values(array_diff($this->groupAudienceIds($channel), [$sender->id]));
        $params = ['name' => $sender->name, 'group' => $channel->group->name, 'text' => str($message->body ?? '')->limit(120)->toString()];
        $data = ['channel_id' => $channel->ulid, 'message_id' => $message->ulid];

        if ($message->is_urgent) {
            $this->notifier->push($audience, 'chat_urgent', $params, $data, 'urgent');

            return;
        }

        $muted = $channel->memberships()->where('muted_until', '>', now())->pluck('user_id')->all();
        $this->notifier->push(array_values(array_diff($audience, $muted)), 'chat_message', $params, $data, 'chat');
    }

    public function togglePin(Message $message): Message
    {
        $pinned = ! $message->is_pinned;

        // Un seul message épinglé par salon, affiché en haut.
        $message->channel->messages()->where('is_pinned', true)->update(['is_pinned' => false]);
        $message->update(['is_pinned' => $pinned]);

        MessagePinned::dispatch($message->channel->ulid, ['id' => $message->ulid, 'is_pinned' => $pinned]);

        return $message;
    }

    public function delete(Message $message, User $by): void
    {
        $message->update(['deleted_at' => now(), 'deleted_by' => $by->id, 'is_pinned' => false]);
        $message->reports()->where('status', 'open')->update(['status' => 'resolved']);

        MessageDeleted::dispatch($message->channel->ulid, ['id' => $message->ulid]);

        if ($by->id !== $message->user_id) {
            activity('chat')->causedBy($by)->performedOn($message)->event('deleted')
                ->withProperties(['channel' => $message->channel->ulid, 'author' => $message->user_id])
                ->log('Message supprimé par la modération');
        }
    }
}
