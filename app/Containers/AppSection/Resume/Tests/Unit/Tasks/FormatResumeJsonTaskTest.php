<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Resume\Support\ResumeJsonSyntax;
use App\Containers\AppSection\Resume\Tasks\FormatResumeJsonTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FormatResumeJsonTask::class)]
#[CoversClass(ResumeJsonSyntax::class)]
final class FormatResumeJsonTaskTest extends UnitTestCase
{
    /**
     * @var string
     */
    private const ONE_LINE_JSON = '{"first_name":"Роман","last_name":"Нерез","links":[{"label":"GitHub","url":"https://github.com/roman"}],"skills":[]}';

    /**
     * @return void
     */
    public function testOneLineJsonBecomesIndentedWithSameData(): void
    {
        $formatted = app(FormatResumeJsonTask::class)->run(self::ONE_LINE_JSON);

        $this->assertStringContainsString("\n    \"first_name\": \"Роман\",\n", $formatted);
        $this->assertSame(json_decode(self::ONE_LINE_JSON, true, flags: JSON_THROW_ON_ERROR), json_decode($formatted, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * @return void
     */
    public function testKeepsCyrillicAndSlashesUnescaped(): void
    {
        $formatted = app(FormatResumeJsonTask::class)->run(self::ONE_LINE_JSON);

        $this->assertStringContainsString('"https://github.com/roman"', $formatted);
        $this->assertStringNotContainsString('\u', $formatted);
        $this->assertStringNotContainsString('\/', $formatted);
    }

    /**
     * @return void
     */
    public function testRemovesMarkdownFence(): void
    {
        $task = app(FormatResumeJsonTask::class);

        $this->assertSame($task->run(self::ONE_LINE_JSON), $task->run("```json\n" . self::ONE_LINE_JSON . "\n```"));
    }

    /**
     * @return void
     */
    public function testEmptyObjectStaysObject(): void
    {
        $this->assertSame("{\n    \"links\": {},\n    \"skills\": []\n}", app(FormatResumeJsonTask::class)->run('{"links":{},"skills":[]}'));
    }

    /**
     * @return void
     */
    public function testSyntaxErrorThrowsWithLine(): void
    {
        try {
            app(FormatResumeJsonTask::class)->run("```json\n{\"first_name\": \"Роман\",}\n```");
        } catch (ValidationException $exception) {
            $this->assertSame(['json' => ['Некоректний JSON: рядок 2, позиція 24']], $exception->errors());

            return;
        }

        $this->fail('ValidationException was not thrown.');
    }
}
