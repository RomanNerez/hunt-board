<?php

namespace App\Containers\AppSection\Resume\Data\Factories;

use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Factories\Factory as ParentFactory;

/**
 * @template TModel of CareerReference
 *
 * @extends ParentFactory<TModel>
 */
final class CareerReferenceFactory extends ParentFactory
{
    /**
     * @var class-string<TModel>
     */
    protected $model = CareerReference::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'content' => '# ' . fake()->company() . "\n\n" . fake()->paragraph(),
        ];
    }
}
