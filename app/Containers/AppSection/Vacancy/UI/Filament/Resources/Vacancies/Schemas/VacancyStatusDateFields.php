<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Schemas;

use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Collection;

final class VacancyStatusDateFields
{
    private const STATE_FORMAT = 'Y-m-d H:i:s';

    /**
     * @return Select
     */
    public static function statusSelect(): Select
    {
        return Select::make('status_id')
            ->label('Статус')
            ->options(static fn (): Collection => Status::query()->toBase()->orderBy('sort')->orderBy('name')->pluck('name', 'id'))
            ->searchable()
            ->required()
            ->live()
            ->afterStateUpdated(static fn (Get $get, Set $set, Vacancy|null $record): mixed => $set(
                'next_action_at',
                self::suggestedNextActionAt($get, $record),
            ));
    }

    /**
     * @return list<DateTimePicker>
     */
    public static function make(): array
    {
        return [
            DateTimePicker::make('event_at')
                ->label('Дата події')
                ->seconds(false)
                ->visible(static fn (Get $get, Vacancy|null $record): bool => self::requiresEventDate(self::status($get, $record)))
                ->required(static fn (Get $get, Vacancy|null $record): bool => self::requiresEventDate(self::status($get, $record)))
                ->live()
                ->afterStateUpdated(static fn (Get $get, Set $set, Vacancy|null $record): mixed => $set(
                    'next_action_at',
                    self::suggestedNextActionAt($get, $record),
                )),
            DateTimePicker::make('next_action_at')
                ->label('Нагадати')
                ->seconds(false)
                ->hidden(static fn (Get $get, Vacancy|null $record): bool => self::status($get, $record)?->isFinal() ?? false),
        ];
    }

    /**
     * @param Get $get
     * @param Vacancy|null $record
     *
     * @return string|null
     */
    private static function suggestedNextActionAt(Get $get, Vacancy|null $record): string|null
    {
        $status = self::status($get, $record);

        if (null === $status) {
            return null;
        }

        $eventAt = $get('event_at');
        $eventAt = $status->requires_event_date && is_string($eventAt) && '' !== $eventAt ? CarbonImmutable::parse($eventAt) : null;

        return $status->suggestNextActionAt($eventAt, CarbonImmutable::now())?->format(self::STATE_FORMAT);
    }

    /**
     * @param Status|null $status
     *
     * @return bool
     */
    private static function requiresEventDate(Status|null $status): bool
    {
        return null !== $status && $status->requires_event_date && !$status->isFinal();
    }

    /**
     * @param Get $get
     * @param Vacancy|null $record
     *
     * @return Status|null
     */
    private static function status(Get $get, Vacancy|null $record): Status|null
    {
        $statusId = $get('status_id');
        $statusId = is_numeric($statusId) ? (int) $statusId : $record?->status_id;

        return null === $statusId ? null : Status::query()->find($statusId);
    }
}
