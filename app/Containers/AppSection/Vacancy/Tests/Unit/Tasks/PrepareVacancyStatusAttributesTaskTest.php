<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Tasks;

use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tasks\PrepareVacancyStatusAttributesTask;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PrepareVacancyStatusAttributesTask::class)]
final class PrepareVacancyStatusAttributesTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testFinalStageClearsEventAndNextActionDates(): void
    {
        $rejected = Status::factory()->stage(StatusStage::REJECTED)->createOne();

        $attributes = $this->prepare($rejected, null, [
            'event_at' => '2026-12-12 14:00:00',
            'next_action_at' => '2026-12-15 14:00:00',
        ]);

        $this->assertNull($attributes['event_at']);
        $this->assertNull($attributes['next_action_at']);
    }

    /**
     * @return void
     */
    public function testStatusWithoutEventDateClearsEventDate(): void
    {
        $offer = Status::factory()->stage(StatusStage::OFFER)->createOne();

        $attributes = $this->prepare($offer, null, ['event_at' => '2026-12-12 14:00:00']);

        $this->assertNull($attributes['event_at']);
    }

    /**
     * @return void
     */
    public function testMissingRequiredEventDateIsRejected(): void
    {
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->createOne();

        try {
            $this->prepare($screening, null, ['event_at' => null]);
            $this->fail('Missing event date was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(['event_at' => [PrepareVacancyStatusAttributesTask::EVENT_AT_REQUIRED_MESSAGE]], $exception->errors());
        }
    }

    /**
     * @return void
     */
    public function testSuggestsNextActionFromEventDate(): void
    {
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->followUpDays(3)->createOne();

        $attributes = $this->prepare($screening, null, ['event_at' => '2026-12-12 14:00:00']);

        $this->assertSame('2026-12-12 14:00:00', $attributes['event_at']?->toDateTimeString());
        $this->assertSame('2026-12-15 14:00:00', $attributes['next_action_at']?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testKeepsExplicitNextActionIncludingEmptyOne(): void
    {
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->followUpDays(3)->createOne();

        $custom = $this->prepare($screening, null, ['event_at' => '2026-12-12 14:00:00', 'next_action_at' => '2026-12-19 10:00:00']);
        $cleared = $this->prepare($screening, null, ['event_at' => '2026-12-12 14:00:00', 'next_action_at' => null]);

        $this->assertSame('2026-12-19 10:00:00', $custom['next_action_at']?->toDateTimeString());
        $this->assertNull($cleared['next_action_at']);
    }

    /**
     * @return void
     */
    public function testSetsStatusChangedAtOnlyWhenStatusChanges(): void
    {
        $screening = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->createOne();
        $applied = Status::factory()->stage(StatusStage::APPLIED)->createOne();
        $vacancy = Vacancy::factory()->createOne(['status_id' => $screening->id]);

        $created = $this->prepare($screening, null, ['event_at' => '2026-12-12 14:00:00']);
        $same = $this->prepare($screening, $vacancy, ['event_at' => '2026-12-13 11:00:00']);
        $changed = $this->prepare($applied, $vacancy, []);

        $this->assertSame('2026-12-10 10:00:00', ($created['status_changed_at'] ?? null)?->toDateTimeString());
        $this->assertArrayNotHasKey('status_changed_at', $same);
        $this->assertSame('2026-12-10 10:00:00', ($changed['status_changed_at'] ?? null)?->toDateTimeString());
        $this->assertSame($applied->id, $changed['status_id']);
    }

    /**
     * @param Status $status
     * @param Vacancy|null $current
     * @param array<string, mixed> $input
     *
     * @return array{status_id: int, event_at: CarbonImmutable|null, next_action_at: CarbonImmutable|null, status_changed_at?: CarbonImmutable}
     */
    private function prepare(Status $status, Vacancy|null $current, array $input): array
    {
        return app(PrepareVacancyStatusAttributesTask::class)->run($status, $current, $input, CarbonImmutable::parse('2026-12-10 10:00'));
    }
}
