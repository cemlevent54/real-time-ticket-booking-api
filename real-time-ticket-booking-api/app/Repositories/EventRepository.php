<?php

namespace App\Repositories;

use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * EventRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for database operations.
 * Does not contain business logic, only manages the data access layer.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on EventRepositoryInterface, not on concrete Event model.
 */
class EventRepository implements EventRepositoryInterface
{
    /**
     * Get all events (paginated).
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
     * Find event by ID.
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
     * Create a new event.
     *
     * @param array $data
     * @return Event
     */
    public function create(array $data): Event
    {
        return Event::create($data);
    }

    /**
     * Update event.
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
     * Delete event (soft delete).
     *
     * @param Event $event
     * @return bool
     */
    public function delete(Event $event): bool
    {
        return $event->delete();
    }

    /**
     * Permanently delete event.
     *
     * @param Event $event
     * @return bool
     */
    public function forceDelete(Event $event): bool
    {
        return $event->forceDelete();
    }
}

