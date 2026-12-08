<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Support;

use App\Containers\AppSection\Resume\Support\ResumeJsonSyntax;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ResumeJsonSyntax::class)]
final class ResumeJsonSyntaxTest extends UnitTestCase
{
    /**
     * @return array<string, array{string, string, int}>
     */
    public static function fenceProvider(): array
    {
        return [
            'без огорожі' => ['{"a": 1}', '{"a": 1}', 0],
            'без огорожі з порожніми рядками' => ["\n  \n{\"a\": 1}\n\n", '{"a": 1}', 2],
            'відступ першого рядка зберігається' => ["\n  {\"a\": 1}", '  {"a": 1}', 1],
            'огорожа json' => ["```json\n{\"a\": 1}\n```", '{"a": 1}', 1],
            'огорожа з провідними порожніми рядками' => ["\n\n  ```\n\n{\"a\": 1}\n```  \n", '{"a": 1}', 4],
        ];
    }

    /**
     * @param string $json
     * @param string $content
     * @param int $lineOffset
     *
     * @return void
     */
    #[DataProvider('fenceProvider')]
    public function testWithoutFenceReturnsContentAndLinesBeforeIt(string $json, string $content, int $lineOffset): void
    {
        $this->assertSame([$content, $lineOffset], ResumeJsonSyntax::withoutFence($json));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function syntaxErrorProvider(): array
    {
        return [
            'обрізаний кінець' => [
                '{"first_name": "Роман",',
                'Некоректний JSON: рядок 1, позиція 24',
            ],
            'пропущена кома між рядками' => [
                "{\n    \"first_name\": \"Роман\",\n    \"last_name\": \"Нерез\"\n    \"headline\": \"Developer\"\n}",
                'Некоректний JSON: рядок 4',
            ],
            'кома в кінці обʼєкта' => [
                "{\n    \"first_name\": \"Роман\",\n    \"last_name\": \"Нерез\",\n}",
                'Некоректний JSON: рядок 4',
            ],
            'незакритий рядок' => [
                "{\n    \"first_name\": \"Роман,\n    \"last_name\": \"Нерез\"\n}",
                'Некоректний JSON: рядок 2, позиція 18',
            ],
            'помилка всередині огорожі' => [
                "```json\n{\n    \"first_name\": \"Роман\" \"last_name\": \"Нерез\"\n}\n```",
                'Некоректний JSON: рядок 3, позиція 26',
            ],
            'огорожа з провідними порожніми рядками' => [
                "\n\n```json\n{\"a\": 1,}\n```",
                'Некоректний JSON: рядок 4, позиція 9',
            ],
        ];
    }

    /**
     * @param string $json
     * @param string $message
     *
     * @return void
     */
    #[DataProvider('syntaxErrorProvider')]
    public function testSyntaxErrorNamesLineAndPositionAsPasted(string $json, string $message): void
    {
        [$content, $lineOffset] = ResumeJsonSyntax::withoutFence($json);

        $this->assertSame([ResumeJsonSyntax::ERROR_KEY => [$message]], ResumeJsonSyntax::syntaxError($content, $lineOffset)->errors());
    }

    /**
     * @return void
     */
    public function testSyntaxErrorWithoutLintErrorHasNoPosition(): void
    {
        $this->assertSame(['json' => ['Некоректний JSON']], ResumeJsonSyntax::syntaxError('{"a": 1}', 0)->errors());
    }
}
