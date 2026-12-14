<?php

namespace App\Containers\AppSection\Resume\Data\Repositories;

use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Ship\Parents\Repositories\Repository as ParentRepository;

/**
 * @template TModel of CareerReference
 *
 * @extends ParentRepository<TModel>
 */
final class CareerReferenceRepository extends ParentRepository
{
    /**
     * @return class-string<CareerReference>
     */
    public function model(): string
    {
        return CareerReference::class;
    }
}
