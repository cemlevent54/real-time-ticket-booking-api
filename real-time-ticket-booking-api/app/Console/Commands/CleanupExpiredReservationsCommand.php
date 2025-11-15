<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

/**
 * CleanupExpiredReservationsCommand
 * 
 * Süresi dolmuş rezervasyonları temizlemek için artisan command.
 * Queue worker olmadan direkt çalıştırılabilir.
 */
class CleanupExpiredReservationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:cleanup-expired {--limit=100 : İşlenecek maksimum rezervasyon sayısı}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Süresi dolmuş rezervasyonları temizler';

    /**
     * Execute the console command.
     */
    public function handle(ReservationService $reservationService): int
    {
        $limit = (int) $this->option('limit');

        $this->info("🔄 Süresi dolmuş rezervasyonlar temizleniyor... (Limit: {$limit})");

        $count = $reservationService->cleanupExpiredReservations($limit);

        if ($count > 0) {
            $this->info("✅ {$count} adet süresi dolmuş rezervasyon temizlendi.");
        } else {
            $this->info("ℹ️ Temizlenecek süresi dolmuş rezervasyon bulunamadı.");
        }

        return Command::SUCCESS;
    }
}

