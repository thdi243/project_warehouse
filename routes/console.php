<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\Wsp\purchase_requesition\WspStockReservations;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    // Release unsubmitted bookings (expired after 15 mins)
    WspStockReservations::where('status', 'booked')
        ->where('expired_at', '<=', now())
        ->update([
            'status' => 'cancelled'
        ]);

    // Release confirmed reservations after 24 hours
    WspStockReservations::where('status', 'confirmed')
        ->where('type', 'reservation')
        ->where('confirmed_at', '<=', now()->subHours(24))
        ->update([
            'status' => 'released'
        ]);
})->everyMinute();

// Update stock status dari QI ke UNREST setelah 14 hari incoming date
// Schedule::command('stock:update-status-qi-to-unrest')->dailyAt('00:00');

// Snapshot stock per tanggal untuk semua barang WRM setiap hari pukul 23:59:59
Schedule::command('wrm:sync-stock-by-date')->dailyAt('23:59');

// Auto update status kempu dari WFG_TRANSFER_OUT_TO_PAS ke PAS_TRANSFER_IN_FROM_BAS setelah +2 jam sejak scan Transfer Out to PAS di WFG
Schedule::command('kempu:auto-transfer-in-pas')->everyTenMinutes()->withoutOverlapping();

// Auto kembalikan status kempu PROD_CUCI_KEMPU yang kadaluarsa (> H+3) ke QC_PRE_CUCI_PENDING
Schedule::command('kempu:expire-cuci-kempu')->hourly();

// Snapshot stock kempu by date per area setiap hari pukul 00:00 WIB (In Transit masuk ke area tujuan)
Schedule::command('kempu:sync-stock-by-date')->dailyAt('00:00')->withoutOverlapping();

// Monitoring SLA Kendaraan: Overdue proses bongkar/muat > 2 jam
// Berjalan setiap 5 menit pada jam operasional shift (07:00 - 23:59), jeda pada jam 00:00 - 06:59
Schedule::call(function () {
    app(\App\Http\Controllers\Vehicle\VehicleTrackingController::class)->checkOverdueVehicles();
})->name('vehicle-monitor-sla')
    ->everyFiveMinutes()
    ->between('07:00', '23:59')
    ->withoutOverlapping();

// Daily Report SLA Kendaraan: Truck Duration > 7.5 jam ke Dept Head Warehouse
// Berjalan setiap hari pukul 07:00 pagi (merekap hari sebelumnya & truk yang masih open)
Schedule::call(function () {
    app(\App\Http\Controllers\Vehicle\VehicleTrackingController::class)->sendDailyOverdueDurationReport();
})->name('vehicle-daily-overdue-duration-report')
    ->dailyAt('07:00')
    ->withoutOverlapping();

// Auto Sync Antrian Kendaraan Harian (Cut-off pukul 07:30 WIB)
// Mengurutkan ulang seluruh antrian aktif secara ASC mulai #01 (Slipsheet, Curah, Bongkaran WFG & SMU, QC, WRM, WPM)
Schedule::call(function () {
    app(\App\Http\Controllers\Vehicle\VehicleTrackingController::class)->syncScheduledDailyQueues();
})->name('vehicle-daily-sync-queues')
    ->dailyAt('07:30')
    ->withoutOverlapping();

// Command manual untuk menjalankan atau test Daily Report Truck Duration > 7.5 jam
Artisan::command('vehicle:report-duration {--date= : Tanggal periode evaluasi (format: YYYY-MM-DD, default: kemarin)}', function () {
    $date = $this->option('date');
    $this->info("Menjalankan Daily Report Truck Duration (>7.5 jam) untuk tanggal: " . ($date ?: 'kemarin'));
    $result = app(\App\Http\Controllers\Vehicle\VehicleTrackingController::class)->sendDailyOverdueDurationReport($date);
    $this->info("Hasil: " . json_encode($result, JSON_PRETTY_PRINT));
})->purpose('Kirim Daily Report Truck Duration > 7.5 jam ke Dept Head Warehouse');

// Command manual untuk menjalankan atau test pengecekan Overdue Loading (>2 jam, exclude istirahat 12:00-13:00 & 18:00-19:00 WIB)
Artisan::command('vehicle:check-overdue', function () {
    $this->info("Menjalankan pengecekan Overdue Loading Kendaraan (>2 jam, exclude istirahat 12:00-13:00 & 18:00-19:00 WIB)...");
    $result = app(\App\Http\Controllers\Vehicle\VehicleTrackingController::class)->checkOverdueVehicles();
    $this->info("Hasil: " . json_encode($result, JSON_PRETTY_PRINT));
})->purpose('Cek dan kirim alert WhatsApp Overdue Loading > 2 jam (exclude jam istirahat)');

// Command manual untuk menjalankan atau test Auto Sync Antrian Harian (Cut-off 07:30 WIB)
Artisan::command('vehicle:sync-daily-queues', function () {
    $this->info('Menjalankan Auto Sync Antrian Kendaraan Harian (ASC mulai #01 untuk semua area)...');
    $result = app(\App\Http\Controllers\Vehicle\VehicleTrackingController::class)->syncScheduledDailyQueues();
    $this->info('Hasil: ' . json_encode($result, JSON_PRETTY_PRINT));
})->purpose('Sync ulang urutan antrian kendaraan aktif secara ASC mulai #01 (Slipsheet, Curah, Bongkaran WFG & SMU, QC, WRM, WPM)');
