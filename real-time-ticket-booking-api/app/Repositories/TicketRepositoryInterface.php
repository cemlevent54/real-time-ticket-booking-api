<?php

namespace App\Repositories;

use App\Models\Ticket;

/**
 * TicketRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * Bu interface sadece Ticket veri erişim işlemlerini tanımlar.
 * Repository pattern ile veri erişim katmanını soyutlar ve
 * bağımlılıkları tersine çevirir (Dependency Inversion Principle).
 */
interface TicketRepositoryInterface
{
    /**
     * Yeni ticket oluşturur.
     *
     * @param array $data
     * @return Ticket
     */
    public function create(array $data): Ticket;

    /**
     * Event için satılmış ticket sayısını getirir.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int;
}

