<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * AuthService
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece kimlik doğrulama iş mantığından sorumludur.
 * HTTP istekleri veya veritabanı işlemleri ile ilgilenmez.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * UserRepositoryInterface ve JwtService'e bağımlıdır, somut implementasyonlara değil.
 * Bu sayede farklı repository ve token servisleri kullanılabilir.
 * 
 * SOLID - Open/Closed Principle (OCP):
 * Interface kullanarak genişletilebilir, değiştirilemez yapıdadır.
 */
class AuthService
{
    /**
     * @param UserRepositoryInterface $userRepository
     * @param JwtService $jwtService
     */
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private JwtService $jwtService
    ) {
    }

    /**
     * Kullanıcı kaydı yapar.
     * 
     * @param array $data ['name', 'email', 'password']
     * @return array ['user' => User, 'token' => string]
     * @throws ValidationException
     */
    public function register(array $data): array
    {
        Log::channel('stderr')->info("🔐 [AUTH SERVICE] Register işlemi başlatıldı", [
            'email' => $data['email'],
            'name' => $data['name'],
        ]);

        // Email kontrolü - mevcut mu?
        $existingUser = $this->userRepository->findByEmail($data['email']);

        if ($existingUser) {
            Log::channel('stderr')->warning("⚠️ [AUTH SERVICE] Email zaten kullanılıyor", [
                'email' => $data['email'],
            ]);
            throw ValidationException::withMessages([
                'email' => ['Bu email adresi zaten kullanılıyor.'],
            ]);
        }

        // Password'ü hashle
        $data['password'] = Hash::make($data['password']);
        Log::channel('stderr')->debug("🔑 [AUTH SERVICE] Password hash'lendi");

        // Kullanıcıyı oluştur
        $user = $this->userRepository->create($data);
        Log::channel('stderr')->info("✅ [AUTH SERVICE] Kullanıcı oluşturuldu", [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        // JWT token oluştur
        // JWT token yapısı: header.payload.signature
        // Header: {"alg": "HS256", "typ": "JWT"}
        // Payload: {"sub": user_id, "email": email, "iat": timestamp, "exp": timestamp}
        // Signature: HMACSHA256(base64UrlEncode(header) + "." + base64UrlEncode(payload), secret)
        $token = $this->jwtService->generateToken($user);
        Log::channel('stderr')->info("🎫 [AUTH SERVICE] JWT token oluşturuldu", [
            'user_id' => $user->id,
            'token_preview' => substr($token, 0, 30) . '...',
        ]);

        Log::channel('stderr')->info("✅ [AUTH SERVICE] Register işlemi başarılı", [
            'user_id' => $user->id,
        ]);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Kullanıcı girişi yapar.
     * 
     * @param array $data ['email', 'password']
     * @return array ['user' => User, 'token' => string]
     * @throws ValidationException
     */
    public function login(array $data): array
    {
        Log::channel('stderr')->info("🔐 [AUTH SERVICE] Login işlemi başlatıldı", [
            'email' => $data['email'],
        ]);

        // Auth::attempt ile kimlik doğrulama
        if (!Auth::attempt($data)) {
            Log::channel('stderr')->warning("⚠️ [AUTH SERVICE] Login başarısız - Email veya şifre hatalı", [
                'email' => $data['email'],
            ]);
            throw ValidationException::withMessages([
                'email' => ['Email veya şifre hatalı.'],
            ]);
        }

        // Kullanıcıyı al
        $user = Auth::user();
        Log::channel('stderr')->info("✅ [AUTH SERVICE] Kimlik doğrulama başarılı", [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        // JWT token oluştur
        // JWT token yapısı: header.payload.signature
        // Header: {"alg": "HS256", "typ": "JWT"}
        // Payload: {"sub": user_id, "email": email, "iat": timestamp, "exp": timestamp}
        // Signature: HMACSHA256(base64UrlEncode(header) + "." + base64UrlEncode(payload), secret)
        $token = $this->jwtService->generateToken($user);
        Log::channel('stderr')->info("🎫 [AUTH SERVICE] JWT token oluşturuldu", [
            'user_id' => $user->id,
            'token_preview' => substr($token, 0, 30) . '...',
        ]);

        Log::channel('stderr')->info("✅ [AUTH SERVICE] Login işlemi başarılı", [
            'user_id' => $user->id,
        ]);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}

