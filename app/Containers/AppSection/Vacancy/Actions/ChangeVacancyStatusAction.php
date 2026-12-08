<?php

namespace App\Containers\AppSection\Vacancy\Actions;

use App\Containers\AppSection\Status\Tasks\FindStatusByIdTask;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tasks\CreateVacancyStatusNoteTask;
use App\Containers\AppSection\Vacancy\Tasks\FindVacancyByIdTask;
use App\Containers\AppSection\Vacancy\Tasks\PrepareVacancyStatusAttributesTask;
use App\Containers\AppSection\Vacancy\Tasks\UpdateVacancyTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class ChangeVacancyStatusAction extends ParentAction
{
    /**
     * @param FindVacancyByIdTask $findVacancyByIdTask
     * @param FindStatusByIdTask $findStatusByIdTask
     * @param PrepareVacancyStatusAttributesTask $prepareVacancyStatusAttributesTask
     * @param UpdateVacancyTask $updateVacancyTask
     * @param CreateVacancyStatusNoteTask $createVacancyStatusNoteTask
     */
    public function __construct(
        private readonly FindVacancyByIdTask $findVacancyByIdTask,
        private readonly FindStatusByIdTask $findStatusByIdTask,
        private readonly PrepareVacancyStatusAttributesTask $prepareVacancyStatusAttributesTask,
        private readonly UpdateVacancyTask $updateVacancyTask,
        private readonly CreateVacancyStatusNoteTask $createVacancyStatusNoteTask,
    ) {
    }

    /**
     * @param int $vacancyId
     * @param array<string, mixed> $data
     *
     * @return Vacancy
     *
     * @throws \Throwable
     */
    public function run(int $vacancyId, array $data): Vacancy
    {
        $comment = $data['comment'] ?? null;
        $statusId = is_numeric($data['status_id'] ?? null) ? (int) $data['status_id'] : 0;
        /** @var array<string, mixed> $statusInput */
        $statusInput = Arr::only($data, ['event_at', 'next_action_at']);

        return DB::transaction(function () use ($vacancyId, $statusId, $statusInput, $comment): Vacancy {
            $now = CarbonImmutable::now();
            $vacancy = $this->findVacancyByIdTask->run($vacancyId);
            $status = $this->findStatusByIdTask->run($statusId);
            $attributes = $this->prepareVacancyStatusAttributesTask->run($status, $vacancy, $statusInput, $now);

            $vacancy = $this->updateVacancyTask->run($vacancyId, $attributes);
            $this->createVacancyStatusNoteTask->run(
                $vacancyId,
                $status,
                $attributes['event_at'],
                is_string($comment) ? $comment : null,
                $now,
            );

            return $vacancy->load(Vacancy::DISPLAY_RELATIONS);
        });
    }
}
