<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Schemas;

use App\Containers\AppSection\Resume\Support\ResumeJsonSyntax;
use App\Containers\AppSection\Resume\Tasks\FormatResumeJsonTask;
use App\Containers\AppSection\Resume\Tasks\ParseResumeJsonTask;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Notifications\Notification;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

final class ResumeJsonEditor
{
    /**
     * @var string
     */
    public const FIELD = ResumeJsonSyntax::ERROR_KEY;

    /**
     * @return CodeEditor
     */
    public static function make(): CodeEditor
    {
        return CodeEditor::make(self::FIELD)
            ->label('JSON резюме')
            ->language(Language::Json)
            ->wrap()
            ->required()
            ->extraAttributes(['class' => 'hb-json-editor'])
            ->hintAction(
                Action::make('formatJson')
                    ->label('Форматувати')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->action(static function (CodeEditor $component): void {
                        self::format($component, notifyOnError: true);
                    }),
            )
            ->rule(static fn (): \Closure => self::validJson(...));
    }

    /**
     * @return \Closure(HasActions&HasSchemas): void
     */
    public static function formatBeforeValidation(): \Closure
    {
        return static function (HasActions&HasSchemas $livewire): void {
            $component = $livewire->getSchema((string) $livewire->getMountedActionSchemaName())?->getComponent(self::FIELD);

            if ($component instanceof CodeEditor) {
                self::format($component, notifyOnError: false);
            }
        };
    }

    /**
     * @param CodeEditor $component
     * @param bool $notifyOnError
     *
     * @return void
     */
    private static function format(CodeEditor $component, bool $notifyOnError): void
    {
        $json = $component->getState();

        if (!is_string($json) || '' === trim($json)) {
            return;
        }

        try {
            $component->state(app(FormatResumeJsonTask::class)->run($json));
        } catch (ValidationException $exception) {
            if ($notifyOnError) {
                Notification::make()
                    ->danger()
                    ->title($exception->validator->errors()->first())
                    ->send();
            }
        }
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
