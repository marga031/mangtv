@extends ('layouts.ownerstaff')
@section ('title', 'Reservation Slots')
@section ('page_title', 'Reservation Slots')
@section ('content')
    <section class="content-card mb-4">
        <div class="section-header">
            <div>
                <h5>Manage customer booking times</h5>
                <small
                    >Add time slots for a day, adjust their capacity, or close
                    them to new reservations. A maximum of 20 reservations per
                    day still applies.</small
                >
            </div>
            <button
                class="btn btn-primary"
                type="button"
                data-swal-form-target="#create-slot-form"
                data-swal-title="Add a time slot"
                data-swal-confirm-button="Add slot"
            >
                Add time slot
            </button>
        </div>
        <form
            method="GET"
            action="{{ route('owner.slots.index') }}"
            class="row g-2 align-items-end mb-4"
        >
            <div class="col-sm-4 col-md-3">
                <label for="slot-date-filter" class="form-label"
                    >Reservation date</label
                >
                <input
                    id="slot-date-filter"
                    class="form-control"
                    type="date"
                    name="date"
                    value="{{ $date }}"
                />
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">
                    Show slots
                </button>
            </div>
        </form>
    </section>
    <section class="content-card">
        <div class="section-header">
            <div>
                <h5>
                    Slots for {{ \Illuminate\Support\Carbon::parse($date)->format('l, M j, Y') }}
                </h5>
                <small
                    >Changes to open slots are reflected in customer
                    availability immediately.</small
                >
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Reservations</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Update slot</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($slots as $slot)
                        @php ($remaining = max(0, (int) $slot->capacity - $slot->active_count))
                        <tr>
                            <td>
                                {{ \Illuminate\Support\Carbon::parse($slot->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($slot->end_time)->format('g:i A') }}
                            </td>
                            <td>
                                {{ $slot->active_count }} / {{ $slot->capacity }}
                            </td>
                            <td>
                                {{ $slot->status === 'closed' ? 'Closed' : $remaining }}
                            </td>
                            <td>
                                <span
                                    class="status status-{{ \Illuminate\Support\Str::slug($slot->status) }}"
                                    >{{ ucfirst($slot->status) }}</span
                                >
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        type="button"
                                        data-swal-form-target="#edit-slot-{{ $slot->slot_id }}"
                                        data-swal-title="Update reservation slot"
                                        data-swal-confirm-button="Save changes"
                                    >
                                        Edit
                                    </button>
                                    <form
                                        method="POST"
                                        action="{{ route('owner.slots.destroy', $slot->slot_id) }}"
                                        data-swal-confirm="Move this unused reservation slot to the archive? It will be permanently removed after the recovery period."
                                        data-swal-confirm-button="Delete slot"
                                    >
                                        @csrf
                                        @method ('DELETE')
                                        <input
                                            type="hidden"
                                            name="date"
                                            value="{{ $date }}"
                                        />
                                        <button
                                            class="btn btn-sm btn-outline-danger"
                                            type="submit"
                                        >
                                            Delete
                                        </button>
                                    </form>
                                    <template
                                        id="edit-slot-{{ $slot->slot_id }}"
                                    >
                                        <form
                                            method="POST"
                                            action="{{ route('owner.slots.update', $slot->slot_id) }}"
                                            class="text-start"
                                            data-swal-confirm="Save these reservation slot changes? Closing the slot may affect future bookings."
                                            data-swal-confirm-button="Confirm changes"
                                        >
                                            @csrf
                                            @method ('PATCH')
                                            <input
                                                type="hidden"
                                                name="date"
                                                value="{{ $date }}"
                                            />
                                            <label
                                                class="form-label"
                                                for="capacity-{{ $slot->slot_id }}"
                                                >Capacity</label
                                            >
                                            <input
                                                class="form-control mb-3"
                                                id="capacity-{{ $slot->slot_id }}"
                                                type="number"
                                                name="capacity"
                                                min="1"
                                                max="20"
                                                value="{{ $slot->capacity }}"
                                                required
                                            />
                                            <label
                                                class="form-label"
                                                for="status-{{ $slot->slot_id }}"
                                                >Slot status</label
                                            >
                                            <select
                                                class="form-select"
                                                id="status-{{ $slot->slot_id }}"
                                                name="status"
                                                required
                                            >
                                                <option
                                                    value="available"
                                                    @selected ($slot->status !== 'closed')
                                                >
                                                    Open
                                                </option>
                                                <option
                                                    value="closed"
                                                    @selected ($slot->status === 'closed')
                                                >
                                                    Closed
                                                </option>
                                            </select>
                                        </form>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">
                                No reservation slots are configured for this
                                date.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <template id="create-slot-form">
        <form
            method="POST"
            action="{{ route('owner.slots.store') }}"
            class="text-start"
        >
            @csrf
            <input type="hidden" name="date" value="{{ $date }}" />
            <label class="form-label" for="slot-start-time">Start time</label>
            <input
                class="form-control mb-3"
                id="slot-start-time"
                type="time"
                name="start_time"
                value="{{ old('start_time') }}"
                required
            />
            <label class="form-label" for="slot-end-time">End time</label>
            <input
                class="form-control mb-3"
                id="slot-end-time"
                type="time"
                name="end_time"
                value="{{ old('end_time') }}"
                required
            />
            <label class="form-label" for="slot-capacity">Capacity</label>
            <input
                class="form-control"
                id="slot-capacity"
                type="number"
                name="capacity"
                min="1"
                max="20"
                value="{{ old('capacity', 5) }}"
                required
            /></form
    ></template>
@endsection
