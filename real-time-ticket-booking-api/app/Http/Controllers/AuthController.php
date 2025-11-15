<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * AuthController
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu controller sadece HTTP request/response yönetiminden sorumludur.
 * Hiçbir iş mantığı içermez, tüm işlemleri AuthService'e delegasyon yapar.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * AuthService'e bağımlıdır, constructor injection ile enjekte edilir.
 * Bu sayede test edilebilirlik ve esneklik artar.
 */
class AuthController extends Controller
{
    /**
     * @param AuthService $authService
     */
    public function __construct(
        private AuthService $authService
    ) {
    }

    /**
     * Kullanıcı kaydı yapar.
     * 
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->register($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Kayıt başarılı.',
                'data' => [
                    'user' => [
                        'id' => $result['user']->id,
                        'name' => $result['user']->name,
                        'email' => $result['user']->email,
                    ],
                    'token' => $result['token'],
                ],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Kayıt başarısız.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Kullanıcı girişi yapar.
     * 
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Giriş başarılı.',
                'data' => [
                    'user' => [
                        'id' => $result['user']->id,
                        'name' => $result['user']->name,
                        'email' => $result['user']->email,
                    ],
                    'token' => $result['token'],
                ],
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Giriş başarısız.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Kullanıcı çıkışı yapar.
     * 
     * Not: JWT stateless olduğu için token'ı veritabanından silmeye gerek yok.
     * Client tarafında token'ı silmek yeterlidir.
     * Eğer token blacklist mekanizması istiyorsanız, ayrı bir tablo oluşturup
     * token'ları orada saklayabilirsiniz.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        // JWT stateless olduğu için token'ı veritabanından silmeye gerek yok
        // Client tarafında token'ı silmek yeterlidir

        return response()->json([
            'success' => true,
            'message' => 'Çıkış başarılı. Token\'ı client tarafında siliniz.',
        ], 200);
    }
}

