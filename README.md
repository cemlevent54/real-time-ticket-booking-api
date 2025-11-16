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

This project is a REST API that enables real-time ticket booking for events or transportation systems. The goal is to solve concurrency problems that arise when multiple users try to make reservations for the same ticket simultaneously. Built using the Laravel framework, this API has a modular, testable, and scalable structure. Users can seamlessly perform ticket selection and payment operations, while the system prevents the same ticket from being reserved by multiple people.

### Problem Definition

In traditional ticket booking systems, inconsistencies can occur when multiple users try to make reservations for the same ticket simultaneously. For example, when two users start the payment process for the same ticket, the system may allow the same ticket to be sold twice. Such situations lead to both customer dissatisfaction and financial losses.

The main problems this project aims to solve are:

1. **Conflicting reservation requests:** Safe management of reservation requests made simultaneously for the same ticket.

2. **Data Consistency:** Ticket status should always be accurate and up-to-date; a sold ticket should not be offered for sale again.

3. **Speed and performance:** The system should work smoothly even in high-traffic situations, and users should not be kept waiting.


### Problem Analysis

1. **Ticket Selection:** Users view tickets and select one. At this stage, the system checks whether the ticket is available.

2. **Reservation Initiation:** When a user makes a reservation request, if the seat is available, the system creates a temporary reservation. This reservation is reserved for the user for a certain period, and the user must complete the payment process within this time.

3. **Reservation Confirmation:** If the user completes the payment process within the specified time, the reservation is confirmed and a ticket is created. In this case, the seat is marked as sold and cannot be reserved by another user.

4. **Concurrent Requests:** Multiple users may make reservation requests for the same ticket at the same time. In this case, the system should accept only one user's reservation and reject other requests. Otherwise, the same ticket could be sold to multiple people.

5. **Expired Reservations:** If the user does not complete the payment process within the specified time, the temporary reservation is cancelled and the seat becomes available again. This process is performed automatically by the system.


### Problem Solution Approach

This project is designed to solve concurrency problems in real-time ticket booking. Maintaining data consistency when users try to reserve the same seat simultaneously is a critical point. In this project, the solution is provided together through architectural structure, business logic, and database design.

1. **Layered Architecture**
The project adopts a layered architecture approach. This increases code readability and testability. The responsibilities of each layer are clearly separated:
   - **Controller Layer:** Receives HTTP requests and performs validation. Instead of writing business logic directly here, it redirects to the Service layer. Thus, the Controller only functions as an API endpoint.
   - **Service Layer:** This is the center of business logic. All operations such as reservation creation, purchase, cancellation, and expired reservation cleanup are managed here. This layer makes operations atomic (indivisible) by placing them in transactions and guarantees data consistency.
   - **Repository Layer:** All database-related operations are performed in this layer. Repositories are designed based on interfaces, making it easy to switch to different data sources or test environments. It also keeps the Service layer clean by abstracting database queries.
   - **Model Layer:** Eloquent models representing database tables are located here. Database operations are managed with simple methods thanks to ORM.

2. **Design Principles**
   - **SOLID Principles:** The code is written according to principles such as Single Responsibility Principle (SRP) and Dependency Inversion Principle (DIP). Each class has a single responsibility and dependencies are managed through interfaces. This makes the system both extensible and testable.
   - **Dependency Injection:** All service and repository dependencies are injected via constructor. This allows the use of mock objects in tests and makes services more flexible.
   - **Interface-Based Design:** Since repositories are defined through interfaces, different database or storage solutions can be easily integrated.
   
3. **Concurrency Solution**
The most critical point of the project is concurrent reservation situations:
    1. **Unique Constraint Usage**
       - A unique constraint is defined in the database for each seat (event_id + seat_id).
       - When multiple users try to reserve the same seat at the same time, the database returns a duplicate entry error.
       - This provides atomic and safe control at the database level without using pessimistic or optimistic locking.
    2. **Transaction Usage**
       - Reservation and purchase operations are placed in transactions.
       - If an error occurs during the operation, all changes are rolled back and data consistency is maintained.
    3. **Management of Critical Steps**
       - Checking if seat is available
       - Cleaning expired reservations
       - Creating reservation
       - Updating seat status
    These steps are performed within a transaction, so even if two operations conflict at the same time, the DB constraint comes into play and only one operation succeeds.
    4. **Logging and Transaction Log**
       - Detailed logs are kept for each operation (reservation_request, reservation_created, reservation_failed, purchase_success, etc.).
       - This both facilitates debugging and allows monitoring of system behaviors.

