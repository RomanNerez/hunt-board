<?php

namespace App\Containers\AppSection\Status\Tests\Unit\Enums;

use App\Containers\AppSection\Status\Enums\StatusStage;
use App\Containers\AppSection\Status\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(StatusStage::class)]
final class StatusStageTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testHasEightStagesWithUkrainianLabels(): void
    {
        $labels = [];

        foreach (StatusStage::cases() as $stage) {
            $labels[$stage->value] = $stage->getLabel();
        }

        $this->assertSame([
            'saved' => 'Збережена',
            'applied' => 'Відгукнувся',
            'interviewing' => 'Співбесіди',
            'offer' => 'Офер',
            'hired' => 'Прийнято',
            'rejected' => 'Відмова',
            'withdrawn' => 'Відмовився сам',
            'ghosted' => 'Мовчуни',
        ], $labels);
    }

    /**
     * @return void
     */
    public function testOnlyHiredRejectedWithdrawnAndGhostedAreFinal(): void
    {
        $final = [];

        foreach (StatusStage::cases() as $stage) {
            $final[$stage->value] = $stage->isFinal();
        }

        $this->assertSame([
            'saved' => false,
            'applied' => false,
            'interviewing' => false,
            'offer' => false,
            'hired' => true,
            'rejected' => true,
            'withdrawn' => true,
            'ghosted' => true,
        ], $final);
    }
}
