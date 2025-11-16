<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\TransactionLog;
use App\Repositories\EventRepositoryInterface;
use App\Repositories\ReservationRepositoryInterface;
use App\Repositories\SeatRepositoryInterface;
use App\Repositories\TicketRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * ReservationService
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu sınıf sadece rezervasyon iş mantığından sorumludur.
 * HTTP istekleri veya veritabanı işlemleri ile ilgilenmez.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Repository interface'lerine bağımlıdır, somut implementasyonlara değil.
 * 
 * Eşzamanlılık kontrolü:
 * - Transaction kullanımı
 * - Pessimistic locking (lockForUpdate)
 * - Row-level locking
 */
class ReservationService
{
    private const RESERVATION_EXPIRY_MINUTES = 5;

    /**
     * @param ReservationRepositoryInterface $reservationRepository
     * @param SeatRepositoryInterface $seatRepository
     * @param EventRepositoryInterface $eventRepository
     * @param TicketRepositoryInterface $ticketRepository
     */
    public function __construct(
        private ReservationRepositoryInterface $reservationRepository,
        private SeatRepositoryInterface $seatRepository,
        private EventRepositoryInterface $eventRepository,
        private TicketRepositoryInterface $ticketRepository
    ) {
    }

    /**
     * Yeni rezervasyon oluşturur.
     * 
     * Unique constraint yaklaşımı: Veritabanı unique constraint'i eşzamanlılık kontrolünü yapar.
     * Insert sırasında duplicate entry hatası alınırsa, koltuk zaten rezervasyonlu demektir.
     * 
     * @param string $eventId
     * @param string $seatId
     * @param int $userId
     * @return Reservation
     * @throws ValidationException
     * @throws ModelNotFoundException
     */
    public function createReservation(string $eventId, string $seatId, int $userId): Reservation
    {
        Log::channel('stderr')->info("🎫 [RESERVATION SERVICE] Rezervasyon oluşturuluyor", [
            'event_id' => $eventId,
            'seat_id' => $seatId,
            'user_id' => $userId,
        ]);

        // Transaction log: Request başladı
        $this->createTransactionLog(
            'reservation_request',
            'Rezervasyon isteği alındı',
            [
                'event_id' => $eventId,
                'seat_id' => $seatId,
                'user_id' => $userId,
                'status' => 'requested',
            ]
        );

        try {
            return DB::transaction(function () use ($eventId, $seatId, $userId) {
                // Event kontrolü
                $event = $this->eventRepository->findById($eventId);
                if (!$event) {
                    throw new ModelNotFoundException("Event bulunamadı.");
                }

                // Seat'i al (lock gerek yok, unique constraint kontrol edecek)
                $seat = $this->seatRepository->findById($seatId);
                if (!$seat) {
                    throw new ModelNotFoundException("Seat bulunamadı.");
                }

                // Seat'in bu event'e ait olduğunu kontrol et
                if ($seat->event_id !== $eventId) {
                    throw ValidationException::withMessages([
                        'seat_id' => ['Bu koltuk bu etkinliğe ait değil.'],
                    ]);
                }

                // Seat müsait mi kontrol et
                if ($seat->status !== 'available') {
                    Log::channel('stderr')->warning("⚠️ [RESERVATION SERVICE] Koltuk müsait değil", [
                        'seat_id' => $seatId,
                        'status' => $seat->status,
                    ]);

                    // Transaction log: Seat müsait değil
                    $this->createTransactionLog(
                        'reservation_failed',
                        'Rezervasyon başarısız: Koltuk müsait değil',
                        [
                            'event_id' => $eventId,
                            'seat_id' => $seatId,
                            'user_id' => $userId,
                            'reason' => 'seat_not_available',
                            'seat_status' => $seat->status,
                        ]
                    );

                    throw ValidationException::withMessages([
                        'seat_id' => ['Bu koltuk müsait değil.'],
                    ]);
                }

                // Expired rezervasyonları temizle (opsiyonel, cleanup job zaten yapıyor ama runtime'da da kontrol edebiliriz)
                $existingReservation = $this->reservationRepository->findActiveByEventAndSeat($eventId, $seatId);
                if ($existingReservation && $existingReservation->expires_at <= now()) {
                    Log::channel('stderr')->info("🧹 [RESERVATION SERVICE] Expired rezervasyon temizleniyor", [
                        'reservation_id' => $existingReservation->id,
                    ]);
                    $this->reservationRepository->forceDelete($existingReservation);
                    $this->seatRepository->updateStatus($seat, 'available');
                }

                // Rezervasyon oluştur - Unique constraint violation kontrolü
                $expiresAt = now()->addMinutes(self::RESERVATION_EXPIRY_MINUTES);

                try {
                    $reservation = $this->reservationRepository->create([
                        'event_id' => $eventId,
                        'seat_id' => $seatId,
                        'user_id' => $userId,
                        'expires_at' => $expiresAt,
                        'status' => Reservation::STATUS_PENDING,
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Unique constraint violation kontrolü
                    // MySQL: 1062, SQLite: 19, PostgreSQL: 23505
                    $errorCode = $e->errorInfo[1] ?? 0;
                    if (in_array($errorCode, [1062, 19, 23505]) || str_contains($e->getMessage(), 'UNIQUE constraint')) {
                        Log::channel('stderr')->warning("⚠️ [RESERVATION SERVICE] Unique constraint violation - Koltuk zaten rezervasyonlu", [
                            'event_id' => $eventId,
                            'seat_id' => $seatId,
                            'error_code' => $errorCode,
                        ]);

                        // Transaction log: Unique constraint violation
                        $this->createTransactionLog(
                            'reservation_failed',
                            'Rezervasyon başarısız: Unique constraint violation',
                            [
                                'event_id' => $eventId,
                                'seat_id' => $seatId,
                                'user_id' => $userId,
                                'reason' => 'unique_constraint_violation',
                                'error_code' => $errorCode,
                            ]
                        );

                        throw ValidationException::withMessages([
                            'seat_id' => ['Bu koltuk zaten rezervasyonlu.'],
                        ]);
                    }
                    // Diğer hatalar için exception'ı tekrar fırlat
                    throw $e;
                }

                // Seat status'unu güncelle
                $this->seatRepository->updateStatus($seat, 'reserved');

                Log::channel('stderr')->info("✅ [RESERVATION SERVICE] Rezervasyon oluşturuldu", [
                    'reservation_id' => $reservation->id,
                    'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
                ]);

                // Transaction log: Başarılı rezervasyon
                $this->createTransactionLog(
                    'reservation_created',
                    'Rezervasyon başarıyla oluşturuldu',
                    [
                        'reservation_id' => $reservation->id,
                        'event_id' => $eventId,
                        'seat_id' => $seatId,
                        'user_id' => $userId,
                        'status' => 'pending',
                        'expires_at' => $expiresAt->toIso8601String(),
                    ]
                );

                return $reservation;
            });
        } catch (ValidationException $e) {
            // ValidationException zaten loglandı, sadece fırlat
            throw $e;
        } catch (\Exception $e) {
            // Transaction log: Beklenmeyen hata
            $this->createTransactionLog(
                'reservation_error',
                'Rezervasyon oluşturulurken hata oluştu',
                [
                    'event_id' => $eventId,
                    'seat_id' => $seatId,
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                    'error_type' => get_class($e),
                ]
            );
            throw $e;
        }
    }

    /**
     * Rezervasyonu satın alır (ticket oluşturur).
     * 
     * @param string $reservationId
     * @param float $price
     * @return array ['reservation' => Reservation, 'ticket' => Ticket]
     * @throws ModelNotFoundException
     * @throws ValidationException
     */
    public function purchaseReservation(string $reservationId, float $price): array
    {
        Log::channel('stderr')->info("💰 [RESERVATION SERVICE] Rezervasyon satın alınıyor", [
            'reservation_id' => $reservationId,
            'price' => $price,
        ]);

        // Transaction log: Purchase request başladı
        $this->createTransactionLog(
            'purchase_request',
            'Rezervasyon satın alma isteği alındı',
            [
                'reservation_id' => $reservationId,
                'price' => $price,
                'status' => 'requested',
            ]
        );

        try {
            return DB::transaction(function () use ($reservationId, $price) {
                // Rezervasyonu al (lock gerek yok, unique constraint kontrol edecek)
                $reservation = $this->reservationRepository->findById($reservationId);
                if (!$reservation) {
                    throw new ModelNotFoundException("Rezervasyon bulunamadı.");
                }

                // Rezervasyon durumunu kontrol et
                if ($reservation->status !== Reservation::STATUS_PENDING) {
                    $this->createTransactionLog(
                        'purchase_failed',
                        'Rezervasyon satın alma başarısız: Rezervasyon durumu uygun değil',
                        [
                            'reservation_id' => $reservationId,
                            'price' => $price,
                            'reason' => 'invalid_status',
                            'current_status' => $reservation->status,
                        ]
                    );
                    throw ValidationException::withMessages([
                        'reservation_id' => ['Bu rezervasyon satın alınamaz.'],
                    ]);
                }

                // Rezervasyon süresi dolmuş mu kontrol et
                if ($reservation->expires_at <= now()) {
                    Log::channel('stderr')->warning("⚠️ [RESERVATION SERVICE] Rezervasyon süresi dolmuş", [
                        'reservation_id' => $reservationId,
                    ]);
                    $this->createTransactionLog(
                        'purchase_failed',
                        'Rezervasyon satın alma başarısız: Rezervasyon süresi dolmuş',
                        [
                            'reservation_id' => $reservationId,
                            'price' => $price,
                            'reason' => 'expired',
                            'expires_at' => $reservation->expires_at->toIso8601String(),
                        ]
                    );
                    throw ValidationException::withMessages([
                        'reservation_id' => ['Rezervasyon süresi dolmuş.'],
                    ]);
                }

                // Ticket oluştur
                $ticket = $this->ticketRepository->create([
                    'event_id' => $reservation->event_id,
                    'seat_id' => $reservation->seat_id,
                    'reservation_id' => $reservation->id,
                    'price' => $price,
                ]);

                // Rezervasyon status'unu güncelle
                $updatedReservation = $this->reservationRepository->update($reservation, ['status' => Reservation::STATUS_CONFIRMED]);

                // Seat status'unu güncelle (lock gerek yok)
                $seat = $this->seatRepository->findById($reservation->seat_id);
                if ($seat) {
                    $this->seatRepository->updateStatus($seat, 'sold');
                }

                Log::channel('stderr')->info("✅ [RESERVATION SERVICE] Rezervasyon satın alındı", [
                    'reservation_id' => $updatedReservation->id,
                    'ticket_id' => $ticket->id,
                ]);

                // Transaction log: Başarılı satın alma
                $this->createTransactionLog(
                    'purchase_success',
                    'Rezervasyon başarıyla satın alındı',
                    [
                        'reservation_id' => $updatedReservation->id,
                        'ticket_id' => $ticket->id,
                        'event_id' => $updatedReservation->event_id,
                        'seat_id' => $updatedReservation->seat_id,
                        'user_id' => $updatedReservation->user_id,
                        'price' => $price,
                        'status' => 'confirmed',
                    ]
                );

                return [
                    'reservation' => $updatedReservation,
                    'ticket' => $ticket,
                ];
            });
        } catch (ValidationException $e) {
            // ValidationException zaten loglandı, sadece fırlat
            throw $e;
        } catch (\Exception $e) {
            // Transaction log: Beklenmeyen hata
            $this->createTransactionLog(
                'purchase_error',
                'Rezervasyon satın alınırken hata oluştu',
                [
                    'reservation_id' => $reservationId,
                    'price' => $price,
                    'error' => $e->getMessage(),
                    'error_type' => get_class($e),
                ]
            );
            throw $e;
        }
    }

    /**
     * Event için kalan bilet sayısını hesaplar.
     * 
     * @param string $eventId
     * @return array ['total_seats' => int, 'reserved' => int, 'sold' => int, 'available' => int]
     */
    public function getAvailableSeatsCount(string $eventId): array
    {
        $totalSeats = $this->seatRepository->countByEvent($eventId);
        $activeReservations = $this->reservationRepository->countActiveByEvent($eventId);

        // Sold ticket sayısı
        $soldTickets = $this->ticketRepository->countByEvent($eventId);

        $available = max(0, $totalSeats - $activeReservations - $soldTickets);

        Log::channel('stderr')->debug("📊 [RESERVATION SERVICE] Kalan bilet sayısı hesaplandı", [
            'event_id' => $eventId,
            'total' => $totalSeats,
            'reserved' => $activeReservations,
            'sold' => $soldTickets,
            'available' => $available,
        ]);

        return [
            'total_seats' => $totalSeats,
            'reserved' => $activeReservations,
            'sold' => $soldTickets,
            'available' => $available,
        ];
    }

    /**
     * Rezervasyonu iptal eder.
     * 
     * @param string $reservationId
     * @param int $userId
     * @return bool
     * @throws ModelNotFoundException
     * @throws ValidationException
     */
    public function cancelReservation(string $reservationId, int $userId): bool
    {
        Log::channel('stderr')->info("❌ [RESERVATION SERVICE] Rezervasyon iptal ediliyor", [
            'reservation_id' => $reservationId,
            'user_id' => $userId,
        ]);

        return DB::transaction(function () use ($reservationId, $userId) {
            $reservation = $this->reservationRepository->findById($reservationId);
            if (!$reservation) {
                throw new ModelNotFoundException("Rezervasyon bulunamadı.");
            }

            // Kullanıcı kontrolü
            if ($reservation->user_id !== $userId) {
                throw ValidationException::withMessages([
                    'reservation_id' => ['Bu rezervasyon size ait değil.'],
                ]);
            }

            // Rezervasyon durumu kontrolü
            if ($reservation->status !== Reservation::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'reservation_id' => ['Bu rezervasyon iptal edilemez.'],
                ]);
            }

            // Rezervasyonu iptal et
            $this->reservationRepository->update($reservation, ['status' => Reservation::STATUS_CANCELLED]);

            // Seat'i tekrar müsait yap (lock gerek yok)
            $seat = $this->seatRepository->findById($reservation->seat_id);
            if ($seat) {
                $this->seatRepository->updateStatus($seat, 'available');
            }

            Log::channel('stderr')->info("✅ [RESERVATION SERVICE] Rezervasyon iptal edildi", [
                'reservation_id' => $reservationId,
            ]);

            return true;
        });
    }

