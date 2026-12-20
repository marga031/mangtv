<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $payments = $this->paymentsQuery($request)
            ->orderByDesc('payments.paid_at')
            ->paginate(15)
            ->withQueryString();

        return view('customer.payments', compact('payments'));
    }

    public function receipt(Request $request, int $payment): View
    {
        $receipt = $this->paymentsQuery($request)
            ->where('payments.payment_id', $payment)
            ->firstOrFail();

        return view('customer.receipt', compact('receipt'));
    }

    private function paymentsQuery(Request $request)
    {
        return DB::table('payments')
            ->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')
            ->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')
            ->leftJoin('services', 'services.service_id', '=', 'reservations.service_id')
            ->where('reservations.customer_id', (int) $request->user()->customer_id)
            ->select([
                'payments.*',
                'reservations.reservation_code',
                'reservations.reservation_date',
                'reservations.total_price',
                'reservations.service_name_snapshot',
                'services.service_name',
                'reservation_slots.start_time',
                'reservation_slots.end_time',
            ]);
    }
}
