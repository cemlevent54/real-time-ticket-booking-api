<?php

namespace App\Repositories;

use App\Models\Ticket;

/**
 * TicketRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece veritabanı işlemlerinden sorumludur.
 * İş mantığı içermez, sadece veri erişim katmanını yönetir.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * TicketRepositoryInterface'e bağımlıdır, somut Ticket model'ine değil.
 */
class TicketRepository implements TicketRepositoryInterface
{
    /**
     * Yeni ticket oluşturur.
     *
     * @param array $data
     * @return Ticket
     */
    public function create(array $data): Ticket
    {
        return Ticket::create($data);
    }

    /**
     * Event için satılmış ticket sayısını getirir.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int
    {
        return Ticket::where('event_id', $eventId)->count();
    }
}

