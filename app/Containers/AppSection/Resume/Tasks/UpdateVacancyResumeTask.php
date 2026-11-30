<?php

namespace App\Containers\AppSection\Resume\Tasks;

use Apiato\Core\Repositories\Exceptions\ResourceNotFound;
use App\Containers\AppSection\Resume\Data\Repositories\VacancyResumeRepository;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Support\Arr;

final class UpdateVacancyResumeTask extends ParentTask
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
     * @param array<string, mixed> $data
     *
     * @return VacancyResume
     *
     * @throws ResourceNotFound
     */
    public function run(int $resumeId, array $data): VacancyResume
    {
        $link = $this->repository->findByField('resume_id', $resumeId)->first();

        if (!$link instanceof VacancyResume) {
            throw ResourceNotFound::create('Vacancy resume');
        }

        return $this->repository->update(Arr::only($data, ['sent_at']), $link->id);
    }
}
