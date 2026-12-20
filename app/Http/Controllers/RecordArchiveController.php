<?php

namespace App\Http\Controllers;

use App\Services\RecordArchiveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RecordArchiveController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'owner', 403);
        $archives = DB::table('record_archives')
            ->leftJoin('users', 'users.user_id', '=', 'record_archives.archived_by')
            ->select('record_archives.*', 'users.full_name as archived_by_name')
            ->where('expires_at', '>', now())
            ->orderBy('expires_at')
            ->paginate(25);

        return view('owner.archives', compact('archives'));
    }

    public function restore(Request $request, int $archiveId, RecordArchiveService $archiveService): RedirectResponse
    {
        abort_unless($request->user()?->role === 'owner', 403);
        $archiveService->restore($archiveId);

        return back()->with('success', 'The record has been restored.');
    }
}
