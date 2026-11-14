<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Jetons des QR codes (dossard, pointage bénévole) : chiffrés et signés par le
 * serveur, avec expiration. Aucun identifiant n'est lisible dans le QR code.
 */
class QrTokenService
{
    public function make(string $type, string $ulid): string
    {
        return Crypt::encryptString(json_encode([
            't' => $type,
            'i' => $ulid,
            'e' => now()->addDays(config('deuxmers.qr_ttl_days'))->timestamp,
        ]));
    }

    /**
     * Renvoie l'ULID contenu dans le jeton, ou null s'il est faux, expiré ou d'un autre type.
     */
    public function read(string $token, string $type): ?string
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($payload) || ($payload['t'] ?? null) !== $type || ($payload['e'] ?? 0) < now()->timestamp) {
            return null;
        }

        return $payload['i'] ?? null;
    }
}
