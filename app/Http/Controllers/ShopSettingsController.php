<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\View\View;

class ShopSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()?->role === 'owner', 403);
        $settings = DB::table('shop_settings')->first();
        $accounts = User::where('role', 'staff')->orderBy('full_name')->paginate(20);

        return view('owner.settings', compact('settings', 'accounts'));
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role === 'owner', 403);
        $data = $request->validate(['shop_name' => ['required', 'string', 'max:150'],            'phone' => ['nullable', 'string', 'max:40'],            'email' => ['nullable', 'email', 'max:150'],            'address' => ['nullable', 'string', 'max:1000'],            'hours' => ['nullable', 'array'],            'hours.*' => ['nullable', 'string', 'max:60']]);
        $attributes = ['shop_name' => $data['shop_name'], 'phone' => $data['phone'] ?? null, 'email' => $data['email'] ?? null, 'address' => $data['address'] ?? null, 'operating_hours' => json_encode($data['hours'] ?? []), 'updated_by' => $request->user()->user_id, 'updated_at' => now()];
        $existing = DB::table('shop_settings')->first();
        if ($existing) {
            DB::table('shop_settings')->where('id', $existing->id)->update($attributes);
        } else {
            DB::table('shop_settings')->insert($attributes + ['created_at' => now()]);
        }

        return back()->with('success', 'Shop settings saved.');
    }
}
