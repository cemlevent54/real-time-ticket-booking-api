<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Services\EventService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * EventController
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * Bu controller sadece HTTP request/response yönetiminden sorumludur.
 * Hiçbir iş mantığı içermez, tüm işlemleri EventService'e delegasyon yapar.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * EventService'e bağımlıdır, constructor injection ile enjekte edilir.
 * Bu sayede test edilebilirlik ve esneklik artar.
 */
class EventController extends Controller
{
    /**
     * @param EventService $eventService
     */
    public function __construct(
        private EventService $eventService
    ) {
    }

    /**
     * Tüm event'leri listeler (paginated).
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $events = $this->eventService->getAll($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Event\'ler başarıyla getirildi.',
                'data' => $events,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event\'ler getirilirken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Belirli bir event'i getirir.
     * 
     * @param string $id
     * @return JsonResponse
     */
    public function show(string $id): JsonResponse
    {
        try {
            $event = $this->eventService->findById($id);

            return response()->json([
                'success' => true,
                'message' => 'Event başarıyla getirildi.',
                'data' => $event,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event bulunamadı.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event getirilirken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Yeni event oluşturur.
     * 
     * @param StoreEventRequest $request
     * @return JsonResponse
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        try {
            $event = $this->eventService->create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Event başarıyla oluşturuldu.',
                'data' => $event,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event oluşturulurken validasyon hatası oluştu.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event oluşturulurken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Event'i günceller.
     * 
     * @param UpdateEventRequest $request
     * @param string $id
     * @return JsonResponse
     */
    public function update(UpdateEventRequest $request, string $id): JsonResponse
    {
        try {
            $event = $this->eventService->update($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Event başarıyla güncellendi.',
                'data' => $event,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event bulunamadı.',
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event güncellenirken validasyon hatası oluştu.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event güncellenirken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Event için seat'leri oluşturur (mevcut event'ler için).
     * 
     * @param string $id
     * @return JsonResponse
     */
    public function createSeats(string $id): JsonResponse
    {
        try {
            $createdSeats = $this->eventService->createSeatsForEvent($id);

            return response()->json([
                'success' => true,
                'message' => 'Seat\'ler başarıyla oluşturuldu.',
                'data' => [
                    'created_seats' => $createdSeats,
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
                'message' => 'Seat\'ler oluşturulurken validasyon hatası oluştu.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Seat\'ler oluşturulurken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Event'i siler (soft delete).
     * 
     * @param string $id
     * @return JsonResponse
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $this->eventService->delete($id);

            return response()->json([
                'success' => true,
                'message' => 'Event başarıyla silindi.',
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event bulunamadı.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event silinirken bir hata oluştu.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

