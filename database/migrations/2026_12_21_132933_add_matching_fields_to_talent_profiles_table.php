<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('talent_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('talent_profiles', 'interests')) {
                $table->json('interests')->nullable();
            }

            if (!Schema::hasColumn('talent_profiles', 'career_goals')) {
                $table->text('career_goals')->nullable();
            }

            if (!Schema::hasColumn('talent_profiles', 'work_preferences')) {
                $table->json('work_preferences')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('talent_profiles', function (Blueprint $table) {
            $columns = [];

            foreach ([
                'interests',
                'career_goals',
                'work_preferences'
            ] as $column) {
                if (Schema::hasColumn('talent_profiles', $column)) {
                    $columns[] = $column;
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
