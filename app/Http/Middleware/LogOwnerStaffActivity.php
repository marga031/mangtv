<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogOwnerStaffActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = $request->user();

        if (! $user || ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        if ($response->getStatusCode() >= 400 || $request->attributes->get('activity_log_recorded')) {
            return $response;
        }

        if ($response->isRedirection() && $request->session()->has('errors')) {
            return $response;
        }

        if (! Schema::hasTable('activity_logs')) {
            return $response;
        }

        $routeName = $request->route()?->getName() ?? $request->path();
        if (str_ends_with($routeName, '.quote')) {
            return $response;
        }

        $now = now();

        DB::table('activity_logs')->insert([
            'user_id' => $user->user_id,
            'action' => Str::limit(Str::snake($routeName), 120, ''),
            'details' => ucfirst(strtolower($request->method())).' request completed for '.$request->path().'.',
            'ip_address' => $request->ip(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $response;
    }
}
