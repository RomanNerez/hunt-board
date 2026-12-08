<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\UI\Filament\Widgets;

use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use App\Containers\AppSection\Vacancy\UI\Filament\Widgets\Support\ApplicationActivityCalendar;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ApplicationActivityCalendar::class)]
final class ApplicationActivityCalendarTest extends UnitTestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function pluralProvider(): array
    {
        return [
            'zero' => [0, 'Немає відгуків'],
            'one' => [1, '1 відгук'],
            'two' => [2, '2 відгуки'],
            'five' => [5, '5 відгуків'],
            'eleven' => [11, '11 відгуків'],
            'twenty one' => [21, '21 відгук'],
            'twenty two' => [22, '22 відгуки'],
            'one hundred twelve' => [112, '112 відгуків'],
        ];
    }

    /**
     * @return void
     */
    public function testPeriodOnWednesdayStartsOnMondayFiftyTwoWeeksBefore(): void
    {
        $calendar = $this->calendar('2026-12-09');
        $points = $calendar->points();

        $this->assertSame('2025-12-08', $calendar->from()->toDateString());
        $this->assertSame('2026-12-09', $calendar->to()->toDateString());
        $this->assertCount(367, $points);
        $this->assertSame(['x' => 0, 'y' => 0], array_intersect_key($points[0], ['x' => 0, 'y' => 0]));
        $this->assertSame(['x' => 52, 'y' => 2], array_intersect_key($points[366], ['x' => 0, 'y' => 0]));
    }

    /**
     * @return void
     */
    public function testLastColumnIsFullOnSunday(): void
    {
        $points = $this->calendar('2026-12-13')->points();
        $this->assertCount(371, $points);
        $lastPoint = $points[370];

        $this->assertSame(52, $lastPoint['x']);
        $this->assertSame(6, $lastPoint['y']);
        $this->assertCount(7, array_filter($points, static fn (array $point): bool => 52 === $point['x']));
    }

    /**
     * @return void
     */
    public function testLevelsAreRelativeToBusiestDay(): void
    {
        $calendar = $this->calendar('2026-12-09', ['2026-12-01' => 8]);

        $this->assertSame(0, $calendar->level(0));
        $this->assertSame(1, $calendar->level(1));
        $this->assertSame(2, $calendar->level(4));
        $this->assertSame(3, $calendar->level(6));
        $this->assertSame(4, $calendar->level(8));
    }

    /**
     * @return void
     */
    public function testSingleApplicationGetsHighestLevel(): void
    {
        $points = $this->calendar('2026-12-09', ['2026-12-01' => 1])->points();
        $levels = array_count_values(array_column($points, 'l'));

        $this->assertSame([0 => 366, 4 => 1], $levels);
    }

    /**
     * @param int $count
     * @param string $expected
     *
     * @return void
     */
    #[DataProvider('pluralProvider')]
    public function testPluralizesApplications(int $count, string $expected): void
    {
        $this->assertSame($expected, $this->calendar('2026-12-09')->pluralizeApplications($count));
    }

    /**
     * @return void
     */
    public function testTooltipContainsCountAndDate(): void
    {
        $points = $this->calendar('2026-12-12', ['2026-12-10' => 3])->points();
        $tooltips = array_column($points, 't');

        $this->assertContains('3 відгуки · 10 груд. 2026', $tooltips);
        $this->assertContains('Немає відгуків · 9 груд. 2026', $tooltips);
    }

    /**
     * @return void
     */
    public function testMonthLabelIsAboveColumnContainingFirstDayOfMonth(): void
    {
        $labels = $this->calendar('2026-12-09')->monthLabels();

        $this->assertSame('Груд.', $labels[51]);
        $this->assertSame('Січ.', $labels[3]);
        $this->assertSame('Груд.', $labels[0]);
    }

    /**
     * @return void
     */
    public function testFirstColumnHasNoLabelWhenNextLabelIsAdjacent(): void
    {
        $labels = $this->calendar('2026-11-25')->monthLabels();

        $this->assertSame('Груд.', $labels[1]);
        $this->assertArrayNotHasKey(0, $labels);
    }

    /**
     * @return void
     */
    public function testSummaryAndActiveDaysInChronologicalOrder(): void
    {
        $calendar = $this->calendar('2026-12-12', [
            '2026-12-10' => 1,
            '2026-12-02' => 3,
            '2025-12-07' => 5,
        ]);

        $this->assertSame('4 відгуки за останній рік', $calendar->summary());
        $this->assertSame(['2 груд. 2026: 3 відгуки', '10 груд. 2026: 1 відгук'], $calendar->activeDays());
    }

    /**
     * @return void
     */
    public function testSummaryWithoutApplications(): void
    {
        $calendar = $this->calendar('2026-12-12');

        $this->assertSame('0 відгуків за останній рік', $calendar->summary());
        $this->assertSame([], $calendar->activeDays());
    }

    /**
     * @param string $today
     * @param array<string, int> $counts
     *
     * @return ApplicationActivityCalendar
     */
    private function calendar(string $today, array $counts = []): ApplicationActivityCalendar
    {
        return new ApplicationActivityCalendar(CarbonImmutable::parse($today), $counts);
    }
}
