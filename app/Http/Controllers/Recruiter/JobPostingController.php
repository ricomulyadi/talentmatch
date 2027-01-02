<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobPostingController extends Controller
{
    /**
     * Ambil perusahaan milik user yang sedang login.
     */
    private function getCompany(): Company
    {
        return Company::where('user_id', auth()->id())->firstOrFail();
    }

    /**
     * Pastikan lowongan milik perusahaan yang sedang login.
     */
    private function getOwnedJob(int $id): JobPosting
    {
        return JobPosting::where('company_id', $this->getCompany()->id)
            ->with(['skills'])
            ->withCount('applications')
            ->findOrFail($id);
    }

    /**
     * GET /recruiter/jobs
     */
    public function index()
    {
        $company = $this->getCompany();

        $jobs = JobPosting::where('company_id', $company->id)
            ->with('skills')
            ->withCount('applications')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $jobs,
        ]);
    }

    /**
     * POST /recruiter/jobs
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'job_type' => [
                'required',
                Rule::in([
                    'full-time',
                    'part-time',
                    'contract',
                    'internship',
                    'freelance',
                ]),
            ],
            'work_mode' => [
                'required',
                Rule::in(['onsite', 'remote', 'hybrid']),
            ],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => [
                'nullable',
                'integer',
                'min:0',
                'gte:salary_min',
            ],
            'deadline' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'min_experience_years' => [
                'nullable',
                'integer',
                'min:0',
                'max:50',
            ],
            'skills' => ['nullable', 'array'],
            'skills.*' => [
                'required',
                'integer',
                'distinct',
                'exists:skills,id',
            ],
            'custom_skills' => ['nullable', 'array', 'max:30'],
            'custom_skills.*' => ['required', 'string', 'max:100'],
        ]);

        $company = $this->getCompany();

        $job = $company->jobPostings()->create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'requirements' => $validated['requirements'] ?? null,
            'location' => $validated['location'],
            'job_type' => $validated['job_type'],
            'work_mode' => $validated['work_mode'],
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'min_experience_years' =>
                $validated['min_experience_years'] ?? 0,
            'status' => 'open',
            'custom_skills' => $validated['custom_skills'] ?? [],
        ]);

        $job->skills()->sync($validated['skills'] ?? []);

        return response()->json([
            'success' => true,
            'message' => 'Job posting created successfully.',
            'data' => $job->load('skills'),
        ], 201);
    }

    /**
     * GET /recruiter/jobs/{job}
     */
    public function show(int $job)
    {
        $posting = $this->getOwnedJob($job);

        return response()->json([
            'success' => true,
            'data' => $posting,
        ]);
    }

    /**
     * PUT /recruiter/jobs/{job}
     */
    public function update(Request $request, int $job)
    {
        $posting = $this->getOwnedJob($job);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'job_type' => [
                'required',
                Rule::in([
                    'full-time',
                    'part-time',
                    'contract',
                    'internship',
                    'freelance',
                ]),
            ],
            'work_mode' => [
                'required',
                Rule::in(['onsite', 'remote', 'hybrid']),
            ],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => [
                'nullable',
                'integer',
                'min:0',
                'gte:salary_min',
            ],
            'deadline' => ['nullable', 'date'],
            'min_experience_years' => [
                'nullable',
                'integer',
                'min:0',
                'max:50',
            ],
            'skills' => ['nullable', 'array'],
            'skills.*' => [
                'required',
                'integer',
                'distinct',
                'exists:skills,id',
            ],
            'custom_skills' => ['nullable', 'array', 'max:30'],
            'custom_skills.*' => [
                'required',
                'string',
                'max:100',
            ],
        ]);

        $posting->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'requirements' => $validated['requirements'] ?? null,
            'location' => $validated['location'],
            'job_type' => $validated['job_type'],
            'work_mode' => $validated['work_mode'],
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'deadline' => $validated['deadline'] ?? null,
            'min_experience_years' =>
                $validated['min_experience_years'] ?? 0,
            'custom_skills' => $validated['custom_skills'] ?? [],
        ]);

        $posting->skills()->sync($validated['skills'] ?? []);

        return response()->json([
            'success' => true,
            'message' => 'Job posting updated successfully.',
            'data' => $posting->load('skills'),
        ]);
    }

    /**
     * DELETE /recruiter/jobs/{job}
     */
    public function destroy(int $job)
    {
        $posting = $this->getOwnedJob($job);

        $posting->delete();

        return response()->json([
            'success' => true,
            'message' => 'Job posting deleted successfully.',
        ]);
    }
    public function storeSkill(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $name = trim($validated['name']);

        $skill = \App\Models\Skill::firstOrCreate([
            'name' => $name,
        ]);

        return response()->json([
            'success' => true,
            'message' => $skill->wasRecentlyCreated
                ? 'Skill berhasil ditambahkan.'
                : 'Skill sudah tersedia.',
            'data' => $skill,
        ], $skill->wasRecentlyCreated ? 201 : 200);
    }
    public function availableSkills()
    {
        return response()->json([
            'success' => true,
            'data' => \App\Models\Skill::orderBy('name')->get([
                'id',
                'name',
            ]),
        ]);
    }
    /**
     * PATCH /recruiter/jobs/{job}/status
     */
    public function updateStatus(Request $request, int $job)
    {
        $posting = $this->getOwnedJob($job);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['open', 'closed']),
            ],
        ]);

        $posting->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job status updated successfully.',
            'data' => $posting,
        ]);
    }
}

