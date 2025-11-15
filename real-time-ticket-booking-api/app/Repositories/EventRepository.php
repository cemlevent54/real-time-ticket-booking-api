<?php

namespace App\Repositories;

use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * EventRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece veritabanı işlemlerinden sorumludur.
 * İş mantığı içermez, sadece veri erişim katmanını yönetir.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * EventRepositoryInterface'e bağımlıdır, somut Event model'ine değil.
 */
class EventRepository implements EventRepositoryInterface
{
    /**
     * Tüm event'leri getirir (paginated).
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return Event::with(['seats', 'reservations', 'tickets'])
            ->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc')
            ->paginate($perPage);
    }

    /**
     * ID'ye göre event bulur.
     *
     * @param string $id
     * @return Event|null
     */
    public function findById(string $id): ?Event
    {
        return Event::with(['seats', 'reservations', 'tickets'])
            ->find($id);
    }

    /**
     * Yeni event oluşturur.
     *
     * @param array $data
     * @return Event
     */
    public function create(array $data): Event
    {
        return Event::create($data);
    }

    /**
     * Event'i günceller.
     *
     * @param Event $event
     * @param array $data
     * @return Event
     */
    public function update(Event $event, array $data): Event
    {
        $event->update($data);
        return $event->fresh();
    }

    /**
     * Event'i siler (soft delete).
     *
     * @param Event $event
     * @return bool
     */
    public function delete(Event $event): bool
    {
        return $event->delete();
    }

    /**
     * Event'i kalıcı olarak siler.
     *
     * @param Event $event
     * @return bool
     */
    public function forceDelete(Event $event): bool
    {
        return $event->forceDelete();
    }
}

