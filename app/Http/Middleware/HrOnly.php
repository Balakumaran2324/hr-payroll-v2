<?php
namespace App\Http\Middleware;

class HrOnly
{
    public function handle($request, \Closure $next)
    {
        abort_unless($request->user()?->isHr(), 403);
        return $next($request);
    }
}
