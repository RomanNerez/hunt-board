<?php

namespace App\Containers\AppSection\Status\Enums;

use Filament\Support\Contracts\HasLabel;

enum StatusStage: string implements HasLabel
{
    case SAVED = 'saved';
    case APPLIED = 'applied';
    case INTERVIEWING = 'interviewing';
    case OFFER = 'offer';
    case HIRED = 'hired';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';
    case GHOSTED = 'ghosted';

    /**
     * @return string
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::SAVED => 'Збережена',
            self::APPLIED => 'Відгукнувся',
            self::INTERVIEWING => 'Співбесіди',
            self::OFFER => 'Офер',
            self::HIRED => 'Прийнято',
            self::REJECTED => 'Відмова',
            self::WITHDRAWN => 'Відмовився сам',
            self::GHOSTED => 'Мовчуни',
        };
    }

    /**
     * @return bool
     */
    public function isFinal(): bool
    {
        return match ($this) {
            self::HIRED, self::REJECTED, self::WITHDRAWN, self::GHOSTED => true,
            self::SAVED, self::APPLIED, self::INTERVIEWING, self::OFFER => false,
        };
    }
}
