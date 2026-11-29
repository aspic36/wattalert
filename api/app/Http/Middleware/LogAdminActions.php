<?php

namespace App\Http\Middleware;

use App\Services\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAdminActions
{
    public function __construct(private SecurityLogger $securityLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null && $request->method() !== 'GET') {
            $this->securityLogger->record('admin_action', $request, $request->user(), [
                'method' => $request->method(),
                'path' => $request->path(),
            ]);
        }

        return $next($request);
    }
}
