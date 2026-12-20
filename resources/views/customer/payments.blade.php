@extends ('layouts.app')

@section ('title', 'Payment History | Mang TV Laundry Shop')
@section ('styles')
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
        rel="stylesheet"
    />
    <link
        rel="stylesheet"
        href="{{ asset('css/customer_dashboard.css') }}?v=8"
    />
@endsection

@section ('content')
    <div class="dashboard customer-dashboard customer-shell">
        @include('shared.customer-sidebar')
        <div class="main">
            <nav class="navbar border-bottom">
                <div class="dashboard-toolbar">
                    <span class="toolbar-greeting"
                        ><i class="bi bi-receipt"></i> Payment history</span
                    >
                    @include('shared.customer-toolbar-profile')
                </div>
            </nav>
            <main class="p-3">
                <div class="container-fluid dashboard-content">
                    <header class="page-header">
                        <div>
                            <span class="dashboard-kicker"
                                >YOUR TRANSACTIONS</span
                            >
                            <h1>Payment history</h1>
                            <p>View each payment and print a receipt for your records.</p>
                        </div>
                    </header>
                    <section class="page-card">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Reference</th>
                                        <th>Reservation</th>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Amount</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        <tr>
                                            <td>
                                                <strong
                                                    >{{ $payment->payment_reference ?? 'Payment #'.$payment->payment_id }}</strong
                                                >
                                            </td>
                                            <td>
                                                {{ $payment->reservation_code }}
                                            </td>
                                            <td>
                                                {{ $payment->paid_at ? date('M j, Y g:i A', strtotime($payment->paid_at)) : 'Pending' }}
                                            </td>
                                            <td>
                                                {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                                            </td>
                                            <td>
                                                {{ ucfirst($payment->payment_status) }}
                                            </td>
                                            <td>
                                                ₱{{ number_format((float) $payment->amount, 2) }}
                                            </td>
                                            <td>
                                                <button
                                                    class="btn btn-sm btn-soft"
                                                    type="button"
                                                    data-payment-receipt
                                                    data-reference="{{ $payment->payment_reference ?? 'Payment #'.$payment->payment_id }}"
                                                    data-reservation="{{ $payment->reservation_code }}"
                                                    data-paid-at="{{ $payment->paid_at ? date('M j, Y g:i A', strtotime($payment->paid_at)) : 'Pending' }}"
                                                    data-method="{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}"
                                                    data-status="{{ ucfirst($payment->payment_status) }}"
                                                    data-amount="₱{{ number_format((float) $payment->amount, 2) }}"
                                                >View receipt</button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td
                                                colspan="7"
                                                class="text-center py-4"
                                            >
                                                No payments have been recorded
                                                yet.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $payments->links() }}
                    </section>
                </div>
            </main>
        </div>
    </div>
    <div class="modal fade" id="paymentReceiptModal" tabindex="-1" aria-labelledby="paymentReceiptTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="paymentReceiptTitle">Payment receipt</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="paymentReceiptPrintContent">
                    <div class="text-center border-bottom pb-3 mb-3">
                        <p class="text-uppercase text-muted small fw-bold mb-1">Mang TV Laundry Shop</p>
                        <h3 class="h5 mb-1">Payment receipt</h3>
                        <p class="text-muted mb-0" data-receipt-reference></p>
                    </div>
                    <dl class="row mb-4">
                        <dt class="col-6">Reservation</dt>
                        <dd class="col-6 text-end" data-receipt-reservation></dd>
                        <dt class="col-6">Paid on</dt>
                        <dd class="col-6 text-end" data-receipt-paid-at></dd>
                        <dt class="col-6">Payment method</dt>
                        <dd class="col-6 text-end" data-receipt-method></dd>
                        <dt class="col-6">Status</dt>
                        <dd class="col-6 text-end" data-receipt-status></dd>
                    </dl>
                    <div class="d-flex justify-content-between border-top pt-3">
                        <strong>Amount paid</strong>
                        <strong data-receipt-amount></strong>
                    </div>
                    <p class="small text-muted text-center mt-4 mb-0">Keep this receipt for your records.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="printPaymentReceipt">Print receipt</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section ('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/crud_modals.js') }}?v=6"></script>
    <script src="{{ asset('js/customer_dashboard.js') }}?v=2"></script>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const modalElement = document.getElementById("paymentReceiptModal");
            if (!modalElement || !window.bootstrap?.Modal) return;

            const fields = {
                reference: modalElement.querySelector("[data-receipt-reference]"),
                reservation: modalElement.querySelector("[data-receipt-reservation]"),
                paidAt: modalElement.querySelector("[data-receipt-paid-at]"),
                method: modalElement.querySelector("[data-receipt-method]"),
                status: modalElement.querySelector("[data-receipt-status]"),
                amount: modalElement.querySelector("[data-receipt-amount]"),
            };

            document.querySelectorAll("[data-payment-receipt]").forEach((button) => {
                button.addEventListener("click", () => {
                    fields.reference.textContent = button.dataset.reference || "";
                    fields.reservation.textContent = button.dataset.reservation || "";
                    fields.paidAt.textContent = button.dataset.paidAt || "Pending";
                    fields.method.textContent = button.dataset.method || "";
                    fields.status.textContent = button.dataset.status || "";
                    fields.amount.textContent = button.dataset.amount || "₱0.00";
                    window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            });

            document.getElementById("printPaymentReceipt")?.addEventListener("click", () => {
                document.body.classList.add("printing-payment-receipt");
                window.print();
            });
            window.addEventListener("afterprint", () => {
                document.body.classList.remove("printing-payment-receipt");
            });
        })();
    </script>
@endsection
