<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerCertificate extends Model
{
    protected $guarded = [];

    use HasPublicUlid;

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'hours' => 'float'];
    }

    /** @return BelongsTo<VolunteerProfile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(VolunteerProfile::class, 'volunteer_profile_id');
    }
}
