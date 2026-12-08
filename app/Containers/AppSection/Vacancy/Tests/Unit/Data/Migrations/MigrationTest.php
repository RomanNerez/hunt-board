<?php

namespace App\Containers\AppSection\Vacancy\Tests\Unit\Data\Migrations;

use App\Containers\AppSection\Vacancy\Models\Vacancy;
use App\Containers\AppSection\Vacancy\Tests\UnitTestCase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class MigrationTest extends UnitTestCase
{
    /**
     * @return void
     */
    public function testVacanciesTableHasExpectedColumns(): void
    {
        $this->assertDatabaseTable('vacancies', [
            'id' => 'int8',
            'company_id' => 'int8',
            'status_id' => 'int8',
            'title' => 'varchar',
            'description' => 'text',
            'location' => 'varchar',
            'work_format' => 'varchar',
            'salary_min' => 'int4',
            'salary_max' => 'int4',
            'currency' => 'varchar',
            'next_action_at' => 'timestamp',
            'created_at' => 'timestamp',
            'updated_at' => 'timestamp',
            'event_at' => 'timestamp',
            'status_changed_at' => 'timestamp',
        ]);
    }

    /**
     * @return void
     */
    public function testStatusDatesMigrationBackfillsStatusChangedAtFromCreatedAt(): void
    {
        $vacancy = Vacancy::factory()->createOne(['created_at' => '2026-11-20 09:15:00']);
        $this->rerunMigration('app/Containers/AppSection/Vacancy/Data/Migrations/2026_12_08_200100_add_status_dates_to_vacancies_table.php');

        $row = DB::table('vacancies')->where('id', $vacancy->id)->first(['event_at', 'status_changed_at']);

        $this->assertNotNull($row);
        $this->assertNull($row->event_at);
        $this->assertSame('2026-11-20 09:15:00', $row->status_changed_at);
    }

    /**
     * @param string $path
     *
     * @return void
     */
    private function rerunMigration(string $path): void
    {
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--path' => $path]));
        $this->assertSame(0, Artisan::call('migrate', ['--path' => $path]));
    }

    /**
     * @return void
     */
    public function testDeletingCompanyDeletesItsVacancies(): void
    {
        $vacancy = Vacancy::factory()->createOne();
        $otherVacancy = Vacancy::factory()->createOne();

        $vacancy->company()->delete();

        $this->assertModelMissing($vacancy);
        $this->assertModelExists($otherVacancy);
    }

    /**
     * @return void
     */
    public function testDeletingStatusUsedByVacancyIsRejected(): void
    {
        $vacancy = Vacancy::factory()->createOne();

        try {
            DB::transaction(static fn (): mixed => $vacancy->status()->delete());
            $this->fail('Deleting a status used by a vacancy must fail.');
        } catch (QueryException $exception) {
            $this->assertSame('23503', $exception->getCode());
        }

        $this->assertDatabaseHas('statuses', ['id' => $vacancy->status_id]);
        $this->assertModelExists($vacancy);
    }

    /**
     * @return void
     */
    public function testVacancyNotesTableHasExpectedColumns(): void
    {
        $this->assertDatabaseTable('vacancy_notes', [
            'id' => 'int8',
            'vacancy_id' => 'int8',
            'title' => 'varchar',
            'body' => 'text',
            'occurred_at' => 'timestamp',
            'created_at' => 'timestamp',
            'updated_at' => 'timestamp',
        ]);
    }
}
