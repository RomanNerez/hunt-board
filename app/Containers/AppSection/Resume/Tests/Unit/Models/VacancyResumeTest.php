<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Models;

use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(VacancyResume::class)]
#[CoversClass(Resume::class)]
final class VacancyResumeTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testFactoryLinksApplicationResumeToVacancyWithoutSentDate(): void
    {
        $link = VacancyResume::factory()->createOne();

        $this->assertInstanceOf(Vacancy::class, $link->vacancy);
        $this->assertInstanceOf(Resume::class, $link->resume);
        $this->assertSame(ResumeKind::Application, $link->resume->kind);
        $this->assertNull($link->sent_at);
    }

    /**
     * @return void
     */
    public function testSentStateStoresSentDate(): void
    {
        $link = VacancyResume::factory()->sent('2026-11-20')->createOne();

        $this->assertSame('2026-11-20', $link->refresh()->sent_at?->toDateString());
    }

    /**
     * @return void
     */
    public function testResumeHasItsVacancyLink(): void
    {
        $link = VacancyResume::factory()->createOne();

        $this->assertTrue($link->resume->vacancyResume?->is($link));
    }

    /**
     * @return void
     */
    public function testVacancyListsItsResumesWithSentDate(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        $sent = VacancyResume::factory()->sent('2026-11-20')->createOne(['vacancy_id' => $vacancy->id]);
        $draft = VacancyResume::factory()->createOne(['vacancy_id' => $vacancy->id]);
        VacancyResume::factory()->createOne();

        $resumes = $vacancy->resumes()->orderBy('resumes.id')->get();

        $this->assertSame([$sent->resume_id, $draft->resume_id], $resumes->modelKeys());
        $this->assertSame('2026-11-20', $resumes->first()?->getRelationValue('pivot')?->getAttribute('sent_at'));
    }

    /**
     * @return void
     */
    public function testIsSentOnlyWhenLinkHasSentDate(): void
    {
        $draft = VacancyResume::factory()->createOne();
        $sent = VacancyResume::factory()->sent()->createOne();
        $master = Resume::factory()->master()->createOne();

        $this->assertFalse($draft->resume->isSent());
        $this->assertTrue($sent->resume->isSent());
        $this->assertFalse($master->isSent());
    }
}
