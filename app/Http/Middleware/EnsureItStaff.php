<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureItStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isItStaff()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthorized. IT staff access required.',
                ], 401);
            }

            return redirect()->route('it.login');
        }

        return $next($request);
    }
}
