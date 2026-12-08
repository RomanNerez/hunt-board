<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Actions;

use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Actions\MoveVacancyToAppliedAction;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Models\VacancyNote;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(MoveVacancyToAppliedAction::class)]
final class MoveVacancyToAppliedActionTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testMovesSavedVacancyToAppliedWithFollowUpFromSentAt(): void
    {
        $saved = $this->starterStatus('Збережена');
        $vacancy = Vacancy::factory()->createOne(['status_id' => $saved->id]);

        $result = app(MoveVacancyToAppliedAction::class)->run($vacancy->id, CarbonImmutable::parse('2026-12-10 09:00'));

        $this->assertSame($this->starterStatus('Відгукнувся')->id, $result->status_id);
        $this->assertSame('2026-12-17 09:00:00', $result->next_action_at?->toDateTimeString());
        $this->assertSame('2026-12-10 09:00:00', $result->status_changed_at?->toDateTimeString());
        $this->assertDatabaseHas(VacancyNote::class, ['vacancy_id' => $vacancy->id, 'title' => 'Статус: Відгукнувся']);
    }

    /**
     * @return void
     */
    public function testLeavesVacancyBeyondSavedStageUnchanged(): void
    {
        $screening = $this->starterStatus('HR-скринінг');
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $screening->id,
            'event_at' => '2026-12-12 14:00:00',
            'next_action_at' => '2026-12-15 14:00:00',
            'status_changed_at' => '2026-12-01 10:00:00',
        ]);

        app(MoveVacancyToAppliedAction::class)->run($vacancy->id, CarbonImmutable::parse('2026-12-10 09:00'));

        $vacancy->refresh();

        $this->assertSame($screening->id, $vacancy->status_id);
        $this->assertSame('2026-12-12 14:00:00', $vacancy->event_at?->toDateTimeString());
        $this->assertSame('2026-12-15 14:00:00', $vacancy->next_action_at?->toDateTimeString());
        $this->assertSame('2026-12-01 10:00:00', $vacancy->status_changed_at?->toDateTimeString());
        $this->assertDatabaseMissing(VacancyNote::class, ['vacancy_id' => $vacancy->id]);
    }

    /**
     * @return void
     */
    public function testLeavesVacancyUnchangedWithoutAppliedStatus(): void
    {
        Status::query()->where('stage', StatusStage::APPLIED->value)->delete();
        $saved = $this->starterStatus('Збережена');
        $vacancy = Vacancy::factory()->createOne(['status_id' => $saved->id]);

        app(MoveVacancyToAppliedAction::class)->run($vacancy->id, CarbonImmutable::parse('2026-12-10 09:00'));

        $this->assertSame($saved->id, $vacancy->refresh()->status_id);
        $this->assertNull($vacancy->next_action_at);
        $this->assertDatabaseMissing(VacancyNote::class, ['vacancy_id' => $vacancy->id]);
    }

    /**
     * @param string $name
     *
     * @return Status
     */
    private function starterStatus(string $name): Status
    {
        return Status::query()->where('name', $name)->sole();
    }
}
