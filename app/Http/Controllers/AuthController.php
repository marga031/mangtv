<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.login', $this->landingHours() + ['showRegister' => true]);
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }

        return view('auth.login', $this->landingHours());
    }

    private function landingHours(): array
    {
        $settings = Schema::hasTable('shop_settings')
            ? DB::table('shop_settings')->first()
            : null;
        $hours = json_decode($settings->operating_hours ?? '{}', true) ?: [];
        $today = now('Asia/Manila');
        $day = strtolower($today->format('l'));

        return [
            'shopSettings' => $settings,
            'todayName' => $today->format('l'),
            'todayHours' => trim((string) ($hours[$day] ?? '')) ?: 'Hours not set',
        ];
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $credentials['email'])
            ->where('status', 'active')
            ->first();
        $storedPassword = $user
            ? DB::table('users')->where('user_id', $user->user_id)->value('password')
            : null;
        $passwordInfo = $storedPassword !== null ? password_get_info($storedPassword) : [];
        $isLegacyPlainText = ($passwordInfo['algoName'] ?? 'unknown') === 'unknown';
        if (! $user) {
            $passwordMatches = false;
        } elseif ($isLegacyPlainText) {
            $passwordMatches = hash_equals((string) $storedPassword, $credentials['password']);
        } else {
            try {
                $passwordMatches = Hash::check($credentials['password'], $storedPassword);
            } catch (\RuntimeException) {
                $passwordMatches = false;
            }
        }

        if (! $passwordMatches) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'These credentials do not match an active account.',
                    'errors' => [
                        'email' => ['These credentials do not match an active account.'],
                    ],
                ], 422);
            }

            return back()
                ->withErrors(['email' => 'These credentials do not match an active account.'])
                ->onlyInput('email');
        }

        if ($isLegacyPlainText) {
            DB::table('users')
                ->where('user_id', $user->user_id)
                ->update(['password' => Hash::make($credentials['password'])]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        if ($request->expectsJson()) {
            return response()->json(['redirect' => $this->dashboardUrl($request->user()->role)]);
        }

        return $this->redirectByRole($request->user()->role);
    }

    public function register(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email', 'unique:customers,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $customer = Customer::create([
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'],
            ]);

            return User::create([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'role' => 'customer',
                'status' => 'active',
                'customer_id' => $customer->customer_id,
            ]);
        });
        Auth::login($user);
        $request->session()->regenerate();
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your account has been created. Welcome!',
                'redirect' => route('customer.dashboard'),
            ], 201);
        }

        return redirect()->route('customer.dashboard')->with('status', 'Your account has been created. Welcome!');
    }

    public function dashboard(Request $request): RedirectResponse
    {
        return $this->redirectByRole($request->user()->role);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function redirectByRole(string $role): RedirectResponse
    {
        return match ($role) {
            'customer' => redirect()->route('customer.dashboard'),
            'owner' => redirect()->route('owner.dashboard'),
            'staff' => redirect()->route('staff.dashboard'),
            default => abort(403, 'This account role is not supported.'),
        };
    }

    private function dashboardUrl(string $role): string
    {
        return match ($role) {
            'customer' => route('customer.dashboard'),
            'owner' => route('owner.dashboard'),
            'staff' => route('staff.dashboard'),
            default => abort(403, 'This account role is not supported.'),
        };
    }
}
