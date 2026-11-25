<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Support;

use App\Containers\AppSection\Resume\Support\HtmlToPlainText;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(HtmlToPlainText::class)]
final class HtmlToPlainTextTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testParagraphsAreSeparatedByBlankLineWithoutTags(): void
    {
        $text = HtmlToPlainText::convert('<p>Розробляю на <strong>Laravel</strong> &amp; Vue</p><p>Другий<br>рядок</p>');

        $this->assertSame("Розробляю на Laravel & Vue\n\nДругий\nрядок", $text);
    }

    /**
     * @return void
     */
    public function testBulletListItemsStartWithDash(): void
    {
        $text = HtmlToPlainText::convert('<p>Вмію:</p><ul><li><p>API</p></li><li><p>Queues</p></li></ul><p>Кінець</p>');

        $this->assertSame("Вмію:\n\n- API\n- Queues\n\nКінець", $text);
    }

    /**
     * @return void
     */
    public function testOrderedListItemsAreNumbered(): void
    {
        $text = HtmlToPlainText::convert('<ol><li>Перше</li><li>Друге</li><li>Третє</li></ol>');

        $this->assertSame("1. Перше\n2. Друге\n3. Третє", $text);
    }

    /**
     * @return void
     */
    public function testNestedListIsIndented(): void
    {
        $text = HtmlToPlainText::convert('<ul><li>Backend<ul><li>PHP</li></ul></li></ul>');

        $this->assertSame("- Backend\n  - PHP", $text);
    }

    /**
     * @return void
     */
    public function testLinkShowsTextAndUrl(): void
    {
        $text = HtmlToPlainText::convert('<p>Дивіться <a href="https://example.com">demo</a>.</p>');

        $this->assertSame('Дивіться demo (https://example.com).', $text);
    }

    /**
     * @return void
     */
    public function testLinkWithUrlAsTextIsNotDuplicated(): void
    {
        $this->assertSame('https://example.com', HtmlToPlainText::convert('<a href="https://example.com">https://example.com</a>'));
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function emptyProvider(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'empty paragraph' => ['<p></p>'],
            'whitespace' => ["<p> </p>\n"],
        ];
    }

    /**
     * @param string|null $html
     *
     * @return void
     */
    #[DataProvider('emptyProvider')]
    public function testEmptyHtmlGivesEmptyString(string|null $html): void
    {
        $this->assertSame('', HtmlToPlainText::convert($html));
    }
}
