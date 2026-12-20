<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class RegistrationController extends Controller
{
    public function register(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email', 'unique:customers,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Please accept the Terms and Conditions, including the personal information consent, to create your account.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $customer = Customer::create([
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
            ]);
            $user = User::create([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => 'customer',
                'status' => 'active',
                'customer_id' => $customer->customer_id,
            ]);

            if (Schema::hasColumn('users', 'terms_accepted_at')) {
                DB::table('users')->where('user_id', $user->user_id)->update(['terms_accepted_at' => now()]);
            }
            if (Schema::hasColumn('users', 'privacy_consent_at')) {
                DB::table('users')->where('user_id', $user->user_id)->update(['privacy_consent_at' => now()]);
            }

            return $user;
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
}
