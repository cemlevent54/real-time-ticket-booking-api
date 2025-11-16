<?php

namespace App\Repositories;

use App\Models\Ticket;

/**
 * TicketRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for database operations.
 * Does not contain business logic, only manages the data access layer.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on TicketRepositoryInterface, not on concrete Ticket model.
 */
class TicketRepository implements TicketRepositoryInterface
{
    /**
     * Create a new ticket.
     *
     * @param array $data
     * @return Ticket
     */
    public function create(array $data): Ticket
    {
        return Ticket::create($data);
    }

    /**
     * Get count of sold tickets for event.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int
    {
        return Ticket::where('event_id', $eventId)->count();
    }
}

