<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * JwtService
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece JWT token üretimi ve doğrulamasından sorumludur.
 * 
 * JWT token yapısı:
 * - Header: Token tipi ve algoritma bilgisi
 * - Payload: Kullanıcı bilgileri ve metadata (exp, iat, sub)
 * - Signature: Header + Payload + Secret key ile oluşturulan imza
 */
class JwtService
{
    private string $secret;
    private string $algorithm;
    private int $expiration;

    public function __construct()
    {
        $this->secret = config('jwt.secret', env('JWT_SECRET', 'your-secret-key-change-this-in-production'));
        $this->algorithm = config('jwt.algorithm', 'HS256');
        $this->expiration = config('jwt.expiration', 3600); // 1 saat
    }

    /**
     * JWT token üretir.
     * 
     * JWT token 3 bölümden oluşur:
     * 1. Header: {"alg": "HS256", "typ": "JWT"}
     * 2. Payload: {"sub": user_id, "email": email, "iat": timestamp, "exp": timestamp}
     * 3. Signature: HMACSHA256(base64UrlEncode(header) + "." + base64UrlEncode(payload), secret)
     * 
     * @param User $user
     * @return string JWT token
     */
    public function generateToken(User $user): string
    {
        Log::channel('stderr')->debug("🔧 [JWT SERVICE] Token üretimi başlatıldı", [
            'user_id' => $user->id,
            'algorithm' => $this->algorithm,
            'expiration' => $this->expiration,
        ]);

        // Header oluştur
        $header = [
            'alg' => $this->algorithm,
            'typ' => 'JWT'
        ];

        // Payload oluştur
        $now = time();
        $payload = [
            'sub' => $user->id, // Subject (kullanıcı ID)
            'email' => $user->email,
            'name' => $user->name,
            'iat' => $now, // Issued at (oluşturulma zamanı)
            'exp' => $now + $this->expiration, // Expiration (sona erme zamanı)
        ];

        Log::channel('stderr')->debug("📦 [JWT SERVICE] Payload oluşturuldu", [
            'payload' => $payload,
        ]);

        // Base64URL encode
        $base64Header = $this->base64UrlEncode(json_encode($header));
        $base64Payload = $this->base64UrlEncode(json_encode($payload));

        // Signature oluştur
        $signature = $this->createSignature($base64Header, $base64Payload);
        $base64Signature = $this->base64UrlEncode($signature);

        // JWT token oluştur: header.payload.signature
        $token = $base64Header . '.' . $base64Payload . '.' . $base64Signature;

        Log::channel('stderr')->debug("✅ [JWT SERVICE] Token oluşturuldu", [
            'token_length' => strlen($token),
            'expires_at' => date('Y-m-d H:i:s', $payload['exp']),
        ]);

        return $token;
    }

    /**
     * JWT token'ı doğrular ve payload'ı döner.
     * 
     * @param string $token
     * @return array|null Payload veya null (geçersiz token)
     */
    public function validateToken(string $token): ?array
    {
        Log::channel('stderr')->debug("🔍 [JWT SERVICE] Token doğrulama başlatıldı");

        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            Log::channel('stderr')->warning("⚠️ [JWT SERVICE] Token formatı geçersiz - 3 parça bekleniyor", [
                'parts_count' => count($parts),
            ]);
            return null;
        }

        [$base64Header, $base64Payload, $base64Signature] = $parts;

        // Signature doğrulama
        $signature = $this->base64UrlDecode($base64Signature);
        $expectedSignature = $this->createSignature($base64Header, $base64Payload);

        if (!hash_equals($expectedSignature, $signature)) {
            Log::channel('stderr')->warning("⚠️ [JWT SERVICE] Token signature geçersiz");
            return null; // Signature geçersiz
        }

        // Payload'ı decode et
        $payload = json_decode($this->base64UrlDecode($base64Payload), true);

        // Expiration kontrolü
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            Log::channel('stderr')->warning("⚠️ [JWT SERVICE] Token süresi dolmuş", [
                'expires_at' => date('Y-m-d H:i:s', $payload['exp']),
                'current_time' => date('Y-m-d H:i:s'),
            ]);
            return null; // Token süresi dolmuş
        }

        Log::channel('stderr')->debug("✅ [JWT SERVICE] Token doğrulandı", [
            'user_id' => $payload['sub'] ?? null,
        ]);

        return $payload;
    }

    /**
     * Signature oluşturur.
     * 
     * @param string $base64Header
     * @param string $base64Payload
     * @return string
     */
    private function createSignature(string $base64Header, string $base64Payload): string
    {
        $data = $base64Header . '.' . $base64Payload;

        return hash_hmac('sha256', $data, $this->secret, true);
    }

    /**
     * Base64URL encode yapar.
     * 
     * @param string $data
     * @return string
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64URL decode yapar.
     * 
     * @param string $data
     * @return string
     */
    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Token'dan kullanıcı ID'sini alır.
     * 
     * @param string $token
     * @return int|null
     */
    public function getUserIdFromToken(string $token): ?int
    {
        $payload = $this->validateToken($token);
        return $payload['sub'] ?? null;
    }
}

