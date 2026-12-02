<?php

namespace App\Containers\AppSection\Resume\Actions;

use App\Containers\AppSection\Resume\Actions\Concerns\ResolvesStackNames;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\ParseResumeJsonTask;
use App\Containers\AppSection\Stack\Tasks\FindOrCreateStacksByNamesTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateResumeFromJsonAction extends ParentAction
{
    use ResolvesStackNames;

    /**
     * @param ParseResumeJsonTask $parseResumeJsonTask
     * @param FindOrCreateStacksByNamesTask $findOrCreateStacksByNamesTask
     * @param CreateResumeAction $createResumeAction
     */
    public function __construct(
        private readonly ParseResumeJsonTask $parseResumeJsonTask,
        private readonly FindOrCreateStacksByNamesTask $findOrCreateStacksByNamesTask,
        private readonly CreateResumeAction $createResumeAction,
    ) {
    }

    /**
     * @param int $userId
     * @param string $json
     *
     * @return Resume
     *
     * @throws ValidationException
     * @throws \Throwable
     */
    public function run(int $userId, string $json): Resume
    {
        return DB::transaction(function () use ($userId, $json): Resume {
            $data = $this->resolveStackNames($this->findOrCreateStacksByNamesTask, $this->parseResumeJsonTask->run($json));

            return $this->createResumeAction->run($userId, [...$data, 'kind' => ResumeKind::Master]);
        });
    }
}
