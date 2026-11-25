<?php

namespace App\Containers\AppSection\Resume\Actions;

use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Tasks\DeleteResumeTask;
use App\Containers\AppSection\Resume\Tasks\EnsureResumeIsNotLockedTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Facades\DB;

final class DeleteResumeAction extends ParentAction
{
    /**
     * @param EnsureResumeIsNotLockedTask $ensureResumeIsNotLockedTask
     * @param DeleteResumeTask $deleteResumeTask
     */
    public function __construct(
        private readonly EnsureResumeIsNotLockedTask $ensureResumeIsNotLockedTask,
        private readonly DeleteResumeTask $deleteResumeTask,
    ) {
    }

    /**
     * @param int $id
     *
     * @return bool
     *
     * @throws ResumeLocked
     * @throws \Throwable
     */
    public function run(int $id): bool
    {
        $this->ensureResumeIsNotLockedTask->run($id);

        return DB::transaction(fn (): bool => $this->deleteResumeTask->run($id));
    }
}
