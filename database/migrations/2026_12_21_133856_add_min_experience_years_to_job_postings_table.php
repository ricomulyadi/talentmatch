<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('job_postings', 'min_experience_years')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->unsignedTinyInteger('min_experience_years')
                    ->default(0)
                    ->after('requirements');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('job_postings', 'min_experience_years')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->dropColumn('min_experience_years');
            });
        }
    }
};
