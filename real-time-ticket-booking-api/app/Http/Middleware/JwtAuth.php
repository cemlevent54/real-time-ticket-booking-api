<?php

namespace App\Http\Middleware;

use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * JwtAuth Middleware
 * 
 * Validates JWT token and adds user to the request.
 * Since JWT is stateless, the token is validated on every request.
 */
class JwtAuth
{
    public function __construct(
        private JwtService $jwtService
    ) {
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Log::channel('stderr')->debug("[JWT AUTH MIDDLEWARE] Token validation started", [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ]);

        $token = $request->bearerToken() ?? $request->header('Authorization');

        // Extract token from Authorization header (Bearer token format)
        if ($token && str_starts_with($token, 'Bearer ')) {
            $token = substr($token, 7);
        }

        if (!$token) {
            Log::channel('stderr')->warning("[JWT AUTH MIDDLEWARE] Token not found");
            return response()->json([
                'success' => false,
                'message' => 'Token not found.',
            ], 401);
        }

        Log::channel('stderr')->debug("[JWT AUTH MIDDLEWARE] Token found", [
            'token_preview' => substr($token, 0, 30) . '...',
        ]);

        // Validate token
        $payload = $this->jwtService->validateToken($token);

        if (!$payload) {
            Log::channel('stderr')->warning("[JWT AUTH MIDDLEWARE] Token validation failed");
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired token.',
            ], 401);
        }

        // Add user to request
        $user = \App\Models\User::find($payload['sub']);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        Log::channel('stderr')->info("[JWT AUTH MIDDLEWARE] User authenticated", [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return $next($request);
    }
}

