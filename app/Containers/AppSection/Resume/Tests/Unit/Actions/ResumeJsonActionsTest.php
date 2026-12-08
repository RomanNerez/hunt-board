<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Actions;

use App\Containers\AppSection\Resume\Actions\Concerns\ResolvesStackNames;
use App\Containers\AppSection\Resume\Actions\CreateResumeFromJsonAction;
use App\Containers\AppSection\Resume\Actions\CreateVacancyResumeFromJsonAction;
use App\Containers\AppSection\Resume\Enums\ResumeEmploymentType;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Enums\ResumeLanguageLevel;
use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeEducation;
use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Resume\Models\ResumeLanguage;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\BuildResumeJsonTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;

#[CoversClass(CreateResumeFromJsonAction::class)]
#[CoversClass(CreateVacancyResumeFromJsonAction::class)]
#[CoversTrait(ResolvesStackNames::class)]
final class ResumeJsonActionsTest extends UnitTestCase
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
    public function testCreatesMasterResumeWithAllSections(): void
    {
        $resume = app(CreateResumeFromJsonAction::class)->run($this->user->id, $this->encode([
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'links' => [['icon' => 'fab-github', 'label' => 'GitHub', 'url' => 'https://github.com/roman']],
            'skills' => [['category' => 'Backend', 'stack' => ['PHP']]],
            'experiences' => [
                ['company' => 'Acme', 'position' => 'Developer', 'start_date' => '2022-03', 'projects' => [['name' => 'Equally', 'stack' => ['Laravel']]]],
                ['company' => 'Globex', 'position' => 'Intern', 'start_date' => '2020-01', 'end_date' => '2021-12'],
            ],
            'educations' => [['institution' => 'KPI']],
            'languages' => [['language' => 'English', 'level' => 'b2']],
        ]));

        $this->assertSame($this->user->id, $resume->user_id);
        $this->assertSame(ResumeKind::Master, $resume->kind);
        $this->assertSame('Роман', $resume->first_name);
        $this->assertSame(['GitHub'], $resume->links()->pluck('label')->all());
        $this->assertSame(['Acme', 'Globex'], $resume->experiences()->pluck('company')->all());
        $this->assertSame('2020-01-01', $resume->experiences()->where('company', 'Globex')->sole()->start_date->toDateString());
        $this->assertSame(['Equally'], ResumeExperienceProject::query()->pluck('name')->all());
        $this->assertSame(['Laravel'], ResumeExperienceProject::query()->sole()->stacks->pluck('name')->all());
        $this->assertSame(['PHP'], ResumeSkill::query()->sole()->stacks->pluck('name')->all());
        $this->assertSame(['KPI'], $resume->educations()->pluck('institution')->all());
        $this->assertSame(ResumeLanguageLevel::B2, $resume->languages()->sole()->level);
    }

    /**
     * @return void
     */
    public function testMinimalJsonCreatesEmptyResumeWithDefaultLocale(): void
    {
        $resume = app(CreateResumeFromJsonAction::class)->run($this->user->id, '{"first_name": "Роман", "last_name": "Нерез"}');

        $this->assertSame(ResumeLocale::default(), $resume->locale);
        $this->assertNull($resume->headline);
        $this->assertSame(0, $resume->links()->count() + $resume->skills()->count() + $resume->experiences()->count() + $resume->educations()->count() + $resume->languages()->count());
    }

    /**
     * @return void
     */
    public function testKindFromJsonIsIgnored(): void
    {
        $resume = app(CreateResumeFromJsonAction::class)->run($this->user->id, $this->encode(['first_name' => 'Роман', 'last_name' => 'Нерез', 'kind' => 'application']));

        $this->assertSame(ResumeKind::Master, $resume->kind);
    }

    /**
     * @return void
     */
    public function testReusesExistingStackAndCreatesMissingOne(): void
    {
        $laravel = Stack::factory()->createOne(['name' => 'Laravel']);

        app(CreateResumeFromJsonAction::class)->run($this->user->id, $this->encode([
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'skills' => [['stack' => ['Symfony']]],
            'experiences' => [['company' => 'Acme', 'position' => 'Dev', 'start_date' => '2022-03', 'projects' => [['name' => 'Equally', 'stack' => ['laravel', 'PHP', 'php']]]]],
        ]));

        $this->assertSame([$laravel->id], ResumeExperienceProject::query()->sole()->stacks->take(1)->modelKeys());
        $this->assertSame(['Laravel', 'PHP'], ResumeExperienceProject::query()->sole()->stacks->pluck('name')->all());
        $this->assertSame(['Symfony'], ResumeSkill::query()->sole()->stacks->pluck('name')->all());
        $this->assertSame(['Laravel', 'PHP', 'Symfony'], Stack::query()->orderBy('name')->pluck('name')->all());
    }

    /**
     * @return void
     */
    public function testRoundTripKeepsJsonRepresentation(): void
    {
        $source = Resume::factory()->ukrainian()->createOne(['user_id' => $this->user->id, 'summary' => '<p>Пишу на <strong>Laravel</strong></p>']);
        ResumeLink::factory()->createOne(['resume_id' => $source->id, 'icon' => 'fab-github', 'sort_order' => 0]);
        ResumeLink::factory()->createOne(['resume_id' => $source->id, 'icon' => null, 'url' => 'mailto:roman@example.com', 'sort_order' => 1, 'is_visible' => false]);
        $skill = ResumeSkill::factory()->createOne(['resume_id' => $source->id, 'category' => 'Backend']);
        $skill->stacks()->attach([Stack::factory()->createOne(['name' => 'PHP'])->id => ['sort' => 1], Stack::factory()->createOne(['name' => 'Go'])->id => ['sort' => 0]]);
        $experience = ResumeExperience::factory()->createOne(['resume_id' => $source->id, 'employment_type' => ResumeEmploymentType::Contract, 'start_date' => '2021-03-01', 'end_date' => '2023-01-01']);
        $project = ResumeExperienceProject::factory()->createOne(['resume_experience_id' => $experience->id, 'description' => '<ul><li><p>API</p></li></ul>', 'is_visible' => false]);
        $project->stacks()->attach(Stack::factory()->createOne(['name' => 'Redis'])->id, ['sort' => 0]);
        ResumeEducation::factory()->createOne(['resume_id' => $source->id, 'start_date' => '2015-09-01', 'end_date' => '2019-06-01']);
        ResumeLanguage::factory()->createOne(['resume_id' => $source->id, 'language' => 'English', 'level' => ResumeLanguageLevel::C1]);
        $build = app(BuildResumeJsonTask::class);

        $copy = app(CreateResumeFromJsonAction::class)->run($this->user->id, $build->encode($source));

        $this->assertNotSame($source->id, $copy->id);
        $this->assertSame($build->run($source), $build->run($copy));
        $this->assertDatabaseCount(Stack::class, 3);
    }

    /**
     * @return void
     */
    public function testRejectedJsonCreatesNeitherResumeNorStacks(): void
    {
        $this->expectRejected(fn () => app(CreateResumeFromJsonAction::class)->run($this->user->id, $this->encode([
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'skills' => [['stack' => ['Symfony']]],
            'links' => [['label' => 'X', 'url' => 'javascript:alert(1)']],
        ])));

        $this->assertDatabaseCount(Resume::class, 0);
        $this->assertDatabaseCount(Stack::class, 0);
    }

    /**
     * @return void
     */
    public function testCreatesUnsentApplicationCopyLinkedToVacancy(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        $resume = app(CreateVacancyResumeFromJsonAction::class)->run($this->user->id, $vacancy->id, $this->encode([
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'kind' => 'master',
            'skills' => [['stack' => ['PHP']]],
        ]));

        $this->assertSame(ResumeKind::Application, $resume->kind);
        $this->assertSame($this->user->id, $resume->user_id);
        $link = VacancyResume::query()->sole();
        $this->assertSame($vacancy->id, $link->vacancy_id);
        $this->assertSame($resume->id, $link->resume_id);
        $this->assertNull($link->sent_at);
        $this->assertSame(['PHP'], ResumeSkill::query()->sole()->stacks->pluck('name')->all());
    }

    /**
     * @return void
     */
    public function testRejectedJsonCreatesNoVacancyCopy(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        $this->expectRejected(fn () => app(CreateVacancyResumeFromJsonAction::class)->run($this->user->id, $vacancy->id, $this->encode([
            'last_name' => 'Нерез',
            'skills' => [['stack' => ['Symfony']]],
        ])));

        $this->assertDatabaseCount(Resume::class, 0);
        $this->assertDatabaseCount(VacancyResume::class, 0);
        $this->assertDatabaseCount(Stack::class, 0);
    }

    /**
     * @return void
     */
    public function testVacancyWithSentCopyRejectsCopyFromJson(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        VacancyResume::factory()->sent()->createOne([
            'vacancy_id' => $vacancy->id,
            'resume_id' => Resume::factory()->application()->createOne(['user_id' => $this->user->id])->id,
        ]);

        try {
            app(CreateVacancyResumeFromJsonAction::class)->run($this->user->id, $vacancy->id, $this->encode([
                'first_name' => 'Роман',
                'last_name' => 'Нерез',
                'skills' => [['stack' => ['Symfony']]],
            ]));
            $this->fail('Copy was created from JSON for a vacancy with a sent copy.');
        } catch (ResumeLocked $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseCount(Resume::class, 1);
        $this->assertDatabaseCount(VacancyResume::class, 1);
        $this->assertDatabaseCount(Stack::class, 0);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return string
     */
    private function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    /**
     * @param \Closure(): mixed $callback
     *
     * @return void
     */
    private function expectRejected(\Closure $callback): void
    {
        try {
            $callback();
            $this->fail('ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('json', $exception->errors());
        }
    }
}
