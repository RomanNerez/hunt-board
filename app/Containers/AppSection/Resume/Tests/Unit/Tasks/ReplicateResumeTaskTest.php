<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Resume\Enums\ResumeEmploymentType;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Enums\ResumeLanguageLevel;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeEducation;
use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Resume\Models\ResumeLanguage;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Resume\Tasks\ReplicateResumeTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Stack\Models\Stack;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ReplicateResumeTask::class)]
final class ReplicateResumeTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testCopiesResumeWithAllSectionsOrderVisibilityAndStacks(): void
    {
        $source = $this->sourceResume();

        $copy = app(ReplicateResumeTask::class)->run($source);
        $copy = Resume::query()->with(['links', 'skills.stacks', 'experiences.projects.stacks', 'educations', 'languages'])->findOrFail($copy->id);

        $this->assertNotSame($source->id, $copy->id);
        $this->assertSame(ResumeKind::Application, $copy->kind);
        $this->assertSame($source->user_id, $copy->user_id);
        $this->assertSame(
            ['locale' => 'uk', 'first_name' => 'Роман', 'last_name' => 'Нерез', 'headline' => 'PHP Developer', 'summary' => '<p>Про мене</p>'],
            ['locale' => $copy->locale->value, 'first_name' => $copy->first_name, 'last_name' => $copy->last_name, 'headline' => $copy->headline, 'summary' => $copy->summary],
        );

        $this->assertSame([['GitHub', 'https://github.com/roman', 'fab-github', 0, true], ['Hidden', 'https://hidden.example', null, 1, false]], $copy->links->map(static fn (ResumeLink $link): array => [$link->label, $link->url, $link->icon, $link->sort_order, $link->is_visible])->all());

        $this->assertSame([['Backend', 0, true, ['Laravel', 'PHP']]], $copy->skills->map(fn (ResumeSkill $skill): array => [$skill->category, $skill->sort_order, $skill->is_visible, $this->stackNames($skill->stacks)])->all());
        $this->assertSame([5, 9], $copy->skills[0]->stacks->map(fn (Stack $stack): mixed => $this->pivotSort($stack))->all());

        $this->assertCount(2, $copy->experiences);
        [$current, $hidden] = $copy->experiences;
        $this->assertSame(['MacPaw', 'Backend Developer', ResumeEmploymentType::FullTime, '2024-01-01', null, 0, true], [$current->company, $current->position, $current->employment_type, $current->start_date->toDateString(), $current->end_date, $current->sort_order, $current->is_visible]);
        $this->assertSame(['Grammarly', 1, false], [$hidden->company, $hidden->sort_order, $hidden->is_visible]);
        $this->assertSame([['Equally', 'Tech Lead', '<p>Опис</p>', 0, false, ['PHP', 'Laravel']]], $hidden->projects->map(fn (ResumeExperienceProject $project): array => [$project->name, $project->role, $project->description, $project->sort_order, $project->is_visible, $this->stackNames($project->stacks)])->all());

        $this->assertSame([['KPI', 'Bachelor', '2015-09-01', 0, false]], $copy->educations->map(static fn (ResumeEducation $education): array => [$education->institution, $education->degree, $education->start_date?->toDateString(), $education->sort_order, $education->is_visible])->all());
        $this->assertSame([['English', ResumeLanguageLevel::B2, 'Fluent', 0, true]], $copy->languages->map(static fn (ResumeLanguage $language): array => [$language->language, $language->level, $language->level_label, $language->sort_order, $language->is_visible])->all());
    }

    /**
     * @return void
     */
    public function testCopyIsIndependentFromSource(): void
    {
        $source = $this->sourceResume();
        $copy = app(ReplicateResumeTask::class)->run($source);

        $copy->update(['headline' => 'Senior PHP Developer']);
        $copy->experiences()->delete();

        $source->refresh();
        $this->assertSame('PHP Developer', $source->headline);
        $this->assertSame(2, $source->experiences()->count());

        $source->links()->delete();
        $source->skills()->first()?->stacks()->detach();

        $this->assertSame(2, $copy->links()->count());
        $this->assertSame(2, $copy->skills()->firstOrFail()->stacks()->count());
    }

    /**
     * @return Resume
     */
    private function sourceResume(): Resume
    {
        $php = Stack::factory()->createOne(['name' => 'PHP']);
        $laravel = Stack::factory()->createOne(['name' => 'Laravel']);
        $resume = Resume::factory()->master()->ukrainian()->createOne([
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'headline' => 'PHP Developer',
            'summary' => '<p>Про мене</p>',
        ]);

        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'label' => 'Hidden', 'url' => 'https://hidden.example', 'icon' => null, 'sort_order' => 1, 'is_visible' => false]);
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'label' => 'GitHub', 'url' => 'https://github.com/roman', 'icon' => 'fab-github', 'sort_order' => 0]);

        $skill = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Backend', 'sort_order' => 0]);
        $skill->stacks()->attach([$laravel->id => ['sort' => 5], $php->id => ['sort' => 9]]);

        ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'MacPaw', 'position' => 'Backend Developer', 'employment_type' => ResumeEmploymentType::FullTime, 'start_date' => '2024-01-01', 'end_date' => null, 'sort_order' => 0]);
        $hidden = ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'Grammarly', 'sort_order' => 1, 'is_visible' => false]);
        $project = ResumeExperienceProject::factory()->createOne(['resume_experience_id' => $hidden->id, 'name' => 'Equally', 'role' => 'Tech Lead', 'description' => '<p>Опис</p>', 'sort_order' => 0, 'is_visible' => false]);
        $project->stacks()->attach([$php->id => ['sort' => 0], $laravel->id => ['sort' => 1]]);

        ResumeEducation::factory()->createOne(['resume_id' => $resume->id, 'institution' => 'KPI', 'degree' => 'Bachelor', 'start_date' => '2015-09-01', 'sort_order' => 0, 'is_visible' => false]);
        ResumeLanguage::factory()->createOne(['resume_id' => $resume->id, 'language' => 'English', 'level' => ResumeLanguageLevel::B2, 'level_label' => 'Fluent', 'sort_order' => 0]);

        return $resume;
    }

    /**
     * @param \Illuminate\Database\Eloquent\Collection<int, Stack> $stacks
     *
     * @return list<string>
     */
    private function stackNames(\Illuminate\Database\Eloquent\Collection $stacks): array
    {
        return array_values($stacks->map(static fn (Stack $stack): string => $stack->name)->all());
    }

    /**
     * @param Stack $stack
     *
     * @return mixed
     */
    private function pivotSort(Stack $stack): mixed
    {
        $pivot = $stack->getRelationValue('pivot');

        return $pivot instanceof Model ? $pivot->getAttribute('sort') : null;
    }
}
