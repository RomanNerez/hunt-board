<?php

namespace App\Containers\AppSection\Resume\Data\Factories;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Ship\Parents\Factories\Factory as ParentFactory;

/**
 * @template TModel of VacancyResume
 *
 * @extends ParentFactory<TModel>
 */
final class VacancyResumeFactory extends ParentFactory
{
    /**
     * @var class-string<TModel>
     */
    protected $model = VacancyResume::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vacancy_id' => Vacancy::factory(),
            'resume_id' => Resume::factory()->application(),
            'sent_at' => null,
        ];
    }

    /**
     * @param string $sentAt
     *
     * @return static
     */
    public function sent(string $sentAt = '2026-11-20'): static
    {
        return $this->state(['sent_at' => $sentAt]);
    }
}
