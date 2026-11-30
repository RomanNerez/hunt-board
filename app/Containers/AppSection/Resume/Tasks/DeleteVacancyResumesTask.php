<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\ResumeRepository;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Prettus\Repository\Exceptions\RepositoryException;

final class DeleteVacancyResumesTask extends ParentTask
{
    /**
     * @param ResumeRepository<Resume> $repository
     */
    public function __construct(
        private readonly ResumeRepository $repository,
    ) {
    }

    /**
     * @param int $vacancyId
     *
     * @return int
     *
     * @throws RepositoryException
     */
    public function run(int $vacancyId): int
    {
        /** @var list<int> $resumeIds */
        $resumeIds = VacancyResume::query()->where('vacancy_id', $vacancyId)->pluck('resume_id')->all();

        if ([] === $resumeIds) {
            return 0;
        }

        ResumeExperienceProject::detachStacksFrom(
            ResumeExperienceProject::query()->whereIn('resume_experience_id', ResumeExperience::query()->whereIn('resume_id', $resumeIds)->select('id')),
        );
        ResumeSkill::detachStacksFrom(ResumeSkill::query()->whereIn('resume_id', $resumeIds));

        return $this->repository->deleteWhere([['id', 'IN', $resumeIds]]);
    }
}
