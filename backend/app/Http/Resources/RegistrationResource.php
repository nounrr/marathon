<?php

namespace App\Http\Resources;

use App\Models\Registration;
use App\Services\QrTokenService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * @mixin Registration
 */
class RegistrationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $certificate = $this->certificate;

        return [
            'id' => $this->ulid,
            'status' => $this->status->value,
            'order_id' => $this->order->ulid,
            'race' => [
                'id' => $this->race->ulid,
                'name' => $this->race->name,
                'distance_m' => $this->race->distance_m,
                'starts_at' => $this->race->starts_at->toIso8601String(),
                'is_kids' => $this->race->is_kids,
                'requires_certificate' => $this->race->requires_certificate,
            ],
            'participant' => new ParticipantResource($this->participant),
            'price_cents' => $this->price_cents,
            'bib_number' => $this->bib_number,
            'start_wave' => $this->start_wave,
            'target_time' => $this->target_time,
            'tshirt_size' => $this->tshirt_size,
            'options' => $this->options ?? [],
            'kit_collected' => $this->kit_collected_at !== null,
            'certificate' => $certificate ? [
                'status' => $certificate->status->value,
                'reject_reason' => $certificate->reject_reason,
                'url' => $certificate->file_path ? URL::temporarySignedRoute(
                    'files.certificate',
                    now()->addMinutes(config('deuxmers.signed_url_minutes')),
                    ['certificate' => $certificate->ulid],
                ) : null,
            ] : null,
            // Jeton signé du QR code du dossard, seulement pour une inscription payée.
            'qr_token' => $this->isActive() ? app(QrTokenService::class)->make('bib', $this->ulid) : null,
            'can_transfer' => $this->canBeTransferred(),
        ];
    }
}
