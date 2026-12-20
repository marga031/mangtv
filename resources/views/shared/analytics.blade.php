<section class="content-card analytics-panel mb-4" aria-labelledby="analytics-heading">
    <div class="section-header">
        <div>
            <h5 id="analytics-heading">Business analytics</h5>
            <small>Live database totals for the selected period.</small>
        </div>
        <form class="d-flex flex-wrap gap-2 align-items-end" method="GET" action="{{ auth()->user()->role === 'owner' ? route('owner.dashboard') : route('staff.dashboard') }}">
            <label class="small text-muted">Period
                <select class="form-select form-select-sm" name="period" aria-label="Analytics period">
                    @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $value => $label)
                        <option value="{{ $value }}" @selected (($period ?? 'monthly') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-sm btn-primary" type="submit">Apply</button>
        </form>
    </div>
    <div class="row g-3 mb-4">
        @if (auth()->user()->role === 'owner')
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <div class="card-top"><span>Total revenue</span><i class="bi bi-cash-stack icon-blue"></i></div>
                    <h3>₱{{ number_format((float) $analytics['revenue'], 2) }}</h3>
                    <small>Paid payments</small>
                </div>
            </div>
        @else
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <div class="card-top"><span>Total reservations</span><i class="bi bi-calendar-check icon-blue"></i></div>
                    <h3>{{ number_format($analytics['total_orders']) }}</h3>
                    <small>Reservations in this period</small>
                </div>
            </div>
        @endif
        @foreach ([
            ['Completed transactions', number_format($analytics['completed_transactions']), 'Completed transactions', 'bi-check2-circle'],
            ['Ongoing reservations', number_format($analytics['ongoing_orders']), 'Confirmed or late', 'bi-water'],
        ] as [$label, $value, $hint, $icon])
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="summary-card h-100">
                    <div class="card-top"><span>{{ $label }}</span><i class="bi {{ $icon }} icon-blue"></i></div>
                    <h3>{{ $value }}</h3>
                    <small>{{ $hint }}</small>
                </div>
            </div>
        @endforeach
    </div>
    <div class="row g-3">
        @if (auth()->user()->role === 'owner')
            <div class="col-xl-7">
                <div class="chart-card">
                    <div class="section-header">
                        <div>
                            <h6>Collected sales</h6>
                            <small class="d-block mt-1">Displays the sales revenue recorded during the selected period.</small>
                            @if (!empty($analytics['sales_insight']))
                                <p class="chart-conclusion chart-conclusion--{{ $analytics['sales_insight_tone'] ?? 'secondary' }}">
                                    <i class="bi bi-lightbulb" aria-hidden="true"></i>
                                    <span><strong>Broad conclusion:</strong> {{ $analytics['sales_insight'] }}</span>
                                </p>
                            @endif
                        </div>
                    </div>
                    <div class="chart-wrap"><canvas id="revenueTrendChart" aria-label="Revenue trend chart"></canvas></div>
                </div>
            </div>
            <div class="col-12">
                <div class="chart-card">
                    <div class="section-header">
                        <div>
                            <h6>Sales estimate for next month</h6>
                            <small>Based on paid sales from {{ $analytics['sales_forecast']['training_start'] }} through {{ $analytics['sales_forecast']['training_end'] }}.</small>
                            <p class="chart-conclusion chart-conclusion--secondary">
                                <i class="bi bi-lightbulb" aria-hidden="true"></i>
                                <span>{{ $analytics['sales_forecast']['insight'] }}</span>
                            </p>
                            @if ($analytics['sales_forecast']['prediction'] !== null)
                                <h4>₱{{ number_format($analytics['sales_forecast']['prediction'], 2) }}</h4>
                                <small>Estimated sales for {{ $analytics['sales_forecast']['period_label'] }}.</small>
                            @endif
                        </div>
                    </div>
                    @if ($analytics['sales_forecast']['prediction'] !== null)
                        <div class="chart-wrap"><canvas id="salesForecastChart" aria-label="Past monthly sales and next-month estimate"></canvas></div>
                    @endif
                </div>
            </div>
        @endif
        <div class="{{ auth()->user()->role === 'owner' ? 'col-xl-5' : 'col-xl-6' }}">
            <div class="chart-card">
                <div class="section-header">
                    <div>
                        <h6>Reservation statuses</h6>
                        <small class="d-block mt-1">Displays the number of customer reservations recorded.</small>
                        @if (auth()->user()->role === 'owner' && !empty($analytics['reservation_status_insight']))
                            <p class="chart-conclusion chart-conclusion--{{ $analytics['reservation_status_insight_tone'] ?? 'secondary' }}">
                                <i class="bi bi-lightbulb" aria-hidden="true"></i>
                                <span><strong>Broad conclusion:</strong> {{ $analytics['reservation_status_insight'] }}</span>
                            </p>
                        @endif
                    </div>
                </div>
                <div class="chart-wrap chart-wrap--small"><canvas id="orderStatusChart" aria-label="Reservation status chart"></canvas></div>
            </div>
        </div>
        <div class="{{ auth()->user()->role === 'owner' ? 'col-12' : 'col-xl-6' }}">
            <div class="chart-card">
                <div class="section-header">
                    <div>
                        <h6>Service popularity</h6>
                        <small>Reservations by laundry service @if (auth()->user()->role === 'owner') with collected sales shown for each service. @endif</small>
                        <small class="d-block mt-1">Shows the distribution of orders across available laundry services.</small>
                        @if (auth()->user()->role === 'owner' && !empty($analytics['service_insight']))
                            <p class="chart-conclusion chart-conclusion--{{ $analytics['service_insight_tone'] ?? 'secondary' }}">
                                <i class="bi bi-lightbulb" aria-hidden="true"></i>
                                <span><strong>Broad conclusion:</strong> {{ $analytics['service_insight'] }}</span>
                            </p>
                        @endif
                    </div>
                </div>
                @if (count($analytics['service_popularity']))
                    <div class="chart-wrap"><canvas id="servicePopularityChart" aria-label="Service popularity chart"></canvas></div>
                @else
                    <p class="empty-state mb-0">No service reservations exist in this period.</p>
                @endif
            </div>
        </div>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    (() => {
        if (!window.Chart) return;
        const analytics = @json ($analytics);
        const isOwner = @json (auth()->user()->role === 'owner');
        const colors = ["#79502b", "#28704e", "#496b8d", "#b67830", "#8b5cf6", "#6b7280"];
        const trend = analytics.sales_trend || [];
        const trendCanvas = document.getElementById("revenueTrendChart");
        if (trendCanvas) {
            new Chart(trendCanvas, {
                type: "line",
                data: {
                    labels: trend.map((item) => item.label),
                    datasets: [{
                        label: "Revenue (PHP)",
                        data: trend.map((item) => item.amount),
                        borderColor: "#79502b",
                        backgroundColor: "rgba(121,80,43,.12)",
                        fill: true,
                        tension: 0.3,
                    }],
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { x: { title: { display: true, text: "Date" } }, y: { beginAtZero: true, title: { display: true, text: "Revenue (PHP)" } } }, plugins: { legend: { display: true } } },
            });
        }
        const forecast = analytics.sales_forecast;
        const forecastCanvas = document.getElementById("salesForecastChart");
        if (forecastCanvas && forecast) {
            const labels = forecast.history.map((item) => item.label);
            labels.push(forecast.period_label);
            new Chart(forecastCanvas, {
                type: "line",
                data: {
                    labels,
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
        const statuses = analytics.status_breakdown || [];
        const hasStatusData = statuses.length > 0;
        new Chart(document.getElementById("orderStatusChart"), {
            type: "doughnut",
            data: {
                labels: hasStatusData ? statuses.map((item) => item.status.replaceAll("_", " ")) : ["No data"],
                datasets: [{
                    data: hasStatusData ? statuses.map((item) => item.count) : [1],
                    backgroundColor: hasStatusData ? colors : ["#d9dee5"],
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: hasStatusData, position: "bottom" }, tooltip: { enabled: hasStatusData } },
            },
        });
        const services = analytics.service_popularity || [];
        const serviceCanvas = document.getElementById("servicePopularityChart");
        if (serviceCanvas) {
            const serviceDatasets = [{
                label: isOwner ? "Services" : "Reservations",
                data: services.map((item) => item.orders),
                backgroundColor: "#28704e",
            }];
            if (isOwner) {
                serviceDatasets.push({
                    label: "Revenue (PHP)",
                    data: services.map((item) => item.revenue),
                    backgroundColor: "#b67830",
                    yAxisID: "yRevenue",
                });
            }
            new Chart(serviceCanvas, {
                type: "bar",
                data: { labels: services.map((item) => item.service), datasets: serviceDatasets },
                options: { responsive: true, maintainAspectRatio: false, scales: { x: { title: { display: true, text: "Laundry service" } }, y: { beginAtZero: true, title: { display: true, text: "Reservations" } }, ...(isOwner ? { yRevenue: { beginAtZero: true, position: "right", grid: { drawOnChartArea: false }, title: { display: true, text: "Revenue (PHP)" } } } : {}) } },
            });
        }
    })();
</script>
