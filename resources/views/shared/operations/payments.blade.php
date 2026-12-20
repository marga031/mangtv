@extends ('layouts.ownerstaff')
@section ('title','Record Payments')
@section ('page_title','Record Payments')
@section ('content')
    @php ($role = auth()->user()->role)
    <section class="content-card">
        <div class="section-header">
            <div>
                <h5>Reservation payments</h5>
                <small
                    >Set the laundry service and weight at billing. Service and
                    rush prices are calculated from Services &amp;
                    Pricing.</small
                >
            </div>
        </div>
        <form class="table-filters mb-3" method="GET">
            <input
                class="form-control form-control-sm"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Reservation or customer"
            />
            <button class="btn btn-primary btn-sm">Search</button>
            <a
                class="btn btn-outline-secondary btn-sm"
                href="{{ route($role.'.payments.index') }}"
                >Clear</a
            >
        </form>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Reservation</th>
                        <th>Customer</th>
                        <th>Date and time</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $reservation)
                        @php ($paid = (float) $reservation->paid_total)
                        @php ($total = $reservation->total_price === null ? null : (float) $reservation->total_price)
                        @php ($balance = $total === null ? null : max(0, $total - $paid))
                        <tr>
                            <td>
                                <strong
                                    >{{ $reservation->reservation_code }}</strong
                                >
                            </td>
                            <td>{{ $reservation->customer_name ?? '—' }}</td>
                            <td>
                                {{ $reservation->slot_date ?? ($reservation->reservation_date ? \Illuminate\Support\Carbon::parse($reservation->reservation_date)->format('Y-m-d') : '—') }}<small
                                    class="d-block text-muted"
                                >
                                    @if ($reservation->start_time) {{ \Illuminate\Support\Carbon::parse($reservation->start_time)->format('g:i A') }}@if ($reservation->end_time) –{{ \Illuminate\Support\Carbon::parse($reservation->end_time)->format('g:i A') }}@endif @else Time
                                    not set @endif
                                </small>
                            </td>
                            <td>
                                <span
                                    class="status status-{{ \Illuminate\Support\Str::slug($reservation->status) }}"
                                    >{{ ucfirst(str_replace('_',' ',$reservation->status)) }}</span
                                >
                            </td>
                            <td>
                                {{ $total !== null ? '₱'.number_format($total,2) : 'Not set' }}
                            </td>
                            <td>₱{{ number_format($paid,2) }}</td>
                            <td>
                                {{ $balance !== null ? '₱'.number_format($balance,2) : '—' }}
                            </td>
                            <td>
                                @if ($balance === null || $balance > 0)
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        type="button"
                                        data-swal-form-target="#reservation-payment-{{ $reservation->reservation_id }}"
                                        data-swal-title="Record payment for {{ $reservation->reservation_code }}"
                                        data-swal-confirm-button="Record payment"
                                    >
                                        Record payment
                                    </button>
                                    <template
                                        id="reservation-payment-{{ $reservation->reservation_id }}"
                                    >
                                        <form
                                            method="POST"
                                            action="{{ route($role.'.payments.store', $reservation->reservation_id) }}"
                                            class="text-start"
                                            data-swal-ajax="true"
                                            data-swal-confirm="Record this payment for {{ $reservation->reservation_code }}? This will update the reservation balance."
                                            data-swal-confirm-button="Confirm payment"
                                            data-swal-loading-title="Sending receipt email…"
                                            data-swal-quote-url="{{ route($role.'.payments.quote') }}"
                                            data-paid-total="{{ number_format($paid,2,'.','') }}"
                                            data-saved-total="{{ $total !== null ? number_format($total,2,'.','') : '' }}"
                                            data-saved-service-price="{{ $reservation->service_price !== null ? number_format((float) $reservation->service_price,2,'.','') : '' }}"
                                            data-saved-rush-charge="{{ number_format((float) $reservation->rush_charge,2,'.','') }}"
                                        >
                                            @csrf
                                            <div
                                                class="alert alert-info py-2 mb-3"
                                            >
                                                <strong>Customer's laundry type:</strong>
                                                {{ $reservation->laundry_type ?? 'Not specified on this reservation' }}
                                            </div>
                                            <label
                                                class="form-label"
                                                for="reservation-service-{{ $reservation->reservation_id }}"
                                                >Laundry service</label
                                            >
                                            @if ($reservation->service_id !== null)
                                                <input
                                                    class="form-control mb-3"
                                                    id="reservation-service-{{ $reservation->reservation_id }}"
                                                    type="text"
                                                    value="{{ $reservation->service_name_snapshot ?? 'Saved reservation service' }}"
                                                    readonly
                                                />
                                                <input
                                                    type="hidden"
                                                    name="service_id"
                                                    value="{{ $reservation->service_id }}"
                                                />
                                            @else
                                                <div
                                                    class="alert alert-warning py-2 mb-2"
                                                >
                                                    This reservation has no
                                                    saved laundry service.
                                                    Select one to repair the
                                                    reservation; future billing
                                                    will use it automatically.
                                                </div>
                                                <select
                                                    class="form-select mb-3"
                                                    id="reservation-service-{{ $reservation->reservation_id }}"
                                                    name="service_id"
                                                    required
                                                >
                                                    <option value="" selected>
                                                        Choose service to repair
                                                        reservation
                                                    </option>
                                                    @foreach ($services as $service) @if ($service->service_type !== 'rush')
                                                        <option
                                                            value="{{ $service->service_id }}"
                                                        >
                                                            {{ $service->service_name }}
                                                        </option>
                                                    @endif @endforeach
                                                </select>
                                            @endif
                                            <label
                                                class="form-label"
                                                for="reservation-weight-{{ $reservation->reservation_id }}"
                                                >Laundry weight (kg)</label
                                            >
                                            <input
                                                class="form-control mb-3"
                                                id="reservation-weight-{{ $reservation->reservation_id }}"
                                                name="weight_kg"
                                                type="number"
                                                min="0.01"
                                                max="1000"
                                                step="0.01"
                                                value="{{ $reservation->weight_kg }}"
                                                placeholder="Enter weight for billing"
                                                @required ($total === null)
                                            />
                                            <div class="form-check mb-3">
                                                <input
                                                    class="form-check-input"
                                                    id="reservation-rush-{{ $reservation->reservation_id }}"
                                                    name="rush"
                                                    type="checkbox"
                                                    value="1"
                                                    @checked ((float) $reservation->rush_charge > 0)
                                                    @disabled ((!$rushService || (float) $rushService->price <= 0) && (float) $reservation->rush_charge <= 0)
                                                />
                                                <label
                                                    class="form-check-label"
                                                    for="reservation-rush-{{ $reservation->reservation_id }}"
                                                >
                                                    Rush service add-on
                                                    @if ($rushService && (float) $rushService->price > 0) (+₱{{ number_format((float) $rushService->price,2) }}) @elseif ((float) $reservation->rush_charge > 0) (saved ₱{{ number_format((float) $reservation->rush_charge,2) }}) @else (not configured) @endif
                                                </label>
                                            </div>
                                            <div
                                                class="border rounded-3 bg-light p-3 mb-3"
                                                aria-live="polite"
                                            >
                                                <div
                                                    class="d-flex justify-content-between"
                                                >
                                                    <span>Service price</span
                                                    ><strong
                                                        data-price-service
                                                        >{{ $reservation->service_price !== null ? '₱'.number_format((float) $reservation->service_price,2) : '—' }}</strong
                                                    >
                                                </div>
                                                <div
                                                    class="d-flex justify-content-between"
                                                >
                                                    <span>Rush add-on</span
                                                    ><strong
                                                        data-price-rush
                                                        >{{ (float) $reservation->rush_charge > 0 ? '₱'.number_format((float) $reservation->rush_charge,2) : '₱0.00' }}</strong
                                                    >
                                                </div>
                                                <hr class="my-2" />
                                                <div
                                                    class="d-flex justify-content-between fs-5"
                                                >
                                                    <span>Total price</span
                                                    ><strong
                                                        data-price-total
                                                        >{{ $total !== null ? '₱'.number_format($total,2) : 'Choose service and weight' }}</strong
                                                    >
                                                </div>
                                                <small
                                                    class="text-danger d-block mt-2"
                                                    data-price-error
                                                ></small>
                                            </div>
                                            <label
                                                class="form-label"
                                                for="reservation-payment-amount-{{ $reservation->reservation_id }}"
                                                >Amount received (PHP)</label
                                            >
                                            <input
                                                class="form-control mb-3"
                                                id="reservation-payment-amount-{{ $reservation->reservation_id }}"
                                                name="amount"
                                                type="number"
                                                min="0.01"
                                                step="0.01"
                                                max="{{ $balance }}"
                                                value="{{ $balance !== null ? number_format($balance,2,'.','') : '' }}"
                                                required
                                            />
                                            <label
                                                class="form-label"
                                                for="reservation-payment-method-{{ $reservation->reservation_id }}"
                                                >Payment method</label
                                            >
                                            <select
                                                class="form-select mb-3"
                                                id="reservation-payment-method-{{ $reservation->reservation_id }}"
                                                name="method"
                                                required
                                            >
                                                <option value="cash">
                                                    Cash
                                                </option>
                                                <option value="gcash">
                                                    GCash
                                                </option>
                                                <option value="bank_transfer">
                                                    Bank transfer
                                                </option>
                                                <option value="other">
                                                    Other
                                                </option>
                                            </select>
                                            <label
                                                class="form-label"
                                                for="reservation-payment-notes-{{ $reservation->reservation_id }}"
                                                >Notes (optional)</label
                                            >
                                            <textarea
                                                class="form-control"
                                                id="reservation-payment-notes-{{ $reservation->reservation_id }}"
                                                name="notes"
                                                maxlength="255"
                                            ></textarea>
                                        </form>
                                    </template>
                                @else
                                    <span
                                        class="text-success"
                                        >{{ $total !== null && $total <= 0 ? 'No balance due' : 'Paid in full' }}</span
                                    >
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                No reservations found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $reservations->links() }}
    </section>
@endsection
