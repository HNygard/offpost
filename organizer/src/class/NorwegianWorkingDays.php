<?php
// organizer/src/class/NorwegianWorkingDays.php

/**
 * Working days in Norway: Monday to Friday, except public holidays. Used for
 * reminder deadlines, so that nobody is nagged for not answering during a
 * holiday. Days are Oslo calendar days.
 */
class NorwegianWorkingDays {
    const FIXED_HOLIDAYS = ['01-01', '05-01', '05-17', '12-25', '12-26'];

    /**
     * Days from Easter Sunday: Maundy Thursday, Good Friday, Easter Sunday,
     * Easter Monday, Ascension Day, Whit Sunday, Whit Monday.
     */
    const HOLIDAYS_FROM_EASTER = [-3, -2, 0, 1, 39, 49, 50];

    /**
     * @return string[] The public holidays of the year as Y-m-d, sorted
     */
    public static function holidays(int $year): array {
        $holidays = [];
        foreach (self::FIXED_HOLIDAYS as $monthAndDay) {
            $holidays[] = $year . '-' . $monthAndDay;
        }
        $easter = self::easterSunday($year);
        foreach (self::HOLIDAYS_FROM_EASTER as $offset) {
            $holidays[] = $easter->modify(sprintf('%+d days', $offset))->format('Y-m-d');
        }
        sort($holidays);
        return $holidays;
    }

    /**
     * @param int $timestamp Unix time
     * @param int $days Working days to add. The day of $timestamp is not counted.
     * @return int Unix time: the same Oslo time of day, that many working days later
     */
    public static function add(int $timestamp, int $days): int {
        $date = (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone('Europe/Oslo'));
        while ($days > 0) {
            $date = $date->modify('+1 day');
            if (self::isWorkingDay($date)) {
                $days--;
            }
        }
        return $date->getTimestamp();
    }

    private static function isWorkingDay(DateTimeImmutable $date): bool {
        return (int) $date->format('N') <= 5
            && !in_array($date->format('Y-m-d'), self::holidays((int) $date->format('Y')), true);
    }

    /**
     * The anonymous Gregorian algorithm (Meeus/Jones/Butcher). PHP's own
     * easter_days() needs the calendar extension, which the image does not have.
     */
    private static function easterSunday(int $year): DateTimeImmutable {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $monthAndDay = $h + $l - 7 * $m + 114;
        return new DateTimeImmutable(
            sprintf('%04d-%02d-%02d', $year, intdiv($monthAndDay, 31), $monthAndDay % 31 + 1),
            new DateTimeZone('UTC')
        );
    }
}
