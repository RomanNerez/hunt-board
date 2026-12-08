<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Listeners;

use App\Containers\AppSection\Resume\Actions\MarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Actions\UnmarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Events\VacancyResumeMarkedSent;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Listeners\MoveVacancyToAppliedListener;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(MoveVacancyToAppliedListener::class)]
final class MoveVacancyToAppliedListenerTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testListensToVacancyResumeMarkedSent(): void
    {
        Event::fake();

        Event::assertListening(VacancyResumeMarkedSent::class, MoveVacancyToAppliedListener::class);
    }

    /**
     * @return void
     */
    public function testMarkingResumeSentMovesSavedVacancyToAppliedAndUnmarkingKeepsIt(): void
    {
        $saved = Status::query()->where('name', 'Збережена')->sole();
        $applied = Status::query()->where('name', 'Відгукнувся')->sole();
        $vacancy = Vacancy::factory()->createOne(['status_id' => $saved->id]);
        $link = VacancyResume::factory()->createOne(['vacancy_id' => $vacancy->id]);

        app(MarkVacancyResumeSentAction::class)->run($link->resume_id, CarbonImmutable::parse('2026-12-10 09:00'));

        $vacancy->refresh();
        $this->assertSame($applied->id, $vacancy->status_id);
        $this->assertSame('2026-12-17 09:00:00', $vacancy->next_action_at?->toDateTimeString());

        app(UnmarkVacancyResumeSentAction::class)->run($link->resume_id);

        $this->assertSame($applied->id, $vacancy->refresh()->status_id);
    }
}
