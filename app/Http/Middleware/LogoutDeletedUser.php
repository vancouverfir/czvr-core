<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogoutDeletedUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->deleted) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'This account has been deleted.'], 401)
                : redirect()->route('index');
        }

        return $next($request);
    }
}
