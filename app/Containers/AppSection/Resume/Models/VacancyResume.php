<?php

namespace App\Containers\AppSection\Resume\Models;

use App\Containers\AppSection\Resume\Data\Factories\VacancyResumeFactory;
use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Ship\Parents\Models\Model as ParentModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $vacancy_id
 * @property int $resume_id
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property Vacancy $vacancy
 * @property Resume $resume
 *
 * @method static VacancyResumeFactory<self> factory(int|null $count = null, array<string, mixed> $state = [])
 */
final class VacancyResume extends ParentModel
{
    /**
     * @var string|null
     */
    protected $table = 'vacancy_resume';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vacancy_id',
        'resume_id',
        'sent_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'sent_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Vacancy, $this>
     */
    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    /**
     * @return BelongsTo<Resume, $this>
     */
    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }
}
