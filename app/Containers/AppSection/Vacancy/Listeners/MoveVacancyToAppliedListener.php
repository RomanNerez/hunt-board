<?php

namespace App\Containers\AppSection\Vacancy\Listeners;

use App\Containers\AppSection\Resume\Events\VacancyResumeMarkedSent;
use App\Containers\AppSection\Vacancy\Actions\MoveVacancyToAppliedAction;
use App\Ship\Parents\Listeners\Listener as ParentListener;

final class MoveVacancyToAppliedListener extends ParentListener
{
    /**
     * @param MoveVacancyToAppliedAction $moveVacancyToAppliedAction
     */
    public function __construct(
        private readonly MoveVacancyToAppliedAction $moveVacancyToAppliedAction,
    ) {
    }

    /**
     * @param VacancyResumeMarkedSent $event
     *
     * @return void
     *
     * @throws \Throwable
     */
    public function __invoke(VacancyResumeMarkedSent $event): void
    {
        $this->moveVacancyToAppliedAction->run($event->vacancyId, $event->sentAt);
    }
}
