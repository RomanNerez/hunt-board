<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * @return void
     */
    public function up(): void
    {
        DB::table('stackables')
            ->whereIn('stackable_type', ['profile_skill_group', 'profile_project'])
            ->delete();

        foreach ([
            'profile_projects',
            'profile_work_experiences',
            'profile_skill_groups',
            'profile_languages',
            'profile_educations',
            'profile_links',
            'user_profiles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * @return void
     */
    public function down(): void
    {
    }
};
