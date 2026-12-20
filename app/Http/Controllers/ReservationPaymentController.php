<?php

namespace App\Http\Controllers;

use App\Mail\PaymentReceipt;
use App\Services\ReservationPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $paidTotals = DB::table('payments')->select('reservation_id')->selectRaw("SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END) as paid_total")->groupBy('reservation_id');
        $reservations = DB::table('reservations')->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->leftJoinSub($paidTotals, 'payments_total', 'payments_total.reservation_id', '=', 'reservations.reservation_id')->select(['reservations.*',                'customers.full_name as customer_name',                'reservation_slots.start_time',                'reservation_slots.end_time',                DB::raw('COALESCE(payments_total.paid_total, 0) as paid_total')])->when($request->filled('search'), fn ($query) => $query->where(function ($search) use ($request): void {
            $search->where('reservations.reservation_code', 'like', '%'.$request->input('search').'%')->orWhere('customers.full_name', 'like', '%'.$request->input('search').'%');
        }))->orderByDesc('reservations.created_at')->orderByDesc('reservations.reservation_id')->paginate(20)->withQueryString();
        $services = DB::table('services')->orderBy('service_name')->get();
        $rushService = DB::table('services')->where('status', 'active')->where('service_type', 'rush')->first();

        return view('shared.operations.payments', compact('reservations', 'services', 'rushService'));
    }

    public function quote(Request $request, ReservationPricing $pricing): JsonResponse
    {
        $data = $request->validate(['service_id' => ['required', 'integer', Rule::exists('services', 'service_id')->where('status', 'active')],            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:1000'],            'rush' => ['nullable', 'boolean']]);
        $service = DB::table('services')->where('service_id', $data['service_id'])->where('status', 'active')->where('service_type', '<>', 'rush')->first();
        if (! $service) {
            throw ValidationException::withMessages(['service_id' => 'Choose an active laundry service.']);
        }        $rushService = ! empty($data['rush']) ? DB::table('services')->where('status', 'active')->where('service_type', 'rush')->first() : null;
        if (! empty($data['rush']) && ! $rushService) {
            throw ValidationException::withMessages(['rush' => 'Rush Service is not available.']);
        }        $amounts = $pricing->calculate($service, (float) $data['weight_kg'], $rushService);

        return response()->json($amounts + ['service_name' => $service->service_name,            'weight_kg' => (float) $data['weight_kg'],            'rush_name' => $rushService?->service_name]);
    }

    public function store(Request $request, int $reservationId, ReservationPricing $pricing): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['service_id' => ['nullable', 'integer', 'exists:services,service_id'],            'weight_kg' => ['nullable', 'numeric', 'gt:0', 'max:1000'],            'rush' => ['nullable', 'boolean'],            'amount' => ['required', 'numeric', 'gt:0'],            'method' => ['required', 'in:cash,gcash,bank_transfer,other'],            'notes' => ['nullable', 'string', 'max:255']]);
        $payment = DB::transaction(function () use ($request, $reservationId, $data, $pricing): array {
            $reservation = DB::table('reservations')->where('reservation_id', $reservationId)->lockForUpdate()->first();
            abort_unless($reservation, 404);
            $paid = (float) DB::table('payments')->where('reservation_id', $reservationId)->where('payment_status', 'paid')->sum('amount');
            $savedTotal = $reservation->total_price === null ? null : (float) $reservation->total_price;
            $savedServiceId = $reservation->service_id === null ? null : (int) $reservation->service_id;
            $savedWeight = $reservation->weight_kg === null ? null : (float) $reservation->weight_kg;
            $savedRushCharge = (float) ($reservation->rush_charge ?? 0);
            $submittedServiceId = isset($data['service_id']) ? (int) $data['service_id'] : null;
            $serviceId = $savedServiceId ?? $submittedServiceId;
            $weightKg = isset($data['weight_kg']) ? (float) $data['weight_kg'] : null;
            $rushRequested = ! empty($data['rush']);
            $hasSubmittedBilling = $serviceId !== null && $weightKg !== null;
            $hasSavedBilling = $savedTotal !== null && $savedServiceId !== null && $savedWeight !== null;
            if ($savedServiceId !== null && $submittedServiceId !== null && $submittedServiceId !== $savedServiceId) {
                throw ValidationException::withMessages(['service_id' => 'The payment service must match the service selected on the reservation.']);
            }            if ($savedTotal !== null && ! $hasSubmittedBilling) {
                $servicePrice = $reservation->service_price === null ? max(0, $savedTotal - $savedRushCharge) : (float) $reservation->service_price;
                $rushCharge = $savedRushCharge;
                $total = $savedTotal;
                $serviceName = $reservation->service_name_snapshot;
                $serviceId = $savedServiceId;
                $weightKg = $savedWeight;
            } elseif (! $hasSubmittedBilling) {
                throw ValidationException::withMessages(['service_id' => 'Choose a laundry service and enter its weight to calculate the reservation price.']);
            } else {
                $billingChanged = ! $hasSavedBilling || $serviceId !== $savedServiceId || abs($weightKg - $savedWeight) > 0.001 || $rushRequested !== ($savedRushCharge > 0);
                if ($billingChanged && $paid > 0) {
                    throw ValidationException::withMessages(['service_id' => 'Billing details cannot be changed after a payment has been recorded.']);
                }                if ($billingChanged) {
                    $service = DB::table('services')->where('service_id', $serviceId)->where('status', 'active')->where('service_type', '<>', 'rush')->first();
                    if (! $service) {
                        throw ValidationException::withMessages(['service_id' => 'Choose an active laundry service.']);
                    }                    $rushService = $rushRequested ? DB::table('services')->where('status', 'active')->where('service_type', 'rush')->first() : null;
                    if ($rushRequested && ! $rushService) {
                        throw ValidationException::withMessages(['rush' => 'Rush Service is not available.']);
                    }                    $amounts = $pricing->calculate($service, $weightKg, $rushService);
                    $servicePrice = $amounts['service_price'];
                    $rushCharge = $amounts['rush_charge'];
                    $total = $amounts['total_price'];
                    $serviceName = $service->service_name;
                } else {
                    $servicePrice = (float) ($reservation->service_price ?? 0);
                    $rushCharge = $savedRushCharge;
                    $total = $savedTotal;
                    $serviceName = $reservation->service_name_snapshot;
                }
            }            if ($total < $paid) {
                throw ValidationException::withMessages(['service_id' => 'The service price cannot be less than the amount already paid.']);
            }            $amount = (float) $data['amount'];
            $balance = $total - $paid;
            if ($amount > $balance + 0.001) {
                throw ValidationException::withMessages(['amount' => 'Payment exceeds the remaining reservation balance.']);
            }            $fullyPaid = $amount >= $balance - 0.001;
            $reservationUpdates = ['service_id' => $serviceId,                'service_name_snapshot' => $serviceName,                'weight_kg' => $weightKg,                'service_price' => $servicePrice,                'rush_charge' => $rushCharge,                'total_price' => $total,                'updated_at' => now()];
            if ($fullyPaid) {
                if ($reservation->status !== 'completed') {
                    $reservationUpdates['status'] = 'completed';
                }                if ($reservation->completed_at === null) {
                    $reservationUpdates['completed_at'] = now();
                }
            }            DB::table('reservations')->where('reservation_id', $reservationId)->update($reservationUpdates);
            $paymentType = $paid <= 0 ? ($amount >= $balance - 0.001 ? 'full_payment' : 'downpayment') : ($amount >= $balance - 0.001 ? 'full_payment' : 'additional_payment');
            $paymentId = DB::table('payments')->insertGetId(['reservation_id' => $reservationId,                'payment_reference' => 'PAY-'.Str::upper(Str::random(10)),                'payment_type' => $paymentType,                'payment_method' => $data['method'],                'amount' => $amount,                'payment_status' => 'paid',                'paid_at' => now(),                'received_by' => $request->user()->user_id,                'notes' => $data['notes'] ?? null,                'created_at' => now()]);

            return ['payment_id' => $paymentId,                'reservation_completed' => $fullyPaid,                'remaining_balance' => max(0, round($balance - $amount, 2))];
        });
        $receipt = DB::table('payments')->join('reservations', 'reservations.reservation_id', '=', 'payments.reservation_id')->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->where('payments.payment_id', $payment['payment_id'])->select(['payments.*',                'reservations.reservation_code as reference_number',                'reservations.reservation_date',                'reservations.notes as reservation_notes',                'reservations.service_name_snapshot as service_name',                'reservations.weight_kg',                'reservations.service_price',                'reservations.rush_charge',                'reservations.total_price as total_amount',                'reservation_slots.start_time',                'reservation_slots.end_time',                'customers.full_name as customer_name',                'customers.email as customer_email'])->first();
        $emailStatus = 'missing';
        if ($receipt?->customer_email) {
            try {
                Mail::to($receipt->customer_email)->send(new PaymentReceipt($receipt));
                $emailStatus = 'sent';
            } catch (\Throwable $exception) {
                $emailStatus = 'failed';
                Log::error('Reservation payment receipt could not be sent.', ['payment_id' => $payment['payment_id'],                    'reservation_code' => $receipt->reference_number,                    'exception' => $exception->getMessage()]);
            }
        }        $message = $payment['reservation_completed'] ? 'Payment recorded and reservation completed.' : 'Payment recorded. Remaining balance: ₱'.number_format($payment['remaining_balance'], 2).'.';
        $emailMessage = match ($emailStatus) {
            'sent' => 'The receipt email was sent to the customer.',            'failed' => 'The receipt email could not be sent. Check the application log.',            default => 'No customer email address is on file.',
        };
        if ($request->expectsJson()) {
            return response()->json(['title' => $payment['reservation_completed'] ? 'Reservation completed' : 'Payment recorded',                'message' => $message,                'email_status' => $emailStatus,                'email_message' => $emailMessage,                'reservation_completed' => $payment['reservation_completed']], 201);
        }

        return back()->with('success', $message.' '.$emailMessage);
    }
}
