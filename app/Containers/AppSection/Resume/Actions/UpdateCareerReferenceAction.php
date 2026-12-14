<?php

namespace App\Containers\AppSection\Resume\Actions;

use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Tasks\SaveCareerReferenceTask;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class UpdateCareerReferenceAction extends ParentAction
{
    /**
     * @var int
     */
    public const MAX_LENGTH = 200000;

    /**
     * @param SaveCareerReferenceTask $saveCareerReferenceTask
     */
    public function __construct(
        private readonly SaveCareerReferenceTask $saveCareerReferenceTask,
    ) {
    }

    /**
     * @param int $userId
     * @param string $content
     *
     * @return CareerReference
     *
     * @throws ValidationException
     * @throws \Throwable
     */
    public function run(int $userId, string $content): CareerReference
    {
        Validator::make(['content' => $content], ['content' => ['string', 'max:' . self::MAX_LENGTH]])->validate();

        return DB::transaction(fn (): CareerReference => $this->saveCareerReferenceTask->run($userId, $content));
    }
}
