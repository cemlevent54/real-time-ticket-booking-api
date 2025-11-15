<?php

namespace App\Repositories;

use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * EventRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * Bu interface sadece Event veri erişim işlemlerini tanımlar.
 * Repository pattern ile veri erişim katmanını soyutlar ve
 * bağımlılıkları tersine çevirir (Dependency Inversion Principle).
 */
interface EventRepositoryInterface
{
    /**
     * Tüm event'leri getirir (paginated).
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAll(int $perPage = 15): LengthAwarePaginator;

    /**
     * ID'ye göre event bulur.
     *
     * @param string $id
     * @return Event|null
     */
    public function findById(string $id): ?Event;

    /**
     * Yeni event oluşturur.
     *
     * @param array $data
     * @return Event
     */
    public function create(array $data): Event;

    /**
     * Event'i günceller.
     *
     * @param Event $event
     * @param array $data
     * @return Event
     */
    public function update(Event $event, array $data): Event;

    /**
     * Event'i siler (soft delete).
     *
     * @param Event $event
     * @return bool
     */
    public function delete(Event $event): bool;

    /**
     * Event'i kalıcı olarak siler.
     *
     * @param Event $event
     * @return bool
     */
    public function forceDelete(Event $event): bool;
}

