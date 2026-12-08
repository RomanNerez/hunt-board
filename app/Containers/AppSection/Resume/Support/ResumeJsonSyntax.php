<?php

namespace App\Containers\AppSection\Resume\Support;

use Illuminate\Validation\ValidationException;
use Seld\JsonLint\JsonParser;

use function Safe\preg_match;

final class ResumeJsonSyntax
{
    /**
     * @var string
     */
    public const ERROR_KEY = 'json';

    /**
     * @var string
     */
    public const INVALID_JSON_MESSAGE = 'Некоректний JSON';

    /**
     * @param string $json
     *
     * @return array{0: string, 1: int}
     */
    public static function withoutFence(string $json): array
    {
        preg_match('/\A(\s*```[\w-]*(?:[^\S\n]*\n)*)(.*?)\s*```\s*\z/s', $json, $fence);

        if (isset($fence[1], $fence[2])) {
            return [$fence[2], substr_count($fence[1], "\n")];
        }

        preg_match('/\A(?:[^\S\n]*\n)*/', $json, $blankLines);
        $leading = $blankLines[0] ?? '';

        return [rtrim(substr($json, strlen($leading))), substr_count($leading, "\n")];
    }

    /**
     * @param string $json
     * @param int $lineOffset
     *
     * @return ValidationException
     */
    public static function syntaxError(string $json, int $lineOffset): ValidationException
    {
        return ValidationException::withMessages([self::ERROR_KEY => self::syntaxMessage($json, $lineOffset)]);
    }

    /**
     * @return ValidationException
     */
    public static function invalidJson(): ValidationException
    {
        return ValidationException::withMessages([self::ERROR_KEY => self::INVALID_JSON_MESSAGE]);
    }

    /**
     * @param string $json
     * @param int $lineOffset
     *
     * @return string
     */
    private static function syntaxMessage(string $json, int $lineOffset): string
    {
        $details = (new JsonParser())->lint($json)?->getDetails();

        if (!isset($details['line'])) {
            return self::INVALID_JSON_MESSAGE;
        }

        $line = $details['line'] + 1;
        $message = sprintf('%s: рядок %d', self::INVALID_JSON_MESSAGE, $line + $lineOffset);

        if (!isset($details['loc']) || $details['loc']['last_line'] !== $line) {
            return $message;
        }

        return sprintf('%s, позиція %d', $message, self::column($json, $line, $details['loc']['last_column']));
    }

    /**
     * @param string $json
     * @param int $line
     * @param int $byteColumn
     *
     * @return int
     */
    private static function column(string $json, int $line, int $byteColumn): int
    {
        $text = explode("\n", $json)[$line - 1] ?? '';

        return mb_strlen(substr($text, 0, $byteColumn)) + 1;
    }
}
