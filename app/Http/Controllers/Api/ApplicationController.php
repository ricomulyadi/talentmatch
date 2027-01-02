<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'job_posting_id' => 'required|exists:job_postings,id',
            'user_id'        => 'required|exists:users,id',
            'cover_letter'   => 'nullable|string',
        ]);

        // Hitung persentase kecocokan skill antara talenta dan lowongan
        $jobSkills = JobPosting::find($validated['job_posting_id'])->skills()->pluck('skills.id');
        $talent = User::with('talentProfile.skills')->find($validated['user_id']);
        $talentSkills = $talent->talentProfile?->skills->pluck('id') ?? collect();

        $matchScore = $jobSkills->count() > 0
            ? round(($jobSkills->intersect($talentSkills)->count() / $jobSkills->count()) * 100)
            : 0;

        $application = Application::create([
            'job_posting_id' => $validated['job_posting_id'],
            'user_id'        => $validated['user_id'],
            'cover_letter'   => $validated['cover_letter'] ?? null,
            'match_score'    => $matchScore,
        ]);

        return response()->json($application, 201);
    }
}