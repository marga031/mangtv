@extends ('layouts.ownerstaff')

@section ('title', 'Staff Accounts')
@section ('page_title', 'Staff Accounts')

@section ('content')
    @if (session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif
    <section class="content-card mb-4">
        <div class="section-header">
            <div>
                <h5>Change your owner password</h5>
                <small
                    >Use a unique password with at least 12 characters.</small
                >
            </div>
        </div>
        <form
            method="POST"
            action="{{ route('owner.account.password') }}"
            class="row g-3"
        >
            @csrf
            @method ('PATCH')
            <div class="col-md-4">
                <label class="form-label">Current password</label
                ><input
                    class="form-control"
                    type="password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">New password</label
                ><input
                    class="form-control"
                    type="password"
                    name="password"
                    minlength="12"
                    autocomplete="new-password"
                    required
                />
            </div>
            <div class="col-md-4">
                <label class="form-label">Confirm new password</label
                ><input
                    class="form-control"
                    type="password"
                    name="password_confirmation"
                    minlength="12"
                    autocomplete="new-password"
                    required
                />
            </div>
            <div class="col-12">
                <button class="btn btn-outline-primary">
                    Update owner password
                </button>
            </div>
        </form>
    </section>
    <section class="content-card mb-4">
        <div class="section-header">
            <div>
                <h5>Create a staff account</h5>
                <small
                    >Employees receive a one-time secure password setup link by
                    email.</small
                >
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
    </section>
    <section class="content-card">
        <div class="section-header">
            <div>
                <h5>Staff access</h5>
                <small
                    >{{ $accounts->total() }} staff accounts. Inactive accounts
                    cannot sign in.</small
                >
            </div>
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
                            <td>
                                {{ $account->created_at?->format('M j, Y') ?? '-' }}
                            </td>
                            <td>
                                <span
                                    class="status status-{{ $account->status === 'active' ? 'active' : 'inactive' }}"
                                    >{{ $account->must_set_password ? 'Pending setup' : ucfirst($account->status) }}</span
                                >
                            </td>
                            <td>
                                <form
                                    method="POST"
                                    action="{{ route('owner.team.status', $account->user_id) }}"
                                    class="mb-2"
                                    data-swal-confirm="{{ $account->status === 'active' ? 'Deactivate this staff account? The employee will lose access until it is reactivated.' : 'Reactivate this staff account and restore the employee access?' }}"
                                    data-swal-confirm-button="{{ $account->status === 'active' ? 'Deactivate' : 'Reactivate' }}"
                                >
                                    @csrf
                                    @method ('PATCH')
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="{{ $account->status === 'active' ? 'inactive' : 'active' }}"
                                    /><button
                                        type="submit"
                                        class="btn btn-sm {{ $account->status === 'active' ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                    >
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
                                <template
                                    id="reset-staff-password-{{ $account->user_id }}"
                                    ><form
                                        method="POST"
                                        action="{{ route('owner.team.password', $account->user_id) }}"
                                        class="text-start"
                                        data-swal-confirm="Reset this staff member's password? They will need to use the new password to sign in."
                                        data-swal-confirm-button="Confirm password reset"
                                    >
                                        @csrf
                                        @method ('PATCH')
                                        <label
                                            class="form-label"
                                            for="staff-password-{{ $account->user_id }}"
                                            >New password</label
                                        ><input
                                            class="form-control mb-3"
                                            id="staff-password-{{ $account->user_id }}"
                                            type="password"
                                            name="password"
                                            minlength="12"
                                            autocomplete="new-password"
                                            required
                                        /><label
                                            class="form-label"
                                            for="staff-password-confirm-{{ $account->user_id }}"
                                            >Confirm password</label
                                        ><input
                                            class="form-control"
                                            id="staff-password-confirm-{{ $account->user_id }}"
                                            type="password"
                                            name="password_confirmation"
                                            minlength="12"
                                            autocomplete="new-password"
                                            required
                                        /></form
                                ></template>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                No staff accounts yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $accounts->links() }}
    </section>
    <template id="create-staff-form"
        ><form
            method="POST"
            action="{{ route('owner.team.store') }}"
            class="text-start"
        >
            @csrf
            <label class="form-label" for="new-staff-name">Full name</label
            ><input
                class="form-control mb-3"
                id="new-staff-name"
                name="full_name"
                maxlength="100"
                value="{{ old('full_name') }}"
                required
            /><label class="form-label" for="new-staff-email">Email</label
            ><input
                class="form-control mb-3"
                id="new-staff-email"
                type="email"
                name="email"
                maxlength="150"
                value="{{ old('email') }}"
                required
            /><label class="form-label" for="new-staff-phone">Phone</label
            ><input
                class="form-control"
                id="new-staff-phone"
                name="phone"
                maxlength="30"
                value="{{ old('phone') }}"
            /></form
    ></template>
@endsection
