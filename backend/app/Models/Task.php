<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Tâche d'un groupe de bénévoles : pour tout le groupe (aucun assigné) ou pour certains membres.
 *
 * @property int $id
 * @property string $ulid
 * @property int $group_id
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property string $priority
 * @property string $status
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Task extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** @return BelongsTo<VolunteerGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(VolunteerGroup::class, 'group_id');
    }

    /** @return BelongsToMany<VolunteerProfile, $this, TaskAssignment, 'assignment'> */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(VolunteerProfile::class, 'task_assignees', 'task_id', 'volunteer_profile_id')->using(TaskAssignment::class)->as('assignment')->withPivot('done_at');
    }

    /**
     * Comptes concernés par la tâche : les assignés, sinon tout le groupe.
     *
     * @return list<int>
     */
    public function concernedUserIds(): array
    {
        $profiles = $this->assignees()->exists() ? $this->assignees() : $this->group->members();

        return $profiles->pluck('volunteer_profiles.user_id')->all();
    }
}
