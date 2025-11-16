<?php

namespace App\Jobs;

use App\Services\ReservationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * CleanupExpiredReservations Job
 * 
 * Cleans up expired reservations.
 * Works with queue, triggered by cron job.
 */
class CleanupExpiredReservations implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private int $limit = 100
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(ReservationService $reservationService): void
    {
        Log::channel('stderr')->info("[CLEANUP JOB] Cleaning up expired reservations");

        $count = $reservationService->cleanupExpiredReservations($this->limit);

        Log::channel('stderr')->info("[CLEANUP JOB] Cleanup completed", [
            'cleaned_count' => $count,
        ]);
    }
}

