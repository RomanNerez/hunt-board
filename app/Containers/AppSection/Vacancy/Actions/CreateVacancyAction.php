<?php

namespace App\Containers\AppSection\Vacancy\Actions;

use App\Containers\AppSection\Status\Tasks\FindStatusByIdTask;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tasks\CreateVacancyTask;
use App\Containers\AppSection\Vacancy\Tasks\PrepareVacancyStatusAttributesTask;
use App\Containers\AppSection\Vacancy\Tasks\ReplaceVacancySourcesTask;
use App\Containers\AppSection\Vacancy\Tasks\SyncVacancyContactsTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class CreateVacancyAction extends ParentAction
{
    /**
     * @param CreateVacancyTask $createVacancyTask
     * @param ReplaceVacancySourcesTask $replaceVacancySourcesTask
     * @param SyncVacancyContactsTask $syncVacancyContactsTask
     * @param FindStatusByIdTask $findStatusByIdTask
     * @param PrepareVacancyStatusAttributesTask $prepareVacancyStatusAttributesTask
     */
    public function __construct(
        private readonly CreateVacancyTask $createVacancyTask,
        private readonly ReplaceVacancySourcesTask $replaceVacancySourcesTask,
        private readonly SyncVacancyContactsTask $syncVacancyContactsTask,
        private readonly FindStatusByIdTask $findStatusByIdTask,
        private readonly PrepareVacancyStatusAttributesTask $prepareVacancyStatusAttributesTask,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return Vacancy
     *
     * @throws \Throwable
     */
    public function run(array $data): Vacancy
    {
        /** @var list<array<string, mixed>> $sources */
        $sources = Arr::pull($data, 'sources') ?? [];
        $contactIds = $this->contactIds(Arr::pull($data, 'contacts'));
        /** @var array<string, mixed> $statusInput */
        $statusInput = Arr::only($data, ['event_at', 'next_action_at']);
        /** @var array<string, mixed> $data */
        $data = Arr::except($data, ['event_at', 'next_action_at', 'status_changed_at']);
        $statusId = is_numeric($data['status_id'] ?? null) ? (int) $data['status_id'] : 0;

        return DB::transaction(function () use ($data, $statusId, $statusInput, $sources, $contactIds): Vacancy {
            $status = $this->findStatusByIdTask->run($statusId);
            $vacancy = $this->createVacancyTask->run([
                ...$data,
                ...$this->prepareVacancyStatusAttributesTask->run($status, null, $statusInput, CarbonImmutable::now()),
            ]);

            $this->replaceVacancySourcesTask->run($vacancy, $sources);
            $this->syncVacancyContactsTask->run($vacancy, $contactIds);

            return $vacancy->load(Vacancy::DISPLAY_RELATIONS);
        });
    }

    /**
     * @param mixed $contacts
     *
     * @return list<int>
     */
    private function contactIds(mixed $contacts): array
    {
        $ids = [];

        foreach (is_array($contacts) ? $contacts : [] as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }
}
