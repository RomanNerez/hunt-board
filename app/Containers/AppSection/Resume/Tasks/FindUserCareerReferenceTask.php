<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\CareerReferenceRepository;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class FindUserCareerReferenceTask extends ParentTask
{
    /**
     * @param CareerReferenceRepository<CareerReference> $repository
     */
    public function __construct(
        private readonly CareerReferenceRepository $repository,
    ) {
    }

    /**
     * @param int $userId
     *
     * @return CareerReference|null
     */
    public function run(int $userId): CareerReference|null
    {
        $reference = $this->repository->findWhere(['user_id' => $userId])->first();

        return $reference instanceof CareerReference ? $reference : null;
    }
}
