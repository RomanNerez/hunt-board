<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Actions;

use App\Containers\AppSection\Resume\Actions\CreateVacancyResumeAction;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Exceptions\ResumeCopyUnavailable;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\CreateVacancyResumeTask;
use App\Containers\AppSection\Resume\Tasks\EnsureVacancyHasNoSentResumeTask;
use App\Containers\AppSection\Resume\Tasks\FindUserMasterResumeTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CreateVacancyResumeAction::class)]
#[CoversClass(CreateVacancyResumeTask::class)]
#[CoversClass(FindUserMasterResumeTask::class)]
#[CoversClass(EnsureVacancyHasNoSentResumeTask::class)]
final class CreateVacancyResumeActionTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testCreatesApplicationCopyLinkedToVacancy(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $master = Resume::factory()->master()->createOne(['user_id' => $user->id, 'headline' => 'PHP Developer']);
        ResumeLink::factory()->createOne(['resume_id' => $master->id, 'label' => 'GitHub']);

        $copy = app(CreateVacancyResumeAction::class)->run($user->id, $vacancy->id, $master->id);

        $this->assertNotSame($master->id, $copy->id);
        $this->assertSame(ResumeKind::Application, $copy->kind);
        $this->assertSame($user->id, $copy->user_id);
        $this->assertSame('PHP Developer', $copy->headline);
        $this->assertSame(['GitHub'], $copy->links()->pluck('label')->all());
        $this->assertDatabaseHas('vacancy_resume', ['vacancy_id' => $vacancy->id, 'resume_id' => $copy->id, 'sent_at' => null]);
        $this->assertSame(ResumeKind::Master, $master->refresh()->kind);
    }

    /**
     * @return void
     */
    public function testVacancyCanHaveSeveralCopies(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $master = Resume::factory()->master()->createOne(['user_id' => $user->id]);

        app(CreateVacancyResumeAction::class)->run($user->id, $vacancy->id, $master->id);
        app(CreateVacancyResumeAction::class)->run($user->id, $vacancy->id, $master->id);

        $this->assertSame(2, VacancyResume::query()->where('vacancy_id', $vacancy->id)->whereNull('sent_at')->count());
    }

    /**
     * @return void
     */
    public function testForeignResumeIsNotCopied(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        $foreign = Resume::factory()->master()->createOne();

        $this->assertCopyRejected(User::factory()->createOne()->id, $vacancy->id, $foreign->id);
    }

    /**
     * @return void
     */
    public function testApplicationCopyIsNotUsedAsSource(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $application = Resume::factory()->application()->createOne(['user_id' => $user->id]);

        $this->assertCopyRejected($user->id, $vacancy->id, $application->id);
    }

    /**
     * @param int $userId
     * @param int $vacancyId
     * @param int $resumeId
     *
     * @return void
     */
    private function assertCopyRejected(int $userId, int $vacancyId, int $resumeId): void
    {
        $resumes = Resume::query()->count();

        try {
            app(CreateVacancyResumeAction::class)->run($userId, $vacancyId, $resumeId);
            $this->fail('Copy was created.');
        } catch (ResumeCopyUnavailable $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }

        $this->assertSame($resumes, Resume::query()->count());
        $this->assertDatabaseCount('vacancy_resume', 0);
    }

    /**
     * @return void
     */
    public function testVacancyWithSentCopyRejectsNewCopy(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $master = Resume::factory()->master()->createOne(['user_id' => $user->id]);
        VacancyResume::factory()->sent()->createOne([
            'vacancy_id' => $vacancy->id,
            'resume_id' => Resume::factory()->application()->createOne(['user_id' => $user->id])->id,
        ]);

        try {
            app(CreateVacancyResumeAction::class)->run($user->id, $vacancy->id, $master->id);
            $this->fail('Copy was created for a vacancy with a sent copy.');
        } catch (ResumeLocked $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseCount(Resume::class, 2);
        $this->assertDatabaseCount(VacancyResume::class, 1);
    }

    /**
     * @return void
     */
    public function testCopySentByOtherUserDoesNotBlockNewCopy(): void
    {
        $user = User::factory()->createOne();
        $vacancy = Vacancy::factory()->createOne();
        $master = Resume::factory()->master()->createOne(['user_id' => $user->id]);
        VacancyResume::factory()->sent()->createOne(['vacancy_id' => $vacancy->id]);

        app(CreateVacancyResumeAction::class)->run($user->id, $vacancy->id, $master->id);

        $this->assertDatabaseCount(VacancyResume::class, 2);
    }
}
