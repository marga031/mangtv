<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\SalesPredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly SalesPredictionService $salesPrediction
    ) {}

    public function index(Request $request): View|StreamedResponse
    {
        abort_unless($request->user()?->role === 'owner', 403);

        $data = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly,yearly,custom'],
            'from' => ['required_if:period,custom', 'nullable', 'date'],
            'to' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:from'],
        ]);
        $selectedPeriod = $data['period'] ?? 'monthly';
        $analytics = $this->analytics->dashboard(
            $selectedPeriod,
            $selectedPeriod === 'custom' ? ($data['from'] ?? null) : null,
            $selectedPeriod === 'custom' ? ($data['to'] ?? null) : null
        );
        $from = $analytics['from'];
        $to = $analytics['to'];

        $paymentsQuery = DB::table('payments')
            ->leftJoin('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')
            ->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')
            ->where('payments.payment_status', 'paid')
            ->where('payments.payment_type', '<>', 'refund')
            ->where('reservations.status', '<>', 'cancelled')
            ->whereBetween('payments.paid_at', [$from.' 00:00:00', $to.' 23:59:59']);
        $paymentRows = (clone $paymentsQuery)->selectRaw(
            "'Payment' as entry_type, payments.payment_reference as reference, reservations.reservation_code as reservation_reference, customers.full_name as customer_name, payments.payment_method as method, payments.paid_at as recorded_at, payments.amount as amount"
        );
        $completedRows = DB::table('reservations')
            ->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')
            ->where('reservations.status', 'completed')
            ->whereBetween('reservations.completed_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->selectRaw(
                "'Completed reservation' as entry_type, NULL as reference, reservations.reservation_code as reservation_reference, customers.full_name as customer_name, NULL as method, reservations.completed_at as recorded_at, reservations.total_price as amount"
            );
        $rows = (clone $paymentRows)->unionAll($completedRows);

        if ($request->query('export') === 'csv') {
            $transactions = DB::query()->fromSub(clone $rows, 'report_rows')->orderBy('recorded_at')->get();

            return response()->streamDownload(function () use ($transactions): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, ['Type', 'Payment reference', 'Reservation', 'Customer', 'Method', 'Recorded at', 'Amount']);
                foreach ($transactions as $transaction) {
                    fputcsv($output, (array) $transaction);
                }
                fclose($output);
            }, 'laundry-report.csv', ['Content-Type' => 'text/csv']);
        }

        $salesForecast = $this->salesPrediction->forecast();
        $paymentTransactions = DB::query()
            ->fromSub(clone $paymentRows, 'payment_rows')
            ->orderByDesc('recorded_at')
            ->paginate(10, ['*'], 'payments_page')
            ->withQueryString();
        $completedTransactions = DB::query()
            ->fromSub(clone $completedRows, 'completed_rows')
            ->orderByDesc('recorded_at')
            ->paginate(10, ['*'], 'completed_page')
            ->withQueryString();

        return view('owner.reports', [
            'paymentTransactions' => $paymentTransactions,
            'completedTransactions' => $completedTransactions,
            'sales' => $analytics['revenue'],
            'expenses' => $analytics['expenses'],
            'from' => $from,
            'to' => $to,
            'period' => $analytics['period'],
            'analytics' => $analytics,
            'salesForecast' => $salesForecast,
        ]);
    }
}
