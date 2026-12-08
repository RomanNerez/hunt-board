<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Actions;

use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Actions\ChangeVacancyStatusAction;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Models\VacancyNote;
use App\Containers\AppSection\Vacancy\Tasks\CreateVacancyStatusNoteTask;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ChangeVacancyStatusAction::class)]
#[CoversClass(CreateVacancyStatusNoteTask::class)]
final class ChangeVacancyStatusActionTest extends UnitTestCase
{
    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00'));
    }

    /**
     * @return void
     */
    public function testChangesStatusAndStatusChangedAt(): void
    {
        $applied = Status::factory()->stage(StatusStage::APPLIED)->createOne(['name' => 'Applied']);
        $offer = Status::factory()->stage(StatusStage::OFFER)->followUpDays(2)->createOne(['name' => 'Offer']);
        $vacancy = Vacancy::factory()->createOne(['status_id' => $applied->id, 'status_changed_at' => '2026-12-01 09:00:00']);

        $result = app(ChangeVacancyStatusAction::class)->run($vacancy->id, ['status_id' => $offer->id]);

        $this->assertSame('Offer', $result->status->name);
        $this->assertTrue($result->relationLoaded('company'));
        $this->assertSame('2026-12-10 10:00:00', $result->status_changed_at?->toDateTimeString());
        $this->assertSame('2026-12-12 10:00:00', $result->next_action_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testCreatesNoteWithEventDateAndComment(): void
    {
        $screening = Status::query()->where('name', 'HR-скринінг')->sole();
        $vacancy = Vacancy::factory()->createOne();

        app(ChangeVacancyStatusAction::class)->run($vacancy->id, [
            'status_id' => $screening->id,
            'event_at' => '2026-12-12 14:00:00',
            'comment' => 'Zoom з Ольгою <b>!</b>',
        ]);

        $note = VacancyNote::query()->where('vacancy_id', $vacancy->id)->sole();

        $this->assertSame('Статус: HR-скринінг', $note->title);
        $this->assertSame('<p>Подія: 12.12.2026 14:00</p><p>Zoom з Ольгою &lt;b&gt;!&lt;/b&gt;</p>', $note->body);
        $this->assertSame('2026-12-10 10:00:00', $note->occurred_at->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testCreatesNoteWithoutEventDateAndComment(): void
    {
        $offer = Status::query()->where('name', 'Офер')->sole();
        $vacancy = Vacancy::factory()->createOne();

        app(ChangeVacancyStatusAction::class)->run($vacancy->id, ['status_id' => $offer->id, 'comment' => '']);

        $note = VacancyNote::query()->where('vacancy_id', $vacancy->id)->sole();

        $this->assertSame('Статус: Офер', $note->title);
        $this->assertSame('<p>Статус змінено на «Офер».</p>', $note->body);
    }

    /**
     * @return void
     */
    public function testSameStatusKeepsStatusChangedAtAndUpdatesEventDate(): void
    {
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->followUpDays(3)->createOne();
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $screening->id,
            'status_changed_at' => '2026-12-09 10:00:00',
            'event_at' => '2026-12-12 14:00:00',
        ]);

        $result = app(ChangeVacancyStatusAction::class)->run($vacancy->id, ['status_id' => $screening->id, 'event_at' => '2026-12-13 11:00:00']);

        $this->assertSame('2026-12-09 10:00:00', $result->status_changed_at?->toDateTimeString());
        $this->assertSame('2026-12-13 11:00:00', $result->event_at?->toDateTimeString());
        $this->assertSame('2026-12-16 11:00:00', $result->next_action_at?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testFinalStatusClearsDates(): void
    {
        $interview = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->createOne();
        $rejected = Status::factory()->stage(StatusStage::REJECTED)->createOne();
        $vacancy = Vacancy::factory()->createOne([
            'status_id' => $interview->id,
            'event_at' => '2026-12-12 14:00:00',
            'next_action_at' => '2026-12-15 14:00:00',
        ]);

        $result = app(ChangeVacancyStatusAction::class)->run($vacancy->id, ['status_id' => $rejected->id, 'next_action_at' => '2026-12-20 10:00:00']);

        $this->assertSame($rejected->id, $result->status_id);
        $this->assertNull($result->event_at);
        $this->assertNull($result->next_action_at);
    }

    /**
     * @return void
     */
    public function testMissingRequiredEventDateKeepsStatusAndCreatesNoNote(): void
    {
        $applied = Status::factory()->stage(StatusStage::APPLIED)->createOne();
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->createOne();
        $vacancy = Vacancy::factory()->createOne(['status_id' => $applied->id]);

        try {
            app(ChangeVacancyStatusAction::class)->run($vacancy->id, ['status_id' => $screening->id]);
            $this->fail('Status requiring an event date was set without one.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('event_at', $exception->errors());
        }

        $this->assertSame($applied->id, $vacancy->refresh()->status_id);
        $this->assertDatabaseMissing(VacancyNote::class, ['vacancy_id' => $vacancy->id]);
    }
}
