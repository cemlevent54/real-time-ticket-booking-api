<?php

namespace App\Repositories;

use App\Models\Seat;
use Illuminate\Database\Eloquent\Collection;

/**
 * SeatRepository Interface
 * 
 * SOLID - Interface Segregation Principle (ISP):
 * Bu interface sadece Seat veri erişim işlemlerini tanımlar.
 */
interface SeatRepositoryInterface
{
    /**
     * ID'ye göre seat bulur.
     *
     * @param string $id
     * @return Seat|null
     */
    public function findById(string $id): ?Seat;

    /**
     * ID'ye göre seat bulur (row lock ile) - Opsiyonel, gerekirse kullanılabilir.
     *
     * @param string $id
     * @return Seat|null
     */
    public function findByIdWithLock(string $id): ?Seat;

    /**
     * Event için müsait seat'leri getirir.
     *
     * @param string $eventId
     * @param int $limit
     * @return Collection
     */
    public function findAvailableByEvent(string $eventId, int $limit = 10): Collection;

    /**
     * Event için toplam seat sayısını getirir.
     *
     * @param string $eventId
     * @return int
     */
    public function countByEvent(string $eventId): int;

    /**
     * Seat status'unu günceller.
     *
     * @param Seat $seat
     * @param string $status
     * @return bool
     */
    public function updateStatus(Seat $seat, string $status): bool;

    /**
     * Toplu seat oluşturur.
     *
     * @param string $eventId
     * @param int $totalSeats
     * @return int Oluşturulan seat sayısı
     */
    public function createBulk(string $eventId, int $totalSeats): int;
}

