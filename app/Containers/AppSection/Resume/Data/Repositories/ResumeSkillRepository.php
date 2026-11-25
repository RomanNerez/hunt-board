<?php

namespace App\Containers\AppSection\Resume\Data\Repositories;

use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Ship\Parents\Repositories\Repository as ParentRepository;

/**
 * @template TModel of ResumeSkill
 *
 * @extends ParentRepository<TModel>
 */
final class ResumeSkillRepository extends ParentRepository
{
    /**
     * @return class-string<ResumeSkill>
     */
    public function model(): string
    {
        return ResumeSkill::class;
    }
}
