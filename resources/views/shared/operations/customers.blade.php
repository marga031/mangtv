@extends ('layouts.ownerstaff')
@section ('title','Customers')
@section ('page_title','Customers')
@section ('content')
    @php ($role = auth()->user()->role)
    <section class="content-card">
        <div class="section-header">
            <div>
                <h5>Customer directory</h5>
                <small>Customer contact details and recent activity.</small>
            </div>
        </div>
        <form class="table-filters mb-3" method="GET">
            <input
                class="form-control form-control-sm"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search name, email, or phone"
            /><select class="form-select form-select-sm" name="sort">
                <option value="name">Name</option>
                <option value="email" @selected (request("sort")==="email")>
                    Email
                </option>
                <option value="joined" @selected (request("sort")==="joined")>
                    Joined
                </option></select
            ><select class="form-select form-select-sm" name="direction">
                <option
                    value="asc"
                    @selected (request("direction", "asc")==="asc")
                >
                    A to Z
                </option>
                <option value="desc" @selected (request("direction")==="desc")>
                    Z to A
                </option></select
            ><button class="btn btn-primary btn-sm">Search</button
            ><a
                class="btn btn-outline-secondary btn-sm"
                href="{{ route($role.'.customers.index') }}"
                >Clear</a
            >
        </form>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Account since</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $c)
                        <tr>
                            <td><strong>{{ $c->full_name }}</strong></td>
                            <td>{{ $c->email }}</td>
                            <td>{{ $c->phone ?? '—' }}</td>
                            <td>{{ $c->address ?? '—' }}</td>
                            <td>
                                {{ \Illuminate\Support\Carbon::parse($c->created_at)->format('M j, Y') }}
                            </td>
                            <td>
                                <a
                                    class="btn btn-sm btn-outline-primary"
                                    href="{{ route($role.'.customers.show',$c->customer_id) }}"
                                    >History</a
                                >
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                No customers match your search.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div
            class="d-flex justify-content-between align-items-center flex-wrap gap-2"
        >
            <small>{{ $customers->total() }} customers</small
            >{{ $customers->links() }}
        </div>
    </section>
@endsection