4. **Why Not Pessimistic or Optimistic Lock?**

- Unique constraint already provides sufficient security in most concurrency scenarios.
- Pessimistic lock reduces performance and increases deadlock risk.
- Optimistic lock requires version control and extra code complexity.
- For this system, seat conflicts rarely occur, so the DB constraint + transaction combination is the simplest and most effective solution.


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
Purpose of use: Stores the purchasable ticket record for each seat in an event. When a reservation or purchase occurs, the ticket's status and related reservation information are managed in this table.
Attributes: id, event_id, seat_id, reservation_id, price, created_at, updated_at, deleted_at
Foreign Keys: event_id -> events(id), seat_id -> seats(id), reservation_id -> reservations(id) [nullable]

- Reservations table:
Purpose of use: Stores reservations where users temporarily reserve seats. Expiration of reservations, purchase stage, and conflict control are performed through this table.
Attributes: id, event_id, seat_id, user_id, expires_at, status, created_at, updated_at, deleted_at
Foreign Keys: event_id -> events(id), seat_id -> seats(id), user_id -> users(id)
Unique Constraints: (event_id, seat_id) - A seat for an event can only be reserved once

- Seats table:
Purpose of use: Stores the physical layout and status information of all seats in an event. Enables seat-based management of reservation and ticket operations.
Attributes: id, event_id, seat_number, row, column, status, created_at, updated_at, deleted_at
Foreign Keys: event_id -> events(id)

- Events table:
Purpose of use: Stores basic information of all events in the system. Seats, tickets, and reservations are associated through these events.
Attributes: id, name, date, start_time, end_time, total_seats, created_at, updated_at, deleted_at
Foreign Keys: -

- Transaction Logs table:
Purpose of use: Keeps records of all critical operations in reservation, purchase, and error processes. Used to analyze concurrency issues, track errors, and examine system behavior.
Attributes: id, type, message, metadata, created_at, updated_at
Foreign Keys: -

### API Documentation

#### Authentication Endpoints

BASE URL: http://127.0.0.1:8000

- POST /api/auth/register
   
   - description: Creates a new user registration.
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
     "message": "Registration successful.",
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

   - description: Performs user login and returns JWT token.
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
     "message": "Login successful.",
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

   - description: Performs user logout. 
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/auth/logout \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Logout successful. Please delete the token on the client side."
   }
   ```
#### Event Endpoints

- GET /api/events

   - description: Retrieves all events as a paginated list. The number of records per page can be determined with the per_page query parameter.
   - curl request example:
   ```bash
   curl -X GET http://127.0.0.1:8000/api/events?per_page=15 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Events retrieved successfully.",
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

   - description: Creates a new event and automatically creates seats equal to the specified total_seats number.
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
     "message": "Event created successfully.",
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

   - description: Retrieves details of a specific event. Also includes information about seats, reservations, and tickets related to the event.
   - curl request example:
   ```bash
   curl -X GET http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Event retrieved successfully.",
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

   - description: Updates event information. Since all fields are optional (sometimes), only the sent fields are updated.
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
     "message": "Event updated successfully.",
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

   - description: Deletes the event using soft delete. Related seats, reservations, and tickets data are preserved.
   - curl request example:
   ```bash
   curl -X DELETE http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Event deleted successfully."
   }
   ```

#### Seat Endpoints

- GET /api/events/{id}/seats

   - description: Lists seats belonging to the event. Filtering can be done with status (available, reserved, sold) and limit query parameters.
   - curl request example:
   ```bash
   curl -X GET "http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081/seats?status=available&limit=100" \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Seats retrieved successfully.",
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

   - description: Creates seats for an existing event. Seats are created equal to the event's total_seats value. If seats already exist for the event, an error is returned.
   - curl request example:
   ```bash
   curl -X POST http://127.0.0.1:8000/api/events/019a897b-9ac4-7104-94ac-2513703c1081/seats \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Seats created successfully.",
     "data": {
       "created_seats": 100
     }
   }
   ```

