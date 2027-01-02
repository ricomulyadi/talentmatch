<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MatchingService
{
    /**
     * Kelompok istilah yang memiliki makna bidang serupa.
     * Ini adalah pencocokan berbasis kamus, bukan AI/LLM.
     */
    private array $conceptAliases = [
        'uiux' => [
            'ui ux', 'ui/ux', 'ui-ux', 'user interface', 'user experience',
            'interface design', 'experience design', 'product interface',
        ],
        'frontend' => [
            'front end', 'front-end', 'frontend developer',
            'front end developer', 'front-end developer',
            'client side', 'client-side',
        ],
        'backend' => [
            'back end', 'back-end', 'backend developer',
            'back end developer', 'back-end developer',
            'server side', 'server-side',
        ],
        'fullstack' => [
            'full stack', 'full-stack', 'fullstack developer',
            'full stack developer', 'full-stack developer',
        ],
        'webdevelopment' => [
            'web development', 'website development',
            'web programming', 'web developer',
        ],
        'mobiledevelopment' => [
            'mobile development', 'mobile app development',
            'application mobile development', 'mobile developer',
            'android development', 'ios development',
        ],
        'graphicdesign' => [
            'graphic design', 'desain grafis', 'visual graphic design',
            'visual communication design',
        ],
        'digitalmarketing' => [
            'digital marketing', 'online marketing',
            'internet marketing', 'pemasaran digital',
        ],
        'datapractice' => [
            'data analysis', 'data analytics', 'analisis data',
            'data analyst',
        ],
        'datascience' => [
            'data science', 'ilmu data', 'data scientist',
        ],
        'cybersecurity' => [
            'cyber security', 'information security',
            'keamanan siber', 'keamanan informasi',
        ],
        'softwaredevelopment' => [
            'software development', 'software engineering',
            'software developer', 'software engineer',
            'pengembangan perangkat lunak',
        ],
        'projectmanagement' => [
            'project management', 'manajemen proyek',
            'project manager',
        ],
        'humanresources' => [
            'human resources', 'human resource', 'hr',
            'people operations', 'talent acquisition',
        ],
    ];

    public function getTalentRecommendations(User $user): Collection
    {
        $profile = $user->talentProfile()
            ->with('skills')
            ->first();

        if (!$profile) {
            return collect();
        }

        $talentSkillLevels = $profile->skills
            ->mapWithKeys(fn ($skill) => [
                $this->normalizeSkill($skill->name) => strtolower($skill->pivot->level ?? 'intermediate'),
            ])
            ->all();

        $talentSkills = array_keys($talentSkillLevels);
        $interests = $this->normalizeValues($profile->interests ?? []);
        $careerGoals = $this->normalizeValues($profile->career_goals ?? []);
        $workPreferences = $this->normalizeValues($profile->work_preferences ?? []);

        $companies = Company::query()
            ->with([
                'jobPostings' => function ($query) {
                    $query->where('status', 'open')
                        ->where(function ($q) {
                            $q->whereNull('deadline')
                                ->orWhereDate('deadline', '>=', now()->toDateString());
                        })
                        ->with('skills');
                }
            ])
            ->get();

        // One recommendation card per job posting, not per company.
        return $companies->flatMap(function (Company $company) use (
            $profile,
            $talentSkills,
            $talentSkillLevels,
            $interests,
            $careerGoals,
            $workPreferences
        ) {
            return $company->jobPostings->map(function ($job) use (
                $company,
                $profile,
                $talentSkills,
                $talentSkillLevels,
                $interests,
                $careerGoals,
                $workPreferences
            ) {
                $requiredSkillNames = $this->getRequiredSkillNames($job);
                $requiredSkills = collect($requiredSkillNames)
                    ->map(fn ($name) => $this->normalizeSkill($name))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $components = [
                    'skill' => $this->skillMatch($talentSkillLevels, $requiredSkills),
                    'experience' => $this->experienceMatch(
                        (int) $profile->experience_years,
                        (int) ($job->min_experience_years ?? 0)
                    ),
                    'interest' => $this->textMatch(
                        $interests,
                        [$company->industry ?? '', $job->title ?? '', $job->description ?? '', $job->requirements ?? '']
                    ),
                    'career_goal' => $this->textMatch(
                        $careerGoals,
                        [$company->industry ?? '', $job->title ?? '', $job->description ?? '', $job->requirements ?? '']
                    ),
                    'work_preference' => $this->workMatch($workPreferences, $job->work_mode),
                ];

                $score = $this->calculateScore(
                    $components['skill'],
                    $components['experience'],
                    $components['interest'],
                    $components['career_goal'],
                    $components['work_preference']
                );

                $result = $this->formatCompanyResult(
                    $company,
                    true,
                    $score,
                    $components,
                    $job,
                    $talentSkills,
                    $talentSkillLevels
                );

                $result['job_posting_id'] = $job->id;
                $result['job_title'] = $job->title;
                $result['job_location'] = $job->location;
                $result['job_type'] = $job->job_type;
                $result['work_mode'] = $job->work_mode;
                $result['salary_min'] = $job->salary_min;
                $result['salary_max'] = $job->salary_max;
                $result['deadline'] = $job->deadline?->toDateString();

                return $result;
            });
        })
        ->sortByDesc('match_score')
        ->values();
    }

    private function normalizeValues($values): array
    {
        if (is_string($values)) {
            $values = [$values];
        }

        if (!is_array($values)) {
            return [];
        }

        return collect($values)
            ->map(fn ($value) => Str::lower(trim((string) $value)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeSkill(string $skill): string
    {
        $skill = Str::lower(trim($skill));

        $aliases = [
            'js' => 'javascript',
            'vue.js' => 'vue',
            'vuejs' => 'vue',
            'react.js' => 'react',
            'reactjs' => 'react',
            'node.js' => 'nodejs',
            'node' => 'nodejs',
            'laravel framework' => 'laravel',
            'php programming' => 'php',
            'typescript programming' => 'typescript',
            'c sharp' => 'c#',
            'c-sharp' => 'c#',
            'dotnet' => '.net',
            'ms sql' => 'sql server',
            'mysql database' => 'mysql',
        ];

        return $aliases[$skill] ?? $skill;
    }

    /**
     * Menghitung kecocokan skill dengan mempertimbangkan level penguasaan.
     * Beginner = 60, Intermediate = 80, Expert = 100.
     * Skill yang tidak dimiliki mendapat nilai 0.
     */
    private function getRequiredSkillNames($job): array
{
    $officialSkills = $job->skills
        ->pluck('name')
        ->all();

    $customSkills = $job->custom_skills ?? [];

    // Antisipasi jika data masih berbentuk JSON string.
    if (is_string($customSkills)) {
        $customSkills = json_decode($customSkills, true) ?? [];
    }

    if (!is_array($customSkills)) {
        $customSkills = [];
    }

    return collect($officialSkills)
        ->merge($customSkills)
        ->filter(fn ($name) => is_string($name))
        ->map(fn ($name) => trim($name))
        ->filter()
        ->unique(fn ($name) => $this->normalizeSkill($name))
        ->values()
        ->all();
}
    private function skillMatch(
        array $talentSkillLevels,
        array $requiredSkills
    ): float {
        if (empty($requiredSkills)) {
            return 50;
        }

        if (empty($talentSkillLevels)) {
            return 0;
        }

        $levelScores = [
            'beginner' => 60,
            'intermediate' => 80,
            'expert' => 100,
        ];

        $totalScore = 0;

        foreach ($requiredSkills as $requiredSkill) {
            if (!array_key_exists($requiredSkill, $talentSkillLevels)) {
                $totalScore += 0;
                continue;
            }

            $level = strtolower($talentSkillLevels[$requiredSkill] ?? 'intermediate');
            $totalScore += $levelScores[$level] ?? 80;
        }

        return round($totalScore / count($requiredSkills), 2);
    }

    private function experienceMatch(
        int $talentYears,
        int $requiredYears
    ): float {
        if ($requiredYears <= 0) {
            return 100;
        }

        return round(
            min(100, ($talentYears / $requiredYears) * 100),
            2
        );
    }

    private function workMatch(
        array $preferences,
        ?string $workMode
    ): float {
        if (empty($preferences) || !$workMode) {
            return 50;
        }

        $modeAliases = [
            'work from home' => 'remote',
            'wfh' => 'remote',
            'dari rumah' => 'remote',
            'kantor' => 'onsite',
            'office' => 'onsite',
            'hybrid working' => 'hybrid',
            'on-site' => 'onsite',
            'on site' => 'onsite',
        ];

        $normalizedPreferences = array_map(
            fn ($value) => $modeAliases[$value] ?? $value,
            $preferences
        );

        $normalizedMode = Str::lower(trim($workMode));
        $normalizedMode = $modeAliases[$normalizedMode] ?? $normalizedMode;

        return in_array($normalizedMode, $normalizedPreferences, true)
            ? 100
            : 0;
    }

    /**
     * Pencocokan minat dan tujuan karier dengan istilah sepadan.
     * Nilai dihitung dari kata/frasa relevan yang cocok, bukan AI semantik.
     */
    private function textMatch(
        array $values,
        array $targets
    ): float {
        if (empty($values)) {
            return 50;
        }

        $targetText = collect($targets)
            ->filter()
            ->map(fn ($target) => $this->canonicalizeText((string) $target))
            ->implode(' ');

        if ($targetText === '') {
            return 50;
        }

        $targetWords = $this->meaningfulWords($targetText);

        if (empty($targetWords)) {
            return 50;
        }

        $bestScore = 0;

        foreach ($values as $value) {
            $value = $this->canonicalizeText($value);

            if ($value === '') {
                continue;
            }

            if (Str::contains($targetText, $value)) {
                return 100;
            }

            $valueWords = $this->meaningfulWords($value);

            if (empty($valueWords)) {
                continue;
            }

            $matchedWords = count(array_intersect($valueWords, $targetWords));
            $score = ($matchedWords / count($valueWords)) * 100;

            $bestScore = max($bestScore, $score);
        }

        return round($bestScore, 2);
    }

    /**
     * Mengubah variasi istilah menjadi konsep kanonis berdasarkan kamus.
     */
    private function canonicalizeText(string $text): string
    {
        $text = Str::lower(trim($text));

        foreach ($this->conceptAliases as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                $pattern = '/(?<![a-z0-9])' . preg_quote($alias, '/') . '(?![a-z0-9])/i';
                $text = preg_replace($pattern, $canonical, $text);
            }
        }

        return preg_replace('/\s+/', ' ', $text);
    }

    private function meaningfulWords(string $text): array
    {
        $stopWords = [
            'dan', 'atau', 'yang', 'di', 'ke', 'dari', 'untuk',
            'dengan', 'menjadi', 'sebagai', 'saya', 'ingin',
            'the', 'a', 'an', 'and', 'or', 'of', 'to', 'for',
            'in', 'on', 'with', 'as', 'be', 'become', 'my',
            'career', 'goal', 'goals',
        ];

        $words = preg_split('/[^a-z0-9]+/i', Str::lower($text));

        return collect($words)
            ->filter(fn ($word) => strlen($word) >= 3)
            ->reject(fn ($word) => in_array($word, $stopWords, true))
            ->unique()
            ->values()
            ->all();
    }

    private function calculateScore(
        float $skill,
        float $experience,
        float $interest,
        float $career,
        float $work
    ): float {
        return round(
            ($skill * 0.35) +
            ($experience * 0.25) +
            ($interest * 0.20) +
            ($career * 0.10) +
            ($work * 0.10),
            2
        );
    }

    /**
     * Membuat penjelasan rekomendasi berdasarkan skor dan data yang tersedia.
     */
    private function formatCompanyResult(
        Company $company,
        bool $hasActiveJobs,
        float $score,
        array $components,
        $bestJob,
        array $talentSkills = [],
        array $talentSkillLevels = []
    ): array {
        $score = round($score, 2);

        $requiredSkillNames = $bestJob
            ? $this->getRequiredSkillNames($bestJob)
            : [];

        $normalizedRequiredSkills = collect($requiredSkillNames)
            ->map(fn ($name) => $this->normalizeSkill($name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $matchedNormalized = array_values(array_intersect(
            $normalizedRequiredSkills,
            $talentSkills
        ));

        $matchedSkills = collect($requiredSkillNames)
            ->filter(fn ($name) => in_array(
                $this->normalizeSkill($name),
                $matchedNormalized,
                true
            ))
            ->values()
            ->all();

        $missingSkills = collect($requiredSkillNames)
            ->reject(fn ($name) => in_array(
                $this->normalizeSkill($name),
                $talentSkills,
                true
            ))
            ->values()
            ->all();

        $skillLevelDetails = collect($requiredSkillNames)
            ->map(function ($name) use ($talentSkillLevels) {
                $normalized = $this->normalizeSkill($name);

                return [
                    'skill' => $name,
                    'level' => $talentSkillLevels[$normalized] ?? null,
                    'matched' => array_key_exists($normalized, $talentSkillLevels),
                ];
            })
            ->values()
            ->all();

        $explanation = $this->buildMatchExplanation(
            $components,
            $matchedSkills,
            $missingSkills,
            $hasActiveJobs
        );

        return [
            'company_id' => $company->id,
            'company_name' => $company->name,
            'industry' => $company->industry,
            'location' => $company->location,
            'website' => $company->website,
            'logo' => $company->logo,
            'description' => $company->description,
            'has_active_jobs' => $hasActiveJobs,
            'active_jobs_count' => $company->jobPostings->count(),
            'match_score' => $score,
            'match_label' => match (true) {
                $score >= 90 => 'Excellent Match',
                $score >= 80 => 'Strong Match',
                $score >= 70 => 'Good Match',
                $score >= 50 => 'Potential Match',
                default => 'Low Compatibility',
            },
            'components' => $components,
            'required_skills' => $requiredSkillNames,
            'matched_skills' => $matchedSkills,
            'missing_skills' => $missingSkills,
            'skill_level_details' => $skillLevelDetails,
            'match_explanation' => $explanation,
            'recommended_job' => $bestJob ? [
                'id' => $bestJob->id,
                'title' => $bestJob->title,
                'work_mode' => $bestJob->work_mode,
                'job_type' => $bestJob->job_type,
                'location' => $bestJob->location,
            ] : null,
        ];
    }

    /**
     * Penjelasan dan tips dibuat dari komponen skor aktual.
     */
    private function buildMatchExplanation(
        array $components,
        array $matchedSkills,
        array $missingSkills,
        bool $hasActiveJobs
    ): array {
        $reasons = [];
        $tips = [];

        $skillScore = (float) ($components['skill'] ?? 50);
        $experienceScore = (float) ($components['experience'] ?? 50);
        $interestScore = (float) ($components['interest'] ?? 50);
        $careerScore = (float) ($components['career_goal'] ?? 50);
        $workScore = (float) ($components['work_preference'] ?? 50);

        if (!$hasActiveJobs) {
            $reasons[] = 'Perusahaan ini belum memiliki lowongan aktif. Beberapa komponen kecocokan menggunakan nilai netral karena belum ada persyaratan pekerjaan untuk dibandingkan.';
            $tips[] = 'Periksa kembali halaman perusahaan secara berkala untuk melihat peluang terbaru.';
        } else {
            if ($skillScore >= 80) {
                $reasons[] = 'Sebagian besar skill yang dibutuhkan lowongan sesuai dengan skill pada profil kamu.';
            } elseif ($skillScore >= 50) {
                $reasons[] = 'Ada beberapa skill profil yang sesuai dengan kebutuhan lowongan.';
            } else {
                $reasons[] = 'Kecocokan skill dengan persyaratan lowongan masih perlu ditingkatkan.';
            }

            if ($experienceScore >= 80) {
                $reasons[] = 'Pengalaman kamu sesuai dengan tingkat pengalaman yang dibutuhkan.';
            } elseif ($experienceScore >= 50) {
                $reasons[] = 'Pengalaman kamu cukup mendekati persyaratan lowongan.';
            } else {
                $reasons[] = 'Pengalaman yang tercatat di profil masih di bawah kebutuhan lowongan.';
                $tips[] = 'Tambahkan pengalaman kerja, proyek, magang, atau organisasi yang relevan ke profil jika memang kamu memilikinya.';
            }

            if ($workScore >= 80) {
                $reasons[] = 'Mode kerja lowongan sesuai dengan preferensi kerja yang kamu pilih.';
            } elseif ($workScore < 50) {
                $reasons[] = 'Mode kerja lowongan berbeda dari preferensi kerja yang kamu pilih.';
                $tips[] = 'Pertimbangkan apakah kamu terbuka terhadap mode kerja lain, atau cari lowongan dengan pengaturan kerja yang lebih sesuai.';
            }
        }

        if ($interestScore >= 80) {
            $reasons[] = 'Bidang minat kamu memiliki kecocokan yang kuat dengan informasi perusahaan atau lowongan.';
        } elseif ($interestScore >= 50) {
            $reasons[] = 'Ada sebagian kesesuaian antara minat kamu dan bidang perusahaan atau lowongan.';
        } elseif ($interestScore < 50) {
            $tips[] = 'Perbarui daftar Interests dengan bidang yang benar-benar kamu minati agar rekomendasi lebih relevan.';
        }

        if ($careerScore >= 80) {
            $reasons[] = 'Tujuan karier kamu selaras dengan bidang atau deskripsi pekerjaan.';
        } elseif ($careerScore < 50) {
            $tips[] = 'Buat Career Goals lebih spesifik, misalnya menyebutkan peran atau bidang yang ingin kamu tekuni.';
        }

        if (!empty($missingSkills)) {
            $tips[] = 'Pertimbangkan mempelajari skill yang dibutuhkan: ' . implode(', ', $missingSkills) . '.';
        }

        // Level skill yang sudah dimiliki tetap bisa ditingkatkan.
        // Rincian level ditampilkan pada skill_level_details di respons API.
        if (empty($tips)) {
            $tips[] = 'Pertahankan profil tetap terbaru dan terus kembangkan skill yang relevan dengan bidang pekerjaan.';
        }

        if (empty($reasons)) {
            $reasons[] = 'Skor kecocokan dihitung dari informasi profil dan data perusahaan yang tersedia.';
        }

        return [
            'summary' => $this->explanationSummary(
                (float) ($components['skill'] ?? 50),
                (float) ($components['experience'] ?? 50),
                (float) ($components['interest'] ?? 50),
                (float) ($components['career_goal'] ?? 50),
                (float) ($components['work_preference'] ?? 50),
                $hasActiveJobs
            ),
            'reasons' => array_values(array_unique($reasons)),
            'matched_skills' => $matchedSkills,
            'missing_skills' => $missingSkills,
            'improvement_tips' => array_values(array_unique($tips)),
        ];
    }

    private function explanationSummary(
        float $skill,
        float $experience,
        float $interest,
        float $career,
        float $work,
        bool $hasActiveJobs
    ): string {
        if (!$hasActiveJobs) {
            return 'Rekomendasi ini didasarkan pada informasi perusahaan. Belum ada lowongan aktif untuk menghitung seluruh kecocokan secara spesifik.';
        }

        $scores = [
            'skill' => $skill,
            'experience' => $experience,
            'interest' => $interest,
            'career goal' => $career,
            'work preference' => $work,
        ];

        arsort($scores);
        $strongest = array_key_first($scores);

        return 'Kecocokan tertinggi kamu saat ini ada pada aspek ' . $strongest .
            '. Periksa alasan dan saran berikut untuk memahami bagian profil yang sudah sesuai dan yang masih bisa ditingkatkan.';
    }
}

