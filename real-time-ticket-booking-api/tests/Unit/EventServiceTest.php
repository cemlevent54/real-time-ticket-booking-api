<?php

namespace Tests\Unit;

use App\Models\Event;
use App\Repositories\EventRepositoryInterface;
use App\Repositories\SeatRepositoryInterface;
use App\Services\EventService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class EventServiceTest extends TestCase
{
    private EventService $eventService;
    private $eventRepositoryMock;
    private $seatRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        // Create mocks
        $this->eventRepositoryMock = Mockery::mock(EventRepositoryInterface::class);
        $this->seatRepositoryMock = Mockery::mock(SeatRepositoryInterface::class);

        // Create service with mocks
        $this->eventService = new EventService(
            $this->eventRepositoryMock,
            $this->seatRepositoryMock
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test: Get all events
     */
    public function test_get_all_success(): void
    {
        $perPage = 15;
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $this->eventRepositoryMock
            ->shouldReceive('getAll')
            ->once()
            ->with($perPage)
            ->andReturn($paginator);

        $result = $this->eventService->getAll($perPage);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    /**
     * Test: Find event by ID - Success
     */
    public function test_find_by_id_success(): void
    {
        $eventId = '019a897b-9ac4-7104-94ac-2513703c1081';

        $event = new Event();
        $event->id = $eventId;
        $event->name = 'Test Event';
        $event->date = '2024-12-25';
        $event->start_time = '20:00:00';
        $event->end_time = '23:00:00';
        $event->total_seats = 100;

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn($event);

        $result = $this->eventService->findById($eventId);

        $this->assertInstanceOf(Event::class, $result);
        $this->assertEquals($eventId, $result->id);
        $this->assertEquals('Test Event', $result->name);
    }

    /**
     * Test: Find event by ID - Event not found
     */
    public function test_find_by_id_not_found(): void
    {
        $eventId = 'non-existent-event-id';

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn(null);

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('Event bulunamadı.');

        $this->eventService->findById($eventId);
    }

    /**
     * Test: Create event - Success
     */
    public function test_create_success(): void
    {
        $data = [
            'name' => 'Test Event',
            'date' => '2024-12-25',
            'start_time' => '20:00:00',
            'end_time' => '23:00:00',
            'total_seats' => 100,
        ];

        $event = new Event();
        $event->id = '019a897b-9ac4-7104-94ac-2513703c1081';
        $event->name = $data['name'];
        $event->date = $data['date'];
        $event->start_time = $data['start_time'];
        $event->end_time = $data['end_time'];
        $event->total_seats = $data['total_seats'];

        $this->eventRepositoryMock
            ->shouldReceive('create')
            ->once()
            ->with($data)
            ->andReturn($event);

        $this->seatRepositoryMock
            ->shouldReceive('createBulk')
            ->once()
            ->with($event->id, $data['total_seats'])
            ->andReturn(100);

        $result = $this->eventService->create($data);

        $this->assertInstanceOf(Event::class, $result);
        $this->assertEquals($event->id, $result->id);
        $this->assertEquals($data['name'], $result->name);
    }

    /**
     * Test: Create event - Start time after end time
     */
    public function test_create_invalid_time_range(): void
    {
        $data = [
            'name' => 'Test Event',
            'date' => '2024-12-25',
            'start_time' => '23:00:00', // After end time
            'end_time' => '20:00:00',
            'total_seats' => 100,
        ];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Start time must be before end time.');

        $this->eventService->create($data);
    }

    /**
     * Test: Create event - Start time equals end time
     */
    public function test_create_equal_start_end_time(): void
    {
        $data = [
            'name' => 'Test Event',
            'date' => '2024-12-25',
            'start_time' => '20:00:00',
            'end_time' => '20:00:00', // Equal to start time
            'total_seats' => 100,
        ];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Start time must be before end time.');

        $this->eventService->create($data);
    }

    /**
     * Test: Update event - Success
     */
    public function test_update_success(): void
    {
        $eventId = '019a897b-9ac4-7104-94ac-2513703c1081';

        // Partially mock Event object - override toArray() method
        $existingEvent = Mockery::mock(Event::class)->makePartial();
        $existingEvent->id = $eventId;
        $existingEvent->name = 'Old Event Name';
        $existingEvent->date = '2024-12-25';
        $existingEvent->start_time = '20:00:00';
        $existingEvent->end_time = '23:00:00';
        $existingEvent->total_seats = 100;

        // Mock toArray() method - needed for validateDateTime
        $existingEventArray = [
            'id' => $eventId,
            'name' => 'Old Event Name',
            'date' => '2024-12-25',
            'start_time' => '20:00:00',
            'end_time' => '23:00:00',
            'total_seats' => 100,
        ];

        $existingEvent->shouldReceive('toArray')
            ->andReturn($existingEventArray);

        $updateData = [
            'name' => 'Updated Event Name',
        ];

        $updatedEvent = new Event();
        $updatedEvent->id = $eventId;
        $updatedEvent->name = $updateData['name'];
        $updatedEvent->date = $existingEvent->date;
        $updatedEvent->start_time = $existingEvent->start_time;
        $updatedEvent->end_time = $existingEvent->end_time;
        $updatedEvent->total_seats = $existingEvent->total_seats;

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn($existingEvent);

        $this->eventRepositoryMock
            ->shouldReceive('update')
            ->once()
            ->with($existingEvent, $updateData)
            ->andReturn($updatedEvent);

        $result = $this->eventService->update($eventId, $updateData);

        $this->assertInstanceOf(Event::class, $result);
        $this->assertEquals($updateData['name'], $result->name);
    }

    /**
     * Test: Update event - Event not found
     */
    public function test_update_event_not_found(): void
    {
        $eventId = 'non-existent-event-id';
        $updateData = ['name' => 'Updated Name'];

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn(null);

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('Event not found.');

        $this->eventService->update($eventId, $updateData);
    }

    /**
     * Test: Update event - Invalid time range
     */
    public function test_update_invalid_time_range(): void
    {
        $eventId = '019a897b-9ac4-7104-94ac-2513703c1081';

        $existingEvent = new Event();
        $existingEvent->id = $eventId;
        $existingEvent->name = 'Test Event';
        $existingEvent->date = '2024-12-25';
        $existingEvent->start_time = '20:00:00';
        $existingEvent->end_time = '23:00:00';
        $existingEvent->total_seats = 100;

        $updateData = [
            'start_time' => '23:00:00', // After end time
            'end_time' => '20:00:00',
        ];

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn($existingEvent);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Start time must be before end time.');

        $this->eventService->update($eventId, $updateData);
    }

    /**
     * Test: Create seats for event - Success
     */
    public function test_create_seats_for_event_success(): void
    {
        $eventId = '019a897b-9ac4-7104-94ac-2513703c1081';

        $event = new Event();
        $event->id = $eventId;
        $event->name = 'Test Event';
        $event->total_seats = 100;

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn($event);

        $this->seatRepositoryMock
            ->shouldReceive('countByEvent')
            ->once()
            ->with($eventId)
            ->andReturn(0); // No seats yet

        $this->seatRepositoryMock
            ->shouldReceive('createBulk')
            ->once()
            ->with($event->id, $event->total_seats)
            ->andReturn(100);

        $result = $this->eventService->createSeatsForEvent($eventId);

        $this->assertEquals(100, $result);
    }

    /**
     * Test: Create seats for event - Event not found
     */
    public function test_create_seats_for_event_not_found(): void
    {
        $eventId = 'non-existent-event-id';

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn(null);

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('Event not found.');

        $this->eventService->createSeatsForEvent($eventId);
    }

    /**
     * Test: Create seats for event - Seats already exist
     */
    public function test_create_seats_for_event_already_exists(): void
    {
        $eventId = '019a897b-9ac4-7104-94ac-2513703c1081';

        $event = new Event();
        $event->id = $eventId;
        $event->name = 'Test Event';
        $event->total_seats = 100;

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn($event);

        $this->seatRepositoryMock
            ->shouldReceive('countByEvent')
            ->once()
            ->with($eventId)
            ->andReturn(100); // Seats already exist

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Seats have already been created for this event.');

        $this->eventService->createSeatsForEvent($eventId);
    }

    /**
     * Test: Delete event - Success
     */
    public function test_delete_success(): void
    {
        $eventId = '019a897b-9ac4-7104-94ac-2513703c1081';

        $event = new Event();
        $event->id = $eventId;
        $event->name = 'Test Event';

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn($event);

        $this->eventRepositoryMock
            ->shouldReceive('delete')
            ->once()
            ->with($event)
            ->andReturn(true);

        $result = $this->eventService->delete($eventId);

        $this->assertTrue($result);
    }

    /**
     * Test: Delete event - Event not found
     */
    public function test_delete_event_not_found(): void
    {
        $eventId = 'non-existent-event-id';

        $this->eventRepositoryMock
            ->shouldReceive('findById')
            ->once()
            ->with($eventId)
            ->andReturn(null);

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage('Event not found.');

        $this->eventService->delete($eventId);
    }
}

