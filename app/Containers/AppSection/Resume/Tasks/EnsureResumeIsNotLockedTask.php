<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\VacancyResumeRepository;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class EnsureResumeIsNotLockedTask extends ParentTask
{
    /**
     * @param VacancyResumeRepository<VacancyResume> $repository
     */
    public function __construct(
        private readonly VacancyResumeRepository $repository,
    ) {
    }

    /**
     * @param int $resumeId
     *
     * @return void
     *
     * @throws ResumeLocked
     */
    public function run(int $resumeId): void
    {
        $link = $this->repository->findByField('resume_id', $resumeId)->first();

        if ($link instanceof VacancyResume && null !== $link->sent_at) {
            throw ResumeLocked::becauseItWasSent();
        }
    }
}
