<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Small locale helper. The PHP build this ships to may not have ext-intl, so the
 * Arabic names live here instead of in IntlDateFormatter.
 */
class Dates
{
    private const WEEKDAYS = [
        'ar' => ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
        'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
    ];

    private const WEEKDAYS_SHORT = [
        'ar' => ['أحد', 'اثن', 'ثلا', 'أرب', 'خمي', 'جمع', 'سبت'],
        'en' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
    ];

    private const MONTHS = [
        'ar' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    ];

    public static function weekday(CarbonImmutable|\DateTimeInterface|string $date, string $locale = 'ar'): string
    {
        $carbon = self::carbon($date);

        return self::WEEKDAYS[$locale === 'en' ? 'en' : 'ar'][(int) $carbon->format('w')];
    }

    public static function weekdayShort(CarbonImmutable|\DateTimeInterface|string $date, string $locale = 'ar'): string
    {
        $carbon = self::carbon($date);

        return self::WEEKDAYS_SHORT[$locale === 'en' ? 'en' : 'ar'][(int) $carbon->format('w')];
    }

    public static function month(CarbonImmutable|\DateTimeInterface|string $date, string $locale = 'ar'): string
    {
        $carbon = self::carbon($date);

        return self::MONTHS[$locale === 'en' ? 'en' : 'ar'][(int) $carbon->format('n') - 1];
    }

    /** "الأحد 20 ديسمبر" */
    public static function long(CarbonImmutable|\DateTimeInterface|string $date, string $locale = 'ar'): string
    {
        $carbon = self::carbon($date);

        return sprintf('%s %d %s', self::weekday($carbon, $locale), (int) $carbon->format('j'), self::month($carbon, $locale));
    }

    /** "20 ديسمبر" */
    public static function medium(CarbonImmutable|\DateTimeInterface|string $date, string $locale = 'ar'): string
    {
        $carbon = self::carbon($date);

        return sprintf('%d %s', (int) $carbon->format('j'), self::month($carbon, $locale));
    }

    /** Human distance to a moment: "بعد 3 ساعات" / "متأخر يومين". */
    public static function relative(CarbonImmutable|\DateTimeInterface|string $target, string $locale = 'ar', ?CarbonImmutable $now = null): string
    {
        $target = self::carbon($target);
        $now ??= CarbonImmutable::now();
        $minutes = (int) round($now->diffInMinutes($target, false));
        $future = $minutes >= 0;
        $abs = abs($minutes);

        [$value, $unit] = match (true) {
            $abs < 1 => [0, 'minute'],
            $abs < 60 => [$abs, 'minute'],
            $abs < 1440 => [(int) round($abs / 60), 'hour'],
            $abs < 10080 => [(int) round($abs / 1440), 'day'],
            default => [(int) round($abs / 10080), 'week'],
        };

        $labels = [
            'ar' => [
                'minute' => ['الآن', 'دقيقة', 'دقيقتين', 'دقايق', 'بعد %d دقايق', 'متأخر %d دقايق'],
                'hour' => ['', 'ساعة', 'ساعتين', 'ساعات', 'بعد %d ساعات', 'متأخر %d ساعات'],
                'day' => ['', 'يوم', 'يومين', 'أيام', 'بعد %d أيام', 'متأخر %d أيام'],
                'week' => ['', 'أسبوع', 'أسبوعين', 'أسابيع', 'بعد %d أسابيع', 'متأخر %d أسابيع'],
            ],
            'en' => [
                'minute' => ['now', 'minute', '2 minutes', 'minutes', 'in %d minutes', '%d minutes late'],
                'hour' => ['', 'hour', '2 hours', 'hours', 'in %d hours', '%d hours late'],
                'day' => ['', 'day', '2 days', 'days', 'in %d days', '%d days late'],
                'week' => ['', 'week', '2 weeks', 'weeks', 'in %d weeks', '%d weeks late'],
            ],
        ];

        $locale = $locale === 'en' ? 'en' : 'ar';
        $row = $labels[$locale][$unit];

        if ($value === 0 && $unit === 'minute') {
            return $row[0];
        }

        if ($value === 1) {
            return $future ? ($locale === 'ar' ? 'بعد '.$row[1] : 'in '.$row[1]) : ($locale === 'ar' ? 'متأخر '.$row[1] : '1 '.$row[1].' late');
        }

        if ($value === 2) {
            return $future ? ($locale === 'ar' ? 'بعد '.$row[2] : 'in '.$row[2]) : ($locale === 'ar' ? 'متأخر '.$row[2] : $row[2].' late');
        }

        $template = $future ? $row[4] : $row[5];

        return sprintf($template, $value);
    }

    private static function carbon(CarbonImmutable|\DateTimeInterface|string $date): CarbonImmutable
    {
        if ($date instanceof CarbonImmutable) {
            return $date;
        }

        if ($date instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($date);
        }

        return CarbonImmutable::parse($date);
    }
}
