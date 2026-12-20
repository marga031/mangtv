@extends ('layouts.app')
@section ('title', 'Book a Reservation | Mang TV Laundry Shop')
@section ('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" />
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
    <div class="dashboard customer-dashboard" data-page="reservation">
        @include('shared.customer-sidebar')
        <div class="main">
            <nav class="navbar border-bottom">
                <div class="dashboard-toolbar">
                    <button
                        class="theme-toggle"
                        id="theme-toggle"
                        type="button"
                    >
                        <i class="bi bi-moon-stars-fill"></i>
                    </button>
                    @include('shared.customer-toolbar-profile')
                </div>
            </nav>
            <main class="p-3">
                <div class="container-fluid dashboard-content">
                    <header class="page-header">
                        <div>
                            <span class="dashboard-kicker">
                                PLAN YOUR LAUNDRY DAY
                            </span>
                            <h1>Book a laundry reservation</h1>
                            <p>Tell us what you need and choose a time that works for you.</p>
                        </div>
                        <a
                            class="btn btn-soft"
                            href="{{ route('customer.reservations.index') }}"
                        >
                            <i class="bi bi-calendar2-check me-1"> </i> My
                            reservations
                        </a>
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
                        id="reservation-success"
                        class="alert alert-success d-none"
                        role="alert"
                    >
                        <i class="bi bi-check-circle-fill me-2"> </i>
                        <strong> Reservation confirmed! </strong> Your booking
                        is saved. View the details in My reservations.
                    </div>
                    <form
                        id="reservation-form"
                        method="POST"
                        action="{{ route('customer.reservations.store') }}"
                        data-availability-url="{{ route('customer.reservations.availability') }}"
                    >
                        @csrf
                        <section class="page-card">
                            <h2 class="mb-3">Reservation details</h2>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label
                                        class="form-label"
                                        for="laundry-type"
                                    >
                                        Type of laundry
                                    </label>
                                    <select
                                        class="form-select"
                                        id="laundry-type"
                                        name="laundry_type"
                                        required
                                    >
                                        <option value="">Choose type</option>
                                        <option
                                            @selected (old('laundry_type') === 'Everyday clothes')
                                        >
                                            Everyday clothes
                                        </option>
                                        <option
                                            @selected (old('laundry_type') === 'Bedding and linens')
                                        >
                                            Bedding and linens
                                        </option>
                                        <option
                                            @selected (old('laundry_type') === 'Delicates')
                                        >
                                            Delicates
                                        </option>
                                        <option
                                            @selected (old('laundry_type') === 'Mixed laundry')
                                        >
                                            Mixed laundry
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label
                                        class="form-label"
                                        for="laundry-service"
                                    >
                                        Laundry service
                                    </label>
                                    <select
                                        class="form-select"
                                        id="laundry-service"
                                        name="service_id"
                                        required
                                    >
                                        <option value="">
                                            Choose a service
                                        </option>
                                        @foreach ($services as $service)
                                            <option
                                                value="{{ $service->service_id }}"
                                                @selected ((string) old('service_id') === (string) $service->service_id)
                                            >
                                                {{ $service->service_name }} — ₱{{ number_format((float) $service->price, 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label
                                        class="form-label"
                                        for="preferred-date"
                                    >
                                        Preferred date
                                    </label>
                                    <input
                                        class="form-control"
                                        id="preferred-date"
                                        name="date"
                                        type="date"
                                        min="{{ now()->toDateString() }}"
                                        value="{{ old('date') }}"
                                        required
                                    />
                                    <small
                                        id="slot-availability"
                                        class="form-text"
                                        >Choose a date to see available
                                        slots.</small
                                    >
                                    <div
                                        id="slot-full-notice"
                                        class="alert alert-warning py-2 mt-2 d-none"
                                        role="alert"
                                    >
                                        No available slots for this date. Please
                                        select another date.
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label
                                        class="form-label"
                                        for="preferred-time"
                                    >
                                        Preferred time
                                    </label>
                                    <select
                                        class="form-select"
                                        id="preferred-time"
                                        name="slot_id"
                                        required
                                        disabled
                                    >
                                        <option value="">
                                            Select a date first
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </section>
                        <section
                            id="reservation-review"
                            class="page-card reservation-review d-none"
                            aria-live="polite"
                        >
                            <div
                                class="d-flex justify-content-between align-items-center mb-3"
                            >
                                <h2 class="mb-0">Review your reservation</h2>
                                <button
                                    class="btn btn-sm btn-soft"
                                    type="button"
                                    data-action="edit-reservation"
                                >
                                    Edit
                                </button>
                            </div>
                            <div id="review-details" class="review-grid"></div>
                            <button
                                class="btn btn-brand mt-4"
                                type="button"
                                data-action="confirm-reservation"
                            >
                                <i class="bi bi-check2-circle me-1"> </i>
                                Confirm reservation
                            </button>
                        </section>
                        <button
                            id="review-reservation"
                            class="btn btn-brand"
                            type="submit"
                        >
                            <i class="bi bi-eye me-1"> </i> Review reservation
                        </button>
                    </form>
                </div>
            </main>
        </div>
    </div>
@endsection
@section ('scripts')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/crud_modals.js') }}?v=6"></script>
    <script src="{{ asset('js/customer_dashboard.js') }}?v=2"></script>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
@endsection
