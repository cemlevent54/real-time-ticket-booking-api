<?php

namespace App\Repositories;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;

/**
 * ReservationRepository Implementation
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece veritabanı işlemlerinden sorumludur.
 * İş mantığı içermez, sadece veri erişim katmanını yönetir.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * ReservationRepositoryInterface'e bağımlıdır, somut Reservation model'ine değil.
 */
class ReservationRepository implements ReservationRepositoryInterface
{
    /**
     * ID'ye göre reservation bulur (row lock ile).
     *
     * @param string $id
     * @return Reservation|null
     */
    public function findByIdWithLock(string $id): ?Reservation
    {
        return Reservation::where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Event ve seat'e göre aktif reservation bulur.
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
            ->lockForUpdate()
            ->first();
    }

    /**
     * Event ve seat'e göre herhangi bir reservation bulur (expired dahil).
     *
     * @param string $eventId
     * @param string $seatId
     * @return Reservation|null
     */
    public function findByEventAndSeat(string $eventId, string $seatId): ?Reservation
    {
        return Reservation::where('event_id', $eventId)
            ->where('seat_id', $seatId)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Yeni reservation oluşturur.
     *
     * @param array $data
     * @return Reservation
     */
    public function create(array $data): Reservation
    {
        return Reservation::create($data);
    }

    /**
     * Reservation'i günceller.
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
     * Süresi dolmuş reservation'ları getirir.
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
     * Event için aktif reservation sayısını getirir.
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
     * Reservation'i iptal eder.
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function cancel(Reservation $reservation): bool
    {
        return $reservation->update(['status' => Reservation::STATUS_CANCELLED]);
    }

    /**
     * Reservation'i kalıcı olarak siler (hard delete).
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function forceDelete(Reservation $reservation): bool
    {
        return $reservation->forceDelete();
    }
}

