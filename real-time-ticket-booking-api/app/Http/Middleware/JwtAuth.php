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
 * JWT token'ı doğrular ve kullanıcıyı request'e ekler.
 * JWT stateless olduğu için her istekte token doğrulanır.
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
        Log::channel('stderr')->debug("🔐 [JWT AUTH MIDDLEWARE] Token kontrolü başlatıldı", [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ]);

        $token = $request->bearerToken() ?? $request->header('Authorization');

        // Authorization header'dan token'ı al (Bearer token formatı)
        if ($token && str_starts_with($token, 'Bearer ')) {
            $token = substr($token, 7);
        }

        if (!$token) {
            Log::channel('stderr')->warning("⚠️ [JWT AUTH MIDDLEWARE] Token bulunamadı");
            return response()->json([
                'success' => false,
                'message' => 'Token bulunamadı.',
            ], 401);
        }

        Log::channel('stderr')->debug("🔍 [JWT AUTH MIDDLEWARE] Token bulundu", [
            'token_preview' => substr($token, 0, 30) . '...',
        ]);

        // Token'ı doğrula
        $payload = $this->jwtService->validateToken($token);

        if (!$payload) {
            Log::channel('stderr')->warning("⚠️ [JWT AUTH MIDDLEWARE] Token doğrulama başarısız");
            return response()->json([
                'success' => false,
                'message' => 'Geçersiz veya süresi dolmuş token.',
            ], 401);
        }

        // Kullanıcıyı request'e ekle
        $user = \App\Models\User::find($payload['sub']);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        Log::channel('stderr')->info("✅ [JWT AUTH MIDDLEWARE] Kullanıcı doğrulandı", [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return $next($request);
    }
}

