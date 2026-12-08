<?php

namespace App\Containers\AppSection\Status\Tests\Unit\Tasks;

use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Models\Status;
use App\Containers\AppSection\Status\Tasks\FindFirstStatusOfStageTask;
use App\Containers\AppSection\Status\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FindFirstStatusOfStageTask::class)]
final class FindFirstStatusOfStageTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testFindsStatusOfStageWithLowestSort(): void
    {
        Status::query()->delete();
        Status::factory()->stage(StatusStage::APPLIED)->createOne(['name' => 'Follow-up sent', 'sort' => 30]);
        $applied = Status::factory()->stage(StatusStage::APPLIED)->createOne(['name' => 'Applied', 'sort' => 20]);
        Status::factory()->stage(StatusStage::SAVED)->createOne(['name' => 'Saved', 'sort' => 10]);

        $found = app(FindFirstStatusOfStageTask::class)->run(StatusStage::APPLIED);

        $this->assertSame($applied->id, $found?->id);
    }

    /**
     * @return void
     */
    public function testReturnsNullWhenNoStatusHasStage(): void
    {
        Status::query()->where('stage', StatusStage::APPLIED->value)->delete();

        $this->assertNull(app(FindFirstStatusOfStageTask::class)->run(StatusStage::APPLIED));
    }
}
