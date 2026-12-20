@extends ('layouts.ownerstaff')
@section ('title','Staff Dashboard')
@section ('page_title','Staff Dashboard')
@section ('content')
    <section class="welcome-section shop-hero">
        <div>
            <span class="hero-kicker"><i class="bi bi-water"></i> SHOP OPERATIONS</span>
            <p class="welcome-date">{{ now()->format('l, F j, Y') }}</p>
            <h2>Welcome back, {{ auth()->user()->full_name }}</h2>
            <p>Shop activity and reservations at a glance.</p>
        </div>
    </section>
    <section class="row g-3 mb-4">
        @foreach ([['Today reservations',$stats['todayReservations'],'bi-calendar-check','icon-purple'],['Active reservations',$stats['activeReservations'],'bi-water','icon-green'],['Customers',$stats['customers'],'bi-people','icon-blue']] as [$label,$value,$icon,$color])
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="summary-card">
                    <div class="card-top">
                        <span>{{ $label }}</span>
                        <i class="bi {{ $icon }} {{ $color }}"></i>
                    </div>
                    <h3>{{ $value }}</h3>
                    <small>Live database totals</small>
                </div>
            </div>
        @endforeach
    </section>
    <section class="content-card mb-4">
        <div class="section-header">
            <div>
                <h5>Recent reservations</h5>
                <small>Latest customer bookings</small>
            </div>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('staff.reservations.index') }}">View all</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Reference</th><th>Customer</th><th>Date</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $r)
                        <tr>
                            <td>{{ $r->reservation_code }}</td>
                            <td>{{ $r->customer_name ?? 'Customer' }}</td>
                            <td>{{ $r->reservation_date }}</td>
                            <td><span class="status status-{{ Str::slug($r->status) }}">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4">No reservations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @include ('shared.analytics')
@endsection
