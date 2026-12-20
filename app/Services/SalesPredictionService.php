<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class SalesPredictionService
{
    private const TRAINING_MONTHS = 12;

    /**
     * Fit a one-month-ahead forecast from the latest 12 complete months.
     *
     * @return array{
     *     history: array<int, array{period_key: string, label: string, amount: float}>,
     *     training_months: int,
     *     months_with_sales: int,
     *     training_start: string,
     *     training_end: string,
     *     period_label: string,
     *     prediction: float|null,
     *     slope: float|null,
     *     intercept: float|null,
     *     average: float|null,
     *     r_squared: float|null,
     *     insight: string
     * }
     */
    public function forecast(): array
    {
        $trainingEnd = now()->startOfMonth()->subSecond();
        $trainingStart = $trainingEnd->copy()->startOfMonth()->subMonths(self::TRAINING_MONTHS - 1);
        $nextMonth = now()->startOfMonth()->addMonth();

        $history = [];
        $monthlySales = [];
        $cursor = $trainingStart->copy()->startOfMonth();
        for ($month = 0; $month < self::TRAINING_MONTHS; $month++) {
            $periodKey = $cursor->format('Y-m');
            $monthlySales[$periodKey] = 0.0;
            $history[] = [
                'period_key' => $periodKey,
                'label' => $cursor->format('M Y'),
                'amount' => 0.0,
            ];
            $cursor->addMonth();
        }

        $eligiblePayments = DB::table('payments')
            ->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')
            ->where('payments.payment_status', 'paid')
            ->where('payments.payment_type', '<>', 'refund')
            ->where('reservations.status', '<>', 'cancelled')
            ->whereNotNull('payments.paid_at');

        $observedFirstSale = (clone $eligiblePayments)
            ->where('payments.paid_at', '<=', $trainingEnd)
            ->min('payments.paid_at');
        $payments = (clone $eligiblePayments)
            ->whereBetween('payments.paid_at', [$trainingStart, $trainingEnd])
            ->get(['payments.amount', 'payments.paid_at']);

        foreach ($payments as $payment) {
            $key = Carbon::parse($payment->paid_at)->format('Y-m');
            $monthlySales[$key] += (float) $payment->amount;
        }

        foreach ($history as &$month) {
            $month['amount'] = round($monthlySales[$month['period_key']], 2);
        }
        unset($month);

        $monthsWithSales = count(array_filter($monthlySales, static fn (float $amount): bool => $amount > 0));
        $base = [
            'history' => $history,
            'training_months' => self::TRAINING_MONTHS,
            'months_with_sales' => $monthsWithSales,
            'training_start' => $trainingStart->format('M Y'),
            'training_end' => $trainingEnd->format('M Y'),
            'period_label' => $nextMonth->format('M Y'),
            'prediction' => null,
            'slope' => null,
            'intercept' => null,
            'average' => null,
            'r_squared' => null,
        ];

        if ($observedFirstSale === null || Carbon::parse($observedFirstSale)->startOfMonth()->gt($trainingStart)) {
            $base['insight'] = 'We need a full year of recorded sales before we can estimate next month’s sales. Months with no sales records are not assumed to be zero-sales months.';

            return $base;
        }

        if ($monthsWithSales < 3) {
            $base['insight'] = sprintf(
                'Sales were recorded in only %d of the past 12 months. We need sales in at least 3 months before estimating next month.',
                $monthsWithSales
            );

            return $base;
        }

        $model = $this->predict(array_values($monthlySales));
        $base = array_merge($base, $model);
        $direction = match (true) {
            abs($model['slope']) < max(1, $model['average'] * 0.01) => 'fairly steady',
            $model['slope'] > 0 => 'rising',
            default => 'falling',
        };
        $fitNote = $model['r_squared'] < 0.3
            ? 'Sales changed quite a bit from month to month, so this is a rough guide.'
            : 'This estimate follows the overall sales pattern from those months.';
        $base['insight'] = sprintf(
            'From %s to %s, sales were %s, changing by about ₱%s per month. Average monthly sales were ₱%s. We estimate ₱%s in sales for %s. %s This is a guide, not a promise.',
            $base['training_start'],
            $base['training_end'],
            $direction,
            number_format(abs($model['slope']), 2),
            number_format($model['average'], 2),
            $base['period_label'],
            number_format($model['prediction'], 2),
            $fitNote
        );

        return $base;
    }

    /**
     * @param  array<int, float|int>  $sales
     * @return array{slope: float, intercept: float, prediction: float, average: float, r_squared: float}
     */
    public function predict(array $sales): array
    {
        if (count($sales) !== self::TRAINING_MONTHS || max($sales) <= 0) {
            throw new \InvalidArgumentException('A 12-month sales history with at least one sale is required.');
        }

        $process = new Process([
            config('services.python_binary'),
            base_path('scripts/predict_sales.py'),
        ]);
        $process->setInput(json_encode(['sales' => array_values($sales)], JSON_THROW_ON_ERROR));
        $process->setTimeout(5);
        $process->mustRun();

        $result = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        return [
            'slope' => (float) $result['slope'],
            'intercept' => (float) $result['intercept'],
            'prediction' => (float) $result['prediction'],
            'average' => (float) $result['average'],
            'r_squared' => (float) $result['r_squared'],
        ];
    }
}
