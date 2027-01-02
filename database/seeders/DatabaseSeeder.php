<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat master skill
        $vue = Skill::create(['name' => 'Vue.js']);
        $laravel = Skill::create(['name' => 'Laravel']);
        $uiux = Skill::create(['name' => 'UI/UX Design']);

        // 2. Buat akun Perusahaan & Lowongan
        $companyUser = User::create([
            'name' => 'HR Tech Nusantara',
            'email' => 'hr@technusantara.id',
            'password' => Hash::make('password123'),
            'role' => 'company',
        ]);

        $company = Company::create([
            'user_id' => $companyUser->id,
            'name' => 'PT Tech Nusantara',
            'industry' => 'Teknologi Informasi',
            'location' => 'Jakarta',
            'description' => 'Perusahaan pengembangan aplikasi web dan mobile.',
        ]);

        $job = JobPosting::create([
            'company_id' => $company->id,
            'title' => 'Fullstack Developer (Laravel & Vue)',
            'description' => 'Membangun dan memelihara platform TalentMatch.',
            'requirements' => 'Minimal pengalaman 1 tahun menggunakan Laravel dan Vue.js.',
            'location' => 'Jakarta',
            'job_type' => 'full-time',
            'work_mode' => 'hybrid',
            'salary_min' => 8000000,
            'salary_max' => 14000000,
            'status' => 'open',
        ]);
        $job->skills()->attach([$vue->id, $laravel->id]);

        // 3. Buat akun Talenta
        $talentUser = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => Hash::make('password123'),
            'role' => 'talent',
        ]);

        $profile = TalentProfile::create([
            'user_id' => $talentUser->id,
            'headline' => 'Web Developer Laravel & Vue',
            'location' => 'Bandung',
            'experience_years' => 2,
            'expected_salary' => 10000000,
        ]);
        $profile->skills()->attach([
            $vue->id => ['level' => 'expert'],
            $laravel->id => ['level' => 'intermediate'],
        ]);
    }
}