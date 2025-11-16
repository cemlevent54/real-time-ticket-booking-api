<?php

namespace App\Repositories;

use App\Models\Ticket;

/**
 * TicketRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * This interface only defines Ticket data access operations.
 * Abstracts the data access layer with repository pattern and
 * inverts dependencies (Dependency Inversion Principle).
 */
interface TicketRepositoryInterface
{
    /**
     * Create a new ticket.
     *
     * @param array $data
     * @return Ticket
     */
    public function create(array $data): Ticket;

    /**
     * Get count of sold tickets for event.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int;
}

