<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\HasPublicUlid;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'password', 'locale', 'country', 'avatar', 'notification_prefs', 'is_active', 'terms_accepted_at'])]
#[Hidden(['password', 'remember_token'])]
/**
 * Colonnes de la table `users` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $phone
 * @property Carbon|null $phone_verified_at
 * @property string $password
 * @property string $locale
 * @property string|null $country
 * @property string|null $avatar
 * @property array<array-key, mixed>|null $notification_prefs
 * @property bool $is_active
 * @property Carbon|null $terms_accepted_at
 * @property Carbon|null $chat_muted_until
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasPublicUlid, HasRoles, Notifiable, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'locale' => 'fr',
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_prefs' => 'array',
            'is_active' => 'boolean',
            'terms_accepted_at' => 'datetime',
            'chat_muted_until' => 'datetime',
        ];
    }

    /**
     * Le panneau /admin est réservé aux rôles super admin et admin.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->hasAnyRole(Role::panelRoles());
    }

    /**
     * Langue utilisée pour les emails et notifications envoyés à ce compte.
     */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('deuxmers.default_locale');
    }

    /**
     * Réglages de notifications. Les annonces urgentes ne se désactivent pas.
     *
     * @return array{marketing: bool, chat: bool, reminders: bool}
     */
    public function notificationPrefs(): array
    {
        return array_merge(
            ['marketing' => true, 'chat' => true, 'reminders' => true],
            array_map('boolval', $this->notification_prefs ?? []),
        );
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(Role::panelRoles());
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /** @return HasMany<VolunteerProfile, $this> */
    public function volunteerProfiles(): HasMany
    {
        return $this->hasMany(VolunteerProfile::class);
    }

    public function isChatMuted(): bool
    {
        return $this->chat_muted_until !== null && $this->chat_muted_until > now();
    }

    /** @return HasMany<DeviceToken, $this> */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
