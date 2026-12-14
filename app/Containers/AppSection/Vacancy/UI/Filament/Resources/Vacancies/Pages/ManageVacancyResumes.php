<?php

namespace App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Pages;

use App\Containers\AppSection\Resume\Actions\CreateVacancyResumeAction;
use App\Containers\AppSection\Resume\Actions\CreateVacancyResumeFromJsonAction;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Actions\CopyCareerReferencePromptAction;
use App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Schemas\ResumeJsonEditor;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\Tables\VacancyResumesTable;
use App\Containers\AppSection\Vacancy\UI\Filament\Resources\Vacancies\VacancyResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * @extends ManageRelatedRecords<Vacancy>
 */
final class ManageVacancyResumes extends ManageRelatedRecords
{
    /**
     * @var string
     */
    protected static string $resource = VacancyResource::class;

    /**
     * @var string
     */
    protected static string $relationship = 'resumes';

    /**
     * @var string|null
     */
    protected static string|null $relationshipTitle = 'Резюме';

    /**
     * @var string|null
     */
    protected static string|null $navigationLabel = 'Резюме';

    /**
     * @var string|\BackedEnum|null
     */
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    /**
     * @return string
     */
    public function getTitle(): string
    {
        return "Резюме: {$this->getOwnerRecord()->title}";
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ...$this->getResourceBreadcrumbs(),
            VacancyResource::getUrl('view', ['record' => $this->getOwnerRecord()]) => $this->getOwnerRecord()->title,
            $this->getBreadcrumb(),
        ];
    }

    /**
     * @return Vacancy
     */
    public function getOwnerRecord(): Vacancy
    {
        /** @var Vacancy $record */
        $record = $this->getRecord();

        return $record;
    }

    /**
     * @param Table $table
     *
     * @return Table
     */
    public function table(Table $table): Table
    {
        return VacancyResumesTable::configure($table, $this->getOwnerRecord())
            ->emptyStateActions([
                $this->createResumeAction(),
            ]);
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CopyCareerReferencePromptAction::make($this->getOwnerRecord())
                ->hidden(fn (): bool => $this->vacancyHasOwnSentResume()),
            $this->createResumeFromJsonAction(),
            $this->createResumeAction(),
        ];
    }

    /**
     * @return Action
     */
    private function createResumeAction(): Action
    {
        return Action::make('createVacancyResume')
            ->hidden(fn (): bool => $this->vacancyHasOwnSentResume())
            ->label('Створити резюме')
            ->icon(Heroicon::OutlinedPlus)
            ->modalHeading('Створити резюме під вакансію')
            ->modalSubmitActionLabel('Створити')
            ->schema([
                Select::make('source_resume_id')
                    ->label('Основне резюме')
                    ->options(static fn (): array => self::masterResumeOptions())
                    ->required(),
            ])
            ->action(function (array $data): void {
                /** @var int|string $sourceResumeId */
                $sourceResumeId = $data['source_resume_id'];

                app(CreateVacancyResumeAction::class)->run((int) Auth::id(), $this->getOwnerRecord()->id, (int) $sourceResumeId);

                Notification::make()
                    ->title('Резюме створено')
                    ->success()
                    ->send();
            });
    }

    /**
     * @return Action
     */
    private function createResumeFromJsonAction(): Action
    {
        return Action::make('createVacancyResumeFromJson')
            ->hidden(fn (): bool => $this->vacancyHasOwnSentResume())
            ->label('Створити з JSON')
            ->icon(Heroicon::OutlinedCodeBracket)
            ->color('gray')
            ->modalHeading('Створити резюме під вакансію з JSON')
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitActionLabel('Створити')
            ->schema([
                ResumeJsonEditor::make(),
            ])
            ->beforeFormValidated(ResumeJsonEditor::formatBeforeValidation())
            ->action(function (array $data): void {
                /** @var string $json */
                $json = $data['json'];

                app(CreateVacancyResumeFromJsonAction::class)->run((int) Auth::id(), $this->getOwnerRecord()->id, $json);

                Notification::make()
                    ->title('Резюме створено')
                    ->success()
                    ->send();
            });
    }

    /**
     * @return bool
     */
    private function vacancyHasOwnSentResume(): bool
    {
        return $this->getOwnerRecord()->hasSentResumeOf((int) Auth::id());
    }

    /**
     * @return array<int, string>
     */
    private static function masterResumeOptions(): array
    {
        $options = [];

        $resumes = Resume::query()
            ->where('user_id', Auth::id())
            ->where('kind', ResumeKind::Master)
            ->get()
            ->sortByDesc('updated_at');

        foreach ($resumes as $resume) {
            $options[$resume->id] = implode(' · ', array_filter(
                ["{$resume->first_name} {$resume->last_name}", $resume->headline],
                static fn (string|null $part): bool => null !== $part && '' !== $part,
            ));
        }

        return $options;
    }
}
