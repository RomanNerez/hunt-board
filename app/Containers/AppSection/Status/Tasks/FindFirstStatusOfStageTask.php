<?php

namespace App\Containers\AppSection\Status\Tasks;

use App\Containers\AppSection\Status\Data\Repositories\StatusRepository;
use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Models\Status;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class FindFirstStatusOfStageTask extends ParentTask
{
    /**
     * @param StatusRepository<Status> $repository
     */
    public function __construct(
        private readonly StatusRepository $repository,
    ) {
    }

    /**
     * @param StatusStage $stage
     *
     * @return Status|null
     */
    public function run(StatusStage $stage): Status|null
    {
        $status = $this->repository
            ->orderBy('sort')
            ->orderBy('id')
            ->findWhere(['stage' => $stage->value])
            ->first();

        return $status instanceof Status ? $status : null;
    }
}
