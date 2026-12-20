<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class LoginController extends Controller
{
    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $query = User::query()
            ->where('email', $credentials['email'])
            ->where('status', 'active');

        if (Schema::hasColumn('users', 'must_set_password')) {
            $query->where(function ($builder): void {
                $builder->whereNull('must_set_password')->orWhere('must_set_password', false);
            });
        }

        $user = $query->first();
        $storedPassword = $user
            ? DB::table('users')->where('user_id', $user->user_id)->value('password')
            : null;
        $passwordInfo = $storedPassword !== null ? password_get_info($storedPassword) : [];
        $legacy = ($passwordInfo['algoName'] ?? 'unknown') === 'unknown';
        $matches = false;

        if ($user && $legacy) {
            $matches = hash_equals((string) $storedPassword, $credentials['password']);
        } elseif ($user) {
            try {
                $matches = Hash::check($credentials['password'], $storedPassword);
            } catch (\RuntimeException) {
                $matches = false;
            }
        }

        if (! $matches) {
            $message = 'These credentials do not match an active account.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => ['email' => [$message]]], 422);
            }

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        if ($legacy) {
            DB::table('users')->where('user_id', $user->user_id)->update(['password' => Hash::make($credentials['password'])]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $redirect = match ($user->role) {
            'customer' => route('customer.dashboard'),
            'owner' => route('owner.dashboard'),
            'staff' => route('staff.dashboard'),
            default => abort(403, 'This account role is not supported.'),
        };

        if ($request->expectsJson()) {
            return response()->json(['redirect' => $redirect]);
        }

        return redirect()->to($redirect);
    }
}
