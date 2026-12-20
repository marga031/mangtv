<?php

namespace App\Http\Controllers;

use App\Mail\ReservationConfirmed;
use App\Mail\ReservationCancelled;
use App\Services\CustomerNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManagementController extends Controller
{
    public function reservations(Request $request): View
    {
        $sorts = ['reference' => 'reservations.reservation_code', 'customer' => 'customers.full_name', 'date' => 'reservations.reservation_date', 'created' => 'reservations.created_at', 'status' => 'reservations.status'];
        $sort = $sorts[$request->query('sort')] ?? $sorts['created'];
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $reservations = DB::table('reservations')->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->select(['reservations.*', 'customers.full_name as customer_name', 'customers.phone', 'reservation_slots.slot_date', 'reservation_slots.start_time'])->when($request->filled('status'), fn ($q) => $q->where('reservations.status', (string) $request->input('status')))->when($request->filled('search'), fn ($q) => $q->where(fn ($s) => $s->where('customers.full_name', 'like', '%'.$request->input('search').'%')->orWhere('reservations.reservation_code', 'like', '%'.$request->input('search').'%')))->orderBy($sort, $direction)->orderByDesc('reservations.reservation_id')->paginate(15)->withQueryString();
        $slots = DB::table('reservation_slots')->where('status', 'available')->whereDate('slot_date', '>=', today())->whereColumn('reserved_count', '<', 'capacity')->orderBy('slot_date')->orderBy('start_time')->get();

        return view('shared.operations.reservations', compact('reservations', 'slots'));
    }

    public function updateReservation(Request $request, int $reservationId): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:pending,confirmed,pending_cancellation,cancelled,late,completed,no_show'],            'slot_id' => ['nullable', 'integer', 'exists:reservation_slots,slot_id'],            'cancellation_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:255']]);
        $change = DB::transaction(function () use ($request, $reservationId, $data): array {
            $reservation = DB::table('reservations')->where('reservation_id', $reservationId)->lockForUpdate()->first();
            abort_unless($reservation, 404);
            $wasConfirmed = $reservation->status === 'confirmed';
            $oldSlotId = $reservation->slot_id;
            $newSlotId = ! empty($data['slot_id']) ? (int) $data['slot_id'] : $oldSlotId;
            $activeStatuses = ['pending', 'confirmed', 'pending_cancellation'];
            $wasActive = in_array($reservation->status, $activeStatuses, true);
            $willBeActive = in_array($data['status'], $activeStatuses, true);
            $newSlot = $newSlotId ? DB::table('reservation_slots')->where('slot_id', $newSlotId)->lockForUpdate()->first() : null;
            abort_unless(! $newSlotId || $newSlot, 404);
            $newDate = $newSlot?->slot_date;
            $oldDate = $reservation->slot_date ?? substr((string) $reservation->reservation_date, 0, 10);
            $sameDay = $newDate && $newDate === $oldDate;
            $needsDailySlot = $willBeActive && (! $wasActive || ! $sameDay);
            $slotNumber = $reservation->slot_number;
            if ($needsDailySlot) {
                DB::table('reservation_days')->insertOrIgnore(['reservation_date' => $newDate, 'created_at' => now()]);
                DB::table('reservation_days')->where('reservation_date', $newDate)->lockForUpdate()->first();
                $dailyCount = DB::table('reservations')->whereDate('slot_date', $newDate)->whereIn('status', $activeStatuses)->where('reservation_id', '<>', $reservationId)->count();
                if ($dailyCount >= 20) {
                    throw ValidationException::withMessages(['slot_id' => 'No available slots for this date. Please select another date.']);
                }                $numbers = DB::table('reservations')->whereDate('slot_date', $newDate)->whereIn('status', $activeStatuses)->where('reservation_id', '<>', $reservationId)->whereNotNull('slot_number')->pluck('slot_number')->map(fn ($number) => (int) $number)->all();
                $slotNumber = collect(range(1, 20))->first(fn ($number) => ! in_array($number, $numbers, true));
                if (! $slotNumber) {
                    throw ValidationException::withMessages(['slot_id' => 'No available slots for this date. Please select another date.']);
                }
            }            $slotChanged = $newSlotId !== (int) $oldSlotId;
            if ($newSlot && $willBeActive && ($needsDailySlot || $slotChanged)) {
                $timeCount = DB::table('reservations')->where('slot_id', $newSlotId)->whereIn('status', $activeStatuses)->where('reservation_id', '<>', $reservationId)->count();
                if ($newSlot->status === 'closed' || $timeCount >= (int) $newSlot->capacity) {
                    throw ValidationException::withMessages(['slot_id' => 'That reservation time is full. Please choose another time.']);
                }
            }            if ($oldSlotId && $wasActive && (! $willBeActive || $slotChanged)) {
                $oldSlot = DB::table('reservation_slots')->where('slot_id', $oldSlotId)->lockForUpdate()->first();
                if ($oldSlot) {
                    $count = DB::table('reservations')->where('slot_id', $oldSlotId)->whereIn('status', $activeStatuses)->where('reservation_id', '<>', $reservationId)->count();
                    DB::table('reservation_slots')->where('slot_id', $oldSlotId)->update(['reserved_count' => $count, 'status' => $oldSlot->status === 'closed' ? 'closed' : ($count < $oldSlot->capacity ? 'available' : 'full')]);
                }
            }            if ($newSlot && $willBeActive && (! $wasActive || $slotChanged)) {
                $count = DB::table('reservations')->where('slot_id', $newSlotId)->whereIn('status', $activeStatuses)->where('reservation_id', '<>', $reservationId)->count() + 1;
                DB::table('reservation_slots')->where('slot_id', $newSlotId)->update(['reserved_count' => $count, 'status' => $count >= (int) $newSlot->capacity ? 'full' : 'available']);
            }            $changes = ['status' => $data['status'], 'updated_at' => now(), 'slot_number' => $willBeActive ? $slotNumber : null];
            if ($data['status'] === 'completed' && ($reservation->status !== 'completed' || ! $reservation->completed_at)) {
                $changes['completed_at'] = now();
            } elseif ($data['status'] !== 'completed' && $reservation->completed_at) {
                $changes['completed_at'] = null;
            }            if ($data['status'] === 'cancelled') {
                $changes['cancellation_reason'] = $data['cancellation_reason'] ?: $reservation->cancellation_reason;
                $changes['cancelled_at'] = now();
            }            if ($newSlotId && $slotChanged) {
                $changes['slot_id'] = $newSlotId;
                $changes['reservation_date'] = $newSlot->slot_date.' '.$newSlot->start_time;
            }            if ($newDate) {
                $changes['slot_date'] = $newDate;
            }            DB::table('reservations')->where('reservation_id', $reservationId)->update($changes);
            $this->log($request, 'reservation_updated', "Reservation {$reservation->reservation_code} updated to {$data['status']}.");

            return ['send_confirmation' => ! $wasConfirmed && $data['status'] === 'confirmed', 'send_cancellation' => $reservation->status !== 'cancelled' && $data['status'] === 'cancelled', 'cancellation_reason' => $data['cancellation_reason'] ?: ($reservation->cancellation_reason ?? null), 'customer_id' => (int) $reservation->customer_id, 'old_status' => $reservation->status, 'new_status' => $data['status']];
        });
        app(CustomerNotificationService::class)->statusChanged($change['customer_id'], $reservationId, $change['old_status'], $change['new_status']);
        $cancellationEmailSent = false;
        if ($change['send_cancellation']) {
            $reservation = DB::table('reservations')
                ->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')
                ->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')
                ->leftJoin('services', 'services.service_id', '=', 'reservations.service_id')
                ->where('reservations.reservation_id', $reservationId)
                ->select(['reservations.*', 'customers.full_name as customer_name', 'customers.email as customer_email', 'reservation_slots.start_time', 'services.service_name'])
                ->first();

            if ($reservation?->customer_email) {
                try {
                    Mail::to($reservation->customer_email)->send(new ReservationCancelled($reservation, (string) $change['cancellation_reason']));
                    $cancellationEmailSent = true;
                } catch (\Throwable $exception) {
                    Log::error('Reservation cancellation email could not be sent.', [
                        'reservation_id' => $reservationId,
                        'reservation_code' => $reservation->reservation_code,
                        'exception' => $exception->getMessage(),
                    ]);
                }
            }
        }
        if ($change['send_confirmation']) {
            $reservation = DB::table('reservations')->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->where('reservations.reservation_id', $reservationId)->select(['reservations.*', 'customers.full_name as customer_name',                    'customers.email as customer_email', 'reservation_slots.slot_date',                    'reservation_slots.start_time', 'reservation_slots.end_time'])->first();
            if ($reservation?->customer_email) {
                try {
                    Mail::to($reservation->customer_email)->send(new ReservationConfirmed($reservation));
                } catch (\Throwable $exception) {
                    Log::error('Reservation confirmation email could not be sent.', ['reservation_id' => $reservationId,                        'reservation_code' => $reservation->reservation_code,                        'exception' => $exception->getMessage()]);
                }
            }
        }

        if ($change['send_cancellation'] && ! $cancellationEmailSent) {
            return back()->with('warning', 'Reservation cancelled, but the customer cancellation email could not be sent.');
        }

        return back()->with('success', $change['send_cancellation'] ? 'Reservation cancelled and the customer was emailed.' : 'Reservation updated.');
    }

    public function customers(Request $request): View
    {
        $sorts = ['name' => 'full_name', 'email' => 'email', 'joined' => 'created_at'];
        $sort = $sorts[$request->query('sort')] ?? 'full_name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';
        $customers = DB::table('customers')->when($request->filled('search'), fn ($q) => $q->where(fn ($s) => $s->where('full_name', 'like', '%'.$request->input('search').'%')->orWhere('email', 'like', '%'.$request->input('search').'%')->orWhere('phone', 'like', '%'.$request->input('search').'%')))->orderBy($sort, $direction)->paginate(20)->withQueryString();

        return view('shared.operations.customers', compact('customers'));
    }

    public function customer(int $customerId): View
    {
        $customer = DB::table('customers')->where('customer_id', $customerId)->first();
        abort_unless($customer, 404);
        $reservations = DB::table('reservations')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->where('reservations.customer_id', $customerId)->orderByDesc('reservations.reservation_date')->limit(20)->get(['reservations.*', 'reservation_slots.start_time', 'reservation_slots.end_time']);

        return view('shared.operations.customer', compact('customer', 'reservations'));
    }

    private function log(Request $request, string $action, string $details): void
    {
        DB::table('activity_logs')->insert(['user_id' => $request->user()->user_id, 'action' => $action, 'details' => $details, 'ip_address' => $request->ip(), 'created_at' => now(), 'updated_at' => now()]);
        $request->attributes->set('activity_log_recorded', true);
    }
}
