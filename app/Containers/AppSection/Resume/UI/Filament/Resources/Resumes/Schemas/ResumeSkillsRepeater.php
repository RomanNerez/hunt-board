<?php

namespace App\Containers\AppSection\Resume\UI\Filament\Resources\Resumes\Schemas;

use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Stack\UI\Filament\Components\StackSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Collection;

final class ResumeSkillsRepeater
{
    /**
     * @return Repeater
     */
    public static function make(): Repeater
    {
        return Repeater::make('skills')
            ->label('Навички')
            ->hiddenLabel()
            ->schema([
                TextInput::make('category')
                    ->label('Категорія')
                    ->maxLength(255),
                Toggle::make('is_visible')
                    ->label('Показувати')
                    ->default(true)
                    ->inline(false),
                StackSelect::make('stacks', 'Технології')
                    ->required()
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->defaultItems(0)
            ->reorderableWithDragAndDrop()
            ->collapsible()
            ->itemLabel(static fn (array $state): string => self::label($state))
            ->addActionLabel('Додати групу')
            ->columnSpanFull();
    }

    /**
     * @param Collection<int, ResumeSkill> $skills
     *
     * @return list<array<string, mixed>>
     */
    public static function stateFrom(Collection $skills): array
    {
        return array_values($skills
            ->map(static fn (ResumeSkill $skill): array => [
                'category' => $skill->category,
                'is_visible' => $skill->is_visible,
                'stacks' => $skill->stacks->modelKeys(),
            ])
            ->all());
    }

    /**
     * @param array<array-key, mixed> $state
     *
     * @return string
     */
    private static function label(array $state): string
    {
        $category = is_string($state['category'] ?? null) ? trim($state['category']) : '';

        return '' === $category ? 'Без категорії' : $category;
    }
}
