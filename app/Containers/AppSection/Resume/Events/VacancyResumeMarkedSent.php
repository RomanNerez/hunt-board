<?php

namespace App\Containers\AppSection\Resume\Events;

use App\Ship\Parents\Events\Event as ParentEvent;
use Carbon\CarbonImmutable;

final class VacancyResumeMarkedSent extends ParentEvent
{
    /**
     * @param int $vacancyId
     * @param CarbonImmutable $sentAt
     */
    public function __construct(
        public readonly int $vacancyId,
        public readonly CarbonImmutable $sentAt,
    ) {
    }
}
