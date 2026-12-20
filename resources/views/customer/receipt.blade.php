<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Receipt {{ $receipt->payment_reference }}</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
            }
            .receipt {
                box-shadow: none !important;
                border: 0 !important;
            }
        }

        .receipt {
            width: 100%;
            overflow-wrap: anywhere;
        }

        .receipt dd {
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .no-print {
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        @media (max-width: 480px) {
            .receipt {
                padding: 1.1rem !important;
            }

            .receipt h1 {
                font-size: 1.35rem;
            }

            .no-print .btn {
                min-height: 44px;
            }
        }
    </style>
</head>
<body class="bg-light">
    <main class="container py-5" style="max-width: 680px">
        <div
            class="d-flex justify-content-between align-items-center mb-3 no-print"
        >
            <a href="{{ route('customer.payments.index') }}"
                >← Payment history</a
            ><button class="btn btn-primary" onclick="window.print()">
                Print receipt
            </button>
        </div>
        <article class="receipt bg-white border rounded-4 shadow-sm p-4">
            <div class="text-center border-bottom pb-3 mb-3">
                <p class="text-uppercase text-muted small fw-bold mb-1">Mang TV Laundry Shop</p>
                <h1 class="h3 mb-0">Payment receipt</h1>
                <p class="text-muted mb-0">{{ $receipt->payment_reference }}</p>
            </div>
            <dl class="row mb-4">
                <dt class="col-6">Reservation</dt>
                <dd class="col-6 text-end">{{ $receipt->reservation_code }}</dd>
                <dt class="col-6">Paid on</dt>
                <dd class="col-6 text-end">
                    {{ $receipt->paid_at ? date('M j, Y g:i A', strtotime($receipt->paid_at)) : 'Pending' }}
                </dd>
                <dt class="col-6">Payment method</dt>
                <dd class="col-6 text-end">
                    {{ ucfirst(str_replace('_', ' ', $receipt->payment_method)) }}
                </dd>
                <dt class="col-6">Status</dt>
                <dd class="col-6 text-end">
                    {{ ucfirst($receipt->payment_status) }}
                </dd>
            </dl>
            <div class="d-flex justify-content-between border-top pt-3">
                <strong>Amount paid</strong
                ><strong
                    >₱{{ number_format((float) $receipt->amount, 2) }}</strong
                >
            </div>
            <p class="small text-muted text-center mt-4 mb-0">Keep this receipt for your records.</p>
        </article>
    </main>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
</body>
</html>
