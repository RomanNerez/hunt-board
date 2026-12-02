<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Schemas;

use App\Containers\AppSection\Resume\Tasks\ParseResumeJsonTask;
use Filament\Forms\Components\Textarea;
use Illuminate\Validation\ValidationException;

final class ResumeJsonTextarea
{
    /**
     * @return Textarea
     */
    public static function make(): Textarea
    {
        return Textarea::make('json')
            ->label('JSON резюме')
            ->placeholder('{"first_name": "...", "last_name": "...", ...}')
            ->required()
            ->rows(18)
            ->extraInputAttributes(['style' => 'font-family: var(--font-mono); font-size: 0.8125rem;'])
            ->rule(static fn (): \Closure => self::validJson(...));
    }

    /**
     * @param string $attribute
     * @param mixed $value
     * @param \Closure(string): mixed $fail
     *
     * @return void
     */
    private static function validJson(string $attribute, mixed $value, \Closure $fail): void
    {
        if (!is_string($value)) {
            return;
        }

        try {
            app(ParseResumeJsonTask::class)->run($value);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $fail($message);
            }
        }
    }
}
