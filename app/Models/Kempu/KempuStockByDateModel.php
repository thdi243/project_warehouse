<?php

namespace App\Models\Kempu;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KempuStockByDateModel extends Model
{
    use HasFactory;

    protected $table = 'kempu_stock_by_date';

    protected $fillable = [
        'tanggal',
        'snapshot_at',
        'qty_wpm',
        'qty_prd',
        'qty_wfg',
        'qty_pas',
        'qty_qc_pm',
        'qty_qc_proses',
        'qty_eng',
        'qty_scrap',
        'in_transit_to_wpm',
        'in_transit_to_prd',
        'in_transit_to_wfg',
        'in_transit_to_pas',
        'total_in_transit',
        'total_active',
        'total_all',
        'source',
    ];

    protected $casts = [
        'tanggal'           => 'date:Y-m-d',
        'snapshot_at'       => 'datetime',
        'qty_wpm'           => 'integer',
        'qty_prd'           => 'integer',
        'qty_wfg'           => 'integer',
        'qty_pas'           => 'integer',
        'qty_qc_pm'         => 'integer',
        'qty_qc_proses'     => 'integer',
        'qty_eng'           => 'integer',
        'qty_scrap'         => 'integer',
        'in_transit_to_wpm' => 'integer',
        'in_transit_to_prd' => 'integer',
        'in_transit_to_wfg' => 'integer',
        'in_transit_to_pas' => 'integer',
        'total_in_transit'  => 'integer',
        'total_active'      => 'integer',
        'total_all'         => 'integer',
    ];

    /**
     * Tentukan area stok efektif untuk satu unit kempu.
     * Jika berstatus In Transit / Transfer Out, dihitung sebagai stok sementara area tujuan.
     */
    public static function resolveEffectiveArea(?string $location, ?string $status, ?string $masterStatus = null): array
    {
        $loc = strtoupper(trim($location ?? ''));
        $st = strtoupper(trim($status ?? ''));
        $mSt = strtolower(trim($masterStatus ?? ''));

        // 1. Scrap / Nonaktif terlebih dahulu
        if (
            in_array($mSt, ['scrap', 'damaged', 'nonaktif'], true)
            || $st === MasterKempuModel::STATUS_SCRAPPED
            || $loc === MasterKempuModel::LOC_SCRAP
        ) {
            return ['area' => 'scrap', 'is_in_transit' => false];
        }

        // 2. Cek In Transit -> atribusikan ke area tujuan masing-masing
        $isTransitLoc = ($loc === MasterKempuModel::LOC_IN_TRANSIT);
        $isTransitStatus = str_contains($st, 'IN_TRANSIT') || str_contains($st, 'TRANSFER_OUT');

        if ($isTransitLoc || $isTransitStatus) {
            // Tujuan PRD (Produksi)
            if (
                in_array($st, [
                    MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD,
                    MasterKempuModel::STATUS_IN_TRANSIT_PROD,
                    'IN_TRANSIT_PRODUKSI',
                    'IN_TRANSIT_PROD',
                ], true)
                || str_contains($st, 'TO_PROD')
                || str_contains($st, 'TO_PRD')
            ) {
                return ['area' => 'prd', 'is_in_transit' => true];
            }

            // Tujuan WFG
            if (
                in_array($st, [
                    MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG,
                    MasterKempuModel::STATUS_IN_TRANSIT_WFG,
                    'IN_TRANSIT_WFG',
                ], true)
                || str_contains($st, 'TO_WFG')
            ) {
                return ['area' => 'wfg', 'is_in_transit' => true];
            }

            // Tujuan PAS (Warehouse PT PAS)
            if (
                in_array($st, [
                    MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS,
                    MasterKempuModel::STATUS_IN_TRANSIT_PAS,
                    'IN_TRANSIT_PAS',
                ], true)
                || str_contains($st, 'TO_PAS')
            ) {
                return ['area' => 'pas', 'is_in_transit' => true];
            }

            // Tujuan WPM / BAS
            if (
                in_array($st, [
                    MasterKempuModel::STATUS_PAS_TRANSFER_OUT_BAS,
                    MasterKempuModel::STATUS_IN_TRANSIT_WPM,
                    'IN_TRANSIT_WPM',
                    'IN_TRANSIT_BAS',
                ], true)
                || str_contains($st, 'TO_BAS')
                || str_contains($st, 'TO_WPM')
            ) {
                return ['area' => 'wpm', 'is_in_transit' => true];
            }

            // Fallback jika lokasi IN_TRANSIT tapi status tidak dikenal
            if ($isTransitLoc) {
                return ['area' => 'wpm', 'is_in_transit' => true];
            }
        }

        // 3. Pemetaan lokasi langsung
        $area = match ($loc) {
            MasterKempuModel::LOC_WPM                       => 'wpm',
            MasterKempuModel::LOC_PRODUKSI, 'PRD'           => 'prd',
            MasterKempuModel::LOC_WFG                       => 'wfg',
            MasterKempuModel::LOC_PAS, 'PAS'                => 'pas',
            MasterKempuModel::LOC_QC_PM                     => 'qc_pm',
            MasterKempuModel::LOC_QC_PROSES                 => 'qc_proses',
            MasterKempuModel::LOC_ENG, 'ENG'                => 'eng',
            default                                         => 'wpm',
        };

        return ['area' => $area, 'is_in_transit' => false];
    }

