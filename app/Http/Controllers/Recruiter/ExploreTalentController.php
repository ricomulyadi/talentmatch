<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExploreTalentController extends Controller
{
    /**
     * Return real talent profiles for the authenticated company account.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->where('role', 'talent')
            ->whereHas('talentProfile')
            ->with([
                'talentProfile.skills',
            ]);

        if ($request->filled('search')) {
            $term = trim($request->string('search')->toString());

            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%")
                    ->orWhereHas('talentProfile', function ($profile) use ($term) {
                        $profile->where('headline', 'like', "%{$term}%")
                            ->orWhere('bio', 'like', "%{$term}%")
                            ->orWhere('location', 'like', "%{$term}%")
                            ->orWhere('current_position', 'like', "%{$term}%");
                    })
                    ->orWhereHas('talentProfile.skills', function ($skills) use ($term) {
                        $skills->where('skills.name', 'like', "%{$term}%");
                    });
            });
        }

        if ($request->filled('location') && $request->location !== 'All') {
            $location = trim($request->string('location')->toString());
            $query->whereHas('talentProfile', function ($profile) use ($location) {
                $profile->where('location', 'like', "%{$location}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'All') {
            $category = trim($request->string('category')->toString());
            $query->where(function ($match) use ($category) {
                $match->whereHas('talentProfile', function ($profile) use ($category) {
                    $profile->where('headline', 'like', "%{$category}%")
                        ->orWhere('current_position', 'like', "%{$category}%");
                })->orWhereHas('talentProfile.skills', function ($skills) use ($category) {
                    $skills->where('skills.name', 'like', "%{$category}%");
                });
            });
        }

        $talents = $query->orderBy('name')->get();

        $statuses = DB::table('recruiter_talent_connections')
            ->where('company_user_id', $request->user()->id)
            ->pluck('status', 'talent_user_id');

        $data = $talents->map(function (User $user) use ($statuses) {
            $profile = $user->talentProfile;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => $user->avatar,
                'headline' => $profile?->headline,
                'current_position' => $profile?->current_position,
                'location' => $profile?->location,
                'bio' => $profile?->bio,
                'experience_years' => (int) ($profile?->experience_years ?? 0),
                'education' => $profile?->education,
                'university' => $profile?->university,
                'portfolio_url' => $profile?->portfolio_url,
                'interests' => $profile?->interests ?? [],
                'career_goals' => $profile?->career_goals,
                'work_preferences' => $profile?->work_preferences ?? [],
                'skills' => $profile?->skills?->map(fn ($skill) => [
                    'id' => $skill->id,
                    'name' => $skill->name,
                    'level' => $skill->pivot?->level,
                ])->values() ?? [],
                'connection_status' => $statuses->get($user->id),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'total' => $data->count(),
                'talents' => $data->count(),
                'locations' => $data->pluck('location')->filter()->unique()->values(),
                'categories' => $data->map(fn ($item) => $item['headline'])
                    ->filter()->unique()->values(),
            ],
        ]);
    }

    /**
     * Return one talent profile.
     */
    public function show(Request $request, int $talent): JsonResponse
    {
        $user = User::query()
            ->where('role', 'talent')
            ->whereHas('talentProfile')
            ->with('talentProfile.skills')
            ->findOrFail($talent);

        return response()->json([
            'success' => true,
            'data' => $this->formatTalent($user, $request),
        ]);
    }

    /**
     * Create or re-open a connection request from company to talent.
     */
    public function connect(Request $request, int $talent): JsonResponse
    {
        $target = User::query()
            ->where('role', 'talent')
            ->whereHas('talentProfile')
            ->findOrFail($talent);

        $companyUserId = $request->user()->id;

        $connection = DB::table('recruiter_talent_connections')
            ->where('company_user_id', $companyUserId)
            ->where('talent_user_id', $target->id)
            ->first();

        if ($connection && $connection->status === 'accepted') {
            return response()->json([
                'success' => true,
                'status' => 'accepted',
                'message' => 'You are already connected with this talent.',
            ]);
        }

        if ($connection) {
            DB::table('recruiter_talent_connections')
                ->where('id', $connection->id)
                ->update([
                    'status' => 'pending',
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('recruiter_talent_connections')->insert([
                'company_user_id' => $companyUserId,
                'talent_user_id' => $target->id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => 'pending',
            'message' => 'Connection request sent.',
        ], 201);
    }

    /**
     * Withdraw a pending connection request.
     */
    public function disconnect(Request $request, int $talent): JsonResponse
    {
        $deleted = DB::table('recruiter_talent_connections')
            ->where('company_user_id', $request->user()->id)
            ->where('talent_user_id', $talent)
            ->where('status', 'pending')
            ->delete();

        return response()->json([
            'success' => true,
            'status' => null,
            'message' => $deleted
                ? 'Connection request withdrawn.'
                : 'No pending connection request was found.',
        ]);
    }
    /**
 * List connection requests received by the authenticated talent.
 */
public function connectionRequests(Request $request): JsonResponse
{
    $requests = DB::table('recruiter_talent_connections as connections')
        ->join('users as companies', 'companies.id', '=', 'connections.company_user_id')
        ->where('connections.talent_user_id', $request->user()->id)
        ->where('connections.status', 'pending')
        ->orderByDesc('connections.created_at')
        ->select(
            'connections.id',
            'connections.company_user_id',
            'connections.status',
            'connections.created_at',
            'companies.name as company_name',
            'companies.avatar as company_avatar',
            'companies.email as company_email'
        )
        ->get();

    return response()->json([
        'success' => true,
        'data' => $requests,
        'meta' => [
            'total' => $requests->count(),
        ],
    ]);
}

/**
 * Accept a connection request addressed to the authenticated talent.
 */
public function acceptConnection(Request $request, int $connection): JsonResponse
{
    $updated = DB::table('recruiter_talent_connections')
        ->where('id', $connection)
        ->where('talent_user_id', $request->user()->id)
        ->where('status', 'pending')
        ->update([
            'status' => 'accepted',
            'updated_at' => now(),
        ]);

    if (!$updated) {
        return response()->json([
            'success' => false,
            'message' => 'Permintaan tidak ditemukan atau sudah diproses.',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'status' => 'accepted',
        'message' => 'Permintaan koneksi berhasil diterima.',
    ]);
}

/**
 * Reject a connection request addressed to the authenticated talent.
 */
public function rejectConnection(Request $request, int $connection): JsonResponse
{
    $updated = DB::table('recruiter_talent_connections')
        ->where('id', $connection)
        ->where('talent_user_id', $request->user()->id)
        ->where('status', 'pending')
        ->update([
            'status' => 'rejected',
            'updated_at' => now(),
        ]);

    if (!$updated) {
        return response()->json([
            'success' => false,
            'message' => 'Permintaan tidak ditemukan atau sudah diproses.',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'status' => 'rejected',
        'message' => 'Permintaan koneksi ditolak.',
    ]);
}

    private function formatTalent(User $user, Request $request): array
    {
        $profile = $user->talentProfile;

        $status = DB::table('recruiter_talent_connections')
            ->where('company_user_id', $request->user()->id)
            ->where('talent_user_id', $user->id)
            ->value('status');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'avatar' => $user->avatar,
            'headline' => $profile?->headline,
            'current_position' => $profile?->current_position,
            'location' => $profile?->location,
            'bio' => $profile?->bio,
            'experience_years' => (int) ($profile?->experience_years ?? 0),
            'education' => $profile?->education,
            'university' => $profile?->university,
            'portfolio_url' => $profile?->portfolio_url,
            'interests' => $profile?->interests ?? [],
            'career_goals' => $profile?->career_goals,
            'work_preferences' => $profile?->work_preferences ?? [],
            'skills' => $profile?->skills?->map(fn ($skill) => [
                'id' => $skill->id,
                'name' => $skill->name,
                'level' => $skill->pivot?->level,
            ])->values() ?? [],
            'connection_status' => $status,
        ];
    }
}
