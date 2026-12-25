<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets a request in only with the bearer token whose SHA-256 hash is in .env. No hash, no access. */
class EnsureApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $hash = strtolower(trim((string) config('services.private_api.token_hash')));
        $token = (string) $request->bearerToken();

        if ($token === '' || strlen($hash) !== 64 || ! hash_equals($hash, hash('sha256', $token))) {
            return response()->json(['message' => 'Invalid API token.'], 401);
        }

        return $next($request);
    }
}
