<?php

namespace App\Containers\AppSection\Resume\Support;

use App\Containers\AppSection\Resume\Enums\ResumeEmploymentType;
use App\Containers\AppSection\Resume\Enums\ResumeLanguageLevel;
use App\Containers\AppSection\Resume\Enums\ResumeLocale;
use App\Containers\AppSection\Stack\Models\Stack;
use Illuminate\Validation\Rule;

final class ResumeJsonRules
{
    /**
     * @var string
     */
    private const MONTH = 'date_format:Y-m';

    /**
     * @var string
     */
    private const WEB_URL = 'starts_with:http://,https://';

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'locale' => ['nullable', Rule::enum(ResumeLocale::class)],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string'],
            ...self::links(),
            ...self::skills(),
            ...self::experiences(),
            ...self::educations(),
            ...self::languages(),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function links(): array
    {
        return [
            'links' => ['nullable', 'list'],
            'links.*' => ['array'],
            'links.*.icon' => ['nullable', 'string', Rule::in(array_keys(ResumeLinkIcon::all()))],
            'links.*.label' => ['required', 'string', 'max:255'],
            'links.*.url' => ['required', 'string', 'starts_with:http://,https://,mailto:,tel:', 'max:2048'],
            'links.*.is_visible' => ['boolean'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function skills(): array
    {
        return [
            'skills' => ['nullable', 'list'],
            'skills.*' => ['array'],
            'skills.*.category' => ['nullable', 'string', 'max:255'],
            'skills.*.stack' => ['required', 'list', 'min:1'],
            'skills.*.stack.*' => self::stackName(),
            'skills.*.is_visible' => ['boolean'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function experiences(): array
    {
        return [
            'experiences' => ['nullable', 'list'],
            'experiences.*' => ['array'],
            'experiences.*.company' => ['required', 'string', 'max:255'],
            'experiences.*.company_url' => ['nullable', 'string', self::WEB_URL, 'max:2048'],
            'experiences.*.position' => ['required', 'string', 'max:255'],
            'experiences.*.location' => ['nullable', 'string', 'max:255'],
            'experiences.*.employment_type' => ['nullable', Rule::enum(ResumeEmploymentType::class)],
            'experiences.*.start_date' => ['required', self::MONTH],
            'experiences.*.end_date' => ['nullable', self::MONTH, 'after_or_equal:experiences.*.start_date'],
            'experiences.*.is_visible' => ['boolean'],
            'experiences.*.projects' => ['nullable', 'list'],
            'experiences.*.projects.*' => ['array'],
            'experiences.*.projects.*.name' => ['required', 'string', 'max:255'],
            'experiences.*.projects.*.role' => ['nullable', 'string', 'max:255'],
            'experiences.*.projects.*.description' => ['nullable', 'string'],
            'experiences.*.projects.*.stack' => ['nullable', 'list'],
            'experiences.*.projects.*.stack.*' => self::stackName(),
            'experiences.*.projects.*.is_visible' => ['boolean'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function educations(): array
    {
        return [
            'educations' => ['nullable', 'list'],
            'educations.*' => ['array'],
            'educations.*.institution' => ['required', 'string', 'max:255'],
            'educations.*.institution_url' => ['nullable', 'string', self::WEB_URL, 'max:2048'],
            'educations.*.degree' => ['nullable', 'string', 'max:255'],
            'educations.*.field_of_study' => ['nullable', 'string', 'max:255'],
            'educations.*.location' => ['nullable', 'string', 'max:255'],
            'educations.*.start_date' => ['nullable', self::MONTH],
            'educations.*.end_date' => ['nullable', self::MONTH, 'after_or_equal:educations.*.start_date'],
            'educations.*.description' => ['nullable', 'string'],
            'educations.*.is_visible' => ['boolean'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function languages(): array
    {
        return [
            'languages' => ['nullable', 'list'],
            'languages.*' => ['array'],
            'languages.*.language' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'languages.*.level' => ['nullable', Rule::enum(ResumeLanguageLevel::class)],
            'languages.*.level_label' => ['nullable', 'string', 'max:255'],
            'languages.*.is_visible' => ['boolean'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function stackName(): array
    {
        return ['required', 'string', 'max:' . Stack::NAME_MAX_LENGTH];
    }
}
