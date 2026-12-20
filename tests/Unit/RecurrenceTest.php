<?php

namespace Tests\Unit;

use App\Services\RecurrenceService;
use App\Support\Dates;
use App\Support\WallClock;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class RecurrenceTest extends TestCase
{
    public function test_wall_clock_converts_between_zones(): void
    {
        $utc = WallClock::toUtc('2026-12-20', '09:00', 'Africa/Cairo');

        $this->assertSame('2026-12-20 07:00:00', $utc->format('Y-m-d H:i:s'));
        $this->assertSame('09:00:00', WallClock::normalizeTime('09:00'));
        $this->assertSame('Africa/Cairo', WallClock::safeTimezone('Not/AZone'));
    }

    public function test_recurrence_matching(): void
    {
        $service = new RecurrenceService;

        $sunday = CarbonImmutable::parse('2026-12-20');

        $this->assertTrue($service->matches('daily', null, $sunday));
        $this->assertFalse($service->matches('weekly', [1, 4], $sunday));
        $this->assertTrue($service->matches('weekly', [7, 4], $sunday));
        $this->assertFalse($service->matches('none', null, $sunday));
    }

    public function test_relative_dates_read_naturally_in_both_languages(): void
    {
        $now = CarbonImmutable::parse('2026-12-20 12:00:00');

        $this->assertSame('بعد 3 ساعات', Dates::relative($now->addHours(3), 'ar', $now));
        $this->assertSame('متأخر يومين', Dates::relative($now->subDays(2), 'ar', $now));
        $this->assertSame('in 3 hours', Dates::relative($now->addHours(3), 'en', $now));
        $this->assertSame('الأحد 20 ديسمبر', Dates::long($now, 'ar'));
    }
}
