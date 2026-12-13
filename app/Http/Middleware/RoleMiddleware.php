<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = auth()->user();

        // Check if the user is authenticated and has a role
        if (!$user || !$user->roles()->whereIn('name', $roles)->exists()) {
            abort(403, 'Unauthorized');
        }

        // An admin can block a user's login by flipping can_login off on
        // their role relations (UserController::toggleLogin). The pivot
        // defaults to can_login = true, so only explicitly blocked users
        // fail this check.
        if (!$user->roles()->where('can_login', true)->exists()) {
            abort(403, 'Your login has been disabled. Contact your administrator.');
        }

        return $next($request);
    }
}
