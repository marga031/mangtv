<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtp as PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

class PasswordRecoveryController extends Controller
{
    private const GENERIC_REQUEST_MESSAGE = 'If an account exists for that email, a reset code has been sent.';

    public function requestOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:150']]);
        $email = mb_strtolower(trim($validated['email']));
        $limitKey = 'password-reset-send:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($limitKey, 1)) {
            return response()->json(['message' => 'Please wait before requesting another code.'], 429);
        }        RateLimiter::hit($limitKey, 60);
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->where('status', 'active')->first();
        if (! $user) {
            return response()->json(['message' => self::GENERIC_REQUEST_MESSAGE], 202);
        }        $otp = (string) random_int(100000, 999999);
        PasswordResetOtp::updateOrCreate(['user_id' => $user->user_id], ['email' => $email,                'otp_hash' => Hash::make($otp),                'attempts' => 0,                'expires_at' => now()->addMinutes(10),                'verified_at' => null,                'reset_expires_at' => null,                'consumed_at' => null]);
        try {
            Mail::to($user->email)->send(new PasswordResetOtpMail($otp));
        } catch (Throwable $exception) {
            PasswordResetOtp::where('user_id', $user->user_id)->delete();
            Log::error('Password reset email delivery failed.', ['user_id' => $user->user_id,                'exception' => $exception::class]);
        }

        return response()->json(['message' => self::GENERIC_REQUEST_MESSAGE], 202);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:150'],            'otp' => ['required', 'digits:6']]);
        $email = mb_strtolower(trim($validated['email']));
        $verifyKey = 'password-reset-verify:'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($verifyKey, 10)) {
            return response()->json(['message' => 'Too many code attempts. Request a new code and try again.'], 429);
        }        RateLimiter::hit($verifyKey, 600);
        $verifiedUserId = DB::transaction(function () use ($email, $validated): ?int {
            $reset = PasswordResetOtp::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if (! $reset || $reset->verified_at || $reset->consumed_at || ! $reset->expires_at || $reset->expires_at->isPast() || $reset->attempts >= 5 || ! $reset->otp_hash) {
                return null;
            }            if (! Hash::check($validated['otp'], $reset->otp_hash)) {
                $reset->attempts++;
                if ($reset->attempts >= 5) {
                    $reset->otp_hash = null;
                }                $reset->save();

                return null;
            }            $reset->otp_hash = null;
            $reset->verified_at = now();
            $reset->reset_expires_at = now()->addMinutes(10);
            $reset->save();

            return (int) $reset->user_id;
        });
        if (! $verifiedUserId) {
            return response()->json(['message' => 'That code is invalid or expired. Request a new code and try again.'], 422);
        }        $request->session()->put('password_reset_user_id', $verifiedUserId);

        return response()->json(['message' => 'Code verified. You can now choose a new password.']);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $userId = $request->session()->get('password_reset_user_id');
        if (! $userId) {
            return response()->json(['message' => 'Verify your email code before changing the password.'], 403);
        }        $validated = $request->validate(['password' => ['required', 'confirmed', Password::min(8)]]);
        $updated = DB::transaction(function () use ($userId, $validated): bool {
            $reset = PasswordResetOtp::query()->where('user_id', $userId)->lockForUpdate()->first();
            if (! $reset || ! $reset->verified_at || $reset->consumed_at || ! $reset->reset_expires_at || $reset->reset_expires_at->isPast()) {
                return false;
            }            $user = User::query()->whereKey($userId)->lockForUpdate()->first();
            if (! $user) {
                return false;
            }            $user->password = Hash::make($validated['password']);
            $user->setRememberToken(Str::random(60));
            $user->save();
            $reset->consumed_at = now();
            $reset->save();

            return true;
        });
        if (! $updated) {
            $request->session()->forget('password_reset_user_id');

            return response()->json(['message' => 'Password reset authorization expired. Request a new code.'], 403);
        }        $request->session()->forget('password_reset_user_id');
        $request->session()->regenerate();

        return response()->json(['message' => 'Your password has been updated. You can now log in.',            'redirect' => route('login')]);
    }
}
