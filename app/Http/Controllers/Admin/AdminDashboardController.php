<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminDashboardController extends Controller
{
    public function overview(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'stats' => [
                'users' => User::count(),
                'talents' => User::where('role', 'talent')->count(),
                'recruiters' => User::where('role', 'company')->count(),
                'companies' => Company::count(),
                'jobs' => JobPosting::count(),
                'active_jobs' => JobPosting::where('status', 'open')->count(),
                'applications' => Application::count(),
                'interviews' => Application::where('status', 'interview')->count(),
            ],
            'recent_users' => User::query()
                ->select('id', 'name', 'username', 'email', 'role', 'created_at')
                ->latest()
                ->limit(6)
                ->get(),
            'recent_jobs' => JobPosting::with('company:id,name')
                ->latest()
                ->limit(6)
                ->get(['id', 'company_id', 'title', 'location', 'status', 'created_at']),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $query = User::query()->select('id', 'name', 'username', 'email', 'role', 'created_at');

        if ($request->filled('search')) {
            $term = trim($request->string('search')->toString());
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%");
            });
        }

        if ($request->filled('role') && in_array($request->role, ['talent', 'company', 'admin'], true)) {
            $query->where('role', $request->role);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(12),
        ]);
    }

    public function companies(Request $request): JsonResponse
    {
        $query = Company::with('owner:id,name,email')
            ->withCount('jobPostings');

        if ($request->filled('search')) {
            $term = trim($request->string('search')->toString());
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('industry', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%");
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(12),
        ]);
    }

    public function jobs(Request $request): JsonResponse
    {
        $query = JobPosting::with('company:id,name')
            ->withCount('applications');

        if ($request->filled('search')) {
            $term = trim($request->string('search')->toString());
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%")
                    ->orWhereHas('company', fn ($company) => $company->where('name', 'like', "%{$term}%"));
            });
        }

        if ($request->filled('status') && in_array($request->status, ['open', 'closed'], true)) {
            $query->where('status', $request->status);
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(12),
        ]);
    }

    public function updateJobStatus(Request $request, JobPosting $job): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'closed'])],
        ]);

        $job->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Job status updated.',
            'job' => $job->only(['id', 'title', 'status']),
        ]);
    }

    public function applications(Request $request): JsonResponse
    {
        $query = Application::with([
            'talent:id,name,email',
            'jobPosting:id,company_id,title',
            'jobPosting.company:id,name',
        ]);

        if ($request->filled('search')) {
            $term = trim($request->string('search')->toString());
            $query->where(function ($q) use ($term) {
                $q->whereHas('talent', fn ($talent) => $talent->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('jobPosting', fn ($job) => $job->where('title', 'like', "%{$term}%"));
            });
        }

        if ($request->filled('status')) {
            $allowed = ['pending', 'reviewed', 'interview', 'accepted', 'rejected'];
            if (in_array($request->status, $allowed, true)) {
                $query->where('status', $request->status);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $query->latest()->paginate(12),
        ]);
    }
}
