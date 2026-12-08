<?php

namespace App\Containers\AppSection\Resume\Actions;

use App\Containers\AppSection\Resume\Exceptions\ResumeCopyUnavailable;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\CreateVacancyResumeTask;
use App\Containers\AppSection\Resume\Tasks\EnsureVacancyHasNoSentResumeTask;
use App\Containers\AppSection\Resume\Tasks\FindUserMasterResumeTask;
use App\Containers\AppSection\Resume\Tasks\ReplicateResumeTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Facades\DB;

final class CreateVacancyResumeAction extends ParentAction
{
    /**
     * @param EnsureVacancyHasNoSentResumeTask $ensureVacancyHasNoSentResumeTask
     * @param FindUserMasterResumeTask $findUserMasterResumeTask
     * @param ReplicateResumeTask $replicateResumeTask
     * @param CreateVacancyResumeTask $createVacancyResumeTask
     */
    public function __construct(
        private readonly EnsureVacancyHasNoSentResumeTask $ensureVacancyHasNoSentResumeTask,
        private readonly FindUserMasterResumeTask $findUserMasterResumeTask,
        private readonly ReplicateResumeTask $replicateResumeTask,
        private readonly CreateVacancyResumeTask $createVacancyResumeTask,
    ) {
    }

    /**
     * @param int $userId
     * @param int $vacancyId
     * @param int $sourceResumeId
     *
     * @return Resume
     *
     * @throws ResumeCopyUnavailable
     * @throws ResumeLocked
     * @throws \Throwable
     */
    public function run(int $userId, int $vacancyId, int $sourceResumeId): Resume
    {
        return DB::transaction(function () use ($userId, $vacancyId, $sourceResumeId): Resume {
            $this->ensureVacancyHasNoSentResumeTask->run($userId, $vacancyId);

            $source = $this->findUserMasterResumeTask->run($userId, $sourceResumeId);
            $copy = $this->replicateResumeTask->run($source);

            $this->createVacancyResumeTask->run($vacancyId, $copy->id);

            return $copy;
        });
    }
}
