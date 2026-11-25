<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Support\HtmlToPlainText;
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
            'vacancyText' => $this->vacancyText($vacancy),
            'resumeText' => $this->buildResumeTextTask->run($resume),
        ])->render());
    }

    /**
     * @param Vacancy $vacancy
     *
     * @return string
     */
    private function vacancyText(Vacancy $vacancy): string
    {
        $text = "Посада: {$vacancy->title}\nКомпанія: {$vacancy->loadMissing('company')->company->name}";
        $description = HtmlToPlainText::convert($vacancy->description);

        return '' === $description ? $text : "{$text}\n\n{$description}";
    }
}
