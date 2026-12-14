<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Company\Models\Company;
use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Resume\Models\CareerReference;
use App\Containers\AppSection\Resume\Support\PromptEnumValues;
use App\Containers\AppSection\Resume\Tasks\BuildCareerReferencePromptTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(BuildCareerReferencePromptTask::class)]
#[CoversClass(PromptEnumValues::class)]
final class BuildCareerReferencePromptTaskTest extends UnitTestCase
{
    /**
     * @var string
     */
    private const REFERENCE = "# Acme\n\n## Project Equally\n\n- Laravel, \"PostgreSQL\" & <Redis>\n- {{ \$notBlade }} @include('x')";

    /**
     * @return void
     */
    public function testMasterPromptContainsReferenceUnchangedAndJsonFormat(): void
    {
        $user = $this->userWithReference();
        CareerReference::factory()->createOne(['content' => '# Globex']);

        $prompt = app(BuildCareerReferencePromptTask::class)->run($user->id, ResumeLocale::English);

        $this->assertStringEndsWith("ДОВІДНИК МОГО ДОСВІДУ (Markdown):\n" . self::REFERENCE, $prompt);
        $this->assertStringNotContainsString('# Globex', $prompt);
        $this->assertStringContainsString('допустимі значення: "en", "uk". Постав "locale": "en".', $prompt);
        $this->assertStringContainsString('"full_time", "part_time", "contract", "freelance", "internship" або null', $prompt);
        $this->assertStringContainsString('"a1", "a2", "b1", "b2", "c1", "c2", "native" або null', $prompt);
        $this->assertStringContainsString('РРРР-ММ', $prompt);
        $this->assertStringContainsString('icon (завжди null)', $prompt);
        $this->assertStringContainsString('Відповідай лише повним JSON-обʼєктом', $prompt);
        $this->assertStringContainsString('Виведи його одним блоком коду з позначкою json', $prompt);
        $this->assertStringNotContainsString('ВАКАНСІЯ:', $prompt);
    }

    /**
     * @return void
     */
    public function testPromptHasHonestCompositionRulesInChosenLanguage(): void
    {
        $user = $this->userWithReference();

        $english = app(BuildCareerReferencePromptTask::class)->run($user->id, ResumeLocale::English);
        $ukrainian = app(BuildCareerReferencePromptTask::class)->run($user->id, ResumeLocale::Ukrainian);

        $this->assertStringContainsString('Не вигадуй компанії, посади, дати, технології й досягнення, яких немає в довіднику', $english);
        $this->assertStringContainsString('Пиши всі тексти резюме англійською, а технічні терміни й назви технологій залишай англійською.', $english);
        $this->assertStringContainsString('Постав "locale": "uk".', $ukrainian);
        $this->assertStringContainsString('Пиши всі тексти резюме українською', $ukrainian);
        $this->assertStringNotContainsString('"locale": "en"', $ukrainian);
    }

    /**
     * @return void
     */
    public function testUserWithoutReferenceGetsPromptWithEmptyReference(): void
    {
        $prompt = app(BuildCareerReferencePromptTask::class)->run(User::factory()->createOne()->id, ResumeLocale::English);

        $this->assertStringEndsWith('ДОВІДНИК МОГО ДОСВІДУ (Markdown):', $prompt);
    }

    /**
     * @return void
     */
    public function testVacancyPromptContainsVacancyWithoutHtmlAndReference(): void
    {
        $user = $this->userWithReference();
        $vacancy = Vacancy::factory()->createOne([
            'title' => 'PHP Developer',
            'company_id' => Company::factory()->createOne(['name' => 'Acme Corp'])->id,
            'description' => '<p>Потрібен досвід з <strong>Laravel</strong></p>',
        ]);

        $prompt = app(BuildCareerReferencePromptTask::class)->run($user->id, ResumeLocale::Ukrainian, $vacancy);

        $this->assertStringContainsString("ВАКАНСІЯ:\nПосада: PHP Developer\nКомпанія: Acme Corp\n\nПотрібен досвід з Laravel\n\nДОВІДНИК МОГО ДОСВІДУ (Markdown):\n" . self::REFERENCE, $prompt);
        $this->assertStringNotContainsString('<strong>Laravel', $prompt);
        $this->assertStringContainsString('Вибери з довідника досвід, проєкти, навички й досягнення, релевантні вакансії, і підкресли їх', $prompt);
        $this->assertStringContainsString('Не вигадуй компанії, посади, дати, технології й досягнення', $prompt);
        $this->assertStringContainsString('Постав "locale": "uk".', $prompt);
        $this->assertStringContainsString('Відповідай лише повним JSON-обʼєктом', $prompt);
    }

    /**
     * @return void
     */
    public function testVacancyWithoutDescriptionHasTitleAndCompany(): void
    {
        $user = $this->userWithReference();
        $vacancy = Vacancy::factory()->createOne([
            'title' => 'PHP Developer',
            'company_id' => Company::factory()->createOne(['name' => 'Acme Corp'])->id,
            'description' => null,
        ]);

        $prompt = app(BuildCareerReferencePromptTask::class)->run($user->id, ResumeLocale::English, $vacancy);

        $this->assertStringContainsString("ВАКАНСІЯ:\nПосада: PHP Developer\nКомпанія: Acme Corp\n\nДОВІДНИК МОГО ДОСВІДУ (Markdown):\n", $prompt);
    }

    /**
     * @return User
     */
    private function userWithReference(): User
    {
        $user = User::factory()->createOne();
        CareerReference::factory()->createOne(['user_id' => $user->id, 'content' => self::REFERENCE]);

        return $user;
    }
}
