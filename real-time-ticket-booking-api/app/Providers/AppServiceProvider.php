<?php

namespace App\Providers;

use App\Repositories\EventRepository;
use App\Repositories\EventRepositoryInterface;
use App\Repositories\ReservationRepository;
use App\Repositories\ReservationRepositoryInterface;
use App\Repositories\SeatRepository;
use App\Repositories\SeatRepositoryInterface;
use App\Repositories\TicketRepository;
use App\Repositories\TicketRepositoryInterface;
use App\Repositories\UserRepository;
use App\Repositories\UserRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     * 
     * SOLID - Dependency Inversion Principle (DIP):
     * Interface'leri somut implementasyonlara bağlar.
     * Bu sayede farklı repository implementasyonları kolayca değiştirilebilir.
     */
    public function register(): void
    {
        // User Repository Binding
        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class
        );

        // Event Repository Binding
        $this->app->bind(
            EventRepositoryInterface::class,
            EventRepository::class
        );

        // Reservation Repository Binding
        $this->app->bind(
            ReservationRepositoryInterface::class,
            ReservationRepository::class
        );

        // Seat Repository Binding
        $this->app->bind(
            SeatRepositoryInterface::class,
            SeatRepository::class
        );

        // Ticket Repository Binding
        $this->app->bind(
            TicketRepositoryInterface::class,
            TicketRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
