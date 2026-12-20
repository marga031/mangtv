<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('customer.*', function ($view): void {
            $user = auth()->user();
            $unread = 0;

            if ($user?->customer_id && Schema::hasTable('notifications')) {
                $unread = DB::table('notifications')
                    ->where('customer_id', $user->customer_id)
                    ->whereNull('read_at')
                    ->count();
            }

            $view->with('unreadNotificationCount', $unread);
        });
    }
}
