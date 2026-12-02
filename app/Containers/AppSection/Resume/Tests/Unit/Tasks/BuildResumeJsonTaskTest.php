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
use App\Containers\AppSection\Resume\Tasks\BuildResumeJsonTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Stack\Models\Stack;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\CoversClass;

use function Safe\json_decode;

#[CoversClass(BuildResumeJsonTask::class)]
final class BuildResumeJsonTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testTopLevelFieldsWithoutServiceKeys(): void
    {
        $resume = Resume::factory()->application()->createOne([
            'first_name' => 'Roman',
            'last_name' => 'Nerez',
            'headline' => 'PHP Developer',
            'summary' => '<p>Пишу на <strong>Laravel</strong></p>',
        ]);
        ResumeLink::factory()->createOne(['resume_id' => $resume->id]);

        $json = app(BuildResumeJsonTask::class)->run($resume);

        $this->assertSame(
            ['locale', 'first_name', 'last_name', 'headline', 'summary', 'links', 'skills', 'experiences', 'educations', 'languages'],
            array_keys($json),
        );
        $this->assertSame('en', $json['locale']);
        $this->assertSame('Roman', $json['first_name']);
        $this->assertSame('Nerez', $json['last_name']);
        $this->assertSame('PHP Developer', $json['headline']);
        $this->assertSame('<p>Пишу на <strong>Laravel</strong></p>', $json['summary']);
        $this->assertNoServiceKeys($json);
    }

    /**
     * @return void
     */
    public function testStacksAreNamesInOrder(): void
    {
        $resume = Resume::factory()->createOne();
        [$php, $laravel, $postgres] = [
            Stack::factory()->createOne(['name' => 'PHP']),
            Stack::factory()->createOne(['name' => 'Laravel']),
            Stack::factory()->createOne(['name' => 'PostgreSQL']),
        ];
        $experience = ResumeExperience::factory()->createOne(['resume_id' => $resume->id]);
        $project = ResumeExperienceProject::factory()->createOne(['resume_experience_id' => $experience->id, 'name' => 'Equally']);
        $project->stacks()->attach([$laravel->id => ['sort' => 1], $php->id => ['sort' => 0]]);
        $skill = ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Backend']);
        $skill->stacks()->attach($postgres->id, ['sort' => 0]);

        $json = app(BuildResumeJsonTask::class)->run($resume);

        $this->assertSame(['category' => 'Backend', 'stack' => ['PostgreSQL'], 'is_visible' => true], Arr::get($json, 'skills.0'));
        $this->assertSame([
            'name' => 'Equally',
            'role' => $project->role,
            'description' => $project->description,
            'stack' => ['PHP', 'Laravel'],
            'is_visible' => true,
        ], Arr::get($json, 'experiences.0.projects.0'));
    }

    /**
     * @return void
     */
    public function testDatesAreMonthsAndEnumsAreValues(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeExperience::factory()->createOne([
            'resume_id' => $resume->id,
            'company' => 'Acme',
            'employment_type' => ResumeEmploymentType::FullTime,
            'start_date' => '2022-03-01',
            'end_date' => null,
        ]);
        ResumeEducation::factory()->createOne([
            'resume_id' => $resume->id,
            'start_date' => '2015-09-01',
            'end_date' => '2019-06-01',
        ]);
        ResumeLanguage::factory()->createOne(['resume_id' => $resume->id, 'language' => 'English', 'level' => ResumeLanguageLevel::B2]);

        $json = app(BuildResumeJsonTask::class)->run($resume);

        $this->assertSame('full_time', Arr::get($json, 'experiences.0.employment_type'));
        $this->assertSame('2022-03', Arr::get($json, 'experiences.0.start_date'));
        $this->assertNull(Arr::get($json, 'experiences.0.end_date'));
        $this->assertSame('2015-09', Arr::get($json, 'educations.0.start_date'));
        $this->assertSame('2019-06', Arr::get($json, 'educations.0.end_date'));
        $this->assertSame('b2', Arr::get($json, 'languages.0.level'));
    }

    /**
     * @return void
     */
    public function testHiddenItemIsPresentAsInvisible(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'label' => 'Telegram', 'url' => 'https://t.me/roman', 'is_visible' => false]);

        $json = app(BuildResumeJsonTask::class)->run($resume);

        $this->assertSame([['icon' => Arr::get($json, 'links.0.icon'), 'label' => 'Telegram', 'url' => 'https://t.me/roman', 'is_visible' => false]], $json['links']);
    }

    /**
     * @return void
     */
    public function testItemsFollowSortOrder(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'Globex', 'sort_order' => 1]);
        ResumeExperience::factory()->createOne(['resume_id' => $resume->id, 'company' => 'Acme', 'sort_order' => 0]);

        $json = app(BuildResumeJsonTask::class)->run($resume);

        $this->assertSame(['Acme', 'Globex'], array_column(Arr::wrap($json['experiences']), 'company'));
    }

    /**
     * @return void
     */
    public function testEncodeIsPrettyAndKeepsUnicodeAndSlashes(): void
    {
        $resume = Resume::factory()->createOne(['first_name' => 'Роман']);
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'url' => 'https://github.com/roman']);

        $encoded = app(BuildResumeJsonTask::class)->encode($resume);

        $this->assertStringContainsString("\n    \"first_name\": \"Роман\",", $encoded);
        $this->assertStringContainsString('"url": "https://github.com/roman"', $encoded);
        $this->assertSame(app(BuildResumeJsonTask::class)->run($resume), json_decode($encoded, true));
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return void
     */
    private function assertNoServiceKeys(array $data): void
    {
        foreach ($data as $key => $value) {
            $this->assertNotContains($key, ['id', 'kind', 'user_id', 'sort_order', 'resume_id'], "Unexpected key {$key}");

            if (is_array($value)) {
                $this->assertNoServiceKeys($value);
            }
        }
    }
}
