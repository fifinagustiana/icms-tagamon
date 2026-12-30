<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoSprintMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            $requestedMode = $request->query('demo_sprint');
            if ($requestedMode === '2') {
                $request->session()->put('demo_sprint', '2');
            } elseif (in_array($requestedMode, ['all', 'full', 'reset'], true)) {
                $request->session()->forget('demo_sprint');
            }
        }

        return $next($request);
    }
}
