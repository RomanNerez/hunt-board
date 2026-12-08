<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Tasks;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tasks\GetApplicationCountsByDayTask;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(GetApplicationCountsByDayTask::class)]
final class GetApplicationCountsByDayTaskTest extends UnitTestCase
{
    /**
     * @var User
     */
    private User $user;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
    }

    /**
     * @return void
     */
    public function testCountsVacanciesAppliedOnTheSameDay(): void
    {
        $this->createCopy(Vacancy::factory()->createOne(), $this->user, '2026-12-10');
        $this->createCopy(Vacancy::factory()->createOne(), $this->user, '2026-12-10');

        $this->assertSame(['2026-12-10' => 2], $this->countsFor($this->user));
    }

    /**
     * @return void
     */
    public function testCountsVacanciesAppliedOnTheSameDayAtDifferentTimes(): void
    {
        $this->createCopy(Vacancy::factory()->createOne(), $this->user, '2026-12-10 09:15:00');
        $this->createCopy(Vacancy::factory()->createOne(), $this->user, '2026-12-10 18:40:00');

        $this->assertSame(['2026-12-10' => 2], $this->countsFor($this->user));
    }

    /**
     * @return void
     */
    public function testCountsApplicationSentDuringLastDayOfPeriod(): void
    {
        $this->createCopy(Vacancy::factory()->createOne(), $this->user, '2026-12-10 13:03:00');

        $this->assertSame(['2026-12-10' => 1], $this->countsFor($this->user));
    }

    /**
     * @return void
     */
    public function testIgnoresUnsentCopies(): void
    {
        $this->createCopy(Vacancy::factory()->createOne(), $this->user);

        $this->assertSame([], $this->countsFor($this->user));
    }

    /**
     * @return void
     */
    public function testIgnoresCopiesOfOtherUsers(): void
    {
        $this->createCopy(Vacancy::factory()->createOne(), User::factory()->createOne(), '2026-12-10');

        $this->assertSame([], $this->countsFor($this->user));
    }

    /**
     * @return void
     */
    public function testCountsVacancyOnceOnItsEarliestSentDate(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        $this->createCopy($vacancy, $this->user, '2026-12-03');
        $this->createCopy($vacancy, $this->user, '2026-12-05');

        $this->assertSame(['2026-12-03' => 1], $this->countsFor($this->user));
    }

    /**
     * @return void
     */
    public function testExcludesApplicationMadeBeforePeriodEvenWithLaterCopy(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        $this->createCopy($vacancy, $this->user, '2025-12-07');
        $this->createCopy($vacancy, $this->user, '2026-12-05');

        $this->assertSame([], $this->countsFor($this->user));
    }

    /**
     * @param User $user
     *
     * @return array<string, int>
     */
    private function countsFor(User $user): array
    {
        return app(GetApplicationCountsByDayTask::class)->run(
            $user->id,
            CarbonImmutable::parse('2025-12-08'),
            CarbonImmutable::parse('2026-12-10'),
        );
    }

    /**
     * @param Vacancy $vacancy
     * @param User $user
     * @param string|null $sentAt
     *
     * @return VacancyResume
     */
    private function createCopy(Vacancy $vacancy, User $user, string|null $sentAt = null): VacancyResume
    {
        return VacancyResume::factory()->createOne([
            'vacancy_id' => $vacancy->id,
            'resume_id' => Resume::factory()->application()->createOne(['user_id' => $user->id])->id,
            'sent_at' => $sentAt,
        ]);
    }
}
