<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OverviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Akun company memiliki data Company melalui relasi companies().
        $company = $user->companies()->first();

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Profil perusahaan belum ditemukan. Lengkapi profil perusahaan terlebih dahulu.',
            ], 404);
        }

        $jobsQuery = $company->jobPostings();

        $activeJobs = (clone $jobsQuery)
            ->where('status', 'open')
            ->count();

        $applicationsQuery = Application::query()
            ->whereHas('jobPosting', function ($query) use ($company) {
                $query->where('company_id', $company->id);
            });

        $totalApplicants = (clone $applicationsQuery)->count();

        $interviews = (clone $applicationsQuery)
            ->where('status', 'interview')
            ->count();

        $matchedCandidates = (clone $applicationsQuery)
            ->where('match_score', '>', 0)
            ->count();

        $recentApplications = (clone $applicationsQuery)
            ->with(['talent:id,name', 'jobPosting:id,title'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function (Application $application) {
                return [
                    'id' => $application->id,
                    'name' => $application->talent?->name ?? 'Talent',
                    'position' => $application->jobPosting?->title ?? 'Job Posting',
                    'created_at' => $application->created_at,
                    'status' => $application->status,
                    'status_label' => match ($application->status) {
                        'pending' => 'New',
                        'reviewed' => 'Reviewing',
                        'interview' => 'Interview',
                        'accepted' => 'Accepted',
                        'rejected' => 'Rejected',
                        default => ucfirst((string) $application->status),
                    },
                    'status_class' => match ($application->status) {
                        'pending' => 'new',
                        'reviewed' => 'reviewing',
                        'interview', 'accepted' => 'shortlisted',
                        'rejected' => 'rejected',
                        default => 'new',
                    },
                ];
            });

        $opportunities = $company->jobPostings()
            ->withCount('applications')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($job) {
                return [
                    'id' => $job->id,
                    'title' => $job->title,
                    'job_type' => ucfirst(str_replace('-', ' ', $job->job_type ?? 'Job')),
                    'applicants' => $job->applications_count,
                    'status' => $job->status,
                    'status_label' => $job->status === 'open' ? 'Active' : 'Closed',
                ];
            });

        return response()->json([
            'success' => true,
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
            ],
            'stats' => [
                'active_jobs' => $activeJobs,
                'total_applicants' => $totalApplicants,
                'interviews' => $interviews,
                'matched_candidates' => $matchedCandidates,
            ],
            'recent_applications' => $recentApplications,
            'opportunities' => $opportunities,
        ]);
    }
}
