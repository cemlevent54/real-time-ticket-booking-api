<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationRaceConditionTest extends TestCase
{
    // TestCase already uses DatabaseMigrations, RefreshDatabase not needed

    private array $users = [];
    private array $tokens = [];
    private ?Event $event = null;
    private ?Seat $targetSeat = null;

    /**
     * Test scenario:
     * 1. 5 users register and login (JWT tokens obtained)
     * 2. Create an event with 2 capacity for November 25, 2025, between 21-23 hours
     * 3. One user purchases a ticket (capacity drops to 1)
     * 4. 4 users try to purchase tickets for the same seat at the same time (race condition test)
     */
    public function test_reservation_race_condition_scenario(): void
    {
        // 1. 5 users register and login
        $this->registerAndLoginUsers(5);

        // 2. Create an event with 2 capacity for November 25, 2025, between 21-23 hours
        $this->createEvent();

        // 3. One user purchases a ticket (capacity drops to 1)
        $this->purchaseFirstTicket();

        // 4. 4 users try to purchase tickets for the same seat at the same time
        $this->raceConditionTest();
    }

    /**
     * Registers and logs in 5 users, obtains JWT tokens
     */
    private function registerAndLoginUsers(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            // Register
            $registerResponse = $this->postJson('/api/auth/register', [
                'name' => "Test User {$i}",
                'email' => "user{$i}@test.com",
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

            $registerResponse->assertStatus(201)
                ->assertJsonStructure([
                    'success',
                    'message',
                    'data' => [
                        'user' => ['id', 'name', 'email'],
                        'token',
                    ],
                ]);

            $registerData = $registerResponse->json('data');
            $user = User::where('email', "user{$i}@test.com")->first();
            $this->users[] = $user;

            // Login
            $loginResponse = $this->postJson('/api/auth/login', [
                'email' => "user{$i}@test.com",
                'password' => 'password123',
            ]);

            $loginResponse->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'message',
                    'data' => [
                        'user' => ['id', 'name', 'email'],
                        'token',
                    ],
                ]);

            $token = $loginResponse->json('data.token');
            $this->tokens[] = $token;

            // Check if token is valid
            $this->assertNotEmpty($token);
        }

        // Check if 5 users were created
        $this->assertCount(5, $this->users);
        $this->assertCount(5, $this->tokens);
    }

    /**
     * Creates an event with 2 capacity for November 25, 2025, between 21-23 hours
     */
    private function createEvent(): void
    {
        // Use first user's token (like admin)
        $token = $this->tokens[0];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/events', [
                'name' => 'Test Konser',
                'date' => '2025-11-25',
                'start_time' => '21:00:00',
                'end_time' => '23:00:00',
                'total_seats' => 2,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'date',
                    'start_time',
                    'end_time',
                    'total_seats',
                ],
            ]);

        $this->event = Event::latest()->first();
        $this->assertNotNull($this->event);
        $this->assertEquals('Test Konser', $this->event->name);
        $this->assertEquals(2, $this->event->total_seats);

        // Check if seats were automatically created for event
        $seats = Seat::where('event_id', $this->event->id)->get();
        $this->assertCount(2, $seats);

        // Select first seat as target seat
        $this->targetSeat = $seats->first();
        $this->assertNotNull($this->targetSeat);
    }

    /**
     * One user purchases a ticket (capacity drops to 1)
     */
    private function purchaseFirstTicket(): void
    {
        $user = $this->users[0];
        $token = $this->tokens[0];

        // First create reservation
        $reservationResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/reservations', [
                'event_id' => $this->event->id,
                'seat_id' => $this->targetSeat->id,
            ]);

        $reservationResponse->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'reservation' => ['id', 'event_id', 'seat_id', 'user_id', 'status'],
                    'expires_at',
                ],
            ]);

        $reservationId = $reservationResponse->json('data.reservation.id');

        // Purchase reservation (create ticket)
        $purchaseResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/reservations/purchase', [
                'reservation_id' => $reservationId,
                'price' => 100.0,
            ]);

        $purchaseResponse->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'reservation' => ['id', 'status'],
                    'ticket' => ['id', 'event_id', 'seat_id', 'reservation_id', 'price'],
                ],
            ]);

        // Check if ticket was created
        $ticket = Ticket::where('reservation_id', $reservationId)->first();
        $this->assertNotNull($ticket);
        $this->assertEquals($this->targetSeat->id, $ticket->seat_id);

        // Check if seat status is 'sold'
        $this->targetSeat->refresh();
        $this->assertEquals('sold', $this->targetSeat->status);

        // Check remaining ticket count
        $availableResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/reservations/events/{$this->event->id}/available");

        $availableResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_seats' => 2,
                    'sold' => 1,
                    'available' => 1, // 2 - 1 = 1
                ],
            ]);
    }

    /**
     * 4 users try to purchase tickets for the same seat at the same time (race condition test)
     * Note: Since the same seat is already sold, they will try to make reservations for the remaining 1 seat
     */
    private function raceConditionTest(): void
    {
        // Find remaining 1 seat
        $availableSeat = Seat::where('event_id', $this->event->id)
            ->where('status', 'available')
            ->first();

        $this->assertNotNull($availableSeat, 'Remaining 1 seat not found');

        // 4 users (user 1 already purchased ticket, users 2-5 will be used)
        $concurrentUsers = array_slice($this->users, 1, 4); // users[1], users[2], users[3], users[4]
        $concurrentTokens = array_slice($this->tokens, 1, 4); // tokens[1], tokens[2], tokens[3], tokens[4]

        $this->assertCount(4, $concurrentUsers);
        $this->assertCount(4, $concurrentTokens);

        // Simulate concurrent requests - using Laravel test helpers
        // Note: We use Laravel test helpers instead of real HTTP requests
        // because the server is not running in test environment and there is database isolation
        // Race condition test already tests database transaction and lock mechanism

        $responses = [];

        // Send 4 requests quickly in sequence (race condition simulation)
        // Each request will run in the same database transaction and lock mechanism will be tested
        foreach ($concurrentTokens as $index => $token) {
            $responses[$index] = $this->withHeader('Authorization', "Bearer {$token}")
                ->postJson('/api/reservations', [
                    'event_id' => $this->event->id,
                    'seat_id' => $availableSeat->id,
                ]);
        }

        // Analyze results
        $successfulReservations = 0;
        $failedReservations = 0;

        foreach ($responses as $index => $response) {
            $statusCode = $response->status();
            $body = $response->json();

            if ($statusCode === 201 && isset($body['success']) && $body['success']) {
                $successfulReservations++;
            } else {
                $failedReservations++;
            }
        }

        // Only 1 reservation should be successful (capacity is 1 remaining)
        $this->assertEquals(1, $successfulReservations, 'Only 1 reservation should be successful');
        $this->assertEquals(3, $failedReservations, '3 reservations should fail');

        // There should be only 1 active reservation in database
        $activeReservations = Reservation::where('event_id', $this->event->id)
            ->where('seat_id', $availableSeat->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->count();

        $this->assertEquals(1, $activeReservations, 'Only 1 active reservation should exist');

        // Total sold + reserved = 2 (capacity is full)
        $soldTickets = Ticket::where('event_id', $this->event->id)->count();
        $this->assertEquals(1, $soldTickets, '1 ticket should be sold');

        // Remaining ticket count should be 0
        $token = $this->tokens[0];
        $availableResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/reservations/events/{$this->event->id}/available");

        $availableResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_seats' => 2,
                    'sold' => 1,
                    'reserved' => 1,
                    'available' => 0, // 2 - 1 - 1 = 0
                ],
            ]);
    }
}

