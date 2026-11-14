<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Carbon\CarbonInterface;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * La personne qui court : le titulaire du compte (is_self) ou l'un de ses enfants.
 */
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, HasPublicUlid, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'emergency_contact' => 'array',
            'is_self' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function ageOn(CarbonInterface $date): ?int
    {
        return $this->birth_date?->diffInYears($date) !== null
            ? (int) floor($this->birth_date->diffInYears($date))
            : null;
    }
}
