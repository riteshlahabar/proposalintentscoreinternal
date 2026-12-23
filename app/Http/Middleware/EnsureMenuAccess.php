<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuses inactive users and roles, and any admin route the user's menus do not include. */
class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->hasPortalAccess() && $user->canOpen($request->route()?->getName()), 403);

        return $next($request);
    }
}
