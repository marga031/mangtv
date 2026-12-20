<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffInvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = $this->invitation($token);

        return view('auth.staff-setup', [
            'token' => $token,
            'invitation' => $invitation,
        ]);
    }

    public function complete(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        DB::transaction(function () use ($token, $data): void {
            $invitation = $this->invitation($token, true);
            $userQuery = DB::table('users')->where('user_id', $invitation->user_id);
            $user = $userQuery->lockForUpdate()->first();
            abort_unless($user && $user->role === 'staff', 404);

            $updates = [
                'password' => Hash::make($data['password']),
                'status' => 'active',
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('users', 'must_set_password')) {
                $updates['must_set_password'] = false;
            }

            $userQuery->update($updates);
            DB::table('staff_invitations')
                ->where('invitation_id', $invitation->invitation_id)
                ->update(['used_at' => now(), 'updated_at' => now()]);
        });

        return redirect()->route('login')->with('status', 'Your staff account is ready. You can now sign in.');
    }

    private function invitation(string $token, bool $lock = false): object
    {
        $query = DB::table('staff_invitations')
            ->join('users', 'users.user_id', '=', 'staff_invitations.user_id')
            ->where('staff_invitations.token_hash', hash('sha256', $token))
            ->whereNull('staff_invitations.used_at')
            ->where('staff_invitations.expires_at', '>=', now())
            ->select('staff_invitations.*', 'users.full_name', 'users.email');

        if ($lock) {
            $query->lockForUpdate();
        }

        $invitation = $query->first();
        abort_unless($invitation, 404, 'This staff setup link is invalid or has expired.');

        return $invitation;
    }
}
