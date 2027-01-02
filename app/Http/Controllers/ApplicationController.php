<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobPosting;
use App\Notifications\TalentMatchNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    /**
     * GET /talent/opportunities
     */
    public function opportunities()
    {
        $jobs = JobPosting::with([
            'company:id,name,logo,location',
            'skills:id,name',
        ])
        ->where('status', 'open')
        ->where(function ($query) {
            $query->whereNull('deadline')
                ->orWhereDate('deadline', '>=', today());
        })
        ->latest()
        ->get();

        return response()->json([
            'success' => true,
            'data' => $jobs,
        ]);
    }

    /**
     * POST /talent/jobs/{job}/apply
     */
    public function apply(Request $request, int $job)
    {
        $posting = JobPosting::where('status', 'open')
            ->where(function ($query) {
                $query->whereNull('deadline')
                    ->orWhereDate('deadline', '>=', today());
            })
            ->findOrFail($job);

        $alreadyApplied = Application::where('job_posting_id', $posting->id)
            ->where('user_id', auth()->id())
            ->exists();

        if ($alreadyApplied) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu sudah mengirim lamaran untuk lowongan ini.',
            ], 409);
        }

        $validated = $request->validate([
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'resume' => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx',
                'max:5120',
            ],
        ]);

        $resumePath = null;

        if ($request->hasFile('resume')) {
            $resumePath = $request->file('resume')
                ->store('resumes', 'public');
        }

        $application = Application::create([
            'job_posting_id' => $posting->id,
            'user_id' => auth()->id(),
            'cover_letter' => $validated['cover_letter'] ?? null,
            'resume_path' => $resumePath,
            'status' => 'pending',
        ]);

        // NOTIFICATION: New application for Company
        $posting->loadMissing('company.owner');

        if ($posting->company && $posting->company->owner) {
            $posting->company->owner->notify(
                new TalentMatchNotification(
                    title: 'New Job Application',
                    message: auth()->user()->name .
                        ' applied for ' . $posting->title . '.',
                    type: 'application',
                    icon: 'file-user',
                    actionUrl: url('/recruiter/applications')
                )
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Lamaran berhasil dikirim.',
            'data' => $application->load('jobPosting.company'),
        ], 201);
    }

    /**
     * GET /talent/applications
     */
    public function myApplications()
    {
        $applications = Application::with([
            'jobPosting.company',
        ])
        ->where('user_id', auth()->id())
        ->latest()
        ->get();

        return response()->json([
            'success' => true,
            'data' => $applications,
        ]);
    }

    /**
     * GET /recruiter/applications
     */
    public function companyApplications()
    {
        $company = Company::where('user_id', auth()->id())
            ->firstOrFail();

        $applications = Application::with([
            'talent:id,name,email,phone,avatar',
            'jobPosting:id,company_id,title',
        ])
        ->whereHas('jobPosting', function ($query) use ($company) {
            $query->where('company_id', $company->id);
        })
        ->latest()
        ->get();

        return response()->json([
            'success' => true,
            'data' => $applications,
        ]);
    }

    /**
     * PATCH /recruiter/applications/{application}/status
     */
    public function updateStatus(Request $request, int $application)
    {
        $company = Company::where('user_id', auth()->id())
            ->firstOrFail();

        $applicationData = Application::whereHas(
            'jobPosting',
            function ($query) use ($company) {
                $query->where('company_id', $company->id);
            }
        )->findOrFail($application);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'pending',
                    'reviewed',
                    'interview',
                    'accepted',
                    'rejected',
                ]),
            ],
        ]);

        $oldStatus = $applicationData->status;
        $newStatus = $validated['status'];

        $applicationData->update([
            'status' => $newStatus,
        ]);

        // Only notify when the status actually changes.
        if ($oldStatus !== $newStatus) {
            $statusMessages = [
                'pending' => 'Your application is waiting for review.',
                'reviewed' => 'Your application is currently being reviewed.',
                'interview' => 'Congratulations! You have been invited to an interview.',
                'accepted' => 'Congratulations! Your application has been accepted.',
                'rejected' => 'Your application status has been updated.',
            ];

            $statusTitles = [
                'pending' => 'Application Pending',
                'reviewed' => 'Application Under Review',
                'interview' => 'Interview Invitation',
                'accepted' => 'Application Accepted',
                'rejected' => 'Application Update',
            ];

            $applicationData->loadMissing('talent', 'jobPosting');

            if ($applicationData->talent) {
                $applicationData->talent->notify(
                    new TalentMatchNotification(
                        title: $statusTitles[$newStatus],
                        message: ($applicationData->jobPosting?->title ?? 'Your application')
                            . ': ' . $statusMessages[$newStatus],
                        type: 'application_status',
                        icon: 'clipboard-check',
                        actionUrl: url('/talent/applications')
                    )
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Status lamaran berhasil diperbarui.',
            'data' => $applicationData,
        ]);
    }

    /**
     * GET /talent/applications/{application}/resume
     */
    public function downloadTalentResume(int $application)
    {
        $applicationData = Application::where('user_id', auth()->id())
            ->findOrFail($application);

        return $this->downloadResumeFile($applicationData);
    }

    /**
     * GET /recruiter/applications/{application}/resume
     */
    public function downloadCompanyResume(int $application)
    {
        $company = Company::where('user_id', auth()->id())
            ->firstOrFail();

        $applicationData = Application::whereHas(
            'jobPosting',
            function ($query) use ($company) {
                $query->where('company_id', $company->id);
            }
        )->findOrFail($application);

        return $this->downloadResumeFile($applicationData);
    }

    /**
     * Download CV.
     */
    private function downloadResumeFile(Application $application)
    {
        $path = $application->resume_path;

        if (!$path || !Storage::disk('public')->exists($path)) {
            abort(404, 'File CV tidak ditemukan.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!in_array($extension, ['pdf', 'doc', 'docx'])) {
            abort(404, 'Format CV tidak valid.');
        }

        return Storage::disk('public')->download(
            $path,
            'CV-TalentMatch-' . $application->id . '.' . $extension
        );
    }
}
