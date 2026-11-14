<?php

namespace App\Notifications\Channels;

use Illuminate\Support\Facades\Log;

/**
 * Canal SMS : non prévu en V1. Cette classe vide permet de brancher un
 * fournisseur plus tard sans toucher au reste du code.
 */
class SmsChannel
{
    public function sendText(string $phone, string $message): void
    {
        Log::info('SMS non envoyé (canal non configuré en V1)', ['phone' => $phone]);
    }
}
