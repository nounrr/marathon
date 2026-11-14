<?php

namespace App\Jobs;

use App\Events\UserNotified;
use App\Models\User;
use App\Services\PostService;
use App\Services\Push\ExpoPushClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Envoie une notification push à des comptes, chacun dans sa langue,
 * par lots de 100 jetons Expo.
 */
class SendPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Catégories que l'utilisateur peut couper dans ses réglages. */
    public const OPTIONAL_CATEGORIES = ['marketing', 'chat', 'reminders'];

    /**
     * @param  list<int>  $userIds
     * @param  array{key?: string, params?: array<string, mixed>, titles?: array<string, string>, bodies?: array<string, string>}  $content
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public array $userIds,
        public array $content,
        public array $data = [],
        public string $category = 'system',
        public ?int $postId = null,
    ) {}

    public function handle(ExpoPushClient $client): void
    {
        $messages = [];
        $delivered = [];

        User::with('deviceTokens')->whereIn('id', $this->userIds)->where('is_active', true)->get()
            ->each(function (User $user) use (&$messages, &$delivered) {
                if (in_array($this->category, self::OPTIONAL_CATEGORIES, true) && ! $user->notificationPrefs()[$this->category]) {
                    return;
                }

                [$title, $body] = $this->textFor($user->preferredLocale());
                UserNotified::dispatch($user->ulid, $title, $body, $this->data);

                foreach ($user->deviceTokens as $device) {
                    $messages[] = [
                        'to' => $device->token,
                        'title' => $title,
                        'body' => $body,
                        'data' => $this->data,
                        'sound' => 'default',
                        'priority' => $this->category === 'urgent' ? 'high' : 'default',
                        'channelId' => $this->category === 'urgent' ? 'urgent' : 'default',
                    ];
                    $delivered[$user->id] = true;
                }
            });

        if ($messages !== []) {
            $client->send($messages);
        }

        if ($this->postId !== null && $delivered !== []) {
            app(PostService::class)->recordDelivered($this->postId, array_keys($delivered));
        }
    }

    /**
     * @return array{string, string}
     */
    private function textFor(string $locale): array
    {
        if (isset($this->content['key'])) {
            $params = $this->content['params'] ?? [];

            return [
                __("push.{$this->content['key']}.title", $params, $locale),
                __("push.{$this->content['key']}.body", $params, $locale),
            ];
        }

        $fallback = config('deuxmers.default_locale');

        return [
            (string) ($this->content['titles'][$locale] ?? $this->content['titles'][$fallback] ?? ''),
            (string) ($this->content['bodies'][$locale] ?? $this->content['bodies'][$fallback] ?? ''),
        ];
    }
}
