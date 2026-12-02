<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeEducation;
use App\Containers\AppSection\Resume\Models\ResumeExperience;
use App\Containers\AppSection\Resume\Models\ResumeExperienceProject;
use App\Containers\AppSection\Resume\Models\ResumeLanguage;
use App\Containers\AppSection\Resume\Models\ResumeLink;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Stack\Models\Stack;
use App\Ship\Parents\Tasks\Task as ParentTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

final class BuildResumeJsonTask extends ParentTask
{
    /**
     * @var string
     */
    public const MONTH_FORMAT = 'Y-m';

    /**
     * @var list<string>
     */
    private const RELATIONS = [
        'links',
        'skills.stacks',
        'experiences.projects.stacks',
        'educations',
        'languages',
    ];

    /**
     * @param Resume $resume
     *
     * @return array<string, mixed>
     */
    public function run(Resume $resume): array
    {
        $resume->loadMissing(self::RELATIONS);

        return [
            'locale' => $resume->locale->value,
            'first_name' => $resume->first_name,
            'last_name' => $resume->last_name,
            'headline' => $resume->headline,
            'summary' => $resume->summary,
            'links' => array_values($resume->links->map(static fn (ResumeLink $link): array => [
                'icon' => $link->icon,
                'label' => $link->label,
                'url' => $link->url,
                'is_visible' => $link->is_visible,
            ])->all()),
            'skills' => array_values($resume->skills->map(fn (ResumeSkill $skill): array => [
                'category' => $skill->category,
                'stack' => $this->stack($skill->stacks),
                'is_visible' => $skill->is_visible,
            ])->all()),
            'experiences' => array_values($resume->experiences->map(fn (ResumeExperience $experience): array => $this->experience($experience))->all()),
            'educations' => array_values($resume->educations->map(fn (ResumeEducation $education): array => [
                'institution' => $education->institution,
                'institution_url' => $education->institution_url,
                'degree' => $education->degree,
                'field_of_study' => $education->field_of_study,
                'location' => $education->location,
                'start_date' => $this->month($education->start_date),
                'end_date' => $this->month($education->end_date),
                'description' => $education->description,
                'is_visible' => $education->is_visible,
            ])->all()),
            'languages' => array_values($resume->languages->map(static fn (ResumeLanguage $language): array => [
                'language' => $language->language,
                'level' => $language->level?->value,
                'level_label' => $language->level_label,
                'is_visible' => $language->is_visible,
            ])->all()),
        ];
    }

    /**
     * @param Resume $resume
     *
     * @return string
     *
     * @throws \JsonException
     */
    public function encode(Resume $resume): string
    {
        return json_encode($this->run($resume), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param ResumeExperience $experience
     *
     * @return array<string, mixed>
     */
    private function experience(ResumeExperience $experience): array
    {
        return [
            'company' => $experience->company,
            'company_url' => $experience->company_url,
            'position' => $experience->position,
            'location' => $experience->location,
            'employment_type' => $experience->employment_type?->value,
            'start_date' => $this->month($experience->start_date),
            'end_date' => $this->month($experience->end_date),
            'is_visible' => $experience->is_visible,
            'projects' => array_values($experience->projects->map(fn (ResumeExperienceProject $project): array => [
                'name' => $project->name,
                'role' => $project->role,
                'description' => $project->description,
                'stack' => $this->stack($project->stacks),
                'is_visible' => $project->is_visible,
            ])->all()),
        ];
    }

    /**
     * @param Collection<int, Stack> $stacks
     *
     * @return list<string>
     */
    private function stack(Collection $stacks): array
    {
        return array_values($stacks->map(static fn (Stack $stack): string => $stack->name)->all());
    }

    /**
     * @param CarbonImmutable|null $date
     *
     * @return string|null
     */
    private function month(CarbonImmutable|null $date): string|null
    {
        return $date?->format(self::MONTH_FORMAT);
    }
}
