# real-time-ticket-booking-api

## Table of Contents

- [📖 Introduction](#introduction)
- [📋 Problem Definition](#problem-definition)
  - [🔬 Problem Analysis](#problem-analysis)
  - [💡 Problem Solution Approach](#problem-solution-approach)
     -[ Layered Architecture](#layered-architecture)
     -[ Design Principles](#design-principles)
     -[ Concurrency Solution](#concurrency-solution)
     -[ Why Not Pessimistic or Optimistic Lock?](#why-not-pessimistic-or-optimistic-lock)
- [🔧 Technologies Used](#technologies-used)
- [⬇️ Installation Instructions](#installation-instructions)
- [🗂️ Database Diagrams](#database-diagrams)
- [📚 API Documentation](#api-documentation)
   - [Authentication Endpoints](#authentication-endpoints)
   - [Event Endpoints](#event-endpoints)
   - [Seat Endpoints](#seat-endpoints)
   - [Reservation Endpoints](#reservation-endpoints)
- [🧪 Testing Documentation](#testing-documentation)
  - [✅ Unit Tests](#unit-tests)
    - [Event Service Tests](#event-service-tests)
    - [Reservation Service Tests](#reservation-service-tests)
  - [🎯 Feature Tests](#feature-tests)
    - [Reservation Race Condition Test](#reservation-race-condition-test)
- [📁 Complete Folder Structure](#complete-folder-structure)
- [💬 Questions](#questions)


### Introduction

Bu proje, bir etkinlik veya ulaşım sistemi için gerçek zamanlı bilet rezervasyonu 
yapmayı mümkün kılan bir REST API’dir. Amaç, aynı bilet için birden fazla kullanıcının 
aynı anda rezervasyon yapmaya çalıştığı durumlarda ortaya çıkan eşzamanlılık (concurrency) 
problemlerini çözmektir. Laravel framework’ü kullanılarak geliştirilmiş bu API; 
modüler, test edilebilir ve ölçeklenebilir bir yapıya sahiptir. Kullanıcılar, bilet seçimi 
ve ödeme işlemlerini sorunsuz şekilde gerçekleştirebilir, sistem ise aynı biletin 
birden fazla kişi tarafından rezerve edilmesini önler.

### Problem Definition

Geleneksel bilet rezervasyon sistemlerinde, birden fazla kullanıcı aynı anda aynı bilet için 
rezervasyon yapmaya çalıştığında sistemde tutarsızlıklar oluşabilir. Örneğin, iki kullanıcı 
aynı bilet için ödeme sürecini başlattığında, sistem aynı biletin iki defa satılmasına 
izin verebilir. Bu tür durumlar hem müşteri memnuniyetsizliğine hem de finansal 
kayıplara yol açar.


Bu proje ile çözülmek istenen temel problemler şunlardır:

1. **Çakışan rezervasyon talepleri:** Aynı bilet için eşzamanlı olarak yapılan rezervasyon 
isteklerinin güvenli bir şekilde yönetilmesi.

2. **Veri Tutarlılığı:** Bilet durumu her zaman doğru ve güncel olmalı; satılmış bir bilet 
tekrar satışa sunulmamalı.

3. **Hız ve performans:** Yüksek trafikli durumlarda bile sistem sorunsuz çalışmalı ve 
kullanıcılar bekletilmemeli.


### Problem Analysis

1. **Bilet Seçimi:** Kullanıcılar biletleri görüntüler ve bir bilet seçer. Bu aşamada sistem,
biletin mevcut olup olmadığını kontrol eder.

2. **Rezervasyon başlatma:** Kullanıcı rezervasyon talebinde bulunduğunda, eğer koltuk müsait ise 
sistem geçici bir rezervasyon oluşturur. Bu rezervasyon belirli bir süre boyunca kullanıcıya ayrılır 
ve bu süre içinde kullanıcı ödeme işlemini tamamlamalıdır.

3. **Rezervasyon onaylama:** Belirlenen süre içerisinde kullanıcı ödeme işlemini tamamlarsa, 
rezervasyon 
onaylanır ve bilet oluşturulur. Bu durumda koltuk artık satılmış olarak işaretlenir ve başka bir 
kullanıcı tarafından rezerve edilemez.

4. **Eşzamanlı istekler:** Birden fazla kullanıcı aynı anda aynı bilet için rezervasyon talebinde 
bulunabilir. Bu durumda sistem, sadece bir kullanıcının rezervasyonunu kabul etmeli ve diğer 
istekleri reddetmelidir. Aksi takdirde aynı bilet birden fazla kişiye satılabilir.

5. **Süresi dolan rezervasyonlar:** Eğer kullanıcı belirlenen süre içerisinde ödeme işlemini 
tamamlamazsa, geçici rezervasyon iptal edilir ve koltuk tekrar müsait hale gelir. Bu işlem otomatik 
olarak sistem tarafından gerçekleştirilir.


### Problem Solution Approach

Bu proje, gerçek zamanlı bilet rezervasyonunda eşzamanlılık problemlerini çözmek için 
tasarlanmıştır. Kullanıcılar aynı anda aynı koltuğu rezerve etmeye çalıştığında veri 
tutarlılığını korumak kritik bir noktadır. Projede bunun çözümü, mimari yapı, iş mantığı ve 
veritabanı tasarımı üzerinden bir arada sağlanmıştır.

1. **Katmanlı Mimari (Layered Architecture)**
Proje, katmanlı mimari yaklaşımını benimsemiştir. Bu, kodun okunabilirliğini ve 
test edilebilirliğini artırır. Her katmanın sorumlulukları net olarak ayrılmıştır:
   - **Controller Katmanı:** HTTP isteklerini alır ve doğrulama yapar. İş mantığını direkt olarak burada yazmak yerine, Service katmanına yönlendirir. 
   Böylece Controller sadece API uç noktası işlevi görür.
   - **Service Katmanı:** İş mantığının merkezi burasıdır. Rezervasyon oluşturma, satın alma, 
   iptal ve expired rezervasyon temizleme gibi tüm işlemler burada yönetilir. Bu katman, 
   işlemleri transaction içine alarak atomic (bölünmez) hale getirir ve veri tutarlılığını 
   garanti eder.
   - **Repository Katmanı:** Veritabanı ile ilgili tüm işlemler bu katmanda yapılır. 
   Repository'ler interface tabanlı tasarlanmıştır, bu sayede farklı veri kaynaklarına veya test 
   ortamına geçiş kolaydır. Ayrıca veritabanı sorgularını soyutlayarak Service katmanının 
   temiz kalmasını sağlar. 
   - **Model Katmanı:** Veritabanı tablolarını temsil eden Eloquent modeller bulunur. 
   ORM sayesinde veritabanı işlemleri basit metodlarla yönetilir.

2. **Tasarım Prensipleri**
   - **SOLID Prensipleri:** Kod, Single Responsibility Principle (SRP) ve Dependency Inversion Principle (DIP) gibi prensiplere göre yazılmıştır. Her sınıf tek bir sorumluluğa sahiptir ve bağımlılıklar interface üzerinden yönetilir. Bu, sistemi hem genişletilebilir hem de test edilebilir yapar.
   - **Dependency Injection:** Tüm servisler ve repository bağımlılıkları constructor ile enjekte edilir. Böylece testlerde mock objeler kullanılabilir ve servisler daha esnek olur.
   - **Interface-Based Design:** Repository'ler interface üzerinden tanımlandığı için farklı veritabanı veya storage çözümleri kolayca entegre edilebilir.
   
3. **Eşzamanlılık (Concurrency) Çözümü**
Projenin en kritik noktası eşzamanlı rezervasyon durumudur:
    1. **Unique Constraint Kullanımı**
       - Her koltuk için veritabanında unique constraint tanımlıdır (event_id + seat_id).
       - Aynı anda birden fazla kullanıcı aynı koltuğu rezerve etmeye çalıştığında, veritabanı bir duplicate entry hatası döndürür.
       - Bu sayede pessimistic veya optimistic locking kullanmadan, veritabanı seviyesinde atomic ve güvenli bir kontrol sağlanır.
    2. **Transaction Kullanımı**
       - Rezervasyon ve satın alma işlemleri transaction içine alınır.
       - Eğer işlem sırasında bir hata oluşursa, tüm değişiklikler rollback olur ve veri tutarlılığı korunur.
    3. **Kritik Adımların Yönetimi**
       - Koltuk müsait mi kontrolü
       - Expired rezervasyonların temizlenmesi
       - Rezervasyon oluşturma
       - Koltuk durumunu güncelleme
    Bu adımlar transaction içinde yapılır, böylece aynı anda iki işlem çakışsa bile DB constraint devreye girer ve sadece bir işlem başarılı olur.
    4. **Logging ve Transaction Log**
       - Her işlem için detaylı log tutulur (reservation_request, reservation_created, reservation_failed, purchase_success vb.).
       - Bu sayede hem hata ayıklama kolaylaşır hem de sistem davranışları izlenebilir.

4. **Neden Pessimistic veya Optimistic Lock Kullanılmadı?**

- Unique constraint zaten çoğu eşzamanlılık senaryosunda yeterli güvenliği sağlar.
- Pessimistic lock performansı düşürür ve deadlock riskini artırır.
- Optimistic lock, version kontrolü ve ekstra kod karmaşıklığı gerektirir.
- Bu sistem için koltuk çakışmaları nadiren olur, bu yüzden DB constraint + transaction kombinasyonu en basit ve etkili çözümdür.


### Technologies Used

- Laravel 12.38.1
- PHP 8.4.11
- SQLite
- Composer
- PHPUnit
- Eloquent ORM

### Installation Instructions

1. Clone the repository
```bash
git clone https://github.com/cemlevent54/real-time-ticket-booking-api.git
```

2. Install dependencies
```bash
composer install
```

3. Configure the environment
```bash
cp .env.example .env
```

4. Generate the application key
```bash
php artisan key:generate
```

5. Run the migrations
```bash
php artisan migrate
```

6. Run the server
```bash
php artisan serve
```

7. Run the scheduler
```bash
php artisan schedule:work
```

7. http://127.0.0.1:8000 is available


### Database Diagrams

![Database Diagrams](images/database_diagram.png)

- Laravel Default Tables: users, password_reset_tokens, migrations, sessions, cache_locks, cache, job_batches, jobs, failed_jobs

- Tickets table:
Purpose of use: Bir etkinlikteki her koltuğun satın alınabilir bilet kaydını tutar. Rezervasyon veya satın alma gerçekleştiğinde biletin durumu ve ilişkili rezervasyon bilgisi bu tabloda yönetilir.
Attributes: id, event_id, seat_id, reservation_id, price, created_at, updated_at, deleted_at
Foreign Keys: event_id -> events(id), seat_id -> seats(id), reservation_id -> reservations(id) [nullable]

- Reservations table:
Purpose of use: Kullanıcıların koltukları geçici olarak ayırdığı rezervasyonları tutar. Rezervasyon süresinin dolması, satın alma aşaması ve çakışmaların kontrolü bu tablo üzerinden yapılır.
Attributes: id, event_id, seat_id, user_id, expires_at, status, created_at, updated_at, deleted_at
Foreign Keys: event_id -> events(id), seat_id -> seats(id), user_id -> users(id)
Unique Constraints: (event_id, seat_id) - Bir etkinlik için bir koltuk sadece bir kez rezerve edilebilir

- Seats table:
Purpose of use: Etkinlikteki tüm koltukların fiziksel yerleşimini ve durum bilgisini saklar. Rezervasyon ve bilet işlemlerinin koltuk bazlı yönetilmesini sağlar.
Attributes: id, event_id, seat_number, row, column, status, created_at, updated_at, deleted_at
Foreign Keys: event_id -> events(id)

- Events table:
Purpose of use: Sistemdeki tüm etkinliklerin temel bilgilerini tutar. Koltuklar, biletler ve rezervasyonlar bu etkinlikler üzerinden ilişkilendirilir.
Attributes: id, name, date, start_time, end_time, total_seats, created_at, updated_at, deleted_at
Foreign Keys: -

- Transaction Logs table:
Purpose of use: Rezervasyon, satın alma ve hata süreçlerindeki tüm kritik işlemlerin kaydını tutar. Eşzamanlılık sorunlarını analiz etmek, hataları izlemek ve sistem davranışını incelemek için kullanılır.
Attributes: id, type, message, metadata, created_at, updated_at
Foreign Keys: -

### API Documentation

#### Authentication Endpoints

- POST /api/auth/register
   
   - description: Yeni kullanıcı kaydı oluşturur.
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/auth/register \
   -H "Content-Type: application/json" \
   -d '
   {
   "name": "John Doe", 
   "email": "john.doe@example.com", 
   "password": "password"
   }'
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Kayıt başarılı.",
     "data": {
       "user": {
         "id": "1",
         "name": "John Doe",
         "email": "john.doe@example.com"
       },
       "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
     }
   }
   ```
 
 - POST /api/auth/login

   - description: Kullanıcı girişi yapar ve JWT token döndürür.
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/auth/login \
   -H "Content-Type: application/json" \
   -d '
   {
   "email": "john.doe@example.com", 
   "password": "password"
   }'
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Giriş başarılı.",
     "data": {
       "user": {
         "id": "1",
         "name": "John Doe",
         "email": "john.doe@example.com"
       },
       "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
     }
   }
   ```
  
 - POST /api/auth/logout

   - description: Kullanıcı çıkışı yapar. 
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/auth/logout \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Çıkış başarılı. Token'ı client tarafında siliniz."
   }
   ```
#### Event Endpoints

- GET /api/events

   - description: Tüm event'leri sayfalanmış (paginated) liste olarak getirir. per_page query parametresi ile sayfa başına kayıt sayısı belirlenebilir.
   - curl request example:
   ```bash
   curl -X GET http://127.0.0.1:8000/api/events?per_page=15 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Event'ler başarıyla getirildi.",
     "data": {
       "current_page": 1,
       "data": [
         {
           "id": "019a897b-9ac4-7104-94ac-2513703c1081",
           "name": "Konser",
           "date": "2024-12-25",
           "start_time": "2024-12-25 20:00:00",
           "end_time": "2024-12-25 23:00:00",
           "total_seats": 100,
           "created_at": "2024-12-20T10:00:00.000000Z",
           "updated_at": "2024-12-20T10:00:00.000000Z",
           "seats": [],
           "reservations": [],
           "tickets": []
         }
       ],
       "per_page": 15,
       "total": 1
     }
   }
   ```

- POST /api/events

   - description: Yeni event oluşturur ve belirtilen total_seats sayısı kadar seat'i otomatik olarak oluşturur.
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/events \
   -H "Authorization: Bearer {token}" \
   -H "Content-Type: application/json" \
   -d '
   {
     "name": "Konser",
     "date": "2024-12-25",
     "start_time": "20:00:00",
     "end_time": "23:00:00",
     "total_seats": 100
   }'
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Event başarıyla oluşturuldu.",
     "data": {
       "id": "019a897b-9ac4-7104-94ac-2513703c1081",
       "name": "Konser",
       "date": "2024-12-25",
       "start_time": "2024-12-25 20:00:00",
       "end_time": "2024-12-25 23:00:00",
       "total_seats": 100,
       "created_at": "2024-12-20T10:00:00.000000Z",
       "updated_at": "2024-12-20T10:00:00.000000Z"
     }
   }
   ```

- GET /api/events/{id}

   - description: Belirli bir event'in detaylarını getirir. Event ile ilişkili seats, reservations ve tickets bilgilerini de içerir.
   - curl request example:
   ```bash
   curl -X GET http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Event başarıyla getirildi.",
     "data": {
       "id": "019a897b-9ac4-7104-94ac-2513703c1081",
       "name": "Konser",
       "date": "2024-12-25",
       "start_time": "2024-12-25 20:00:00",
       "end_time": "2024-12-25 23:00:00",
       "total_seats": 100,
       "created_at": "2024-12-20T10:00:00.000000Z",
       "updated_at": "2024-12-20T10:00:00.000000Z",
       "seats": [],
       "reservations": [],
       "tickets": []
     }
   }
   ```

- PUT /api/events/{id}

   - description: Event bilgilerini günceller. Tüm alanlar optional (sometimes) olduğu için sadece gönderilen alanlar güncellenir.
   - curl request example:
   ```bash
   curl -X PUT http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081 \
   -H "Authorization: Bearer {token}" \
   -H "Content-Type: application/json" \
   -d '
   {
     "name": "Güncellenmiş Konser",
     "total_seats": 150
   }'
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Event başarıyla güncellendi.",
     "data": {
       "id": "019a897b-9ac4-7104-94ac-2513703c1081",
       "name": "Güncellenmiş Konser",
       "date": "2024-12-25",
       "start_time": "2024-12-25 20:00:00",
       "end_time": "2024-12-25 23:00:00",
       "total_seats": 150,
       "created_at": "2024-12-20T10:00:00.000000Z",
       "updated_at": "2024-12-20T11:00:00.000000Z"
     }
   }
   ```

- DELETE /api/events/{id}

   - description: Event'i soft delete ile siler. İlişkili seats, reservations ve tickets verileri korunur.
   - curl request example:
   ```bash
   curl -X DELETE http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Event başarıyla silindi."
   }
   ```

#### Seat Endpoints

- GET /api/events/{id}/seats

   - description: Event'e ait seat'leri listeler. status (available, reserved, sold) ve limit query parametreleri ile filtreleme yapılabilir.
   - curl request example:
   ```bash
   curl -X GET "http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081/seats?status=available&limit=100" \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Seat'ler başarıyla getirildi.",
     "data": {
       "seats": [
         {
           "id": "019a897b-9ac4-7104-94ac-2513703c1082",
           "event_id": "019a897b-9ac4-7104-94ac-2513703c1081",
           "seat_number": "A1",
           "row": "A",
           "column": "1",
           "status": "available",
           "created_at": "2024-12-20T10:00:00.000000Z",
           "updated_at": "2024-12-20T10:00:00.000000Z"
         },
         {
           "id": "019a897b-9ac4-7104-94ac-2513703c1083",
           "event_id": "019a897b-9ac4-7104-94ac-2513703c1081",
           "seat_number": "A2",
           "row": "A",
           "column": "2",
           "status": "available",
           "created_at": "2024-12-20T10:00:00.000000Z",
           "updated_at": "2024-12-20T10:00:00.000000Z"
         }
       ],
       "total": 2
     }
   }
   ```

- POST /api/events/{id}/seats

   - description: Mevcut bir event için seat'leri oluşturur. Event'in total_seats değeri kadar seat oluşturulur. Eğer event için zaten seat'ler varsa hata döner.
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081/seats \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Seat'ler başarıyla oluşturuldu.",
     "data": {
       "created_seats": 100
     }
   }
   ```

#### Reservation Endpoints

- POST /api/reservations
   
   - description: İlgili event ve seat bilgileri ile 5 dakika süreli rezervasyon oluşturur. 
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/reservations \
   -H "Authorization: Bearer {token}" \
   -H "Content-Type: application/json" \
   -d '
   {
     "event_id": "019a897b-9ac4-7104-94ac-2513703c1081",
     "seat_id": "019a897b-9ac4-7104-94ac-2513703c1082"
   }'
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Rezervasyon başarıyla oluşturuldu.",
     "data": {
       "reservation": {
         "id": "019a897b-9ac4-7104-94ac-2513703c1084",
         "event_id": "019a897b-9ac4-7104-94ac-2513703c1081",
         "seat_id": "019a897b-9ac4-7104-94ac-2513703c1082",
         "user_id": 1,
         "expires_at": "2024-12-20T10:15:00.000000Z",
         "status": "pending",
         "created_at": "2024-12-20T10:00:00.000000Z",
         "updated_at": "2024-12-20T10:00:00.000000Z"
       },
       "expires_at": "2024-12-20 10:15:00",
       "expires_in_minutes": 15
     }
   }
   ```

- POST /api/reservations/purchase
   
   - description: Rezervasyonu satın alır ve ticket oluşturur. Rezervasyon status'u confirmed olarak güncellenir ve seat status'u sold olur.
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/reservations/purchase \
   -H "Authorization: Bearer {token}" \
   -H "Content-Type: application/json" \
   -d '
   {
     "reservation_id": "019a897b-9ac4-7104-94ac-2513703c1084",
     "price": 150.00
   }'
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Rezervasyon başarıyla satın alındı.",
     "data": {
       "reservation": {
         "id": "019a897b-9ac4-7104-94ac-2513703c1084",
         "event_id": "019a897b-9ac4-7104-94ac-2513703c1081",
         "seat_id": "019a897b-9ac4-7104-94ac-2513703c1082",
         "user_id": 1,
         "expires_at": "2024-12-20T10:15:00.000000Z",
         "status": "confirmed",
         "created_at": "2024-12-20T10:00:00.000000Z",
         "updated_at": "2024-12-20T10:05:00.000000Z"
       },
       "ticket": {
         "id": "019a897b-9ac4-7104-94ac-2513703c1085",
         "event_id": "019a897b-9ac4-7104-94ac-2513703c1081",
         "seat_id": "019a897b-9ac4-7104-94ac-2513703c1082",
         "reservation_id": "019a897b-9ac4-7104-94ac-2513703c1084",
         "price": "150.00",
         "created_at": "2024-12-20T10:05:00.000000Z",
         "updated_at": "2024-12-20T10:05:00.000000Z"
       }
     }
   }
   ```

- GET /api/reservations/events/{eventId}/available

   - description: Event için kalan bilet sayısını hesaplar ve döndürür. total_seats, reserved, sold ve available bilgilerini içerir.
   - curl request example:
   ```bash
   curl -X GET http://127.0.0.1:8000/api/reservations/events/019a897b-9ac4-7104-94ac-2513703c1081/available \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Kalan bilet sayısı başarıyla getirildi.",
     "data": {
       "total_seats": 100,
       "reserved": 20,
       "sold": 30,
       "available": 50
     }
   }
   ```

- DELETE /api/reservations/{id}

   - description: Rezervasyonu iptal eder. Sadece rezervasyon sahibi (user_id) kendi rezervasyonunu iptal edebilir. Rezervasyon status'u cancelled olur ve seat tekrar available durumuna döner.
   - curl request example:
   ```bash
   curl -X DELETE http://127.0.0.1:8000/api/reservations/019a897b-9ac4-7104-94ac-2513703c1084 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Rezervasyon başarıyla iptal edildi."
   }
   ```

#### Cleanup Job

**CleanupExpiredReservations Job**

Süresi dolmuş rezervasyonları otomatik olarak temizleyen bir arka plan işidir. Kullanıcılar rezervasyon yaptıktan sonra belirli bir süre içinde (5 dakika) ödeme yapmazlarsa, rezervasyon süresi dolar ve koltuk tekrar müsait hale gelmelidir. Bu job, süresi dolmuş rezervasyonları bulur, siler ve ilgili koltukları tekrar müsait duruma getirir.

**Çalışma Mantığı:**
- Sistem, süresi dolmuş ve henüz ödeme yapılmamış (pending durumundaki) rezervasyonları arar
- Bulunan her rezervasyon için:
  - Rezervasyon silinir
  - İlgili koltuğun durumu ***reserved*** ise ***available*** olarak güncellenir, böylece koltuk tekrar rezerve edilebilir hale gelir

**Job Çalıştırma:**

Manuel olarak çalıştırmak için:
```bash
php artisan reservations:cleanup-expired --limit=100
```

Job, Laravel scheduler tarafından her dakika otomatik olarak çalıştırılır. Scheduler'ı sürekli çalıştırmak için:
```bash
php artisan schedule:work
```

Bu komut arka planda çalışır ve siz durdurmadığınız sürece scheduler'ı aktif tutar. Her dakika scheduled job'ları kontrol eder ve çalıştırır.

### Testing Documentation

Testlerin çalıştırılması:
```bash
php artisan test
```

#### Unit Tests

Spesifik bir test dosyasının çalıştırılması:
```bash
php artisan test --filter EventServiceTest
```

Spesifik bir test metodunun çalıştırılması:
```bash
php artisan test --filter test_get_all_success
```

##### Event Service Tests

Event Service testlerinin çalıştırılması:
```bash
php artisan test --filter EventServiceTest
```

Event Service Testleri:

- test_get_all_success
   - description: Tüm event'leri sayfalanmış liste olarak getirme işlemini test eder.
   - beklenen sonuc: Event listesi başarıyla döner.

- test_find_by_id_success
   - description: ID'ye göre event bulma işlemini test eder (başarılı senaryo).
   - beklenen sonuc: Event bulunur ve bilgileri doğru şekilde döner.

- test_find_by_id_not_found
   - description: Var olmayan bir event ID'si ile arama yapıldığında hata fırlatılmasını test eder.
   - beklenen sonuc: "Event bulunamadı." hatası döner.

- test_create_success
   - description: Yeni event oluşturma işlemini test eder. Event oluşturulduktan sonra otomatik olarak seat'lerin de oluşturulduğunu kontrol eder.
   - beklenen sonuc: Event başarıyla oluşturulur ve 100 adet seat oluşturulur.

- test_create_invalid_time_range
   - description: Başlangıç saati bitiş saatinden sonra olan event oluşturma işlemini test eder.
   - beklenen sonuc: "Başlangıç saati bitiş saatinden önce olmalıdır." hatası döner.

- test_create_equal_start_end_time
   - description: Başlangıç saati bitiş saatine eşit olan event oluşturma işlemini test eder.
   - beklenen sonuc: "Başlangıç saati bitiş saatinden önce olmalıdır." hatası döner.

- test_update_success
   - description: Event güncelleme işlemini test eder (başarılı senaryo).
   - beklenen sonuc: Event başarıyla güncellenir.

- test_update_event_not_found
   - description: Var olmayan bir event'i güncelleme işlemini test eder.
   - beklenen sonuc: "Event bulunamadı." hatası döner.

- test_update_invalid_time_range
   - description: Geçersiz saat aralığı ile event güncelleme işlemini test eder.
   - beklenen sonuc: "Başlangıç saati bitiş saatinden önce olmalıdır." hatası döner.

- test_create_seats_for_event_success
   - description: Mevcut bir event için seat oluşturma işlemini test eder (başarılı senaryo).
   - beklenen sonuc: 100 adet seat başarıyla oluşturulur.

- test_create_seats_for_event_not_found
   - description: Var olmayan bir event için seat oluşturma işlemini test eder.
   - beklenen sonuc: "Event bulunamadı." hatası döner.

- test_create_seats_for_event_already_exists
   - description: Zaten seat'leri olan bir event için tekrar seat oluşturma işlemini test eder.
   - beklenen sonuc: "Bu event için zaten seat'ler oluşturulmuş." hatası döner.

- test_delete_success
   - description: Event silme işlemini test eder (başarılı senaryo).
   - beklenen sonuc: Event başarıyla silinir.

- test_delete_event_not_found
   - description: Var olmayan bir event'i silme işlemini test eder.
   - beklenen sonuc: "Event bulunamadı." hatası döner.

##### Reservation Service Tests

Reservation Service testlerinin çalıştırılması:
```bash
php artisan test --filter ReservationServiceTest
```

Reservation Service Testleri:

- test_create_reservation_success
   - description: Başarılı rezervasyon oluşturma işlemini test eder. Event ve seat'in mevcut olduğu, seat'in müsait olduğu durumu test eder.
   - beklenen sonuc: Rezervasyon başarıyla oluşturulur ve seat durumu "reserved" olarak güncellenir.

- test_create_reservation_seat_not_available
   - description: Müsait olmayan bir koltuk için rezervasyon oluşturma işlemini test eder.
   - beklenen sonuc: "Bu koltuk müsait değil." hatası döner.

- test_create_reservation_active_reservation_exists
   - description: Zaten aktif rezervasyonu olan bir koltuk için yeni rezervasyon oluşturma işlemini test eder.
   - beklenen sonuc: "Bu koltuk zaten rezervasyonlu." hatası döner.

- test_create_reservation_cleans_expired_reservation
   - description: Süresi dolmuş rezervasyonu olan bir koltuk için yeni rezervasyon oluşturma işlemini test eder. Expired rezervasyon temizlenir ve yeni rezervasyon oluşturulur.
   - beklenen sonuc: Yeni rezervasyon başarıyla oluşturulur.

- test_create_reservation_event_not_found
   - description: Var olmayan bir event için rezervasyon oluşturma işlemini test eder.
   - beklenen sonuc: "Event bulunamadı." hatası döner.

- test_purchase_reservation_success
   - description: Rezervasyonu satın alma işlemini test eder (başarılı senaryo). Ticket oluşturulur, rezervasyon status'u confirmed olur ve seat status'u sold olur.
   - beklenen sonuc: Rezervasyon satın alınır, ticket oluşturulur ve rezervasyon status'u confirmed olur.

- test_purchase_reservation_expired
   - description: Süresi dolmuş rezervasyonu satın alma işlemini test eder.
   - beklenen sonuc: "Rezervasyon süresi dolmuş." hatası döner.

- test_purchase_reservation_invalid_status
   - description: Zaten satın alınmış (confirmed) bir rezervasyonu tekrar satın alma işlemini test eder.
   - beklenen sonuc: "Bu rezervasyon satın alınamaz." hatası döner.

- test_get_available_seats_count
   - description: Event için kalan bilet sayısını hesaplama işlemini test eder. Total seats, reserved, sold ve available değerlerini hesaplar.
   - beklenen sonuc: Doğru bilet sayıları döner (total: 100, reserved: 20, sold: 30, available: 50).

- test_cancel_reservation_success
   - description: Rezervasyon iptal etme işlemini test eder (başarılı senaryo). Rezervasyon sahibi kendi rezervasyonunu iptal eder.
   - beklenen sonuc: Rezervasyon iptal edilir ve seat durumu "available" olarak güncellenir.

- test_cancel_reservation_unauthorized
   - description: Başka bir kullanıcının rezervasyonunu iptal etme işlemini test eder.
   - beklenen sonuc: "Bu rezervasyon size ait değil." hatası döner.

#### Feature Tests

Feature testlerinin çalıştırılması:
```bash
php artisan test --filter ReservationRaceConditionTest
```

##### Reservation Race Condition Test

Bu test, eşzamanlı rezervasyon durumunda sistemin doğru çalışıp çalışmadığını kontrol eder. Aynı anda birden fazla kullanıcı aynı koltuğu rezerve etmeye çalıştığında, sadece birinin başarılı olması ve diğerlerinin reddedilmesi beklenir.

**Test Senaryosu:**

1. **Kullanıcı Hazırlığı:**
   - 5 kullanıcı sisteme kayıt olur ve giriş yapar
   - Her kullanıcı için JWT token alınır

2. **Event Oluşturma:**
   - 25 Kasım 2025, 21:00-23:00 saatleri arasında bir konser etkinliği oluşturulur
   - Etkinlik kapasitesi 2 koltuk olarak ayarlanır
   - Event oluşturulduğunda otomatik olarak 2 adet seat oluşturulur

3. **İlk Bilet Satın Alma:**
   - İlk kullanıcı (User 1) bir koltuk için rezervasyon yapar
   - Rezervasyonu satın alır (ticket oluşturulur)
   - Koltuk durumu "sold" olarak güncellenir
   - Kalan kapasite 1'e düşer (2 - 1 = 1)

4. **Eşzamanlı Rezervasyon Testi (Race Condition):**
   - Kalan 4 kullanıcı (User 2, 3, 4, 5) aynı anda kalan tek koltuk için rezervasyon yapmaya çalışır
   - 4 istek eşzamanlı olarak gönderilir

**Beklenen Sonuçlar:**

1. **Rezervasyon Sonuçları:**
   - Sadece 1 rezervasyon başarılı olur (201 status code)
   - 3 rezervasyon başarısız olur (hata mesajı döner)

2. **Veritabanı Durumu:**
   - Veritabanında sadece 1 aktif (pending) rezervasyon bulunur
   - Toplam 1 ticket satılmış durumda olur
   - Kalan koltuk sayısı 0 olur (2 - 1 sold - 1 reserved = 0)

3. **Sistem Tutarlılığı:**
   - Aynı koltuk için birden fazla rezervasyon oluşturulmaz
   - Unique constraint sayesinde veritabanı seviyesinde koruma sağlanır
   - Sistem veri tutarlılığını korur

**Test Amacı:**

Bu test, sistemin eşzamanlılık (concurrency) durumlarında doğru çalıştığını doğrular. Unique constraint ve transaction mekanizması sayesinde, aynı anda gelen isteklerde bile sadece bir rezervasyon başarılı olur ve veri tutarlılığı korunur.


### Complete Folder Structure

```
|--
   | real-time-ticket-booking-api/
   |-- app/
   |   |-- Console/
   |   |-- Http/
   |   |     |-- Controllers/
   |   |     |-- Requests/
   |   |     |-- Middleware/
   |   |-- Jobs/
   |   |-- Models/
   |   |-- Providers/
   |   |-- Repositories/
   |   |-- Services/
   |-- bootstrap/
   |-- config/
   |-- database/
   |   |-- factories/
   |   |-- migrations/
   |   |-- seeders/
   |   |-- database.sqlite
   |-- public/
   |-- resources/
   |-- routes/
   |-- tests/
   |-- vendor/
   |-- .env
   |-- .env.example
   |-- .gitignore
   |-- composer.json
   |-- composer.lock
   |-- phpunit.xml


```

### Questions

For any questions or support, please contact: **cemlevent54@gmail.com**