<?php

namespace App\Repositories;

use App\Models\User;

/**
 * UserRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * Bu interface sadece User veri erişim işlemlerini tanımlar.
 * Repository pattern ile veri erişim katmanını soyutlar ve
 * bağımlılıkları tersine çevirir (Dependency Inversion Principle).
 */
interface UserRepositoryInterface
{
    /**
     * Email adresine göre kullanıcı bulur.
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User;

    /**
     * Yeni kullanıcı oluşturur.
     *
     * @param array $data
     * @return User
     */
    public function create(array $data): User;
}