#### Reservation Endpoints

- POST /api/reservations
   
   - description: Creates a reservation with a 5-minute duration using the related event and seat information. 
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
     "message": "Reservation created successfully.",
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
   
   - description: Purchases the reservation and creates a ticket. Reservation status is updated to confirmed and seat status becomes sold.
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
     "message": "Reservation purchased successfully.",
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

   - description: Calculates and returns the remaining ticket count for the event. Includes total_seats, reserved, sold, and available information.
   - curl request example:
   ```bash
   curl -X GET http://127.0.0.1:8000/api/reservations/events/019a897b-9ac4-7104-94ac-2513703c1081/available \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Remaining ticket count retrieved successfully.",
     "data": {
       "total_seats": 100,
       "reserved": 20,
       "sold": 30,
       "available": 50
     }
   }
   ```

- DELETE /api/reservations/{id}

   - description: Cancels the reservation. Only the reservation owner (user_id) can cancel their own reservation. Reservation status becomes cancelled and seat returns to available status.
   - curl request example:
   ```bash
   curl -X DELETE http://127.0.0.1:8000/api/reservations/019a897b-9ac4-7104-94ac-2513703c1084 \
   -H "Authorization: Bearer {token}"
   ```

   - response example:
   ```bash
   {
     "success": true,
     "message": "Reservation cancelled successfully."
   }
   ```

#### Cleanup Job

**CleanupExpiredReservations Job**

A background job that automatically cleans up expired reservations. If users do not make payment within a certain period (5 minutes) after making a reservation, the reservation expires and the seat should become available again. This job finds expired reservations, deletes them, and makes the related seats available again.

**Working Mechanism:**
- The system searches for expired reservations that have not yet been paid (in pending status)
- For each found reservation:
  - The reservation is deleted
  - If the related seat's status is ***reserved***, it is updated to ***available***, so the seat becomes reservable again

**Running the Job:**

To run manually:
```bash
php artisan reservations:cleanup-expired --limit=100
```

The job is automatically run every minute by the Laravel scheduler. To run the scheduler continuously:
```bash
php artisan schedule:work
```

This command runs in the background and keeps the scheduler active until you stop it. It checks and runs scheduled jobs every minute.

### Testing Documentation

Running tests:
```bash
php artisan test
```

#### Unit Tests

Running a specific test file:
```bash
php artisan test --filter EventServiceTest
```

Running a specific test method:
```bash
php artisan test --filter test_get_all_success
```

##### Event Service Tests

Running Event Service tests:
```bash
php artisan test --filter EventServiceTest
```

Event Service Tests:

- test_get_all_success
   - description: Tests retrieving all events as a paginated list.
   - expected result: Event list is returned successfully.

- test_find_by_id_success
   - description: Tests finding an event by ID (successful scenario).
   - expected result: Event is found and information is returned correctly.

- test_find_by_id_not_found
   - description: Tests that an error is thrown when searching with a non-existent event ID.
   - expected result: "Event not found." error is returned.

- test_create_success
   - description: Tests creating a new event. Checks that seats are automatically created after the event is created.
   - expected result: Event is created successfully and 100 seats are created.

- test_create_invalid_time_range
   - description: Tests creating an event where start time is after end time.
   - expected result: "Start time must be before end time." error is returned.

- test_create_equal_start_end_time
   - description: Tests creating an event where start time equals end time.
   - expected result: "Start time must be before end time." error is returned.

- test_update_success
   - description: Tests updating an event (successful scenario).
   - expected result: Event is updated successfully.

- test_update_event_not_found
   - description: Tests updating a non-existent event.
   - expected result: "Event not found." error is returned.

- test_update_invalid_time_range
   - description: Tests updating an event with an invalid time range.
   - expected result: "Start time must be before end time." error is returned.

- test_create_seats_for_event_success
   - description: Tests creating seats for an existing event (successful scenario).
   - expected result: 100 seats are created successfully.

- test_create_seats_for_event_not_found
   - description: Tests creating seats for a non-existent event.
   - expected result: "Event not found." error is returned.

