<?php

namespace App\Containers\AppSection\Resume\Tasks;

use Apiato\Core\Repositories\Exceptions\ResourceCreationFailed;
use App\Containers\AppSection\Resume\Data\Repositories\VacancyResumeRepository;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class CreateVacancyResumeTask extends ParentTask
{
    /**
     * @param VacancyResumeRepository<VacancyResume> $repository
     */
    public function __construct(
        private readonly VacancyResumeRepository $repository,
    ) {
    }

    /**
     * @param int $vacancyId
     * @param int $resumeId
     *
     * @return VacancyResume
     *
     * @throws ResourceCreationFailed
     */
    public function run(int $vacancyId, int $resumeId): VacancyResume
    {
        return $this->repository->create([
            'vacancy_id' => $vacancyId,
            'resume_id' => $resumeId,
        ]);
    }
}
