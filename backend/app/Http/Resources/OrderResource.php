<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'kind' => $this->kind,
            'status' => $this->status->value,
            'total_cents' => $this->total_cents,
            'discount_cents' => $this->discount_cents,
            'currency' => config('deuxmers.currency'),
            'promo_code' => $this->promoCode?->code,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'has_receipt' => $this->receipt_path !== null,
            'registrations' => RegistrationResource::collection($this->registrations),
        ];
    }
}
