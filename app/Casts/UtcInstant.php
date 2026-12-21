<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Every instant in this application is stored in UTC, and the app timezone is
 * Africa/Cairo for display. Without this cast, Eloquent would read a stored UTC
 * value back as if it were Cairo wall clock and shift every comparison by two
 * hours. Reading and writing explicitly in UTC is the one boundary that keeps
 * that from happening.
 *
 * @implements CastsAttributes<CarbonImmutable, CarbonImmutable>
 */
class UtcInstant implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value, 'UTC');
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $instant = $value instanceof \DateTimeInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse((string) $value);

        return $instant->utc()->format('Y-m-d H:i:s');
    }
}
