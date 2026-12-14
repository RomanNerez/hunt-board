<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\BuildResumeTextTask;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

final class CopyResumeTextAction
{
    /**
     * @return Action
     */
    public static function make(): Action
    {
        return Action::make('copyText')
            ->label('Скопіювати як текст')
            ->tooltip('Скопіювати як текст')
            ->icon(Heroicon::OutlinedClipboardDocument)
            ->iconButton()
            ->color('gray')
            ->alpineClickHandler(static fn (Resume $record): string => self::clipboardHandler(app(BuildResumeTextTask::class)->run($record)));
    }

    /**
     * @param string $text
     *
     * @return string
     */
    public static function clipboardHandler(string $text): string
    {
        return self::clipboardExpressionHandler(Js::from($text)->toHtml());
    }

    /**
     * @param string $textExpression
     *
     * @return string
     */
    public static function clipboardExpressionHandler(string $textExpression): string
    {
        return 'window.navigator.clipboard.writeText(' . $textExpression . ')'
            . '.then(() => new FilamentNotification().title(' . Js::from('Скопійовано') . ').success().send())'
            . '.catch(() => new FilamentNotification().title(' . Js::from('Не вдалося скопіювати') . ').body(' . Js::from('Браузер заборонив доступ до буфера обміну.') . ').danger().send())';
    }
}
