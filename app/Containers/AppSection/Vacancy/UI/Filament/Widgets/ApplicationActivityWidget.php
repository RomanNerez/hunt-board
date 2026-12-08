<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Widgets;

use App\Containers\AppSection\Vacancy\Tasks\GetApplicationCountsByDayTask;
use App\Containers\AppSection\Vacancy\UI\Filament\Widgets\Support\ApplicationActivityCalendar;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

final class ApplicationActivityWidget extends Widget
{
    /**
     * @var view-string
     */
    protected string $view = 'appSection@vacancy::filament.widgets.application-activity';

    /**
     * @var int|string|array<string, int|null>
     */
    protected int|string|array $columnSpan = 'full';

    /**
     * @var int|null
     */
    protected static int|null $sort = 1;

    /**
     * @var bool|null
     */
    protected static bool|null $isLazyLoaded = false;

    /**
     * @return array{calendar: ApplicationActivityCalendar}
     */
    protected function getViewData(): array
    {
        $today = CarbonImmutable::today();

        $counts = app(GetApplicationCountsByDayTask::class)->run(
            (int) Auth::id(),
            ApplicationActivityCalendar::periodStart($today),
            $today,
        );

        return ['calendar' => new ApplicationActivityCalendar($today, $counts)];
    }
}
