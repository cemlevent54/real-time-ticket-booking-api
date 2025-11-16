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
 * This controller is only responsible for HTTP request/response management.
 * It does not contain any business logic, delegates all operations to EventService.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on EventService, injected via constructor injection.
 * This increases testability and flexibility.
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
     * List all events (paginated).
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
                'message' => 'Events retrieved successfully.',
                'data' => $events,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving events.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get a specific event.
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
                'message' => 'Event retrieved successfully.',
                'data' => $event,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event not found.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving the event.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a new event.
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
                'message' => 'Event created successfully.',
                'data' => $event,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error occurred while creating the event.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the event.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update an event.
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
                'message' => 'Event updated successfully.',
                'data' => $event,
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event not found.',
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error occurred while updating the event.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while updating the event.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create seats for an existing event.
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
                'message' => 'Seats created successfully.',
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
                'message' => 'Validation error occurred while creating seats.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating seats.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete an event (soft delete).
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
                'message' => 'Event deleted successfully.',
            ], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Event not found.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while deleting the event.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

