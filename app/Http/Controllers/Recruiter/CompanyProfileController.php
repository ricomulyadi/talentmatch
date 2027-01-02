<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CompanyProfileController extends Controller
{
    private function ownedCompany(Request $request)
    {
        return $request->user()->companies()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['name' => $request->user()->name]
        );
    }

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'company', 403, 'Company account only.');

        $company = $this->ownedCompany($request);

        return response()->json([
            'success' => true,
            'user' => $user->only(['id', 'name', 'email', 'phone', 'role']),
            'company' => $company->only([
                'id', 'name', 'industry', 'location', 'website', 'logo', 'description',
            ]),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'company', 403, 'Company account only.');

        $company = $this->ownedCompany($request);

        $validated = $request->validate([
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $newLogoPath = null;
        if ($request->hasFile('logo')) {
            $newLogoPath = $request->file('logo')->store('company-logos', 'public');
        }

        DB::transaction(function () use ($user, $company, $validated, $newLogoPath) {
            $user->name = $validated['contact_name'];
            $user->email = $validated['email'];
            $user->phone = $validated['phone'] ?? null;
            $user->save();

            $company->fill([
                'name' => $validated['name'],
                'industry' => $validated['industry'] ?? null,
                'location' => $validated['location'] ?? null,
                'website' => $validated['website'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            if ($newLogoPath) {
                $company->logo = $newLogoPath;
            } elseif (!empty($validated['remove_logo'])) {
                $company->logo = null;
            }

            $company->save();
        });

        if (($newLogoPath || !empty($validated['remove_logo'])) && $company->getOriginal('logo')) {
            Storage::disk('public')->delete($company->getOriginal('logo'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Company profile updated successfully.',
            'user' => $user->fresh()->only(['id', 'name', 'email', 'phone', 'role']),
            'company' => $company->fresh()->only([
                'id', 'name', 'industry', 'location', 'website', 'logo', 'description',
            ]),
        ]);
    }
}
