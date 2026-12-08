<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Actions;

use App\Containers\AppSection\Resume\Actions\CreateResumeAction;
use App\Containers\AppSection\Resume\Actions\DeleteResumeAction;
use App\Containers\AppSection\Resume\Actions\UpdateResumeAction;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Exceptions\ResumeLocked;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeEducation;
use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Resume\Models\ResumeLanguage;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Resume\Models\VacancyResume;
use App\Containers\AppSection\Resume\Tasks\EnsureResumeIsNotLockedTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Containers\AppSection\User\Models\User;
use Illuminate\Database\QueryException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CreateResumeAction::class)]
#[CoversClass(UpdateResumeAction::class)]
#[CoversClass(DeleteResumeAction::class)]
#[CoversClass(EnsureResumeIsNotLockedTask::class)]
final class ResumeActionsTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testCreateStoresResumeForUser(): void
    {
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, [
            'kind' => ResumeKind::Master,
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'headline' => 'PHP Developer',
            'summary' => 'Опис',
        ]);

        $this->assertDatabaseHas('resumes', ['id' => $resume->id, 'user_id' => $user->id, 'kind' => 'master', 'headline' => 'PHP Developer']);
    }

    /**
     * @return void
     */
    public function testCreateWithoutLocaleStoresEnglish(): void
    {
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, ['first_name' => 'Роман', 'last_name' => 'Нерез']);

        $this->assertDatabaseHas('resumes', ['id' => $resume->id, 'locale' => 'en']);
    }

    /**
     * @return void
     */
    public function testCreateStoresUkrainianLocale(): void
    {
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, ['first_name' => 'Роман', 'last_name' => 'Нерез', 'locale' => 'uk']);

        $this->assertDatabaseHas('resumes', ['id' => $resume->id, 'locale' => 'uk']);
    }

    /**
     * @return void
     */
    public function testUpdateStoresGivenLocale(): void
    {
        $resume = Resume::factory()->createOne();

        app(UpdateResumeAction::class)->run($resume->id, ['locale' => 'uk']);

        $this->assertDatabaseHas('resumes', ['id' => $resume->id, 'locale' => 'uk']);
    }

    /**
     * @return void
     */
    public function testUpdateDoesNotChangeOwner(): void
    {
        $resume = Resume::factory()->createOne();
        $owner = $resume->user_id;

        app(UpdateResumeAction::class)->run($resume->id, [
            'user_id' => User::factory()->createOne()->id,
            'first_name' => 'Нове',
        ]);

        $this->assertDatabaseHas('resumes', ['id' => $resume->id, 'user_id' => $owner, 'first_name' => 'Нове']);
    }

    /**
     * @return void
     */
    public function testDeleteRemovesResume(): void
    {
        $resume = Resume::factory()->createOne();

        $this->assertTrue(app(DeleteResumeAction::class)->run($resume->id));
        $this->assertModelMissing($resume);
    }

    /**
     * @return void
     */
    public function testCreateStoresLinksInOrder(): void
    {
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, [
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'links' => [
                ['label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/john'],
                ['label' => 'GitHub', 'url' => 'https://github.com/john'],
            ],
        ]);

        $this->assertSame(['LinkedIn', 'GitHub'], $resume->links()->pluck('label')->all());
    }

    /**
     * @return void
     */
    public function testUpdateReplacesLinksOnlyWhenKeyIsPresent(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'label' => 'LinkedIn']);

        app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове']);
        $this->assertSame(['LinkedIn'], $resume->links()->pluck('label')->all());

        app(UpdateResumeAction::class)->run($resume->id, ['links' => [['label' => 'Telegram', 'url' => 'https://t.me/john']]]);
        $this->assertSame(['Telegram'], $resume->links()->pluck('label')->all());
    }

    /**
     * @return void
     */
    public function testUpdateRollsBackResumeWhenLinksFail(): void
    {
        $resume = Resume::factory()->createOne(['first_name' => 'Старе']);

        try {
            app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове', 'links' => [['label' => null, 'url' => 'https://a.com']]]);
            $this->fail('Exception expected');
        } catch (QueryException) {
        }

        $this->assertSame('Старе', $resume->refresh()->first_name);
    }

    /**
     * @return void
     */
    public function testCreateStoresExperiencesInOrder(): void
    {
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, [
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'experiences' => [
                ['company' => 'MacPaw', 'position' => 'Dev', 'start_date' => '2021-03-01'],
                ['company' => 'Grammarly', 'position' => 'Dev', 'start_date' => '2019-01-01'],
            ],
        ]);

        $this->assertSame(['MacPaw', 'Grammarly'], $resume->experiences()->pluck('company')->all());
    }

    /**
     * @return void
     */
    public function testUpdateReplacesExperiencesOnlyWhenKeyIsPresent(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'MacPaw']);

        app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове']);
        $this->assertSame(['MacPaw'], $resume->experiences()->pluck('company')->all());

        app(UpdateResumeAction::class)->run($resume->id, ['experiences' => [['company' => 'Preply', 'position' => 'Dev', 'start_date' => '2022-05-01']]]);
        $this->assertSame(['Preply'], $resume->experiences()->pluck('company')->all());
    }

    /**
     * @return void
     */
    public function testUpdateRollsBackResumeWhenExperiencesFail(): void
    {
        $resume = Resume::factory()->createOne(['first_name' => 'Старе']);

        try {
            app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове', 'experiences' => [['company' => null, 'position' => 'Dev', 'start_date' => '2021-03-01']]]);
            $this->fail('Exception expected');
        } catch (QueryException) {
        }

        $this->assertSame('Старе', $resume->refresh()->first_name);
    }

    /**
     * @return void
     */
    public function testCreateStoresExperienceProjectsWithStacks(): void
    {
        $php = Stack::factory()->createOne();
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, [
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'experiences' => [
                ['company' => 'MacPaw', 'position' => 'Dev', 'start_date' => '2021-03-01', 'projects' => [
                    ['name' => 'Equally', 'stacks' => [$php->id]],
                ]],
            ],
        ]);

        $project = $resume->experiences()->sole()->projects()->sole();

        $this->assertSame('Equally', $project->name);
        $this->assertSame([$php->id], $project->stacks->modelKeys());
    }

    /**
     * @return void
     */
    public function testUpdateReplacesProjectsKeepsStackOrderAndLeavesNoPivotRows(): void
    {
        $php = Stack::factory()->createOne();
        $laravel = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne();

        $action = app(UpdateResumeAction::class);
        $experience = ['company' => 'MacPaw', 'position' => 'Dev', 'start_date' => '2021-03-01'];

        $action->run($resume->id, ['experiences' => [$experience + ['projects' => [
            ['name' => 'Equally', 'stacks' => [$laravel->id, $php->id]],
            ['name' => 'PippoSAS', 'stacks' => [$php->id]],
        ]]]]);

        $projects = $resume->experiences()->sole()->projects()->with('stacks')->get();
        $this->assertSame(['Equally', 'PippoSAS'], $projects->pluck('name')->all());
        $this->assertSame([$laravel->id, $php->id], $projects[0]->stacks->modelKeys());

        $action->run($resume->id, ['experiences' => [$experience + ['projects' => [
            ['name' => 'Equally', 'stacks' => [$php->id]],
            ['name' => 'Impacta'],
        ]]]]);

        $projects = $resume->experiences()->sole()->projects()->with('stacks')->get();
        $this->assertSame(['Equally', 'Impacta'], $projects->pluck('name')->all());
        $this->assertSame([$php->id], $projects[0]->stacks->modelKeys());
        $this->assertDatabaseCount('resume_experience_projects', 2);
        $this->assertDatabaseCount('stackables', 1);
    }

    /**
     * @return void
     */
    public function testUpdateWithoutExperiencesKeyKeepsProjects(): void
    {
        $resume = Resume::factory()->createOne();
        $project = ResumeExperienceProject::factory()->createOne([
            'resume_experience_id' => ResumeExperience::factory()->createOne(['resume_id' => $resume->id])->id,
        ]);

        app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове']);

        $this->assertModelExists($project);
    }

    /**
     * @return void
     */
    public function testUpdateRollsBackExperiencesWhenProjectsFail(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'MacPaw']);

        try {
            app(UpdateResumeAction::class)->run($resume->id, ['experiences' => [
                ['company' => 'Preply', 'position' => 'Dev', 'start_date' => '2022-05-01', 'projects' => [['name' => null]]],
            ]]);
            $this->fail('Exception expected');
        } catch (QueryException) {
        }

        $this->assertSame(['MacPaw'], $resume->experiences()->pluck('company')->all());
    }

    /**
     * @return void
     */
    public function testDeleteRemovesProjectStacks(): void
    {
        $stack = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne();
        $project = ResumeExperienceProject::factory()->createOne([
            'resume_experience_id' => ResumeExperience::factory()->createOne(['resume_id' => $resume->id])->id,
        ]);
        $project->stacks()->attach($stack->id, ['sort' => 0]);
        $otherProject = ResumeExperienceProject::factory()->createOne();
        $otherProject->stacks()->attach($stack->id, ['sort' => 0]);

        app(DeleteResumeAction::class)->run($resume->id);

        $this->assertModelMissing($project);
        $this->assertDatabaseMissing('stackables', ['stackable_type' => $project->getMorphClass(), 'stackable_id' => $project->id]);
        $this->assertDatabaseCount('stackables', 1);
    }

    /**
     * @return void
     */
    public function testCreateStoresEducationsInOrder(): void
    {
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, [
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'educations' => [
                ['institution' => 'Braine Academy'],
                ['institution' => 'Prometheus'],
            ],
        ]);

        $this->assertSame(['Braine Academy', 'Prometheus'], $resume->educations()->pluck('institution')->all());
    }

    /**
     * @return void
     */
    public function testUpdateReplacesEducationsOnlyWhenKeyIsPresent(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeEducation::factory()->createOne(['resume_id' => $resume->id, 'institution' => 'Braine Academy']);

        app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове']);
        $this->assertSame(['Braine Academy'], $resume->educations()->pluck('institution')->all());

        app(UpdateResumeAction::class)->run($resume->id, ['educations' => [['institution' => 'KPI']]]);
        $this->assertSame(['KPI'], $resume->educations()->pluck('institution')->all());
    }

    /**
     * @return void
     */
    public function testUpdateRollsBackResumeWhenEducationsFail(): void
    {
        $resume = Resume::factory()->createOne(['first_name' => 'Старе']);

        try {
            app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове', 'educations' => [['institution' => null]]]);
            $this->fail('Exception expected');
        } catch (QueryException) {
        }

        $this->assertSame('Старе', $resume->refresh()->first_name);
    }

    /**
     * @return void
     */
    public function testCreateStoresLanguagesInOrder(): void
    {
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, [
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'languages' => [
                ['language' => 'Українська', 'level' => 'native'],
                ['language' => 'Англійська', 'level' => 'b2'],
            ],
        ]);

        $this->assertSame(['Українська', 'Англійська'], $resume->languages()->pluck('language')->all());
    }

    /**
     * @return void
     */
    public function testUpdateReplacesLanguagesOnlyWhenKeyIsPresent(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeLanguage::factory()->createOne(['resume_id' => $resume->id, 'language' => 'Англійська']);

        app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове']);
        $this->assertSame(['Англійська'], $resume->languages()->pluck('language')->all());

        app(UpdateResumeAction::class)->run($resume->id, ['languages' => [['language' => 'Англійська', 'level' => 'c1']]]);
        $this->assertSame(['c1'], $resume->languages()->get()->pluck('level.value')->all());
    }

    /**
     * @return void
     */
    public function testUpdateRollsBackResumeWhenLanguagesFail(): void
    {
        $resume = Resume::factory()->createOne(['first_name' => 'Старе']);

        try {
            app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове', 'languages' => [['language' => null]]]);
            $this->fail('Exception expected');
        } catch (QueryException) {
        }

        $this->assertSame('Старе', $resume->refresh()->first_name);
    }

    /**
     * @return void
     */
    public function testCreateStoresSkillsWithStacksInOrder(): void
    {
        $php = Stack::factory()->createOne();
        $laravel = Stack::factory()->createOne();
        $postgres = Stack::factory()->createOne();
        $user = User::factory()->createOne();

        $resume = app(CreateResumeAction::class)->run($user->id, [
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'skills' => [
                ['category' => 'Backend', 'stacks' => [$php->id, $laravel->id]],
                ['category' => 'Бази даних', 'stacks' => [$postgres->id]],
            ],
        ]);

        $skills = $resume->skills()->with('stacks')->get();

        $this->assertSame(['Backend', 'Бази даних'], $skills->pluck('category')->all());
        $this->assertSame([$php->id, $laravel->id], $skills[0]->stacks->modelKeys());
        $this->assertSame([$postgres->id], $skills[1]->stacks->modelKeys());
    }

    /**
     * @return void
     */
    public function testUpdateReplacesSkillsKeepsStackOrderAndLeavesNoPivotRows(): void
    {
        $php = Stack::factory()->createOne();
        $laravel = Stack::factory()->createOne();
        $docker = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne();
        $action = app(UpdateResumeAction::class);

        $action->run($resume->id, ['skills' => [
            ['category' => 'Backend', 'stacks' => [$php->id]],
            ['category' => 'Frontend', 'stacks' => [$laravel->id]],
        ]]);

        $action->run($resume->id, ['skills' => [
            ['category' => 'Backend', 'stacks' => [$laravel->id, $php->id]],
            ['category' => 'DevOps', 'stacks' => [$docker->id], 'is_visible' => false],
        ]]);

        $skills = $resume->skills()->with('stacks')->get();

        $this->assertSame(['Backend', 'DevOps'], $skills->pluck('category')->all());
        $this->assertSame([true, false], $skills->pluck('is_visible')->all());
        $this->assertSame([$laravel->id, $php->id], $skills[0]->stacks->modelKeys());
        $this->assertSame([$docker->id], $skills[1]->stacks->modelKeys());
        $this->assertDatabaseCount('resume_skills', 2);
        $this->assertDatabaseCount('stackables', 3);
    }

    /**
     * @return void
     */
    public function testUpdateWithoutSkillsKeyKeepsSkills(): void
    {
        $stack = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne();
        $skill = ResumeSkill::factory()->createOne(['resume_id' => $resume->id]);
        $skill->stacks()->attach($stack->id, ['sort' => 0]);

        app(UpdateResumeAction::class)->run($resume->id, ['first_name' => 'Нове']);

        $this->assertModelExists($skill);
        $this->assertSame([$stack->id], $skill->stacks()->get()->modelKeys());
    }

    /**
     * @return void
     */
    public function testUpdateRollsBackSkillsWhenStacksFail(): void
    {
        $resume = Resume::factory()->createOne();
        $skill = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Backend']);

        try {
            app(UpdateResumeAction::class)->run($resume->id, ['skills' => [
                ['category' => 'DevOps', 'stacks' => [PHP_INT_MAX]],
            ]]);
            $this->fail('Exception expected');
        } catch (QueryException) {
        }

        $this->assertModelExists($skill);
        $this->assertSame(['Backend'], $resume->skills()->pluck('category')->all());
    }

    /**
     * @return void
     */
    public function testDeleteRemovesSkillStacksAndKeepsStacks(): void
    {
        $docker = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne();
        $skill = ResumeSkill::factory()->createOne(['resume_id' => $resume->id]);
        $skill->stacks()->attach($docker->id, ['sort' => 0]);
        $otherSkill = ResumeSkill::factory()->createOne();
        $otherSkill->stacks()->attach($docker->id, ['sort' => 0]);

        app(DeleteResumeAction::class)->run($resume->id);

        $this->assertModelMissing($skill);
        $this->assertModelExists($docker);
        $this->assertDatabaseMissing('stackables', ['stackable_type' => $skill->getMorphClass(), 'stackable_id' => $skill->id]);
        $this->assertDatabaseHas('stackables', ['stackable_type' => $otherSkill->getMorphClass(), 'stackable_id' => $otherSkill->id]);
    }

    /**
     * @return void
     */
    public function testUpdateRejectsSentCopyAndKeepsIt(): void
    {
        $link = VacancyResume::factory()->sent()->createOne();
        $link->resume->update(['headline' => 'PHP Developer']);

        try {
            app(UpdateResumeAction::class)->run($link->resume_id, ['headline' => 'Senior PHP Developer', 'links' => []]);
            $this->fail('Sent resume was updated.');
        } catch (ResumeLocked $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('PHP Developer', $link->resume->refresh()->headline);
    }

    /**
     * @return void
     */
    public function testDeleteRejectsSentCopyAndKeepsIt(): void
    {
        $link = VacancyResume::factory()->sent()->createOne();

        try {
            app(DeleteResumeAction::class)->run($link->resume_id);
            $this->fail('Sent resume was deleted.');
        } catch (ResumeLocked) {
        }

        $this->assertModelExists($link->resume);
        $this->assertModelExists($link);
    }

    /**
     * @return void
     */
    public function testUnsentCopyIsUpdated(): void
    {
        $link = VacancyResume::factory()->createOne();

        app(UpdateResumeAction::class)->run($link->resume_id, ['headline' => 'Senior PHP Developer']);

        $this->assertSame('Senior PHP Developer', $link->resume->refresh()->headline);
    }

    /**
     * @return void
     */
    public function testUpdateRejectsSiblingOfSentCopyAndKeepsIt(): void
    {
        $sent = VacancyResume::factory()->sent()->createOne();
        $sibling = $this->createSibling($sent);
        $sibling->resume->update(['headline' => 'PHP Developer']);

        try {
            app(UpdateResumeAction::class)->run($sibling->resume_id, ['headline' => 'Senior PHP Developer']);
            $this->fail('Sibling of a sent copy was updated.');
        } catch (ResumeLocked $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('PHP Developer', $sibling->resume->refresh()->headline);
    }

    /**
     * @return void
     */
    public function testDeleteRejectsSiblingOfSentCopyAndKeepsIt(): void
    {
        $sent = VacancyResume::factory()->sent()->createOne();
        $sibling = $this->createSibling($sent);

        try {
            app(DeleteResumeAction::class)->run($sibling->resume_id);
            $this->fail('Sibling of a sent copy was deleted.');
        } catch (ResumeLocked) {
        }

        $this->assertModelExists($sibling->resume);
        $this->assertModelExists($sibling);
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
