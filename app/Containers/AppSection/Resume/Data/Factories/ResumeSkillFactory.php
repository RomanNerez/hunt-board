<?php

namespace App\Containers\AppSection\Resume\Data\Factories;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Ship\Parents\Factories\Factory as ParentFactory;

/**
 * @template TModel of ResumeSkill
 *
 * @extends ParentFactory<TModel>
 */
final class ResumeSkillFactory extends ParentFactory
{
    /**
     * @var class-string<TModel>
     */
    protected $model = ResumeSkill::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'resume_id' => Resume::factory(),
            'category' => fake()->word(),
            'sort_order' => 0,
            'is_visible' => true,
        ];
    }
}
