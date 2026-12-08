<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Support\ResumeJsonSyntax;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Illuminate\Validation\ValidationException;

final class FormatResumeJsonTask extends ParentTask
{
    /**
     * @param string $json
     *
     * @return string
     *
     * @throws ValidationException
     */
    public function run(string $json): string
    {
        [$content, $lineOffset] = ResumeJsonSyntax::withoutFence($json);

        try {
            return json_encode(
                json_decode($content, flags: JSON_THROW_ON_ERROR),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            );
        } catch (\JsonException) {
            throw ResumeJsonSyntax::syntaxError($content, $lineOffset);
        }
    }
}
