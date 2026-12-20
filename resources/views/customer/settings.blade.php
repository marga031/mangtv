@extends ('layouts.app')
@section ('title', 'Settings | Mang TV Laundry Shop')
@section ('styles')
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"

    /><link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"

    /><link
        rel="stylesheet"
        href="{{ asset('css/customer_dashboard.css') . '?v=7' }}"
    />
@endsection
@section ('content')
    <div class="dashboard customer-dashboard" data-page="settings">
        @include('shared.customer-sidebar')
        <div class="main">
            <nav class="navbar border-bottom">
                <div class="dashboard-toolbar">
                    <button
                        class="theme-toggle"
                        id="theme-toggle"
                        type="button"
                    >
                        <i class="bi bi-moon-stars-fill"> </i>
                        <span> Dark mode </span>
                    </button>
                    @include('shared.customer-toolbar-profile')
                </div>
            </nav>
            <main class="p-3">
                <div class="container-fluid dashboard-content">
                    <header class="page-header">
                        <div>
                            <span class="dashboard-kicker"> YOUR ACCOUNT </span>
                            <h1>Settings</h1>
                            <p>Manage the details and preferences used for your laundry service.</p>
                        </div>
                    </header>
                    @if (session('success'))
                        <div class="alert alert-success" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div
                        id="settings-message"
                        class="alert alert-success d-none"
                        role="alert"
                    >
                        <i class="bi bi-check-circle-fill me-2"> </i> Your
                        changes have been saved.
                    </div>
                    <section class="page-card profile-picture-card">
                        <div class="profile-picture-preview">
                            @if (!empty($customer->profile_picture_path))
                                <img
                                    class="settings-profile-picture"
                                    src="{{ route('customer.profile-picture') }}"
                                    alt="Current profile picture"
                                />
                            @else
                                <span
                                    class="settings-profile-picture settings-profile-initials"
                                    aria-hidden="true"
                                    >{{ $customerInitials }}</span
                                >
                            @endif
                            <div>
                                <h2>Profile picture</h2>
                                <p>Choose a JPG, PNG, or WebP image up to 3 MB.</p>
                            </div>
                        </div>
                        <form
                            method="POST"
                            action="{{ route('customer.profile-picture.update') }}"
                            enctype="multipart/form-data"
                            class="profile-picture-form"
                        >
                            @csrf
                            <div>
                                <label class="form-label" for="profile-picture"
                                    >Upload or change picture</label
                                >
                                <input
                                    class="form-control"
                                    id="profile-picture"
                                    name="profile_picture"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    required
                                />
                                @error ('profile_picture')
                                    <div class="text-danger small mt-1">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <button class="btn btn-brand" type="submit">
                                <i
                                    class="bi bi-camera me-1"
                                    aria-hidden="true"
                                ></i
                                >Save picture
                            </button>
                        </form>
                    </section>
                    <form
                        id="settings-form"
                        method="POST"
                        action="{{ route('customer.settings.update') }}"
                    >
                        @csrf
                        @method ('PUT')
                        <section class="page-card">
                            <h2 class="mb-3">
                                Personal and contact information
                            </h2>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label
                                        class="form-label"
                                        for="settings-name"
                                    >
                                        Full name
                                    </label>
                                    <input
                                        class="form-control"
                                        id="settings-name"
                                        name="name"
                                        value="{{ old('name', $customer->full_name ?? auth()->user()->full_name) }}"
                                        required
                                        maxlength="100"
                                        placeholder="Your full name"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label
                                        class="form-label"
                                        for="settings-email"
                                    >
                                        Email address
                                    </label>
                                    <input
                                        class="form-control"
                                        id="settings-email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email', auth()->user()->email) }}"
                                        required
                                        placeholder="you@example.com"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label
                                        class="form-label"
                                        for="settings-phone"
                                    >
                                        Mobile number
                                    </label>
                                    <input
                                        class="form-control"
                                        id="settings-phone"
                                        name="phone"
                                        value="{{ old('phone', auth()->user()->phone) }}"
                                        required
                                        placeholder="09XX XXX XXXX"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label
                                        class="form-label"
                                        for="settings-address"
                                    >
                                        Default address
                                    </label>
                                    <input
                                        class="form-control"
                                        id="settings-address"
                                        name="address"
                                        value="{{ old('address', $customer->address ?? '') }}"
                                        placeholder="Your preferred pick-up address"
                                    />
                                </div>
                            </div>
                        </section>
                        <section class="page-card">
                            <h2 class="mb-2">Password and security</h2>
                            <p class="text-secondary small">Leave these blank if you do not want to change your password.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label
                                        class="form-label"
                                        for="current-password"
                                    >
                                        Current password
                                    </label>
                                    <input
                                        class="form-control"
                                        id="current-password"
                                        name="current_password"
                                        type="password"
                                        autocomplete="current-password"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label
                                        class="form-label"
                                        for="new-password"
                                    >
                                        New password
                                    </label>
                                    <input
                                        class="form-control"
                                        id="new-password"
                                        name="new_password"
                                        type="password"
                                        autocomplete="new-password"
                                    />
                                </div>
                            </div>
                        </section>
                        <div class="mb-3">
                            <label
                                class="form-label"
                                for="new-password-confirmation"
                                >Confirm new password</label
                            ><input
                                class="form-control"
                                id="new-password-confirmation"
                                name="new_password_confirmation"
                                type="password"
                                autocomplete="new-password"
                            />
                        </div>
                        <section class="page-card">
                            <h2>Notifications and service preferences</h2>
                            <div class="preference-row">
                                <div>
                                    <h3>Order updates</h3>
                                    <p>Receive updates when your laundry moves to the next stage.</p>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        role="switch"
                                        id="pref-updates"
                                        checked
                                    />
                                </div>
                            </div>
                            <div class="preference-row">
                                <div>
                                    <h3>Reservation reminders</h3>
                                    <p>Get a reminder before your scheduled reservation time.</p>
                                </div>
                                <div class="form-check form-switch m-0">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        role="switch"
                                        id="pref-reminders"
                                        checked
                                    />
                                </div>
                            </div>
                            <div class="preference-row">
                                <div>
                                    <h3>Default service preference</h3>
                                    <p>Use this option when you create a new reservation.</p>
                                </div>
                                <select
                                    class="form-select w-auto"
                                    id="pref-fulfillment"
                                >
                                    <option>Shop drop-off</option>
                                    <option>Pick-up from my address</option>
                                    <option>Pick-up and delivery</option>
                                </select>
                            </div>
                        </section>
                        <button class="btn btn-brand" type="submit">
                            <i class="bi bi-floppy me-1"> </i> Save changes
                        </button>
                    </form>
                    <section class="page-card mt-4 border border-danger-subtle" aria-labelledby="delete-account-heading">
                        <h2 id="delete-account-heading">Delete Account</h2>
                        <p class="text-secondary">Closing your account removes your profile picture and anonymizes your name, email, phone number, and address. Reservations, payment history, and financial records are retained with anonymized account details where needed for shop operations or legal recordkeeping. You will be signed out and cannot use this account again.</p>
                        <form method="POST" action="{{ route('customer.account.delete') }}" id="delete-account-form">@csrf @method('DELETE')
                            <div class="mb-3"><label class="form-label" for="delete-account-password">Confirm your password</label><input class="form-control" id="delete-account-password" type="password" name="password" autocomplete="current-password" required></div>
                            <div class="form-check mb-3"><input class="form-check-input" id="confirm-account-deletion" type="checkbox" name="confirm_deletion" value="1" required><label class="form-check-label" for="confirm-account-deletion">I understand and want to permanently close this account.</label></div>
                            <button class="btn btn-outline-danger" type="submit">Delete Account</button>
                        </form>
                    </section>
                </div>
            </main>
        </div>
    </div>
@endsection
@section ('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.querySelector('#delete-account-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            if (!form.reportValidity()) return;
            const confirmed = window.Swal
                ? (await Swal.fire({ title: 'Delete your account?', text: 'Your profile details will be anonymized. Reservations and financial records will remain with anonymized customer details where required. This account cannot be restored.', icon: 'warning', iconColor: '#d69b24', showCancelButton: true, confirmButtonText: 'Delete account', confirmButtonColor: '#b42318' })).isConfirmed
                : window.confirm('Delete your account? Profile details will be anonymized, and reservation and financial records will remain. This account cannot be restored.');
            if (confirmed) {
                if (window.MangTvSubmitForm) await window.MangTvSubmitForm(form);
                else form.submit();
            }
        });
    </script>
    <script src="{{ asset('js/crud_modals.js') }}?v=7"></script>
    <script src="{{ asset('js/customer_dashboard.js') }}?v=2"></script>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
@endsection
