<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

/**
 * CleanupExpiredReservationsCommand
 * 
 * Artisan command to clean up expired reservations.
 * Can be run directly without a queue worker.
 */
class CleanupExpiredReservationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:cleanup-expired {--limit=100 : Maximum number of reservations to process}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cleans up expired reservations';

    /**
     * Execute the console command.
     */
    public function handle(ReservationService $reservationService): int
    {
        $limit = (int) $this->option('limit');

        $this->info("🔄 Cleaning up expired reservations... (Limit: {$limit})");

        $count = $reservationService->cleanupExpiredReservations($limit);

        if ($count > 0) {
            $this->info("✅ {$count} expired reservation(s) cleaned up.");
        } else {
            $this->info("ℹ️ No expired reservations found to clean up.");
        }

        return Command::SUCCESS;
    }
}

