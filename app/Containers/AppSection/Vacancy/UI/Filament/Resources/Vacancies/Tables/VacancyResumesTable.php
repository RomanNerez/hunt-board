<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Tables;

use App\Containers\AppSection\Resume\Actions\DeleteResumeAction;
use App\Containers\AppSection\Resume\Actions\MarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Actions\UnmarkVacancyResumeSentAction;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CopyResumeJsonAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CopyResumeTextAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\PreviewResumeAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\ResumeResource;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Tables\ResumesTable;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Actions\CopyResumeJsonPromptAction;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Actions\CopyResumePromptAction;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

final class VacancyResumesTable
{
    /**
     * @var list<string>
     */
    private const RELATIONS = [
        'vacancyResume.vacancy.company',
        'links',
        'skills.stacks',
        'experiences.projects.stacks',
        'educations',
        'languages',
    ];

    /**
     * @param Table $table
     * @param Vacancy $vacancy
     *
     * @return Table
     */
    public static function configure(Table $table, Vacancy $vacancy): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('resumes.user_id', Auth::id())->with(self::RELATIONS))
            ->defaultSort(static fn (Builder $query): Builder => self::newestFirst($query))
            ->columns(ResumesTable::cardColumns([self::sentBadgeColumn()]))
            ->contentGrid(['default' => 1])
            ->extraAttributes(['class' => 'hb-resume-cards'])
            ->recordUrl(null)
            ->recordActions([
                ActionGroup::make([
                    self::inMenu(PreviewResumeAction::make()),
                    self::inMenu(CopyResumeTextAction::make()),
                    self::inMenu(CopyResumeJsonAction::make()),
                    self::inMenu(CopyResumePromptAction::make($vacancy)),
                    self::inMenu(CopyResumeJsonPromptAction::make($vacancy)),
                    self::markSentAction(),
                    self::unmarkSentAction(),
                    Action::make('open')
                        ->label('Відкрити')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(static fn (Resume $record): string => ResumeResource::getUrl('edit', ['record' => $record]))
                        ->visible(static fn (Resume $record): bool => $record->isLocked()),
                    Action::make('edit')
                        ->label('Редагувати')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->url(static fn (Resume $record): string => ResumeResource::getUrl('edit', ['record' => $record]))
                        ->hidden(static fn (Resume $record): bool => $record->isLocked()),
                    DeleteAction::make()
                        ->modalHeading('Видалити резюме')
                        ->hidden(static fn (Resume $record): bool => $record->isLocked())
                        ->using(static fn (Resume $record): bool => app(DeleteResumeAction::class)->run($record->id)),
                ])
                    ->icon(Heroicon::OutlinedEllipsisVertical)
                    ->label('Дії')
                    ->tooltip('Дії'),
            ])
            ->emptyStateHeading('Резюме під цю вакансію ще немає')
            ->emptyStateDescription('Створіть копію основного резюме й адаптуйте її під вимоги вакансії.')
            ->emptyStateIcon(Heroicon::OutlinedDocumentText);
    }

    /**
     * @return TextColumn
     */
    private static function sentBadgeColumn(): TextColumn
    {
        return TextColumn::make('vacancyResume.sent_at')
            ->label('Надіслано')
            ->formatStateUsing(static fn (CarbonImmutable $state): string => 'Надіслано ' . ResumesTable::dateForHumans($state))
            ->tooltip(static fn (CarbonImmutable|null $state): string|null => $state?->format('d.m.Y H:i'))
            ->badge()
            ->color('success')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->grow(false);
    }

    /**
     * @return Action
     */
    private static function markSentAction(): Action
    {
        return Action::make('markSent')
            ->label('Позначити надісланим')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('success')
            ->modalHeading('Позначити резюме надісланим')
            ->modalDescription('Доки ви не скасуєте надсилання, це резюме та інші копії під цю вакансію не можна буде змінити чи видалити, а нові копії — створити.')
            ->modalSubmitActionLabel('Позначити')
            ->schema([
                DateTimePicker::make('sent_at')
                    ->label('Дата й час надсилання')
                    ->seconds(false)
                    ->default(static fn (): string => CarbonImmutable::now()->startOfMinute()->toDateTimeString())
                    ->required(),
            ])
            ->action(static function (Resume $record, array $data): void {
                /** @var string $sentAt */
                $sentAt = $data['sent_at'];

                app(MarkVacancyResumeSentAction::class)->run($record->id, CarbonImmutable::parse($sentAt));

                Notification::make()->title('Резюме позначено надісланим')->success()->send();
            })
            ->hidden(static fn (Resume $record): bool => $record->isLocked());
    }

    /**
     * @return Action
     */
    private static function unmarkSentAction(): Action
    {
        return Action::make('unmarkSent')
            ->label('Скасувати надсилання')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Скасувати надсилання')
            ->modalDescription('Усі копії резюме під цю вакансію знову можна буде змінювати й видаляти, а також створювати нові.')
            ->action(static function (Resume $record): void {
                app(UnmarkVacancyResumeSentAction::class)->run($record->id);

                Notification::make()->title('Надсилання скасовано')->success()->send();
            })
            ->visible(static fn (Resume $record): bool => $record->isSent());
    }

    /**
     * @param Action $action
     *
     * @return Action
     */
    private static function inMenu(Action $action): Action
    {
        return $action->grouped()->tooltip(null);
    }

    /**
     * @param Builder<Resume> $query
     *
     * @return Builder<Resume>
     */
    private static function newestFirst(Builder $query): Builder
    {
        $query->getQuery()->orderByDesc('resumes.updated_at')->orderByDesc('resumes.id');

        return $query;
    }
}
