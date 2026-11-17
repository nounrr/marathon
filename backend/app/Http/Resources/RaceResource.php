<?php

namespace App\Http\Resources;

use App\Models\Race;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Race
 */
class RaceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $price = $this->currentPrice();
        $remaining = $this->remainingPlaces();

        return [
            'id' => $this->ulid,
            'name' => $this->name,
            'slug' => $this->slug,
            'distance_m' => $this->distance_m,
            'starts_at' => $this->starts_at->toIso8601String(),
            'min_age' => $this->min_age,
            'max_age' => $this->max_age,
            'is_kids' => $this->is_kids,
            // Photo choisie par l'admin ; sans elle, l'app affiche une photo par défaut.
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'capacity' => $this->capacity,
            'remaining' => $remaining,
            'is_full' => $remaining === 0,
            'registration_open' => $this->isRegistrationOpen() && $price !== null,
            'registration_opens_at' => $this->registration_opens_at->toIso8601String(),
            'registration_closes_at' => $this->registration_closes_at->toIso8601String(),
            'price' => $price ? [
                'label' => $price->label,
                'amount_cents' => $price->amount_cents,
                'ends_at' => $price->ends_at->toIso8601String(),
            ] : null,
            'currency' => config('deuxmers.currency'),
            'options' => collect($this->options ?? [])->map(fn (array $option) => [
                'key' => $option['key'],
                'name' => $option['name'][app()->getLocale()] ?? $option['name']['fr'] ?? $option['key'],
                'price_cents' => (int) $option['price_cents'],
            ])->values(),
            'requires_certificate' => $this->requires_certificate,
            'transfer_fee_cents' => $this->transfer_fee_cents,
            'transfer_deadline_at' => $this->transfer_deadline_at?->toIso8601String(),
        ];
    }
}
