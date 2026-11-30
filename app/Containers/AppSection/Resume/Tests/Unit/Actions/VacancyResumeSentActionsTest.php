<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Actions;

use Apiato\Core\Repositories\Exceptions\ResourceNotFound;
use App\Containers\AppSection\Resume\Actions\MarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Actions\UnmarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\UpdateVacancyResumeTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(MarkVacancyResumeSentAction::class)]
#[CoversClass(UnmarkVacancyResumeSentAction::class)]
#[CoversClass(UpdateVacancyResumeTask::class)]
final class VacancyResumeSentActionsTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testMarkStoresSentDate(): void
    {
        $link = VacancyResume::factory()->createOne();
        $other = VacancyResume::factory()->createOne();

        app(MarkVacancyResumeSentAction::class)->run($link->resume_id, CarbonImmutable::parse('2026-11-25 14:30'));

        $this->assertSame('2026-11-25', $link->refresh()->sent_at?->toDateString());
        $this->assertTrue($link->resume->refresh()->isSent());
        $this->assertNull($other->refresh()->sent_at);
    }

    /**
     * @return void
     */
    public function testUnmarkClearsSentDate(): void
    {
        $link = VacancyResume::factory()->sent('2026-11-20')->createOne();

        app(UnmarkVacancyResumeSentAction::class)->run($link->resume_id);

        $this->assertNull($link->refresh()->sent_at);
        $this->assertFalse($link->resume->refresh()->isSent());
    }

    /**
     * @return void
     */
    public function testResumeWithoutVacancyCannotBeMarked(): void
    {
        $master = Resume::factory()->master()->createOne();

        $this->expectException(ResourceNotFound::class);

        app(MarkVacancyResumeSentAction::class)->run($master->id, CarbonImmutable::now());
    }
}
