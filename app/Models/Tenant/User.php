<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $connection = 'tenant';

    protected $keyType = 'string';
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'password',
        'role',
        'totp_secret',
        'totp_enabled',
        'failed_login_attempts',
        'locked_until',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'totp_enabled' => 'boolean',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_user_id');
    }

    /* ---------------------------------------------------------
     * RBAC Permission Matrix & Helper Gates
     * --------------------------------------------------------- */

    public function hasRole(string|array $roles): bool
    {
        if (is_string($roles)) {
            $roles = [$roles];
        }

        return in_array($this->role, $roles, true);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['owner', 'admin'], true);
    }

    public function isManager(): bool
    {
        return in_array($this->role, ['owner', 'admin', 'manager'], true);
    }

    public function isMember(): bool
    {
        return in_array($this->role, ['owner', 'admin', 'manager', 'member'], true);
    }

    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    public function canManageBilling(): bool
    {
        return $this->isOwner();
    }

    public function canViewAuditLogs(): bool
    {
        return $this->isAdmin();
    }

    public function canDeleteLeads(): bool
    {
        return $this->isManager();
    }

    /* ---------------------------------------------------------
     * Account Lockout Security Guard
     * --------------------------------------------------------- */

    public function isLocked(): bool
    {
        if ($this->locked_until && Carbon::now()->lt($this->locked_until)) {
            return true;
        }

        // If lock period has expired, reset
        if ($this->locked_until && Carbon::now()->gte($this->locked_until)) {
            $this->update([
                'locked_until' => null,
                'failed_login_attempts' => 0,
            ]);
        }

        return false;
    }

    public function recordFailedLogin(): int
    {
        $attempts = $this->failed_login_attempts + 1;
        $lockedUntil = null;

        // Lock after 5 consecutive failed attempts for 15 minutes
        if ($attempts >= 5) {
            $lockedUntil = Carbon::now()->addMinutes(15);
        }

        $this->update([
            'failed_login_attempts' => $attempts,
            'locked_until' => $lockedUntil,
        ]);

        return $attempts;
    }

    public function resetFailedLogins(): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => Carbon::now(),
        ]);
    }
}
