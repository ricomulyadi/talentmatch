<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('job_postings', 'custom_skills')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->json('custom_skills')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('job_postings', 'custom_skills')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->dropColumn('custom_skills');
            });
        }
    }
};