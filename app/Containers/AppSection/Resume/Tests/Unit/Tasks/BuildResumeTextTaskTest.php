<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Resume\Enums\ResumeEmploymentType;
use App\Containers\AppSection\Resume\Enums\ResumeLanguageLevel;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeEducation;
use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Resume\Models\ResumeLanguage;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Resume\Tasks\BuildResumeTextTask;
use App\Containers\AppSection\Resume\Tasks\FindUserResumeTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Stack\Models\Stack;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(BuildResumeTextTask::class)]
final class BuildResumeTextTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testResumeWithOnlyNameIsSingleHeading(): void
    {
        $resume = Resume::factory()->createOne(['first_name' => 'Роман', 'last_name' => 'Нерез', 'headline' => null, 'summary' => null]);

        $this->assertSame('# Роман Нерез', $this->build($resume));
    }

    /**
     * @return void
     */
    public function testHeaderHasHeadlineAndVisibleLinks(): void
    {
        $resume = Resume::factory()->createOne(['first_name' => 'Роман', 'last_name' => 'Нерез', 'headline' => 'PHP Developer', 'summary' => null]);
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'label' => 'GitHub', 'url' => 'https://github.com/roman', 'sort_order' => 0]);
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'label' => 'Hidden', 'url' => 'https://hidden.example', 'sort_order' => 1, 'is_visible' => false]);

        $this->assertSame("# Роман Нерез\nPHP Developer\nGitHub: https://github.com/roman", $this->build($resume));
    }

    /**
     * @return void
     */
    public function testSummaryIsPlainTextWithListItems(): void
    {
        $resume = Resume::factory()->createOne([
            'summary' => '<p>Розробляю на <strong>Laravel</strong></p><ul><li><p>API</p></li><li><p>Queues</p></li></ul>',
        ]);

        $text = $this->build($resume);

        $this->assertStringContainsString("## Summary\n\nРозробляю на Laravel\n\n- API\n- Queues", $text);
        $this->assertStringNotContainsString('<', $text);
    }

    /**
     * @return void
     */
    public function testHiddenExperienceIsSkippedAndEmptySectionsHaveNoHeading(): void
    {
        $resume = Resume::factory()->createOne(['summary' => null]);
        ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'MacPaw', 'sort_order' => 0]);
        ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'Hidden Corp', 'sort_order' => 1, 'is_visible' => false]);

        $text = $this->build($resume);

        $this->assertStringContainsString('MacPaw', $text);
        $this->assertStringNotContainsString('Hidden Corp', $text);
        $this->assertStringNotContainsString('## Education', $text);
        $this->assertStringNotContainsString('## Summary', $text);
        $this->assertStringNotContainsString('## Skills', $text);
        $this->assertStringNotContainsString('## Languages', $text);
    }

    /**
     * @return void
     */
    public function testExperienceWithProject(): void
    {
        $resume = Resume::factory()->createOne(['summary' => null]);
        $experience = ResumeExperience::factory()->createOne([
            'resume_id' => $resume->id,
            'position' => 'Senior Full Stack Developer',
            'company' => 'GiraffeSoftware',
            'location' => 'Remote',
            'employment_type' => ResumeEmploymentType::FullTime,
            'start_date' => '2024-09-01',
            'end_date' => '2026-04-01',
        ]);
        $project = ResumeExperienceProject::factory()->createOne([
            'resume_experience_id' => $experience->id,
            'name' => 'Equally',
            'role' => 'Tech Lead',
            'description' => '<p>Дивіться <a href="https://example.com">demo</a></p>',
        ]);
        $php = Stack::factory()->createOne(['name' => 'PHP']);
        $laravel = Stack::factory()->createOne(['name' => 'Laravel']);
        $project->stacks()->attach([$php->id => ['sort' => 0], $laravel->id => ['sort' => 1]]);

        $this->assertStringContainsString(
            "## Work Experience\n\n### Senior Full Stack Developer | GiraffeSoftware\nRemote · Full-time | Sep 2024 – Apr 2026\n\n#### Equally\nRole: Tech Lead\nДивіться demo (https://example.com)\nTech Stack: PHP, Laravel",
            $this->build($resume),
        );
    }

    /**
     * @return void
     */
    public function testSkillGroupsWithAndWithoutCategory(): void
    {
        $resume = Resume::factory()->createOne(['summary' => null]);
        $php = Stack::factory()->createOne(['name' => 'PHP']);
        $laravel = Stack::factory()->createOne(['name' => 'Laravel']);
        $git = Stack::factory()->createOne(['name' => 'Git']);
        $backend = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Backend', 'sort_order' => 0]);
        $backend->stacks()->attach([$php->id => ['sort' => 0], $laravel->id => ['sort' => 1]]);
        $tools = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => null, 'sort_order' => 1]);
        $tools->stacks()->attach($git->id, ['sort' => 0]);

        $this->assertStringContainsString("## Skills\n\n- Backend: PHP, Laravel\n- Git", $this->build($resume));
    }

    /**
     * @return void
     */
    public function testUkrainianResumeUsesUkrainianHeadings(): void
    {
        $resume = Resume::factory()->ukrainian()->createOne(['summary' => null]);
        $skill = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Backend']);
        $skill->stacks()->attach(Stack::factory()->createOne(['name' => 'PHP'])->id, ['sort' => 0]);

        $text = $this->build($resume);

        $this->assertStringContainsString('## Навички', $text);
        $this->assertStringNotContainsString('## Skills', $text);
    }

    /**
     * @return void
     */
    public function testEducationHasInstitutionQualificationYearsAndDescription(): void
    {
        $resume = Resume::factory()->createOne(['summary' => null]);
        ResumeEducation::factory()->createOne([
            'resume_id' => $resume->id,
            'institution' => 'KPI',
            'degree' => 'Bachelor',
            'field_of_study' => 'Computer Science',
            'start_date' => '2015-09-01',
            'end_date' => '2019-06-01',
            'description' => '<p>Диплом з відзнакою</p>',
        ]);

        $this->assertStringContainsString("## Education\n\n### KPI\nBachelor, Computer Science (2015 – 2019)\nДиплом з відзнакою", $this->build($resume));
    }

    /**
     * @return void
     */
    public function testLanguageWithCustomLevelLabel(): void
    {
        $resume = Resume::factory()->createOne(['summary' => null]);
        ResumeLanguage::factory()->createOne(['resume_id' => $resume->id, 'language' => 'English', 'level' => ResumeLanguageLevel::B2, 'level_label' => 'Fluent']);

        $this->assertStringContainsString("## Languages\n\n- English: Fluent", $this->build($resume));
    }

    /**
     * @param Resume $resume
     *
     * @return string
     */
    private function build(Resume $resume): string
    {
        return app(BuildResumeTextTask::class)->run(app(FindUserResumeTask::class)->run($resume->user_id, $resume->id));
    }
}
