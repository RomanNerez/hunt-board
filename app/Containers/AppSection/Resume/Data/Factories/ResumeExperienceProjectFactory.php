<?php

namespace App\Containers\AppSection\Resume\Data\Factories;

use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Ship\Parents\Factories\Factory as ParentFactory;

/**
 * @template TModel of ResumeExperienceProject
 *
 * @extends ParentFactory<TModel>
 */
final class ResumeExperienceProjectFactory extends ParentFactory
{
    /**
     * @var class-string<TModel>
     */
    protected $model = ResumeExperienceProject::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'resume_experience_id' => ResumeExperience::factory(),
            'name' => fake()->words(2, true),
            'role' => null,
            'description' => null,
            'sort_order' => 0,
            'is_visible' => true,
        ];
    }

    /**
     * @param int $count
     *
     * @return static
     */
    public function withStacks(int $count = 3): static
    {
        return $this->afterCreating(static function (ResumeExperienceProject $record) use ($count): void {
            foreach (Stack::factory()->count($count)->create()->values() as $sort => $stack) {
                $record->stacks()->attach($stack->id, ['sort' => $sort]);
            }
        });
    }
}
