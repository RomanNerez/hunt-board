<?php

namespace App\Containers\AppSection\Vacancy\Tasks;

use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class PrepareVacancyStatusAttributesTask extends ParentTask
{
    public const EVENT_AT_REQUIRED_MESSAGE = 'Поле дата події є обов’язковим.';

    /**
     * @param Status $status
     * @param Vacancy|null $current
     * @param array<string, mixed> $input
     * @param CarbonImmutable $now
     *
     * @return array{status_id: int, event_at: CarbonImmutable|null, next_action_at: CarbonImmutable|null, status_changed_at?: CarbonImmutable}
     *
     * @throws ValidationException
     */
    public function run(Status $status, Vacancy|null $current, array $input, CarbonImmutable $now): array
    {
        $eventAt = $this->eventAt($status, $input);

        $attributes = [
            'status_id' => $status->id,
            'event_at' => $eventAt,
            'next_action_at' => $this->nextActionAt($status, $input, $eventAt, $now),
        ];

        if (null === $current || $current->status_id !== $status->id) {
            $attributes['status_changed_at'] = $now;
        }

        return $attributes;
    }

    /**
     * @param Status $status
     * @param array<string, mixed> $input
     *
     * @return CarbonImmutable|null
     *
     * @throws ValidationException
     */
    private function eventAt(Status $status, array $input): CarbonImmutable|null
    {
        if ($status->isFinal() || !$status->requires_event_date) {
            return null;
        }

        $eventAt = $this->toDateTime($input['event_at'] ?? null);

        if (null === $eventAt) {
            throw ValidationException::withMessages(['event_at' => self::EVENT_AT_REQUIRED_MESSAGE]);
        }

        return $eventAt;
    }

    /**
     * @param Status $status
     * @param array<string, mixed> $input
     * @param CarbonImmutable|null $eventAt
     * @param CarbonImmutable $now
     *
     * @return CarbonImmutable|null
     */
    private function nextActionAt(Status $status, array $input, CarbonImmutable|null $eventAt, CarbonImmutable $now): CarbonImmutable|null
    {
        if ($status->isFinal()) {
            return null;
        }

        if (array_key_exists('next_action_at', $input)) {
            return $this->toDateTime($input['next_action_at']);
        }

        return $status->suggestNextActionAt($eventAt, $now);
    }

    /**
     * @param mixed $value
     *
     * @return CarbonImmutable|null
     */
    private function toDateTime(mixed $value): CarbonImmutable|null
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (is_string($value) && '' !== $value) {
            return CarbonImmutable::parse($value);
        }

        return null;
    }
}
