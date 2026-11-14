<?php

namespace App\Services;

use App\Mail\AppMail;
use App\Models\OtpCode;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Codes à 6 chiffres pour vérifier un email ou un téléphone et pour le mot de passe oublié.
 */
class OtpService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function send(string $identifier, string $channel, string $purpose, string $locale): void
    {
        $code = (string) random_int(100000, 999999);

        OtpCode::where(compact('identifier', 'purpose'))->whereNull('consumed_at')->delete();

        OtpCode::create([
            'identifier' => $identifier,
            'channel' => $channel,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        if ($channel === 'email') {
            Mail::to($identifier)->locale($locale)->queue(new AppMail('otp', [
                'code' => $code,
                'minutes' => self::TTL_MINUTES,
            ]));

            return;
        }

        app(SmsChannel::class)->sendText($identifier, __('mail.otp.line', [
            'code' => $code,
            'minutes' => self::TTL_MINUTES,
        ], $locale));
    }

    public function verify(string $identifier, string $purpose, string $code): bool
    {
        $otp = OtpCode::where(compact('identifier', 'purpose'))
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->update(['consumed_at' => now()]);

        return true;
    }
}
