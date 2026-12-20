<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerNotificationController extends Controller
{
    public function markOne(Request $request, int $notification): RedirectResponse|JsonResponse
    {
        $updated = DB::table('notifications')
            ->where('notification_id', $notification)
            ->where('customer_id', (int) $request->user()->customer_id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['updated' => $updated > 0]);
        }

        return back()->with('success', 'Notification marked as read.');
    }
}
