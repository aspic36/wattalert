<?php

namespace App\Http\Middleware;

use App\Services\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function __construct(private SecurityLogger $securityLogger) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return response()->json(['message' => 'Non authentifié.'], Response::HTTP_UNAUTHORIZED);
        }

        if (! $request->user()->isAdmin()) {
            $this->securityLogger->record('admin_access_denied', $request, $request->user(), [
                'path' => $request->path(),
            ]);

            abort(Response::HTTP_FORBIDDEN, 'Accès réservé aux administrateurs.');
        }

        return $next($request);
    }
}
