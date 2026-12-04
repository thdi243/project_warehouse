<?php

namespace App\Console\Commands;

use App\Http\Controllers\Kempu\KempuProduksiController;
use App\Models\Kempu\MasterKempuModel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoExpireCuciKempu extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kempu:expire-cuci-kempu
                            {--dry-run : Menampilkan daftar kempu yang kadaluarsa (> H+3) tanpa mengubah database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto kembalikan status kempu PROD_CUCI_KEMPU yang kadaluarsa (> H+3) ke QC_PRE_CUCI_PENDING untuk cek ulang QC Pre Cuci tanpa menambah Reused';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info('=== Auto Expire Cuci Kempu (> H+3) -> QC_PRE_CUCI_PENDING ===');
        if ($isDryRun) {
            $this->warn('[DRY RUN MODE] Tidak ada perubahan yang akan disimpan ke database.');
        }

        $candidates = MasterKempuModel::with('main')
            ->where('status', '!=', 'nonaktif')
            ->whereHas('main', function ($q) {
                $q->whereIn('current_status', [
                    MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                    MasterKempuModel::STATUS_CUCI_KEMPU_COMPLETED,
                    'PROD_CUCI_KEMPU',
                    'CUCI_KEMPU_COMPLETED',
                    'Cuci Kempu Selesai',
                ]);
            })
            ->get();

        $expiredList = [];
        foreach ($candidates as $kempu) {
            $timing = KempuProduksiController::getCuciKempuTiming($kempu);
            if (($timing['status'] ?? '') === 'EXPIRED') {
                $expiredList[] = [
                    'kempu'  => $kempu,
                    'timing' => $timing,
                ];
            }
        }

        $total = count($expiredList);
        if ($total === 0) {
            $this->info('Tidak ada kempu PROD_CUCI_KEMPU yang kadaluarsa (> H+3) saat ini.');
            return Command::SUCCESS;
        }

        $this->line("Ditemukan {$total} kempu kadaluarsa (> H+3) untuk dikembalikan ke QC_PRE_CUCI_PENDING.");

        if ($isDryRun) {
            $rows = array_map(function ($entry) {
                $k = $entry['kempu'];
                $t = $entry['timing'];
                return [
                    'ID Kempu'    => $k->id_kempu,
                    'Status Asal' => $k->main?->current_status ?? '-',
                    'Reused'      => ($k->main?->reused_count ?? 0) . '/21x',
                    'Waktu Cuci'  => $t['cuci_date'] ?? '-',
                    'Usia Cuci'   => $t['h_label'] ?? '-',
                    'Status Baru' => MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                ];
            }, $expiredList);

            $this->table(['ID Kempu', 'Status Asal', 'Reused', 'Waktu Cuci', 'Usia Cuci', 'Status Baru'], $rows);
            return Command::SUCCESS;
        }

        $success = 0;
        $failed  = 0;

        foreach ($expiredList as $entry) {
            $kempu = $entry['kempu'];
            try {
                if (KempuProduksiController::syncExpiredCuciStatus($kempu, true)) {
                    $success++;
                    $this->line(" - [BERHASIL] Kempu {$kempu->id_kempu} dikembalikan ke " . MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING);
                }
            } catch (\Throwable $e) {
                $failed++;
                $this->error(" - [GAGAL] Kempu {$kempu->id_kempu}: " . $e->getMessage());
                Log::error("Kempu AutoExpireCuciKempu Error [{$kempu->id_kempu}]: " . $e->getMessage());
            }
        }

        $summary = "Auto expire cuci kempu (> H+3) selesai: {$success} berhasil, {$failed} gagal.";
        $this->info($summary);
        Log::info('Kempu AutoExpireCuciKempu: ' . $summary);

        return Command::SUCCESS;
    }
}
