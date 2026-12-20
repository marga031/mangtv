@if (session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif

<section class="content-card mb-4">
    <div class="section-header">
        <div>
            <h5>Staff accounts</h5>
            <small>Create staff sign-in details and manage account access.</small>
        </div>
        <button
            class="btn btn-primary"
            type="button"
            data-swal-form-target="#create-staff-form"
            data-swal-title="Create a staff account"
            data-swal-confirm-button="Create account"
        >
            Add staff account
        </button>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th>Account actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr>
                        <td>{{ $account->full_name }}</td>
                        <td>{{ $account->email }}</td>
                        <td>{{ $account->phone ?? '-' }}</td>
                        <td>{{ $account->created_at?->format('M j, Y') ?? '-' }}</td>
                        <td>
                            <span class="status status-{{ $account->status === 'active' ? 'active' : 'inactive' }}">
                                {{ $account->must_set_password ? 'Pending setup' : ucfirst($account->status) }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <form
                                    method="POST"
                                    action="{{ route('owner.team.status', $account->user_id) }}"
                                    data-swal-confirm="{{ $account->status === 'active' ? 'Deactivate this staff account? The employee will lose access until it is reactivated.' : 'Reactivate this staff account and restore the employee access?' }}"
                                    data-swal-confirm-button="{{ $account->status === 'active' ? 'Deactivate' : 'Reactivate' }}"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $account->status === 'active' ? 'inactive' : 'active' }}" />
                                    <button type="submit" class="btn btn-sm {{ $account->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        {{ $account->status === 'active' ? 'Deactivate' : 'Reactivate' }}
                                    </button>
                                </form>
                                <button
                                    class="btn btn-sm btn-outline-primary"
                                    type="button"
                                    data-swal-form-target="#reset-staff-password-{{ $account->user_id }}"
                                    data-swal-title="Reset password for {{ $account->full_name }}"
                                    data-swal-confirm-button="Save password"
                                >
                                    Reset password
                                </button>
                            </div>
                            <template id="reset-staff-password-{{ $account->user_id }}">
                                <form method="POST" action="{{ route('owner.team.password', $account->user_id) }}" class="text-start">
                                    @csrf
                                    @method('PATCH')
                                    <label class="form-label" for="staff-password-{{ $account->user_id }}">New password</label>
                                    <input class="form-control mb-3" id="staff-password-{{ $account->user_id }}" type="password" name="password" minlength="12" autocomplete="new-password" required />
                                    <label class="form-label" for="staff-password-confirm-{{ $account->user_id }}">Confirm password</label>
                                    <input class="form-control" id="staff-password-confirm-{{ $account->user_id }}" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required />
                                </form>
                            </template>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4">No staff accounts yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $accounts->links() }}
</section>

<section class="content-card mb-4">
    <div class="section-header">
        <div>
            <h5>Owner password</h5>
            <small>Change your sign-in password.</small>
        </div>
        <button
            class="btn btn-outline-primary"
            type="button"
            data-swal-form-target="#owner-password-form"
            data-swal-title="Update owner password"
            data-swal-confirm-button="Update password"
        >
            Change password
        </button>
    </div>
</section>

<template id="owner-password-form">
    <form method="POST" action="{{ route('owner.account.password') }}" class="text-start">
        @csrf
        @method('PATCH')
        <label class="form-label" for="owner-current-password">Current password</label>
        <input class="form-control mb-3" id="owner-current-password" type="password" name="current_password" autocomplete="current-password" required />
        <label class="form-label" for="owner-new-password">New password</label>
        <input class="form-control mb-3" id="owner-new-password" type="password" name="password" minlength="12" autocomplete="new-password" required />
        <label class="form-label" for="owner-confirm-password">Confirm new password</label>
        <input class="form-control" id="owner-confirm-password" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required />
    </form>
</template>

<template id="create-staff-form">
    <form method="POST" action="{{ route('owner.team.store') }}" class="text-start">
        @csrf
        <label class="form-label" for="new-staff-name">Full name</label>
        <input class="form-control mb-3" id="new-staff-name" name="full_name" maxlength="100" value="{{ old('full_name') }}" required />
        <label class="form-label" for="new-staff-email">Email</label>
        <input class="form-control mb-3" id="new-staff-email" type="email" name="email" maxlength="150" value="{{ old('email') }}" required />
        <label class="form-label" for="new-staff-phone">Phone</label>
        <input class="form-control" id="new-staff-phone" name="phone" maxlength="30" value="{{ old('phone') }}" />
        <label class="form-label mt-3" for="new-staff-password">Password</label>
        <input class="form-control mb-3" id="new-staff-password" type="password" name="password" minlength="12" autocomplete="new-password" required />
        <label class="form-label" for="new-staff-password-confirmation">Confirm password</label>
        <input class="form-control" id="new-staff-password-confirmation" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required />
    </form>
</template>
