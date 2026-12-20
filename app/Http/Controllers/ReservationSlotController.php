<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Services\RecordArchiveService;

class ReservationSlotController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $validated['date'] ?? today()->toDateString();
        $slots = DB::table('reservation_slots')->whereDate('slot_date', $date)->orderBy('start_time')->get();
        $slotIds = $slots->pluck('slot_id');
        $activeCounts = $slotIds->isEmpty() ? collect() : DB::table('reservations')->whereIn('slot_id', $slotIds)->whereIn('status', ['pending', 'confirmed', 'pending_cancellation'])->select('slot_id', DB::raw('COUNT(*) as active_count'))->groupBy('slot_id')->pluck('active_count', 'slot_id');
        $slots->each(function ($slot) use ($activeCounts): void {
            $slot->active_count = (int) ($activeCounts[$slot->slot_id] ?? 0);
        });

        return view('owner.slots', compact('date', 'slots'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],            'start_time' => ['required', 'date_format:H:i'],            'end_time' => ['required', 'date_format:H:i'],            'capacity' => ['required', 'integer', 'min:1', 'max:20']]);
        if (Carbon::createFromFormat('H:i', $validated['start_time'])->gte(Carbon::createFromFormat('H:i', $validated['end_time']))) {
            throw ValidationException::withMessages(['end_time' => 'The end time must be after the start time.']);
        }        DB::transaction(function () use ($validated): void {
            DB::table('reservation_days')->insertOrIgnore(['reservation_date' => $validated['date'], 'created_at' => now()]);
            DB::table('reservation_days')->where('reservation_date', $validated['date'])->lockForUpdate()->first();
            $overlaps = DB::table('reservation_slots')->whereDate('slot_date', $validated['date'])->where('status', '<>', 'closed')->where('start_time', '<', $validated['end_time'].':00')->where('end_time', '>', $validated['start_time'].':00')->exists();
            if ($overlaps) {
                throw ValidationException::withMessages(['start_time' => 'This time overlaps another open reservation slot.']);
            }            DB::table('reservation_slots')->insert(['slot_date' => $validated['date'],                'start_time' => $validated['start_time'].':00',                'end_time' => $validated['end_time'].':00',                'capacity' => $validated['capacity'],                'reserved_count' => 0,                'status' => 'available',                'created_at' => now()]);
        });

        return redirect()->route('owner.slots.index', ['date' => $validated['date']])->with('success', 'Reservation slot added.');
    }

    public function update(Request $request, int $slotId): RedirectResponse
    {
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d'],            'capacity' => ['required', 'integer', 'min:1', 'max:20'],            'status' => ['required', 'in:available,closed']]);
        DB::transaction(function () use ($slotId, $validated, $request): void {
            $slot = DB::table('reservation_slots')->where('slot_id', $slotId)->lockForUpdate()->first();
            abort_unless($slot && $slot->slot_date === $validated['date'], 404);
            $activeCount = DB::table('reservations')->where('slot_id', $slotId)->whereIn('status', ['pending', 'confirmed', 'pending_cancellation'])->count();
            if ($validated['capacity'] < $activeCount) {
                throw ValidationException::withMessages(['capacity' => 'Capacity cannot be lower than the number of active reservations for this time.']);
            }            $status = $validated['status'] === 'closed' ? 'closed' : ($activeCount >= $validated['capacity'] ? 'full' : 'available');
            DB::table('reservation_slots')->where('slot_id', $slotId)->update(['capacity' => $validated['capacity'],                'reserved_count' => $activeCount,                'status' => $status]);
        });

        return redirect()->route('owner.slots.index', ['date' => $validated['date']])->with('success', 'Reservation slot updated.');
    }

    public function destroy(Request $request, int $slotId): RedirectResponse
    {
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        DB::transaction(function () use ($slotId, $validated, $request): void {
            $slot = DB::table('reservation_slots')->where('slot_id', $slotId)->lockForUpdate()->first();
            abort_unless($slot && $slot->slot_date === $validated['date'], 404);
            $reservationCount = DB::table('reservations')->where('slot_id', $slotId)->count();
            if ($reservationCount > 0) {
                throw ValidationException::withMessages(['slot' => 'This slot has reservation history and cannot be deleted. Close it instead.']);
            }
            app(RecordArchiveService::class)->archive('reservation_slots', 'slot_id', $slotId, $request->user()->user_id);
        });

        return redirect()->route('owner.slots.index', ['date' => $validated['date']])->with('success', 'Reservation slot moved to the archive. It can be restored before permanent removal.');
    }
}
