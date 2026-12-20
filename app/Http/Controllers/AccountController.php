<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $this->requireOwner($request);
        $accounts = User::where('role', 'staff')->orderBy('full_name')->paginate(20);
        $settings = DB::table('shop_settings')->first();

        return view('owner.settings', compact('accounts', 'settings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        $staff = User::create($data + ['role' => 'staff', 'status' => 'active']);

        if (Schema::hasColumn('users', 'must_set_password')) {
            DB::table('users')->where('user_id', $staff->user_id)->update(['must_set_password' => false]);
        }

        $this->log($request, 'staff_account_created', "Staff account created for {$staff->email}.");

        return back()->with('success', 'Staff account created. The employee can now sign in with the provided password.');
    }

    public function updateStatus(Request $request, int $userId): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $request->validate(['status' => ['required', 'in:active,inactive']]);
        $staff = User::where('role', 'staff')->findOrFail($userId);
        $staff->update(['status' => $data['status']]);
        $this->log($request, 'staff_account_status_updated', "Staff account {$staff->email} set to {$data['status']}.");

        return back()->with('success', 'Staff account status updated.');
    }

    public function updatePassword(Request $request, int $userId): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(12)]]);
        $staff = User::where('role', 'staff')->findOrFail($userId);
        $updates = ['password' => Hash::make($data['password']), 'updated_at' => now()];
        if (Schema::hasColumn('users', 'must_set_password')) {
            $updates['must_set_password'] = false;
        }
        DB::table('users')->where('user_id', $staff->user_id)->update($updates);
        $this->log($request, 'staff_password_reset', "Staff password reset for {$staff->email}.");

        return back()->with('success', 'Staff password reset.');
    }

    public function updateOwnPassword(Request $request): RedirectResponse
    {
        $this->requireOwner($request);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        $request->user()->password = Hash::make($data['password']);
        $request->user()->save();

        return back()->with('success', 'Your password has been updated.');
    }

    private function requireOwner(Request $request): void
    {
        abort_unless($request->user()?->role === 'owner', 403);
    }

    private function log(Request $request, string $action, string $details): void
    {
        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        DB::table('activity_logs')->insert([
            'user_id' => $request->user()->user_id,
            'action' => $action,
            'details' => $details,
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $request->attributes->set('activity_log_recorded', true);
    }
}
