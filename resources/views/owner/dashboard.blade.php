@extends ('layouts.ownerstaff')
@section ('title','Owner Dashboard')
@section ('page_title','Owner Dashboard')
@section ('content')
    <section class="welcome-section shop-hero">
        <div>
            <span class="hero-kicker"
                ><i class="bi bi-stars"></i> BUSINESS OVERVIEW</span
            >
            <p class="welcome-date">{{ now()->format('l, F j, Y') }}</p>
            <h2>Welcome back, {{ auth()->user()->full_name }}</h2>
            <p>Shop activity and performance at a glance.</p>
        </div>
    </section>
    <section class="row g-3 mb-4">
        @foreach ([['Today reservations',$stats['todayReservations'],'bi-calendar-check','icon-purple'],['Customers',$stats['customers'],'bi-people','icon-orange'],['Monthly revenue','₱'.number_format((float)$stats['monthlyRevenue'],2),'bi-graph-up-arrow','icon-green'],['Today payments','₱'.number_format((float)$stats['todaySales'],2),'bi-cash-stack','icon-blue']] as [$label,$value,$icon,$color])
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="summary-card">
                    <div class="card-top">
                        <span>{{ $label }}</span
                        ><i class="bi {{ $icon }} {{ $color }}"></i>
                    </div>
                    <h3>{{ $value }}</h3>
                    <small>Live database totals</small>
                </div>
            </div>
        @endforeach
    </section>
    <div class="row g-3">
        <div class="col-xl-7">
            <section class="content-card">
                <div class="section-header">
                    <div>
                        <h5>Recent reservations</h5>
                        <small>Latest customer bookings</small>
                    </div>
                    <a
                        class="btn btn-sm btn-outline-primary"
                        href="{{ route('owner.reservations.index') }}"
                        >View all</a
                    >
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reservations as $r)
                                <tr>
                                    <td>{{ $r->reservation_code }}</td>
                                    <td>
                                        {{ $r->customer_name ?? 'Customer' }}
                                    </td>
                                    <td>{{ $r->reservation_date }}</td>
                                    <td>
                                        <span
                                            class="status status-{{ Str::slug($r->status) }}"
                                            >{{ ucfirst(str_replace('_',' ',$r->status)) }}</span
                                        >
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4">
                                        No reservations yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="content-card">
                <div class="section-header">
                    <div>
                        <h5>Recent activity</h5>
                        <small>Recorded staff and owner actions</small>
                    </div>
                </div>
                <div class="activity-list">
                    @forelse ($activities as $activity)
                        <div class="activity-row">
                            <span class="activity-dot"></span>
                            <div>
                                <strong
                                    >{{ Str::headline($activity->action) }}</strong
                                ><small
                                    class="d-block"
                                    >{{ $activity->details }}</small
                                ><small
                                    >{{ $activity->full_name ?? 'System' }} Â· {{ \Illuminate\Support\Carbon::parse($activity->created_at)->diffForHumans() }}</small
                                >
                            </div>
                        </div>
                    @empty
                        <p class="empty-state">No activity has been recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
    @include ('shared.analytics')
@endsection
