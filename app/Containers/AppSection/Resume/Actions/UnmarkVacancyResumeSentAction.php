<?php

namespace App\Containers\AppSection\Resume\Actions;

use Apiato\Core\Repositories\Exceptions\ResourceNotFound;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\UpdateVacancyResumeTask;
use App\Ship\Parents\Actions\Action as ParentAction;

final class UnmarkVacancyResumeSentAction extends ParentAction
{
    /**
     * @param UpdateVacancyResumeTask $updateVacancyResumeTask
     */
    public function __construct(
        private readonly UpdateVacancyResumeTask $updateVacancyResumeTask,
    ) {
    }

    /**
     * @param int $resumeId
     *
     * @return VacancyResume
     *
     * @throws ResourceNotFound
     */
    public function run(int $resumeId): VacancyResume
    {
        return $this->updateVacancyResumeTask->run($resumeId, ['sent_at' => null]);
    }
}
