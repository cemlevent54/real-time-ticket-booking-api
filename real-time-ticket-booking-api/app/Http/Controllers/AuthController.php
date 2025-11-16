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
 * This controller is only responsible for HTTP request/response management.
 * It does not contain any business logic, delegates all operations to AuthService.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on AuthService, injected via constructor injection.
 * This increases testability and flexibility.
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
     * Register a new user.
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
                'message' => 'Registration successful.',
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
                'message' => 'Registration failed.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Authenticate user and return JWT token.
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
                'message' => 'Login successful.',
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
                'message' => 'Login failed.',
                'errors' => $e->errors(),
            ], 422);
        }
    }

    /**
     * Logout user.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
        ], 200);
    }
}

