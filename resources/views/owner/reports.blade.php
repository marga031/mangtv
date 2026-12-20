@extends ('layouts.ownerstaff')

@section ('title', 'Sales & Reports')
@section ('page_title', 'Sales & Reports')

@section ('content')
    <section class="content-card mb-4">
        <div class="section-header">
            <div>
                <h5>Sales and profit &amp; loss</h5>
                <small
                    >Revenue is paid transactions; profit is revenue minus
                    recorded expenses.</small
                >
            </div>
            <button
                class="btn btn-outline-secondary btn-sm"
                type="button"
                onclick="window.print()"
            >
                <i class="bi bi-printer"></i> Print
            </button>
        </div>
        <form
            class="row g-2 align-items-end"
            method="GET"
            action="{{ route('owner.reports.index') }}"
        >
            <div class="col-sm-3">
                <label class="form-label">Quick period</label
                ><select class="form-select" name="period">
                    <option value="daily" @selected ($period === 'daily')>
                        Daily
                    </option>
                    <option value="weekly" @selected ($period === 'weekly')>
                        Weekly
                    </option>
                    <option value="monthly" @selected ($period === 'monthly')>
                        Monthly
                    </option>
                    <option value="yearly" @selected ($period === 'yearly')>
                        Yearly
                    </option>
                    <option value="custom" @selected ($period === 'custom')>
                        Custom dates
                    </option>
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">From</label
                ><input
                    class="form-control"
                    type="date"
                    name="from"
                    value="{{ $from }}"
                    required
                />
            </div>
            <div class="col-sm-3">
                <label class="form-label">To</label
                ><input
                    class="form-control"
                    type="date"
                    name="to"
                    value="{{ $to }}"
                    required
                />
            </div>
            <div class="col-sm-3 d-flex gap-2">
                <button class="btn btn-primary">Apply</button
                ><a
                    class="btn btn-outline-primary"
                    href="{{ route('owner.reports.index', ['period' => 'custom', 'from' => $from, 'to' => $to, 'export' => 'csv']) }}"
                    >Export CSV</a
                >
            </div>
        </form>
    </section>
    <div class="row g-3 mb-4">
        @foreach ([['Revenue','₱'.number_format((float) $sales, 2),'Paid transactions','icon-blue'],['Expenses','₱'.number_format((float) $expenses, 2),'Recorded operating costs','icon-orange'],['Net profit','₱'.number_format((float) ($sales - $expenses), 2),'Revenue minus expenses','icon-green'],['Completed transactions',number_format($analytics['completed_transactions']),'Completed reservations','icon-purple']] as [$label,$value,$hint,$color])
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <div class="card-top">
                        <span>{{ $label }}</span
                        ><i class="bi bi-graph-up {{ $color }}"></i>
                    </div>
                    <h3>{{ $value }}</h3>
                    <small>{{ $hint }}</small>
                </div>
            </div>
        @endforeach
    </div>
    <section class="content-card mb-4" aria-labelledby="sales-estimate-heading">
        <div class="section-header">
            <div>
                <h5 id="sales-estimate-heading">Sales estimate for next month</h5>
                <small>Based on paid sales from {{ $salesForecast['training_start'] }} through {{ $salesForecast['training_end'] }}.</small>
            </div>
        </div>
        <p>{{ $salesForecast['insight'] }}</p>
        @if ($salesForecast['prediction'] !== null)
            <h3>₱{{ number_format($salesForecast['prediction'], 2) }}</h3>
            <small>Estimated sales for {{ $salesForecast['period_label'] }}.</small>
            <div class="chart-wrap mt-3">
                <canvas id="reportSalesForecastChart" aria-label="Past monthly sales and next-month estimate"></canvas>
            </div>
        @endif
    </section>
    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <section class="content-card chart-card">
                <div class="section-header">
                    <div>
                        <h5>Sales trend</h5>
                        <small>Collected sales trend</small>
                        <small class="d-block mt-1">Displays the sales revenue recorded during the selected period.</small>
                    </div>
                </div>
                <div class="chart-wrap">
                    <canvas id="reportRevenueChart"></canvas>
                </div>
            </section>
        </div>
        <div class="col-xl-5">
            <section class="content-card chart-card">
                <div class="section-header">
                    <div>
                        <h5>Popular services</h5>
                        <small>Reservation count by laundry service</small>
                        <small class="d-block mt-1">Shows the distribution of orders across available laundry services.</small>
                    </div>
                </div>
                <div class="chart-wrap">
                    <canvas id="reportServiceChart"></canvas>
                </div>
            </section>
        </div>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-xl-6"><section class="content-card chart-card"><div class="section-header"><div><h5>Expense overview</h5><small class="d-block mt-1">Shows the total business expenses by category.</small></div></div><div class="chart-wrap"><canvas id="reportExpenseChart" aria-label="Expenses by category"></canvas></div></section></div>
        <div class="col-xl-6"><section class="content-card chart-card"><div class="section-header"><div><h5>Profit analysis</h5><small class="d-block mt-1">Displays the estimated profit after deducting expenses from sales.</small></div></div><div class="chart-wrap"><canvas id="reportProfitChart" aria-label="Estimated net profit trend"></canvas></div></section></div>
    </div>
    <section class="content-card mb-4">
        <div class="section-header"><div><h5>Paid payment transactions</h5><small>Collected paid payments for {{ $from }} to {{ $to }}. Showing up to 10 payment records per page.</small></div></div>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Payment reference</th><th>Reservation</th><th>Customer</th><th>Method</th><th>Paid at</th><th>Amount</th></tr></thead><tbody>
        @forelse ($paymentTransactions as $transaction)<tr><td>{{ $transaction->reference ?? '—' }}</td><td>{{ $transaction->reservation_reference ?? '—' }}</td><td>{{ $transaction->customer_name ?? '—' }}</td><td>{{ $transaction->method ? ucfirst(str_replace('_', ' ', $transaction->method)) : '—' }}</td><td>{{ $transaction->recorded_at ? date('M j, Y g:i A', strtotime($transaction->recorded_at)) : '—' }}</td><td>₱{{ number_format((float) $transaction->amount, 2) }}</td></tr>@empty<tr><td colspan="6" class="text-center py-4">No paid transactions in this period.</td></tr>@endforelse
        </tbody></table></div>{{ $paymentTransactions->links() }}
    </section>
    <section class="content-card mb-4">
        <div class="section-header"><div><h5>Completed reservation transactions</h5><small>Completed reservation values for {{ $from }} to {{ $to }}. Kept separate from paid payment transactions, with up to 10 records per page.</small></div></div>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Reservation</th><th>Customer</th><th>Completed at</th><th>Amount</th></tr></thead><tbody>
        @forelse ($completedTransactions as $transaction)<tr><td>{{ $transaction->reservation_reference ?? '—' }}</td><td>{{ $transaction->customer_name ?? '—' }}</td><td>{{ $transaction->recorded_at ? date('M j, Y g:i A', strtotime($transaction->recorded_at)) : '—' }}</td><td>₱{{ number_format((float) $transaction->amount, 2) }}</td></tr>@empty<tr><td colspan="4" class="text-center py-4">No completed reservations in this period.</td></tr>@endforelse
        </tbody></table></div>{{ $completedTransactions->links() }}
    </section>
    <section class="content-card mt-4">
        <div class="section-header">
            <div>
                <h5>Expenses</h5>
                <small>Expenses are not counted as revenue.</small>
            </div>
            <div class="d-flex gap-2">
                <a
                    class="btn btn-sm btn-outline-primary"
                    href="{{ route('owner.expenses.index') }}"
                    >Expense history</a
                ><a class="btn btn-sm btn-primary" href="{{ route('owner.expenses.index') }}">Add expense</a>
            </div>
        </div>
    </section>
    <template id="create-expense-form"
        ><form
            method="POST"
            action="{{ route('owner.expenses.store') }}"
            class="text-start"
            data-swal-confirm="Record this business expense? It will be included in financial reports."
            data-swal-confirm-button="Confirm expense"
        >
            @csrf
            <label class="form-label" for="expense-category">Category</label
            ><input
                class="form-control mb-3"
                id="expense-category"
                name="category"
                maxlength="100"
                value="{{ old('category') }}"
                required
            /><label class="form-label" for="expense-description"
                >Description</label
            ><input
                class="form-control mb-3"
                id="expense-description"
                name="description"
                value="{{ old('description') }}"
                required
            /><label class="form-label" for="expense-amount">Amount (PHP)</label
            ><input
                class="form-control mb-3"
                id="expense-amount"
                name="amount"
                type="number"
                min="0.01"
                step="0.01"
                value="{{ old('amount') }}"
                required
            /><label class="form-label" for="expense-date">Expense date</label
            ><input
                class="form-control"
                id="expense-date"
                name="expense_date"
                type="date"
                value="{{ old('expense_date', today()->toDateString()) }}"
                required
            /></form
    ></template>
