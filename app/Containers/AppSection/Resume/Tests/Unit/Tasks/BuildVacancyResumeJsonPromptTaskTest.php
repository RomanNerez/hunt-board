<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Company\Models\Company;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Support\VacancyPromptText;
use App\Containers\AppSection\Resume\Tasks\BuildResumeJsonTask;
use App\Containers\AppSection\Resume\Tasks\BuildVacancyResumeJsonPromptTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(BuildVacancyResumeJsonPromptTask::class)]
#[CoversClass(VacancyPromptText::class)]
final class BuildVacancyResumeJsonPromptTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testPromptContainsVacancyAndResumeJson(): void
    {
        $vacancy = $this->vacancy();
        $resume = Resume::factory()->createOne(['first_name' => 'Роман', 'last_name' => 'Нерез']);
        ResumeLink::factory()->createOne(['resume_id' => $resume->id, 'url' => 'https://github.com/roman']);

        $prompt = app(BuildVacancyResumeJsonPromptTask::class)->run($vacancy, $resume);

        $this->assertStringContainsString("ВАКАНСІЯ:\nПосада: PHP Developer\nКомпанія: Acme\n\nПотрібен досвід з Laravel\n\nМОЄ РЕЗЮМЕ (JSON):\n", $prompt);
        $this->assertStringEndsWith("\n" . app(BuildResumeJsonTask::class)->encode($resume), $prompt);
        $this->assertStringContainsString('Відповідай лише повним JSON-обʼєктом', $prompt);
        $this->assertStringNotContainsString('<strong>Laravel', $prompt);
    }

    /**
     * @return void
     */
    public function testPromptHasHonestAdaptationRulesAndAllowedValues(): void
    {
        $prompt = app(BuildVacancyResumeJsonPromptTask::class)->run($this->vacancy(), Resume::factory()->createOne());

        $this->assertStringContainsString('Не вигадуй компанії, посади, дати й технології, яких немає в резюме', $prompt);
        $this->assertStringContainsString('locale — мова резюме: "en", "uk".', $prompt);
        $this->assertStringContainsString('"full_time", "part_time", "contract", "freelance", "internship" або null', $prompt);
        $this->assertStringContainsString('"a1", "a2", "b1", "b2", "c1", "c2", "native" або null', $prompt);
        $this->assertStringContainsString('РРРР-ММ', $prompt);
        $this->assertStringNotContainsString('&quot;', $prompt);
    }

    /**
     * @return void
     */
    public function testPromptAsksForStrictJsonInCodeBlock(): void
    {
        $prompt = app(BuildVacancyResumeJsonPromptTask::class)->run($this->vacancy(), Resume::factory()->createOne());

        $this->assertStringContainsString('Подвійні лапки всередині рядка екрануй як \"', $prompt);
        $this->assertStringContainsString('без Markdown-розмітки на кшталт [текст](адреса)', $prompt);
        $this->assertStringContainsString('Виведи його одним блоком коду з позначкою json', $prompt);
    }

    /**
     * @return void
     */
    public function testPromptMatchesReferenceText(): void
    {
        $resume = Resume::factory()->createOne([
            'first_name' => 'Roman',
            'last_name' => 'Nerez',
            'headline' => 'PHP Developer',
            'summary' => '<p>Laravel</p>',
        ]);

        $prompt = app(BuildVacancyResumeJsonPromptTask::class)->run($this->vacancy(), $resume);

        $this->assertStringEqualsFile(__DIR__ . '/Fixtures/vacancy-resume-json-prompt.txt', $prompt . "\n");
    }

    /**
     * @return Vacancy
     */
    private function vacancy(): Vacancy
    {
        return Vacancy::factory()->createOne([
            'title' => 'PHP Developer',
            'company_id' => Company::factory()->createOne(['name' => 'Acme'])->id,
            'description' => '<p>Потрібен досвід з <strong>Laravel</strong></p>',
        ]);
    }
}
