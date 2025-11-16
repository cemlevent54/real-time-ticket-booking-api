<?php

namespace App\Repositories;

use App\Models\Seat;
use Illuminate\Database\Eloquent\Collection;

/**
 * SeatRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for database operations.
 */
class SeatRepository implements SeatRepositoryInterface
{
    /**
     * Find seat by ID.
     *
     * @param string $id
     * @return Seat|null
     */
    public function findById(string $id): ?Seat
    {
        return Seat::find($id);
    }

    /**
     * Find seat by ID (with row lock) - Optional, can be used if needed.
     *
     * @param string $id
     * @return Seat|null
     */
    public function findByIdWithLock(string $id): ?Seat
    {
        return Seat::where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Get available seats for event.
     *
     * @param string $eventId
     * @param int $limit
     * @return Collection
     */
    public function findAvailableByEvent(string $eventId, int $limit = 10): Collection
    {
        return Seat::where('event_id', $eventId)
            ->where('status', 'available')
            ->limit($limit)
            ->get();
    }

    /**
     * Get total seat count for event.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int
    {
        return Seat::where('event_id', $eventId)->count();
    }

    /**
     * Update seat status.
     *
     * @param Seat $seat
     * @param string $status
     * @return bool
     */
    public function updateStatus(Seat $seat, string $status): bool
    {
        return $seat->update(['status' => $status]);
    }

    /**
     * Create seats in bulk.
     *
     * @param string $eventId
     * @param int $totalSeats
     * @return int Number of seats created
     */
    public function createBulk(string $eventId, int $totalSeats): int
    {
        $seats = [];
        $rows = range('A', 'Z'); // Rows from A to Z
        $seatsPerRow = ceil($totalSeats / 26); // Number of seats per row

        $seatNumber = 1;
        $rowIndex = 0;
        $columnInRow = 1;

        for ($i = 0; $i < $totalSeats; $i++) {
            $row = $rows[$rowIndex];

            $seats[] = [
                'id' => \Illuminate\Support\Str::uuid()->toString(),
                'event_id' => $eventId,
                'seat_number' => (string) $seatNumber,
                'row' => $row,
                'column' => (string) $columnInRow,
                'status' => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $seatNumber++;
            $columnInRow++;

            // If row is full, move to next row
            if ($columnInRow > $seatsPerRow) {
                $rowIndex++;
                $columnInRow = 1;
            }
        }

        // Bulk insert
        \App\Models\Seat::insert($seats);

        return count($seats);
    }
}

