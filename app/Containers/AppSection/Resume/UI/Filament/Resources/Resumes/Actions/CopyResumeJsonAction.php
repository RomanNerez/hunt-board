<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\BuildResumeJsonTask;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class CopyResumeJsonAction
{
    /**
     * @return Action
     */
    public static function make(): Action
    {
        return Action::make('copyJson')
            ->label('Скопіювати JSON')
            ->tooltip('Скопіювати JSON')
            ->icon(Heroicon::OutlinedCodeBracket)
            ->iconButton()
            ->color('gray')
            ->alpineClickHandler(static fn (Resume $record): string => CopyResumeTextAction::clipboardHandler(app(BuildResumeJsonTask::class)->encode($record)));
    }
}
