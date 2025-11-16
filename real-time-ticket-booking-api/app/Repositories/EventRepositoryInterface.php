<?php

namespace App\Repositories;

use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * EventRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * This interface only defines Event data access operations.
 * Abstracts the data access layer with repository pattern and
 * inverts dependencies (Dependency Inversion Principle).
 */
interface EventRepositoryInterface
{
    /**
     * Get all events (paginated).
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAll(int $perPage = 15): LengthAwarePaginator;

    /**
     * Find event by ID.
     *
     * @param string $id
     * @return Event|null
     */
    public function findById(string $id): ?Event;

    /**
     * Create a new event.
     *
     * @param array $data
     * @return Event
     */
    public function create(array $data): Event;

    /**
     * Update event.
     *
     * @param Event $event
     * @param array $data
     * @return Event
     */
    public function update(Event $event, array $data): Event;

    /**
     * Delete event (soft delete).
     *
     * @param Event $event
     * @return bool
     */
    public function delete(Event $event): bool;

    /**
     * Permanently delete event.
     *
     * @param Event $event
     * @return bool
     */
    public function forceDelete(Event $event): bool;
}

