<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\VacancyResumeRepository;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Builder;

final class EnsureVacancyHasNoSentResumeTask extends ParentTask
{
    /**
     * @param VacancyResumeRepository<VacancyResume> $repository
     */
    public function __construct(
        private readonly VacancyResumeRepository $repository,
    ) {
    }

    /**
     * @param int $userId
     * @param int $vacancyId
     *
     * @return void
     *
     * @throws ResumeLocked
     */
    public function run(int $userId, int $vacancyId): void
    {
        $sentLinks = $this->repository
            ->whereHas('resume', static fn (Builder $query): Builder => $query->where('user_id', $userId))
            ->findWhere(['vacancy_id' => $vacancyId, ['sent_at', '!=', null]]);

        if ($sentLinks->isNotEmpty()) {
            throw ResumeLocked::becauseVacancyResumeWasSent();
        }
    }
}
