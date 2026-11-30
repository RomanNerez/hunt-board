<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\Concerns;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\VacancyResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;

trait LinksBackToVacancy
{
    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        $vacancy = $this->resumeVacancy();

        if (null === $vacancy) {
            return parent::getBreadcrumbs();
        }

        /** @var Resume $resume */
        $resume = $this->getRecord();

        return [
            VacancyResource::getUrl('index') => VacancyResource::getBreadcrumb(),
            VacancyResource::getUrl('view', ['record' => $vacancy]) => $vacancy->title,
            VacancyResource::getUrl('resumes', ['record' => $vacancy]) => 'Резюме',
            ResumeResource::getUrl('edit', ['record' => $resume]) => "{$resume->first_name} {$resume->last_name}",
            $this->getBreadcrumb(),
        ];
    }

    /**
     * @return Action
     */
    protected function backToVacancyAction(): Action
    {
        return Action::make('backToVacancy')
            ->label('До вакансії')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->url(function (): string|null {
                $vacancy = $this->resumeVacancy();

                return null === $vacancy ? null : VacancyResource::getUrl('resumes', ['record' => $vacancy]);
            })
            ->visible(fn (): bool => null !== $this->resumeVacancy());
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->backToVacancyAction(),
        ];
    }

    /**
     * @return Vacancy|null
     */
    protected function resumeVacancy(): Vacancy|null
    {
        $record = $this->getRecord();

        if (!$record instanceof Resume) {
            return null;
        }

        return $record->loadMissing('vacancyResume.vacancy')->vacancyResume?->vacancy;
    }
}
