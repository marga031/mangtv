<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\SalesPredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OwnerStaffDashboardController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly SalesPredictionService $salesPrediction
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $today = today()->toDateString();
        $period = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly,yearly'],
        ])['period'] ?? 'monthly';
        $analytics = $this->analytics->dashboard($period);
        if ($user->role === 'owner') {
            $analytics['sales_forecast'] = $this->salesPrediction->forecast();
        }
        $stats = [
            'todayReservations' => DB::table('reservations')->whereDate('reservation_date', $today)->count(),
            'pendingReservations' => DB::table('reservations')->where('status', 'pending')->count(),
            'activeReservations' => DB::table('reservations')->whereIn('status', ['pending', 'confirmed', 'late'])->count(),
            'customers' => DB::table('customers')->count(),
            'monthlyRevenue' => $user->role === 'owner'
                ? DB::table('payments')->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')->where('payments.payment_status', 'paid')->where('payments.payment_type', '<>', 'refund')->where('reservations.status', '<>', 'cancelled')->whereBetween('payments.paid_at', [now()->copy()->startOfMonth(), now()->copy()->endOfMonth()])->sum('payments.amount')
                : null,
            'todaySales' => $user->role === 'owner'
                ? DB::table('payments')->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')->where('payments.payment_status', 'paid')->where('payments.payment_type', '<>', 'refund')->where('reservations.status', '<>', 'cancelled')->whereDate('payments.paid_at', $today)->sum('payments.amount')
                : null,
        ];
        $reservations = DB::table('reservations')
            ->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')
            ->select(['reservations.*', 'customers.full_name as customer_name'])
            ->latest('reservations.created_at')
            ->limit(8)
            ->get();
        $activities = DB::table('activity_logs')
            ->leftJoin('users', 'users.user_id', '=', 'activity_logs.user_id')
            ->select('activity_logs.*', 'users.full_name')
            ->latest('activity_logs.created_at')
            ->limit(8)
            ->get();

        return view($user->role.'.dashboard', compact('stats', 'reservations', 'activities', 'analytics', 'period'));
    }
}
