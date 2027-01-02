<?php

namespace App\Http\Controllers\Talent;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\User;
use App\Services\MatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OverviewController extends Controller
{
    public function index(
        Request $request,
        MatchingService $matchingService
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        // 1. Total applications milik talent yang sedang login
        $applications = DB::table('applications')
            ->where('user_id', $user->id)
            ->count();

        // 2. Total koneksi yang sudah diterima
       $connections = DB::table('recruiter_talent_connections')
            ->where('talent_user_id', $user->id)
            ->where('status', 'accepted')
            ->count();

        // 3. Ambil rekomendasi menggunakan MatchingService
        $recommendations = $matchingService
            ->getTalentRecommendations($user);

        // Hanya rekomendasi perusahaan yang memiliki lowongan aktif
        $activeRecommendations = $recommendations
            ->filter(fn ($item) =>
                $item['has_active_jobs'] &&
                !empty($item['recommended_job'])
            )
            ->values();

        // Skor terbaik dari rekomendasi lowongan aktif
        $bestMatchScore = $activeRecommendations->isNotEmpty()
            ? round((float) $activeRecommendations->first()['match_score'])
            : null;

        // 4. Format daftar recommended opportunities
        $opportunities = $activeRecommendations
            ->take(5)
            ->map(function ($item) {
                return [
                    'job_id' => $item['recommended_job']['id'],
                    'title' => $item['recommended_job']['title'],
                    'company_name' => $item['company_name'],
                    'location' => $item['recommended_job']['location']
                        ?? $item['location'],
                    'work_mode' => $item['recommended_job']['work_mode'],
                    'job_type' => $item['recommended_job']['job_type'],
                    'match_score' => round((float) $item['match_score']),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,

            'stats' => [
                'smart_match_score' => $bestMatchScore,
                'applications' => $applications,
                'connections' => $connections,

                // Belum tersedia sebelum fitur pencatatan profile views dibuat
                'profile_views' => null,
            ],

            'opportunities' => $opportunities,
        ]);
    }
}
