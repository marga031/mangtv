@extends ('layouts.ownerstaff')
@section ('title','Customer Profile')
@section ('page_title','Customer Profile')
@section ('content')
    @php ($role = auth()->user()->role)
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h4 mb-1">{{ $customer->full_name }}</h2>
            <p class="text-muted mb-0">{{ $customer->email }} · {{ $customer->phone ?? 'No phone' }} · {{ $customer->address ?? 'No address' }}</p>
        </div>
        <a
            class="btn btn-outline-secondary"
            href="{{ route($role.'.customers.index') }}"
            >Back to customers</a
        >
    </div>
    <section class="content-card mb-4">
        <div class="section-header">
            <div><h5>Reservation history</h5></div>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $r)
                        <tr>
                            <td>{{ $r->reservation_code }}</td>
                            <td>{{ $r->reservation_date }}</td>
                            <td>
                                {{ $r->start_time ?? '-' }} - {{ $r->end_time ?? '-' }}
                            </td>
                            <td>{{ ucfirst($r->status) }}</td>
                            <td>{{ $r->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">
                                No reservations.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
