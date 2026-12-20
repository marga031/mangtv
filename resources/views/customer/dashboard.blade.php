@extends ('layouts.app')
@section ('title', 'Customer Dashboard | Mang TV Laundry Shop')
@section ('styles')
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"

    /><link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"

    /><link
        rel="stylesheet"
        href="{{ asset('css/customer_dashboard.css') . '?v=9' }}"
    />
@endsection
@section ('content')
    <div class="dashboard customer-dashboard">
        <!--=Sidebar-->
        @include('shared.customer-sidebar')
        <div class="main">
            <nav class="navbar navbar-expand border-bottom">
                <div class="dashboard-toolbar">
                    <button
                        class="theme-toggle"
                        id="theme-toggle"
                        type="button"
                        aria-label="Switch to dark mode"
                        aria-pressed="false"
                    >
                        <i class="bi bi-moon-stars-fill" aria-hidden="true">
                        </i>
                    </button>
                    @include('shared.customer-toolbar-profile')
                </div>
            </nav>
            <main class="p-3">
                <div class="container-fluid dashboard-content">
                    <!--Hero Section-->
                    <section
                        class="storefront-hero"
                        aria-label="Mang TV Laundry Shop welcome banner"
                    >
                        <div class="storefront-hero__content">
                            <span class="storefront-hero__eyebrow">
                                <i class="bi bi-stars"> </i> Mang TV Laundry
                                Shop
                            </span>
                            <h1>
                                Welcome back,
                                <span id="customer-greeting-name">
                                    {{ auth()->user()->full_name }}
                                </span>
                                !
                            </h1>
                            <p>Your laundry day just got easier with Mang TV Laundry Shop.</p>
                            <a
                                class="storefront-hero__button"
                                href="{{ route('customer.reservations.index') }}"
                                aria-label="Book a laundry reservation"
                            >
                                Book a Laundry Reservation
                                <i class="bi bi-arrow-right"> </i>
                            </a>
                        </div>
                        <span class="storefront-hero__badge">
                            <i class="bi bi-truck"> </i> Pick-Up &amp; Delivery
                            Available
                        </span>
                        <!--Hero Image-->
                    </section>
                    <div class="dashboard-welcome">
                        <div>
                            <span class="dashboard-kicker"> YOUR ACCOUNT </span>
                            <h2>Dashboard overview</h2>
                            <p>Keep track of your reservations.</p>
                        </div>
                        <a
                            class="quick-reservation"
                            href="{{ route('customer.reservations.index') }}"
                        >
                            <i class="bi bi-plus-lg"> </i> New reservation
                        </a>
                    </div>
                    <!--Overviews-->
                    <section
                        class="overview-grid"
                        aria-label="Customer overview"
                    >
                        <article class="overview-card">
                            <span class="overview-icon icon-blue">
                                <i class="bi bi-calendar2-check"> </i>
                            </span>
                            <div>
                                <span class="overview-label">
                                    Reservations
                                </span>
                                <h3>Manage bookings</h3>
                                <p>View or arrange a laundry visit.</p>
                            </div>
                            <i class="bi bi-arrow-up-right overview-arrow"> </i>
                        </article>
                        <article class="overview-card">
                            <span class="overview-icon icon-green">
                                <i class="bi bi-truck"> </i>
                            </span>
                            <div>
                                <span class="overview-label">
                                    Convenience
                                </span>
                                <h3>Pick-up available</h3>
                                <p>Ask about pick-up and delivery service.</p>
                            </div>
                            <i class="bi bi-arrow-up-right overview-arrow"> </i>
                        </article>
                    </section>
                    <!--Activity panel-->
                    <section class="dashboard-panels">
                        <article class="dashboard-panel activity-panel">
                            <div class="panel-heading">
                                <div>
                                    <span class="dashboard-kicker">
                                        YOUR ACTIVITY
                                    </span>
                                    <h3>Recent reservations</h3>
                                </div>
                                <!--view all reservations-->
                                <a
                                    href="{{ route('customer.reservations.index') }}"
                                >
                                    View all <i class="bi bi-arrow-right"> </i>
                                </a>
                            </div>
                            <div class="activity-reservations {{ $reservations->isEmpty() ? 'empty-state' : '' }}">
                                @forelse ($reservations as $reservation)
                                    <p class="activity-reservation-row"><strong>{{ $reservation->reservation_code ?? $reservation->reference_number }}</strong> · {{ \Illuminate\Support\Carbon::parse($reservation->reservation_date ?? $reservation->reservation_at)->format('M j, Y g:i A') }} · {{ ucfirst(str_replace('_', ' ', $reservation->status)) }}</p>
                                @empty
                                    <span
                                        ><i class="bi bi-calendar2-week"></i
                                    ></span>
                                    <strong
                                        >Your reservations will appear
                                        here</strong
                                    >
                                    <p>Book a laundry reservation to get started.</p>
                                    <a
                                        href="{{ route('customer.reservations.index') }}"
                                        >Book a reservation</a
                                    >
                                @endforelse
                            </div>
                        </article>
                    </section>
                    <section class="services-panel dashboard-panel">
                        <div class="panel-heading">
                            <div>
                                <span class="dashboard-kicker">
                                    FRESH CARE, YOUR WAY
                                </span>
                                <h3>Available laundry services</h3>
                            </div>
                            <a href="{{ route('customer.dashboard') }}">
                                Explore services
                                <i class="bi bi-arrow-right"> </i>
                            </a>
                        </div>
                        <div class="available-services">
                            @forelse ($services as $service)
                                <article>
                                    <i
                                        class="bi {{ $service->is_special_service ? 'bi-stars' : 'bi-water' }}"
                                    ></i>
                                    <div>
                                        <h4>{{ $service->name }}</h4>
                                        <p>{{ $service->description }}</p>
                                    </div>
                                </article>
                            @empty
                                <p>No active services are listed yet.</p>
                            @endforelse
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>
@endsection
@section ('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/crud_modals.js') }}?v=6"></script>
    <script src="{{ asset('js/customer_dashboard.js') }}?v=2"></script>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
@endsection