- test_create_seats_for_event_already_exists
   - description: Tests creating seats again for an event that already has seats.
   - expected result: "Seats have already been created for this event." error is returned.

- test_delete_success
   - description: Tests deleting an event (successful scenario).
   - expected result: Event is deleted successfully.

- test_delete_event_not_found
   - description: Tests deleting a non-existent event.
   - expected result: "Event not found." error is returned.

##### Reservation Service Tests

Running Reservation Service tests:
```bash
php artisan test --filter ReservationServiceTest
```

Reservation Service Tests:

- test_create_reservation_success
   - description: Tests successful reservation creation. Tests the scenario where event and seat exist, and seat is available.
   - expected result: Reservation is created successfully and seat status is updated to "reserved".

- test_create_reservation_seat_not_available
   - description: Tests creating a reservation for a seat that is not available.
   - expected result: "This seat is not available." error is returned.

- test_create_reservation_active_reservation_exists
   - description: Tests creating a new reservation for a seat that already has an active reservation.
   - expected result: "This seat is already reserved." error is returned.

- test_create_reservation_cleans_expired_reservation
   - description: Tests creating a new reservation for a seat with an expired reservation. Expired reservation is cleaned and a new reservation is created.
   - expected result: New reservation is created successfully.

- test_create_reservation_event_not_found
   - description: Tests creating a reservation for a non-existent event.
   - expected result: "Event not found." error is returned.

- test_purchase_reservation_success
   - description: Tests purchasing a reservation (successful scenario). Ticket is created, reservation status becomes confirmed and seat status becomes sold.
   - expected result: Reservation is purchased, ticket is created and reservation status becomes confirmed.

- test_purchase_reservation_expired
   - description: Tests purchasing an expired reservation.
   - expected result: "Reservation has expired." error is returned.

- test_purchase_reservation_invalid_status
   - description: Tests purchasing an already purchased (confirmed) reservation again.
   - expected result: "This reservation cannot be purchased." error is returned.

- test_get_available_seats_count
   - description: Tests calculating the remaining ticket count for an event. Calculates total seats, reserved, sold, and available values.
   - expected result: Correct ticket counts are returned (total: 100, reserved: 20, sold: 30, available: 50).

- test_cancel_reservation_success
   - description: Tests cancelling a reservation (successful scenario). Reservation owner cancels their own reservation.
   - expected result: Reservation is cancelled and seat status is updated to "available".

- test_cancel_reservation_unauthorized
   - description: Tests cancelling another user's reservation.
   - expected result: "This reservation does not belong to you." error is returned.

#### Feature Tests

Running feature tests:
```bash
php artisan test --filter ReservationRaceConditionTest
```

##### Reservation Race Condition Test

This test checks whether the system works correctly in concurrent reservation situations. When multiple users try to reserve the same seat at the same time, only one should succeed and others should be rejected.

**Test Scenario:**

1. **User Preparation:**
   - 5 users register and log in to the system
   - JWT token is obtained for each user

2. **Event Creation:**
   - A concert event is created for November 25, 2025, between 21:00-23:00
   - Event capacity is set to 2 seats
   - When the event is created, 2 seats are automatically created

3. **First Ticket Purchase:**
   - First user (User 1) makes a reservation for a seat
   - Purchases the reservation (ticket is created)
   - Seat status is updated to "sold"
   - Remaining capacity drops to 1 (2 - 1 = 1)

4. **Concurrent Reservation Test (Race Condition):**
   - Remaining 4 users (User 2, 3, 4, 5) try to make reservations for the remaining single seat at the same time
   - 4 requests are sent simultaneously

**Expected Results:**

1. **Reservation Results:**
   - Only 1 reservation succeeds (201 status code)
   - 3 reservations fail (error message returned)

2. **Database State:**
   - Only 1 active (pending) reservation is found in the database
   - Total of 1 ticket is sold
   - Remaining seat count becomes 0 (2 - 1 sold - 1 reserved = 0)

3. **System Consistency:**
   - Multiple reservations are not created for the same seat
   - Database-level protection is provided through unique constraint
   - System maintains data consistency

**Test Purpose:**

This test verifies that the system works correctly in concurrency situations. Thanks to unique constraint and transaction mechanism, even in simultaneous requests, only one reservation succeeds and data consistency is maintained.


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