<?php

namespace App\Containers\AppSection\Resume\Support;

final class PromptEnumValues
{
    /**
     * @param list<\BackedEnum> $cases
     *
     * @return string
     */
    public static function from(array $cases): string
    {
        return implode(', ', array_map(static fn (\BackedEnum $case): string => '"' . $case->value . '"', $cases));
    }
}
