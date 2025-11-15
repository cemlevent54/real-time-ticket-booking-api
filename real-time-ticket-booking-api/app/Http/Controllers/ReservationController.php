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
 * Bu controller sadece HTTP request/response yönetiminden sorumludur.
 * Hiçbir iş mantığı içermez, tüm işlemleri ReservationService'e delegasyon yapar.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * ReservationService'e bağımlıdır, constructor injection ile enjekte edilir.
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
     * Yeni rezervasyon oluşturur.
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
                'message' => 'Rezervasyon başarıyla oluşturuldu.',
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
                'message' => 'Rezervasyon oluşturulamadı.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Rezervasyon oluşturulurken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rezervasyonu satın alır (ticket oluşturur).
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
                'message' => 'Rezervasyon başarıyla satın alındı.',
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
                'message' => 'Rezervasyon satın alınamadı.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Rezervasyon satın alınırken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Event için kalan bilet sayısını getirir.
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
                'message' => 'Kalan bilet sayısı başarıyla getirildi.',
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Kalan bilet sayısı getirilirken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rezervasyonu iptal eder.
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
                'message' => 'Rezervasyon başarıyla iptal edildi.',
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Rezervasyon iptal edilemedi.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Rezervasyon iptal edilirken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

