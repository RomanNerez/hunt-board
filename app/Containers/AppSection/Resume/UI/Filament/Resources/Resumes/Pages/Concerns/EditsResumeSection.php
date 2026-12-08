<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Pages\Concerns;

use App\Containers\AppSection\Resume\Actions\UpdateResumeAction;
use App\Containers\AppSection\Resume\Models\Resume;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Model;

trait EditsResumeSection
{
    use LinksBackToVacancy;

    /**
     * @return SubNavigationPosition
     */
    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Top;
    }

    /**
     * @param Schema $schema
     *
     * @return Schema
     */
    #[Unexposed]
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->disabled(fn (): bool => $this->isResumeLocked());
    }

    /**
     * @return bool
     */
    public function isResumeLocked(): bool
    {
        $record = $this->getRecord();

        return $record instanceof Resume && $record->isLocked();
    }

    /**
     * @return void
     */
    protected function authorizeAccess(): void
    {
        static::getResource()::authorizeView($this->getRecord());
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return $this->isResumeLocked() ? [] : parent::getFormActions();
    }

    /**
     * @param Model $record
     * @param array<string, mixed> $data
     *
     * @return Model
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var array<string, mixed> $attributes */
        $attributes = $data;

        /** @var int $id */
        $id = $record->getKey();

        return app(UpdateResumeAction::class)->run($id, $attributes);
    }
}
