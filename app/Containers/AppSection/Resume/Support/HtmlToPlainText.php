<?php

namespace App\Containers\AppSection\Resume\Support;

use function Safe\preg_replace;

final class HtmlToPlainText
{
    /**
     * @var string
     */
    private const BLOCK_BREAK = "\n\n";

    /**
     * @var string
     */
    private const INDENT = "\u{0001}\u{0001}";

    /**
     * @var list<string>
     */
    private const BLOCK_TAGS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'table', 'tr', 'hr'];

    /**
     * @param string|null $html
     *
     * @return string
     */
    public static function convert(string|null $html): string
    {
        if (null === $html || '' === trim($html)) {
            return '';
        }

        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>', \LIBXML_NOERROR | \LIBXML_NOWARNING | \LIBXML_HTML_NODEFDTD);

        $body = $document->getElementsByTagName('body')->item(0);

        if (null === $body) {
            return '';
        }

        return str_replace(self::INDENT, '  ', self::normalize(self::children($body)));
    }

    /**
     * @param \DOMNode $node
     *
     * @return string
     */
    private static function children(\DOMNode $node): string
    {
        $text = '';

        foreach ($node->childNodes as $child) {
            $text .= self::node($child);
        }

        return $text;
    }

    /**
     * @param \DOMNode $node
     *
     * @return string
     */
    private static function node(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return preg_replace('/\s+/u', ' ', $node->wholeText);
        }

        if (!$node instanceof \DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        return match (true) {
            'br' === $tag => "\n",
            'ul' === $tag => self::list($node, false),
            'ol' === $tag => self::list($node, true),
            'a' === $tag => self::link($node),
            in_array($tag, ['script', 'style'], true) => '',
            in_array($tag, self::BLOCK_TAGS, true) => self::BLOCK_BREAK . self::children($node) . self::BLOCK_BREAK,
            default => self::children($node),
        };
    }

    /**
     * @param \DOMElement $list
     * @param bool $ordered
     *
     * @return string
     */
    private static function list(\DOMElement $list, bool $ordered): string
    {
        $lines = [];
        $number = 1;

        foreach ($list->childNodes as $item) {
            if (!$item instanceof \DOMElement || 'li' !== strtolower($item->tagName)) {
                continue;
            }

            $marker = $ordered ? $number++ . '. ' : '- ';
            $content = preg_replace('/\n{2,}/', "\n", self::normalize(self::children($item)));

            $lines[] = $marker . str_replace("\n", "\n" . self::INDENT, $content);
        }

        return self::BLOCK_BREAK . implode("\n", $lines) . self::BLOCK_BREAK;
    }

    /**
     * @param \DOMElement $link
     *
     * @return string
     */
    private static function link(\DOMElement $link): string
    {
        $text = self::children($link);
        $url = trim($link->getAttribute('href'));

        if ('' === $url || trim($text) === $url) {
            return $text;
        }

        if ('' === trim($text)) {
            return $url;
        }

        return "{$text} ({$url})";
    }

    /**
     * @param string $text
     *
     * @return string
     */
    private static function normalize(string $text): string
    {
        $text = preg_replace('/[ \t]*\n[ \t]*/', "\n", $text);
        $text = preg_replace('/ {2,}/', ' ', $text);
        $text = preg_replace('/\n{3,}/', self::BLOCK_BREAK, $text);

        return trim($text);
    }
}