    /**
     * Hitung snapshot stok kempu live saat ini per area (In Transit masuk ke area tujuan).
     */
    public static function computeLiveSnapshot(): array
    {
        $counts = [
            'qty_wpm'           => 0,
            'qty_prd'           => 0,
            'qty_wfg'           => 0,
            'qty_pas'           => 0,
            'qty_qc_pm'         => 0,
            'qty_qc_proses'     => 0,
            'qty_eng'           => 0,
            'qty_scrap'         => 0,
            'in_transit_to_wpm' => 0,
            'in_transit_to_prd' => 0,
            'in_transit_to_wfg' => 0,
            'in_transit_to_pas' => 0,
            'total_in_transit'  => 0,
        ];

        $kempus = MasterKempuModel::with('main:id,kempu_master_id,current_location,current_status')
            ->get(['id', 'id_kempu', 'status']);

        foreach ($kempus as $kempu) {
            $resolved = self::resolveEffectiveArea(
                $kempu->main?->current_location,
                $kempu->main?->current_status,
                $kempu->status
            );

            $area = $resolved['area'];
            $isTransit = $resolved['is_in_transit'];

            $qtyKey = "qty_{$area}";
            if (array_key_exists($qtyKey, $counts)) {
                $counts[$qtyKey]++;
            }

            if ($isTransit && in_array($area, ['wpm', 'prd', 'wfg', 'pas'], true)) {
                $counts["in_transit_to_{$area}"]++;
                $counts['total_in_transit']++;
            }
        }

        $totalActive = $counts['qty_wpm']
            + $counts['qty_prd']
            + $counts['qty_wfg']
            + $counts['qty_pas']
            + $counts['qty_qc_pm']
            + $counts['qty_qc_proses']
            + $counts['qty_eng'];

        $counts['total_active'] = $totalActive;
        $counts['total_all'] = $totalActive + $counts['qty_scrap'];
        $counts['computed_at'] = Carbon::now()->toDateTimeString();

        return $counts;
    }

    /**
     * Ambil snapshot live saat ini dan simpan/perbarui ke tabel kempu_stock_by_date.
     */
    public static function captureSnapshot(?string $date = null, string $source = 'scheduler'): self
    {
        $tanggal = $date ? Carbon::parse($date)->toDateString() : Carbon::today()->toDateString();
        $now = Carbon::now();
        $snapshot = self::computeLiveSnapshot();
        unset($snapshot['computed_at']);

        return self::updateOrCreate(
            ['tanggal' => $tanggal],
            array_merge($snapshot, [
                'snapshot_at' => $now,
                'source'      => $source,
            ])
        );
    }
}
