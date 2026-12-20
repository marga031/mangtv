@extends ('layouts.ownerstaff')
@section ('title','Services & Pricing')
@section ('page_title','Services & Pricing')
@section ('content')
    <section class="content-card mb-4">
        <div class="section-header">
            <div>
                <h5>Service catalog</h5>
                <small>{{ $services->total() }} services</small>
            </div>
            <button
                class="btn btn-primary"
                type="button"
                data-swal-form-target="#create-service-form"
                data-swal-title="Add a service"
                data-swal-confirm-button="Add service"
            >
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add service
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle service-catalog-table">
                <colgroup>
                    <col class="service-column" />
                    <col class="type-column" />
                    <col class="pricing-column" />
                    <col class="status-column" />
                    <col class="actions-column" />
                </colgroup>
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Type</th>
                        <th>Pricing</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($services as $s)
                        <tr>
                            <td>
                                <strong>{{ $s->service_name }}</strong
                                ><small
                                    class="d-block text-muted"
                                    >{{ $s->description }}</small
                                >
                            </td>
                            <td>
                                {{ ucfirst(str_replace('_',' ',$s->service_type ?? 'other')) }}
                            </td>
                            <td>
                                <small
                                    >Base price (up to 7 kg): PHP {{ number_format((float)$s->price,2) }}<br />Above
                                    7 kg: PHP 50 per additional kg</small
                                >
                            </td>
                            <td>
                                <span
                                    class="status status-{{ $s->status==='active'?'confirmed':'cancelled' }}"
                                    >{{ ucfirst($s->status) }}</span
                                >
                            </td>
                            <td class="service-actions-cell">
                                <div class="d-flex flex-wrap gap-2">
                                <button
                                    class="btn btn-sm btn-outline-primary"
                                    type="button"
                                    data-swal-form-target="#edit-service-{{ $s->service_id }}"
                                    data-swal-title="Edit {{ $s->service_name }}"
                                    data-swal-confirm-button="Save changes"
                                >
                                    Edit
                                </button>
                                <form
                                    method="POST"
                                    action="{{ route('owner.services.delete',$s->service_id) }}"
                                    data-swal-confirm="Deactivate this service?"
                                    data-swal-confirm-button="Deactivate"
                                >
                                    @csrf
                                    @method ('DELETE')
                                    <button
                                        class="btn btn-sm btn-outline-danger"
                                        type="submit"
                                    >
                                        Deactivate
                                    </button>
                                </form>
                                </div>
                                <template
                                    id="edit-service-{{ $s->service_id }}"
                                >
                                    <form
                                        method="POST"
                                        action="{{ route('owner.services.update',$s->service_id) }}"
                                        class="text-start"
                                        data-swal-confirm="Save these service changes? They affect the options customers can book."
                                        data-swal-confirm-button="Confirm changes"
                                    >
                                        @csrf
                                        @method ('PUT')
                                        <input
                                            type="hidden"
                                            name="service_name"
                                            value="{{ $s->service_name }}"
                                        />
                                        <input
                                            type="hidden"
                                            name="description"
                                            value="{{ $s->description }}"
                                        />
                                        <input
                                            type="hidden"
                                            name="pricing_method"
                                            value="{{ $s->pricing_method }}"
                                        />
                                        <label
                                            class="form-label"
                                            for="edit-service-type-{{ $s->service_id }}"
                                            >Service type</label
                                        >
                                        <select
                                            class="form-select mb-3"
                                            id="edit-service-type-{{ $s->service_id }}"
                                            name="service_type"
                                            required
                                        >
                                            @foreach (['full_service'=>'Full Service','self_service'=>'Self Service','linen'=>'Linen','comforter'=>'Comforter','rush'=>'Rush Service','other'=>'Other'] as $type=>$label)
                                                <option
                                                    value="{{ $type }}"
                                                    @selected (($s->service_type ?? 'other')===$type)
                                                >
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label
                                            class="form-label"
                                            for="edit-service-price-{{ $s->service_id }}"
                                            >Base price for up to 7 kg
                                            (PHP)</label
                                        >
                                        <input
                                            class="form-control mb-3"
                                            id="edit-service-price-{{ $s->service_id }}"
                                            name="price"
                                            type="number"
                                            min="0"
                                            step="1"
                                            value="{{ $s->price }}"
                                            required
                                        />
                                        <label
                                            class="form-label"
                                            for="edit-service-status-{{ $s->service_id }}"
                                            >Availability</label
                                        >
                                        <select
                                            class="form-select"
                                            id="edit-service-status-{{ $s->service_id }}"
                                            name="status"
                                            required
                                        >
                                            <option
                                                value="active"
                                                @selected ($s->status==='active')
                                            >
                                                Active
                                            </option>
                                            <option
                                                value="inactive"
                                                @selected ($s->status==='inactive')
                                            >
                                                Inactive
                                            </option>
                                        </select>
                                    </form>
                                </template>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">
                                No services configured.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $services->links() }}
    </section>
    <template id="create-service-form">
        <form method="POST" action="{{ route('owner.services.store') }}" class="text-start">
            @csrf
            <label class="form-label" for="new-service-name">Service name</label>
            <input class="form-control mb-3" id="new-service-name" name="service_name" maxlength="120" required />

            <label class="form-label" for="new-service-description">Description</label>
            <textarea class="form-control mb-3" id="new-service-description" name="description" maxlength="1000" rows="2"></textarea>

            <label class="form-label" for="new-service-type">Service type</label>
            <select class="form-select mb-3" id="new-service-type" name="service_type" required>
                @foreach (['full_service'=>'Full Service','self_service'=>'Self Service','linen'=>'Linen','comforter'=>'Comforter','rush'=>'Rush Service','other'=>'Other'] as $type=>$label)
                    <option value="{{ $type }}">{{ $label }}</option>
                @endforeach
            </select>

            <label class="form-label" for="new-service-pricing">Pricing method</label>
            <select class="form-select mb-3" id="new-service-pricing" name="pricing_method" required>
                <option value="fixed">Fixed price</option>
                <option value="per_kg">Per kilogram</option>
            </select>

            <label class="form-label" for="new-service-price">Base price (PHP)</label>
            <input class="form-control mb-3" id="new-service-price" name="price" type="number" min="0" step="0.01" required />

            <label class="form-label" for="new-service-premium-price">Price for 8–8.5 kg (optional)</label>
            <input class="form-control mb-3" id="new-service-premium-price" name="price_8_to_8_5" type="number" min="0" step="0.01" />

            <input type="hidden" name="status" value="active" />
        </form>
    </template>
@endsection
