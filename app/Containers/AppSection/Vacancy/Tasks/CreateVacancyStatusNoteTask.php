<?php

namespace App\Containers\AppSection\Vacancy\Tasks;

use Apiato\Core\Repositories\Exceptions\ResourceCreationFailed;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Data\Repositories\VacancyNoteRepository;
use App\Containers\AppSection\Vacancy\Models\VacancyNote;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Carbon\CarbonImmutable;

final class CreateVacancyStatusNoteTask extends ParentTask
{
    /**
     * @param VacancyNoteRepository<VacancyNote> $repository
     */
    public function __construct(
        private readonly VacancyNoteRepository $repository,
    ) {
    }

    /**
     * @param int $vacancyId
     * @param Status $status
     * @param CarbonImmutable|null $eventAt
     * @param string|null $comment
     * @param CarbonImmutable $occurredAt
     *
     * @return VacancyNote
     *
     * @throws ResourceCreationFailed
     */
    public function run(int $vacancyId, Status $status, CarbonImmutable|null $eventAt, string|null $comment, CarbonImmutable $occurredAt): VacancyNote
    {
        return $this->repository->create([
            'vacancy_id' => $vacancyId,
            'title' => 'Статус: ' . $status->name,
            'body' => $this->body($status, $eventAt, $comment),
            'occurred_at' => $occurredAt,
        ]);
    }

    /**
     * @param Status $status
     * @param CarbonImmutable|null $eventAt
     * @param string|null $comment
     *
     * @return string
     */
    private function body(Status $status, CarbonImmutable|null $eventAt, string|null $comment): string
    {
        $paragraphs = [];

        if (null !== $eventAt) {
            $paragraphs[] = '<p>Подія: ' . $eventAt->format('d.m.Y H:i') . '</p>';
        }

        if (null !== $comment && '' !== trim($comment)) {
            $paragraphs[] = '<p>' . e(trim($comment)) . '</p>';
        }

        if ([] === $paragraphs) {
            return '<p>Статус змінено на «' . e($status->name) . '».</p>';
        }

        return implode('', $paragraphs);
    }
}
