<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Widgets\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class ApplicationActivityCalendar
{
    public const WEEKS = 53;

    private const MONTHS = [
        1 => 'січ.',
        2 => 'лют.',
        3 => 'бер.',
        4 => 'квіт.',
        5 => 'трав.',
        6 => 'черв.',
        7 => 'лип.',
        8 => 'серп.',
        9 => 'вер.',
        10 => 'жовт.',
        11 => 'лист.',
        12 => 'груд.',
    ];

    /**
     * @var CarbonImmutable
     */
    private readonly CarbonImmutable $today;

    /**
     * @var array<string, int>
     */
    private readonly array $dailyCounts;

    /**
     * @var int
     */
    private readonly int $maxCount;

    /**
     * @param CarbonImmutable $today
     * @param array<string, int> $counts
     */
    public function __construct(CarbonImmutable $today, array $counts)
    {
        $this->today = $today->startOfDay();

        $dailyCounts = [];

        foreach ($this->days() as $day) {
            $dailyCounts[$day->toDateString()] = max(0, $counts[$day->toDateString()] ?? 0);
        }

        $this->dailyCounts = $dailyCounts;
        $this->maxCount = [] === $dailyCounts ? 0 : max($dailyCounts);
    }

    /**
     * @param CarbonImmutable $today
     *
     * @return CarbonImmutable
     */
    public static function periodStart(CarbonImmutable $today): CarbonImmutable
    {
        return $today->startOfDay()->startOfWeek(CarbonInterface::MONDAY)->subWeeks(self::WEEKS - 1);
    }

    /**
     * @return CarbonImmutable
     */
    public function from(): CarbonImmutable
    {
        return self::periodStart($this->today);
    }

    /**
     * @return CarbonImmutable
     */
    public function to(): CarbonImmutable
    {
        return $this->today;
    }

    /**
     * @return list<array{x: int, y: int, v: int, l: int, t: string}>
     */
    public function points(): array
    {
        $points = [];

        foreach ($this->days() as $day) {
            $count = $this->dailyCounts[$day->toDateString()];

            $points[] = [
                'x' => $this->weekIndex($day),
                'y' => $day->dayOfWeekIso - 1,
                'v' => $count,
                'l' => $this->level($count),
                't' => $this->pluralizeApplications($count) . ' · ' . $this->formatDate($day),
            ];
        }

        return $points;
    }

    /**
     * @return array<int, string>
     */
    public function monthLabels(): array
    {
        $labels = [];

        foreach ($this->days() as $day) {
            if (1 === $day->day) {
                $labels[$this->weekIndex($day)] = $this->monthLabel($day);
            }
        }

        $nextLabelIndex = array_key_first($labels) ?? self::WEEKS;

        if ($nextLabelIndex >= 2) {
            $labels[0] = $this->monthLabel($this->from());
        }

        ksort($labels);

        return $labels;
    }

    /**
     * @return int
     */
    public function total(): int
    {
        return array_sum($this->dailyCounts);
    }

    /**
     * @param int $count
     *
     * @return int
     */
    public function level(int $count): int
    {
        if ($count <= 0 || 0 === $this->maxCount) {
            return 0;
        }

        return min(4, (int) ceil(4 * $count / $this->maxCount));
    }

    /**
     * @param int $count
     *
     * @return string
     */
    public function pluralizeApplications(int $count): string
    {
        if (0 === $count) {
            return 'Немає відгуків';
        }

        return $count . ' ' . $this->applicationsWord($count);
    }

    /**
     * @return string
     */
    public function summary(): string
    {
        $total = $this->total();

        return "{$total} {$this->applicationsWord($total)} за останній рік";
    }

    /**
     * @return list<string>
     */
    public function activeDays(): array
    {
        $activeDays = [];

        foreach ($this->dailyCounts as $date => $count) {
            if ($count > 0) {
                $activeDays[] = $this->formatDate(CarbonImmutable::parse($date)) . ': ' . $this->pluralizeApplications($count);
            }
        }

        return $activeDays;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function days(): array
    {
        $days = [];

        for ($day = $this->from(); $day->lte($this->today); $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    /**
     * @param CarbonImmutable $day
     *
     * @return int
     */
    private function weekIndex(CarbonImmutable $day): int
    {
        return intdiv((int) $this->from()->diffInDays($day), 7);
    }

    /**
     * @param int $count
     *
     * @return string
     */
    private function applicationsWord(int $count): string
    {
        $lastDigit = $count % 10;
        $lastTwoDigits = $count % 100;

        if (1 === $lastDigit && 11 !== $lastTwoDigits) {
            return 'відгук';
        }

        if ($lastDigit >= 2 && $lastDigit <= 4 && ($lastTwoDigits < 12 || $lastTwoDigits > 14)) {
            return 'відгуки';
        }

        return 'відгуків';
    }

    /**
     * @param CarbonImmutable $date
     *
     * @return string
     */
    private function formatDate(CarbonImmutable $date): string
    {
        return "{$date->day} " . self::MONTHS[$date->month] . " {$date->year}";
    }

    /**
     * @param CarbonImmutable $date
     *
     * @return string
     */
    private function monthLabel(CarbonImmutable $date): string
    {
        return mb_ucfirst(self::MONTHS[$date->month]);
    }
}