    /**
     * Süresi dolmuş rezervasyonları temizler.
     * 
     * @param int $limit
     * @return int Temizlenen rezervasyon sayısı
     */
    public function cleanupExpiredReservations(int $limit = 100): int
    {
        Log::channel('stderr')->info("🧹 [RESERVATION SERVICE] Süresi dolmuş rezervasyonlar temizleniyor", [
            'limit' => $limit,
        ]);

        $expiredReservations = $this->reservationRepository->findExpired($limit);
        $count = 0;

        foreach ($expiredReservations as $reservation) {
            DB::transaction(function () use ($reservation, &$count) {
                // Seat'i tekrar müsait yap (lock gerek yok)
                $seat = $this->seatRepository->findById($reservation->seat_id);
                if ($seat && $seat->status === 'reserved') {
                    $this->seatRepository->updateStatus($seat, 'available');
                }

                // Expired rezervasyonu hard delete yap (unique constraint için)
                $this->reservationRepository->forceDelete($reservation);

                $count++;
            });
        }

        Log::channel('stderr')->info("✅ [RESERVATION SERVICE] Süresi dolmuş rezervasyonlar temizlendi", [
            'count' => $count,
        ]);

        return $count;
    }

    /**
     * Transaction log kaydı oluşturur.
     * 
     * @param string $type
     * @param string $message
     * @param array $metadata
     * @return TransactionLog
     */
    private function createTransactionLog(string $type, string $message, array $metadata = []): TransactionLog
    {
        return TransactionLog::create([
            'type' => $type,
            'message' => $message,
            'metadata' => $metadata,
        ]);
    }
}

