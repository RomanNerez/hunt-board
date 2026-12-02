<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Actions;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\BuildVacancyResumeJsonPromptTask;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CopyResumeTextAction;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class CopyResumeJsonPromptAction
{
    /**
     * @param Vacancy $vacancy
     *
     * @return Action
     */
    public static function make(Vacancy $vacancy): Action
    {
        return Action::make('copyJsonPrompt')
            ->label('Скопіювати промт для JSON')
            ->tooltip('Скопіювати промт для JSON')
            ->icon(Heroicon::OutlinedCommandLine)
            ->iconButton()
            ->color('gray')
            ->alpineClickHandler(static fn (Resume $record): string => CopyResumeTextAction::clipboardHandler(
                app(BuildVacancyResumeJsonPromptTask::class)->run($vacancy, $record),
            ));
    }
}
