<?php

namespace App\Containers\AppSection\Status\Tests\Unit\Data\Migrations;

use App\Containers\AppSection\Status\Tests\UnitTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class MigrationTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testStatusesTableHasExpectedColumns(): void
    {
        $columns = [
            'id' => 'int8',
            'name' => 'varchar',
            'color' => 'varchar',
            'stage' => 'varchar',
            'requires_event_date' => 'bool',
            'follow_up_days' => 'int2',
            'sort' => 'int4',
            'created_at' => 'timestamp',
            'updated_at' => 'timestamp',
        ];

        $this->assertDatabaseTable('statuses', $columns);
    }

    /**
     * @return void
     */
    public function testStageMigrationKeepsExistingStatusesAndAddsStarterSet(): void
    {
        $path = 'app/Containers/AppSection/Status/Data/Migrations/2026_12_08_200000_add_stage_columns_to_statuses_table.php';
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--path' => $path]));
        DB::table('statuses')->delete();
        DB::table('statuses')->insert([
            ['name' => 'Test', 'color' => 'gray', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Офер', 'color' => 'teal', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->assertSame(0, Artisan::call('migrate', ['--path' => $path]));

        $statuses = DB::table('statuses')
            ->orderBy('sort')
            ->orderBy('name')
            ->get(['name', 'stage', 'color', 'requires_event_date', 'follow_up_days', 'sort'])
            ->map(static fn (object $status): array => (array) $status)
            ->all();

        $this->assertSame([
            ['name' => 'Test', 'stage' => 'saved', 'color' => 'gray', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 0],
            ['name' => 'Офер', 'stage' => 'saved', 'color' => 'teal', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 0],
            ['name' => 'Збережена', 'stage' => 'saved', 'color' => 'gray', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 10],
            ['name' => 'Відгукнувся', 'stage' => 'applied', 'color' => 'blue', 'requires_event_date' => false, 'follow_up_days' => 7, 'sort' => 20],
            ['name' => 'HR-скринінг', 'stage' => 'interviewing', 'color' => 'cyan', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 30],
            ['name' => 'Тестове завдання', 'stage' => 'interviewing', 'color' => 'amber', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 40],
            ['name' => 'Технічна співбесіда', 'stage' => 'interviewing', 'color' => 'violet', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 50],
            ['name' => 'Фінальна співбесіда', 'stage' => 'interviewing', 'color' => 'indigo', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 60],
            ['name' => 'Прийнято', 'stage' => 'hired', 'color' => 'lime', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 80],
            ['name' => 'Відмова', 'stage' => 'rejected', 'color' => 'red', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 90],
            ['name' => 'Відмовився сам', 'stage' => 'withdrawn', 'color' => 'orange', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 100],
            ['name' => 'Мовчуни', 'stage' => 'ghosted', 'color' => 'pink', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 110],
        ], $statuses);
    }
}
