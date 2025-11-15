<?php

namespace App\Repositories;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;

/**
 * ReservationRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * Bu interface sadece Reservation veri erişim işlemlerini tanımlar.
 * Repository pattern ile veri erişim katmanını soyutlar ve
 * bağımlılıkları tersine çevirir (Dependency Inversion Principle).
 */
interface ReservationRepositoryInterface
{
    /**
     * ID'ye göre reservation bulur (row lock ile).
     *
     * @param string $id
     * @return Reservation|null
     */
    public function findByIdWithLock(string $id): ?Reservation;

    /**
     * Event ve seat'e göre aktif reservation bulur.
     *
     * @param string $eventId
     * @param string $seatId
     * @return Reservation|null
     */
    public function findActiveByEventAndSeat(string $eventId, string $seatId): ?Reservation;

    /**
     * Event ve seat'e göre herhangi bir reservation bulur (expired dahil).
     *
     * @param string $eventId
     * @param string $seatId
     * @return Reservation|null
     */
    public function findByEventAndSeat(string $eventId, string $seatId): ?Reservation;

    /**
     * Yeni reservation oluşturur.
     *
     * @param array $data
     * @return Reservation
     */
    public function create(array $data): Reservation;

    /**
     * Reservation'i günceller.
     *
     * @param Reservation $reservation
     * @param array $data
     * @return Reservation
     */
    public function update(Reservation $reservation, array $data): Reservation;

    /**
     * Süresi dolmuş reservation'ları getirir.
     *
     * @param int $limit
     * @return Collection
     */
    public function findExpired(int $limit = 100): Collection;

    /**
     * Event için aktif reservation sayısını getirir.
     *
     * @param string $eventId
     * @return int
     */
    public function countActiveByEvent(string $eventId): int;

    /**
     * Reservation'i iptal eder.
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function cancel(Reservation $reservation): bool;

    /**
     * Reservation'i kalıcı olarak siler (hard delete).
     *
     * @param Reservation $reservation
     * @return bool
     */
    public function forceDelete(Reservation $reservation): bool;
}

