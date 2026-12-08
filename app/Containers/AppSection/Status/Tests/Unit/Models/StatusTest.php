<?php

namespace App\Containers\AppSection\Status\Tests\Unit\Models;

use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Status\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Status::class)]
final class StatusTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testSuggestsNextActionFromEventDate(): void
    {
        $status = Status::factory()->stage(StatusStage::INTERVIEWING)->requiresEventDate()->followUpDays(3)->makeOne();

        $suggested = $status->suggestNextActionAt(CarbonImmutable::parse('2026-12-12 14:00'), CarbonImmutable::parse('2026-12-10 10:00'));

        $this->assertSame('2026-12-15 14:00:00', $suggested?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testSuggestsNextActionFromNowWithoutEventDate(): void
    {
        $status = Status::factory()->stage(StatusStage::OFFER)->followUpDays(2)->makeOne();

        $suggested = $status->suggestNextActionAt(null, CarbonImmutable::parse('2026-12-10 10:00'));

        $this->assertSame('2026-12-12 10:00:00', $suggested?->toDateTimeString());
    }

    /**
     * @return void
     */
    public function testSuggestsNothingWithoutFollowUpInterval(): void
    {
        $status = Status::factory()->stage(StatusStage::SAVED)->makeOne();

        $this->assertNull($status->suggestNextActionAt(CarbonImmutable::parse('2026-12-12 14:00'), CarbonImmutable::now()));
    }

    /**
     * @return void
     */
    public function testSuggestsNothingForFinalStage(): void
    {
        $status = Status::factory()->stage(StatusStage::REJECTED)->followUpDays(3)->makeOne();

        $this->assertTrue($status->isFinal());
        $this->assertNull($status->suggestNextActionAt(CarbonImmutable::parse('2026-12-12 14:00'), CarbonImmutable::now()));
    }
}
