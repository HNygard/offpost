<?php
// organizer/src/tests/NorwegianWorkingDaysTest.php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/../class/NorwegianWorkingDays.php';

class NorwegianWorkingDaysTest extends TestCase {

    public function testPublicHolidaysOfAYear(): void {
        // :: Act
        $holidays = NorwegianWorkingDays::holidays(2026);

        // :: Assert
        $this->assertEquals([
            '2026-01-01', // New Year's Day
            '2026-04-02', // Maundy Thursday
            '2026-04-03', // Good Friday
            '2026-04-05', // Easter Sunday
            '2026-04-06', // Easter Monday
            '2026-05-01', // Labour Day
            '2026-05-14', // Ascension Day
            '2026-05-17', // Constitution Day
            '2026-05-24', // Whit Sunday
            '2026-05-25', // Whit Monday
            '2026-12-25', // Christmas Day
            '2026-12-26', // Boxing Day
        ], $holidays);
    }

    #[DataProvider('easterSundays')]
    public function testEasterSunday(int $year, string $expected): void {
        $this->assertContains($expected, NorwegianWorkingDays::holidays($year), json_encode(NorwegianWorkingDays::holidays($year), JSON_PRETTY_PRINT));
    }

    public static function easterSundays(): array {
        return [
            'earliest in this century so far' => [2008, '2008-03-23'],
            '2025' => [2025, '2025-04-20'],
            '2027' => [2027, '2027-03-28'],
            'latest possible date' => [2038, '2038-04-25'],
            'exception in the Easter formula' => [2049, '2049-04-18'],
        ];
    }

    #[DataProvider('deadlines')]
    public function testAddWorkingDays(string $from, int $days, string $expected): void {
        // :: Act
        $deadline = NorwegianWorkingDays::add(strtotime($from), $days);

        // :: Assert
        $this->assertEquals($expected, (new DateTime('@' . $deadline))->setTimezone(new DateTimeZone('Europe/Oslo'))->format('c'));
    }

    public static function deadlines(): array {
        return [
            'within a week' => ['2026-09-07T10:00:00+02:00', 4, '2026-09-11T10:00:00+02:00'],
            'over a weekend' => ['2026-09-10T10:00:00+02:00', 2, '2026-09-14T10:00:00+02:00'],
            'sent on a Saturday' => ['2026-09-12T10:00:00+02:00', 1, '2026-09-14T10:00:00+02:00'],
            'over Christmas and New Year' => ['2026-12-22T10:00:00+01:00', 5, '2026-12-30T10:00:00+01:00'],
            'into the next year' => ['2026-12-30T10:00:00+01:00', 2, '2027-01-04T10:00:00+01:00'],
            'over Easter' => ['2026-04-01T10:00:00+02:00', 1, '2026-04-07T10:00:00+02:00'],
            'same Oslo time after the change to summer time' => ['2026-03-27T10:00:00+01:00', 1, '2026-03-30T10:00:00+02:00'],
            'day is the Oslo day, not the UTC day' => ['2026-09-10T22:30:00+00:00', 1, '2026-09-14T00:30:00+02:00'],
        ];
    }
}
