<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * JwtService
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for JWT token generation and validation.
 * 
 * JWT token structure:
 * - Header: Token type and algorithm information
 * - Payload: User information and metadata (exp, iat, sub)
 * - Signature: Signature created with Header + Payload + Secret key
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
        $this->expiration = config('jwt.expiration', 3600); // 1 hour
    }

    /**
     * Generate JWT token.
     * 
     * JWT token consists of 3 parts:
     * 1. Header: {"alg": "HS256", "typ": "JWT"}
     * 2. Payload: {"sub": user_id, "email": email, "iat": timestamp, "exp": timestamp}
     * 3. Signature: HMACSHA256(base64UrlEncode(header) + "." + base64UrlEncode(payload), secret)
     * 
     * @param User $user
     * @return string JWT token
     */
    public function generateToken(User $user): string
    {
        Log::channel('stderr')->debug("[JWT SERVICE] Token generation started", [
            'user_id' => $user->id,
            'algorithm' => $this->algorithm,
            'expiration' => $this->expiration,
        ]);

        // Create header
        $header = [
            'alg' => $this->algorithm,
            'typ' => 'JWT'
        ];

        // Create payload
        $now = time();
        $payload = [
            'sub' => $user->id, // Subject (user ID)
            'email' => $user->email,
            'name' => $user->name,
            'iat' => $now, // Issued at (creation time)
            'exp' => $now + $this->expiration, // Expiration (expiry time)
        ];

        Log::channel('stderr')->debug("[JWT SERVICE] Payload created", [
            'payload' => $payload,
        ]);

        // Base64URL encode
        $base64Header = $this->base64UrlEncode(json_encode($header));
        $base64Payload = $this->base64UrlEncode(json_encode($payload));

        // Create signature
        $signature = $this->createSignature($base64Header, $base64Payload);
        $base64Signature = $this->base64UrlEncode($signature);

        // Create JWT token: header.payload.signature
        $token = $base64Header . '.' . $base64Payload . '.' . $base64Signature;

        Log::channel('stderr')->debug("[JWT SERVICE] Token created", [
            'token_length' => strlen($token),
            'expires_at' => date('Y-m-d H:i:s', $payload['exp']),
        ]);

        return $token;
    }

    /**
     * Validate JWT token and return payload.
     * 
     * @param string $token
     * @return array|null Payload or null (invalid token)
     */
    public function validateToken(string $token): ?array
    {
        Log::channel('stderr')->debug("[JWT SERVICE] Token validation started");

        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            Log::channel('stderr')->warning("[JWT SERVICE] Invalid token format - 3 parts expected", [
                'parts_count' => count($parts),
            ]);
            return null;
        }

        [$base64Header, $base64Payload, $base64Signature] = $parts;

        // Validate signature
        $signature = $this->base64UrlDecode($base64Signature);
        $expectedSignature = $this->createSignature($base64Header, $base64Payload);

        if (!hash_equals($expectedSignature, $signature)) {
            Log::channel('stderr')->warning("[JWT SERVICE] Invalid token signature");
            return null; // Invalid signature
        }

        // Decode payload
        $payload = json_decode($this->base64UrlDecode($base64Payload), true);

        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            Log::channel('stderr')->warning("[JWT SERVICE] Token expired", [
                'expires_at' => date('Y-m-d H:i:s', $payload['exp']),
                'current_time' => date('Y-m-d H:i:s'),
            ]);
            return null; // Token expired
        }

        Log::channel('stderr')->debug("[JWT SERVICE] Token validated", [
            'user_id' => $payload['sub'] ?? null,
        ]);

        return $payload;
    }

    /**
     * Create signature.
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
     * Base64URL encode.
     * 
     * @param string $data
     * @return string
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64URL decode.
     * 
     * @param string $data
     * @return string
     */
    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Get user ID from token.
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

