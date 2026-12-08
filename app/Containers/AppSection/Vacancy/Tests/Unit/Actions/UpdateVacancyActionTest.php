<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Actions;

use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Actions\UpdateVacancyAction;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(UpdateVacancyAction::class)]
final class UpdateVacancyActionTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testUpdatesVacancyAttributes(): void
    {
        $vacancy = Vacancy::factory()->createOne(['location' => 'Київ']);

        $result = app(UpdateVacancyAction::class)->run($vacancy->id, ['location' => 'Львів']);

        $this->assertTrue($result->relationLoaded('company'));
        $this->assertTrue($result->relationLoaded('vacancySources'));
        $this->assertSame('Львів', $result->location);
    }

    /**
     * @return void
     */
    public function testIgnoresStatusAndStatusChangedAt(): void
    {
        $applied = Status::factory()->createOne(['name' => 'Applied']);
        $interview = Status::factory()->createOne(['name' => 'Interview']);
        $vacancy = Vacancy::factory()->createOne(['status_id' => $applied->id, 'status_changed_at' => '2026-12-01 09:00:00']);

        $result = app(UpdateVacancyAction::class)->run($vacancy->id, [
            'status_id' => $interview->id,
            'status_changed_at' => '2026-12-10 10:00:00',
            'location' => 'Львів',
        ]);

        $this->assertSame('Applied', $result->status->name);
        $this->assertSame('Львів', $result->location);
        $this->assertDatabaseHas(Vacancy::class, ['id' => $vacancy->id, 'status_id' => $applied->id, 'status_changed_at' => '2026-12-01 09:00:00']);
    }
}
