<?php

namespace App\Containers\AppSection\Resume\Tasks;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Ship\Parents\Tasks\Task as ParentTask;

final class ReplaceResumeSkillsTask extends ParentTask
{
    /**
     * @param Resume $resume
     * @param list<array<string, mixed>> $skills
     *
     * @return list<ResumeSkill>
     */
    public function run(Resume $resume, array $skills): array
    {
        ResumeSkill::detachStacksFrom($resume->skills()->getQuery());
        $resume->skills()->delete();

        $created = [];

        foreach ($skills as $position => $skill) {
            $created[] = $resume->skills()->create([
                'category' => $this->category($skill),
                'sort_order' => $position,
                'is_visible' => (bool) ($skill['is_visible'] ?? true),
            ]);
        }

        return $created;
    }

    /**
     * @param array<string, mixed> $skill
     *
     * @return string|null
     */
    private function category(array $skill): string|null
    {
        $value = $skill['category'] ?? null;

        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return '' === $trimmed ? null : $trimmed;
    }
}
