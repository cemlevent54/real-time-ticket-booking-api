<?php

namespace App\Repositories;

use App\Models\Seat;
use Illuminate\Database\Eloquent\Collection;

/**
 * SeatRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * This interface only defines Seat data access operations.
 */
interface SeatRepositoryInterface
{
    /**
     * Find seat by ID.
     *
     * @param string $id
     * @return Seat|null
     */
    public function findById(string $id): ?Seat;

    /**
     * Find seat by ID (with row lock) - Optional, can be used if needed.
     *
     * @param string $id
     * @return Seat|null
     */
    public function findByIdWithLock(string $id): ?Seat;

    /**
     * Get available seats for event.
     *
     * @param string $eventId
     * @param int $limit
     * @return Collection
     */
    public function findAvailableByEvent(string $eventId, int $limit = 10): Collection;

    /**
     * Get total seat count for event.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int;

    /**
     * Update seat status.
     *
     * @param Seat $seat
     * @param string $status
     * @return bool
     */
    public function updateStatus(Seat $seat, string $status): bool;

    /**
     * Create seats in bulk.
     *
     * @param string $eventId
     * @param int $totalSeats
     * @return int Number of seats created
     */
    public function createBulk(string $eventId, int $totalSeats): int;
}

