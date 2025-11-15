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
 * Bu sınıf sadece Event iş mantığından sorumludur.
 * HTTP istekleri veya veritabanı işlemleri ile ilgilenmez.
 * 
 * SOLID - Dependency Inversion Principle (DIP):
 * EventRepositoryInterface'e bağımlıdır, somut EventRepository'ye değil.
 * Bu sayede farklı repository implementasyonları kullanılabilir.
 * 
 * SOLID - Open/Closed Principle (OCP):
 * Interface kullanarak genişletilebilir, değiştirilemez yapıdadır.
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
     * Tüm event'leri getirir.
     * 
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        Log::channel('stderr')->debug("📋 [EVENT SERVICE] Tüm event'ler getiriliyor", [
            'per_page' => $perPage,
        ]);

        return $this->eventRepository->getAll($perPage);
    }

    /**
     * ID'ye göre event getirir.
     * 
     * @param string $id
     * @return Event
     * @throws ModelNotFoundException
     */
    public function findById(string $id): Event
    {
        Log::channel('stderr')->debug("🔍 [EVENT SERVICE] Event aranıyor", [
            'event_id' => $id,
        ]);

        $event = $this->eventRepository->findById($id);

        if (!$event) {
            Log::channel('stderr')->warning("⚠️ [EVENT SERVICE] Event bulunamadı", [
                'event_id' => $id,
            ]);
            throw new ModelNotFoundException("Event bulunamadı.");
        }

        Log::channel('stderr')->info("✅ [EVENT SERVICE] Event bulundu", [
            'event_id' => $event->id,
            'event_name' => $event->name,
        ]);

        return $event;
    }

    /**
     * Yeni event oluşturur.
     * 
     * @param array $data
     * @return Event
     * @throws ValidationException
     */
    public function create(array $data): Event
    {
        Log::channel('stderr')->info("➕ [EVENT SERVICE] Yeni event oluşturuluyor", [
            'name' => $data['name'],
            'date' => $data['date'],
            'total_seats' => $data['total_seats'],
        ]);

        // Tarih ve saat validasyonu
        $this->validateDateTime($data);

        return DB::transaction(function () use ($data) {
            // Event oluştur
            $event = $this->eventRepository->create($data);

            // Seat'leri otomatik oluştur
            $totalSeats = $data['total_seats'];
            $createdSeats = $this->seatRepository->createBulk($event->id, $totalSeats);

            Log::channel('stderr')->info("✅ [EVENT SERVICE] Event ve seat'ler oluşturuldu", [
                'event_id' => $event->id,
                'event_name' => $event->name,
                'total_seats' => $totalSeats,
                'created_seats' => $createdSeats,
            ]);

            return $event;
        });
    }

    /**
     * Event'i günceller.
     * 
     * @param string $id
     * @param array $data
     * @return Event
     * @throws ModelNotFoundException
     * @throws ValidationException
     */
    public function update(string $id, array $data): Event
    {
        Log::channel('stderr')->info("✏️ [EVENT SERVICE] Event güncelleniyor", [
            'event_id' => $id,
        ]);

        $event = $this->findById($id);

        // Tarih ve saat validasyonu
        $this->validateDateTime(array_merge($event->toArray(), $data));

        $event = $this->eventRepository->update($event, $data);

        Log::channel('stderr')->info("✅ [EVENT SERVICE] Event güncellendi", [
            'event_id' => $event->id,
            'event_name' => $event->name,
        ]);

        return $event;
    }

    /**
     * Event için seat'leri oluşturur (mevcut event'ler için).
     * 
     * @param string $eventId
     * @return int Oluşturulan seat sayısı
     * @throws ModelNotFoundException
     */
    public function createSeatsForEvent(string $eventId): int
    {
        Log::channel('stderr')->info("🪑 [EVENT SERVICE] Event için seat'ler oluşturuluyor", [
            'event_id' => $eventId,
        ]);

        $event = $this->findById($eventId);

        // Zaten seat'ler var mı kontrol et
        $existingSeats = $this->seatRepository->countByEvent($eventId);
        if ($existingSeats > 0) {
            Log::channel('stderr')->warning("⚠️ [EVENT SERVICE] Bu event için zaten seat'ler mevcut", [
                'existing_seats' => $existingSeats,
            ]);
            throw ValidationException::withMessages([
                'event_id' => ['Bu event için zaten seat\'ler oluşturulmuş.'],
            ]);
        }

        return DB::transaction(function () use ($event) {
            $createdSeats = $this->seatRepository->createBulk($event->id, $event->total_seats);

            Log::channel('stderr')->info("✅ [EVENT SERVICE] Seat'ler oluşturuldu", [
                'event_id' => $event->id,
                'created_seats' => $createdSeats,
            ]);

            return $createdSeats;
        });
    }

    /**
     * Event'i siler (soft delete).
     * 
     * @param string $id
     * @return bool
     * @throws ModelNotFoundException
     */
    public function delete(string $id): bool
    {
        Log::channel('stderr')->info("🗑️ [EVENT SERVICE] Event siliniyor", [
            'event_id' => $id,
        ]);

        $event = $this->findById($id);
        $result = $this->eventRepository->delete($event);

        Log::channel('stderr')->info("✅ [EVENT SERVICE] Event silindi", [
            'event_id' => $id,
        ]);

        return $result;
    }

    /**
     * Tarih ve saat validasyonu yapar.
     * 
     * @param array $data
     * @return void
     * @throws ValidationException
     */
    private function validateDateTime(array $data): void
    {
        // Eğer tarih ve saat bilgileri varsa kontrol et
        if (isset($data['date']) && isset($data['start_time']) && isset($data['end_time'])) {
            $date = $data['date'];
            $startTime = $data['start_time'];
            $endTime = $data['end_time'];

            // Start time, end time'dan önce olmalı
            if ($startTime >= $endTime) {
                Log::channel('stderr')->warning("⚠️ [EVENT SERVICE] Başlangıç saati bitiş saatinden sonra olamaz");
                throw ValidationException::withMessages([
                    'start_time' => ['Başlangıç saati bitiş saatinden önce olmalıdır.'],
                ]);
            }

            // Geçmiş tarih kontrolü (opsiyonel - ihtiyaca göre kaldırılabilir)
            $eventDateTime = \Carbon\Carbon::parse($date . ' ' . $startTime);
            if ($eventDateTime->isPast()) {
                Log::channel('stderr')->warning("⚠️ [EVENT SERVICE] Geçmiş tarih için event oluşturulamaz");
                // Bu kontrolü kaldırabilirsiniz, ihtiyaca göre
                // throw ValidationException::withMessages([
                //     'date' => ['Geçmiş tarih için event oluşturulamaz.'],
                // ]);
            }
        }
    }
}

