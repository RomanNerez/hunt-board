<?php

namespace App\Containers\AppSection\Vacancy\Tasks;

use App\Ship\Parents\Tasks\Task as ParentTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class GetApplicationCountsByDayTask extends ParentTask
{
    /**
     * @param int $userId
     * @param CarbonImmutable $from
     * @param CarbonImmutable $to
     *
     * @return array<string, int>
     */
    public function run(int $userId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $countsByDay = DB::query()
            ->fromSub($this->appliedOnPerVacancy($userId), 'applications')
            ->selectRaw('applied_on, count(*) as applications_count')
            ->whereBetween('applied_on', [$from->toDateString(), $to->toDateString()])
            ->groupBy('applied_on')
            ->orderBy('applied_on')
            ->pluck('applications_count', 'applied_on');

        $counts = [];

        foreach ($countsByDay as $day => $count) {
            $counts[CarbonImmutable::parse((string) $day)->toDateString()] = is_numeric($count) ? (int) $count : 0;
        }

        return $counts;
    }

    /**
     * @param int $userId
     *
     * @return Builder
     */
    private function appliedOnPerVacancy(int $userId): Builder
    {
        return DB::table('vacancy_resume')
            ->join('resumes', 'resumes.id', '=', 'vacancy_resume.resume_id')
            ->where('resumes.user_id', $userId)
            ->whereNotNull('vacancy_resume.sent_at')
            ->groupBy('vacancy_resume.vacancy_id')
            ->selectRaw('vacancy_resume.vacancy_id, cast(min(vacancy_resume.sent_at) as date) as applied_on');
    }
}
