<?php

namespace App\Http\Controllers;

use App\Mail\ReservationConfirmed;
use App\Services\CustomerNotificationService;
use App\Services\ReservationPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CustomerController extends Controller
{
    private function customerId(Request $request): int
    {
        abort_unless($request->user()->customer_id, 403, 'This account is not linked to a customer profile.');

        return (int) $request->user()->customer_id;
    }

    public function dashboard(Request $request): View
    {
        $customerId = $this->customerId($request);
        $customer = DB::table('customers')->where('customer_id', $customerId)->first();
        $reservations = DB::table('reservations')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->where('reservations.customer_id', $customerId)->orderByDesc('reservations.created_at')->orderByDesc('reservations.reservation_id')->limit(5)->get(['reservations.reservation_id', 'reservations.reservation_code as reference_number', 'reservations.reservation_date as reservation_at', 'reservations.status', 'reservation_slots.start_time', 'reservation_slots.end_time']);
        $services = DB::table('services')->where('status', 'active')->orderBy('service_name')->get(['service_name as name', 'description', 'is_special_service']);

        return view('customer.dashboard', ['customer' => $customer,            'customerInitials' => $this->initials($customer->full_name ?? $request->user()->full_name),            'reservations' => $reservations,            'services' => $services]);
    }

    public function profilePicture(Request $request): StreamedResponse
    {
        $customerId = $this->customerId($request);
        $path = DB::table('customers')->where('customer_id', $customerId)->value('profile_picture_path');
        $expectedDirectory = 'customer-profiles/'.$customerId.'/';
        abort_unless(is_string($path) && Str::startsWith($path, $expectedDirectory), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store',            'X-Content-Type-Options' => 'nosniff']);
    }

    public function updateProfilePicture(Request $request): RedirectResponse
    {
        $customerId = $this->customerId($request);
        $validated = $request->validate(['profile_picture' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']]);
        $newPath = $validated['profile_picture']->store('customer-profiles/'.$customerId, 'local');
        abort_unless($newPath, 500, 'The profile picture could not be stored.');
        $oldPath = DB::table('customers')->where('customer_id', $customerId)->value('profile_picture_path');
        try {
            DB::table('customers')->where('customer_id', $customerId)->update(['profile_picture_path' => $newPath,                'updated_at' => now()]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            throw $exception;
        }        if (is_string($oldPath) && Str::startsWith($oldPath, 'customer-profiles/'.$customerId.'/')) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Your profile picture has been updated.');
    }

    public function createReservation(Request $request): View
    {
        $this->customerId($request);
        $services = DB::table('services')->where('status', 'active')->where('service_type', '<>', 'rush')->orderBy('service_name')->get();

        return view('customer.reservation-form', compact('services'));
    }

    public function createReservationBook(Request $request): View
    {
        return $this->createReservation($request);
    }

    public function reservationAvailability(Request $request): JsonResponse
    {
        if ($request->filled('month')) {
            $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $slots = DB::table('reservation_slots')->whereBetween('slot_date', [$start->toDateString(), $end->toDateString()])->get();
            $activeStatuses = ['pending', 'confirmed', 'pending_cancellation'];
            $ids = $slots->pluck('slot_id');
            $used = $ids->isEmpty() ? collect() : DB::table('reservations')->whereIn('slot_id', $ids)->whereIn('status', $activeStatuses)->select('slot_id', DB::raw('COUNT(*) as used'))->groupBy('slot_id')->pluck('used', 'slot_id');
            $daily = DB::table('reservations')->whereBetween('slot_date', [$start->toDateString(), $end->toDateString()])->whereIn('status', $activeStatuses)->select('slot_date', DB::raw('COUNT(*) as used'))->groupBy('slot_date')->pluck('used', 'slot_date');
            $availableDates = [];
            foreach ($slots->groupBy('slot_date') as $date => $daySlots) {
                $dailyRemaining = max(0, 20 - (int) ($daily[$date] ?? 0));
                $remaining = min($dailyRemaining, $daySlots->sum(function ($slot) use ($used, $date): int {
                    if ($slot->status === 'closed' || ($date === today()->toDateString() && Carbon::parse($date.' '.$slot->start_time)->isPast())) return 0;
                    return max(0, (int) $slot->capacity - (int) ($used[$slot->slot_id] ?? 0));
                }));
                if ($remaining > 0 && $date >= today()->toDateString()) $availableDates[] = $date;
            }
            return response()->json(['month' => $month, 'availableDates' => $availableDates]);
        }
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]);
        $date = $validated['date'];
        $activeStatuses = ['pending', 'confirmed', 'pending_cancellation'];
        $slots = DB::table('reservation_slots')->whereDate('slot_date', $date)->orderBy('start_time')->get();
        $slotIds = $slots->pluck('slot_id');
        $usedBySlot = $slotIds->isEmpty() ? collect() : DB::table('reservations')->whereIn('slot_id', $slotIds)->whereIn('status', $activeStatuses)->select('slot_id', DB::raw('COUNT(*) as used'))->groupBy('slot_id')->pluck('used', 'slot_id');
        $dailyOccupied = DB::table('reservations')->whereDate('slot_date', $date)->whereIn('status', $activeStatuses)->count();
        $dailyRemaining = max(0, 20 - $dailyOccupied);
        $availableSlots = $slots->map(function ($slot) use ($date, $usedBySlot, $dailyRemaining) {
            $used = (int) ($usedBySlot[$slot->slot_id] ?? 0);
            $capacity = max(0, (int) $slot->capacity);
            $isClosed = $slot->status === 'closed';
            $hasPassed = $date === today()->toDateString() && Carbon::parse($date.' '.$slot->start_time)->isPast();
            $remaining = $isClosed || $hasPassed ? 0 : min($dailyRemaining, max(0, $capacity - $used));
            $start = Carbon::parse($slot->start_time);
            $end = $slot->end_time ? Carbon::parse($slot->end_time) : null;

            return ['id' => (int) $slot->slot_id,                'start_time' => $start->format('H:i'),                'end_time' => $end?->format('H:i'),                'label' => $start->format('g:i A').($end ? ' - '.$end->format('g:i A') : ''),                'capacity' => $isClosed || $hasPassed ? 0 : $capacity,                'remaining' => $remaining,                'closed' => $isClosed];
        });
        $capacity = min(20, $availableSlots->sum('capacity'));
        $remaining = min($dailyRemaining, $availableSlots->sum('remaining'));
        $message = null;
        if ($remaining === 0) {
            $message = $slots->isEmpty()
                ? 'No reservation slots have been set for this date. Please select another available date.'
                : 'Sorry, all reservation slots for this date are already occupied. Please select another available date.';
        }

        return response()->json(['date' => $date,            'capacity' => $capacity,            'remaining' => $remaining,            'full' => $remaining === 0,            'message' => $message,            'timeSlots' => $availableSlots->values()]);
    }

    public function quoteReservation(Request $request, ReservationPricing $pricing): JsonResponse
    {
        $data = $request->validate(['service_id' => ['required', 'integer', Rule::exists('services', 'service_id')->where('status', 'active')],            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:1000'],            'rush' => ['nullable', 'boolean']]);
        $service = DB::table('services')->where('service_id', $data['service_id'])->where('status', 'active')->first();
        $rushService = ! empty($data['rush']) ? DB::table('services')->where('status', 'active')->where('service_type', 'rush')->first() : null;
        $amounts = $pricing->calculate($service, (float) $data['weight_kg'], $rushService);

        return response()->json($amounts + ['service_name' => $service->service_name,            'weight_kg' => (float) $data['weight_kg'],            'rush_name' => $rushService?->service_name]);
    }

    public function reservations(Request $request): View
    {
        $reservations = DB::table('reservations')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->where('reservations.customer_id', $this->customerId($request))->orderByDesc('reservations.created_at')->orderByDesc('reservations.reservation_id')->select(['reservations.*', 'reservation_slots.start_time', 'reservation_slots.end_time'])->paginate(10);
        $services = DB::table('services')->where('status', 'active')->where('service_type', '<>', 'rush')->orderBy('service_name')->get();

        return view('customer.reservations', compact('reservations', 'services'));
    }

    public function storeReservation(Request $request): RedirectResponse|JsonResponse
    {
        $customerId = $this->customerId($request);
        $validated = $request->validate(['laundry_type' => ['required', Rule::in(['Everyday clothes', 'Bedding and linens', 'Delicates', 'Mixed laundry'])],            'service_id' => ['required', 'integer', Rule::exists('services', 'service_id')->where('status', 'active')],            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],            'slot_id' => ['required', 'integer', 'exists:reservation_slots,slot_id']]);
        $reservation = DB::transaction(function () use ($request, $customerId, $validated) {
            $service = DB::table('services')->where('service_id', $validated['service_id'])->where('status', 'active')->where('service_type', '<>', 'rush')->first();
            if (! $service) {
                throw ValidationException::withMessages(['service_id' => 'Choose an active laundry service.']);
            }            DB::table('reservation_days')->insertOrIgnore(['reservation_date' => $validated['date'], 'created_at' => now()]);
            DB::table('reservation_days')->where('reservation_date', $validated['date'])->lockForUpdate()->first();
            $activeStatuses = ['pending', 'confirmed', 'pending_cancellation'];
            $occupied = DB::table('reservations')->whereDate('slot_date', $validated['date'])->whereIn('status', $activeStatuses)->count();
            if ($occupied >= 20) {
                throw ValidationException::withMessages(['date' => 'Sorry, all reservation slots for this date are already occupied. Please select another available date.']);
            }                                    $usedNumbers = DB::table('reservations')->whereDate('slot_date', $validated['date'])->whereNotNull('slot_number')->pluck('slot_number')->map(fn ($number) => (int) $number)->all();
            $availableNumber = collect(range(1, 20))->first(fn ($number) => ! in_array($number, $usedNumbers, true));
            if (! $availableNumber) {
                throw ValidationException::withMessages(['date' => 'Sorry, all reservation slots for this date are already occupied. Please select another available date.']);
            }            $slot = DB::table('reservation_slots')->where('slot_id', $validated['slot_id'])->whereDate('slot_date', $validated['date'])->lockForUpdate()->first();
            if (! $slot) {
                throw ValidationException::withMessages(['slot_id' => 'That reservation time is no longer available for the selected date.']);
            }            if ($slot->status === 'closed') {
                throw ValidationException::withMessages(['slot_id' => 'That reservation time is closed. Please choose another time.']);
            }            if (Carbon::parse($validated['date'].' '.$slot->start_time)->isPast()) {
                throw ValidationException::withMessages(['slot_id' => 'Choose a reservation time that has not passed.']);
            }            $timeCount = DB::table('reservations')->where('slot_id', $slot->slot_id)->whereIn('status', $activeStatuses)->count();
            if ($timeCount >= max(0, (int) $slot->capacity)) {
                throw ValidationException::withMessages(['slot_id' => 'That reservation time is full. Please choose another time.']);
            }            $reservationDate = Carbon::parse($validated['date'].' '.$slot->start_time);
            $notes = 'Laundry type: '.$validated['laundry_type'];
            $reservationId = DB::table('reservations')->insertGetId(['customer_id' => $customerId, 'slot_id' => $slot->slot_id,                'slot_date' => $validated['date'], 'slot_number' => $availableNumber,                'reservation_code' => 'RSV-'.Str::upper(Str::random(8)),                'reservation_date' => $reservationDate->toDateTimeString(),                'service_id' => $service->service_id,                'service_name_snapshot' => $service->service_name,                'laundry_type' => $validated['laundry_type'],                'notes' => $notes, 'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now()]);
            $reference = DB::table('reservations')->where('reservation_id', $reservationId)->value('reservation_code');
            DB::table('notifications')->insert(['customer_id' => $customerId, 'reservation_id' => $reservationId,                'notification_type' => 'reservation_confirmation',                'recipient_email' => $request->user()->email,                'subject' => 'Reservation confirmed',                'message' => 'Your reservation '.$reference.' is confirmed for '.$reservationDate->format('M j, Y g:i A').'. Laundry type: '.$validated['laundry_type'].'.',                'status' => 'pending', 'sent_at' => null, 'created_at' => now()]);
            $reservedCount = $timeCount + 1;
            DB::table('reservation_slots')->where('slot_id', $slot->slot_id)->update(['reserved_count' => $reservedCount, 'status' => $reservedCount >= (int) $slot->capacity ? 'full' : 'available']);

            return DB::table('reservations')->where('reservation_id', $reservationId)->first();
        });
        $confirmedReservation = DB::table('reservations')->leftJoin('customers', 'customers.customer_id', '=', 'reservations.customer_id')->leftJoin('reservation_slots', 'reservation_slots.slot_id', '=', 'reservations.slot_id')->where('reservations.reservation_id', $reservation->reservation_id)->select('reservations.*', 'customers.full_name as customer_name', 'customers.email as customer_email', 'reservation_slots.start_time', 'reservation_slots.end_time')->first();
        if ($confirmedReservation?->customer_email) {
            try {
                Mail::to($confirmedReservation->customer_email)->send(new ReservationConfirmed($confirmedReservation));
                DB::table('notifications')->where('reservation_id', $reservation->reservation_id)->where('notification_type', 'reservation_confirmation')->update(['status' => 'sent', 'sent_at' => now()]);
            } catch (Throwable $exception) {
                DB::table('notifications')->where('reservation_id', $reservation->reservation_id)->where('notification_type', 'reservation_confirmation')->update(['status' => 'failed']);
                Log::error('Reservation confirmation email could not be sent.', ['reservation_id' => $reservation->reservation_id,                    'reservation_code' => $reservation->reservation_code,                    'exception' => $exception->getMessage()]);
            }
        } else {
            DB::table('notifications')->where('reservation_id', $reservation->reservation_id)->where('notification_type', 'reservation_confirmation')->update(['status' => 'failed']);
        }        if ($request->expectsJson()) {
            $date = Carbon::parse($confirmedReservation->slot_date)->format('l, M j, Y');
            $time = Carbon::parse($confirmedReservation->start_time)->format('g:i A');
            if ($confirmedReservation->end_time) {
                $time .= ' - '.Carbon::parse($confirmedReservation->end_time)->format('g:i A');
            }

            return response()->json(['message' => 'Reservation '.$reservation->reservation_code.' is confirmed.',                'reservation' => ['code' => $reservation->reservation_code,                    'laundry_type' => $validated['laundry_type'],                    'service_name' => $reservation->service_name_snapshot,                    'date' => $date,                    'time' => $time,                    'status' => 'Confirmed']], 201);
        }

        return redirect()->route('customer.reservations.index')->with('success', 'Reservation '.$reservation->reservation_code.' is confirmed.');
    }

    public function cancelReservation(Request $request, int $reservation): RedirectResponse
    {
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:255'],
        ]);
        $record = DB::table('reservations')->where('reservation_id', $reservation)->first();
        abort_unless($record && (int) $record->customer_id === $this->customerId($request), 403);
        if (! in_array($record->status, ['pending', 'confirmed'], true) || Carbon::parse($record->reservation_date)->isPast()) {
            return back()->withErrors(['reservation' => 'This reservation can no longer be cancelled online. Please contact the shop.']);
        }        DB::transaction(function () use ($record, $data) {
            $date = DB::table('reservations')->where('reservation_id', $record->reservation_id)->value('slot_date');
            if ($date) {
                DB::table('reservation_days')->insertOrIgnore(['reservation_date' => $date, 'created_at' => now()]);
                DB::table('reservation_days')->where('reservation_date', $date)->lockForUpdate()->first();
            }
            DB::table('reservations')->where('reservation_id', $record->reservation_id)->update([
                'status' => 'pending_cancellation',
                'cancellation_reason' => $data['cancellation_reason'],
                'cancelled_at' => null,
                'updated_at' => now(),
            ]);
        });
        app(CustomerNotificationService::class)->statusChanged((int) $record->customer_id, (int) $record->reservation_id, (string) $record->status, 'pending_cancellation');

        return back()->with('success', 'Cancellation request sent. Your reservation will remain active until the shop confirms it.');
    }

    public function notifications(Request $request): View
    {
        $notifications = DB::table('notifications')->where('customer_id', $this->customerId($request))->orderByDesc('created_at')->paginate(20);

        return view('customer.notifications', compact('notifications'));
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        DB::table('notifications')->where('customer_id', $this->customerId($request))->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Your notifications have been marked as read.');
    }

    public function settings(Request $request): View
    {
        $customer = DB::table('customers')->where('customer_id', $this->customerId($request))->first();

        return view('customer.settings', ['customer' => $customer,            'customerInitials' => $this->initials($customer->full_name ?? $request->user()->full_name)]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        $customerId = $this->customerId($request);
        $validated = $request->validate(['name' => ['required', 'string', 'max:100'],            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->getKey(), 'user_id'), Rule::unique('customers', 'email')->ignore($customerId, 'customer_id')],            'phone' => ['required', 'string', 'max:30'],            'address' => ['nullable', 'string', 'max:255'],            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],            'new_password' => ['nullable', 'confirmed', 'min:8']]);
        DB::transaction(function () use ($user, $customerId, $validated) {
            DB::table('users')->where('user_id', $user->getKey())->update(['full_name' => $validated['name'], 'email' => $validated['email'], 'phone' => $validated['phone'], 'updated_at' => now()]);
            DB::table('customers')->where('customer_id', $customerId)->update(['full_name' => $validated['name'], 'email' => $validated['email'], 'phone' => $validated['phone'],                'address' => $validated['address'] ?? null, 'updated_at' => now()]);
            if (! empty($validated['new_password'])) {
                DB::table('users')->where('user_id', $user->getKey())->update(['password' => Hash::make($validated['new_password'])]);
            }
        });

        return back()->with('success', 'Your account settings have been updated.');
    }

    public function deleteAccount(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
            'confirm_deletion' => ['accepted'],
        ]);
        $user = $request->user();
        $customerId = $this->customerId($request);
        $anonymous = 'Deleted customer '.$user->user_id;
        $email = 'deleted-'.$user->user_id.'-'.Str::random(10).'@account.invalid';
        $picture = DB::table('customers')->where('customer_id', $customerId)->value('profile_picture_path');
        DB::transaction(function () use ($user, $customerId, $anonymous, $email): void {
            DB::table('notifications')->where('customer_id', $customerId)->update(['recipient_email' => $email]);
            DB::table('customers')->where('customer_id', $customerId)->update([
                'full_name' => $anonymous, 'email' => $email, 'phone' => '', 'address' => null,
                'profile_picture_path' => null, 'updated_at' => now(),
            ]);
            DB::table('users')->where('user_id', $user->user_id)->update([
                'full_name' => $anonymous, 'email' => $email, 'phone' => '', 'status' => 'inactive',
                'remember_token' => null, 'account_deleted_at' => now(), 'updated_at' => now(),
            ]);
        });
        if (is_string($picture) && Str::startsWith($picture, 'customer-profiles/'.$customerId.'/')) {
            Storage::disk('local')->delete($picture);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account has been closed and personal profile details anonymized. Transaction and reservation records remain for legitimate business and legal recordkeeping.');
    }

    private function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);

        return Str::upper(collect($parts)->take(2)->map(fn (string $part): string => Str::substr($part, 0, 1))->implode('')) ?: '?';
    }
}
