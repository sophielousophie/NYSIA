<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()->email_verified_at === null, 403, 'email_not_verified');

        return $next($request);
    }
}
