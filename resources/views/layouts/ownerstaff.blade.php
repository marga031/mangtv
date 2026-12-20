<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>
        @yield ('title', 'Operations')
        | Mang TV Laundry Shop
    </title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet"
    />
    <link
        rel="stylesheet"
        href="{{ asset('css/owner-staff-dashboard.css') }}?v=6"
    />
</head>
<body>
    @php ($role = auth()->user()->role)
    <div class="dashboard">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <button
                    class="sidebar-collapse-toggle"
                    id="sidebarCollapseToggle"
                    type="button"
                    aria-label="Collapse sidebar"
                    aria-expanded="true"
                    title="Collapse sidebar"
                >
                    <i class="bi bi-water" aria-hidden="true"></i>
                </button>
                <a
                    class="brand text-decoration-none"
                    href="{{ route($role . '.dashboard') }}"
                >
                    <span class="brand-copy"
                        ><strong class="d-block text-white">MANG TV</strong
                        ><small>LAUNDRY SHOP</small></span
                    >
                </a>
            </div>
            <p class="menu-label">{{ strtoupper($role) }} MENU</p>
            <a
                href="{{ route($role . '.dashboard') }}"
                class="nav-item {{ request()->routeIs($role . '.dashboard') ? 'active' : '' }}"
                aria-label="Dashboard"
                data-tooltip="Dashboard"
                title="Dashboard"
                ><i class="bi bi-grid" aria-hidden="true"></i
                ><span class="nav-label">Dashboard</span></a
            >
            <a
                href="{{ route($role . '.reservations.index') }}"
                class="nav-item {{ request()->routeIs($role . '.reservations.*') ? 'active' : '' }}"
                aria-label="Reservations"
                data-tooltip="Reservations"
                title="Reservations"
                ><i class="bi bi-calendar-check" aria-hidden="true"></i
                ><span class="nav-label">Reservations</span></a
            >
            <a
                href="{{ route($role . '.payments.index') }}"
                class="nav-item {{ request()->routeIs($role . '.payments.*') ? 'active' : '' }}"
                aria-label="Record Payments"
                data-tooltip="Record Payments"
                title="Record Payments"
                ><i class="bi bi-credit-card" aria-hidden="true"></i
                ><span class="nav-label">Record Payments</span></a
            >
            <a
                href="{{ route($role . '.customers.index') }}"
                class="nav-item {{ request()->routeIs($role . '.customers.*') ? 'active' : '' }}"
                aria-label="Customers"
                data-tooltip="Customers"
                title="Customers"
                ><i class="bi bi-people" aria-hidden="true"></i
                ><span class="nav-label">Customers</span></a
            >
            @if ($role === 'owner')
                <p class="menu-label business-label">BUSINESS</p>
                <a
                    href="{{ route('owner.services.index') }}"
                    class="nav-item {{ request()->routeIs('owner.services.*') ? 'active' : '' }}"
                    aria-label="Services and Pricing"
                    data-tooltip="Services &amp; Pricing"
                    title="Services &amp; Pricing"
                    ><i class="bi bi-tags" aria-hidden="true"></i
                    ><span class="nav-label">Services &amp; Pricing</span></a
                >
                <a
                    href="{{ route('owner.slots.index') }}"
                    class="nav-item {{ request()->routeIs('owner.slots.*') ? 'active' : '' }}"
                    aria-label="Reservation Slots"
                    data-tooltip="Reservation Slots"
                    title="Reservation Slots"
                    ><i class="bi bi-clock-history" aria-hidden="true"></i
                    ><span class="nav-label">Reservation Slots</span></a
                >
                <a
                    href="{{ route('owner.reports.index') }}"
                    class="nav-item {{ request()->routeIs('owner.reports.*', 'owner.expenses.*') ? 'active' : '' }}"
                    aria-label="Sales and Reports"
                    data-tooltip="Sales &amp; Reports"
                    title="Sales &amp; Reports"
                    ><i class="bi bi-bar-chart" aria-hidden="true"></i
                    ><span class="nav-label">Sales &amp; Reports</span></a
                >
                <a
                    href="{{ route('owner.settings.edit') }}"
                    class="nav-item {{ request()->routeIs('owner.settings.*', 'owner.team.*') ? 'active' : '' }}"
                    aria-label="Shop Settings and Staff Accounts"
                    data-tooltip="Shop &amp; Team"
                    title="Shop &amp; Team"
                    ><i class="bi bi-gear" aria-hidden="true"></i
                    ><span class="nav-label">Shop &amp; Team</span></a
                >
                <a
                    href="{{ route('owner.archives.index') }}"
                    class="nav-item {{ request()->routeIs('owner.archives.*') ? 'active' : '' }}"
                    aria-label="Archived Records"
                    data-tooltip="Archive"
                    title="Archive"
                    ><i class="bi bi-archive" aria-hidden="true"></i
                    ><span class="nav-label">Archive</span></a
                >
            @endif
            <form
                method="POST"
                action="{{ route('logout') }}"
                class="sidebar-logout-form"
                data-swal-confirm="Are you sure you want to log out?"
                data-swal-title="Log out"
                data-swal-confirm-button="Confirm Logout"
                data-swal-confirm-color="#dc3545"
            >
                @csrf
                <button
                    type="submit"
                    class="nav-item sidebar-logout"
                    aria-label="Log out"
                    data-tooltip="Log out"
                    title="Log out"
                >
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i
                    ><span class="nav-label">Log out</span>
                </button>
            </form>
        </aside>
        <main class="main-content">
            <header class="topbar">
                <button
                    class="menu-toggle"
                    id="menuToggle"
                    type="button"
                    aria-label="Toggle navigation"
                    aria-controls="sidebar"
                    aria-expanded="false"
                >
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <span class="page-label">@yield ('page_title')</span>
                <div class="top-actions">
                    <button
                        class="icon-btn"
                        id="themeToggle"
                        type="button"
                        aria-label="Toggle dark mode"
                    >
                        <i class="bi bi-moon-stars" aria-hidden="true"></i>
                    </button>
                    <div class="owner-profile">
                        <span
                            class="avatar"
                            >{{ strtoupper(substr(auth()->user()->full_name, 0, 2)) }}</span
                        >
                        <span
                            >{{ auth()->user()->full_name }}<small
                                class="d-block text-muted"
                                >{{ ucfirst($role) }}</small
                            ></span
                        >
                    </div>
                </div>
            </header>
            <div class="content">
                @if (session('success'))
                    <div
                        class="alert alert-success alert-dismissible fade show"
                        role="status"
                    >
                        {{ session('success') }}
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close"
                        ></button>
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
                @yield ('content')
                <footer>Mang TV Laundry Shop · {{ now()->year }}</footer>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/crud_modals.js') }}?v=7"></script>
    <script src="{{ asset('js/in-place-navigation.js') }}?v=2"></script>
    <script src="{{ asset('js/preserve-scroll.js') }}?v=2"></script>
    <script src="{{ asset('js/owner-staff-dashboard.js') }}?v=3"></script>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
    @stack ('scripts')
</body>
</html>
