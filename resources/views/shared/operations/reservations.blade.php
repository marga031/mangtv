@extends ('layouts.ownerstaff')
@section ('title','Reservations')
@section ('page_title','Reservations')
@section ('content')
    @php ($role = auth()->user()->role)
    <section class="content-card">
        <div class="section-header">
            <div>
                <h5>Reservation management</h5>
                <small
                    >Search, filter, confirm, reschedule, or cancel
                    bookings.</small
                >
            </div>
        </div>
        <form class="table-filters mb-3" method="GET">
            <input
                class="form-control form-control-sm"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Customer or reference"
            />
            <select class="form-select form-select-sm" name="status">
                <option value="">All statuses</option>
                @foreach (['pending','confirmed','pending_cancellation','cancelled','late','completed','no_show'] as $status)
                    <option
                        value="{{ $status }}"
                        @selected (request('status')===$status)
                    >
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
            <select class="form-select form-select-sm" name="sort">
                <option value="date">Date</option>
                <option
                    value="customer"
                    @selected (request('sort')==='customer')
                >
                    Customer
                </option>
                <option
                    value="reference"
                    @selected (request('sort')==='reference')
                >
                    Reference
                </option>
                <option value="status" @selected (request('sort')==='status')>
                    Status
                </option>
            </select>
            <select class="form-select form-select-sm" name="direction">
                <option
                    value="desc"
                    @selected (request('direction','desc')==='desc')
                >
                    Newest
                </option>
                <option value="asc" @selected (request('direction')==='asc')>
                    Oldest
                </option>
            </select>
            <button class="btn btn-primary btn-sm">Apply</button
            ><a
                class="btn btn-outline-secondary btn-sm"
                href="{{ route($role.'.reservations.index') }}"
                >Clear</a
            >
        </form>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Type of laundry</th>
                        <th>Date</th>
                        <th>Current slot</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $r)
                        <tr>
                            <td><strong>{{ $r->reservation_code }}</strong></td>
                            <td>{{ $r->customer_name ?? '-' }}</td>
                            <td>{{ $r->phone ?? '-' }}</td>
                            <td>
                                {{ \Illuminate\Support\Str::contains($r->notes ?? '', 'Laundry type:') ? \Illuminate\Support\Str::before(\Illuminate\Support\Str::after($r->notes, 'Laundry type: '), "\n") : '—' }}
                            </td>
                            <td>{{ $r->reservation_date }}</td>
                            <td>
                                {{ $r->slot_date ?? '-' }} {{ $r->start_time ?? '' }}
                                @if ($r->slot_number)
                                    <br
                                    /><small
                                        >Daily slot #{{ $r->slot_number }}</small
                                    >
                                @endif
                            </td>
                            <td>
                                {{ $r->total_price !== null ? '₱'.number_format((float)$r->total_price,2) : '—' }}
                            </td>
                            <td>
                                <span
                                    class="status status-{{ Str::slug($r->status) }}"
                                    >{{ ucfirst(str_replace('_',' ',$r->status)) }}</span
                                >
                            </td>
                            <td>
                                @if (in_array($r->status, ['pending', 'pending_cancellation', 'confirmed'], true))
                                    <button
                                        class="btn btn-sm {{ $r->status === 'pending' ? 'btn-outline-primary' : 'btn-outline-danger' }}"
                                        type="button"
                                        data-swal-form-target="#update-reservation-{{ $r->reservation_id }}"
                                        data-swal-title="{{ $r->status === 'pending' ? 'Update reservation' : ($r->status === 'pending_cancellation' ? 'Review cancellation' : 'Cancel reservation') }}"
                                        data-swal-confirm-button="{{ $r->status === 'pending' ? 'Save changes' : 'Continue' }}"
                                    >
                                        {{ $r->status === 'pending' ? 'Edit' : ($r->status === 'pending_cancellation' ? 'Review cancellation' : 'Cancel reservation') }}
                                    </button>
                                @endif
                                @if (in_array($r->status, ['pending', 'pending_cancellation', 'confirmed'], true))
                                <template
                                    id="update-reservation-{{ $r->reservation_id }}"
                                >
                                    <form
                                        method="POST"
                                        action="{{ $role==='owner' ? route('owner.reservations.update',$r->reservation_id) : route('staff.reservations.update',$r->reservation_id) }}"
                                        class="text-start"
                                        data-swal-confirm="Save these reservation changes?"
                                        data-swal-confirm-button="Confirm changes"
                                    >
                                        @csrf
                                        @method ('PATCH')
                                        @if ($r->status === 'pending')
                                        <label
                                            class="form-label"
                                            for="reservation-slot-{{ $r->reservation_id }}"
                                            >Reschedule to</label
                                        >
                                        <select
                                            class="form-select mb-3"
                                            id="reservation-slot-{{ $r->reservation_id }}"
                                            name="slot_id"
                                        >
                                            <option value="">
                                                Keep current slot
                                            </option>
                                            @foreach ($slots as $slot)
                                                <option
                                                    value="{{ $slot->slot_id }}"
                                                    @selected ($r->slot_id==$slot->slot_id)
                                                >
                                                    {{ \Illuminate\Support\Carbon::parse($slot->slot_date)->format('M j') }} {{ substr($slot->start_time,0,5) }} ({{ max(0,$slot->capacity-$slot->reserved_count) }} left)
                                                </option>
                                            @endforeach
                                        </select>
                                        @endif
                                        <label
                                            class="form-label"
                                            for="reservation-status-{{ $r->reservation_id }}"
                                            >Reservation status</label
                                        >
                                        <select
                                            class="form-select mb-3"
                                            id="reservation-status-{{ $r->reservation_id }}"
                                            name="status"
                                            data-reservation-status
                                            required
                                        >
                                            @foreach (array_unique([$r->status, 'cancelled']) as $status)
                                                <option
                                                    value="{{ $status }}"
                                                    @selected ($r->status===$status)
                                                >
                                                    {{ ucfirst($status) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label
                                            class="form-label"
                                            for="reservation-cancel-reason-{{ $r->reservation_id }}"
                                            >Cancellation reason</label
                                        >
                                        <textarea
                                            class="form-control"
                                            id="reservation-cancel-reason-{{ $r->reservation_id }}"
                                            name="cancellation_reason"
                                            maxlength="255"
                                            data-cancellation-reason
                                        >{{ $r->cancellation_reason }}</textarea>
                                    </form>
                                </template>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                No reservations match your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div
            class="d-flex justify-content-between align-items-center flex-wrap gap-2"
        >
            <small>{{ $reservations->total() }} reservations</small
            >{{ $reservations->links() }}
        </div>
    </section>
@endsection
