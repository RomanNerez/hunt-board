<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Tables;

use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Tables\ResumesTable;
use App\Containers\AppSection\Vacancy\Enums\WorkFormat;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\VacancyResource;
use Carbon\CarbonInterface;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

final class VacanciesTable
{
    /**
     * @param Table $table
     *
     * @return Table
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static function (Builder $query): Builder {
                $query->scopes(['withAppliedAt' => [(int) Auth::id()]]);

                return $query;
            })
            ->columns([
                TextColumn::make('title')
                    ->label('Назва')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company.name')
                    ->label('Компанія')
                    ->searchable(),
                TextColumn::make('status.name')
                    ->label('Статус')
                    ->formatStateUsing(static fn (Vacancy $record): HtmlString => $record->status->color->renderBadge($record->status->name)),
                TextColumn::make('vacancySources.name')
                    ->label('Джерела')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('applied_at')
                    ->label('Дата відгуку')
                    ->formatStateUsing(static fn (CarbonInterface $state): string => ResumesTable::dateForHumans($state))
                    ->tooltip(static fn (CarbonInterface|null $state): string|null => $state?->format('d.m.Y H:i'))
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Створено')
                    ->formatStateUsing(static fn (CarbonInterface $state): string => ResumesTable::dateForHumans($state))
                    ->tooltip(static fn (CarbonInterface|null $state): string|null => $state?->format('d.m.Y H:i'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->relationship('status', 'name')
                    ->preload(),
                SelectFilter::make('company')
                    ->label('Компанія')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('vacancySources')
                    ->label('Джерело')
                    ->relationship('vacancySources', 'name')
                    ->preload(),
                SelectFilter::make('work_format')
                    ->label('Формат роботи')
                    ->options(WorkFormat::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->recordUrl(static fn (Vacancy $record): string => VacancyResource::getUrl('view', ['record' => $record]))
            ->toolbarActions([]);
    }
}
