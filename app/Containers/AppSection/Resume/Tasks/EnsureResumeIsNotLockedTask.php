<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Data\Repositories\VacancyResumeRepository;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Database\Eloquent\Builder;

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
        $link = $this->repository->with('resume')->findByField('resume_id', $resumeId)->first();

        if (!$link instanceof VacancyResume) {
            return;
        }

        if (null !== $link->sent_at) {
            throw ResumeLocked::becauseItWasSent();
        }

        if ($this->vacancyHasSentResumeOf($link->vacancy_id, $link->resume->user_id)) {
            throw ResumeLocked::becauseVacancyResumeWasSent();
        }
    }

    /**
     * @param int $vacancyId
     * @param int $userId
     *
     * @return bool
     */
    private function vacancyHasSentResumeOf(int $vacancyId, int $userId): bool
    {
        return $this->repository
            ->whereHas('resume', static fn (Builder $query): Builder => $query->where('user_id', $userId))
            ->findWhere(['vacancy_id' => $vacancyId, ['sent_at', '!=', null]])
            ->isNotEmpty();
    }
}
