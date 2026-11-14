<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpAlert extends Model
{
    protected $guarded = [];

    use HasPublicUlid;

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime', 'lat' => 'float', 'lng' => 'float'];
    }

    /** @return BelongsTo<VolunteerProfile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(VolunteerProfile::class, 'volunteer_profile_id');
    }

    /** @return BelongsTo<VolunteerGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(VolunteerGroup::class, 'group_id');
    }
}
