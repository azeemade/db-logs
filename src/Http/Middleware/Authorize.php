<?php

namespace Azeemade\DbLogs\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class Authorize
{
    public function handle(Request $request, Closure $next)
    {
        // Check only if it's the dashboard route, excluding logging in if we add a login route later
        // But requested feature is: "allow dasbord and api logout timeout after 2 mins"
        // Wait, dashboard currently has no login page, it's open. The prompt implied passkey protection or session based protection?
        // "allow dasbord and api logout timeout after 2 mins" implies there is a login. 
        // Previously we assumed dashboard is protected by users' own Auth guard.
        // If the user wants a timeout, it implies an authorization state.

        // Let's implement a simple passkey gate. If user hasn't entered passkey in 2 minutes, redirect to a "login" prompt.
        // We will store 'db_logs_auth_time' in session.

        $timeout = config('db-logs.timeout', 120);

        if (Session::has('db_logs_authorized')) {
            $lastActivity = Session::get('db_logs_last_activity', 0);

            if (time() - $lastActivity > $timeout) {
                Session::forget(['db_logs_authorized', 'db_logs_last_activity']);
                // Continue to authorize check down below
            } else {
                Session::put('db_logs_last_activity', time());
                return $next($request);
            }
        }

        // Check if this is a login attempt
        if ($request->isMethod('POST') && $request->has('passkey')) {
            if ($request->input('passkey') === config('db-logs.api_passkey')) {
                Session::put('db_logs_authorized', true);
                Session::put('db_logs_last_activity', time());
                return $next($request);
            } else {
                return response('Unauthorized', 401);
            }
        }

        // If not authorized, show a simple passkey form
        // Assuming this is a web route.
        return response()->view('db-logs::authorize');
    }
}
