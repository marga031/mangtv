@extends ('layouts.ownerstaff')
@section ('title','Shop Settings & Staff Accounts')
@section ('page_title','Shop Settings & Staff Accounts')
@section ('content')
    @php ($hours = $settings?->operating_hours ? json_decode($settings->operating_hours,true) : [])
    <section class="content-card">
        <div class="section-header">
            <div>
                <h5>Shop information</h5>
                <small
                    >These settings are saved in the application
                    database.</small
                >
            </div>
            <button
                class="btn btn-primary"
                type="button"
                data-swal-form-target="#shop-settings-form"
                data-swal-title="Update shop information"
                data-swal-confirm-button="Save settings"
            >
                Edit shop settings
            </button>
        </div>
    </section>
    <template id="shop-settings-form">
        <form
            method="POST"
            action="{{ route('owner.settings.update') }}"
            class="text-start"
            data-swal-confirm="Save these shop settings? The changes will apply across the system."
            data-swal-confirm-button="Confirm settings"
        >
            @csrf
            @method ('PUT')
            <label class="form-label" for="shop-name">Shop name</label>
            <input
                class="form-control mb-3"
                id="shop-name"
                name="shop_name"
                maxlength="150"
                value="{{ old('shop_name',$settings->shop_name ?? 'Mang TV Laundry Shop') }}"
                required
            />
            <label class="form-label" for="shop-phone">Phone</label>
            <input
                class="form-control mb-3"
                id="shop-phone"
                name="phone"
                value="{{ old('phone',$settings->phone ?? '') }}"
            />
            <label class="form-label" for="shop-email">Email</label>
            <input
                class="form-control mb-3"
                id="shop-email"
                type="email"
                name="email"
                value="{{ old('email',$settings->email ?? '') }}"
            />
            <label class="form-label" for="shop-address">Address</label>
            <textarea
                class="form-control mb-3"
                id="shop-address"
                name="address"
                rows="2"
                >{{ old('address',$settings->address ?? '') }}</textarea
            >
            <h6>Operating hours</h6>
            @foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                <label
                    class="form-label"
                    for="shop-hours-{{ strtolower($day) }}"
                    >{{ $day }}</label
                >
                <input
                    class="form-control mb-3"
                    id="shop-hours-{{ strtolower($day) }}"
                    name="hours[{{ strtolower($day) }}]"
                    placeholder="Closed or 8:00 AM–6:00 PM"
                    value="{{ old('hours.'.strtolower($day),$hours[strtolower($day)] ?? '') }}"
                />
            @endforeach</form
    ></template>
    @include ('owner.partials.staff-accounts')
@endsection
