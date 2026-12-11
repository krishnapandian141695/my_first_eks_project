<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdempotencyKeyIsPresent
{
    public function handle(Request $request, Closure $next): Response
    {
        if (blank(trim((string) $request->header('Idempotency-Key')))) {
            return response()->json([
                'message' => 'Idempotency-Key header is required.',
            ], 422);
        }

        return $next($request);
    }
}