<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'alpha_dash',
                'unique:users,username',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['talent', 'company', 'admin'])],

            // Company profile
            'company_name' => [
                Rule::requiredIf($request->input('role') === 'company'),
                'nullable',
                'string',
                'max:255',
            ],
            'industry' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string'],
        ], [
            'username.unique' => 'Username sudah digunakan. Pilih username lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'email.unique' => 'Email ini sudah terdaftar. Gunakan email lain atau langsung login.',
            'password.min' => 'Password minimal harus 8 karakter.',
            'role.in' => 'Peran akun tidak valid.',
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'website.url' => 'Format website tidak valid. Contoh: https://example.com',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ]);

            if ($user->role === 'company') {
                Company::create([
                    'user_id' => $user->id,
                    'name' => $validated['company_name'],
                    'industry' => $validated['industry'] ?? null,
                    'location' => $validated['location'] ?? null,
                    'website' => $validated['website'] ?? null,
                    'description' => $validated['description'] ?? null,
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Akun berhasil dibuat!',
            'user' => $user,
            'redirect' => $this->redirectByRole($user->role),
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            $request->session()->regenerate();

            $user = Auth::user();

            $redirectUrl = $this->redirectByRole($user->role);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Login berhasil',
                    'user' => $user,
                    'redirect' => $redirectUrl,
                ]);
            }

            return redirect($redirectUrl);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectByRole(?string $role): string
    {
        return match ($role) {
            'talent' => route('talent.dashboard'),
            'company' => route('recruiter.dashboard'),
            'admin' => route('admin.dashboard'),
            default => route('login'),
        };
    }
}
