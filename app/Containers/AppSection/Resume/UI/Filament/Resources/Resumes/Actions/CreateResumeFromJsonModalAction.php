<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions;

use App\Containers\AppSection\Resume\Actions\CreateResumeFromJsonAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Schemas\ResumeJsonEditor;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

final class CreateResumeFromJsonModalAction
{
    /**
     * @return Action
     */
    public static function make(): Action
    {
        return Action::make('createFromJson')
            ->label('Створити з JSON')
            ->icon(Heroicon::OutlinedCodeBracket)
            ->color('gray')
            ->modalHeading('Створити резюме з JSON')
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitActionLabel('Створити')
            ->schema([
                ResumeJsonEditor::make(),
            ])
            ->beforeFormValidated(ResumeJsonEditor::formatBeforeValidation())
            ->action(static function (Action $action, array $data): void {
                /** @var string $json */
                $json = $data['json'];

                $resume = app(CreateResumeFromJsonAction::class)->run((int) Auth::id(), $json);

                $action->redirect(ResumeResource::getUrl('edit', ['record' => $resume]));
            });
    }
}
