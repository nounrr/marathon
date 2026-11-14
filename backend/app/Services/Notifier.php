<?php

namespace App\Services;

use App\Jobs\SendPushJob;
use App\Mail\AppMail;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Point d'entrée unique pour prévenir un compte : notification push et, si demandé, email.
 */
class Notifier
{
    /**
     * @param  User|iterable<User>|list<int>  $users
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $data
     */
    public function push(User|iterable $users, string $key, array $params = [], array $data = [], string $category = 'system'): void
    {
        $ids = Collection::wrap($users instanceof User ? [$users] : $users)
            ->map(fn ($user) => $user instanceof User ? $user->id : (int) $user)
            ->unique()->values()->all();

        foreach (array_chunk($ids, 500) as $chunk) {
            SendPushJob::dispatch($chunk, ['key' => $key, 'params' => $params], $data + ['type' => $key], $category);
        }
    }

    /**
     * @param  array<string, string|int>  $params
     * @param  array{disk: string, path: string, name: string}|null  $file
     */
    public function mail(User $user, string $type, array $params = [], ?array $file = null): void
    {
        if (str_ends_with($user->email, '@anonymized.invalid')) {
            return;
        }

        Mail::to($user->email)->locale($user->preferredLocale())->queue(new AppMail($type, $params, $file));
    }
}
