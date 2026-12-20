<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;

/**
 * All storage is UTC; all input and output is wall-clock time in the user's zone.
 * Everything that crosses that border goes through here so there is one place to
 * get it wrong instead of five.
 */
class WallClock
{
    public const DEFAULT_TIMEZONE = 'Africa/Cairo';

    public static function normalizeTime(?string $time): string
    {
        $time = trim((string) $time);

        if ($time === '') {
            return '00:00:00';
        }

        if (preg_match('/^\d{1,2}:\d{2}$/', $time)) {
            $time .= ':00';
        }

        [$h, $m, $s] = array_pad(explode(':', $time), 3, '00');

        return sprintf('%02d:%02d:%02d', (int) $h, (int) $m, (int) $s);
    }

    /** A wall-clock moment in $timezone, returned as the equivalent UTC instant. */
    public static function toUtc(string $date, string $time, ?string $timezone = null): CarbonImmutable
    {
        $timezone = self::safeTimezone($timezone);
        $local = new DateTimeImmutable($date.' '.self::normalizeTime($time), new DateTimeZone($timezone));

        return CarbonImmutable::instance($local)->utc();
    }

    /** The UTC instant rendered as wall-clock time in $timezone. */
    public static function fromUtc(\DateTimeInterface $utc, ?string $timezone = null): CarbonImmutable
    {
        return CarbonImmutable::instance($utc)->setTimezone(self::safeTimezone($timezone));
    }

    public static function safeTimezone(?string $timezone): string
    {
        $timezone = (string) $timezone;

        if ($timezone === '' || ! in_array($timezone, timezone_identifiers_list(), true)) {
            return self::DEFAULT_TIMEZONE;
        }

        return $timezone;
    }

    public static function todayIn(?string $timezone = null): string
    {
        return CarbonImmutable::now(self::safeTimezone($timezone))->format('Y-m-d');
    }

    /** "15:30" style output for the API and views. */
    public static function shortTime(?string $time): string
    {
        return substr(self::normalizeTime($time), 0, 5);
    }
}
