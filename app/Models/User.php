<?php

namespace App\Models;

use App\Casts\UtcInstant;

use App\Support\WallClock;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'timezone', 'locale',
        'role', 'status', 'plan', 'plan_expires_at', 'last_active_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => UtcInstant::class,
            'password' => 'hashed',
            'plan_expires_at' => UtcInstant::class,
            'last_active_at' => UtcInstant::class,
            'created_at' => UtcInstant::class,
            'updated_at' => UtcInstant::class,
        ];
    }

    public function timeBlocks(): HasMany
    {
        return $this->hasMany(TimeBlock::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function timezoneName(): string
    {
        return WallClock::safeTimezone($this->timezone);
    }

    public function localNow(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezoneName());
    }

    public function localToday(): string
    {
        return $this->localNow()->format('Y-m-d');
    }

    public function markActive(): void
    {
        $this->forceFill(['last_active_at' => now()])->saveQuietly();
    }
}
