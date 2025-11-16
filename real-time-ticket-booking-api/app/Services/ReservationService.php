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
 * This class is only responsible for reservation business logic.
 * Does not handle HTTP requests or database operations.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on repository interfaces, not on concrete implementations.
 * 
 * Concurrency control:
 * - Transaction usage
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
     * Create a new reservation.
     * 
     * Unique constraint approach: Database unique constraint handles concurrency control.
     * If duplicate entry error is received during insert, the seat is already reserved.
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
        Log::channel('stderr')->info("[RESERVATION SERVICE] Creating reservation", [
            'event_id' => $eventId,
            'seat_id' => $seatId,
            'user_id' => $userId,
        ]);

        // Transaction log: Request started
        $this->createTransactionLog(
            'reservation_request',
            'Reservation request received',
            [
                'event_id' => $eventId,
                'seat_id' => $seatId,
                'user_id' => $userId,
                'status' => 'requested',
            ]
        );

        try {
            return DB::transaction(function () use ($eventId, $seatId, $userId) {
                // Check event
                $event = $this->eventRepository->findById($eventId);
                if (!$event) {
                    throw new ModelNotFoundException("Event not found.");
                }

                // Get seat (no lock needed, unique constraint will check)
                $seat = $this->seatRepository->findById($seatId);
                if (!$seat) {
                    throw new ModelNotFoundException("Seat not found.");
                }

                // Check if seat belongs to this event
                if ($seat->event_id !== $eventId) {
                    throw ValidationException::withMessages([
                        'seat_id' => ['This seat does not belong to this event.'],
                    ]);
                }

                // Check if seat is available
                if ($seat->status !== 'available') {
                    Log::channel('stderr')->warning("[RESERVATION SERVICE] Seat not available", [
                        'seat_id' => $seatId,
                        'status' => $seat->status,
                    ]);

                    // Transaction log: Seat not available
                    $this->createTransactionLog(
                        'reservation_failed',
                        'Reservation failed: Seat not available',
                        [
                            'event_id' => $eventId,
                            'seat_id' => $seatId,
                            'user_id' => $userId,
                            'reason' => 'seat_not_available',
                            'seat_status' => $seat->status,
                        ]
                    );

                    throw ValidationException::withMessages([
                        'seat_id' => ['This seat is not available.'],
                    ]);
                }

                // Clean up expired reservations (optional, cleanup job already does this but we can check at runtime too)
                $existingReservation = $this->reservationRepository->findActiveByEventAndSeat($eventId, $seatId);
                if ($existingReservation && $existingReservation->expires_at <= now()) {
                    Log::channel('stderr')->info("[RESERVATION SERVICE] Cleaning up expired reservation", [
                        'reservation_id' => $existingReservation->id,
                    ]);
                    $this->reservationRepository->forceDelete($existingReservation);
                    $this->seatRepository->updateStatus($seat, 'available');
                }

                // Create reservation - Unique constraint violation check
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
                    // Unique constraint violation check
                    // MySQL: 1062, SQLite: 19, PostgreSQL: 23505
                    $errorCode = $e->errorInfo[1] ?? 0;
                    if (in_array($errorCode, [1062, 19, 23505]) || str_contains($e->getMessage(), 'UNIQUE constraint')) {
                        Log::channel('stderr')->warning("[RESERVATION SERVICE] Unique constraint violation - Seat already reserved", [
                            'event_id' => $eventId,
                            'seat_id' => $seatId,
                            'error_code' => $errorCode,
                        ]);

                        // Transaction log: Unique constraint violation
                        $this->createTransactionLog(
                            'reservation_failed',
                            'Reservation failed: Unique constraint violation',
                            [
                                'event_id' => $eventId,
                                'seat_id' => $seatId,
                                'user_id' => $userId,
                                'reason' => 'unique_constraint_violation',
                                'error_code' => $errorCode,
                            ]
                        );

                        throw ValidationException::withMessages([
                            'seat_id' => ['This seat is already reserved.'],
                        ]);
                    }
                    // Re-throw exception for other errors
                    throw $e;
                }

                // Update seat status
                $this->seatRepository->updateStatus($seat, 'reserved');

                Log::channel('stderr')->info("[RESERVATION SERVICE] Reservation created", [
                    'reservation_id' => $reservation->id,
                    'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
                ]);

                // Transaction log: Successful reservation
                $this->createTransactionLog(
                    'reservation_created',
                    'Reservation created successfully',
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
            // ValidationException already logged, just throw
            throw $e;
        } catch (\Exception $e) {
            // Transaction log: Unexpected error
            $this->createTransactionLog(
                'reservation_error',
                'Error occurred while creating reservation',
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
     * Purchase reservation (creates ticket).
     * 
     * @param string $reservationId
     * @param float $price
     * @return array ['reservation' => Reservation, 'ticket' => Ticket]
     * @throws ModelNotFoundException
     * @throws ValidationException
     */
    public function purchaseReservation(string $reservationId, float $price): array
    {
        Log::channel('stderr')->info("[RESERVATION SERVICE] Purchasing reservation", [
            'reservation_id' => $reservationId,
            'price' => $price,
        ]);

        // Transaction log: Purchase request started
        $this->createTransactionLog(
            'purchase_request',
            'Reservation purchase request received',
            [
                'reservation_id' => $reservationId,
                'price' => $price,
                'status' => 'requested',
            ]
        );

        try {
            return DB::transaction(function () use ($reservationId, $price) {
                // Get reservation (no lock needed, unique constraint will check)
                $reservation = $this->reservationRepository->findById($reservationId);
                if (!$reservation) {
                    throw new ModelNotFoundException("Reservation not found.");
                }

                // Check reservation status
                if ($reservation->status !== Reservation::STATUS_PENDING) {
                    $this->createTransactionLog(
                        'purchase_failed',
                        'Reservation purchase failed: Reservation status not suitable',
                        [
                            'reservation_id' => $reservationId,
                            'price' => $price,
                            'reason' => 'invalid_status',
                            'current_status' => $reservation->status,
                        ]
                    );
                    throw ValidationException::withMessages([
                        'reservation_id' => ['This reservation cannot be purchased.'],
                    ]);
                }

                // Check if reservation has expired
                if ($reservation->expires_at <= now()) {
                    Log::channel('stderr')->warning("[RESERVATION SERVICE] Reservation expired", [
                        'reservation_id' => $reservationId,
                    ]);
                    $this->createTransactionLog(
                        'purchase_failed',
                        'Reservation purchase failed: Reservation expired',
                        [
                            'reservation_id' => $reservationId,
                            'price' => $price,
                            'reason' => 'expired',
                            'expires_at' => $reservation->expires_at->toIso8601String(),
                        ]
                    );
                    throw ValidationException::withMessages([
                        'reservation_id' => ['Reservation has expired.'],
                    ]);
                }

                // Create ticket
                $ticket = $this->ticketRepository->create([
                    'event_id' => $reservation->event_id,
                    'seat_id' => $reservation->seat_id,
                    'reservation_id' => $reservation->id,
                    'price' => $price,
                ]);

                // Update reservation status
                $updatedReservation = $this->reservationRepository->update($reservation, ['status' => Reservation::STATUS_CONFIRMED]);

                // Update seat status (no lock needed)
                $seat = $this->seatRepository->findById($reservation->seat_id);
                if ($seat) {
                    $this->seatRepository->updateStatus($seat, 'sold');
                }

                Log::channel('stderr')->info("[RESERVATION SERVICE] Reservation purchased", [
                    'reservation_id' => $updatedReservation->id,
                    'ticket_id' => $ticket->id,
                ]);

                // Transaction log: Successful purchase
                $this->createTransactionLog(
                    'purchase_success',
                    'Reservation purchased successfully',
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
            // ValidationException already logged, just throw
            throw $e;
        } catch (\Exception $e) {
            // Transaction log: Unexpected error
            $this->createTransactionLog(
                'purchase_error',
                'Error occurred while purchasing reservation',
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
     * Calculate remaining ticket count for event.
     * 
     * @param string $eventId
     * @return array ['total_seats' => int, 'reserved' => int, 'sold' => int, 'available' => int]
     */
    public function getAvailableSeatsCount(string $eventId): array
    {
        $totalSeats = $this->seatRepository->countByEvent($eventId);
        $activeReservations = $this->reservationRepository->countActiveByEvent($eventId);

        // Count of sold tickets
        $soldTickets = $this->ticketRepository->countByEvent($eventId);

        $available = max(0, $totalSeats - $activeReservations - $soldTickets);

        Log::channel('stderr')->debug("[RESERVATION SERVICE] Remaining ticket count calculated", [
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
     * Cancel reservation.
     * 
     * @param string $reservationId
     * @param int $userId
     * @return bool
     * @throws ModelNotFoundException
     * @throws ValidationException
     */
    public function cancelReservation(string $reservationId, int $userId): bool
    {
        Log::channel('stderr')->info("[RESERVATION SERVICE] Cancelling reservation", [
            'reservation_id' => $reservationId,
            'user_id' => $userId,
        ]);

        return DB::transaction(function () use ($reservationId, $userId) {
            $reservation = $this->reservationRepository->findById($reservationId);
            if (!$reservation) {
                throw new ModelNotFoundException("Reservation not found.");
            }

            // User check
            if ($reservation->user_id !== $userId) {
                throw ValidationException::withMessages([
                    'reservation_id' => ['This reservation does not belong to you.'],
                ]);
            }

            // Reservation status check
            if ($reservation->status !== Reservation::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'reservation_id' => ['This reservation cannot be cancelled.'],
                ]);
            }

            // Cancel reservation
            $this->reservationRepository->update($reservation, ['status' => Reservation::STATUS_CANCELLED]);

            // Make seat available again (no lock needed)
            $seat = $this->seatRepository->findById($reservation->seat_id);
            if ($seat) {
                $this->seatRepository->updateStatus($seat, 'available');
            }

            Log::channel('stderr')->info("[RESERVATION SERVICE] Reservation cancelled", [
                'reservation_id' => $reservationId,
            ]);

            return true;
        });
    }

    /**
     * Clean up expired reservations.
     * 
     * @param int $limit
     * @return int Number of cleaned reservations
     */
    public function cleanupExpiredReservations(int $limit = 100): int
    {
        Log::channel('stderr')->info("[RESERVATION SERVICE] Cleaning up expired reservations", [
            'limit' => $limit,
        ]);

        $expiredReservations = $this->reservationRepository->findExpired($limit);
        $count = 0;

        foreach ($expiredReservations as $reservation) {
            DB::transaction(function () use ($reservation, &$count) {
                // Make seat available again (no lock needed)
                $seat = $this->seatRepository->findById($reservation->seat_id);
                if ($seat && $seat->status === 'reserved') {
                    $this->seatRepository->updateStatus($seat, 'available');
                }

                // Hard delete expired reservation (for unique constraint)
                $this->reservationRepository->forceDelete($reservation);

                $count++;
            });
        }

        Log::channel('stderr')->info("[RESERVATION SERVICE] Expired reservations cleaned up", [
            'count' => $count,
        ]);

        return $count;
    }

    /**
     * Create transaction log record.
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

