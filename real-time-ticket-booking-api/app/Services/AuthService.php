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
 * This class is only responsible for authentication business logic.
 * Does not handle HTTP requests or database operations.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on UserRepositoryInterface and JwtService, not on concrete implementations.
 * This allows different repository and token services to be used.
 * 
 * SOLID - Open/Closed Principle (OCP):
 * Extensible through interfaces, closed for modification.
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
     * Register a new user.
     * 
     * @param array $data ['name', 'email', 'password']
     * @return array ['user' => User, 'token' => string]
     * @throws ValidationException
     */
    public function register(array $data): array
    {
        Log::channel('stderr')->info("[AUTH SERVICE] Register process started", [
            'email' => $data['email'],
            'name' => $data['name'],
        ]);

        // Check if email already exists
        $existingUser = $this->userRepository->findByEmail($data['email']);

        if ($existingUser) {
            Log::channel('stderr')->warning("[AUTH SERVICE] Email already in use", [
                'email' => $data['email'],
            ]);
            throw ValidationException::withMessages([
                'email' => ['This email address is already in use.'],
            ]);
        }

        // Hash password
        $data['password'] = Hash::make($data['password']);
        Log::channel('stderr')->debug("[AUTH SERVICE] Password hashed");

        // Create user
        $user = $this->userRepository->create($data);
        Log::channel('stderr')->info("[AUTH SERVICE] User created", [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        // Generate JWT token
        // JWT token structure: header.payload.signature
        // Header: {"alg": "HS256", "typ": "JWT"}
        // Payload: {"sub": user_id, "email": email, "iat": timestamp, "exp": timestamp}
        // Signature: HMACSHA256(base64UrlEncode(header) + "." + base64UrlEncode(payload), secret)
        $token = $this->jwtService->generateToken($user);
        Log::channel('stderr')->info("[AUTH SERVICE] JWT token generated", [
            'user_id' => $user->id,
            'token_preview' => substr($token, 0, 30) . '...',
        ]);

        Log::channel('stderr')->info("[AUTH SERVICE] Register process successful", [
            'user_id' => $user->id,
        ]);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Login user.
     * 
     * @param array $data ['email', 'password']
     * @return array ['user' => User, 'token' => string]
     * @throws ValidationException
     */
    public function login(array $data): array
    {
        Log::channel('stderr')->info("[AUTH SERVICE] Login process started", [
            'email' => $data['email'],
        ]);

        // Authenticate using Auth::attempt
        if (!Auth::attempt($data)) {
            Log::channel('stderr')->warning("[AUTH SERVICE] Login failed - Invalid email or password", [
                'email' => $data['email'],
            ]);
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        // Get authenticated user
        $user = Auth::user();
        Log::channel('stderr')->info("[AUTH SERVICE] Authentication successful", [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        // Generate JWT token
        // JWT token structure: header.payload.signature
        // Header: {"alg": "HS256", "typ": "JWT"}
        // Payload: {"sub": user_id, "email": email, "iat": timestamp, "exp": timestamp}
        // Signature: HMACSHA256(base64UrlEncode(header) + "." + base64UrlEncode(payload), secret)
        $token = $this->jwtService->generateToken($user);
        Log::channel('stderr')->info("[AUTH SERVICE] JWT token generated", [
            'user_id' => $user->id,
            'token_preview' => substr($token, 0, 30) . '...',
        ]);

        Log::channel('stderr')->info("[AUTH SERVICE] Login process successful", [
            'user_id' => $user->id,
        ]);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}

