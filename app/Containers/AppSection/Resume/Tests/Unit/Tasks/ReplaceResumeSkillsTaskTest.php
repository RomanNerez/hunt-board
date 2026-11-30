<?php

namespace App\Containers\AppSection\Resume\Tests\Unit\Tasks;

use App\Containers\AppSection\Resume\Models\Resume;
use App\Containers\AppSection\Resume\Models\ResumeSkill;
use App\Containers\AppSection\Resume\Tasks\ReplaceResumeSkillsTask;
use App\Containers\AppSection\Resume\Tests\UnitTestCase;
use App\Containers\AppSection\Stack\Models\Stack;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ReplaceResumeSkillsTask::class)]
final class ReplaceResumeSkillsTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testReplacesListWithPositionAsSortOrderAndVisibleByDefault(): void
    {
        $resume = Resume::factory()->createOne();
        ResumeSkill::factory()->createOne(['resume_id' => $resume->id, 'category' => 'Старе']);

        $created = app(ReplaceResumeSkillsTask::class)->run($resume, [
            ['category' => 'Backend'],
            ['category' => '   ', 'is_visible' => false],
            ['category' => null],
        ]);

        $skills = $resume->skills()->get();

        $this->assertSame($skills->modelKeys(), array_map(static fn (ResumeSkill $skill): int => $skill->id, $created));
        $this->assertSame(['Backend', null, null], $skills->pluck('category')->all());
        $this->assertSame([0, 1, 2], $skills->pluck('sort_order')->all());
        $this->assertSame([true, false, true], $skills->pluck('is_visible')->all());
    }

    /**
     * @return void
     */
    public function testRemovesSkillsAndTheirStacksOnlyOfThisResume(): void
    {
        $stack = Stack::factory()->createOne();
        $resume = Resume::factory()->createOne();
        $skill = ResumeSkill::factory()->createOne(['resume_id' => $resume->id]);
        $skill->stacks()->attach($stack->id, ['sort' => 0]);
        $otherSkill = ResumeSkill::factory()->createOne();
        $otherSkill->stacks()->attach($stack->id, ['sort' => 0]);

        app(ReplaceResumeSkillsTask::class)->run($resume, []);

        $this->assertModelMissing($skill);
        $this->assertModelExists($otherSkill);
        $this->assertModelExists($stack);
        $this->assertDatabaseMissing('stackables', ['stackable_type' => $skill->getMorphClass(), 'stackable_id' => $skill->id]);
        $this->assertDatabaseHas('stackables', ['stackable_type' => $otherSkill->getMorphClass(), 'stackable_id' => $otherSkill->id]);
    }
}
