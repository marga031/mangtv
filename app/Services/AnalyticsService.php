<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function dashboard(string $period = 'monthly', ?string $from = null, ?string $to = null): array
    {
        $range = $this->resolveRange($period, $from, $to);
        $start = $range['start'];
        $end = $range['end'];
        $periodIncomplete = $end->gt(now());
        if ($periodIncomplete) {
            $end = now();
        }

        $payments = DB::table('payments')
            ->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')
            ->where('payment_status', 'paid')
            ->where('payment_type', '<>', 'refund')
            ->where('reservations.status', '<>', 'cancelled')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['payments.amount', 'payments.paid_at', 'payments.reservation_id']);

        $reservations = DB::table('reservations')
            ->whereBetween('reservation_date', [$start, $end])
            ->get([
                'reservation_id',
                'service_id',
                'service_name_snapshot',
                'status',
                'total_price',
                'reservation_date',
            ]);

        $expenses = DB::table('expenses')
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->get(['amount', 'expense_date', 'category']);

        $serviceNames = DB::table('services')
            ->pluck('service_name', 'service_id')
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => $name])
            ->all();

        $revenue = round((float) $payments->sum(fn ($payment): float => (float) $payment->amount), 2);
        $expenseTotal = round((float) $expenses->sum(fn ($expense): float => (float) $expense->amount), 2);
        $expenseByCategory = $expenses->groupBy('category')->map(fn ($items): float => round((float) $items->sum(fn ($item): float => (float) $item->amount), 2))->sortKeys()->map(fn ($amount, $category): array => ['category' => $category, 'amount' => $amount])->values()->all();
        $currentMetrics = [
            'sales' => $revenue, 'sales_count' => $payments->count(),
            'expenses' => $expenseTotal, 'expense_count' => $expenses->count(),
            'orders' => $reservations->count(),
            'profit' => round($revenue - $expenseTotal, 2),
            'profit_count' => $payments->count() + $expenses->count(),
        ];
        [$previousStart, $previousEnd] = $this->previousRange($start, $end, $range['period'], $periodIncomplete);
        $previousMetrics = $this->periodMetrics($previousStart, $previousEnd);
        $comparisonPeriod = $this->comparisonPeriodName($range['period']);
        $statusBreakdown = $reservations
            ->groupBy('status')
            ->map(fn ($items): int => $items->count())
            ->sortKeys()
            ->all();

        // Keep every shop service visible, including services with no orders in
        // the selected period. These are the service options shown to customers.
        $servicePopularity = [];
        foreach (['Comforter', 'Linen', 'Regular Wash', 'Rush Service', 'Self Service', 'Special Item', 'Wash and Fold'] as $name) {
            $servicePopularity[$name] = ['service' => $name, 'orders' => 0, 'revenue' => 0.0];
        }
        foreach ($reservations as $reservation) {
            $name = $reservation->service_name_snapshot
                ?: ($serviceNames[(string) $reservation->service_id] ?? 'Unassigned service');
            $name = $this->canonicalServiceName($name);
            $servicePopularity[$name] ??= ['service' => $name, 'orders' => 0, 'revenue' => 0.0];
            $servicePopularity[$name]['orders']++;
        }

        $paymentReservations = DB::table('payments')
            ->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')
            ->where('payments.payment_status', 'paid')
            ->where('payments.payment_type', '<>', 'refund')
            ->where('reservations.status', '<>', 'cancelled')
            ->whereBetween('payments.paid_at', [$start, $end])
            ->get([
                'payments.amount',
                'reservations.service_id',
                'reservations.service_name_snapshot',
            ]);

        foreach ($paymentReservations as $payment) {
            $name = $payment->service_name_snapshot
                ?: ($serviceNames[(string) $payment->service_id] ?? 'Unassigned service');
            $name = $this->canonicalServiceName($name);
            $servicePopularity[$name] ??= ['service' => $name, 'orders' => 0, 'revenue' => 0.0];
            $servicePopularity[$name]['revenue'] += (float) $payment->amount;
        }

        $servicePopularity = collect($servicePopularity)
            ->map(fn (array $item): array => [
                'service' => $item['service'],
                'orders' => $item['orders'],
                'revenue' => round($item['revenue'], 2),
            ])
            ->sortBy('service')
            ->values()
            ->all();

        $granularity = $start->diffInDays($end) > 93 ? 'month' : 'day';
        $trend = $this->trend($start, $end, $granularity, $payments);
        $expenseTrend = $this->trendExpenses($start, $end, $granularity, $expenses);
        $profitTrend = collect($trend)->map(fn (array $item, int $index): array => ['period_key' => $item['period_key'], 'label' => $item['label'], 'amount' => round($item['amount'] - ($expenseTrend[$index]['amount'] ?? 0), 2)])->all();
        $salesPoints = collect($trend)->filter(fn (array $item): bool => $granularity === 'month'
            ? $item['period_key'] <= min($end->format('Y-m'), now()->format('Y-m'))
            : $item['period_key'] <= min($end->toDateString(), now()->toDateString()))->values()->all();
        $profitPoints = collect($profitTrend)->filter(fn (array $item): bool => $granularity === 'month'
            ? $item['period_key'] <= min($end->format('Y-m'), now()->format('Y-m'))
            : $item['period_key'] <= min($end->toDateString(), now()->toDateString()))->values()->all();
        $serviceInsight = $this->joinInsights(
            $this->comparisonInsight('Laundry orders', $currentMetrics['orders'], $previousMetrics['orders'], $currentMetrics['orders'] > 0, $previousMetrics['orders'] > 0, $comparisonPeriod, 'orders'),
            $currentMetrics['orders'] > 0 ? $this->servicePopularityInsight($servicePopularity) : ''
        );
        $expenseInsight = $this->joinInsights(
            $this->comparisonInsight('Expenses', $currentMetrics['expenses'], $previousMetrics['expenses'], $currentMetrics['expense_count'] > 0, $previousMetrics['expense_count'] > 0, $comparisonPeriod, 'expenses'),
            $currentMetrics['expense_count'] > 0 ? $this->rankInsight($expenseByCategory, 'category', 'amount', '', '', '₱') : ''
        );
        $profitInsight = $this->joinInsights(
            $this->comparisonInsight('Net profit', $currentMetrics['profit'], $previousMetrics['profit'], $currentMetrics['profit_count'] > 0, $previousMetrics['profit_count'] > 0, $comparisonPeriod, 'profit'),
            $currentMetrics['profit_count'] > 0 ? $this->rankInsight($profitPoints, 'label', 'amount', '', '', '₱') : '',
            $currentMetrics['profit_count'] > 0 ? $this->fluctuationInsight($profitPoints, 'Net profit') : ''
        );
        $statusItems = collect($statusBreakdown)->map(fn (int $count, string $status): array => ['label' => ucfirst(str_replace('_', ' ', $status)), 'count' => $count])->values()->all();
        $salesInsight = $this->joinInsights(
            $this->comparisonInsight('Sales', $currentMetrics['sales'], $previousMetrics['sales'], $currentMetrics['sales_count'] > 0, $previousMetrics['sales_count'] > 0, $comparisonPeriod, 'sales'),
            $currentMetrics['sales_count'] > 0 ? $this->rankInsight($salesPoints, 'label', 'amount', '', '', '₱') : '',
            $currentMetrics['sales_count'] > 0 ? $this->fluctuationInsight($salesPoints, 'Sales') : ''
        );
        $statusInsight = $this->joinInsights(
            $this->comparisonInsight('Reservations', $currentMetrics['orders'], $previousMetrics['orders'], $currentMetrics['orders'] > 0, $previousMetrics['orders'] > 0, $comparisonPeriod, 'reservations'),
            $currentMetrics['orders'] > 0 ? $this->rankInsight($statusItems, 'label', 'count', '', ' reservations') : ''
        );

        return [
            'period' => $range['period'],
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'revenue' => $revenue,
            'expenses' => $expenseTotal,
            'net_profit' => round($revenue - $expenseTotal, 2),
            'completed_transactions' => $reservations->where('status', 'completed')->count(),
            'pending_orders' => $reservations->where('status', 'pending')->count(),
            'ongoing_orders' => $reservations->whereIn('status', ['confirmed', 'late'])->count(),
            'total_orders' => $reservations->count(),
            'sales_trend' => $trend,
            'sales_insight' => $salesInsight,
            'sales_insight_tone' => $this->insightTone($currentMetrics['sales'], $previousMetrics['sales'], $currentMetrics['sales_count'] > 0, $previousMetrics['sales_count'] > 0, 'sales'),
            'expense_trend' => $expenseTrend,
            'expense_by_category' => $expenseByCategory,
            'profit_trend' => $profitTrend,
            'profit_insight' => $profitInsight,
            'profit_insight_tone' => $this->insightTone($currentMetrics['profit'], $previousMetrics['profit'], $currentMetrics['profit_count'] > 0, $previousMetrics['profit_count'] > 0, 'profit'),
            'expense_insight' => $expenseInsight,
            'expense_insight_tone' => $this->insightTone($currentMetrics['expenses'], $previousMetrics['expenses'], $currentMetrics['expense_count'] > 0, $previousMetrics['expense_count'] > 0, 'expenses'),
            'service_insight' => $serviceInsight,
            'service_insight_tone' => $this->insightTone($currentMetrics['orders'], $previousMetrics['orders'], $currentMetrics['orders'] > 0, $previousMetrics['orders'] > 0, 'orders'),
            'reservation_status_insight' => $statusInsight,
            'reservation_status_insight_tone' => $this->insightTone($currentMetrics['orders'], $previousMetrics['orders'], $currentMetrics['orders'] > 0, $previousMetrics['orders'] > 0, 'reservations'),
            'status_breakdown' => array_map(
                fn ($status, $count): array => ['status' => $status, 'count' => $count],
                array_keys($statusBreakdown),
                array_values($statusBreakdown)
            ),
            'service_popularity' => $servicePopularity,
        ];
    }

    private function canonicalServiceName(string $name): string
    {
        $key = strtolower(trim($name));

        return match ($key) {
            'regular', 'regular wash', 'wash' => 'Regular Wash',
            'linen' => 'Linen',
            'comforter' => 'Comforter',
            'rush', 'rush service' => 'Rush Service',
            'self service', 'self-service' => 'Self Service',
            'special item', 'special items' => 'Special Item',
            'wash and fold', 'wash & fold' => 'Wash and Fold',
            default => $name,
        };
    }

    private function resolveRange(string $period, ?string $from, ?string $to): array
    {
        if ($from || $to) {
            $start = Carbon::parse($from ?: $to)->startOfDay();
            $end = Carbon::parse($to ?: $from)->endOfDay();

            return ['period' => 'custom', 'start' => $start, 'end' => $end];
        }

        $now = now();
        [$start, $end] = match ($period) {
            'daily' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'weekly' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'yearly' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        return ['period' => in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true) ? $period : 'monthly', 'start' => $start, 'end' => $end];
    }

    private function trend(Carbon $start, Carbon $end, string $granularity, $payments): array
    {
        $values = [];
        $cursor = $granularity === 'month' ? $start->copy()->startOfMonth() : $start->copy()->startOfDay();
        $limit = $granularity === 'month' ? $end->copy()->startOfMonth() : $end->copy()->startOfDay();

        while ($cursor->lte($limit)) {
            $key = $granularity === 'month' ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $values[$key] = 0.0;
            $cursor->add($granularity === 'month' ? '1 month' : '1 day');
        }

        foreach ($payments as $payment) {
            $date = Carbon::parse($payment->paid_at);
            $key = $granularity === 'month' ? $date->format('Y-m') : $date->format('Y-m-d');
            $values[$key] = ($values[$key] ?? 0) + (float) $payment->amount;
        }

        return collect($values)->map(fn (float $amount, string $key): array => [
            'period_key' => $key,
            'label' => $granularity === 'month'
                ? Carbon::createFromFormat('Y-m', $key)->format('M Y')
                : Carbon::createFromFormat('Y-m-d', $key)->format('M j'),
            'amount' => round($amount, 2),
        ])->values()->all();
    }

    private function trendExpenses(Carbon $start, Carbon $end, string $granularity, $expenses): array
    {
        $values = [];
        $cursor = $granularity === 'month' ? $start->copy()->startOfMonth() : $start->copy()->startOfDay();
        $limit = $granularity === 'month' ? $end->copy()->startOfMonth() : $end->copy()->startOfDay();
        while ($cursor->lte($limit)) {
            $values[$granularity === 'month' ? $cursor->format('Y-m') : $cursor->format('Y-m-d')] = 0.0;
            $cursor->add($granularity === 'month' ? '1 month' : '1 day');
        }
        foreach ($expenses as $expense) {
            $date = Carbon::parse($expense->expense_date);
            $key = $granularity === 'month' ? $date->format('Y-m') : $date->format('Y-m-d');
            $values[$key] = ($values[$key] ?? 0) + (float) $expense->amount;
        }
        return collect($values)->map(fn (float $amount, string $key): array => ['period_key' => $key, 'label' => $granularity === 'month' ? Carbon::createFromFormat('Y-m', $key)->format('M Y') : Carbon::createFromFormat('Y-m-d', $key)->format('M j'), 'amount' => round($amount, 2)])->values()->all();
    }

    private function rankInsight(array $items, string $labelKey, string $valueKey, string $emptyMessage, string $unit = '', string $prefix = ''): string
    {
        $items = collect($items);
        if ($items->isEmpty()) return $emptyMessage;
        $highest = $items->sortByDesc($valueKey)->first();
        $lowest = $items->sortBy($valueKey)->first();
        if ((float) $highest[$valueKey] === 0.0) return $emptyMessage;
        $format = fn ($item): string => $prefix === '₱'
            ? '₱'.number_format((float) $item[$valueKey], 2)
            : number_format((float) $item[$valueKey]).$unit;
        if ($items->count() === 1) {
            return 'Only recorded value: '.$highest[$labelKey].' ('.$format($highest).').';
        }
        return 'Highest: '.$highest[$labelKey].' ('.$format($highest).'). Lowest: '.$lowest[$labelKey].' ('.$format($lowest).').';
    }

    private function servicePopularityInsight(array $items): string
    {
        $ranked = collect($items)->filter(fn (array $item): bool => $item['orders'] > 0)->sortByDesc('orders')->values();
        if ($ranked->isEmpty()) return '';
        $top = $ranked->first();
        return $top['service'].' is the most frequently selected service, making it the shop\'s most popular offering ('.$top['orders'].' orders).';
    }

    private function previousRange(Carbon $start, Carbon $end, string $period, bool $periodIncomplete): array
    {
        if ($periodIncomplete) {
            return match ($period) {
                'daily' => [$start->copy()->subDay()->startOfDay(), $end->copy()->subDay()],
                'weekly' => [$start->copy()->subWeek()->startOfWeek(), $end->copy()->subWeek()],
                'monthly' => [$start->copy()->startOfMonth()->subMonth()->startOfMonth(), $end->copy()->subMonthNoOverflow()],
                'yearly' => [$start->copy()->startOfYear()->subYear()->startOfYear(), $end->copy()->subYearNoOverflow()],
                default => $this->previousPartialCustomRange($start, $end),
            };
        }

        return match ($period) {
            'daily' => [$start->copy()->subDay()->startOfDay(), $start->copy()->subDay()->endOfDay()],
            'weekly' => [$start->copy()->subWeek()->startOfDay(), $end->copy()->subWeek()->endOfDay()],
            'monthly' => [$start->copy()->startOfMonth()->subMonth()->startOfMonth(), $start->copy()->startOfMonth()->subMonth()->endOfMonth()],
            'yearly' => [$start->copy()->startOfYear()->subYear()->startOfYear(), $start->copy()->startOfYear()->subYear()->endOfYear()],
            default => $this->previousCustomRange($start, $end),
        };
    }

    private function previousPartialCustomRange(Carbon $start, Carbon $end): array
    {
        $previousEnd = $start->copy()->startOfDay()->subSecond();
        $elapsedSeconds = max(0, $start->copy()->startOfDay()->diffInSeconds($end));

        return [$previousEnd->copy()->subSeconds($elapsedSeconds), $previousEnd];
    }

    private function previousCustomRange(Carbon $start, Carbon $end): array
    {
        $first = $start->copy()->startOfDay();
        $days = $first->diffInDays($end->copy()->startOfDay()) + 1;
        $previousEnd = $first->copy()->subSecond();

        return [$previousEnd->copy()->subDays($days - 1)->startOfDay(), $previousEnd];
    }

    private function comparisonPeriodName(string $period): string
    {
        return match ($period) {
            'daily' => 'previous day',
            'weekly' => 'previous week',
            'monthly' => 'previous month',
            'yearly' => 'previous year',
            default => 'previous equivalent period',
        };
    }

    private function periodMetrics(Carbon $start, Carbon $end): array
    {
        $payments = DB::table('payments')
            ->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')
            ->where('payments.payment_status', 'paid')
            ->where('payments.payment_type', '<>', 'refund')
            ->where('reservations.status', '<>', 'cancelled')
            ->whereBetween('payments.paid_at', [$start, $end])
            ->selectRaw('COUNT(*) as record_count, COALESCE(SUM(payments.amount), 0) as total')
            ->first();
        $expenses = DB::table('expenses')
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('COUNT(*) as record_count, COALESCE(SUM(amount), 0) as total')
            ->first();
        $orders = DB::table('reservations')->whereBetween('reservation_date', [$start, $end])->count();
        $sales = round((float) $payments->total, 2);
        $expenseTotal = round((float) $expenses->total, 2);

        return [
            'sales' => $sales,
            'sales_count' => (int) $payments->record_count,
            'expenses' => $expenseTotal,
            'expense_count' => (int) $expenses->record_count,
            'orders' => $orders,
            'profit' => round($sales - $expenseTotal, 2),
            'profit_count' => (int) $payments->record_count + (int) $expenses->record_count,
        ];
    }

    private function comparisonInsight(string $metric, float|int $current, float|int $previous, bool $hasCurrentRecords, bool $hasPreviousRecords, string $period, string $type): string
    {
        if (! $hasCurrentRecords && ! $hasPreviousRecords) {
            return 'No records were found for '.strtolower($metric).' in the selected period or the '.$period.'.';
        }
        if (! $hasPreviousRecords) {
            return 'There is not enough comparison data for '.strtolower($metric).'; no records were found for the '.$period.'.';
        }
        if ($type === 'profit' && ! $hasCurrentRecords) {
            return 'No sales or expense records are available in the selected period, so net profit cannot be compared.';
        }

        $difference = $current - $previous;
        $tolerance = in_array($type, ['sales', 'expenses', 'profit'], true) ? 0.005 : 0;
        if (abs($difference) <= $tolerance) {
            return $this->stableInsight($metric, $period, $type);
        }

        $direction = $difference > 0 ? 'increased' : 'decreased';
        if ($previous <= 0) {
            return $metric.' '.$direction.' compared to the '.$period.', but a percentage change is unavailable because the previous value was not positive.';
        }

        $percentage = number_format(abs($difference) / $previous * 100, 1).'%';
        return match ($type) {
            'sales' => $this->salesInsightSentence($direction, $percentage, $period),
            'expenses' => $difference > 0
                ? 'Total expenses increased by '.$percentage.' compared to the '.$period.'; review operating costs.'
                : 'Total expenses decreased by '.$percentage.' compared to the '.$period.', showing lower recorded operating costs.',
            'profit' => 'Net profit '.$direction.' by '.$percentage.' compared to the '.$period.', indicating '.($difference > 0 ? 'better financial performance.' : 'lower financial performance.'),
            'orders' => 'Laundry orders '.$direction.' by '.$percentage.' compared to the '.$period.', suggesting '.($difference > 0 ? 'higher' : 'lower').' customer demand.',
            'reservations' => 'Reservations '.$direction.' by '.$percentage.' compared to the '.$period.', showing a '.($difference > 0 ? 'rise' : 'reduction').' in customer bookings.',
            default => $metric.' '.$direction.' by '.$percentage.' compared to the '.$period.'.',
        };
    }

    private function salesInsightSentence(string $direction, string $percentage, string $period): string
    {
        return match ($period) {
            'previous day' => 'Daily sales '.$direction.' by '.$percentage.' compared to the previous day, indicating '.($direction === 'increased' ? 'improved sales performance.' : 'lower sales performance.'),
            'previous month' => 'Monthly sales '.$direction.' by '.$percentage.' compared to the previous month, indicating '.($direction === 'increased' ? 'improved sales performance.' : 'a decline in revenue.'),
            'previous year' => 'Annual revenue '.$direction.' by '.$percentage.' compared to the previous year, showing '.($direction === 'increased' ? 'positive business growth.' : 'a decline in business revenue.'),
            default => 'Sales '.$direction.' by '.$percentage.' compared to the '.$period.', indicating '.($direction === 'increased' ? 'improved sales performance.' : 'lower sales performance.'),
        };
    }

    private function stableInsight(string $metric, string $period, string $type): string
    {
        return match ($type) {
            'sales' => $period === 'previous year' ? 'Annual revenue remained stable compared to the previous year.' : 'Sales remained stable compared to the '.$period.'.',
            'expenses' => 'Total expenses remained stable compared to the '.$period.'.',
            'profit' => 'Net profit remained stable compared to the '.$period.'.',
            'orders' => 'Laundry orders remained stable compared to the '.$period.'.',
            'reservations' => 'Reservations remained stable compared to the '.$period.'.',
            default => $metric.' activity remained stable compared to the '.$period.'.',
        };
    }

    private function insightTone(float|int $current, float|int $previous, bool $hasCurrentRecords, bool $hasPreviousRecords, string $type): string
    {
        if (! $hasPreviousRecords || (! $hasCurrentRecords && $type === 'profit')) return 'secondary';
        $difference = $current - $previous;
        if (abs($difference) <= (in_array($type, ['sales', 'expenses', 'profit'], true) ? 0.005 : 0)) return 'secondary';
        if ($difference > 0) return $type === 'expenses' ? 'warning' : 'success';
        return $type === 'expenses' ? 'success' : 'warning';
    }

    private function fluctuationInsight(array $items, string $metric): string
    {
        $values = array_map(fn (array $item): float => (float) $item['amount'], $items);
        $directions = [];
        for ($index = 1; $index < count($values); $index++) {
            $difference = $values[$index] - $values[$index - 1];
            if (abs($difference) > 0.005) $directions[] = $difference > 0 ? 1 : -1;
        }
        for ($index = 1; $index < count($directions); $index++) {
            if ($directions[$index] !== $directions[$index - 1]) {
                return $metric.' fluctuated, with increases and decreases during this period.';
            }
        }
        return '';
    }

    private function joinInsights(string ...$insights): string
    {
        return implode(' ', array_filter(array_map('trim', $insights)));
    }

    private function salesComparisonInsight(array $points, string $granularity): string
    {
        if ($points === []) return 'No collected sales have been recorded in this reporting period.';

        $current = $points[count($points) - 1];
        $currentDate = $granularity === 'month'
            ? Carbon::createFromFormat('Y-m', $current['period_key'])->startOfMonth()
            : Carbon::createFromFormat('Y-m-d', $current['period_key'])->startOfDay();
        $previousDate = $granularity === 'month' ? $currentDate->copy()->subMonth() : $currentDate->copy()->subDay();
        $previousKey = $granularity === 'month' ? $previousDate->format('Y-m') : $previousDate->format('Y-m-d');
        $previous = collect($points)->firstWhere('period_key', $previousKey);
        $previousAmount = $previous ? (float) $previous['amount'] : $this->collectedRevenue($previousDate, $granularity === 'month' ? $previousDate->copy()->endOfMonth() : $previousDate->copy()->endOfDay());
        $currentAmount = (float) $current['amount'];
        $frequency = $granularity === 'month' ? 'Monthly' : 'Daily';
        $previousPeriod = $granularity === 'month' ? 'previous month' : 'previous day';
        $previousLabel = $granularity === 'month' ? $previousDate->format('F Y') : $previousDate->format('M j, Y');

        if ($previousAmount <= 0 && $currentAmount <= 0) {
            return $frequency.' sales were unchanged at ₱0.00 compared to the '.$previousPeriod.' ('.$previousLabel.').';
        }
        if ($previousAmount <= 0) {
            return $frequency.' sales increased from ₱0.00 to ₱'.number_format($currentAmount, 2).' compared to the '.$previousPeriod.' ('.$previousLabel.'); the percentage increase cannot be calculated because there were no sales in the comparison period.';
        }

        $change = (($currentAmount - $previousAmount) / $previousAmount) * 100;
        if (abs($change) < 0.05) {
            return $frequency.' sales were unchanged at ₱'.number_format($currentAmount, 2).' compared to the '.$previousPeriod.' ('.$previousLabel.').';
        }
        if ($change > 0) {
            return $frequency.' sales increased by '.number_format($change, 1).'% compared to the '.$previousPeriod.' ('.$previousLabel.'), indicating improved sales performance.';
        }

        return $frequency.' sales decreased by '.number_format(abs($change), 1).'% compared to the '.$previousPeriod.' ('.$previousLabel.'), from ₱'.number_format($previousAmount, 2).' to ₱'.number_format($currentAmount, 2).'.';
    }

    private function collectedRevenue(Carbon $from, Carbon $to): float
    {
        return round((float) DB::table('payments')
            ->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')
            ->where('payments.payment_status', 'paid')
            ->where('payments.payment_type', '<>', 'refund')
            ->where('reservations.status', '<>', 'cancelled')
            ->whereBetween('payments.paid_at', [$from, $to])
            ->sum('payments.amount'), 2);
    }

}
