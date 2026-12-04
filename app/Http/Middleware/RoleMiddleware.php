<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (! $user->is_active) {
            $user->currentAccessToken()?->delete();

            return response()->json([
                'message' => 'Your account has been suspended.',
            ], 403);
        }

        if (! in_array($user->primary_role, $roles, true)) {
            return response()->json([
                'message' => 'Unauthorized access.',
            ], 403);
        }

        return $next($request);
    }
}