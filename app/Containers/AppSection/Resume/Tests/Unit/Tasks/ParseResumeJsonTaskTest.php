<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Resume\Support\ResumeJsonRules;
use App\Containers\AppSection\Resume\Tasks\ParseResumeJsonTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ParseResumeJsonTask::class)]
#[CoversClass(ResumeJsonRules::class)]
final class ParseResumeJsonTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testMinimalJsonGetsDefaultLocaleAndEmptySections(): void
    {
        $data = app(ParseResumeJsonTask::class)->run('{"first_name": "Роман", "last_name": "Нерез"}');

        $this->assertSame([
            'locale' => 'en',
            'first_name' => 'Роман',
            'last_name' => 'Нерез',
            'headline' => null,
            'summary' => null,
            'links' => [],
            'skills' => [],
            'experiences' => [],
            'educations' => [],
            'languages' => [],
        ], $data);
    }

    /**
     * @return void
     */
    public function testIgnoresKindAndUnknownKeys(): void
    {
        $data = app(ParseResumeJsonTask::class)->run($this->resumeJson([
            'kind' => 'application',
            'id' => 5,
            'links' => [['label' => 'GitHub', 'url' => 'https://github.com/roman', 'sort_order' => 3]],
        ]));

        $this->assertArrayNotHasKey('kind', $data);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame([['icon' => null, 'label' => 'GitHub', 'url' => 'https://github.com/roman', 'is_visible' => true]], $data['links']);
    }

    /**
     * @return void
     */
    public function testNormalizesDatesAndKeepsStackNames(): void
    {
        $data = app(ParseResumeJsonTask::class)->run($this->resumeJson([
            'locale' => 'uk',
            'skills' => [['category' => 'Backend', 'stack' => ['PHP', 'Laravel'], 'is_visible' => false]],
            'experiences' => [[
                'company' => 'Acme',
                'position' => 'Developer',
                'employment_type' => 'full_time',
                'start_date' => '2022-03',
                'end_date' => null,
                'projects' => [['name' => 'Equally', 'stack' => ['Redis']]],
            ]],
            'educations' => [['institution' => 'KPI', 'start_date' => '2015-09', 'end_date' => '2019-06']],
            'languages' => [['language' => 'English', 'level' => 'b2']],
        ]));

        $this->assertSame('uk', $data['locale']);
        $this->assertSame([['category' => 'Backend', 'stack' => ['PHP', 'Laravel'], 'is_visible' => false]], $data['skills']);
        $this->assertSame('2022-03-01', Arr::get($data, 'experiences.0.start_date'));
        $this->assertNull(Arr::get($data, 'experiences.0.end_date'));
        $this->assertSame('full_time', Arr::get($data, 'experiences.0.employment_type'));
        $this->assertSame(['Redis'], Arr::get($data, 'experiences.0.projects.0.stack'));
        $this->assertSame('2015-09-01', Arr::get($data, 'educations.0.start_date'));
        $this->assertSame('2019-06-01', Arr::get($data, 'educations.0.end_date'));
        $this->assertSame('b2', Arr::get($data, 'languages.0.level'));
    }

    /**
     * @return void
     */
    public function testAcceptsJsonInsideMarkdownFence(): void
    {
        $json = '{"first_name": "Роман", "last_name": "Нерез"}';

        $plain = app(ParseResumeJsonTask::class)->run($json);

        $this->assertSame($plain, app(ParseResumeJsonTask::class)->run("```json\n{$json}\n```"));
        $this->assertSame($plain, app(ParseResumeJsonTask::class)->run("  ```\n{$json}\n```  \n"));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidJsonProvider(): array
    {
        return [
            'корінь-масив' => ['[]'],
            'корінь-рядок' => ['"Роман"'],
        ];
    }

    /**
     * @param string $json
     *
     * @return void
     */
    #[DataProvider('invalidJsonProvider')]
    public function testRejectsInvalidJson(string $json): void
    {
        $this->assertSame(['Некоректний JSON'], $this->errors($json));
    }

    /**
     * @return void
     */
    public function testSyntaxErrorNamesLineAndPosition(): void
    {
        $this->assertSame(['Некоректний JSON: рядок 1, позиція 24'], $this->errors('{"first_name": "Роман",'));
        $this->assertSame(['Некоректний JSON: рядок 1, позиція 1'], $this->errors(''));
    }

    /**
     * @return void
     */
    public function testSyntaxErrorInsideFenceCountsFenceLine(): void
    {
        $this->assertSame(['Некоректний JSON: рядок 4'], $this->errors("```json\n{\n\"first_name\": \"Роман\",\n}\n```"));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function ruleViolationProvider(): array
    {
        return [
            'відсутнє імʼя' => [['first_name' => null], 'first_name'],
            'задовге прізвище' => [['last_name' => str_repeat('а', 256)], 'last_name'],
            'невідома мова резюме' => [['locale' => 'de'], 'locale'],
            'небезпечна адреса посилання' => [['links' => [['label' => 'X', 'url' => 'javascript:alert(1)']]], 'links.0.url'],
            'невідома іконка' => [['links' => [['label' => 'X', 'url' => 'https://x.com', 'icon' => 'fab-unknown']]], 'links.0.icon'],
            'посилання без підпису' => [['links' => [['url' => 'https://x.com']]], 'links.0.label'],
            'обʼєкт замість масиву' => [['links' => ['a' => ['label' => 'X', 'url' => 'https://x.com']]], 'links'],
            'група без технологій' => [['skills' => [['category' => 'Backend', 'stack' => []]]], 'skills.0.stack'],
            'порожня назва технології' => [['skills' => [['stack' => ['  ']]]], 'skills.0.stack.0'],
            'задовга назва технології' => [['skills' => [['stack' => [str_repeat('a', 101)]]]], 'skills.0.stack.0'],
            'досвід без компанії' => [['experiences' => [['position' => 'Dev', 'start_date' => '2022-03']]], 'experiences.0.company'],
            'досвід без початку' => [['experiences' => [['company' => 'Acme', 'position' => 'Dev']]], 'experiences.0.start_date'],
            'дата не в форматі місяця' => [['experiences' => [['company' => 'Acme', 'position' => 'Dev', 'start_date' => '2022-03-15']]], 'experiences.0.start_date'],
            'кінець раніше початку' => [['experiences' => [['company' => 'Acme', 'position' => 'Dev', 'start_date' => '2022-03', 'end_date' => '2021-01']]], 'experiences.0.end_date'],
            'сайт компанії не http' => [['experiences' => [['company' => 'Acme', 'company_url' => 'ftp://acme', 'position' => 'Dev', 'start_date' => '2022-03']]], 'experiences.0.company_url'],
            'невідомий тип зайнятості' => [['experiences' => [['company' => 'Acme', 'position' => 'Dev', 'start_date' => '2022-03', 'employment_type' => 'remote']]], 'experiences.0.employment_type'],
            'проєкт без назви' => [['experiences' => [['company' => 'Acme', 'position' => 'Dev', 'start_date' => '2022-03', 'projects' => [['role' => 'Lead']]]]], 'experiences.0.projects.0.name'],
            'освіта: кінець раніше початку' => [['educations' => [['institution' => 'KPI', 'start_date' => '2019-06', 'end_date' => '2015-09']]], 'educations.0.end_date'],
            'невідомий рівень мови' => [['languages' => [['language' => 'English', 'level' => 'expert']]], 'languages.0.level'],
            'повтор мови' => [['languages' => [['language' => 'English'], ['language' => 'english']]], 'languages.1.language'],
            'видимість не булева' => [['languages' => [['language' => 'English', 'is_visible' => 'yes']]], 'languages.0.is_visible'],
        ];
    }

    /**
     * @param array<string, mixed> $override
     * @param string $path
     *
     * @return void
     */
    #[DataProvider('ruleViolationProvider')]
    public function testRuleViolationNamesPathOnJsonField(array $override, string $path): void
    {
        $errors = $this->errors($this->resumeJson($override));

        $this->assertNotEmpty(array_filter($errors, static fn (string $message): bool => str_starts_with($message, "{$path}: ")), implode("\n", $errors));
    }

    /**
     * @return void
     */
    public function testEducationEndWithoutStartIsAccepted(): void
    {
        $data = app(ParseResumeJsonTask::class)->run($this->resumeJson([
            'educations' => [['institution' => 'KPI', 'start_date' => null, 'end_date' => '2019-06']],
        ]));

        $this->assertSame('2019-06-01', Arr::get($data, 'educations.0.end_date'));
    }

    /**
     * @param array<string, mixed> $override
     *
     * @return string
     */
    private function resumeJson(array $override = []): string
    {
        return json_encode(['first_name' => 'Роман', 'last_name' => 'Нерез', ...$override], JSON_THROW_ON_ERROR);
    }

    /**
     * @param string $json
     *
     * @return list<string>
     */
    private function errors(string $json): array
    {
        try {
            app(ParseResumeJsonTask::class)->run($json);
        } catch (ValidationException $exception) {
            $this->assertSame(['json'], array_keys($exception->errors()));

            /** @var list<string> $messages */
            $messages = $exception->errors()['json'];

            return $messages;
        }

        $this->fail('ValidationException was not thrown.');
    }
}