@endsection

@push ('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (() => {
            if (!window.Chart) return;
            const data = @json ($analytics);
            const trend = data.sales_trend || [];
            const services = data.service_popularity || [];
            const expenses = data.expense_by_category || [];
            const profit = data.profit_trend || [];
            const hasRevenue = trend.some((item) => Number(item.amount) > 0);
            const hasServiceOrders = services.some(
                (item) => Number(item.orders) > 0,
            );
            const emptyChartMessage = (message, hasData) => ({
                id: "emptyChartMessage",
                afterDraw(chart) {
                    if (hasData) return;
                    const { ctx, chartArea } = chart;
                    if (!chartArea) return;
                    ctx.save();
                    ctx.fillStyle = "#737b84";
                    ctx.font = "14px sans-serif";
                    ctx.textAlign = "center";
                    ctx.textBaseline = "middle";
                    ctx.fillText(
                        message,
                        (chartArea.left + chartArea.right) / 2,
                        (chartArea.top + chartArea.bottom) / 2,
                    );
                    ctx.restore();
                },
            });
            if (@json ($salesForecast['prediction'] !== null)) {
                const forecast = @json ($salesForecast);
                const forecastLabels = forecast.history.map((item) => item.label);
                forecastLabels.push(forecast.period_label);
                new Chart(document.getElementById("reportSalesForecastChart"), {
                    type: "line",
                    data: {
                        labels: forecastLabels,
                        datasets: [
                            {
                                label: "Past sales (PHP)",
                                data: forecast.history.map((item) => item.amount),
                                borderColor: "#79502b",
                                backgroundColor: "rgba(121,80,43,.12)",
                                fill: true,
                                tension: 0.25,
                            },
                            {
                                label: "Estimated sales (PHP)",
                                data: [
                                    ...forecast.history.slice(0, -1).map(() => null),
                                    forecast.history[forecast.history.length - 1].amount,
                                    forecast.prediction,
                                ],
                                borderColor: "#496b8d",
                                borderDash: [6, 4],
                                fill: false,
                                tension: 0,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { title: { display: true, text: "Month" } },
                            y: { beginAtZero: true, title: { display: true, text: "Paid sales (PHP)" } },
                        },
                    },
                });
            }
            new Chart(document.getElementById("reportRevenueChart"), {
                type: "line",
                data: {
                    labels: trend.map((item) => item.label),
                    datasets: [
                        {
                            label: "Revenue (PHP)",
                            data: trend.map((item) => item.amount),
                            borderColor: hasRevenue ? "#79502b" : "#b8bec5",
                            backgroundColor: hasRevenue
                                ? "rgba(121,80,43,.12)"
                                : "rgba(184,190,197,.12)",
                            fill: true,
                            tension: 0.3,
                            pointRadius: hasRevenue ? 2 : 0,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { x: { title: { display: true, text: "Date" } }, y: { beginAtZero: true, title: { display: true, text: "Collected revenue (PHP)" } } },
                },
                plugins: [
                    emptyChartMessage(
                        "No revenue recorded in this period",
                        hasRevenue,
                    ),
                ],
            });
            new Chart(document.getElementById("reportServiceChart"), {
                type: "bar",
                plugins: [
                    emptyChartMessage(
                        "No service orders in this period",
                        hasServiceOrders,
                    ),
                ],
                data: {
                    labels: services.length
                        ? services.map((x) => x.service)
                        : ["No data"],
                    datasets: [
                        {
                            label: "Orders",
                            data: services.length
                                ? services.map((x) => x.orders)
                                : [0],
                            backgroundColor: hasServiceOrders
                                ? "#28704e"
                                : "#d9dee5",
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: "y",
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: "Reservations" } },
                        y: { title: { display: true, text: "Laundry service" } },
                    },
                    plugins: {
                        legend: { display: hasServiceOrders },
                        tooltip: { enabled: hasServiceOrders },
                    },
                },
            });
            new Chart(document.getElementById("reportExpenseChart"), {
                type: "bar",
                data: { labels: expenses.map((item) => item.category), datasets: [{ label: "Expenses (PHP)", data: expenses.map((item) => item.amount), backgroundColor: "#b67830" }] },
                options: { indexAxis: "y", responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, title: { display: true, text: "Expense amount (PHP)" } }, y: { title: { display: true, text: "Category" } } }, plugins: { legend: { display: true } } },
            });
            new Chart(document.getElementById("reportProfitChart"), {
                type: "line",
                data: { labels: profit.map((item) => item.label), datasets: [{ label: "Estimated net profit (PHP)", data: profit.map((item) => item.amount), borderColor: "#28704e", backgroundColor: "rgba(40,112,78,.12)", fill: true, tension: 0.25 }] },
                options: { responsive: true, maintainAspectRatio: false, scales: { x: { title: { display: true, text: "Date" } }, y: { title: { display: true, text: "Estimated net profit (PHP)" } } }, plugins: { legend: { display: true } } },
            });
        })();
    </script>
@endpush
