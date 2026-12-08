<?php

namespace App\Containers\AppSection\Status\Models;

use App\Containers\AppSection\Status\Data\Factories\StatusFactory;
use App\Containers\AppSection\Status\Enums\StatusColor;
use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Ship\Parents\Models\Model as ParentModel;
use Carbon\CarbonImmutable;

/**
 * @property int $id
 * @property string $name
 * @property StatusColor $color
 * @property StatusStage $stage
 * @property bool $requires_event_date
 * @property int|null $follow_up_days
 * @property int $sort
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static StatusFactory<self> factory(int|null $count = null, array<string, mixed> $state = [])
 */
final class Status extends ParentModel
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'color',
        'stage',
        'requires_event_date',
        'follow_up_days',
        'sort',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'color' => StatusColor::class,
        'stage' => StatusStage::class,
        'requires_event_date' => 'boolean',
        'follow_up_days' => 'integer',
        'sort' => 'integer',
    ];

    /**
     * @return bool
     */
    public function isFinal(): bool
    {
        return $this->stage->isFinal();
    }

    /**
     * @param CarbonImmutable|null $eventAt
     * @param CarbonImmutable $now
     *
     * @return CarbonImmutable|null
     */
    public function suggestNextActionAt(CarbonImmutable|null $eventAt, CarbonImmutable $now): CarbonImmutable|null
    {
        if ($this->isFinal() || null === $this->follow_up_days) {
            return null;
        }

        return ($eventAt ?? $now)->addDays($this->follow_up_days);
    }
}
