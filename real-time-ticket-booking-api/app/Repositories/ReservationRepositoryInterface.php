<?php

namespace App\Repositories;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;

/**
 * ReservationRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * This interface only defines Reservation data access operations.
 * Abstracts the data access layer with repository pattern and
 * inverts dependencies (Dependency Inversion Principle).
 */
interface ReservationRepositoryInterface
{
    /**
     * Find reservation by ID.
     *
     * @param string $id
     * @return Reservation|null
     */
    public function findById(string $id): ?Reservation;

    /**
     * Find active reservation by event and seat.
     *
     * @param string $eventId
     * @param string $seatId
     * @return Reservation|null
     */
    public function findActiveByEventAndSeat(string $eventId, string $seatId): ?Reservation;

    /**
     * Create a new reservation.
     *
     * @param array $data
     * @return Reservation
     */
    public function create(array $data): Reservation;

    /**
     * Update reservation.
     *
     * @param Reservation $reservation
     * @param array $data
     * @return Reservation
     */
    public function update(Reservation $reservation, array $data): Reservation;

    /**
     * Get expired reservations.
     *
     * @param int $limit
     * @return Collection
     */
    public function findExpired(int $limit = 100): Collection;

    /**
     * Get count of active reservations for event.
     *
     * @param string $eventId
     * @return int
     */
    public function countActiveByEvent(string $eventId): int;

    /**
     * Cancel reservation.
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function cancel(Reservation $reservation): bool;

    /**
     * Permanently delete reservation (hard delete).
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function forceDelete(Reservation $reservation): bool;

}

