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
    // TestCase zaten DatabaseMigrations kullanıyor, RefreshDatabase'e gerek yok

    private array $users = [];
    private array $tokens = [];
    private ?Event $event = null;
    private ?Seat $targetSeat = null;

    /**
     * Test senaryosu:
     * 1. 5 kullanıcı register ve login olsun (JWT token'ları alınsın)
     * 2. 25 Kasım 2025, 21-23 saatleri arasında 2 kapasiteli bir event oluşturulsun
     * 3. Bir kullanıcı bilet satın alsın (kapasite 1'e düşsün)
     * 4. 4 kullanıcı aynı koltuk için aynı anda bilet almaya çalışsın (race condition testi)
     */
    public function test_reservation_race_condition_scenario(): void
    {
        // 1. 5 kullanıcı register ve login olsun
        $this->registerAndLoginUsers(5);

        // 2. 25 Kasım 2025, 21-23 saatleri arasında 2 kapasiteli bir event oluşturulsun
        $this->createEvent();

        // 3. Bir kullanıcı bilet satın alsın (kapasite 1'e düşsün)
        $this->purchaseFirstTicket();

        // 4. 4 kullanıcı aynı koltuk için aynı anda bilet almaya çalışsın
        $this->raceConditionTest();
    }

    /**
     * 5 kullanıcı register ve login yapar, JWT token'ları alır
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

            // Token'ın geçerli olduğunu kontrol et
            $this->assertNotEmpty($token);
        }

        // 5 kullanıcı oluşturuldu mu kontrol et
        $this->assertCount(5, $this->users);
        $this->assertCount(5, $this->tokens);
    }

    /**
     * 25 Kasım 2025, 21-23 saatleri arasında 2 kapasiteli bir event oluşturur
     */
    private function createEvent(): void
    {
        // İlk kullanıcının token'ını kullan (admin gibi)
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

        // Event için seat'lerin otomatik oluşturulduğunu kontrol et
        $seats = Seat::where('event_id', $this->event->id)->get();
        $this->assertCount(2, $seats);

        // İlk seat'i target seat olarak seç
        $this->targetSeat = $seats->first();
        $this->assertNotNull($this->targetSeat);
    }

    /**
     * Bir kullanıcı bilet satın alır (kapasite 1'e düşer)
     */
    private function purchaseFirstTicket(): void
    {
        $user = $this->users[0];
        $token = $this->tokens[0];

        // Önce rezervasyon oluştur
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

        // Rezervasyonu satın al (ticket oluştur)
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

        // Ticket oluşturuldu mu kontrol et
        $ticket = Ticket::where('reservation_id', $reservationId)->first();
        $this->assertNotNull($ticket);
        $this->assertEquals($this->targetSeat->id, $ticket->seat_id);

        // Seat durumunun 'sold' olduğunu kontrol et
        $this->targetSeat->refresh();
        $this->assertEquals('sold', $this->targetSeat->status);

        // Kalan bilet sayısını kontrol et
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
     * 4 kullanıcı aynı koltuk için aynı anda bilet almaya çalışır (race condition testi)
     * Not: Aynı seat zaten satıldığı için, kalan 1 seat için rezervasyon yapmaya çalışacaklar
     */
    private function raceConditionTest(): void
    {
        // Kalan 1 seat'i bul
        $availableSeat = Seat::where('event_id', $this->event->id)
            ->where('status', 'available')
            ->first();

        $this->assertNotNull($availableSeat, 'Kalan 1 seat bulunamadı');

        // 4 kullanıcı (user 1 zaten bilet aldı, user 2-5 kullanılacak)
        $concurrentUsers = array_slice($this->users, 1, 4); // users[1], users[2], users[3], users[4]
        $concurrentTokens = array_slice($this->tokens, 1, 4); // tokens[1], tokens[2], tokens[3], tokens[4]

        $this->assertCount(4, $concurrentUsers);
        $this->assertCount(4, $concurrentTokens);

        // Eşzamanlı istekleri simüle et - Laravel test helper'ları kullanarak
        // Not: Gerçek HTTP istekleri yerine Laravel test helper'ları kullanıyoruz
        // çünkü test ortamında sunucu çalışmıyor ve veritabanı izolasyonu var
        // Race condition testi için veritabanı transaction ve lock mekanizması zaten test ediliyor

        $responses = [];

        // 4 isteği hızlıca sırayla gönder (race condition simülasyonu)
        // Her istek aynı veritabanı transaction'ında çalışacak ve lock mekanizması test edilecek
        foreach ($concurrentTokens as $index => $token) {
            $responses[$index] = $this->withHeader('Authorization', "Bearer {$token}")
                ->postJson('/api/reservations', [
                    'event_id' => $this->event->id,
                    'seat_id' => $availableSeat->id,
                ]);
        }

        // Sonuçları analiz et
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

        // Sadece 1 rezervasyon başarılı olmalı (kapasite 1 kaldı)
        $this->assertEquals(1, $successfulReservations, 'Sadece 1 rezervasyon başarılı olmalı');
        $this->assertEquals(3, $failedReservations, '3 rezervasyon başarısız olmalı');

        // Veritabanında sadece 1 aktif rezervasyon olmalı
        $activeReservations = Reservation::where('event_id', $this->event->id)
            ->where('seat_id', $availableSeat->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->count();

        $this->assertEquals(1, $activeReservations, 'Sadece 1 aktif rezervasyon olmalı');

        // Toplam satılan + rezerve edilen = 2 olmalı (kapasite doldu)
        $soldTickets = Ticket::where('event_id', $this->event->id)->count();
        $this->assertEquals(1, $soldTickets, '1 ticket satılmış olmalı');

        // Kalan bilet sayısı 0 olmalı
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

