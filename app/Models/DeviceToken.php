<?php

namespace App\Models;

use App\Casts\UtcInstant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceToken extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'token', 'platform', 'device_name', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'last_seen_at' => UtcInstant::class,
            'created_at' => UtcInstant::class,
            'updated_at' => UtcInstant::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
