<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Member areas are closed until an admin approves the registration. */
class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isApproved()) {
            return $request->expectsJson()
                ? abort(403, 'Your account is waiting for admin approval.')
                : redirect()->route('account.pending');
        }

        return $next($request);
    }
}
