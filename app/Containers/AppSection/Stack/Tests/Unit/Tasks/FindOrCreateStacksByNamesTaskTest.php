<?php

namespace App\Containers\AppSection\Stack\Tests\Unit\Tasks;

use App\Containers\AppSection\Stack\Models\Stack;
use App\Containers\AppSection\Stack\Tasks\FindOrCreateStacksByNamesTask;
use App\Containers\AppSection\Stack\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FindOrCreateStacksByNamesTask::class)]
final class FindOrCreateStacksByNamesTaskTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testFindsExistingStackIgnoringCaseAndSpaces(): void
    {
        $laravel = Stack::factory()->createOne(['name' => 'Laravel']);

        $ids = app(FindOrCreateStacksByNamesTask::class)->run([' laravel ']);

        $this->assertSame([$laravel->id], $ids);
        $this->assertDatabaseCount(Stack::class, 1);
    }

    /**
     * @return void
     */
    public function testCreatesMissingStackWithTrimmedName(): void
    {
        $ids = app(FindOrCreateStacksByNamesTask::class)->run([' Symfony ']);

        $this->assertSame('Symfony', Stack::query()->findOrFail($ids[0])->name);
        $this->assertDatabaseCount(Stack::class, 1);
    }

    /**
     * @return void
     */
    public function testRepeatedNameKeepsFirstOccurrence(): void
    {
        $ids = app(FindOrCreateStacksByNamesTask::class)->run(['PHP', 'Laravel', 'php']);

        $this->assertSame(['PHP', 'Laravel'], $this->names($ids));
        $this->assertDatabaseCount(Stack::class, 2);
    }

    /**
     * @return void
     */
    public function testReturnsIdsInGivenOrder(): void
    {
        $redis = Stack::factory()->createOne(['name' => 'Redis']);
        $docker = Stack::factory()->createOne(['name' => 'Docker']);

        $ids = app(FindOrCreateStacksByNamesTask::class)->run(['Docker', 'Kafka', 'Redis']);

        $this->assertSame($docker->id, $ids[0]);
        $this->assertSame($redis->id, $ids[2]);
        $this->assertSame(['Docker', 'Kafka', 'Redis'], $this->names($ids));
    }

    /**
     * @return void
     */
    public function testEmptyListReturnsNoIds(): void
    {
        $this->assertSame([], app(FindOrCreateStacksByNamesTask::class)->run([]));
        $this->assertDatabaseCount(Stack::class, 0);
    }

    /**
     * @param list<int> $ids
     *
     * @return list<string>
     */
    private function names(array $ids): array
    {
        return array_map(static fn (int $id): string => Stack::query()->findOrFail($id)->name, $ids);
    }
}
