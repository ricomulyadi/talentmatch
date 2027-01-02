<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TalentProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'talent', 403, 'Fitur ini hanya tersedia untuk akun Talent.');

        $profile = $user->talentProfile()->firstOrCreate([
            'user_id' => $user->id,
        ]);

        $profile->load('skills');

        return response()->json($this->profilePayload($user, $profile));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'talent', 403, 'Fitur ini hanya tersedia untuk akun Talent.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash', 'unique:users,username,' . $user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'location' => ['nullable', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'string', 'max:255'],
            'university' => ['nullable', 'string', 'max:255'],
            'current_position' => ['nullable', 'string', 'max:255'],
            'interests' => ['nullable', 'array', 'max:20'],
            'interests.*' => ['required', 'string', 'max:100'],
            'career_goals' => ['nullable', 'string', 'max:2000'],
            'work_preferences' => ['nullable', 'array', 'max:10'],
            'work_preferences.*' => ['required', 'string', 'max:100'],
            'skills' => ['nullable', 'array', 'max:30'],
            'skills.*' => ['required', 'string', 'min:1', 'max:80', 'distinct:ignore_case'],
        ], [
            'username.unique' => 'Username sudah digunakan oleh pengguna lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
        ]);

        $profile = DB::transaction(function () use ($user, $validated) {
            $user->name = $validated['name'];
            $user->username = $validated['username'];
            $user->email = $validated['email'];
            $user->save();

            $profile = $user->talentProfile()->firstOrCreate([
                'user_id' => $user->id,
            ]);

           $profile->fill([
                'location' => $validated['location'] ?? null,
                'headline' => $validated['headline'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'education' => $validated['education'] ?? null,
                'university' => $validated['university'] ?? null,
                'current_position' => $validated['current_position'] ?? null,
                'interests' => $validated['interests'] ?? [],
                'career_goals' => $validated['career_goals'] ?? null,
                'work_preferences' => $validated['work_preferences'] ?? [],
            ]);
            $profile->save();

            $skillIds = collect($validated['skills'] ?? [])
                ->map(fn ($name) => trim($name))
                ->filter()
                ->unique(fn ($name) => mb_strtolower($name))
                ->map(fn ($name) => Skill::firstOrCreate(['name' => $name])->id)
                ->values()
                ->all();

            $profile->skills()->sync($skillIds);

            return $profile->load('skills');
        });

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            ...$this->profilePayload($user->fresh(), $profile),
        ]);
    }

    private function profilePayload($user, $profile): array
    {
        return [
            'user' => $user->only([
                'id', 'name', 'username', 'email', 'avatar', 'role',
            ]),
            'profile' => [
                'location' => $profile->location,
                'headline' => $profile->headline,
                'bio' => $profile->bio,
                'education' => $profile->education,
                'university' => $profile->university,
                'current_position' => $profile->current_position,
                'experience_years' => $profile->experience_years,
                'portfolio_url' => $profile->portfolio_url,
                'resume_path' => $profile->resume_path,
                'expected_salary' => $profile->expected_salary,
                'interests' => $profile->interests ?? [],
                'career_goals' => $profile->career_goals,
                'work_preferences' => $profile->work_preferences ?? [],
            ],
            'skills' => $profile->skills->pluck('name')->values(),
        ];
    }
}
