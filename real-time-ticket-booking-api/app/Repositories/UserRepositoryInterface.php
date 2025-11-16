<?php

namespace App\Repositories;

use App\Models\User;

/**
 * UserRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * This interface only defines User data access operations.
 * Abstracts the data access layer with repository pattern and
 * inverts dependencies (Dependency Inversion Principle).
 */
interface UserRepositoryInterface
{
    /**
     * Find user by email address.
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User;

    /**
     * Create a new user.
     *
     * @param array $data
     * @return User
     */
    public function create(array $data): User;
}

