<?php

namespace App\Http\Middleware\AIAgent;

use Closure;

class AdminAccess
{
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        abort_unless(
            $user
                && $user->status === 'Active'
                && method_exists($user, 'hasAnyRole')
                && $user->hasAnyRole(['SuperAdmin', 'Admin']),
            403
        );

        return $next($request);
    }
}
