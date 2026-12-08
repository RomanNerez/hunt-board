<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Actions;

use App\Containers\AppSection\Vacancy\Actions\ChangeVacancyStatusAction;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Schemas\VacancyStatusDateFields;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

final class ChangeStatusAction
{
    /**
     * @return Action
     */
    public static function make(): Action
    {
        return Action::make('changeStatus')
            ->label('Змінити статус')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->modalHeading('Змінити статус')
            ->modalSubmitActionLabel('Зберегти')
            ->schema([
                VacancyStatusDateFields::statusSelect(),
                ...VacancyStatusDateFields::make(),
                Textarea::make('comment')
                    ->label('Коментар')
                    ->rows(3),
            ])
            ->fillForm(static fn (Vacancy $record): array => [
                'status_id' => $record->status_id,
                'event_at' => $record->event_at?->format('Y-m-d H:i:s'),
                'next_action_at' => $record->next_action_at?->format('Y-m-d H:i:s'),
            ])
            ->action(static function (Vacancy $record, array $data): void {
                /** @var array<string, mixed> $attributes */
                $attributes = $data;

                app(ChangeVacancyStatusAction::class)->run($record->id, $attributes);

                $record->refresh()->load(Vacancy::DISPLAY_RELATIONS);
            });
    }
}
