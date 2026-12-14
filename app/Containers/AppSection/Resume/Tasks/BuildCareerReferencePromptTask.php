<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\CareerReferenceRepository;
use App\Containers\AppSection\Resume\Enums\ResumeEmploymentType;
use App\Containers\AppSection\Resume\Enums\ResumeLanguageLevel;
use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Support\PromptEnumValues;
use App\Containers\AppSection\Resume\Support\VacancyPromptText;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class BuildCareerReferencePromptTask extends ParentTask
{
    /**
     * @var string
     */
    private const MASTER_VIEW = 'appSection@resume::prompts.career-reference-master';

    /**
     * @var string
     */
    private const VACANCY_VIEW = 'appSection@resume::prompts.career-reference-vacancy';

    /**
     * @param CareerReferenceRepository<CareerReference> $repository
     */
    public function __construct(
        private readonly CareerReferenceRepository $repository,
    ) {
    }

    /**
     * @param int $userId
     * @param ResumeLocale $locale
     * @param Vacancy|null $vacancy
     *
     * @return string
     */
    public function run(int $userId, ResumeLocale $locale, Vacancy|null $vacancy = null): string
    {
        $data = [
            'reference' => $this->reference($userId),
            'locale' => $locale->value,
            'languageName' => $this->languageName($locale),
            'locales' => PromptEnumValues::from(ResumeLocale::cases()),
            'employmentTypes' => PromptEnumValues::from(ResumeEmploymentType::cases()),
            'levels' => PromptEnumValues::from(ResumeLanguageLevel::cases()),
        ];

        if (!$vacancy instanceof Vacancy) {
            return trim(view(self::MASTER_VIEW, $data)->render());
        }

        return trim(view(self::VACANCY_VIEW, [...$data, 'vacancyText' => VacancyPromptText::from($vacancy)])->render());
    }

    /**
     * @param int $userId
     *
     * @return string
     */
    private function reference(int $userId): string
    {
        $reference = $this->repository->findWhere(['user_id' => $userId])->first();

        return $reference instanceof CareerReference ? $reference->content : '';
    }

    /**
     * @param ResumeLocale $locale
     *
     * @return string
     */
    private function languageName(ResumeLocale $locale): string
    {
        return match ($locale) {
            ResumeLocale::English => 'англійською',
            ResumeLocale::Ukrainian => 'українською',
        };
    }
}
