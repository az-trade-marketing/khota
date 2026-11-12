<?php

namespace App\Models;

use App\Support\GroupContext;
use App\Support\Protection;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    use HasPushSubscriptions; // UPDATE-03 W5 reminders
    use HasRoles {
        hasRole as protected spatieHasRole;
    }

    public const ROLE_LABELS = [
        'owner' => 'مالك النظام',
        'admin' => 'إدارة الدار',
        'supervisor' => 'مشرف',
        'teacher' => 'محفظ',
        'parent' => 'ولي أمر',
    ];

    protected $fillable = [
        'name', 'email', 'mobile', 'password', 'is_active', 'must_change_password',
        'password_changed_at', 'failed_logins', 'locked_until', 'last_login_at', 'prefs', 'totp_secret',
    ];

    protected $hidden = ['password', 'remember_token', 'totp_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'prefs' => 'array',
            'protected' => 'boolean',
            'temp_password_expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new Scopes\GroupScope);
        static::saving(fn ($m) => Protection::assertWritable($m, 'save'));
        static::deleting(fn ($m) => Protection::assertWritable($m, 'delete'));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'email', 'mobile', 'is_active'])->logOnlyDirty()->useLogName('users');
    }

    /**
     * UPDATE-02 W2: roles are per group (permission teams). «owner» is platform-level (team 0) and is answered for
     * every active group, so every existing hasRole('owner') / role:owner|… check keeps working.
     */
    public function hasRole($roles, ?string $guard = null): bool
    {
        $list = collect(is_array($roles) ? $roles : [$roles])->flatten()
            ->flatMap(fn ($r) => is_string($r) ? explode('|', $r) : [])->all();
        if (in_array('owner', $list, true) && GroupContext::isOwner($this)) {
            return true;
        }

        return $this->spatieHasRole($roles, $guard);
    }

    public function isOwner(): bool
    {
        return GroupContext::isOwner($this);
    }

    public function isStaffWide(): bool
    {
        return $this->hasAnyRole(['owner', 'admin', 'supervisor']);
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['owner', 'admin']);
    }

    public function halaqat(): HasMany
    {
        return $this->hasMany(Halaqa::class, 'teacher_id');
    }

    public function guardianOf(): BelongsToMany
    {
        return $this->belongsToMany(Child::class, 'guardians', 'user_id', 'child_id')
            ->withPivot(['relation', 'is_primary', 'family_teacher'])->withTimestamps();
    }

    public function pref(string $key, mixed $default = null): mixed
    {
        return ($this->prefs ?? [])[$key] ?? $default;
    }

    public function setPref(string $key, mixed $value): void
    {
        $p = $this->prefs ?? [];
        $p[$key] = $value;
        $this->forceFill(['prefs' => $p])->saveQuietly();
    }

    public function roleLabel(): string
    {
        return collect($this->getRoleNames())->map(fn ($r) => self::ROLE_LABELS[$r] ?? $r)->implode(' · ');
    }
}
