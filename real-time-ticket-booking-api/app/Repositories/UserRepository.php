<?php

namespace App\Repositories;

use App\Models\User;

/**
 * UserRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for database operations.
 * Does not contain business logic, only manages the data access layer.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on UserRepositoryInterface, not on concrete User model.
 */
class UserRepository implements UserRepositoryInterface
{
    /**
     * Find user by email address.
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Create a new user.
     *
     * @param array $data
     * @return User
     */
    public function create(array $data): User
    {
        return User::create($data);
    }
}

