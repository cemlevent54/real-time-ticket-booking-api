<?php

namespace App\Services;

use App\Models\Event;
use App\Repositories\EventRepositoryInterface;
use App\Repositories\SeatRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * EventService
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This class is only responsible for Event business logic.
 * Does not handle HTTP requests or database operations.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * Depends on EventRepositoryInterface, not on concrete EventRepository.
 * This allows different repository implementations to be used.
 * 
 * SOLID - Open/Closed Principle (OCP):
 * Extensible through interfaces, closed for modification.
 */
class EventService
{
    /**
     * @param EventRepositoryInterface $eventRepository
     * @param SeatRepositoryInterface $seatRepository
     */
    public function __construct(
        private EventRepositoryInterface $eventRepository,
        private SeatRepositoryInterface $seatRepository
    ) {
    }

    /**
     * Get all events.
     * 
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        Log::channel('stderr')->debug("[EVENT SERVICE] Fetching all events", [
            'per_page' => $perPage,
        ]);

        return $this->eventRepository->getAll($perPage);
    }

    /**
     * Get event by ID.
     * 
     * @param string $id
     * @return Event
     * @throws ModelNotFoundException
     */
    public function findById(string $id): Event
    {
        Log::channel('stderr')->debug("[EVENT SERVICE] Searching for event", [
            'event_id' => $id,
        ]);

        $event = $this->eventRepository->findById($id);

        if (!$event) {
            Log::channel('stderr')->warning("[EVENT SERVICE] Event not found", [
                'event_id' => $id,
            ]);
            throw new ModelNotFoundException("Event not found.");
        }

        Log::channel('stderr')->info("[EVENT SERVICE] Event found", [
            'event_id' => $event->id,
            'event_name' => $event->name,
        ]);

        return $event;
    }

    /**
     * Create a new event.
     * 
     * @param array $data
     * @return Event
     * @throws ValidationException
     */
    public function create(array $data): Event
    {
        Log::channel('stderr')->info("[EVENT SERVICE] Creating new event", [
            'name' => $data['name'],
            'date' => $data['date'],
            'total_seats' => $data['total_seats'],
        ]);

        // Validate date and time
        $this->validateDateTime($data);

        return DB::transaction(function () use ($data) {
            // Create event
            $event = $this->eventRepository->create($data);

            // Automatically create seats
            $totalSeats = $data['total_seats'];
            $createdSeats = $this->seatRepository->createBulk($event->id, $totalSeats);

            Log::channel('stderr')->info("[EVENT SERVICE] Event and seats created", [
                'event_id' => $event->id,
                'event_name' => $event->name,
                'total_seats' => $totalSeats,
                'created_seats' => $createdSeats,
            ]);

            return $event;
        });
    }

    /**
     * Update event.
     * 
     * @param string $id
     * @param array $data
     * @return Event
     * @throws ModelNotFoundException
     * @throws ValidationException
     */
    public function update(string $id, array $data): Event
    {
        Log::channel('stderr')->info("[EVENT SERVICE] Updating event", [
            'event_id' => $id,
        ]);

        $event = $this->findById($id);

        // Validate date and time
        $this->validateDateTime(array_merge($event->toArray(), $data));

        $event = $this->eventRepository->update($event, $data);

        Log::channel('stderr')->info("[EVENT SERVICE] Event updated", [
            'event_id' => $event->id,
            'event_name' => $event->name,
        ]);

        return $event;
    }

    /**
     * Create seats for event (for existing events).
     * 
     * @param string $eventId
     * @return int Number of seats created
     * @throws ModelNotFoundException
     */
    public function createSeatsForEvent(string $eventId): int
    {
        Log::channel('stderr')->info("[EVENT SERVICE] Creating seats for event", [
            'event_id' => $eventId,
        ]);

        $event = $this->findById($eventId);

        // Check if seats already exist
        $existingSeats = $this->seatRepository->countByEvent($eventId);
        if ($existingSeats > 0) {
            Log::channel('stderr')->warning("[EVENT SERVICE] Seats already exist for this event", [
                'existing_seats' => $existingSeats,
            ]);
            throw ValidationException::withMessages([
                'event_id' => ['Seats have already been created for this event.'],
            ]);
        }

        return DB::transaction(function () use ($event) {
            $createdSeats = $this->seatRepository->createBulk($event->id, $event->total_seats);

            Log::channel('stderr')->info("[EVENT SERVICE] Seats created", [
                'event_id' => $event->id,
                'created_seats' => $createdSeats,
            ]);

            return $createdSeats;
        });
    }

    /**
     * Delete event (soft delete).
     * 
     * @param string $id
     * @return bool
     * @throws ModelNotFoundException
     */
    public function delete(string $id): bool
    {
        Log::channel('stderr')->info("[EVENT SERVICE] Deleting event", [
            'event_id' => $id,
        ]);

        $event = $this->findById($id);
        $result = $this->eventRepository->delete($event);

        Log::channel('stderr')->info("[EVENT SERVICE] Event deleted", [
            'event_id' => $id,
        ]);

        return $result;
    }

    /**
     * Validate date and time.
     * 
     * @param array $data
     * @return void
     * @throws ValidationException
     */
    private function validateDateTime(array $data): void
    {
        // Check if date and time information exists
        if (isset($data['date']) && isset($data['start_time']) && isset($data['end_time'])) {
            $date = $data['date'];
            $startTime = $data['start_time'];
            $endTime = $data['end_time'];

            // Start time must be before end time
            if ($startTime >= $endTime) {
                Log::channel('stderr')->warning("[EVENT SERVICE] Start time cannot be after end time");
                throw ValidationException::withMessages([
                    'start_time' => ['Start time must be before end time.'],
                ]);
            }

            // Past date check (optional - can be removed based on requirements)
            $eventDateTime = \Carbon\Carbon::parse($date . ' ' . $startTime);
            if ($eventDateTime->isPast()) {
                Log::channel('stderr')->warning("[EVENT SERVICE] Cannot create event for past date");
                // You can remove this check based on requirements
                // throw ValidationException::withMessages([
                //     'date' => ['Cannot create event for past date.'],
                // ]);
            }
        }
    }
}

