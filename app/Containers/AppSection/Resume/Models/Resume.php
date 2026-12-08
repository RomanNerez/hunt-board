<?php

namespace App\Containers\AppSection\Resume\Models;

use App\Containers\AppSection\Resume\Data\Factories\ResumeFactory;
use App\Containers\AppSection\Resume\Enums\ResumeKind;
use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Models\Model as ParentModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property ResumeKind $kind
 * @property ResumeLocale $locale
 * @property string $first_name
 * @property string $last_name
 * @property string|null $headline
 * @property string|null $summary
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property User $user
 * @property Collection<int, ResumeLink> $links
 * @property Collection<int, ResumeExperience> $experiences
 * @property Collection<int, ResumeEducation> $educations
 * @property Collection<int, ResumeLanguage> $languages
 * @property Collection<int, ResumeSkill> $skills
 * @property VacancyResume|null $vacancyResume
 *
 * @method static ResumeFactory<self> factory(int|null $count = null, array<string, mixed> $state = [])
 */
final class Resume extends ParentModel
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'kind',
        'locale',
        'first_name',
        'last_name',
        'headline',
        'summary',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'kind' => ResumeKind::class,
        'locale' => ResumeLocale::class,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ResumeLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(ResumeLink::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ResumeExperience, $this>
     */
    public function experiences(): HasMany
    {
        return $this->hasMany(ResumeExperience::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ResumeEducation, $this>
     */
    public function educations(): HasMany
    {
        return $this->hasMany(ResumeEducation::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ResumeLanguage, $this>
     */
    public function languages(): HasMany
    {
        return $this->hasMany(ResumeLanguage::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ResumeSkill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(ResumeSkill::class)->orderBy('sort_order');
    }

    /**
     * @return HasOne<VacancyResume, $this>
     */
    public function vacancyResume(): HasOne
    {
        return $this->hasOne(VacancyResume::class);
    }

    /**
     * @return bool
     */
    public function isSent(): bool
    {
        return null !== $this->loadMissing('vacancyResume')->vacancyResume?->sent_at;
    }

    /**
     * @return bool
     */
    public function isLocked(): bool
    {
        $link = $this->loadMissing('vacancyResume')->vacancyResume;

        if (!$link instanceof VacancyResume) {
            return false;
        }

        return null !== $link->sent_at || VacancyResume::query()
            ->where('vacancy_id', $link->vacancy_id)
            ->where('sent_at', '!=', null)
            ->whereHas('resume', fn (Builder $query): Builder => $query->where('user_id', $this->user_id))
            ->toBase()
            ->exists();
    }
}
