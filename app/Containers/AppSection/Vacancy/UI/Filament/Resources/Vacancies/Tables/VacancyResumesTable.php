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
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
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
        'vacancyResume',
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
            ->recordUrl(static fn (Resume $record): string => ResumeResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                PreviewResumeAction::make(),
                CopyResumeTextAction::make(),
                CopyResumeJsonAction::make(),
                CopyResumePromptAction::make($vacancy),
                CopyResumeJsonPromptAction::make($vacancy),
                self::markSentAction(),
                self::unmarkSentAction(),
                Action::make('edit')
                    ->label('Редагувати')
                    ->tooltip('Редагувати')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->url(static fn (Resume $record): string => ResumeResource::getUrl('edit', ['record' => $record]))
                    ->hidden(static fn (Resume $record): bool => $record->isSent()),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Видалити')
                    ->modalHeading('Видалити резюме')
                    ->hidden(static fn (Resume $record): bool => $record->isSent())
                    ->using(static fn (Resume $record): bool => app(DeleteResumeAction::class)->run($record->id)),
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
            ->formatStateUsing(static fn (CarbonImmutable $state): string => 'Надіслано ' . $state->format('d.m.Y'))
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
            ->tooltip('Позначити надісланим')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->iconButton()
            ->color('success')
            ->modalHeading('Позначити резюме надісланим')
            ->modalDescription('Надіслане резюме не можна змінити чи видалити, доки ви не скасуєте надсилання.')
            ->modalSubmitActionLabel('Позначити')
            ->schema([
                DatePicker::make('sent_at')
                    ->label('Дата надсилання')
                    ->default(static fn (): string => CarbonImmutable::today()->toDateString())
                    ->required(),
            ])
            ->action(static function (Resume $record, array $data): void {
                /** @var string $sentAt */
                $sentAt = $data['sent_at'];

                app(MarkVacancyResumeSentAction::class)->run($record->id, CarbonImmutable::parse($sentAt));

                Notification::make()->title('Резюме позначено надісланим')->success()->send();
            })
            ->hidden(static fn (Resume $record): bool => $record->isSent());
    }

    /**
     * @return Action
     */
    private static function unmarkSentAction(): Action
    {
        return Action::make('unmarkSent')
            ->label('Скасувати надсилання')
            ->tooltip('Скасувати надсилання')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->iconButton()
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Скасувати надсилання')
            ->modalDescription('Резюме знову можна буде змінювати й видаляти.')
            ->action(static function (Resume $record): void {
                app(UnmarkVacancyResumeSentAction::class)->run($record->id);

                Notification::make()->title('Надсилання скасовано')->success()->send();
            })
            ->visible(static fn (Resume $record): bool => $record->isSent());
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
