<?php

namespace App\Console\Commands;

use App\Models\Kempu\KempuStockByDateModel;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncKempuStockByDate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kempu:sync-stock-by-date
                            {--date= : Tanggal snapshot YYYY-MM-DD (default hari ini)}
                            {--source=scheduler : Sumber snapshot (scheduler/manual)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Snapshot stok kempu harian (cut-off 00:00 WIB) per area dengan atribusi In Transit ke area tujuan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dateInput = $this->option('date');
        $source = (string) ($this->option('source') ?: 'scheduler');
        $tanggal = $dateInput ? Carbon::parse($dateInput)->toDateString() : Carbon::today()->toDateString();

        $this->info("=== Kempu Stock by Date Snapshot ({$tanggal}) ===");

        try {
            $record = KempuStockByDateModel::captureSnapshot($tanggal, $source);

            Log::info("[KempuStockByDate] Snapshot {$tanggal} ({$source}) berhasil disimpan.", [
                'tanggal'          => $tanggal,
                'qty_wpm'          => $record->qty_wpm,
                'qty_prd'          => $record->qty_prd,
                'qty_wfg'          => $record->qty_wfg,
                'qty_pas'          => $record->qty_pas,
                'qty_qc_pm'        => $record->qty_qc_pm,
                'qty_qc_proses'    => $record->qty_qc_proses,
                'qty_eng'          => $record->qty_eng,
                'qty_scrap'        => $record->qty_scrap,
                'total_in_transit' => $record->total_in_transit,
                'total_active'     => $record->total_active,
                'total_all'        => $record->total_all,
            ]);

            $this->table(
                ['Area', 'Total Stok', 'Termasuk In Transit'],
                [
                    ['WPM (Packaging Material)', $record->qty_wpm, $record->in_transit_to_wpm],
                    ['PRD (Produksi)', $record->qty_prd, $record->in_transit_to_prd],
                    ['WFG (Finished Goods)', $record->qty_wfg, $record->in_transit_to_wfg],
                    ['PAS (Warehouse PT PAS)', $record->qty_pas, $record->in_transit_to_pas],
                    ['QC PM', $record->qty_qc_pm, 0],
                    ['QC Proses', $record->qty_qc_proses, 0],
                    ['Engineering Workshop', $record->qty_eng, 0],
                    ['Total Aktif', $record->total_active, $record->total_in_transit],
                    ['Scrap / Afkir', $record->qty_scrap, 0],
                    ['Total Semua Aset', $record->total_all, $record->total_in_transit],
                ]
            );

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            Log::error("[KempuStockByDate] Gagal snapshot {$tanggal}: " . $e->getMessage());
            $this->error('Gagal menyimpan snapshot Kempu Stock by Date: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
