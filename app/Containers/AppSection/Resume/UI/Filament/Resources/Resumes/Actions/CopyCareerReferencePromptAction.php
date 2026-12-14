<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions;

use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Tasks\BuildCareerReferencePromptTask;
use App\Containers\AppSection\Resume\Tasks\FindUserCareerReferenceTask;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

final class CopyCareerReferencePromptAction
{
    /**
     * @var string
     */
    private const EMPTY_REFERENCE_HINT = 'Спершу заповніть довідник досвіду';

    /**
     * @param Vacancy|null $vacancy
     *
     * @return Action
     */
    public static function make(Vacancy|null $vacancy = null): Action
    {
        return Action::make('copyCareerReferencePrompt')
            ->label('Промт з довідника')
            ->icon(Heroicon::OutlinedSparkles)
            ->color('gray')
            ->disabled(static fn (): bool => self::referenceIsBlank())
            ->tooltip(static fn (): string|null => self::referenceIsBlank() ? self::EMPTY_REFERENCE_HINT : null)
            ->modalHeading('Промт з довідника')
            ->modalDescription(null === $vacancy
                ? 'ШІ складе з довідника основне резюме в JSON. Вставте відповідь у «Створити з JSON».'
                : 'ШІ складе з довідника резюме під цю вакансію в JSON. Вставте відповідь у «Створити з JSON» цієї вакансії.')
            ->modalWidth(Width::Large)
            ->modalContent(static fn (): View => self::modal($vacancy))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Закрити');
    }

    /**
     * @param Vacancy|null $vacancy
     *
     * @return View
     */
    private static function modal(Vacancy|null $vacancy): View
    {
        $userId = (int) Auth::id();
        $prompts = [];
        $locales = [];

        foreach (ResumeLocale::cases() as $locale) {
            $prompts[$locale->value] = app(BuildCareerReferencePromptTask::class)->run($userId, $locale, $vacancy);
            $locales[$locale->value] = $locale->getLabel();
        }

        return view('appSection@resume::career-reference-prompt-modal', [
            'prompts' => $prompts,
            'locales' => $locales,
            'defaultLocale' => ResumeLocale::default()->value,
            'copyHandler' => CopyResumeTextAction::clipboardExpressionHandler('prompts[locale]'),
        ]);
    }

    /**
     * @return bool
     */
    private static function referenceIsBlank(): bool
    {
        $reference = app(FindUserCareerReferenceTask::class)->run((int) Auth::id());

        return !$reference instanceof CareerReference || $reference->isBlank();
    }
}
