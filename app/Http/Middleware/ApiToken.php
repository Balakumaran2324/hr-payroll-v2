<?php
namespace App\Http\Middleware;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ApiToken
{
    public function handle($request, \Closure $next)
    {
        $token = $request->bearerToken();
        $user = $token ? User::where('api_token', hash('sha256', $token))->where('api_token_expires_at', '>', now())->first() : null;
        if (!$user) return response()->json(['message' => 'Unauthenticated'], 401);
        Auth::setUser($user);
        return $next($request);
    }
}
