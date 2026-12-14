<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Enums\ResumeEmploymentType;
use App\Containers\AppSection\Resume\Enums\ResumeLanguageLevel;
use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Support\PromptEnumValues;
use App\Containers\AppSection\Resume\Support\VacancyPromptText;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class BuildVacancyResumeJsonPromptTask extends ParentTask
{
    /**
     * @var string
     */
    private const VIEW = 'appSection@resume::prompts.vacancy-resume-json';

    /**
     * @param BuildResumeJsonTask $buildResumeJsonTask
     */
    public function __construct(
        private readonly BuildResumeJsonTask $buildResumeJsonTask,
    ) {
    }

    /**
     * @param Vacancy $vacancy
     * @param Resume $resume
     *
     * @return string
     *
     * @throws \JsonException
     */
    public function run(Vacancy $vacancy, Resume $resume): string
    {
        return trim(view(self::VIEW, [
            'vacancyText' => VacancyPromptText::from($vacancy),
            'resumeJson' => $this->buildResumeJsonTask->encode($resume),
            'locales' => PromptEnumValues::from(ResumeLocale::cases()),
            'employmentTypes' => PromptEnumValues::from(ResumeEmploymentType::cases()),
            'levels' => PromptEnumValues::from(ResumeLanguageLevel::cases()),
        ])->render());
    }
}
