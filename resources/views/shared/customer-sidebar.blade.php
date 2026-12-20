<aside id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <button
            class="sidebar-collapse-toggle toggler-btn"
            type="button"
            aria-label="Collapse navigation sidebar"
            aria-expanded="true"
            title="Collapse navigation sidebar"
        >
            <i class="bi bi-water" aria-hidden="true"></i>
        </button>
        <a
            class="brand sidebar-brand text-decoration-none"
            href="{{ route('customer.dashboard') }}"
            aria-label="Mang TV Laundry Shop home"
        >
            <span class="brand-copy sidebar-brand-text">
                <strong class="d-block text-white">MANG TV</strong>
                <small>LAUNDRY SHOP</small>
            </span>
        </a>
    </div>
    <p class="menu-label">CUSTOMER MENU</p>
    <ul class="sidebar-nav p-0">
        <li class="sidebar-item">
            <a
                class="nav-item nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}"
                href="{{ route('customer.dashboard') }}"
                aria-label="Home"
            >
                <i class="bi bi-house-fill" aria-hidden="true"></i>
                <span class="nav-label description">Home</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a
                class="nav-item nav-link {{ request()->routeIs('customer.reservations.*') ? 'active' : '' }}"
                href="{{ route('customer.reservations.index') }}"
                aria-label="My Reservations"
            >
                <i class="bi bi-calendar-check-fill" aria-hidden="true"></i>
                <span class="nav-label description">My Reservations</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a
                class="nav-item nav-link {{ request()->routeIs('customer.payments.*') ? 'active' : '' }}"
                href="{{ route('customer.payments.index') }}"
                aria-label="Payments"
            >
                <i class="bi bi-receipt" aria-hidden="true"></i>
                <span class="nav-label description">Payments</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a
                class="nav-item nav-link {{ request()->routeIs('customer.notifications.*') ? 'active' : '' }}"
                href="{{ route('customer.notifications.index') }}"
                aria-label="Notifications"
            >
                <i class="bi bi-bell-fill" aria-hidden="true"></i>
                <span class="nav-label description">
                    Notifications
                    @if (($unreadNotificationCount ?? 0) > 0)
                        <span class="badge rounded-pill text-bg-danger sidebar-badge">{{ $unreadNotificationCount }}</span>
                    @endif
                </span>
            </a>
        </li>
        <li class="sidebar-item">
            <a
                class="nav-item nav-link {{ request()->routeIs('customer.settings*') ? 'active' : '' }}"
                href="{{ route('customer.settings') }}"
                aria-label="Settings"
            >
                <i class="bi bi-gear-fill" aria-hidden="true"></i>
                <span class="nav-label description">Settings</span>
            </a>
        </li>
    </ul>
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
        <button type="submit" class="nav-item sidebar-logout" aria-label="Log out" title="Log out">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            <span class="nav-label">Log out</span>
        </button>
    </form>
</aside>
