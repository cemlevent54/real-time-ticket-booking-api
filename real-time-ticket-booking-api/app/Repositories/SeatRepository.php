<?php

namespace App\Repositories;

use App\Models\Seat;
use Illuminate\Database\Eloquent\Collection;

/**
 * SeatRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece veritabanı işlemlerinden sorumludur.
 */
class SeatRepository implements SeatRepositoryInterface
{
    /**
     * ID'ye göre seat bulur.
     *
     * @param string $id
     * @return Seat|null
     */
    public function findById(string $id): ?Seat
    {
        return Seat::find($id);
    }

    /**
     * ID'ye göre seat bulur (row lock ile) - Opsiyonel, gerekirse kullanılabilir.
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
     * Event için müsait seat'leri getirir.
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
     * Event için toplam seat sayısını getirir.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int
    {
        return Seat::where('event_id', $eventId)->count();
    }

    /**
     * Seat status'unu günceller.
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
     * Toplu seat oluşturur.
     *
     * @param string $eventId
     * @param int $totalSeats
     * @return int Oluşturulan seat sayısı
     */
    public function createBulk(string $eventId, int $totalSeats): int
    {
        $seats = [];
        $rows = range('A', 'Z'); // A-Z arası satırlar
        $seatsPerRow = ceil($totalSeats / 26); // Her satırda kaç koltuk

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

            // Eğer satır dolduysa bir sonraki satıra geç
            if ($columnInRow > $seatsPerRow) {
                $rowIndex++;
                $columnInRow = 1;
            }
        }

        // Toplu insert
        \App\Models\Seat::insert($seats);

        return count($seats);
    }
}

