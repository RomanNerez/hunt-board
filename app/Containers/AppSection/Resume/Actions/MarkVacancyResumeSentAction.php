<?php

namespace App\Containers\AppSection\Resume\Actions;

use Apiato\Core\Repositories\Exceptions\ResourceNotFound;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\EnsureResumeIsNotLockedTask;
use App\Containers\AppSection\Resume\Tasks\UpdateVacancyResumeTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Carbon\CarbonImmutable;

final class MarkVacancyResumeSentAction extends ParentAction
{
    /**
     * @param EnsureResumeIsNotLockedTask $ensureResumeIsNotLockedTask
     * @param UpdateVacancyResumeTask $updateVacancyResumeTask
     */
    public function __construct(
        private readonly EnsureResumeIsNotLockedTask $ensureResumeIsNotLockedTask,
        private readonly UpdateVacancyResumeTask $updateVacancyResumeTask,
    ) {
    }

    /**
     * @param int $resumeId
     * @param CarbonImmutable $sentAt
     *
     * @return VacancyResume
     *
     * @throws ResumeLocked
     * @throws ResourceNotFound
     */
    public function run(int $resumeId, CarbonImmutable $sentAt): VacancyResume
    {
        $this->ensureResumeIsNotLockedTask->run($resumeId);

        return $this->updateVacancyResumeTask->run($resumeId, ['sent_at' => $sentAt->startOfDay()]);
    }
}
