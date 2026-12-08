<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('vacancies', static function (Blueprint $table): void {
            $table->dateTime('event_at')->nullable();
            $table->dateTime('status_changed_at')->nullable();
        });

        DB::table('vacancies')->update(['status_changed_at' => DB::raw('created_at')]);
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('vacancies', static function (Blueprint $table): void {
            $table->dropColumn(['event_at', 'status_changed_at']);
        });
    }
};
