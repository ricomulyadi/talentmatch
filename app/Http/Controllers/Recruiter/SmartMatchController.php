<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmartMatchController extends Controller
{
    /**
     * Recommend talent profiles against the authenticated company's active jobs.
     * Scores: 70% skill compatibility + 30% experience fit.
     */
    public function index(Request $request): JsonResponse
    {
        $company = $request->user()->companies()->first();

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company profile was not found for this account.',
                'data' => [],
                'jobs' => [],
            ], 422);
        }

        $jobs = JobPosting::query()
            ->where('company_id', $company->id)
            ->where('status', 'open')
            ->where(function ($query) {
                $query->whereNull('deadline')
                    ->orWhereDate('deadline', '>=', now()->toDateString());
            })
            ->with('skills')
            ->orderByDesc('created_at')
            ->get();

        if ($jobs->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'You do not have any active job postings yet. Publish a job to receive candidate recommendations.',
                'data' => [],
                'jobs' => [],
            ]);
        }

        $talents = User::query()
            ->where('role', 'talent')
            ->whereHas('talentProfile')
            ->with(['talentProfile.skills'])
            ->get();

        $recommendations = $talents->map(function (User $talent) use ($jobs) {
            $profile = $talent->talentProfile;

            $talentSkillNames = $profile->skills
                ->pluck('name')
                ->map(fn ($name) => $this->normalize($name))
                ->filter()
                ->unique()
                ->values();

            $best = null;

            foreach ($jobs as $job) {

                // Gabungkan official skills dan custom skills.
                $requiredNames = $this->getRequiredSkills($job);

                $matched = $requiredNames
                    ->intersect($talentSkillNames)
                    ->values();

                $missing = $requiredNames
                    ->diff($talentSkillNames)
                    ->values();

                // Skill compatibility.
                $skillScore = $requiredNames->isEmpty()
                    ? 50
                    : (int) round(
                        ($matched->count() / $requiredNames->count()) * 100
                    );

                // Experience compatibility.
                $requiredExperience = (int) ($job->min_experience_years ?? 0);
                $actualExperience = (int) ($profile->experience_years ?? 0);

                if ($requiredExperience <= 0) {
                    $experienceScore = 100;
                } elseif ($actualExperience >= $requiredExperience) {
                    $experienceScore = 100;
                } else {
                    $experienceScore = (int) round(
                        min(100, ($actualExperience / $requiredExperience) * 100)
                    );
                }

                // Final score: 70% skill + 30% experience.
                $score = (int) round(
                    ($skillScore * 0.70) +
                    ($experienceScore * 0.30)
                );

                $candidate = [
                    'job_id' => $job->id,
                    'job_title' => $job->title,
                    'score' => $score,
                    'skill_score' => $skillScore,
                    'experience_score' => $experienceScore,
                    'matched_skills' => $matched->all(),
                    'missing_skills' => $missing->all(),
                    'required_skills' => $requiredNames->all(),
                    'reason' => $requiredNames->isEmpty()
                        ? 'The job has no specific skill requirements yet; this score mainly reflects experience fit.'
                        : count($matched) . ' of ' . count($requiredNames) . ' required skills match this talent profile.',
                ];

                if ($best === null || $candidate['score'] > $best['score']) {
                    $best = $candidate;
                }
            }

            return [
                'id' => $talent->id,
                'name' => $talent->name,
                'username' => $talent->username,
                'avatar' => $talent->avatar,
                'headline' => $profile->headline,
                'current_position' => $profile->current_position,
                'location' => $profile->location,
                'bio' => $profile->bio,
                'experience_years' => (int) ($profile->experience_years ?? 0),
                'education' => $profile->education,
                'university' => $profile->university,
                'portfolio_url' => $profile->portfolio_url,

                'skills' => $profile->skills->map(fn ($skill) => [
                    'id' => $skill->id,
                    'name' => $skill->name,
                    'level' => $skill->pivot?->level,
                ])->values(),

                'match' => $best,
            ];
        })
        ->sortByDesc(fn ($talent) => $talent['match']['score'])
        ->values();

        return response()->json([
            'success' => true,
            'message' => null,

            'jobs' => $jobs->map(fn ($job) => [
                'id' => $job->id,
                'title' => $job->title,
                'location' => $job->location,
                'job_type' => $job->job_type,
                'work_mode' => $job->work_mode,
            ])->values(),

            'data' => $recommendations,

            'meta' => [
                'total' => $recommendations->count(),
                'jobs_count' => $jobs->count(),
            ],
        ]);
    }

    /**
     * Combine official database skills and custom skills.
     */
    private function getRequiredSkills(JobPosting $job)
    {
        $officialSkills = $job->skills
            ->pluck('name')
            ->all();

        $customSkills = $job->custom_skills ?? [];

        if (is_string($customSkills)) {
            $customSkills = json_decode($customSkills, true) ?? [];
        }

        if (!is_array($customSkills)) {
            $customSkills = [];
        }

        return collect($officialSkills)
            ->merge($customSkills)
            ->filter(fn ($name) => is_string($name))
            ->map(fn ($name) => $this->normalize($name))
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Normalize skill names to improve matching.
     */
    private function normalize(?string $value): string
    {
        $value = mb_strtolower(trim((string) $value));
        $value = preg_replace('/\s+/', ' ', $value);

        $aliases = [
            'javascript' => 'javascript',
            'js' => 'javascript',
            'vue.js' => 'vue',
            'vuejs' => 'vue',
            'react.js' => 'react',
            'reactjs' => 'react',
            'node.js' => 'nodejs',
            'node.js framework' => 'nodejs',
            'figma design' => 'figma',
            'adobe photoshop' => 'photoshop',
            'adobe illustrator' => 'illustrator',
        ];

        return $aliases[$value] ?? $value;
    }
}
