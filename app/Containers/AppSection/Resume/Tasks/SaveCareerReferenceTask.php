<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\CareerReferenceRepository;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class SaveCareerReferenceTask extends ParentTask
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
     * @param string $content
     *
     * @return CareerReference
     */
    public function run(int $userId, string $content): CareerReference
    {
        /** @var CareerReference $reference */
        $reference = $this->repository->updateOrCreate(['user_id' => $userId], ['content' => $content]);

        return $reference;
    }
}
