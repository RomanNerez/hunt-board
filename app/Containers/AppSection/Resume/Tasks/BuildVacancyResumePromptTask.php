<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Support\VacancyPromptText;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class BuildVacancyResumePromptTask extends ParentTask
{
    /**
     * @var string
     */
    private const VIEW = 'appSection@resume::prompts.vacancy-resume-match';

    /**
     * @param BuildResumeTextTask $buildResumeTextTask
     */
    public function __construct(
        private readonly BuildResumeTextTask $buildResumeTextTask,
    ) {
    }

    /**
     * @param Vacancy $vacancy
     * @param Resume $resume
     *
     * @return string
     */
    public function run(Vacancy $vacancy, Resume $resume): string
    {
        return trim(view(self::VIEW, [
            'vacancyText' => VacancyPromptText::from($vacancy),
            'resumeText' => $this->buildResumeTextTask->run($resume),
        ])->render());
    }
}
