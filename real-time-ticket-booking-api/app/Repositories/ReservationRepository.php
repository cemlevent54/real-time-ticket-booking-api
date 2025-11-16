<?php

namespace App\Repositories;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;

/**
 * ReservationRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for database operations.
 * Does not contain business logic, only manages the data access layer.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on ReservationRepositoryInterface, not on concrete Reservation model.
 */
class ReservationRepository implements ReservationRepositoryInterface
{
    /**
     * Find reservation by ID.
     *
     * @param string $id
     * @return Reservation|null
     */
    public function findById(string $id): ?Reservation
    {
        return Reservation::find($id);
    }

    /**
     * Find active reservation by event and seat.
     *
     * @param string $eventId
     * @param string $seatId
     * @return Reservation|null
     */
    public function findActiveByEventAndSeat(string $eventId, string $seatId): ?Reservation
    {
        return Reservation::where('event_id', $eventId)
            ->where('seat_id', $seatId)
            ->where('status', Reservation::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Create a new reservation.
     *
     * @param array $data
     * @return Reservation
     */
    public function create(array $data): Reservation
    {
        return Reservation::create($data);
    }

    /**
     * Update reservation.
     *
     * @param Reservation $reservation
     * @param array $data
     * @return Reservation
     */
    public function update(Reservation $reservation, array $data): Reservation
    {
        $reservation->update($data);
        return $reservation->fresh();
    }

    /**
     * Get expired reservations.
     *
     * @param int $limit
     * @return Collection
     */
    public function findExpired(int $limit = 100): Collection
    {
        return Reservation::where('status', Reservation::STATUS_PENDING)
            ->where('expires_at', '<=', now())
            ->limit($limit)
            ->get();
    }

    /**
     * Get count of active reservations for event.
     *
     * @param string $eventId
     * @return int
     */
    public function countActiveByEvent(string $eventId): int
    {
        return Reservation::where('event_id', $eventId)
            ->where('status', Reservation::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->count();
    }

    /**
     * Cancel reservation.
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function cancel(Reservation $reservation): bool
    {
        return $reservation->update(['status' => Reservation::STATUS_CANCELLED]);
    }

    /**
     * Permanently delete reservation (hard delete).
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function forceDelete(Reservation $reservation): bool
    {
        return $reservation->forceDelete();
    }
}

