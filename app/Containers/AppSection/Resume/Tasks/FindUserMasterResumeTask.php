<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\ResumeRepository;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Exceptions\ResumeCopyUnavailable;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class FindUserMasterResumeTask extends ParentTask
{
    /**
     * @param ResumeRepository<Resume> $repository
     */
    public function __construct(
        private readonly ResumeRepository $repository,
    ) {
    }

    /**
     * @param int $userId
     * @param int $resumeId
     *
     * @return Resume
     *
     * @throws ResumeCopyUnavailable
     */
    public function run(int $userId, int $resumeId): Resume
    {
        $resume = $this->repository
            ->findWhere(['id' => $resumeId, 'user_id' => $userId, 'kind' => ResumeKind::Master->value])
            ->first();

        if (!$resume instanceof Resume) {
            throw ResumeCopyUnavailable::becauseSourceIsMissing();
        }

        return $resume;
    }
}
