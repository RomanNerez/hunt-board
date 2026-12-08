<?php

namespace App\Containers\AppSection\Resume\Actions;

use App\Containers\AppSection\Resume\Actions\Concerns\ResolvesStackNames;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\CreateVacancyResumeTask;
use App\Containers\AppSection\Resume\Tasks\EnsureVacancyHasNoSentResumeTask;
use App\Containers\AppSection\Resume\Tasks\ParseResumeJsonTask;
use App\Containers\AppSection\Stack\Tasks\FindOrCreateStacksByNamesTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateVacancyResumeFromJsonAction extends ParentAction
{
    use ResolvesStackNames;

    /**
     * @param EnsureVacancyHasNoSentResumeTask $ensureVacancyHasNoSentResumeTask
     * @param ParseResumeJsonTask $parseResumeJsonTask
     * @param FindOrCreateStacksByNamesTask $findOrCreateStacksByNamesTask
     * @param CreateResumeAction $createResumeAction
     * @param CreateVacancyResumeTask $createVacancyResumeTask
     */
    public function __construct(
        private readonly EnsureVacancyHasNoSentResumeTask $ensureVacancyHasNoSentResumeTask,
        private readonly ParseResumeJsonTask $parseResumeJsonTask,
        private readonly FindOrCreateStacksByNamesTask $findOrCreateStacksByNamesTask,
        private readonly CreateResumeAction $createResumeAction,
        private readonly CreateVacancyResumeTask $createVacancyResumeTask,
    ) {
    }

    /**
     * @param int $userId
     * @param int $vacancyId
     * @param string $json
     *
     * @return Resume
     *
     * @throws ValidationException
     * @throws ResumeLocked
     * @throws \Throwable
     */
    public function run(int $userId, int $vacancyId, string $json): Resume
    {
        return DB::transaction(function () use ($userId, $vacancyId, $json): Resume {
            $this->ensureVacancyHasNoSentResumeTask->run($userId, $vacancyId);

            $data = $this->resolveStackNames($this->findOrCreateStacksByNamesTask, $this->parseResumeJsonTask->run($json));
            $resume = $this->createResumeAction->run($userId, [...$data, 'kind' => ResumeKind::Application]);

            $this->createVacancyResumeTask->run($vacancyId, $resume->id);

            return $resume;
        });
    }
}
