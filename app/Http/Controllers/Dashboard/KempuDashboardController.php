<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Kempu\KempuProduksiController;
use App\Http\Controllers\Kempu\KempuQcController;
use App\Models\Kempu\KempuCycleFillingModel;
use App\Models\Kempu\KempuMainModel;
use App\Models\Kempu\KempuStockByDateModel;
use App\Models\Kempu\KempuTrackingHistoryModel;
use App\Models\Kempu\MasterKempuModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KempuDashboardController extends Controller
{
    /**
     * Daftar lokasi standar untuk dropdown filter
     */
    private function getLocationOptions(): array
    {
        return [
            MasterKempuModel::LOC_WPM        => 'WPM (Packaging Material)',
            MasterKempuModel::LOC_QC_PM      => 'QC Packaging Material',
            MasterKempuModel::LOC_PRODUKSI   => 'Produksi',
            MasterKempuModel::LOC_QC_PROSES  => 'QC Proses',
            MasterKempuModel::LOC_WFG        => 'WFG (Finished Goods)',
            MasterKempuModel::LOC_PAS        => 'Warehouse PT PAS',
            MasterKempuModel::LOC_ENG        => 'Engineering Workshop',
            MasterKempuModel::LOC_IN_TRANSIT => 'Dalam Perjalanan (In Transit)',
            MasterKempuModel::LOC_SCRAP      => 'Scrap / Afkir',
        ];
    }

    /**
     * Render Halaman Dashboard Monitoring & Traceability Kempu (Stateless Full-API, Tanpa Login)
     */
    public function index()
    {
        $locations = $this->getLocationOptions();

        return view('dashboard.kempu_dashboard', compact('locations'));
    }

    /**
     * Helper: Terjemahkan kode current_status menjadi label ramah pengguna
     */
    private function formatStatusLabel(?string $status): string
    {
        if (empty($status)) {
            return '-';
        }

        $map = [
            MasterKempuModel::STATUS_REGISTERED               => 'Terdaftar (WPM)',
            MasterKempuModel::STATUS_GR_COMPLETED             => 'GR Selesai (WPM)',
            MasterKempuModel::STATUS_QC_PM_PENDING            => 'Menunggu QC PM',
            MasterKempuModel::STATUS_QC_PM_RELEASE            => 'QC PM Release',
            MasterKempuModel::STATUS_QC_PM_HOLD               => 'QC PM Hold',
            MasterKempuModel::STATUS_ENG_REPAIR               => 'Perbaikan Workshop ENG',
            MasterKempuModel::STATUS_ENG_SCRAP_PROD           => 'Scrap Produksi (ENG)',
            MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD    => 'Transit WPM → Produksi',
            MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS      => 'Diterima WPM dari PAS',
            MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM     => 'Diterima Produksi',
            MasterKempuModel::STATUS_PROD_CUCI_KEMPU          => 'Selesai Cuci Kempu',
            MasterKempuModel::STATUS_PROD_FILLING_DRAFT       => 'Draft Filling (Foto Belum Lengkap)',
            MasterKempuModel::STATUS_PROD_FILLING_KEMPU       => 'Selesai Filling',
            MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG    => 'Transit Produksi → WFG',
            MasterKempuModel::STATUS_PROD_REPRO_KEMPU         => 'Repro Kempu (Produksi)',
            MasterKempuModel::STATUS_PROD_TRANSFER_IN_WFG     => 'Retur WFG → Produksi',
            MasterKempuModel::STATUS_SCRAPPED                 => 'Scrap / Afkir',
            MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING      => 'Menunggu QC Pre-Cuci',
            MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE      => 'QC Pre-Cuci Release',
            MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD         => 'QC Pre-Cuci Hold',
            MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING => 'Menunggu QC After Filling',
            MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE => 'QC After Filling Release',
            MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD    => 'QC After Filling Hold',
            MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO   => 'QC After Filling Repro',
            MasterKempuModel::STATUS_QC_AFTER_FILLING_REJECT  => 'QC After Filling Reject',
            MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD     => 'Diterima Gudang WFG',
            MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS     => 'Transit WFG → PT PAS',
            MasterKempuModel::STATUS_WFG_REJECT_PROD          => 'Reject WFG (Kembali Produksi)',
            MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS       => 'Retur dari PT PAS (WFG)',
            MasterKempuModel::STATUS_PAS_TRANSFER_IN_BAS      => 'Diterima Whs PT PAS',
            MasterKempuModel::STATUS_PAS_TRANSFER_OUT_BAS     => 'Transit PT PAS → BAS',
        ];

        return $map[$status] ?? MasterKempuModel::formatStatusLabel($status);
    }

    /**
     * Helper: Ekstrak ringkasan 8 slot foto (4 Before + 4 After) dari KempuCycleFillingModel atau KempuMainModel
     */
    private function extractPhotoSummary($cycleOrMain, $fallbackMain = null): array
    {
        $before = [];
        $after = [];

        for ($i = 1; $i <= 4; $i++) {
            $bPath = $cycleOrMain?->{"foto_before_{$i}"}
                ?: $cycleOrMain?->{"foto_{$i}"}
                ?: $fallbackMain?->{"foto_before_{$i}"}
                ?: $fallbackMain?->{"foto_{$i}"};

            $aPath = $cycleOrMain?->{"foto_after_{$i}"}
                ?: $fallbackMain?->{"foto_after_{$i}"};

            $before["foto_before_{$i}"] = MasterKempuModel::resolvePhotoUrl($bPath);
            $after["foto_after_{$i}"]   = MasterKempuModel::resolvePhotoUrl($aPath);
        }

        $beforeCount = count(array_filter($before));
        $afterCount  = count(array_filter($after));
        $totalCount  = $beforeCount + $afterCount;

        $flatList = [];
        $idx = 1;
        foreach ($before as $key => $url) {
            if ($url) {
                $flatList[] = ['slot' => $key, 'label' => "Foto Before {$idx}", 'group' => 'before', 'url' => $url];
            }
            $idx++;
        }
        $idx = 1;
        foreach ($after as $key => $url) {
            if ($url) {
                $flatList[] = ['slot' => $key, 'label' => "Foto After {$idx}", 'group' => 'after', 'url' => $url];
            }
            $idx++;
        }

        return [
            'before'       => $before,
            'after'        => $after,
            'before_count' => $beforeCount,
            'after_count'  => $afterCount,
            'total_count'  => $totalCount,
            'is_complete'  => ($beforeCount === 4 && $afterCount === 4),
            'photos_list'  => $flatList,
            'thumbnails'   => array_slice($flatList, 0, 4),
        ];
    }

    /**
     * 1. Mengambil KPI Stat & Metrics Real-time (termasuk Foto Filling, Draft, QC Hold/Repro, Force Scan)
     */
    public function getKpi(Request $request)
    {
        try {
            $totalKempu = MasterKempuModel::count();

            $totalScrap = MasterKempuModel::whereHas('main', function ($q) {
                $q->where('current_status', MasterKempuModel::STATUS_SCRAPPED)
                    ->orWhere('current_location', MasterKempuModel::LOC_SCRAP);
            })->count();

            $totalActive = max(0, $totalKempu - $totalScrap);

            // Hitung Kempu Format Baru (10 digit) vs Lama
            $newFormatCount = MasterKempuModel::whereRaw("id_kempu REGEXP '^[0-9]{10}$'")->count();
            $oldFormatCount = max(0, $totalKempu - $newFormatCount);

            // Per Lokasi (exclude SCRAP untuk lokasi aktif agar tidak double count)
            $activeMain = KempuMainModel::where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED)
                ->whereHas('masterKempu');

            $locRaw = (clone $activeMain)
                ->select('current_location', DB::raw('COUNT(*) as total'))
                ->groupBy('current_location')
                ->pluck('total', 'current_location')
                ->toArray();

            $locCounts = [
                'wpm'        => (int) ($locRaw[MasterKempuModel::LOC_WPM] ?? 0),
                'qc_pm'      => (int) ($locRaw[MasterKempuModel::LOC_QC_PM] ?? 0),
                'produksi'   => (int) ($locRaw[MasterKempuModel::LOC_PRODUKSI] ?? 0),
                'qc_proses'  => (int) ($locRaw[MasterKempuModel::LOC_QC_PROSES] ?? 0),
                'wfg'        => (int) ($locRaw[MasterKempuModel::LOC_WFG] ?? 0),
                'pas'        => (int) ($locRaw[MasterKempuModel::LOC_PAS] ?? 0),
                'eng'        => (int) ($locRaw[MasterKempuModel::LOC_ENG] ?? 0),
                'in_transit' => (int) ($locRaw[MasterKempuModel::LOC_IN_TRANSIT] ?? 0),
                'scrap'      => $totalScrap,
            ];

            // Status Operasional Khusus (Draft Filling, QC Hold, Repro/Reject/Retur)
            $draftFillingCount = (clone $activeMain)
                ->where('current_status', MasterKempuModel::STATUS_PROD_FILLING_DRAFT)
                ->count();

            $qcHoldCount = (clone $activeMain)
                ->whereIn('current_status', [
                    MasterKempuModel::STATUS_QC_PM_HOLD,
                    MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                ])
                ->count();

            $qcIssueCount = (clone $activeMain)
                ->whereIn('current_status', [
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_REJECT,
                    MasterKempuModel::STATUS_PROD_REPRO_KEMPU,
                    MasterKempuModel::STATUS_WFG_REJECT_PROD,
                    MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
                ])
                ->count();

            // Statistik Dokumentasi Foto Filling (kempu_cycle_fillings)
            $today = Carbon::today();
            $fillingTotalCycles = KempuCycleFillingModel::count();
            $fillingDraftCycles = KempuCycleFillingModel::where('is_draft', true)->count();
            $fillingCompleteCycles = KempuCycleFillingModel::where(function ($q) {
                $q->where('is_draft', false)->orWhereNull('is_draft');
            })
                ->whereNotNull('foto_before_1')
                ->whereNotNull('foto_after_1')
                ->count();
            $fillingToday = KempuCycleFillingModel::whereDate('created_at', $today)->count();
            $fillingWithPhotosTotal = KempuCycleFillingModel::where(function ($q) {
                $q->whereNotNull('foto_before_1')
                    ->orWhereNotNull('foto_1')
                    ->orWhereNotNull('foto_after_1');
            })->count();

            // Reused Lifespan Metrics
            $reusedNormal  = (clone $activeMain)->where('reused_count', '<', 18)->count();
            $reusedWarning = (clone $activeMain)->whereBetween('reused_count', [18, 20])->count();
            $reusedMax     = (clone $activeMain)->where('reused_count', '>=', 21)->count();
            $avgReused     = round((clone $activeMain)->avg('reused_count') ?? 0, 1);

            // Kondisi Fisik & Kelengkapan Tag (kempu aktif)
            $conditionNotOk = (clone $activeMain)->where('condition', '!=', 'OK')->count();
            $missingBarcode = (clone $activeMain)->where('has_barcode', false)->count();
            $missingRfid    = (clone $activeMain)->where('has_rfid', false)->count();
            $missingNti     = (clone $activeMain)->where('has_nti', false)->count();

            // Aktivitas Hari Ini (Today)
            $todayScans = KempuTrackingHistoryModel::whereDate('created_at', $today)->count();

            $todayForceScans = KempuTrackingHistoryModel::whereDate('created_at', $today)
                ->where(function ($q) {
                    $q->whereIn('stage', ['PRODUKSI_FORCE', 'QC_FORCE'])
                        ->orWhere('action', 'LIKE', '%[FORCE SCAN]%')
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_force_scan')) = 'true'");
                })->count();

            $totalForceScansAll = KempuTrackingHistoryModel::where(function ($q) {
                $q->whereIn('stage', ['PRODUKSI_FORCE', 'QC_FORCE'])
                    ->orWhere('action', 'LIKE', '%[FORCE SCAN]%')
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_force_scan')) = 'true'");
            })->count();

            // Scan per Stage Hari Ini
            $stageScansToday = [
                'WPM'       => KempuTrackingHistoryModel::whereDate('created_at', $today)->where('stage', 'WPM')->count(),
                'QC_PM'     => KempuTrackingHistoryModel::whereDate('created_at', $today)
                    ->where(function ($q) {
                        $q->where('stage', 'QC_PM')
                            ->orWhere(function ($sub) {
                                $sub->where('stage', 'QC_FORCE')
                                    ->where(function ($act) {
                                        $act->where('action', 'LIKE', '%QC PM%')
                                            ->orWhere('action', 'LIKE', '%QC_PM%');
                                    });
                            });
                    })->count(),
                'PRODUKSI'  => KempuTrackingHistoryModel::whereDate('created_at', $today)
                    ->where(function ($q) {
                        $q->whereIn('stage', ['PRODUKSI', 'PRODUKSI_FORCE'])
                            ->orWhere('stage', 'LIKE', 'PROD%');
                    })->count(),
                'QC_PROSES' => KempuTrackingHistoryModel::whereDate('created_at', $today)
                    ->where(function ($q) {
                        $q->where('stage', 'QC_PROSES')
                            ->orWhere(function ($sub) {
                                $sub->where('stage', 'QC_FORCE')
                                    ->where('action', 'NOT LIKE', '%QC PM%')
                                    ->where('action', 'NOT LIKE', '%QC_PM%');
                            });
                    })->count(),
                'WFG'       => KempuTrackingHistoryModel::whereDate('created_at', $today)->where('stage', 'WFG')->count(),
                'PAS'       => KempuTrackingHistoryModel::whereDate('created_at', $today)->where('stage', 'PAS')->count(),
                'ENG'       => KempuTrackingHistoryModel::whereDate('created_at', $today)->where('stage', 'ENG')->count(),
            ];

            $inflowToday = KempuTrackingHistoryModel::whereDate('created_at', $today)
                ->where(function ($q) {
                    $q->where('action', 'LIKE', '%GR%')
                        ->orWhere('action', 'LIKE', '%TRANSFER_IN%')
                        ->orWhere('to_location', MasterKempuModel::LOC_WPM);
                })->count();

            $outflowToday = KempuTrackingHistoryModel::whereDate('created_at', $today)
                ->where(function ($q) {
                    $q->where('action', 'LIKE', '%TRANSFER_OUT%')
                        ->orWhere('to_location', MasterKempuModel::LOC_PAS);
                })->count();

            return response()->json([
                'status' => true,
                'data'   => [
                    'total_kempu'       => $totalKempu,
                    'total_active'      => $totalActive,
                    'total_scrap'       => $totalScrap,
                    'format_types'      => [
                        'new_format' => $newFormatCount,
                        'old_format' => $oldFormatCount,
                    ],
                    'locations'         => $locCounts,
                    'alerts'            => [
                        'draft_filling' => $draftFillingCount,
                        'qc_hold'       => $qcHoldCount,
                        'qc_issue'      => $qcIssueCount,
                    ],
                    'filling'           => [
                        'total_cycles'    => $fillingTotalCycles,
                        'complete_cycles' => $fillingCompleteCycles,
                        'draft_cycles'    => $fillingDraftCycles,
                        'with_photos'     => $fillingWithPhotosTotal,
                        'today'           => $fillingToday,
                    ],
                    'reused'            => [
                        'normal'  => $reusedNormal,
                        'warning' => $reusedWarning,
                        'max'     => $reusedMax,
                        'average' => $avgReused,
                    ],
                    'health'            => [
                        'not_ok'          => $conditionNotOk,
                        'missing_barcode' => $missingBarcode,
                        'missing_rfid'    => $missingRfid,
                        'missing_nti'     => $missingNti,
                    ],
                    'today'             => [
                        'scans'       => $todayScans,
                        'force_scans' => $todayForceScans,
                        'stages'      => $stageScansToday,
                        'inflow'      => $inflowToday,
                        'outflow'     => $outflowToday,
                    ],
                    'force_scans_total' => $totalForceScansAll,
                    'pending_stations'  => self::getPendingStationsSummary(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memuat KPI data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 2. Galeri Dokumentasi Foto Filling Terbaru (Before & After 8 Slot)
     */
    public function getPhotoFeed(Request $request)
    {
        try {
            $filter = strtolower((string) $request->get('filter', 'all')); // all | complete | draft

            $query = KempuCycleFillingModel::with([
                'masterKempu.main',
                'creator:id,username,nama_lengkap',
            ])->where(function ($q) {
                $q->whereNotNull('foto_before_1')
                    ->orWhereNotNull('foto_before_2')
                    ->orWhereNotNull('foto_before_3')
                    ->orWhereNotNull('foto_before_4')
                    ->orWhereNotNull('foto_after_1')
                    ->orWhereNotNull('foto_after_2')
                    ->orWhereNotNull('foto_after_3')
                    ->orWhereNotNull('foto_after_4')
                    ->orWhereNotNull('foto_1');
            });

            if ($filter === 'draft') {
                $query->where(function ($q) {
                    $q->where('is_draft', true)
                        ->orWhereNull('foto_after_1')
                        ->orWhereNull('foto_after_2')
                        ->orWhereNull('foto_after_3')
                        ->orWhereNull('foto_after_4');
                });
            } elseif ($filter === 'complete') {
                $query->where(function ($q) {
                    $q->where('is_draft', false)->orWhereNull('is_draft');
                })
                    ->whereNotNull('foto_before_1')
                    ->whereNotNull('foto_after_1');
            }

            $rows = $query->latest('updated_at')->take(18)->get()->map(function ($cycle) {
                $master = $cycle->masterKempu;
                $main = $master?->main;
                $photoSummary = $this->extractPhotoSummary($cycle);

                $operator = $cycle->creator?->nama_lengkap
                    ?? $cycle->creator?->username
                    ?? 'Operator Produksi';

                $ts = $cycle->filled_at ?? $cycle->updated_at ?? $cycle->created_at;

                return [
                    'id'               => $cycle->id,
                    'kempu_master_id'  => $cycle->kempu_master_id,
                    'id_kempu'         => $cycle->id_kempu,
                    'reused_count'     => (int) ($cycle->reused_count ?? 0),
                    'no_po'            => $cycle->no_po ?: ($main?->no_po ?: '-'),
                    'is_draft'         => (bool) $cycle->is_draft || !$photoSummary['is_complete'],
                    'current_location' => $main?->current_location ?? 'PRODUKSI',
                    'current_status'   => $main?->current_status ?? '-',
                    'status_label'     => $this->formatStatusLabel($main?->current_status),
                    'has_barcode'      => (bool) ($cycle->has_barcode ?? true),
                    'has_rfid'         => (bool) ($cycle->has_rfid ?? true),
                    'has_nti'          => (bool) ($cycle->has_nti ?? true),
                    'operator'         => $operator,
                    'filled_at'        => $ts ? Carbon::parse($ts)->format('d/m/Y H:i') : '-',
                    'time_ago'         => $ts ? Carbon::parse($ts)->diffForHumans() : '-',
                    'photos'           => $photoSummary,
                ];
            });

            return response()->json([
                'status' => true,
                'data'   => $rows,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memuat galeri foto filling: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 3. Mengambil Data Charts (Distribusi Lokasi, Reused, Tren Scan, Keputusan QC)
     */
    public function getCharts(Request $request)
    {
        try {
            $days = (int) ($request->get('days', 7));
            if ($days < 3 || $days > 60) {
                $days = 7;
            }

            // 1. Distribusi Lokasi
            $locationLabels = ['WPM', 'QC PM', 'Produksi', 'QC Proses', 'WFG', 'Whs PAS', 'Workshop ENG', 'In Transit', 'Scrap'];
            $locationKeys   = [
                MasterKempuModel::LOC_WPM,
                MasterKempuModel::LOC_QC_PM,
                MasterKempuModel::LOC_PRODUKSI,
                MasterKempuModel::LOC_QC_PROSES,
                MasterKempuModel::LOC_WFG,
                MasterKempuModel::LOC_PAS,
                MasterKempuModel::LOC_ENG,
                MasterKempuModel::LOC_IN_TRANSIT,
                MasterKempuModel::LOC_SCRAP,
            ];

            $locationSeries = [];
            foreach ($locationKeys as $key) {
                $locationSeries[] = MasterKempuModel::whereHas('main', function ($q) use ($key) {
                    if ($key === MasterKempuModel::LOC_SCRAP) {
                        $q->where('current_status', MasterKempuModel::STATUS_SCRAPPED)
                            ->orWhere('current_location', MasterKempuModel::LOC_SCRAP);
                    } else {
                        $q->where('current_location', $key)
                            ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
                    }
                })->count();
            }

            // 2. Distribusi Kelompok Reused 21x
            $reusedLabels = ['0–5x (Baru)', '6–12x (Sedang)', '13–17x (Lanjut)', '18–20x (Warning)', '≥21x (Maksimal)'];
            $reusedSeries = [
                MasterKempuModel::whereHas('main', fn($q) => $q->whereBetween('reused_count', [0, 5])->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED))->count(),
                MasterKempuModel::whereHas('main', fn($q) => $q->whereBetween('reused_count', [6, 12])->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED))->count(),
                MasterKempuModel::whereHas('main', fn($q) => $q->whereBetween('reused_count', [13, 17])->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED))->count(),
                MasterKempuModel::whereHas('main', fn($q) => $q->whereBetween('reused_count', [18, 20])->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED))->count(),
                MasterKempuModel::whereHas('main', fn($q) => $q->where('reused_count', '>=', 21)->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED))->count(),
            ];

            // 3. Tren Scan Aktivitas N Hari Terakhir per Departemen
            $startDate = Carbon::today()->subDays($days - 1);
            $trendDates = [];
            for ($i = 0; $i < $days; $i++) {
                $trendDates[] = $startDate->copy()->addDays($i)->format('Y-m-d');
            }

            $stageSql = "CASE
                WHEN stage IN ('PRODUKSI', 'PRODUKSI_FORCE') THEN 'PRODUKSI'
                WHEN stage = 'QC_FORCE' THEN
                    CASE
                        WHEN action LIKE '%QC PM%' OR action LIKE '%QC_PM%' THEN 'QC_PM'
                        ELSE 'QC_PROSES'
                    END
                WHEN stage = 'QC_PM' THEN 'QC_PM'
                WHEN stage = 'QC_PROSES' THEN 'QC_PROSES'
                WHEN stage = 'WPM' THEN 'WPM'
                WHEN stage = 'WFG' THEN 'WFG'
                WHEN stage = 'PAS' THEN 'PAS'
                WHEN stage = 'ENG' THEN 'ENG'
                WHEN stage LIKE 'PROD%' THEN 'PRODUKSI'
                WHEN stage LIKE 'QC%' THEN 'QC_PROSES'
                ELSE stage
            END";

            $trendRaw = KempuTrackingHistoryModel::whereDate('created_at', '>=', $startDate)
                ->select(
                    DB::raw('DATE(created_at) as scan_date'),
                    DB::raw("{$stageSql} as norm_stage"),
                    DB::raw('COUNT(*) as total')
                )
                ->groupBy('scan_date', 'norm_stage')
                ->get();

            $stages = [
                'WPM'       => 'WPM',
                'QC_PM'     => 'QC PM',
                'PRODUKSI'  => 'Produksi',
                'QC_PROSES' => 'QC Proses',
                'WFG'       => 'WFG',
                'PAS'       => 'Whs PAS',
                'ENG'       => 'Workshop ENG',
            ];

            $trendSeries = [];
            foreach ($stages as $stageKey => $stageLabel) {
                $seriesData = [];
                foreach ($trendDates as $dt) {
                    $match = $trendRaw->first(fn($item) => $item->scan_date === $dt && $item->norm_stage === $stageKey);
                    $seriesData[] = $match ? (int) $match->total : 0;
                }
                $trendSeries[] = [
                    'name' => $stageLabel,
                    'data' => $seriesData,
                ];
            }

            $formattedDates = array_map(fn($d) => Carbon::parse($d)->translatedFormat('d M'), $trendDates);

            // 4. Hasil Keputusan QC (Quality Gate dalam N hari / keseluruhan)
            $qcOk     = KempuTrackingHistoryModel::whereIn('stage', ['QC_PM', 'QC_PROSES', 'QC_FORCE'])
                ->whereIn('action_result', ['OK', 'RELEASE', 'PASSED'])->count();
            $qcHold   = KempuTrackingHistoryModel::whereIn('stage', ['QC_PM', 'QC_PROSES', 'QC_FORCE'])
                ->where('action_result', 'HOLD')->count();
            $qcRepair = KempuTrackingHistoryModel::whereIn('stage', ['QC_PM', 'QC_PROSES', 'QC_FORCE'])
                ->whereIn('action_result', ['NOT_OK', 'REJECT', 'REPRO'])->count();
            $qcScrap  = KempuTrackingHistoryModel::where('action_result', 'SCRAPPED')->count();

            return response()->json([
                'status' => true,
                'data'   => [
                    'location' => [
                        'labels' => $locationLabels,
                        'series' => $locationSeries,
                    ],
                    'reused' => [
                        'labels' => $reusedLabels,
                        'series' => $reusedSeries,
                    ],
                    'trend' => [
                        'categories' => $formattedDates,
                        'series'     => $trendSeries,
                    ],
                    'qc' => [
                        'labels' => ['Release / OK', 'Hold (Evaluasi)', 'Reject / Repro', 'Scrap / Afkir'],
                        'series' => [$qcOk, $qcHold, $qcRepair, $qcScrap],
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memuat charts: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper: Bangun base query dengan seluruh filter dashboard (digunakan oleh getData & exportData)
     */
    /**
     * Definisi stasiun scan beserta target status pending-nya (konsisten dengan Produksi & QC Proses).
     */
    public static function getPendingStationDefinitions(): array
    {
        $prodCards = KempuProduksiController::getCards();
        $qcConfigs = KempuQcController::getQcConfig();

        return [
            'prod_transfer_in' => [
                'label'            => 'Transfer in from WPM',
                'group'            => 'Produksi',
                'statuses'         => $prodCards['transfer-in-from-wpm']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => true,
            ],
            'prod_cuci' => [
                'label'            => 'Cuci Kempu',
                'group'            => 'Produksi',
                'statuses'         => $prodCards['cuci-kempu']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => true,
            ],
            'prod_filling' => [
                'label'            => 'Filling Kempu',
                'group'            => 'Produksi',
                'statuses'         => $prodCards['scan-1-filling-kempu']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => true,
            ],
            'prod_transfer_out' => [
                'label'            => 'Transfer Out to WFG',
                'group'            => 'Produksi',
                'statuses'         => $prodCards['transfer-out-to-wfg']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => true,
            ],
            'prod_repro' => [
                'label'            => 'Repro Kempu',
                'group'            => 'Produksi',
                'statuses'         => $prodCards['repro-kempu']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => true,
            ],
            'prod_ba_scrap' => [
                'label'            => 'Create BA Scrap',
                'group'            => 'Produksi',
                'statuses'         => $prodCards['create-ba-scrap']['target_statuses'] ?? [],
                'exclude_scrapped' => false,
                'exclude_nonaktif' => true,
            ],
            'qc_pre_cuci' => [
                'label'            => 'QC Pre-Cuci',
                'group'            => 'QC Proses',
                'statuses'         => $qcConfigs['qc-pre-cuci']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'qc_after_filling' => [
                'label'            => 'QC After Filling',
                'group'            => 'QC Proses',
                'statuses'         => $qcConfigs['qc-after-filling']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'qc_retur' => [
                'label'            => 'QC Cek Retur',
                'group'            => 'QC Proses',
                'statuses'         => [
                    MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
                    'WFG_RETUR_FROM_PAS',
                    'PAS_RETUR_TO_WFG',
                    'Retur From PAS',
                ],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'qc_pm' => [
                'label'            => 'QC PM Incoming',
                'group'            => 'QC PM',
                'statuses'         => $qcConfigs['qc-pm']['target_statuses'] ?? [],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'wpm_transfer_out' => [
                'label'            => 'WPM Out ke Produksi',
                'group'            => 'WPM',
                'statuses'         => [MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'wpm_transfer_in' => [
                'label'            => 'WPM In dari PAS',
                'group'            => 'WPM',
                'statuses'         => [MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'wfg_transfer_in' => [
                'label'            => 'WFG In dari Produksi',
                'group'            => 'WFG',
                'statuses'         => [MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'wfg_transfer_out' => [
                'label'            => 'WFG Out ke PAS',
                'group'            => 'WFG',
                'statuses'         => [MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
            'wfg_retur_pas' => [
                'label'            => 'WFG Retur dari PAS',
                'group'            => 'WFG',
                'statuses'         => ['PAS_RETUR_TO_WFG'],
                'exclude_scrapped' => true,
                'exclude_nonaktif' => false,
            ],
        ];
    }

    /**
     * Hitung jumlah kempu gantung / pending untuk setiap stasiun scan.
     */
    public static function getPendingStationsSummary(): array
    {
        $summary = [];
        foreach (self::getPendingStationDefinitions() as $key => $def) {
            $q = MasterKempuModel::whereHas('main', function ($mq) use ($def) {
                $mq->whereIn('current_status', $def['statuses']);
                if (!empty($def['exclude_scrapped'])) {
                    $mq->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
                }
            });
            if (!empty($def['exclude_nonaktif'])) {
                $q->where('status', '!=', 'nonaktif');
            }
            $summary[$key] = $q->count();
        }
        return $summary;
    }

    private function buildFilteredQuery(Request $request)
    {
        $query = MasterKempuModel::query()->with([
            'main',
            'latestCycleFilling',
            'createdBy:id,username,nama_lengkap',
        ])->withCount('cycleFillings');

        // Search Filter (termasuk No. PO di kempu_main & kempu_cycle_fillings)
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('id_kempu', 'like', "%{$s}%")
                    ->orWhere('rfid', 'like', "%{$s}%")
                    ->orWhere('no_spb', 'like', "%{$s}%")
                    ->orWhere('keterangan', 'like', "%{$s}%")
                    ->orWhereHas('main', fn($mq) => $mq->where('no_po', 'like', "%{$s}%"))
                    ->orWhereHas('cycleFillings', fn($cq) => $cq->where('no_po', 'like', "%{$s}%"));
            });
        }

        // Lokasi Filter
        if ($request->filled('location') && $request->location !== 'all') {
            $loc = $request->location;
            if ($loc === 'SCRAP') {
                $query->whereHas('main', function ($q) {
                    $q->where('current_status', MasterKempuModel::STATUS_SCRAPPED)
                        ->orWhere('current_location', MasterKempuModel::LOC_SCRAP);
                });
            } else {
                $query->whereHas('main', function ($q) use ($loc) {
                    $q->where('current_location', $loc)
                        ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
                });
            }
        }

        // Filter Stasiun Scan Pending (Kempu Gantung per Stasiun)
        if ($request->filled('station_filter') && $request->station_filter !== 'all') {
            $defs = self::getPendingStationDefinitions();
            $stKey = $request->station_filter;
            if (isset($defs[$stKey])) {
                $def = $defs[$stKey];
                $query->whereHas('main', function ($q) use ($def) {
                    $q->whereIn('current_status', $def['statuses']);
                    if (!empty($def['exclude_scrapped'])) {
                        $q->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
                    }
                });
                if (!empty($def['exclude_nonaktif'])) {
                    $query->where('status', '!=', 'nonaktif');
                }
            }
        }

        // Status / Dokumentasi Khusus Filter
        if ($request->filled('special_filter') && $request->special_filter !== 'all') {
            $sf = $request->special_filter;
            if ($sf === 'draft_filling') {
                $query->where(function ($q) {
                    $q->whereHas('main', fn($mq) => $mq->where('current_status', MasterKempuModel::STATUS_PROD_FILLING_DRAFT))
                        ->orWhereHas('latestCycleFilling', fn($cq) => $cq->where('is_draft', true));
                });
            } elseif ($sf === 'qc_hold') {
                $query->whereHas('main', fn($mq) => $mq->whereIn('current_status', [
                    MasterKempuModel::STATUS_QC_PM_HOLD,
                    MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                ]));
            } elseif ($sf === 'qc_issue') {
                $query->whereHas('main', fn($mq) => $mq->whereIn('current_status', [
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_REJECT,
                    MasterKempuModel::STATUS_PROD_REPRO_KEMPU,
                    MasterKempuModel::STATUS_WFG_REJECT_PROD,
                    MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
                ]));
            } elseif ($sf === 'has_photos') {
                $query->where(function ($q) {
                    $q->whereHas('main', function ($mq) {
                        $mq->whereNotNull('foto_before_1')
                            ->orWhereNotNull('foto_after_1')
                            ->orWhereNotNull('foto_1');
                    })->orWhereHas('cycleFillings', function ($cq) {
                        $cq->whereNotNull('foto_before_1')
                            ->orWhereNotNull('foto_after_1')
                            ->orWhereNotNull('foto_1');
                    });
                });
            } elseif ($sf === 'incomplete_photos') {
                $query->whereHas('latestCycleFilling', function ($cq) {
                    $cq->where('is_draft', true)
                        ->orWhereNull('foto_before_1')
                        ->orWhereNull('foto_before_2')
                        ->orWhereNull('foto_before_3')
                        ->orWhereNull('foto_before_4')
                        ->orWhereNull('foto_after_1')
                        ->orWhereNull('foto_after_2')
                        ->orWhereNull('foto_after_3')
                        ->orWhereNull('foto_after_4');
                });
            } elseif ($sf === 'old_kempu') {
                $query->whereRaw("id_kempu NOT REGEXP '^[0-9]{10}$'");
            } elseif ($sf === 'new_kempu') {
                $query->whereRaw("id_kempu REGEXP '^[0-9]{10}$'");
            }
        }

        // Status Reused Filter
        if ($request->filled('reused_status') && $request->reused_status !== 'all') {
            $st = $request->reused_status;
            $query->whereHas('main', function ($q) use ($st) {
                if ($st === 'max') {
                    $q->where('reused_count', '>=', 21);
                } elseif ($st === 'warning') {
                    $q->whereBetween('reused_count', [18, 20]);
                } elseif ($st === 'normal') {
                    $q->where('reused_count', '<', 18);
                }
            });
        }

        // Kondisi Fisik Filter
        if ($request->filled('condition') && $request->condition !== 'all') {
            $cond = $request->condition;
            $query->whereHas('main', fn($q) => $q->where('condition', $cond));
        }

        // Kelengkapan Tag Filter
        if ($request->filled('tag_issue') && $request->tag_issue !== 'all') {
            $tag = $request->tag_issue;
            $query->whereHas('main', function ($q) use ($tag) {
                if ($tag === 'missing_barcode') {
                    $q->where('has_barcode', false);
                } elseif ($tag === 'missing_rfid') {
                    $q->where('has_rfid', false);
                } elseif ($tag === 'missing_nti') {
                    $q->where('has_nti', false);
                } elseif ($tag === 'any_missing') {
                    $q->where(fn($sub) => $sub->where('has_barcode', false)->orWhere('has_rfid', false)->orWhere('has_nti', false));
                }
            });
        }

        return $query;
    }

    /**
     * Helper: Terapkan sorting kolom server-side untuk Daftar Aset Kempu (getData & exportData).
     */
    private function applyTableSorting($query, Request $request)
    {
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'last_scanned_at')));
        $sortDir = strtolower(trim((string) $request->get('sort_dir', 'desc'))) === 'asc' ? 'asc' : 'desc';

        switch ($sortBy) {
            case 'id_kempu':
                $query->orderByRaw("CAST(kempu_master.id_kempu AS UNSIGNED) {$sortDir}, kempu_master.id_kempu {$sortDir}");
                break;

            case 'no_po':
                $query->orderBy(
                    KempuMainModel::select('no_po')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                )->orderBy('kempu_master.no_spb', $sortDir)
                    ->orderBy('kempu_master.rfid', $sortDir);
                break;

            case 'location':
                $query->orderBy(
                    KempuMainModel::select('current_location')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                );
                break;

            case 'status':
                $query->orderBy(
                    KempuMainModel::select('current_status')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                );
                break;

            case 'reused':
                $query->orderBy(
                    KempuMainModel::select('reused_count')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                );
                break;

            case 'photos':
                $query->orderBy(
                    KempuMainModel::selectRaw('(CASE WHEN foto_before_1 IS NOT NULL OR foto_1 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN foto_before_2 IS NOT NULL OR foto_2 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN foto_before_3 IS NOT NULL OR foto_3 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN foto_before_4 IS NOT NULL OR foto_4 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN foto_after_1 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN foto_after_2 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN foto_after_3 IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN foto_after_4 IS NOT NULL THEN 1 ELSE 0 END)')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                );
                break;

            case 'condition':
                $query->orderBy(
                    KempuMainModel::select('condition')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                )->orderBy(
                    KempuMainModel::selectRaw('(CAST(has_barcode AS UNSIGNED) + CAST(has_rfid AS UNSIGNED) + CAST(has_nti AS UNSIGNED))')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                );
                break;

            case 'last_scanned_at':
            default:
                $query->orderBy(
                    KempuMainModel::selectRaw('COALESCE(last_scanned_at, updated_at)')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->limit(1),
                    $sortDir
                )->orderBy('kempu_master.updated_at', $sortDir);
                break;
        }

        return $query->orderBy('kempu_master.id', $sortDir);
    }

    /**
     * 4. Mengambil Data Tabel List Kempu dengan Filter Lengkap + Ringkasan Foto Before/After & No PO
     */
    public function getData(Request $request)
    {
        try {
            $query = $this->applyTableSorting($this->buildFilteredQuery($request), $request);

            $perPage = (int) ($request->get('per_page', 25));
            if ($perPage < 5 || $perPage > 200) {
                $perPage = 25;
            }

            $paginated = $query->paginate($perPage);

            $items = collect($paginated->items())->map(function ($kempu) {
                $main = $kempu->main;
                $latestCycle = $kempu->latestCycleFilling;

                $reused = $main?->reused_count ?? 0;
                $maxReused = $main?->max_reused ?? 21;
                $pctReused = min(100, round(($reused / max(1, $maxReused)) * 100));

                $lastScannedAt = $main?->last_scanned_at ? Carbon::parse($main->last_scanned_at) : null;
                $idleDays = $lastScannedAt ? (int) $lastScannedAt->diffInDays(now()) : null;

                $photoSummary = $this->extractPhotoSummary($latestCycle, $main);
                $noPo = $latestCycle?->no_po ?: ($main?->no_po ?: '-');
                $isDraftFilling = ($main?->current_status === MasterKempuModel::STATUS_PROD_FILLING_DRAFT)
                    || (bool) ($latestCycle?->is_draft ?? false);

                return [
                    'id'                => $kempu->id,
                    'id_kempu'          => $kempu->id_kempu,
                    'is_old_kempu'      => (bool) $kempu->is_old_kempu,
                    'rfid'              => $kempu->rfid ?: '-',
                    'no_spb'            => $kempu->no_spb ?: '-',
                    'no_po'             => $noPo,
                    'current_location'  => $main?->current_location ?? 'WPM',
                    'current_status'    => $main?->current_status ?? 'UNKNOWN',
                    'status_label'      => $this->formatStatusLabel($main?->current_status),
                    'is_draft_filling'  => $isDraftFilling,
                    'condition'         => $main?->condition ?? 'OK',
                    'reused_count'      => $reused,
                    'max_reused'        => $maxReused,
                    'reused_pct'        => $pctReused,
                    'cycles_count'      => (int) ($kempu->cycle_fillings_count ?? 0),
                    'has_barcode'       => (bool) ($main?->has_barcode ?? true),
                    'has_rfid'          => (bool) ($main?->has_rfid ?? true),
                    'has_nti'           => (bool) ($main?->has_nti ?? true),
                    'photos'            => $photoSummary,
                    'last_action'       => $main?->last_action ?: '-',
                    'last_scanned_at'   => $lastScannedAt ? $lastScannedAt->format('d/m/Y H:i') : '-',
                    'last_scanned_diff' => $lastScannedAt ? $lastScannedAt->diffForHumans() : 'Belum pernah scan',
                    'idle_days'         => $idleDays,
                    'status_master'     => $kempu->status,
                ];
            });

            return response()->json([
                'status' => true,
                'data'   => [
                    'items'        => $items,
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'per_page'     => $paginated->perPage(),
                    'total'        => $paginated->total(),
                    'from'         => $paginated->firstItem(),
                    'to'           => $paginated->lastItem(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memuat list kempu: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 5. Mengambil 20 Aktivitas Scan Terkini (Real-time Feed + Foto & No. PO)
     */
    public function getRecentScans()
    {
        try {
            $scans = KempuTrackingHistoryModel::with([
                'createdBy:id,username,nama_lengkap',
                'masterKempu:id,id_kempu,rfid',
            ])
                ->latest('id')
                ->take(20)
                ->get()
                ->map(function ($item) {
                    $photoUrls = $item->photo_urls ?? [];
                    $photoList = [];
                    foreach ($photoUrls as $k => $url) {
                        if ($url) {
                            $label = ucwords(str_replace('_', ' ', (string) $k));
                            $photoList[] = ['slot' => $k, 'label' => $label, 'url' => $url];
                        }
                    }

                    return [
                        'id'            => $item->id,
                        'id_kempu'      => $item->id_kempu,
                        'stage'         => $item->stage,
                        'action'        => $item->action,
                        'action_result' => $item->action_result ?: 'OK',
                        'from_location' => $item->from_location ?: '-',
                        'to_location'   => $item->to_location ?: '-',
                        'reused_count'  => (int) ($item->reused_count ?? 0),
                        'condition'     => $item->condition ?: 'OK',
                        'no_po'         => $item->no_po ?: null,
                        'operator'      => $item->operator_display_name,
                        'notes'         => $item->notes ?: '',
                        'photo_count'   => count($photoList),
                        'photos'        => $photoList,
                        'is_force'      => (
                            $item->stage === 'PRODUKSI_FORCE' ||
                            $item->stage === 'QC_FORCE' ||
                            str_contains((string) $item->action, '[FORCE SCAN]') ||
                            (is_array($item->metadata) && !empty($item->metadata['is_force_scan']))
                        ),
                        'scanned_at'    => $item->created_at ? $item->created_at->format('d/m/Y H:i:s') : '-',
                        'time_ago'      => $item->created_at ? $item->created_at->diffForHumans() : '-',
                    ];
                });

            return response()->json([
                'status' => true,
                'data'   => $scans,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memuat recent scans: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 6. Mengambil Detail Traceability Lengkap + Dokumentasi Foto per Siklus (Before/After) + Timeline Audit Trail
     */
    public function getHistory($id)
    {
        try {
            $cleanId = trim((string) $id);

            $kempu = MasterKempuModel::with([
                'main',
                'cycleFillings' => function ($q) {
                    $q->with('creator:id,username,nama_lengkap')->orderByDesc('reused_count')->orderByDesc('id');
                },
                'trackingHistories' => function ($q) {
                    $q->with('createdBy:id,username,nama_lengkap')->latest('id');
                },
            ])
                ->where('id', $cleanId)
                ->orWhere('id_kempu', $cleanId)
                ->orWhere('rfid', $cleanId)
                ->first();

            // Fallback cari by No. PO jika user mengetik No. PO di Quick Trace
            if (!$kempu) {
                $kempu = MasterKempuModel::with([
                    'main',
                    'cycleFillings' => function ($q) {
                        $q->with('creator:id,username,nama_lengkap')->orderByDesc('reused_count')->orderByDesc('id');
                    },
                    'trackingHistories' => function ($q) {
                        $q->with('createdBy:id,username,nama_lengkap')->latest('id');
                    },
                ])
                    ->whereHas('main', fn($q) => $q->where('no_po', $cleanId))
                    ->orWhereHas('cycleFillings', fn($q) => $q->where('no_po', $cleanId))
                    ->first();
            }

            if (!$kempu) {
                return response()->json([
                    'status'  => false,
                    'message' => "Kempu dengan ID / RFID / PO '{$cleanId}' tidak ditemukan.",
                ], 404);
            }

            $main = $kempu->main;

            // Format multi-cycle photo documentation
            $cycles = $kempu->cycleFillings->map(function ($c) {
                $photoSummary = $this->extractPhotoSummary($c);
                $ts = $c->filled_at ?? $c->updated_at ?? $c->created_at;

                return [
                    'id'           => $c->id,
                    'reused_count' => (int) ($c->reused_count ?? 0),
                    'no_po'        => $c->no_po ?: '-',
                    'is_draft'     => (bool) $c->is_draft || !$photoSummary['is_complete'],
                    'has_barcode'  => (bool) ($c->has_barcode ?? true),
                    'has_rfid'     => (bool) ($c->has_rfid ?? true),
                    'has_nti'      => (bool) ($c->has_nti ?? true),
                    'operator'     => $c->creator?->nama_lengkap ?? $c->creator?->username ?? 'Operator Produksi',
                    'filled_at'    => $ts ? Carbon::parse($ts)->format('d/m/Y H:i') : '-',
                    'photos'       => $photoSummary,
                ];
            })->values();

            // Fallback jika ada foto di kempu_main tetapi belum ada record di kempu_cycle_fillings
            $mainPhotos = $this->extractPhotoSummary($main);
            if ($cycles->isEmpty() && $mainPhotos['total_count'] > 0) {
                $cycles->push([
                    'id'           => 0,
                    'reused_count' => (int) ($main?->reused_count ?? 0),
                    'no_po'        => $main?->no_po ?: '-',
                    'is_draft'     => ($main?->current_status === MasterKempuModel::STATUS_PROD_FILLING_DRAFT) || !$mainPhotos['is_complete'],
                    'has_barcode'  => (bool) ($main?->has_barcode ?? true),
                    'has_rfid'     => (bool) ($main?->has_rfid ?? true),
                    'has_nti'      => (bool) ($main?->has_nti ?? true),
                    'operator'     => 'Arsip Utama',
                    'filled_at'    => $main?->last_scanned_at ? Carbon::parse($main->last_scanned_at)->format('d/m/Y H:i') : '-',
                    'photos'       => $mainPhotos,
                ]);
            }

            // Format tracking histories dengan foto per step
            $histories = $kempu->trackingHistories->map(function ($h) {
                $photoUrls = $h->photo_urls ?? [];
                $photoList = [];
                foreach ($photoUrls as $k => $url) {
                    if ($url) {
                        $label = ucwords(str_replace('_', ' ', (string) $k));
                        $photoList[] = ['slot' => $k, 'label' => $label, 'url' => $url];
                    }
                }

                return [
                    'id'                    => $h->id,
                    'stage'                 => $h->stage,
                    'action'                => $h->action,
                    'action_result'         => $h->action_result ?: 'OK',
                    'from_location'         => $h->from_location ?: '-',
                    'to_location'           => $h->to_location ?: '-',
                    'reused_count'          => (int) ($h->reused_count ?? 0),
                    'condition'             => $h->condition ?: 'OK',
                    'notes'                 => $h->notes ?: '',
                    'no_po'                 => $h->no_po ?: null,
                    'operator_display_name' => $h->operator_display_name,
                    'is_force'              => (
                        $h->stage === 'PRODUKSI_FORCE' ||
                        $h->stage === 'QC_FORCE' ||
                        str_contains((string) $h->action, '[FORCE SCAN]') ||
                        (is_array($h->metadata) && !empty($h->metadata['is_force_scan']))
                    ),
                    'is_data_edit'          => (
                        $h->stage === 'DATA_EDIT' ||
                        (is_array($h->metadata) && !empty($h->metadata['is_data_edit']))
                    ),
                    'edit_reason'           => is_array($h->metadata) ? ($h->metadata['reason'] ?? null) : null,
                    'edit_changes'          => (is_array($h->metadata) && is_array($h->metadata['changes'] ?? null)) ? $h->metadata['changes'] : [],
                    'photos'                => $photoList,
                    'created_at'            => $h->created_at ? $h->created_at->format('d/m/Y H:i:s') : '-',
                    'time_ago'              => $h->created_at ? $h->created_at->diffForHumans() : '-',
                ];
            })->values();

            $latestPo = $cycles->first()['no_po'] ?? ($main?->no_po ?: '-');

            return response()->json([
                'status' => true,
                'kempu'  => [
                    'id'               => $kempu->id,
                    'id_kempu'         => $kempu->id_kempu,
                    'is_old_kempu'     => (bool) $kempu->is_old_kempu,
                    'rfid'             => $kempu->rfid ?: '-',
                    'no_spb'           => $kempu->no_spb ?: '-',
                    'no_po'            => $latestPo,
                    'gr_date'          => $kempu->gr_date ? Carbon::parse($kempu->gr_date)->format('d/m/Y') : '-',
                    'keterangan'       => $kempu->keterangan ?: '-',
                    'status_master'    => $kempu->status,
                    'current_location' => $main?->current_location ?? 'WPM',
                    'current_status'   => $main?->current_status ?? '-',
                    'status_label'     => $this->formatStatusLabel($main?->current_status),
                    'reused_count'     => (int) ($main?->reused_count ?? 0),
                    'max_reused'       => (int) ($main?->max_reused ?? 21),
                    'condition'        => $main?->condition ?? 'OK',
                    'has_barcode'      => (bool) ($main?->has_barcode ?? true),
                    'has_rfid'         => (bool) ($main?->has_rfid ?? true),
                    'has_nti'          => (bool) ($main?->has_nti ?? true),
                    'last_action'      => $main?->last_action ?: '-',
                    'last_scanned_at'  => $main?->last_scanned_at ? Carbon::parse($main->last_scanned_at)->format('d/m/Y H:i') : '-',
                ],
                'cycle_fillings' => $cycles,
                'histories'      => $histories,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memuat timeline history: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 7. Ekspor Data Kempu ke Excel (.xlsx) termasuk No. PO, Tipe ID & Kelengkapan Foto Before/After
     */
    public function exportData(Request $request): StreamedResponse
    {
        $records = $this->applyTableSorting($this->buildFilteredQuery($request), $request)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monitoring Kempu');

        $sheet->mergeCells('A1:U1');
        $sheet->setCellValue('A1', 'PT BUMI ALAM SEGAR - WAREHOUSE MANAGEMENT SYSTEM');
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('1E3A8A'));

        $sheet->mergeCells('A2:U2');
        $sheet->setCellValue('A2', 'LAPORAN MONITORING & TRACEABILITY KEMPU (IBC TANK)');
        $sheet->getStyle('A2')->getFont()->setSize(12)->setBold(true);

        $filterDesc = 'Total Data: ' . $records->count() . ' Unit | Tanggal Unduh: ' . now()->format('d/m/Y H:i');
        if ($request->filled('location') && $request->location !== 'all') {
            $filterDesc .= ' | Filter Lokasi: ' . $request->location;
        }
        if ($request->filled('special_filter') && $request->special_filter !== 'all') {
            $filterDesc .= ' | Filter Khusus: ' . $request->special_filter;
        }
        $sheet->mergeCells('A3:U3');
        $sheet->setCellValue('A3', $filterDesc);
        $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));

        $headers = [
            'A5' => 'No',
            'B5' => 'ID Kempu',
            'C5' => 'Tipe ID',
            'D5' => 'RFID Tag',
            'E5' => 'No SPB',
            'F5' => 'No PO Filling',
            'G5' => 'Tgl GR',
            'H5' => 'Lokasi Terkini',
            'I5' => 'Status Operasional',
            'J5' => 'Siklus Reused',
            'K5' => 'Maks Reused',
            'L5' => '% Siklus',
            'M5' => 'Foto Before',
            'N5' => 'Foto After',
            'O5' => 'Kondisi Fisik',
            'P5' => 'Barcode',
            'Q5' => 'RFID',
            'R5' => 'NTI',
            'S5' => 'Aksi Terakhir',
            'T5' => 'Scan Terakhir',
            'U5' => 'Status Master',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $headerRange = 'A5:U5';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2563EB');
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $rowNum = 6;
        foreach ($records as $index => $r) {
            $main = $r->main;
            $latestCycle = $r->latestCycleFilling;
            $reused = $main?->reused_count ?? 0;
            $maxReused = $main?->max_reused ?? 21;
            $pctReused = round(($reused / max(1, $maxReused)) * 100) . '%';
            $photoSummary = $this->extractPhotoSummary($latestCycle, $main);
            $noPo = $latestCycle?->no_po ?: ($main?->no_po ?: '-');

            $sheet->setCellValue('A' . $rowNum, $index + 1);
            $sheet->setCellValueExplicit('B' . $rowNum, $r->id_kempu, DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $rowNum, $r->is_old_kempu ? 'LAMA' : 'STANDAR');
            $sheet->setCellValueExplicit('D' . $rowNum, $r->rfid ?: '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $rowNum, $r->no_spb ?: '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('F' . $rowNum, $noPo, DataType::TYPE_STRING);
            $sheet->setCellValue('G' . $rowNum, $r->gr_date ? Carbon::parse($r->gr_date)->format('d/m/Y') : '-');
            $sheet->setCellValue('H' . $rowNum, $main?->current_location ?? 'WPM');
            $sheet->setCellValue('I' . $rowNum, $this->formatStatusLabel($main?->current_status));
            $sheet->setCellValue('J' . $rowNum, $reused);
            $sheet->setCellValue('K' . $rowNum, $maxReused);
            $sheet->setCellValue('L' . $rowNum, $pctReused);
            $sheet->setCellValue('M' . $rowNum, $photoSummary['before_count'] . '/4');
            $sheet->setCellValue('N' . $rowNum, $photoSummary['after_count'] . '/4');
            $sheet->setCellValue('O' . $rowNum, $main?->condition ?? 'OK');
            $sheet->setCellValue('P' . $rowNum, ($main?->has_barcode ?? true) ? 'OK' : 'RUSAK');
            $sheet->setCellValue('Q' . $rowNum, ($main?->has_rfid ?? true) ? 'OK' : 'RUSAK');
            $sheet->setCellValue('R' . $rowNum, ($main?->has_nti ?? true) ? 'OK' : 'RUSAK');
            $sheet->setCellValue('S' . $rowNum, $main?->last_action ?: '-');
            $sheet->setCellValue('T' . $rowNum, $main?->last_scanned_at ? Carbon::parse($main->last_scanned_at)->format('d/m/Y H:i') : '-');
            $sheet->setCellValue('U' . $rowNum, strtoupper($r->status ?? 'ACTIVE'));

            if ($rowNum % 2 == 0) {
                $sheet->getStyle('A' . $rowNum . ':U' . $rowNum)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF8FAFC');
            }

            $rowNum++;
        }

        $lastRow = $rowNum - 1;
        if ($lastRow >= 5) {
            $sheet->getStyle('A5:U' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('CBD5E1'));
            $sheet->getStyle('A6:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C6:C' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G6:G' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('J6:R' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('T6:U' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);
        foreach (range('B', 'U') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Monitoring_Traceability_Kempu_' . now()->format('Ymd_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Helper: Bangun query terfilter untuk Story / Riwayat Scan Kempu per Periode & Area
     */
    private function buildScanHistoryQuery(Request $request)
    {
        $query = KempuTrackingHistoryModel::query()->with([
            'createdBy:id,username,nama_lengkap',
            'masterKempu:id,id_kempu,rfid,no_spb',
        ]);

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('stage') && $request->stage !== 'all') {
            $st = strtoupper(trim((string) $request->stage));
            if ($st === 'FORCE_ONLY') {
                $query->where(function ($q) {
                    $q->whereIn('stage', ['PRODUKSI_FORCE', 'QC_FORCE'])
                        ->orWhere('action', 'LIKE', '%[FORCE SCAN]%')
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_force_scan')) = 'true'");
                });
            } elseif ($st === 'PRODUKSI') {
                $query->where(function ($q) {
                    $q->whereIn('stage', ['PRODUKSI', 'PRODUKSI_FORCE'])
                        ->orWhere('stage', 'LIKE', 'PROD%');
                });
            } elseif ($st === 'QC_PM') {
                $query->where(function ($q) {
                    $q->where('stage', 'QC_PM')
                        ->orWhere(function ($sub) {
                            $sub->where('stage', 'QC_FORCE')
                                ->where(function ($act) {
                                    $act->where('action', 'LIKE', '%QC PM%')
                                        ->orWhere('action', 'LIKE', '%QC_PM%');
                                });
                        });
                });
            } elseif ($st === 'QC_PROSES') {
                $query->where(function ($q) {
                    $q->where('stage', 'QC_PROSES')
                        ->orWhere(function ($sub) {
                            $sub->where('stage', 'QC_FORCE')
                                ->where('action', 'NOT LIKE', '%QC PM%')
                                ->where('action', 'NOT LIKE', '%QC_PM%');
                        });
                });
            } else {
                $query->where('stage', $st);
            }
        }

        if ($request->filled('action_result') && $request->action_result !== 'all') {
            $ar = strtoupper(trim((string) $request->action_result));
            if ($ar === 'OK') {
                $query->whereIn('action_result', ['OK', 'RELEASE', 'PASSED']);
            } elseif ($ar === 'HOLD') {
                $query->where('action_result', 'HOLD');
            } elseif ($ar === 'REJECT_REPRO') {
                $query->whereIn('action_result', ['NOT_OK', 'REJECT', 'REPRO']);
            } elseif ($ar === 'SCRAPPED') {
                $query->where('action_result', 'SCRAPPED');
            }
        }

        if ($request->filled('action_name') && $request->action_name !== 'all') {
            $query->where('action', $request->action_name);
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($q) use ($s) {
                $q->where('id_kempu', 'like', "%{$s}%")
                    ->orWhere('action', 'like', "%{$s}%")
                    ->orWhere('notes', 'like', "%{$s}%")
                    ->orWhere('metadata', 'like', "%{$s}%")
                    ->orWhereHas('createdBy', function ($uq) use ($s) {
                        $uq->where('nama_lengkap', 'like', "%{$s}%")
                            ->orWhere('username', 'like', "%{$s}%");
                    });
            });
        }

        return $query;
    }

    /**
     * Helper: Terapkan sorting kolom server-side untuk Story / Riwayat Scan.
     */
    private function applyScanHistorySorting($query, Request $request)
    {
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'created_at')));
        $sortDir = strtolower(trim((string) $request->get('sort_dir', 'desc'))) === 'asc' ? 'asc' : 'desc';

        switch ($sortBy) {
            case 'id_kempu':
                $query->orderByRaw("CAST(kempu_tracking_history.id_kempu AS UNSIGNED) {$sortDir}, kempu_tracking_history.id_kempu {$sortDir}");
                break;

            case 'stage':
                $query->orderBy('kempu_tracking_history.stage', $sortDir);
                break;

            case 'action':
                $query->orderBy('kempu_tracking_history.action', $sortDir);
                break;

            case 'action_result':
                $query->orderBy('kempu_tracking_history.action_result', $sortDir);
                break;

            case 'route':
                $query->orderBy('kempu_tracking_history.from_location', $sortDir)
                    ->orderBy('kempu_tracking_history.to_location', $sortDir);
                break;

            case 'reused_count':
                $query->orderBy('kempu_tracking_history.reused_count', $sortDir);
                break;

            case 'operator':
                $query->orderBy(
                    \App\Models\User::selectRaw('COALESCE(nama_lengkap, username)')
                        ->whereColumn('users.id', 'kempu_tracking_history.created_by')
                        ->limit(1),
                    $sortDir
                );
                break;

            case 'notes':
                $query->orderBy('kempu_tracking_history.notes', $sortDir);
                break;

            case 'created_at':
            default:
                $query->orderBy('kempu_tracking_history.created_at', $sortDir);
                break;
        }

        return $query->orderBy('kempu_tracking_history.id', $sortDir);
    }

    /**
     * Helper: Terapkan sorting kolom server-side untuk Stock by Date (00:00 WIB).
     */
    private function applyStockByDateSorting($query, Request $request)
    {
        $sortBy = strtolower(trim((string) $request->get('sort_by', 'tanggal')));
        $sortDir = strtolower(trim((string) $request->get('sort_dir', 'desc'))) === 'asc' ? 'asc' : 'desc';

        $allowedColumns = [
            'tanggal',
            'qty_wpm',
            'qty_prd',
            'qty_wfg',
            'qty_pas',
            'qty_qc_pm',
            'qty_qc_proses',
            'qty_eng',
            'total_active',
            'qty_scrap',
            'total_all',
            'snapshot_at',
        ];

        $column = in_array($sortBy, $allowedColumns, true) ? $sortBy : 'tanggal';
        $query->orderBy($column, $sortDir);

        if ($column !== 'tanggal') {
            $query->orderBy('tanggal', $sortDir);
        }

        return $query;
    }

    /**
     * 8. Story / Riwayat Scan Kempu per Periode Tanggal & Area (WPM, QC PM, Produksi, QC Proses, WFG, PAS, ENG)
     */
    public function getScanHistory(Request $request)
    {
        try {
            $baseQuery = $this->buildScanHistoryQuery($request);

            // Summary metrics pada periode & filter terpilih
            $totalScans = (clone $baseQuery)->count();
            $uniqueKempu = (clone $baseQuery)->distinct('id_kempu')->count('id_kempu');
            $forceScans = (clone $baseQuery)->where(function ($q) {
                $q->whereIn('stage', ['PRODUKSI_FORCE', 'QC_FORCE'])
                    ->orWhere('action', 'LIKE', '%[FORCE SCAN]%')
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_force_scan')) = 'true'");
            })->count();

            $byAction = (clone $baseQuery)
                ->select('action', DB::raw('COUNT(*) as total'))
                ->groupBy('action')
                ->orderByDesc('total')
                ->limit(8)
                ->get()
                ->map(fn($r) => ['action' => $r->action, 'total' => (int) $r->total])
                ->values();

            $perPage = (int) ($request->get('per_page', 25));
            if ($perPage < 5 || $perPage > 200) {
                $perPage = 25;
            }

            $paginated = $this->applyScanHistorySorting($baseQuery, $request)->paginate($perPage);

            $items = collect($paginated->items())->map(function ($h) {
                $photoUrls = $h->photo_urls ?? [];
                $photoList = [];
                foreach ($photoUrls as $k => $url) {
                    if ($url) {
                        $photoList[] = [
                            'slot'  => $k,
                            'label' => ucwords(str_replace('_', ' ', (string) $k)),
                            'url'   => $url,
                        ];
                    }
                }

                return [
                    'id'            => $h->id,
                    'id_kempu'      => $h->id_kempu,
                    'rfid'          => $h->masterKempu?->rfid ?: '-',
                    'stage'         => $h->stage,
                    'action'        => $h->action,
                    'action_result' => $h->action_result ?: 'OK',
                    'from_location' => $h->from_location ?: '-',
                    'to_location'   => $h->to_location ?: '-',
                    'reused_count'  => (int) ($h->reused_count ?? 0),
                    'condition'     => $h->condition ?: 'OK',
                    'no_po'         => $h->no_po ?: '-',
                    'operator'      => $h->operator_display_name,
                    'notes'         => $h->notes ?: '',
                    'photo_count'   => count($photoList),
                    'photos'        => $photoList,
                    'is_force'      => (
                        $h->stage === 'PRODUKSI_FORCE' ||
                        $h->stage === 'QC_FORCE' ||
                        str_contains((string) $h->action, '[FORCE SCAN]') ||
                        (is_array($h->metadata) && !empty($h->metadata['is_force_scan']))
                    ),
                    'scanned_date'  => $h->created_at ? $h->created_at->format('d/m/Y') : '-',
                    'scanned_time'  => $h->created_at ? $h->created_at->format('H:i:s') : '-',
                    'scanned_at'    => $h->created_at ? $h->created_at->format('d/m/Y H:i:s') : '-',
                    'time_ago'      => $h->created_at ? $h->created_at->diffForHumans() : '-',
                ];
            });

            return response()->json([
                'status'  => true,
                'summary' => [
                    'total_scans'  => $totalScans,
                    'unique_kempu' => $uniqueKempu,
                    'force_scans'  => $forceScans,
                    'by_action'    => $byAction,
                ],
                'data' => [
                    'items'        => $items,
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'per_page'     => $paginated->perPage(),
                    'total'        => $paginated->total(),
                    'from'         => $paginated->firstItem(),
                    'to'           => $paginated->lastItem(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memuat story scan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 9. Ekspor Story / Riwayat Scan Kempu per Periode & Area ke Excel (.xlsx)
     */
    public function exportScanHistory(Request $request): StreamedResponse
    {
        $records = $this->applyScanHistorySorting($this->buildScanHistoryQuery($request), $request)->limit(5000)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Story Scan Kempu');

        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'PT BUMI ALAM SEGAR - WAREHOUSE MANAGEMENT SYSTEM');
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('1E3A8A'));

        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', 'LAPORAN STORY / RIWAYAT SCAN KEMPU PER PERIODE & AREA');
        $sheet->getStyle('A2')->getFont()->setSize(12)->setBold(true);

        $periodLabel = ($request->filled('start_date') || $request->filled('end_date'))
            ? (($request->start_date ?: 'Awal') . ' s/d ' . ($request->end_date ?: 'Sekarang'))
            : 'Semua Tanggal';
        $stageLabel = ($request->filled('stage') && $request->stage !== 'all') ? strtoupper($request->stage) : 'SEMUA AREA';
        $uniqueCount = $records->pluck('id_kempu')->unique()->count();

        $sheet->mergeCells('A3:L3');
        $sheet->setCellValue('A3', "Periode: {$periodLabel} | Area: {$stageLabel} | Total Scan: {$records->count()} | Kempu Unik: {$uniqueCount} | Unduh: " . now()->format('d/m/Y H:i'));
        $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));

        $headers = [
            'A5' => 'No',
            'B5' => 'Waktu Scan',
            'C5' => 'ID Kempu',
            'D5' => 'Area / Stage',
            'E5' => 'Aktivitas / Aksi',
            'F5' => 'Hasil',
            'G5' => 'Dari Lokasi',
            'H5' => 'Ke Lokasi',
            'I5' => 'Siklus Reused',
            'J5' => 'No. PO',
            'K5' => 'Operator',
            'L5' => 'Catatan',
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A5:L5')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
        $sheet->getStyle('A5:L5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2563EB');
        $sheet->getStyle('A5:L5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $rowNum = 6;
        foreach ($records as $index => $h) {
            $sheet->setCellValue('A' . $rowNum, $index + 1);
            $sheet->setCellValue('B' . $rowNum, $h->created_at ? $h->created_at->format('d/m/Y H:i:s') : '-');
            $sheet->setCellValueExplicit('C' . $rowNum, $h->id_kempu, DataType::TYPE_STRING);
            $sheet->setCellValue('D' . $rowNum, $h->stage ?: '-');
            $sheet->setCellValue('E' . $rowNum, $h->action ?: '-');
            $sheet->setCellValue('F' . $rowNum, $h->action_result ?: 'OK');
            $sheet->setCellValue('G' . $rowNum, $h->from_location ?: '-');
            $sheet->setCellValue('H' . $rowNum, $h->to_location ?: '-');
            $sheet->setCellValue('I' . $rowNum, (int) ($h->reused_count ?? 0) . 'x');
            $sheet->setCellValueExplicit('J' . $rowNum, $h->no_po ?: '-', DataType::TYPE_STRING);
            $sheet->setCellValue('K' . $rowNum, $h->operator_display_name);
            $sheet->setCellValue('L' . $rowNum, $h->notes ?: '-');

            if ($rowNum % 2 == 0) {
                $sheet->getStyle('A' . $rowNum . ':L' . $rowNum)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF8FAFC');
            }
            $rowNum++;
        }

        $lastRow = $rowNum - 1;
        if ($lastRow >= 5) {
            $sheet->getStyle('A5:L' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('CBD5E1'));
            $sheet->getStyle('A6:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B6:B' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D6:D' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F6:I' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);
        foreach (range('B', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Story_Scan_Kempu_' . now()->format('Ymd_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * 10. Mengambil data Stock by Date (00:00 WIB) per area + preview stok live saat ini.
     * In Transit diatribusikan ke stok sementara area tujuan.
     */
    public function getStockByDate(Request $request)
    {
        $live = KempuStockByDateModel::computeLiveSnapshot();
        $tableReady = Schema::hasTable('kempu_stock_by_date');

        if (!$tableReady) {
            return response()->json([
                'status'      => true,
                'table_ready' => false,
                'message'     => 'Tabel kempu_stock_by_date belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.',
                'live'        => $live,
                'records'     => [],
                'summary'     => [
                    'total_days'  => 0,
                    'latest_date' => null,
                ],
            ]);
        }

        $query = KempuStockByDateModel::query();

        $isAll = $request->boolean('all') || ($request->input('all') === '1');
        if ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->input('end_date'));
        }
        if (!$isAll && !$request->filled('start_date') && !$request->filled('end_date')) {
            $query->whereDate('tanggal', '>=', Carbon::today()->subDays(29)->toDateString());
        }

        $records = $this->applyStockByDateSorting($query, $request)
            ->get()
            ->map(function (KempuStockByDateModel $row) {
                return [
                    'id'                => $row->id,
                    'tanggal'           => $row->tanggal ? $row->tanggal->format('Y-m-d') : null,
                    'tanggal_formatted' => $row->tanggal ? $row->tanggal->format('d/m/Y') : '-',
                    'snapshot_at'       => $row->snapshot_at ? $row->snapshot_at->format('d/m/Y H:i:s') : '-',
                    'qty_wpm'           => (int) $row->qty_wpm,
                    'qty_prd'           => (int) $row->qty_prd,
                    'qty_wfg'           => (int) $row->qty_wfg,
                    'qty_pas'           => (int) $row->qty_pas,
                    'qty_qc_pm'         => (int) $row->qty_qc_pm,
                    'qty_qc_proses'     => (int) $row->qty_qc_proses,
                    'qty_eng'           => (int) $row->qty_eng,
                    'qty_scrap'         => (int) $row->qty_scrap,
                    'in_transit_to_wpm' => (int) $row->in_transit_to_wpm,
                    'in_transit_to_prd' => (int) $row->in_transit_to_prd,
                    'in_transit_to_wfg' => (int) $row->in_transit_to_wfg,
                    'in_transit_to_pas' => (int) $row->in_transit_to_pas,
                    'total_in_transit'  => (int) $row->total_in_transit,
                    'total_active'      => (int) $row->total_active,
                    'total_all'         => (int) $row->total_all,
                    'source'            => $row->source ?: 'scheduler',
                ];
            })
            ->values();

        return response()->json([
            'status'      => true,
            'table_ready' => true,
            'live'        => $live,
            'records'     => $records,
            'summary'     => [
                'total_days'  => $records->count(),
                'latest_date' => $records->first()['tanggal_formatted'] ?? null,
            ],
        ]);
    }

    /**
     * 11. Trigger snapshot Stock by Date manual untuk tanggal hari ini (atau tanggal opsional).
     */
    public function syncStockByDateNow(Request $request)
    {
        if (!Schema::hasTable('kempu_stock_by_date')) {
            return response()->json([
                'status'  => false,
                'message' => 'Tabel kempu_stock_by_date belum tersedia. Jalankan php artisan migrate terlebih dahulu.',
            ], 503);
        }

        $validated = $request->validate([
            'date' => 'nullable|date',
        ]);

        $tanggal = !empty($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : Carbon::today()->toDateString();

        $record = KempuStockByDateModel::captureSnapshot($tanggal, 'manual');

        return response()->json([
            'status'  => true,
            'message' => "Snapshot Stock Kempu tanggal " . Carbon::parse($tanggal)->format('d/m/Y') . " berhasil disimpan (Total Aktif: {$record->total_active}, In Transit ke tujuan: {$record->total_in_transit}).",
            'record'  => [
                'tanggal'           => $record->tanggal ? $record->tanggal->format('Y-m-d') : $tanggal,
                'tanggal_formatted' => $record->tanggal ? $record->tanggal->format('d/m/Y') : Carbon::parse($tanggal)->format('d/m/Y'),
                'snapshot_at'       => $record->snapshot_at ? $record->snapshot_at->format('d/m/Y H:i:s') : '-',
                'qty_wpm'           => (int) $record->qty_wpm,
                'qty_prd'           => (int) $record->qty_prd,
                'qty_wfg'           => (int) $record->qty_wfg,
                'qty_pas'           => (int) $record->qty_pas,
                'qty_qc_pm'         => (int) $record->qty_qc_pm,
                'qty_qc_proses'     => (int) $record->qty_qc_proses,
                'qty_eng'           => (int) $record->qty_eng,
                'qty_scrap'         => (int) $record->qty_scrap,
                'total_in_transit'  => (int) $record->total_in_transit,
                'total_active'      => (int) $record->total_active,
                'total_all'         => (int) $record->total_all,
                'source'            => $record->source,
            ],
        ]);
    }

    /**
     * 12. Export Stock by Date (00:00 WIB) ke Excel (.xlsx).
     */
    public function exportStockByDate(Request $request)
    {
        if (!Schema::hasTable('kempu_stock_by_date')) {
            return response()->json([
                'status'  => false,
                'message' => 'Tabel kempu_stock_by_date belum tersedia.',
            ], 503);
        }

        $query = KempuStockByDateModel::query();
        $isAll = $request->boolean('all') || ($request->input('all') === '1');
        if ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->input('end_date'));
        }
        if (!$isAll && !$request->filled('start_date') && !$request->filled('end_date')) {
            $query->whereDate('tanggal', '>=', Carbon::today()->subDays(29)->toDateString());
        }

        $records = $this->applyStockByDateSorting($query, $request)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Stock Kempu By Date');

        $sheet->mergeCells('A1:Q1');
        $sheet->setCellValue('A1', 'PT BUMI ALAM SEGAR - WAREHOUSE MANAGEMENT SYSTEM');
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('1E3A8A'));

        $sheet->mergeCells('A2:Q2');
        $sheet->setCellValue('A2', 'LAPORAN STOCK KEMPU BY DATE PER AREA (SNAPSHOT 00:00 WIB)');
        $sheet->getStyle('A2')->getFont()->setSize(12)->setBold(true);

        $periodLabel = ($request->filled('start_date') || $request->filled('end_date'))
            ? (($request->start_date ?: 'Awal') . ' s/d ' . ($request->end_date ?: 'Sekarang'))
            : ($isAll ? 'Semua Tanggal' : '30 Hari Terakhir');

        $sheet->mergeCells('A3:Q3');
        $sheet->setCellValue('A3', "Periode: {$periodLabel} | Aturan: Kempu In Transit masuk ke stok sementara area tujuan | Total Hari: {$records->count()} | Unduh: " . now()->format('d/m/Y H:i'));
        $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));

        $headers = [
            'A5' => 'No',
            'B5' => 'Tanggal',
            'C5' => 'Waktu Snapshot',
            'D5' => 'WPM',
            'E5' => 'PRD',
            'F5' => 'WFG',
            'G5' => 'PAS',
            'H5' => 'QC PM',
            'I5' => 'QC Proses',
            'J5' => 'ENG Workshop',
            'K5' => 'Total Aktif',
            'L5' => 'Scrap',
            'M5' => 'Total Aset',
            'N5' => 'Transit -> WPM',
            'O5' => 'Transit -> PRD',
            'P5' => 'Transit -> WFG',
            'Q5' => 'Transit -> PAS',
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A5:Q5')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
        $sheet->getStyle('A5:Q5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F766E');
        $sheet->getStyle('A5:Q5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $rowNum = 6;
        foreach ($records as $index => $row) {
            $sheet->setCellValue('A' . $rowNum, $index + 1);
            $sheet->setCellValue('B' . $rowNum, $row->tanggal ? $row->tanggal->format('d/m/Y') : '-');
            $sheet->setCellValue('C' . $rowNum, $row->snapshot_at ? $row->snapshot_at->format('d/m/Y H:i:s') : '-');
            $sheet->setCellValue('D' . $rowNum, (int) $row->qty_wpm);
            $sheet->setCellValue('E' . $rowNum, (int) $row->qty_prd);
            $sheet->setCellValue('F' . $rowNum, (int) $row->qty_wfg);
            $sheet->setCellValue('G' . $rowNum, (int) $row->qty_pas);
            $sheet->setCellValue('H' . $rowNum, (int) $row->qty_qc_pm);
            $sheet->setCellValue('I' . $rowNum, (int) $row->qty_qc_proses);
            $sheet->setCellValue('J' . $rowNum, (int) $row->qty_eng);
            $sheet->setCellValue('K' . $rowNum, (int) $row->total_active);
            $sheet->setCellValue('L' . $rowNum, (int) $row->qty_scrap);
            $sheet->setCellValue('M' . $rowNum, (int) $row->total_all);
            $sheet->setCellValue('N' . $rowNum, (int) $row->in_transit_to_wpm);
            $sheet->setCellValue('O' . $rowNum, (int) $row->in_transit_to_prd);
            $sheet->setCellValue('P' . $rowNum, (int) $row->in_transit_to_wfg);
            $sheet->setCellValue('Q' . $rowNum, (int) $row->in_transit_to_pas);

            if ($rowNum % 2 == 0) {
                $sheet->getStyle('A' . $rowNum . ':Q' . $rowNum)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF8FAFC');
            }
            $rowNum++;
        }

        $lastRow = $rowNum - 1;
        if ($lastRow >= 5) {
            $sheet->getStyle('A5:Q' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('CBD5E1'));
            $sheet->getStyle('A6:C' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D6:Q' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);
        foreach (range('B', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Kempu_Stock_By_Date_' . now()->format('Ymd_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
