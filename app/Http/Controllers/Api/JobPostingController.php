<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use Illuminate\Http\Request;

class JobPostingController extends Controller
{
    // Ambil semua lowongan beserta perusahaan & skill
    public function index(Request $request)
    {
        $query = JobPosting::with(['company', 'skills'])->where('status', 'open');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        return response()->json($query->latest()->get());
    }

    // Simpan lowongan baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id'  => 'required|exists:companies,id',
            'title'       => 'required|string|max:255',
            'description' => 'required|string',
            'location'    => 'required|string|max:255',
            'job_type'    => 'required|in:full-time,part-time,contract,internship,freelance',
            'work_mode'   => 'required|in:onsite,remote,hybrid',
            'salary_min'  => 'nullable|integer',
            'salary_max'  => 'nullable|integer',
            'skill_ids'   => 'array',
        ]);

        $job = JobPosting::create($validated);

        if (!empty($validated['skill_ids'])) {
            $job->skills()->sync($validated['skill_ids']);
        }

        return response()->json($job->load(['company', 'skills']), 201);
    }

    // Detail 1 lowongan
    public function show(JobPosting $jobPosting)
    {
        return response()->json($jobPosting->load(['company', 'skills']));
    }
}