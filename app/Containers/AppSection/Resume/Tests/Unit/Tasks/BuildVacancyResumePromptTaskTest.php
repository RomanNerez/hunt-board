<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Company\Models\Company;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Tasks\BuildVacancyResumePromptTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(BuildVacancyResumePromptTask::class)]
final class BuildVacancyResumePromptTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testPromptContainsVacancyAndResumeText(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'title' => 'PHP Developer',
            'company_id' => Company::factory()->createOne(['name' => 'Acme'])->id,
            'description' => '<p>Потрібен досвід з <strong>Laravel</strong></p><ul><li>Queues</li><li>Redis</li></ul>',
        ]);
        $resume = Resume::factory()->createOne(['first_name' => 'Роман', 'last_name' => 'Нерез', 'headline' => null, 'summary' => null]);

        $prompt = app(BuildVacancyResumePromptTask::class)->run($vacancy, $resume);

        $this->assertStringStartsWith('Ти досвідчений HR-рекрутер і експерт з ATS-систем.', $prompt);
        $this->assertStringContainsString("ВАКАНСІЯ:\nПосада: PHP Developer\nКомпанія: Acme\n\nПотрібен досвід з Laravel\n\n- Queues\n- Redis\n\nМОЄ РЕЗЮМЕ:\n# Роман Нерез", $prompt);
        $this->assertStringContainsString("обов'язки та досягнення", $prompt);
        $this->assertStringNotContainsString('<strong>', $prompt);
        $this->assertStringNotContainsString('{{vacancy_description}}', $prompt);
        $this->assertStringNotContainsString('{{resume_text}}', $prompt);
    }

    /**
     * @return void
     */
    public function testVacancyWithoutDescriptionHasOnlyTitleAndCompany(): void
    {
        $vacancy = Vacancy::factory()->createOne([
            'title' => 'PHP Developer',
            'company_id' => Company::factory()->createOne(['name' => 'Acme'])->id,
            'description' => null,
        ]);
        $resume = Resume::factory()->createOne(['first_name' => 'Роман', 'last_name' => 'Нерез', 'headline' => null, 'summary' => null]);

        $prompt = app(BuildVacancyResumePromptTask::class)->run($vacancy, $resume);

        $this->assertStringContainsString("ВАКАНСІЯ:\nПосада: PHP Developer\nКомпанія: Acme\n\nМОЄ РЕЗЮМЕ:", $prompt);
    }
}
