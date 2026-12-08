<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Actions;

use Apiato\Core\Repositories\Exceptions\ResourceNotFound;
use App\Containers\AppSection\Resume\Actions\MarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Actions\UnmarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Events\VacancyResumeMarkedSent;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\EnsureResumeIsNotLockedTask;
use App\Containers\AppSection\Resume\Tasks\UpdateVacancyResumeTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(MarkVacancyResumeSentAction::class)]
#[CoversClass(UnmarkVacancyResumeSentAction::class)]
#[CoversClass(UpdateVacancyResumeTask::class)]
#[CoversClass(EnsureResumeIsNotLockedTask::class)]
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

        $this->assertSame('2026-11-25 14:30:00', $link->refresh()->sent_at?->toDateTimeString());
        $this->assertTrue($link->resume->refresh()->isSent());
        $this->assertNull($other->refresh()->sent_at);
    }

    /**
     * @return void
     */
    public function testMarkDispatchesVacancyResumeMarkedSent(): void
    {
        Event::fake([VacancyResumeMarkedSent::class]);
        $link = VacancyResume::factory()->createOne();

        app(MarkVacancyResumeSentAction::class)->run($link->resume_id, CarbonImmutable::parse('2026-12-10 09:00'));

        Event::assertDispatched(
            VacancyResumeMarkedSent::class,
            static fn (VacancyResumeMarkedSent $event): bool => $event->vacancyId === $link->vacancy_id
                && '2026-12-10 09:00:00' === $event->sentAt->toDateTimeString(),
        );
    }

    /**
     * @return void
     */
    public function testLockedCopyDispatchesNothing(): void
    {
        Event::fake([VacancyResumeMarkedSent::class]);
        $sent = VacancyResume::factory()->sent('2026-11-20')->createOne();
        $sibling = $this->createSibling($sent);

        try {
            app(MarkVacancyResumeSentAction::class)->run($sibling->resume_id, CarbonImmutable::parse('2026-11-25'));
            $this->fail('Sibling of a sent copy was marked as sent.');
        } catch (ResumeLocked $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        Event::assertNotDispatched(VacancyResumeMarkedSent::class);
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

    /**
     * @return void
     */
    public function testSiblingOfSentCopyCannotBeMarked(): void
    {
        $sent = VacancyResume::factory()->sent('2026-11-20')->createOne();
        $sibling = $this->createSibling($sent);

        try {
            app(MarkVacancyResumeSentAction::class)->run($sibling->resume_id, CarbonImmutable::parse('2026-11-25'));
            $this->fail('Sibling of a sent copy was marked as sent.');
        } catch (ResumeLocked $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertNull($sibling->refresh()->sent_at);
    }

    /**
     * @return void
     */
    public function testUnmarkUnlocksSiblings(): void
    {
        $sent = VacancyResume::factory()->sent('2026-11-20')->createOne();
        $sibling = $this->createSibling($sent);

        app(UnmarkVacancyResumeSentAction::class)->run($sent->resume_id);
        app(MarkVacancyResumeSentAction::class)->run($sibling->resume_id, CarbonImmutable::parse('2026-11-25'));

        $this->assertSame('2026-11-25', $sibling->refresh()->sent_at?->toDateString());
        $this->assertNull($sent->refresh()->sent_at);
    }

    /**
     * @return void
     */
    public function testCopySentByOtherUserDoesNotBlockMarking(): void
    {
        $foreign = VacancyResume::factory()->sent('2026-11-20')->createOne();
        $own = VacancyResume::factory()->createOne(['vacancy_id' => $foreign->vacancy_id]);

        app(MarkVacancyResumeSentAction::class)->run($own->resume_id, CarbonImmutable::parse('2026-11-25'));

        $this->assertSame('2026-11-25', $own->refresh()->sent_at?->toDateString());
    }

    /**
     * @param VacancyResume $link
     *
     * @return VacancyResume
     */
    private function createSibling(VacancyResume $link): VacancyResume
    {
        return VacancyResume::factory()->createOne([
            'vacancy_id' => $link->vacancy_id,
            'resume_id' => Resume::factory()->application()->createOne(['user_id' => $link->resume->user_id])->id,
        ]);
    }
}
