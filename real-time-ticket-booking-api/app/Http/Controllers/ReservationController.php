<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateReservationRequest;
use App\Http\Requests\PurchaseReservationRequest;
use App\Services\ReservationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * ReservationController
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This controller is only responsible for HTTP request/response management.
 * It does not contain any business logic, delegates all operations to ReservationService.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on ReservationService, injected via constructor injection.
 */
class ReservationController extends Controller
{
    /**
     * @param ReservationService $reservationService
     */
    public function __construct(
        private ReservationService $reservationService
    ) {
    }

    /**
     * Create a new reservation.
     * 
     * @param CreateReservationRequest $request
     * @return JsonResponse
     */
    public function store(CreateReservationRequest $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;
            $reservation = $this->reservationService->createReservation(
                $request->validated()['event_id'],
                $request->validated()['seat_id'],
                $userId
            );

            return response()->json([
                'success' => true,
                'message' => 'Reservation created successfully.',
                'data' => [
                    'reservation' => $reservation,
                    'expires_at' => $reservation->expires_at->format('Y-m-d H:i:s'),
                    'expires_in_minutes' => now()->diffInMinutes($reservation->expires_at),
                ],
            ], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create reservation.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the reservation.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Purchase a reservation (creates a ticket).
     * 
     * @param PurchaseReservationRequest $request
     * @return JsonResponse
     */
    public function purchase(PurchaseReservationRequest $request): JsonResponse
    {
        try {
            $result = $this->reservationService->purchaseReservation(
                $request->validated()['reservation_id'],
                $request->validated()['price']
            );

            return response()->json([
                'success' => true,
                'message' => 'Reservation purchased successfully.',
                'data' => [
                    'reservation' => $result['reservation'],
                    'ticket' => $result['ticket'],
                ],
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to purchase reservation.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while purchasing the reservation.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get available seats count for an event.
     * 
     * @param string $eventId
     * @return JsonResponse
     */
    public function getAvailableSeats(string $eventId): JsonResponse
    {
        try {
            $data = $this->reservationService->getAvailableSeatsCount($eventId);

            return response()->json([
                'success' => true,
                'message' => 'Available seats count retrieved successfully.',
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving available seats count.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel a reservation.
     * 
     * @param string $id
     * @param Request $request
     * @return JsonResponse
     */
    public function cancel(string $id, Request $request): JsonResponse
    {
        try {
            $userId = $request->user()->id;
            $this->reservationService->cancelReservation($id, $userId);

            return response()->json([
                'success' => true,
                'message' => 'Reservation cancelled successfully.',
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel reservation.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while cancelling the reservation.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

