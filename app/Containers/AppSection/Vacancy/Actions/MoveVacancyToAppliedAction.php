<?php

namespace App\Containers\AppSection\Vacancy\Actions;

use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Tasks\FindFirstStatusOfStageTask;
use App\Containers\AppSection\Status\Tasks\FindStatusByIdTask;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tasks\CreateVacancyStatusNoteTask;
use App\Containers\AppSection\Vacancy\Tasks\FindVacancyByIdTask;
use App\Containers\AppSection\Vacancy\Tasks\PrepareVacancyStatusAttributesTask;
use App\Containers\AppSection\Vacancy\Tasks\UpdateVacancyTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class MoveVacancyToAppliedAction extends ParentAction
{
    /**
     * @param FindVacancyByIdTask $findVacancyByIdTask
     * @param FindStatusByIdTask $findStatusByIdTask
     * @param FindFirstStatusOfStageTask $findFirstStatusOfStageTask
     * @param PrepareVacancyStatusAttributesTask $prepareVacancyStatusAttributesTask
     * @param UpdateVacancyTask $updateVacancyTask
     * @param CreateVacancyStatusNoteTask $createVacancyStatusNoteTask
     */
    public function __construct(
        private readonly FindVacancyByIdTask $findVacancyByIdTask,
        private readonly FindStatusByIdTask $findStatusByIdTask,
        private readonly FindFirstStatusOfStageTask $findFirstStatusOfStageTask,
        private readonly PrepareVacancyStatusAttributesTask $prepareVacancyStatusAttributesTask,
        private readonly UpdateVacancyTask $updateVacancyTask,
        private readonly CreateVacancyStatusNoteTask $createVacancyStatusNoteTask,
    ) {
    }

    /**
     * @param int $vacancyId
     * @param CarbonImmutable $sentAt
     *
     * @return Vacancy
     *
     * @throws \Throwable
     */
    public function run(int $vacancyId, CarbonImmutable $sentAt): Vacancy
    {
        return DB::transaction(function () use ($vacancyId, $sentAt): Vacancy {
            $vacancy = $this->findVacancyByIdTask->run($vacancyId);

            if (StatusStage::SAVED !== $this->findStatusByIdTask->run($vacancy->status_id)->stage) {
                return $vacancy;
            }

            $applied = $this->findFirstStatusOfStageTask->run(StatusStage::APPLIED);

            if (null === $applied) {
                return $vacancy;
            }

            $attributes = $this->prepareVacancyStatusAttributesTask->run($applied, $vacancy, [], $sentAt);
            $vacancy = $this->updateVacancyTask->run($vacancyId, $attributes);
            $this->createVacancyStatusNoteTask->run($vacancyId, $applied, null, null, $sentAt);

            return $vacancy;
        });
    }
}
