<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * @var list<array{name: string, stage: string, color: string, requires_event_date: bool, follow_up_days: int|null, sort: int}>
     */
    private const STARTER_STATUSES = [
        ['name' => 'Збережена', 'stage' => 'saved', 'color' => 'gray', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 10],
        ['name' => 'Відгукнувся', 'stage' => 'applied', 'color' => 'blue', 'requires_event_date' => false, 'follow_up_days' => 7, 'sort' => 20],
        ['name' => 'HR-скринінг', 'stage' => 'interviewing', 'color' => 'cyan', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 30],
        ['name' => 'Тестове завдання', 'stage' => 'interviewing', 'color' => 'amber', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 40],
        ['name' => 'Технічна співбесіда', 'stage' => 'interviewing', 'color' => 'violet', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 50],
        ['name' => 'Фінальна співбесіда', 'stage' => 'interviewing', 'color' => 'indigo', 'requires_event_date' => true, 'follow_up_days' => 3, 'sort' => 60],
        ['name' => 'Офер', 'stage' => 'offer', 'color' => 'green', 'requires_event_date' => false, 'follow_up_days' => 2, 'sort' => 70],
        ['name' => 'Прийнято', 'stage' => 'hired', 'color' => 'lime', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 80],
        ['name' => 'Відмова', 'stage' => 'rejected', 'color' => 'red', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 90],
        ['name' => 'Відмовився сам', 'stage' => 'withdrawn', 'color' => 'orange', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 100],
        ['name' => 'Мовчуни', 'stage' => 'ghosted', 'color' => 'pink', 'requires_event_date' => false, 'follow_up_days' => null, 'sort' => 110],
    ];

    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('statuses', static function (Blueprint $table): void {
            $table->string('stage', 20)->default('saved');
            $table->boolean('requires_event_date')->default(false);
            $table->unsignedSmallInteger('follow_up_days')->nullable();
            $table->integer('sort')->default(0);
        });

        $now = now();

        DB::table('statuses')->insertOrIgnore(array_map(
            static fn (array $status): array => [...$status, 'created_at' => $now, 'updated_at' => $now],
            self::STARTER_STATUSES,
        ));
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('statuses', static function (Blueprint $table): void {
            $table->dropColumn(['stage', 'requires_event_date', 'follow_up_days', 'sort']);
        });
    }
};
