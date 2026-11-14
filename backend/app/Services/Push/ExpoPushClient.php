<?php

namespace App\Services\Push;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Envoi de notifications par Expo Push. Les jetons refusés par Expo
 * (appareil désinstallé) sont supprimés automatiquement.
 */
class ExpoPushClient
{
    public const BATCH_SIZE = 100;

    /**
     * @param  list<array<string, mixed>>  $messages
     * @return int nombre de notifications acceptées par Expo
     */
    public function send(array $messages): int
    {
        $accepted = 0;

        foreach (array_chunk($messages, self::BATCH_SIZE) as $batch) {
            $response = Http::acceptJson()->timeout(15)->post('https://exp.host/--/api/v2/push/send', $batch);

            if ($response->failed()) {
                Log::warning('Expo Push a refusé un lot', ['status' => $response->status()]);

                continue;
            }

            foreach ($response->json('data', []) as $index => $ticket) {
                if (($ticket['status'] ?? null) === 'ok') {
                    $accepted++;
                } elseif (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered') {
                    DeviceToken::where('token', $batch[$index]['to'])->delete();
                }
            }
        }

        return $accepted;
    }
}
