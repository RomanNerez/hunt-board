<?php

namespace App\Containers\AppSection\Resume\Data\Repositories;

use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Ship\Parents\Repositories\Repository as ParentRepository;

/**
 * @template TModel of VacancyResume
 *
 * @extends ParentRepository<TModel>
 */
final class VacancyResumeRepository extends ParentRepository
{
    /**
     * @return class-string<VacancyResume>
     */
    public function model(): string
    {
        return VacancyResume::class;
    }
}
