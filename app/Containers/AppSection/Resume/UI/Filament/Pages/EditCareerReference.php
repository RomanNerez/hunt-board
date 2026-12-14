<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Pages;

use App\Containers\AppSection\Resume\Actions\UpdateCareerReferenceAction;
use App\Containers\AppSection\Resume\Tasks\FindUserCareerReferenceTask;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * @property Schema $form
 */
final class EditCareerReference extends Page
{
    /**
     * @var string|null
     */
    protected static string|null $slug = 'career-reference';

    /**
     * @var string|\BackedEnum|null
     */
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    /**
     * @var int|null
     */
    protected static int|null $navigationSort = 16;

    /**
     * @var string|null
     */
    protected static string|null $navigationLabel = 'Довідник досвіду';

    /**
     * @var string|null
     */
    protected static string|null $title = 'Довідник досвіду';

    /**
     * @var array<string, mixed>|null
     */
    public array|null $data = [];

    /**
     * @return void
     */
    public function mount(): void
    {
        $this->form->fill([
            'content' => app(FindUserCareerReferenceTask::class)->run((int) Auth::id())->content ?? '',
        ]);
    }

    /**
     * @param Schema $schema
     *
     * @return Schema
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                MarkdownEditor::make('content')
                    ->hiddenLabel()
                    ->maxLength(UpdateCareerReferenceAction::MAX_LENGTH)
                    ->minHeight('32rem'),
            ])
            ->statePath('data');
    }

    /**
     * @param Schema $schema
     *
     * @return Schema
     */
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Зберегти')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ])->key('form-actions'),
                    ]),
            ]);
    }

    /**
     * @return void
     *
     * @throws ValidationException
     * @throws \Throwable
     */
    public function save(): void
    {
        /** @var array{content?: string|null} $state */
        $state = $this->form->getState();

        try {
            app(UpdateCareerReferenceAction::class)->run((int) Auth::id(), $state['content'] ?? '');
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['data.content' => $exception->errors()['content'] ?? []]);
        }

        Notification::make()
            ->title('Збережено')
            ->success()
            ->send();
    }
}
