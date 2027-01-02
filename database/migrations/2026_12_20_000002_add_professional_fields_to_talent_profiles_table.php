<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addEducation = !Schema::hasColumn('talent_profiles', 'education');
        $addUniversity = !Schema::hasColumn('talent_profiles', 'university');
        $addCurrentPosition = !Schema::hasColumn('talent_profiles', 'current_position');

        if ($addEducation || $addUniversity || $addCurrentPosition) {
            Schema::table('talent_profiles', function (Blueprint $table) use (
                $addEducation,
                $addUniversity,
                $addCurrentPosition
            ) {
                if ($addEducation) {
                    $table->string('education')->nullable();
                }

                if ($addUniversity) {
                    $table->string('university')->nullable();
                }

                if ($addCurrentPosition) {
                    $table->string('current_position')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        $columns = ['education', 'university', 'current_position'];
        $existing = array_values(array_filter(
            $columns,
            fn (string $column) => Schema::hasColumn('talent_profiles', $column)
        ));

        if ($existing) {
            Schema::table('talent_profiles', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
