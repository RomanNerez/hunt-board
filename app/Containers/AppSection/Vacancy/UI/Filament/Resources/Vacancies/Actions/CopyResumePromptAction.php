<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Actions;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\BuildVacancyResumePromptTask;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CopyResumeTextAction;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class CopyResumePromptAction
{
    /**
     * @param Vacancy $vacancy
     *
     * @return Action
     */
    public static function make(Vacancy $vacancy): Action
    {
        return Action::make('copyPrompt')
            ->label('Скопіювати промт для ШІ')
            ->tooltip('Скопіювати промт для ШІ')
            ->icon(Heroicon::OutlinedSparkles)
            ->iconButton()
            ->color('gray')
            ->alpineClickHandler(static fn (Resume $record): string => CopyResumeTextAction::clipboardHandler(
                app(BuildVacancyResumePromptTask::class)->run($vacancy, $record),
            ));
    }
}
