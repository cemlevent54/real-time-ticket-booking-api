<?php

namespace App\Repositories;

use App\Models\User;

/**
 * UserRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece veritabanı işlemlerinden sorumludur.
 * İş mantığı içermez, sadece veri erişim katmanını yönetir.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * UserRepositoryInterface'e bağımlıdır, somut User model'ine değil.
 */
class UserRepository implements UserRepositoryInterface
{
    /**
     * Email adresine göre kullanıcı bulur.
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Yeni kullanıcı oluşturur.
     *
     * @param array $data
     * @return User
     */
    public function create(array $data): User
    {
        return User::create($data);
    }
}

