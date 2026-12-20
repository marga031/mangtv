@extends ('layouts.app')
@section ('title', 'My Reservations | Mang TV Laundry Shop')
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
    <div class="dashboard customer-dashboard" data-page="reservations">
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
                                YOUR SCHEDULE
                            </span>
                            <h1>My reservations</h1>
                            <p>Review upcoming bookings and your previous laundry visits.</p>
                        </div>
                        <button
                            class="btn btn-brand"
                            type="button"
                            data-open-reservation-modal
                        >
                            <i class="bi bi-plus-lg me-1"> </i> Add a reservation
                        </button>
                    </header>
                    @if (session('success'))
                        <div class="alert alert-success" role="status">
                            {{ session('success') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            @foreach ($errors->all() as $error)
                                <p class="mb-1">{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif
                    <div
                        id="reservation-action-message"
                        class="alert d-none"
                        role="alert"
                    ></div>
                    <section class="page-card">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Reservation no.</th>
                                        <th>Date &amp; time</th>
                                        <th>Type of laundry</th>
                                        <th>Laundry service</th>
                                        <th>Reservation status</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="reservations-list">
                                    @forelse ($reservations as $reservation)
                                        @php ($statusClass = match($reservation->status) { 'pending' => 'pending', 'confirmed' => 'confirmed', 'pending_cancellation' => 'pending', 'completed' => 'completed', 'cancelled' => 'cancelled', default => 'processing' })
                                        @php ($laundryType = \Illuminate\Support\Str::startsWith($reservation->notes ?? '', 'Laundry type:') ? trim(\Illuminate\Support\Str::after($reservation->notes, 'Laundry type:')) : '—')
                                        <tr
                                            data-reservation-receipt="true"
                                            data-customer="{{ auth()->user()->full_name }}"
                                            data-reference="{{ $reservation->reservation_code }}"
                                            data-date="{{ \Illuminate\Support\Carbon::parse($reservation->reservation_date)->format('M j, Y g:i A') }}"
                                            data-slot-number="{{ $reservation->slot_number }}"
                                            data-laundry-type="{{ $laundryType }}"
                                            data-service="{{ $reservation->service_name_snapshot ?? '—' }}"
                                            data-status="{{ ucfirst(str_replace('_', ' ', $reservation->status)) }}"
                                        >
                                            <td>
                                                <strong
                                                    >{{ $reservation->reservation_code }}</strong
                                                >
                                            </td>
                                            <td>
                                                {{ \Illuminate\Support\Carbon::parse($reservation->reservation_date)->format('M j, Y') }}<br /><small
                                                    >{{ $reservation->start_time ? \Illuminate\Support\Carbon::parse($reservation->start_time)->format('g:i A') : 'Time pending' }}</small
                                                >
                                                @if ($reservation->slot_number)
                                                    <br
                                                    /><small
                                                        >Daily slot #{{ $reservation->slot_number }}</small
                                                    >
                                                @endif
                                            </td>
                                            <td>{{ $laundryType }}</td>
                                            <td>
                                                {{ $reservation->service_name_snapshot ?? '—' }}
                                            </td>
                                            <td>
                                                <span
                                                    class="status status-{{ $statusClass }}"
                                                    >{{ ucfirst(str_replace('_', ' ', $reservation->status)) }}</span
                                                >
                                                @if ($reservation->status === 'pending_cancellation')
                                                    <br><small class="text-muted">Waiting for the shop to confirm your cancellation.</small>
                                                @endif
                                            </td>
                                            <td>
                                                <button
                                                    class="btn btn-sm btn-soft me-1"
                                                    type="button"
                                                    data-reservation-detail="{{ $reservation->reservation_code }}"
                                                >
                                                    View details
                                                </button>
                                                @if (in_array($reservation->status, ['pending', 'confirmed'], true) && \Illuminate\Support\Carbon::parse($reservation->reservation_date)->isFuture())
                                                    <button
                                                        class="btn btn-sm btn-outline-danger"
                                                        type="button"
                                                        data-swal-form-target="#cancel-reservation-{{ $reservation->reservation_id }}"
                                                        data-swal-title="Cancel reservation"
                                                        data-swal-confirm-button="Continue"
                                                        data-swal-confirm-color="#dc3545"
                                                    >Cancel</button>
                                                    <template id="cancel-reservation-{{ $reservation->reservation_id }}">
                                                        <form
                                                            method="POST"
                                                            action="{{ route('customer.reservations.cancel', $reservation->reservation_id) }}"
                                                            class="text-start"
                                                            data-swal-confirm="Confirm cancellation? This reservation will be cancelled."
                                                            data-swal-confirm-button="Confirm cancellation"
                                                            data-swal-confirm-color="#dc3545"
                                                        >
                                                            @csrf
                                                            @method('PATCH')
                                                            <label class="form-label" for="customer-cancel-reason-{{ $reservation->reservation_id }}">Cancellation reason</label>
                                                            <textarea class="form-control" id="customer-cancel-reason-{{ $reservation->reservation_id }}" name="cancellation_reason" maxlength="255" required></textarea>
                                                        </form>
                                                    </template>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td
                                                colspan="6"
                                                class="text-center py-4"
                                            >
                                                You have no reservations yet.
                                                <button
                                                    class="btn btn-link p-0"
                                                    type="button"
                                                    data-open-reservation-modal
                                                >
                                                    Book one now</button
                                                >.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <template id="reservation-modal-template">
                        <form
                            id="reservation-modal-form"
                            method="POST"
                            action="{{ route('customer.reservations.store') }}"
                            data-availability-url="{{ route('customer.reservations.availability') }}"
                        >
                            @csrf
                            <div class="text-start">
                                <label
                                    class="form-label"
                                    for="modal-laundry-type"
                                    >Type of laundry</label
                                >
                                <select
                                    class="form-select mb-3"
                                    id="modal-laundry-type"
                                    name="laundry_type"
                                    required
                                >
                                    <option value="">Choose type</option>
                                    <option>Everyday clothes</option>
                                    <option>Bedding and linens</option>
                                    <option>Delicates</option>
                                    <option>Mixed laundry</option>
                                </select>
                                <label
                                    class="form-label"
                                    for="modal-laundry-service"
                                    >Laundry service</label
                                >
                                <select
                                    class="form-select mb-3"
                                    id="modal-laundry-service"
                                    name="service_id"
                                    required
                                >
                                    <option value="">Choose a service</option>
                                    @foreach ($services as $service)
                                        <option
                                            value="{{ $service->service_id }}"
                                        >
                                            {{ $service->service_name }} — ₱{{ number_format((float) $service->price, 2) }}
                                        </option>
                                    @endforeach
                                </select>
                                <label
                                    class="form-label"
                                    for="modal-reservation-date"
                                    >Preferred date</label
                                >
                                <input
                                    class="form-control mb-2"
                                    id="modal-reservation-date"
                                    type="date"
                                    name="date"
                                    min="{{ today()->toDateString() }}"
                                    required
                                />
                                <small
                                    id="modal-slot-availability"
                                    class="text-muted d-block mb-3"
                                    >Choose a date to see available
                                    times.</small
                                >
                                <label
                                    class="form-label"
                                    for="modal-reservation-time"
                                    >Preferred time</label
                                >
                                <select
                                    class="form-select"
                                    id="modal-reservation-time"
                                    name="slot_id"
                                    required
                                    disabled
                                >
                                    <option value="">
                                        Select a date first
                                    </option>
                                </select>
                            </div>
                        </form>
                    </template>
                    <div class="mt-3">{{ $reservations->links() }}</div>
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
    <script src="{{ asset('js/customer_reservations.js') }}"></script>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
@endsection
