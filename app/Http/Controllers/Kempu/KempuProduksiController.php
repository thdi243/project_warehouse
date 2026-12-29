<?php

namespace App\Http\Controllers\Kempu;

use App\Http\Controllers\Controller;
use App\Models\Kempu\KempuCycleFillingModel;
use App\Models\Kempu\KempuMainModel;
use App\Models\Kempu\KempuTrackingHistoryModel;
use App\Models\Kempu\MasterKempuModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KempuProduksiController extends Controller
{
    /**
     * Konfigurasi 5 Card di Menu Produksi
     */
    public static function getCards(): array
    {
        return [
            'transfer-in-from-wpm' => [
                'key'             => 'transfer-in-from-wpm',
                'title'           => 'Transfer in from WPM',
                'subtitle'        => 'Penerimaan dari WPM',
                'status_name'     => MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM,
                'stage'           => 'PRODUKSI',
                'location'        => MasterKempuModel::LOC_PRODUKSI,
                'from_loc'        => MasterKempuModel::LOC_WPM,
                'to_loc'          => MasterKempuModel::LOC_PRODUKSI,
                'next_status'     => MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM,
                'icon'            => 'ri-arrow-left-down-line',
                'badge_color'     => 'primary',
                'btn_text'        => 'Buka Scanner Transfer In WPM',
                'target_statuses' => [
                    MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD,
                    'WPM_TRANSFER_OUT_PROD',
                    'IN_TRANSIT_PRODUKSI',
                    'Transfer Out To Produksi',
                    'Transfer Out to Produksi',
                ],
                'description'     => 'Penerimaan kempu dari WPM menuju Produksi (wajib sudah scan Transfer Out to Produksi oleh Tim WPM). Status selanjutnya diteruskan ke pengecekan QC Pre Cuci.',
            ],
            'cuci-kempu' => [
                'key'             => 'cuci-kempu',
                'title'           => 'Cuci Kempu',
                'subtitle'        => 'Pencucian & Pembersihan Kempu',
                'status_name'     => MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                'stage'           => 'PRODUKSI',
                'location'        => MasterKempuModel::LOC_PRODUKSI,
                'from_loc'        => MasterKempuModel::LOC_PRODUKSI,
                'to_loc'          => MasterKempuModel::LOC_PRODUKSI,
                'next_status'     => MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                'icon'            => 'ri-water-flash-line',
                'badge_color'     => 'info',
                'btn_text'        => 'Buka Scanner Cuci Kempu',
                'target_statuses' => [
                    MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE,
                    MasterKempuModel::STATUS_QC_PRE_CUCI_PASSED,
                    'QC_PRE_CUCI_RELEASE',
                    'QC_PRE_CUCI_PASSED',
                    'QC Pre Cuci Release',
                    'QC Pre Cuci Passed',
                    'QC Pre Cuci Lolos (OK)',
                ],
                'description'     => 'Pencucian dan pembersihan kempu yang telah dinyatakan lolos QC Pre Cuci (termasuk cuci ulang kempu kadaluarsa > H+3 setelah lolos cek ulang QC Pre Cuci tanpa menambah Reused).',
            ],
            'scan-1-filling-kempu' => [
                'key'             => 'scan-1-filling-kempu',
                'title'           => 'Filling Kempu',
                'subtitle'        => 'Pengisian Muatan Kempu',
                'status_name'     => MasterKempuModel::STATUS_PROD_FILLING_KEMPU,
                'stage'           => 'PRODUKSI',
                'location'        => MasterKempuModel::LOC_PRODUKSI,
                'from_loc'        => MasterKempuModel::LOC_PRODUKSI,
                'to_loc'          => MasterKempuModel::LOC_PRODUKSI,
                'next_status'     => MasterKempuModel::STATUS_PROD_FILLING_KEMPU,
                'icon'            => 'ri-battery-2-charge-line',
                'badge_color'     => 'success',
                'btn_text'        => 'Buka Scanner Scan 1 Filling',
                'target_statuses' => [
                    MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                    'CUCI_KEMPU_COMPLETED',
                    'Cuci Kempu Selesai',
                    MasterKempuModel::STATUS_PROD_FILLING_DRAFT,
                    'PROD_FILLING_DRAFT',
                    'FILLING_DRAFT',
                    'Filling Kempu (Draft)',
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                    'QC_AFTER_FILLING_HOLD',
                    'QC After Filling Hold',
                ],
                'description'     => 'Pengisian muatan kempu pasca pencucian (Wajib H+1 s/d H+3 dari waktu Cuci Kempu, dokumentasi Foto Before & After).',
            ],
            'transfer-out-to-wfg' => [
                'key'             => 'transfer-out-to-wfg',
                'title'           => 'Transfer Out to WFG',
                'subtitle'        => 'Pengiriman ke WFG',
                'status_name'     => MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG,
                'stage'           => 'PRODUKSI',
                'location'        => MasterKempuModel::LOC_IN_TRANSIT,
                'from_loc'        => MasterKempuModel::LOC_PRODUKSI,
                'to_loc'          => MasterKempuModel::LOC_WFG,
                'next_status'     => MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG,
                'icon'            => 'ri-arrow-right-up-line',
                'badge_color'     => 'primary',
                'btn_text'        => 'Buka Scanner Transfer Out WFG',
                'target_statuses' => [
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_PASSED,
                    'QC_AFTER_FILLING_RELEASE',
                    'QC_AFTER_FILLING_PASSED',
                    'QC After Filling Release',
                    'QC After Filling Passed',
                    'QC After Filling Lolos (OK)',
                ],
                'description'     => 'Pengeluaran kempu yang telah lolos QC After Filling dari Produksi menuju Warehouse Finished Goods (WFG).',
            ],
            'repro-kempu' => [
                'key'             => 'repro-kempu',
                'title'           => 'Repro Kempu',
                'subtitle'        => 'Pengosongan Produk Reject / Retur',
                'status_name'     => MasterKempuModel::STATUS_PROD_REPRO_KEMPU,
                'stage'           => 'PRODUKSI',
                'location'        => MasterKempuModel::LOC_PRODUKSI,
                'from_loc'        => MasterKempuModel::LOC_PRODUKSI,
                'to_loc'          => MasterKempuModel::LOC_QC_PROSES,
                'next_status'     => MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                'icon'            => 'ri-recycle-line',
                'badge_color'     => 'warning',
                'btn_text'        => 'Buka Scanner Repro Kempu',
                'target_statuses' => [
                    MasterKempuModel::STATUS_PROD_REPRO_KEMPU,
                    'PROD_REPRO_KEMPU',
                    'Prod Repro Kempu',
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO,
                    'QC_AFTER_FILLING_REPRO',
                    'QC After Filling Repro',
                    'QC After Filling Repro (Produk Reject)',
                    'REPRO',
                    MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
                    'WFG_RETUR_FROM_PAS',
                    'Retur From PAS',
                ],
                'description'     => 'Pengosongan muatan produk reject atau retur dari PAS (selagi WFG sudah scan Retur From PAS). Setelah discan, kempu diteruskan ke QC Cek Pre Cuci.',
            ],
            // 'transfer-in-from-wfg' => [
            //     'key'             => 'transfer-in-from-wfg',
            //     'title'           => 'Transfer in From WFG',
            //     'subtitle'        => 'Penerimaan Retur / Reject WFG',
            //     'status_name'     => MasterKempuModel::STATUS_PROD_TRANSFER_IN_WFG,
            //     'stage'           => 'PRODUKSI',
            //     'location'        => MasterKempuModel::LOC_PRODUKSI,
            //     'from_loc'        => MasterKempuModel::LOC_WFG,
            //     'to_loc'          => MasterKempuModel::LOC_PRODUKSI,
            //     'next_status'     => MasterKempuModel::STATUS_PROD_TRANSFER_IN_WFG,
            //     'icon'            => 'ri-reply-line',
            //     'badge_color'     => 'warning',
            //     'btn_text'        => 'Buka Scanner Transfer In WFG',
            //     'target_statuses' => [
            //         MasterKempuModel::STATUS_WFG_REJECT_PROD,
            //         'WFG_REJECT_PRODUKSI',
            //         'WFG_REJECT_TO_PROD',
            //         'Reject ke Produksi',
            //         'Transfer Out to Produksi',
            //         'IN_TRANSIT_PRODUKSI',
            //         'NTI_PRODUKSI',
            //     ],
            //     'description'     => 'Penerimaan kempu reject/retur dari WFG untuk evaluasi ulang oleh QC Proses atau pembuatan BA Scrap.',
            // ],
            'create-ba-scrap' => [
                'key'             => 'create-ba-scrap',
                'title'           => 'Create BA Scrap',
                'subtitle'        => 'Berita Acara Scrap',
                'status_name'     => MasterKempuModel::STATUS_SCRAPPED,
                'stage'           => 'PRODUKSI',
                'location'        => MasterKempuModel::LOC_PRODUKSI,
                'from_loc'        => MasterKempuModel::LOC_PRODUKSI,
                'to_loc'          => MasterKempuModel::LOC_SCRAP,
                'next_status'     => MasterKempuModel::STATUS_SCRAPPED,
                'icon'            => 'ri-delete-bin-line',
                'badge_color'     => 'danger',
                'btn_text'        => 'Buka Scanner BA Scrap',
                'target_statuses' => [
                    MasterKempuModel::STATUS_ENG_SCRAP_PROD,
                    'ENG_SCRAP_PRODUKSI',
                    'NTI_PRODUKSI',
                    'ENG_REPAIR_SCRAP',
                    'Engineering Workshop (Tidak OK / Scrap)',
                    'NOT_OK',
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_REJECT,
                    MasterKempuModel::STATUS_SCRAPPED,
                    'SCRAPPED',
                    'SCRAP',
                    'Scrap',
                ],
                'description'     => 'Pembuatan Berita Acara (BA) Scrap untuk kempu rusak permanen yang dinyatakan Scrap oleh Engineering Workshop / QC.',
            ],
        ];
    }

    /**
     * Cek apakah request mencoba mengakses / mengirim proses Force Scan Produksi.
     */
    private static function isForceRequest(Request $request, string $cardKey = ''): bool
    {
        $normCard = strtolower(trim($cardKey));
        if ($normCard !== '' && str_contains($normCard, 'force')) {
            return true;
        }

        if (
            $request->filled('force_target') ||
            $request->filled('target_status') ||
            $request->boolean('is_force_scan') ||
            $request->boolean('is_force')
        ) {
            return true;
        }

        return false;
    }

    /**
     * Helper: Susun daftar card Produksi beserta daftar kempu yang sedang pending di tiap stasiun.
     */
    private static function buildCardsWithPending(): array
    {
        $cards = self::getCards();

        foreach ($cards as $key => &$card) {
            $pendingItems = MasterKempuModel::getPendingItemsByStatuses(
                $card['target_statuses'] ?? [],
                $key !== 'create-ba-scrap',
                true
            );
            $card['pending_items'] = $pendingItems;
            $card['count']         = count($pendingItems);
        }
        unset($card);

        return $cards;
    }

    /**
     * API: Get Data Card Produksi dan Jumlah Pending
     */
    public function cardsApi()
    {
        $cards = self::buildCardsWithPending();

        $totalProduksi = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_PRODUKSI)
                ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->where('status', '!=', 'nonaktif')->count();

        return response()->json([
            'status' => true,
            'data'   => [
                'total_in_produksi' => $totalProduksi,
                'cards'             => array_values($cards),
            ],
        ]);
    }

    /**
     * API: Get daftar kempu pending untuk satu stasiun scan Produksi.
     */
    public function pendingApi($cardKey)
    {
        $cards = self::getCards();
        if (!array_key_exists($cardKey, $cards)) {
            return response()->json([
                'status'  => false,
                'message' => 'Pilihan proses Produksi tidak valid.',
                'data'    => [],
            ], 404);
        }

        $card = $cards[$cardKey];
        $pendingItems = MasterKempuModel::getPendingItemsByStatuses(
            $card['target_statuses'] ?? [],
            $cardKey !== 'create-ba-scrap',
            true
        );

        return response()->json([
            'status' => true,
            'data'   => [
                'key'           => $cardKey,
                'title'         => $card['title'],
                'count'         => count($pendingItems),
                'pending_items' => $pendingItems,
            ],
        ]);
    }

    /**
     * Halaman Hub Index Menu Produksi (Cards)
     */
    public function index()
    {
        $cards = self::buildCardsWithPending();

        $totalProduksi = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_PRODUKSI);
        })->count();

        return view('kempu.produksi.index', compact('cards', 'totalProduksi'));
    }

    /**
     * Halaman Scanner Khusus Card di Produksi
     */
    public function scan($cardKey)
    {
        if (str_contains(strtolower((string) $cardKey), 'force')) {
            if (request()->expectsJson()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Fitur Force Scan Produksi telah dinonaktifkan. Gunakan alur scan normal sesuai SOP.',
                ], 403);
            }
            return redirect()->route('kempu.produksi.index')->with('error', 'Fitur Force Scan Produksi telah dinonaktifkan.');
        }

        $cards = self::getCards();

        if (!array_key_exists($cardKey, $cards)) {
            return redirect()->route('kempu.produksi.index')->with('error', 'Pilihan proses Produksi tidak valid.');
        }

        $card = $cards[$cardKey];
        $pendingItems = MasterKempuModel::getPendingItemsByStatuses(
            $card['target_statuses'] ?? [],
            $cardKey !== 'create-ba-scrap',
            true
        );
        $canManualInput = MasterKempuModel::canManualInput();

        return view('kempu.produksi.scan', compact('card', 'cards', 'canManualInput', 'pendingItems'));
    }

    /**
     * Memeriksa riwayat waktu Cuci Kempu dan menghitung selisih hari (H+X)
     * Aturan SOP:
     * - Wajib H+1 setelah Cuci Kempu baru bisa di-Filling (H+0 belum bisa)
     * - Maksimal H+3 setelah Cuci Kempu. Jika > H+3 maka kadaluarsa, status kembali ke QC_PRE_CUCI_PENDING
     *   untuk cek ulang oleh Tim QC sebelum dicuci ulang (cuci ulang tidak menambah Reused).
     */
    public static function getCuciKempuTiming($kempu): array
    {
        // 1. Cari riwayat Cuci Kempu Produksi terbaru dari tracking history
        $cuciLog = KempuTrackingHistoryModel::where(function ($q) use ($kempu) {
            $q->where('kempu_master_id', $kempu->id)
                ->orWhere('id_kempu', $kempu->id_kempu);
        })
            ->whereIn('stage', ['PRODUKSI', 'PRODUKSI_FORCE'])
            ->where('action_result', '!=', 'EXPIRED_CUCI')
            ->where(function ($q) {
                $q->where('action', 'Cuci Kempu')
                    ->orWhere('action', 'LIKE', 'Cuci Kempu%')
                    ->orWhere('action', 'LIKE', '%Cuci Kempu Selesai%');
            })
            ->latest('id')
            ->first();

        $cuciAt = null;
        if ($cuciLog && $cuciLog->created_at) {
            $cuciAt = Carbon::parse($cuciLog->created_at);
        } elseif (
            $kempu->main?->last_action &&
            stripos($kempu->main->last_action, 'cuci') !== false &&
            stripos($kempu->main->last_action, 'pre cuci') === false &&
            stripos($kempu->main->last_action, 'expired') === false &&
            $kempu->main->last_scanned_at
        ) {
            $cuciAt = Carbon::parse($kempu->main->last_scanned_at);
        } elseif ($kempu->main?->last_scanned_at && in_array($kempu->main->current_status, [
            MasterKempuModel::STATUS_CUCI_KEMPU_COMPLETED,
            MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
            'PROD_CUCI_KEMPU',
            'CUCI_KEMPU_COMPLETED',
            'Cuci Kempu Selesai',
        ])) {
            $cuciAt = Carbon::parse($kempu->main->last_scanned_at);
        } elseif ($kempu->main?->updated_at && in_array($kempu->main->current_status, [
            MasterKempuModel::STATUS_CUCI_KEMPU_COMPLETED,
            MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
            'PROD_CUCI_KEMPU',
            'CUCI_KEMPU_COMPLETED',
            'Cuci Kempu Selesai',
        ])) {
            $cuciAt = Carbon::parse($kempu->main->updated_at);
        }

        if (!$cuciAt) {
            return [
                'has_cuci'       => false,
                'cuci_at'        => null,
                'cuci_date'      => '-',
                'diff_days'      => null,
                'h_label'        => '-',
                'earliest_date'  => '-',
                'max_date'       => '-',
                'status'         => 'NO_CUCI',
                'is_valid_time'  => false,
                'message'        => "Data riwayat Cuci Kempu untuk '{$kempu->id_kempu}' tidak ditemukan. Kempu wajib melalui proses Cuci Kempu terlebih dahulu.",
            ];
        }

        $now          = Carbon::now();
        $earliestAt   = $cuciAt->copy()->addHours(24);
        $maxAt        = $cuciAt->copy()->addHours(72);
        $diffHours    = (int) $cuciAt->diffInHours($now, false);
        $diffDays     = (int) floor(max(0, $diffHours) / 24);
        $earliestDate = $earliestAt->format('d/m/Y H:i');
        $maxDate      = $maxAt->format('d/m/Y H:i');
        $cuciDateStr  = $cuciAt->format('d/m/Y H:i');

        if ($now->lt($earliestAt)) {
            // Belum genap +24 jam dari waktu cuci
            $remainMin   = max(1, (int) $now->diffInMinutes($earliestAt));
            $remainHours = intdiv($remainMin, 60);
            $remainM     = $remainMin % 60;
            $remainText  = $remainHours > 0
                ? "{$remainHours} jam" . ($remainM > 0 ? " {$remainM} menit" : '')
                : "{$remainM} menit";

            return [
                'has_cuci'       => true,
                'cuci_at'        => $cuciAt->toDateTimeString(),
                'cuci_date'      => $cuciDateStr,
                'diff_days'      => $diffDays,
                'h_label'        => 'H+0 (< 24 Jam)',
                'earliest_date'  => $earliestDate,
                'max_date'       => $maxDate,
                'status'         => 'TOO_EARLY',
                'is_valid_time'  => false,
                'alert_type'     => 'warning',
                'alert_title'    => 'Belum Waktunya Filling (+24 Jam)',
                'message'        => "Kempu dicuci pada {$cuciDateStr} (kurang {$remainText} lagi untuk genap 24 jam). Filling baru dapat dilakukan mulai {$earliestDate} s/d {$maxDate} (Wajib +24 jam / H+1 s/d H+3).",
            ];
        } elseif ($now->gt($maxAt)) {
            // > 72 jam / H+3 (kadaluarsa -> kembali ke QC Pre Cuci Pending)
            return [
                'has_cuci'       => true,
                'cuci_at'        => $cuciAt->toDateTimeString(),
                'cuci_date'      => $cuciDateStr,
                'diff_days'      => $diffDays,
                'h_label'        => "H+{$diffDays} (Kadaluarsa > 72 Jam / H+3)",
                'earliest_date'  => $earliestDate,
                'max_date'       => $maxDate,
                'status'         => 'EXPIRED',
                'is_valid_time'  => false,
                'alert_type'     => 'warning',
                'alert_title'    => 'Masa Higienis Kadaluarsa (> H+3)',
                'message'        => "Masa higienis Cuci Kempu kadaluarsa (> 72 jam / H+3, dicuci {$cuciDateStr}, batas {$maxDate}). Kempu dialihkan ke " . MasterKempuModel::formatStatusLabel(MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING) . " dan wajib dicek ulang Pre Cuci oleh Tim QC terlebih dahulu sebelum dicuci ulang.",
            ];
        } else {
            // +24 jam s/d +72 jam (H+1 s/d H+3, Memenuhi syarat)
            return [
                'has_cuci'       => true,
                'cuci_at'        => $cuciAt->toDateTimeString(),
                'cuci_date'      => $cuciDateStr,
                'diff_days'      => $diffDays,
                'h_label'        => "H+{$diffDays} ({$diffHours} jam)",
                'earliest_date'  => $earliestDate,
                'max_date'       => $maxDate,
                'status'         => 'VALID',
                'is_valid_time'  => true,
                'message'        => null,
            ];
        }
    }

    /**
     * Cek apakah suatu status merupakan status selesai Cuci Kempu.
     */
    public static function isCuciKempuStatus(?string $status): bool
    {
        $status = trim((string) $status);
        if ($status === '') {
            return false;
        }

        foreach ([
            MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
            MasterKempuModel::STATUS_CUCI_KEMPU_COMPLETED,
            'PROD_CUCI_KEMPU',
            'CUCI_KEMPU_COMPLETED',
            'Cuci Kempu Selesai',
        ] as $st) {
            if (strcasecmp($status, $st) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah kempu sedang dalam siklus Cuci Ulang pasca kadaluarsa (> H+3),
     * sehingga saat scan Cuci Kempu ulang nanti nilai reused_count TIDAK bertambah (+0).
     */
    public static function isExpiredCuciRewash($kempu): bool
    {
        if (!$kempu || !$kempu->id) {
            return false;
        }

        $lastExpiredLog = KempuTrackingHistoryModel::where(function ($q) use ($kempu) {
            $q->where('kempu_master_id', $kempu->id)
                ->orWhere('id_kempu', $kempu->id_kempu);
        })
            ->where(function ($q) {
                $q->where('action_result', 'EXPIRED_CUCI')
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_expired_cuci_rewash')) = 'true'");
            })
            ->latest('id')
            ->first();

        if (!$lastExpiredLog) {
            return false;
        }

        $resolvedAfterExpired = KempuTrackingHistoryModel::where(function ($q) use ($kempu) {
            $q->where('kempu_master_id', $kempu->id)
                ->orWhere('id_kempu', $kempu->id_kempu);
        })
            ->where('id', '>', $lastExpiredLog->id)
            ->where('action_result', '!=', 'EXPIRED_CUCI')
            ->whereIn('stage', ['PRODUKSI', 'PRODUKSI_FORCE'])
            ->where(function ($aq) {
                $aq->where('action', 'Cuci Kempu')
                    ->orWhere('action', 'LIKE', 'Cuci Kempu%')
                    ->orWhere('action', 'LIKE', '%Cuci Kempu Selesai%')
                    ->orWhere('action', 'LIKE', '%Filling Kempu%')
                    ->orWhere('action', 'LIKE', '%Transfer in from WPM%');
            })
            ->exists();

        return !$resolvedAfterExpired;
    }

    /**
     * Sinkronisasi otomatis: jika kempu berstatus PROD_CUCI_KEMPU dan sudah lewat H+3 (EXPIRED),
     * pindahkan state ke QC_PRE_CUCI_PENDING tanpa menambah reused_count dan catat di history.
     * Mengembalikan true jika status baru saja ditransisikan ke QC_PRE_CUCI_PENDING.
     */
    public static function syncExpiredCuciStatus($kempu, bool $fromScheduler = false): bool
    {
        if (!$kempu || !$kempu->main) {
            return false;
        }

        if (strcasecmp($kempu->status ?? '', 'nonaktif') === 0) {
            return false;
        }

        $currentStatus = trim($kempu->main->current_status ?? '');
        if (!self::isCuciKempuStatus($currentStatus)) {
            return false;
        }

        $timing = self::getCuciKempuTiming($kempu);
        if (($timing['status'] ?? '') !== 'EXPIRED') {
            return false;
        }

        DB::transaction(function () use ($kempu, $currentStatus, $timing, $fromScheduler) {
            $kempu->main->update([
                'current_status'   => MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                'current_location' => MasterKempuModel::LOC_PRODUKSI,
                'last_action'      => 'Expired Cuci Kempu (> H+3) - Menunggu QC Pre Cuci',
                'last_scanned_at'  => now(),
            ]);

            KempuTrackingHistoryModel::create([
                'kempu_master_id' => $kempu->id,
                'id_kempu'        => $kempu->id_kempu,
                'stage'           => 'PRODUKSI',
                'action'          => 'Expired Cuci Kempu (> H+3) - QC Pre Cuci',
                'action_result'   => 'EXPIRED_CUCI',
                'from_location'   => MasterKempuModel::LOC_PRODUKSI,
                'to_location'     => MasterKempuModel::LOC_QC_PROSES,
                'reused_count'    => (int)($kempu->main->reused_count ?? 0),
                'condition'       => $kempu->main->condition ?? 'OK',
                'notes'           => "Masa higienis Cuci Kempu kadaluarsa ({$timing['h_label']}, cuci terakhir {$timing['cuci_date']}). Status dikembalikan ke " . MasterKempuModel::formatStatusLabel(MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING) . " untuk pengecekan ulang oleh Tim QC (cuci ulang tidak menambah Reused).",
                'metadata'        => [
                    'is_expired_cuci_rewash' => true,
                    'auto_schedule'          => $fromScheduler,
                    'previous_status'        => $currentStatus,
                    'cuci_date'              => $timing['cuci_date'] ?? null,
                    'diff_days'              => $timing['diff_days'] ?? null,
                ],
                'created_by'      => Auth::id(),
            ]);
        });

        $kempu->main->refresh();
        return true;
    }

    /**
     * Validasi alur kempu untuk card tertentu di Produksi
     */
    public static function validateProduksiFlow($kempu, string $cardKey): array
    {
        $result = self::evaluateProduksiFlow($kempu, $cardKey);
        if (empty($result['valid']) && !empty($result['message']) && ($result['status_code'] ?? null) !== 403) {
            $latestStatus = trim((string) ($kempu->main?->current_status ?? $kempu->current_status ?? ''));
            $result['message'] = MasterKempuModel::appendNormalizedStatus((string) $result['message'], $latestStatus);
        }

        return $result;
    }

    /**
     * Evaluasi inti alur kempu untuk card tertentu di Produksi
     */
    private static function evaluateProduksiFlow($kempu, string $cardKey): array
    {
        $currentStatus   = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $currentLocation = trim($kempu->main?->current_location ?? $kempu->current_location ?? '');
        $idKempu         = $kempu->id_kempu;

        // Fitur Force Scan Produksi dinonaktifkan
        if (str_contains(strtolower($cardKey), 'force')) {
            return [
                'valid'       => false,
                'status_code' => 403,
                'message'     => 'Fitur Force Scan Produksi telah dinonaktifkan. Gunakan alur scan normal sesuai SOP.',
            ];
        }

        if ($cardKey !== 'create-ba-scrap') {
            if (strcasecmp($currentStatus, MasterKempuModel::STATUS_SCRAPPED) === 0 || strcasecmp($kempu->status ?? '', 'nonaktif') === 0) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah berstatus SCRAP / Nonaktif dan tidak dapat diproses lagi.",
                ];
            }
        } else {
            // Khusus Create BA Scrap:
            // Jika kempu sudah berstatus nonaktif (BA Scrap sudah pernah dibuat dan dinonaktifkan):
            if (strcasecmp($kempu->status ?? '', 'nonaktif') === 0) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah berstatus NONAKTIF (BA Scrap sudah pernah dibuat sebelumnya).",
                ];
            }
        }

        $cards = self::getCards();
        if (!isset($cards[$cardKey])) {
            return ['valid' => false, 'message' => 'Tipe proses Produksi tidak valid.'];
        }

        // Jika kempu berstatus PROD_CUCI_KEMPU dan sudah > H+3, otomatis alihkan ke QC_PRE_CUCI_PENDING
        $justExpired     = self::syncExpiredCuciStatus($kempu);
        $currentStatus   = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $currentLocation = trim($kempu->main?->current_location ?? $kempu->current_location ?? '');
        $isExpiredRewash = $justExpired || self::isExpiredCuciRewash($kempu);

        $card = $cards[$cardKey];
        $allowedStatuses = $card['target_statuses'];

        $isMatch = false;
        foreach ($allowedStatuses as $st) {
            if (strcasecmp($currentStatus, $st) === 0) {
                $isMatch = true;
                break;
            }
        }

        // Khusus Create BA Scrap: izinkan juga jika master kempu berstatus scrap/damaged
        if ($cardKey === 'create-ba-scrap') {
            if (in_array(strtolower($kempu->status ?? ''), ['scrap', 'damaged'])) {
                $isMatch = true;
            }
        }

        // Khusus Filling Kempu: jika kempu kadaluarsa (> H+3) dan belum selesai proses cek QC Pre Cuci + cuci ulang,
        // selalu tampilkan notifikasi expired yang jelas agar Produksi mengarahkannya ke Tim QC Pre Cuci dulu.
        if ($cardKey === 'scan-1-filling-kempu' && $isExpiredRewash) {
            if (in_array(strtoupper($currentStatus), [
                MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD,
                'QC_PRE_CUCI_PENDING',
                'QC_PRE_CUCI_HOLD',
            ])) {
                return [
                    'valid'       => false,
                    'alert_type'  => 'warning',
                    'alert_title' => 'Masa Higienis Kadaluarsa (> H+3)',
                    'message'     => 'Masa higienis Cuci Kempu kadaluarsa (> H+3). Status kempu telah dikembalikan ke ' . MasterKempuModel::formatStatusLabel(MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING) . ' — wajib dicek ulang Pre Cuci oleh Tim QC terlebih dahulu sebelum dicuci ulang.',
                ];
            }

            if (in_array(strtoupper($currentStatus), [
                MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE,
                MasterKempuModel::STATUS_QC_PRE_CUCI_PASSED,
                'QC_PRE_CUCI_RELEASE',
                'QC_PRE_CUCI_PASSED',
            ])) {
                return [
                    'valid'       => false,
                    'alert_type'  => 'warning',
                    'alert_title' => 'Perlu Cuci Ulang Terlebih Dahulu',
                    'message'     => 'Kempu pasca kadaluarsa (> H+3) sudah lolos QC Pre Cuci. Silakan lakukan scan Cuci Kempu ulang terlebih dahulu (tidak menambah Reused) sebelum proses Filling.',
                ];
            }
        }

        // Khusus Cuci Kempu:
        // - Jika masih PROD_CUCI_KEMPU (H+0 s/d H+3): tolak karena duplikat (masa higienis masih berlaku).
        // - Jika sudah expired (> H+3) dan dikembalikan ke QC_PRE_CUCI_PENDING: wajib dicek QC Pre Cuci dulu.
        if ($cardKey === 'cuci-kempu') {
            if (self::isCuciKempuStatus($currentStatus)) {
                $timing       = self::getCuciKempuTiming($kempu);
                $hLabel       = $timing['h_label'] ?? "H+{$timing['diff_days']}";
                $cuciDateStr  = $timing['cuci_date'] ?? '-';
                $maxDate      = $timing['max_date'] ?? '-';
                $earliestDate = $timing['earliest_date'] ?? '-';

                return [
                    'valid'       => false,
                    'alert_type'  => 'warning',
                    'alert_title' => 'Kempu Sudah Dicuci',
                    'message'     => "Kempu sudah scan Cuci Kempu pada {$cuciDateStr} ({$hLabel}), masa higienis masih berlaku hingga {$maxDate}. Silakan lanjutkan ke tahap Filling Kempu (mulai {$earliestDate}, H+1 s/d H+3).",
                ];
            }

            if ($isExpiredRewash && in_array(strtoupper($currentStatus), [
                MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD,
                'QC_PRE_CUCI_PENDING',
                'QC_PRE_CUCI_HOLD',
            ])) {
                return [
                    'valid'       => false,
                    'alert_type'  => 'warning',
                    'alert_title' => 'Masa Higienis Kadaluarsa (> H+3)',
                    'message'     => 'Masa higienis Cuci Kempu kadaluarsa (> H+3). Kempu wajib dicek ulang Pre Cuci oleh Tim QC terlebih dahulu sebelum dapat dicuci ulang.',
                ];
            }
        }

        // Cek Duplikat Scan di Produksi agar pesan mengarahkan ke tahap selanjutnya dengan jelas
        $cleanStatus = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '_', $currentStatus));
        $lastAction  = trim((string) ($kempu->main?->last_action ?? ''));

        if ($cardKey === 'transfer-in-from-wpm') {
            if (in_array($cleanStatus, ['PROD_TRANSFER_IN_FROM_WPM', 'PROD_TRANSFER_IN_WPM', 'PROD_RECEIVED', 'TRANSFER_IN_FROM_WPM'], true)) {
                return [
                    'valid'   => false,
                    'message' => 'Flow Salah! Kempu sudah scan Transfer In from WPM. Silakan lanjutkan ke tahap Cek Incoming & Pre Cuci oleh Tim QC.',
                ];
            }

            if ($cleanStatus === 'QC_PRE_CUCI_PENDING') {
                if (stripos($lastAction, 'repro') !== false) {
                    return [
                        'valid'   => false,
                        'message' => 'Flow Salah! Kempu sudah scan Repro Kempu. Silakan lanjutkan ke tahap Cek Incoming & Pre Cuci oleh Tim QC.',
                    ];
                }

                if ($isExpiredRewash || stripos($lastAction, 'expired') !== false) {
                    return [
                        'valid'   => false,
                        'message' => 'Flow Salah! Kempu sudah berada di Produksi (masa higienis Cuci kadaluarsa > H+3). Silakan lanjutkan ke tahap Cek Incoming & Pre Cuci oleh Tim QC.',
                    ];
                }

                return [
                    'valid'   => false,
                    'message' => 'Flow Salah! Kempu sudah scan Transfer In from WPM. Silakan lanjutkan ke tahap Cek Incoming & Pre Cuci oleh Tim QC.',
                ];
            }
        } elseif ($cardKey === 'scan-1-filling-kempu') {
            if (in_array($cleanStatus, ['PROD_FILLING_KEMPU', 'SCAN1_FILLED', 'SCAN_1_FILLED', 'SCAN_1_FILLING_KEMPU', 'QC_AFTER_FILLING_PENDING'], true)) {
                return [
                    'valid'   => false,
                    'message' => 'Flow Salah! Kempu sudah scan Filling Kempu. Silakan lanjutkan ke tahap Cek After Filling oleh Tim QC.',
                ];
            }
        } elseif ($cardKey === 'transfer-out-to-wfg') {
            if (in_array($cleanStatus, ['PROD_TRANSFER_OUT_TO_WFG', 'PROD_TRANSFER_OUT_WFG', 'IN_TRANSIT_WFG', 'TRANSFER_OUT_TO_WFG'], true)) {
                return [
                    'valid'   => false,
                    'message' => 'Flow Salah! Kempu sudah scan Transfer Out to WFG. Silakan lanjutkan ke tahap Transfer In From Produksi oleh Tim WFG.',
                ];
            }
        } elseif ($cardKey === 'repro-kempu') {
            if ($cleanStatus === 'QC_PRE_CUCI_PENDING' && stripos($lastAction, 'repro') !== false) {
                return [
                    'valid'   => false,
                    'message' => 'Flow Salah! Kempu sudah scan Repro Kempu. Silakan lanjutkan ke tahap Cek Incoming & Pre Cuci oleh Tim QC.',
                ];
            }
        }

        if (!$isMatch) {
            $flowMsg = MasterKempuModel::getNextRequiredStepMessage($currentStatus, $currentLocation);
            if ($flowMsg) {
                return [
                    'valid'   => false,
                    'message' => $flowMsg,
                ];
            }

            return [
                'valid'   => false,
                'message' => "Flow Salah! Kempu belum scan {$card['title']} oleh Tim terkait.",
            ];
        }

        // Pengecekan Waktu Khusus untuk Scan Filling Kempu (Wajib H+1 s/d H+3 dari Cuci Kempu)
        if ($cardKey === 'scan-1-filling-kempu') {
            $isDraftOrQcHold = (
                strcasecmp($currentStatus, MasterKempuModel::STATUS_PROD_FILLING_DRAFT) === 0 ||
                str_contains(strtoupper($currentStatus), 'FILLING_DRAFT') ||
                strcasecmp($currentStatus, MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD) === 0 ||
                str_contains(strtoupper($currentStatus), 'AFTER_FILLING_HOLD')
            );
            // Jika kempu baru pertama kali masuk filling (bukan kelanjutan draft / melengkapi foto pasca QC Hold), wajib validasi jeda waktu cuci (H+1 s/d H+3)
            if (!$isDraftOrQcHold) {
                $timing = self::getCuciKempuTiming($kempu);
                if (!$timing['is_valid_time']) {
                    return [
                        'valid'       => false,
                        'alert_type'  => $timing['alert_type'] ?? 'warning',
                        'alert_title' => $timing['alert_title'] ?? 'Belum Waktunya Filling',
                        'message'     => $timing['message'],
                    ];
                }
            }
        }

        return ['valid' => true, 'message' => null];
    }

    /**
     * Lookup Barcode / RFID saat di-scan di Produksi
     */
    public function lookup(Request $request)
    {
        $idKempu = strtoupper(trim($request->input('id_kempu', $request->input('barcode', ''))));
        $cardKey = $request->input('card_key', $request->input('card', ''));

        if (self::isForceRequest($request, (string) $cardKey)) {
            return response()->json([
                'status'  => false,
                'message' => 'Fitur Force Scan Produksi telah dinonaktifkan. Gunakan alur scan normal sesuai SOP.',
            ], 403);
        }

        if (!$idKempu || !$cardKey) {
            return response()->json([
                'status'  => false,
                'message' => 'Parameter barcode atau tipe proses tidak lengkap.',
            ], 400);
        }

        $cards = self::getCards();
        if (!isset($cards[$cardKey])) {
            return response()->json([
                'status'  => false,
                'message' => 'Tipe proses Produksi tidak valid.',
            ], 400);
        }

        $card = $cards[$cardKey];

        $kempu = MasterKempuModel::with('main')
            ->where('id_kempu', $idKempu)
            ->orWhere('rfid', $idKempu)
            ->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu '{$idKempu}' tidak ditemukan dalam database Master Kempu. Harap daftarkan kempu terlebih dahulu di WPM.",
            ], 404);
        }

        if (!$kempu->main) {
            $kempu->main()->create([
                'id_kempu'         => $kempu->id_kempu,
                'current_location' => MasterKempuModel::LOC_WPM,
                'current_status'   => $kempu->status ?? MasterKempuModel::STATUS_REGISTERED,
                'reused_count'     => 0,
                'max_reused'       => 21,
                'condition'        => 'OK',
            ]);
            $kempu->load('main');
        }

        $flowValidation = self::validateProduksiFlow($kempu, $cardKey);

        $isManual = $request->boolean('is_manual') || $request->input('input_type') === 'manual';
        if ($isManual) {
            $callerRole = strtolower(trim($request->input('operator_role', $request->input('user_role', ''))));
            $isAuthorized = MasterKempuModel::canManualInput();
            if ($callerRole && $callerRole === 'operator' && !auth()->user()) {
                $isAuthorized = false;
            } elseif ($callerRole && $callerRole !== 'operator') {
                $isAuthorized = true;
            }

            if (!$isAuthorized) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Akses ditolak: Operator tidak memiliki izin untuk mengetik ID kempu secara manual. Wajib menggunakan pemindai kamera/barcode.',
                ], 403);
            }
        }

        $currentReusedCount = (int)($kempu->main->reused_count ?? 0);
        $rawCurrentStatus   = trim($kempu->main?->current_status ?? '');

        $isFillingDraft = (
            strcasecmp($rawCurrentStatus, MasterKempuModel::STATUS_PROD_FILLING_DRAFT) === 0 ||
            str_contains(strtoupper($rawCurrentStatus), 'FILLING_DRAFT')
        );
        $isQcAfterFillingHold = (
            strcasecmp($rawCurrentStatus, MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD) === 0 ||
            str_contains(strtoupper($rawCurrentStatus), 'AFTER_FILLING_HOLD')
        );
        $isContinuingFilling = ($isFillingDraft || $isQcAfterFillingHold);

        $currentCycleFilling = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
            ->where('reused_count', $currentReusedCount)
            ->first();

        $cycleFilling = $currentCycleFilling;
        if (!$cycleFilling || empty($cycleFilling->no_po)) {
            $cycleFillingWithPo = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
                ->where('reused_count', $currentReusedCount)
                ->whereNotNull('no_po')
                ->where('no_po', '!=', '')
                ->first();
            if ($cycleFillingWithPo) {
                $cycleFilling = $cycleFillingWithPo;
            }
        }

        $latestFilledCycle = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
            ->whereNotNull('no_po')
            ->where('no_po', '!=', '')
            ->latest('id')
            ->first();

        // Nomor PO/SPB tetap tampil di area WPM, Retur WFG, Pre Cuci, hingga Cuci, dan baru di-reset saat Filling Kempu
        $cycleNoPo = $currentCycleFilling?->no_po
            ?: ($cycleFilling?->no_po
                ?: ($kempu->main?->no_po
                    ?: ($latestFilledCycle?->no_po
                        ?: ($kempu->no_spb ?? ''))));

        if (empty($cycleNoPo)) {
            $lastTracking = KempuTrackingHistoryModel::where('kempu_master_id', $kempu->id)
                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.no_po')) IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.no_po')) != ''")
                ->latest('id')
                ->first();
            if ($lastTracking && !empty($lastTracking->metadata['no_po'])) {
                $cycleNoPo = $lastTracking->metadata['no_po'];
            }
        }

        // Resolusi foto-foto siklus filling saat ini:
        // Jika scan Filling baru (dari PROD_CUCI_KEMPU, bukan melanjutkan Draft / pasca QC Hold),
        // mulai slot foto dari kosong agar foto siklus sebelumnya tidak terbawa ke siklus baru (+1 Reused).
        $isNewFillingCycle = ($cardKey === 'scan-1-filling-kempu' && !$isContinuingFilling);
        if ($isNewFillingCycle) {
            $sourceCycle = null;
            $fb1 = $fb2 = $fb3 = $fb4 = null;
            $fa1 = $fa2 = $fa3 = $fa4 = null;
        } else {
            $sourceCycle = $currentCycleFilling ?? $cycleFilling;
            $fb1 = $sourceCycle?->foto_before_1 ?: ($sourceCycle?->foto_1 ?: ($kempu->main?->foto_before_1 ?: $kempu->main?->foto_1));
            $fb2 = $sourceCycle?->foto_before_2 ?: ($sourceCycle?->foto_2 ?: ($kempu->main?->foto_before_2 ?: $kempu->main?->foto_2));
            $fb3 = $sourceCycle?->foto_before_3 ?: ($sourceCycle?->foto_3 ?: ($kempu->main?->foto_before_3 ?: $kempu->main?->foto_3));
            $fb4 = $sourceCycle?->foto_before_4 ?: ($sourceCycle?->foto_4 ?: ($kempu->main?->foto_before_4 ?: $kempu->main?->foto_4));

            $fa1 = $sourceCycle?->foto_after_1 ?: ($kempu->main?->foto_after_1);
            $fa2 = $sourceCycle?->foto_after_2 ?: ($kempu->main?->foto_after_2);
            $fa3 = $sourceCycle?->foto_after_3 ?: ($kempu->main?->foto_after_3);
            $fa4 = $sourceCycle?->foto_after_4 ?: ($kempu->main?->foto_after_4);
        }

        $isExpiredRewash     = self::isExpiredCuciRewash($kempu);
        // Penambahan +1 Reused dilakukan saat Filling Kempu siklus baru (bukan saat Cuci Kempu, dan tidak dobel saat melanjutkan Draft/QC Hold)
        $willIncrementReused = ($flowValidation['valid'] && $cardKey === 'scan-1-filling-kempu' && !$isContinuingFilling);

        return response()->json([
            'status' => true,
            'data'   => [
                'id'                    => $kempu->id,
                'id_kempu'              => $kempu->id_kempu,
                'rfid'                  => $kempu->rfid ?? '-',
                'current_location'      => $kempu->main->current_location ?? 'PRODUKSI',
                'current_status'        => $kempu->main->current_status ?? '-',
                'current_status_label'  => MasterKempuModel::formatStatusLabel($kempu->main->current_status ?? '-'),
                'reused_count'          => $currentReusedCount,
                'target_reused_count'   => $willIncrementReused ? min(21, $currentReusedCount + 1) : $currentReusedCount,
                'will_increment_reused' => $willIncrementReused,
                'is_continuing_filling' => $isContinuingFilling,
                'is_expired_rewash'     => $isExpiredRewash,
                'max_reused'            => (int)($kempu->main->max_reused ?? 21),
                'no_po'                 => $cycleNoPo,
                'cycle_photos'          => [
                    'foto_before_1' => MasterKempuModel::resolvePhotoUrl($fb1),
                    'foto_before_2' => MasterKempuModel::resolvePhotoUrl($fb2),
                    'foto_before_3' => MasterKempuModel::resolvePhotoUrl($fb3),
                    'foto_before_4' => MasterKempuModel::resolvePhotoUrl($fb4),
                    'foto_after_1'  => MasterKempuModel::resolvePhotoUrl($fa1),
                    'foto_after_2'  => MasterKempuModel::resolvePhotoUrl($fa2),
                    'foto_after_3'  => MasterKempuModel::resolvePhotoUrl($fa3),
                    'foto_after_4'  => MasterKempuModel::resolvePhotoUrl($fa4),
                    'foto_1'        => MasterKempuModel::resolvePhotoUrl($fb1),
                    'foto_2'        => MasterKempuModel::resolvePhotoUrl($fb2),
                    'foto_3'        => MasterKempuModel::resolvePhotoUrl($fb3),
                    'foto_4'        => MasterKempuModel::resolvePhotoUrl($fb4),
                ],
                'is_filling_draft'      => $isFillingDraft,
                'draft_no_po'           => $isFillingDraft ? ($currentCycleFilling?->no_po ?: ($kempu->main?->no_po ?: '')) : '',
                'condition'             => $kempu->main->condition ?? 'OK',
                'has_barcode'           => (bool)($sourceCycle?->has_barcode ?? $kempu->main?->has_barcode ?? true),
                'has_rfid'              => (bool)($sourceCycle?->has_rfid ?? $kempu->main?->has_rfid ?? true),
                'has_nti'               => (bool)($cycleFilling?->has_nti ?? $kempu->main?->has_nti ?? true),
                'card_title'            => $card['title'],
                'is_force_scan'         => false,
                'is_flow_valid'         => $flowValidation['valid'],
                'flow_error'            => $flowValidation['message'],
                'flow_alert_type'       => $flowValidation['alert_type'] ?? 'error',
                'flow_alert_title'      => $flowValidation['alert_title'] ?? 'Flow Salah!',
                'cuci_info'             => in_array($cardKey, ['scan-1-filling-kempu', 'cuci-kempu']) ? self::getCuciKempuTiming($kempu) : null,
            ],
        ]);
    }

    /**
     * Konfirmasi Eksekusi Aksi Produksi
     */
    public function confirm(Request $request)
    {
        $idKempu = strtoupper(trim($request->input('id_kempu', $request->input('barcode', ''))));
        $cardKey = $request->input('card_key', $request->input('card', ''));
        $notes   = trim($request->input('notes', ''));
        $isManual = $request->boolean('is_manual');

        if ($isManual) {
            $callerRole = strtolower(trim($request->input('operator_role', $request->input('user_role', ''))));
            $isAuthorized = MasterKempuModel::canManualInput();
            if ($callerRole && $callerRole === 'operator' && !auth()->user()) {
                $isAuthorized = false;
            } elseif ($callerRole && $callerRole !== 'operator') {
                $isAuthorized = true;
            }

            if (!$isAuthorized) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Akses ditolak: Operator tidak memiliki izin untuk mengonfirmasi transaksi dari pengetikan ID manual.',
                ], 403);
            }

            if (!str_contains($notes, '[Input Manual]')) {
                $notes = $notes ? $notes . ' [Input Manual]' : '[Input Manual]';
            }
        }

        if (self::isForceRequest($request, (string) $cardKey)) {
            return response()->json([
                'status'  => false,
                'message' => 'Fitur Force Scan Produksi telah dinonaktifkan. Gunakan alur scan normal sesuai SOP.',
            ], 403);
        }

        if (!$idKempu || !$cardKey) {
            return response()->json([
                'status'  => false,
                'message' => 'Parameter ID kempu atau proses tidak lengkap.',
            ], 400);
        }

        $cards = self::getCards();
        if (!isset($cards[$cardKey])) {
            return response()->json([
                'status'  => false,
                'message' => 'Tipe proses Produksi tidak valid.',
            ], 400);
        }

        $card = $cards[$cardKey];

        $kempu = MasterKempuModel::with('main')->where('id_kempu', $idKempu)->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu '{$idKempu}' tidak ditemukan.",
            ], 404);
        }

        // Validasi alur
        $flowValidation = self::validateProduksiFlow($kempu, $cardKey);
        if (!$flowValidation['valid']) {
            return response()->json([
                'status'  => false,
                'message' => $flowValidation['message'],
            ], $flowValidation['status_code'] ?? 422);
        }

        $currentStatus = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $currentReused = (int)($kempu->main?->reused_count ?? 0);
        $fromLocation  = $kempu->main?->current_location ?? $card['from_loc'];
        $toLocation    = $card['to_loc'];
        $nextStatus    = $card['next_status'];
        $condition     = $kempu->main?->condition ?? 'OK';
        $actionTitle   = $card['title'];
        $actionResult  = 'OK';
        $resultMessage = "Aksi '{$card['title']}' untuk kempu {$idKempu} berhasil diproses.";

        // Logika khusus per Card
        if ($cardKey === 'scan-1-filling-kempu') {
            $isDraft = $request->boolean('is_draft');
            $noPo    = trim($request->input('no_po', ''));
            if (!$noPo) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Nomor PO (no_po) wajib diisi untuk proses Filling Kempu.',
                ], 422);
            }

            // Cek apakah ini kelanjutan Draft Filling / revisi foto pasca QC After Filling Hold
            $isContinuingFilling = (
                strcasecmp($currentStatus, MasterKempuModel::STATUS_PROD_FILLING_DRAFT) === 0 ||
                str_contains(strtoupper($currentStatus), 'FILLING_DRAFT') ||
                strcasecmp($currentStatus, MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD) === 0 ||
                str_contains(strtoupper($currentStatus), 'AFTER_FILLING_HOLD')
            );

            // Penambahan +1 Reused terjadi di Filling Kempu (hanya sekali pada awal siklus filling baru, tidak dobel saat lanjut Draft/QC Hold)
            if (!$isContinuingFilling) {
                $currentReused = min(21, $currentReused + 1);
            }

            $existingCycle = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
                ->where('reused_count', $currentReused)
                ->first();

            $photoKeys = [
                'foto_before_1', 'foto_before_2', 'foto_before_3', 'foto_before_4',
                'foto_after_1', 'foto_after_2', 'foto_after_3', 'foto_after_4'
            ];

            // Validasi ukuran setiap foto yang diunggah
            foreach ($photoKeys as $pKey) {
                if ($request->hasFile($pKey)) {
                    $file = $request->file($pKey);
                    if ($file->getSize() > 2 * 1024 * 1024) {
                        $label = ucwords(str_replace('_', ' ', $pKey));
                        return response()->json([
                            'status'  => false,
                            'message' => "Ukuran {$label} melebihi batas maksimal 2MB.",
                        ], 422);
                    }
                }
            }

            // Simpan foto yang baru diunggah:
            // - Prioritas 1: path foto eksternal yang sudah disimpan fisik di storage repo production (photo_paths)
            // - Prioritas 2: file upload langsung ke server Warehouse (fallback / upload langsung dari web Warehouse)
            $uploadedPhotos = [];
            $incomingPhotoPaths = $request->input('photo_paths', []);
            if (!is_array($incomingPhotoPaths)) {
                $incomingPhotoPaths = [];
            }

            $sanitizeExternalPath = static function ($value): ?string {
                if (!is_string($value)) {
                    return null;
                }
                $val = trim($value);
                if ($val === '' || str_contains($val, '..') || str_contains($val, '\\')) {
                    return null;
                }
                return $val;
            };

            foreach ($photoKeys as $pKey) {
                if ($request->hasFile($pKey)) {
                    $uploadedPhotos[$pKey] = $request->file($pKey)->store('kempu/filling', 'public');
                } elseif (isset($incomingPhotoPaths[$pKey])) {
                    $cleanPath = $sanitizeExternalPath($incomingPhotoPaths[$pKey]);
                    if ($cleanPath !== null) {
                        $uploadedPhotos[$pKey] = $cleanPath;
                    }
                } elseif (is_string($request->input($pKey))) {
                    $cleanPath = $sanitizeExternalPath($request->input($pKey));
                    if ($cleanPath !== null) {
                        $uploadedPhotos[$pKey] = $cleanPath;
                    }
                }
            }

            // Kompatibilitas mundur: jika foto dikirim dengan key foto_1..4
            for ($i = 1; $i <= 4; $i++) {
                if (!isset($uploadedPhotos["foto_before_{$i}"])) {
                    if ($request->hasFile("foto_{$i}")) {
                        $uploadedPhotos["foto_before_{$i}"] = $request->file("foto_{$i}")->store('kempu/filling', 'public');
                    } elseif (isset($incomingPhotoPaths["foto_{$i}"])) {
                        $cleanPath = $sanitizeExternalPath($incomingPhotoPaths["foto_{$i}"]);
                        if ($cleanPath !== null) {
                            $uploadedPhotos["foto_before_{$i}"] = $cleanPath;
                        }
                    }
                }
            }

            // Susun status foto akhir (gabungan foto baru dan arsip foto sebelumnya jika melanjutkan siklus yang sama)
            $finalPhotos = [];
            foreach ($photoKeys as $pKey) {
                if (isset($uploadedPhotos[$pKey])) {
                    $finalPhotos[$pKey] = $uploadedPhotos[$pKey];
                } elseif ($isContinuingFilling) {
                    $prevPhoto = $existingCycle?->{$pKey} ?? $kempu->main?->{$pKey};
                    if (!$prevPhoto && str_starts_with($pKey, 'foto_before_')) {
                        $idx = substr($pKey, -1);
                        $prevPhoto = $existingCycle?->{"foto_{$idx}"} ?? $kempu->main?->{"foto_{$idx}"};
                    }
                    $finalPhotos[$pKey] = $prevPhoto;
                } else {
                    $finalPhotos[$pKey] = null;
                }
            }

            // Jika Konfirmasi Selesai (Bukan Draft): Wajib seluruh 8 foto terisi (4 Before & 4 After)
            if (!$isDraft) {
                $missingBefore = [];
                $missingAfter  = [];
                for ($i = 1; $i <= 4; $i++) {
                    if (empty($finalPhotos["foto_before_{$i}"])) {
                        $missingBefore[] = "Before {$i}";
                    }
                    if (empty($finalPhotos["foto_after_{$i}"])) {
                        $missingAfter[] = "After {$i}";
                    }
                }

                $allMissing = array_merge($missingBefore, $missingAfter);
                if (!empty($allMissing)) {
                    return response()->json([
                        'status'         => false,
                        'is_incomplete'  => true,
                        'missing_photos' => $allMissing,
                        'missing_before' => $missingBefore,
                        'missing_after'  => $missingAfter,
                        'message'        => 'Dokumentasi foto belum lengkap! Seluruh 8 foto (4 Before & 4 After) wajib terisi. Foto yang belum diunggah: ' . implode(', ', $allMissing) . '. Anda dapat menggunakan tombol Simpan Sementara (Draft) jika pengisian belum selesai.',
                    ], 422);
                }

                $nextStatus    = MasterKempuModel::STATUS_PROD_FILLING_KEMPU;
                $toLocation    = MasterKempuModel::LOC_PRODUKSI;
                $condition     = 'OK';
                $actionResult  = 'OK';
                $actionTitle   = 'Filling Kempu';
                $reusedInfo    = !$isContinuingFilling
                    ? "Siklus Reused bertambah menjadi {$currentReused}/21x."
                    : "Siklus Reused: {$currentReused}/21x.";
                $resultMessage = "Scan Filling Kempu (PO: {$noPo}) selesai. Seluruh 8 foto Before & After telah lengkap. {$reusedInfo} Kempu siap untuk pemeriksaan QC After Filling.";
            } else {
                // Simpan Sementara / Draft Filling
                $nextStatus    = MasterKempuModel::STATUS_PROD_FILLING_DRAFT;
                $toLocation    = MasterKempuModel::LOC_PRODUKSI;
                $condition     = 'OK';
                $actionResult  = 'DRAFT';
                $actionTitle   = 'Filling Kempu (Simpan Sementara / Draft)';
                $reusedInfo    = !$isContinuingFilling
                    ? "Siklus Reused bertambah menjadi {$currentReused}/21x."
                    : "Siklus Reused tetap {$currentReused}/21x.";
                $resultMessage = "Data Filling Kempu (PO: {$noPo}) berhasil disimpan sementara (Draft). {$reusedInfo} Kempu dapat discan ulang setelah pengisian selesai untuk melengkapi foto.";
            }
        } elseif ($cardKey === 'cuci-kempu') {
            $isExpiredRewash = self::isExpiredCuciRewash($kempu);
            // Cuci Kempu TIDAK menambah siklus Reused (+1 Reused dilakukan saat scan Filling Kempu)
            $nextStatus   = MasterKempuModel::STATUS_PROD_CUCI_KEMPU;
            $toLocation   = MasterKempuModel::LOC_PRODUKSI;
            $condition    = 'OK';
            $actionResult = 'OK';
            if ($isExpiredRewash) {
                $actionTitle   = 'Cuci Kempu Ulang (Expired > H+3)';
                $resultMessage = "Cuci Kempu ulang (pasca kadaluarsa > H+3) berhasil diselesaikan. Siklus Reused tetap {$currentReused}/21x. Kempu siap untuk proses Filling pada H+1 s/d H+3.";
            } else {
                $resultMessage = "Cuci Kempu berhasil diselesaikan (Siklus Reused saat ini: {$currentReused}/21x). Kempu siap untuk proses Filling pada H+1 s/d H+3 (+1 Reused saat Filling).";
            }
        } elseif ($cardKey === 'create-ba-scrap') {
            $nextStatus    = MasterKempuModel::STATUS_SCRAPPED;
            $toLocation    = MasterKempuModel::LOC_SCRAP;
            $condition     = 'NOT_OK';
            $actionResult  = 'BA_SCRAP';
            $resultMessage = "Berita Acara (BA) Scrap berhasil dibuat di Produksi. Status kempu resmi menjadi NONAKTIF (Scrap).";
        } elseif ($cardKey === 'transfer-in-from-wpm') {
            $nextStatus    = MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING;
            $toLocation    = MasterKempuModel::LOC_PRODUKSI;
            $actionResult  = 'RECEIVED';
            $resultMessage = "Kempu berhasil diterima di Produksi (Transfer In). Menunggu pengecekan QC Pre Cuci.";
        } elseif ($cardKey === 'transfer-in-from-wfg') {
            $nextStatus    = MasterKempuModel::STATUS_PROD_TRANSFER_IN_WFG;
            $toLocation    = MasterKempuModel::LOC_PRODUKSI;
            $actionResult  = 'RECEIVED';
            $resultMessage = "Kempu retur/reject dari WFG berhasil diterima di Produksi (Transfer In). Menunggu evaluasi QC.";
        } elseif ($cardKey === 'transfer-out-to-wfg') {
            $nextStatus    = MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG;
            $toLocation    = MasterKempuModel::LOC_WFG;
            $actionResult  = 'TRANSFERRED';
            $resultMessage = "Kempu berhasil di-Transfer Out dari Produksi menuju WFG (Status: Dalam Perjalanan / In Transit).";
        } elseif ($cardKey === 'repro-kempu') {
            $nextStatus    = MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING;
            $toLocation    = MasterKempuModel::LOC_QC_PROSES;
            $condition     = 'OK';
            $actionResult  = 'REPRO_COMPLETED';
            $actionTitle   = 'Repro Kempu (Kirim ke QC Pre Cuci)';
            $resultMessage = "Proses Repro Kempu {$idKempu} selesai. Kempu berhasil diteruskan ke QC Cek Pre Cuci.";
        }

        DB::beginTransaction();
        try {
            // Identitas Operator dari berbagai portal (Production, Warehouse, dll)
            $operatorName  = trim($request->input('operator_name', $request->input('user_name', '')));
            $operatorEmail = trim($request->input('operator_email', $request->input('user_email', '')));
            $operatorRole  = trim($request->input('operator_role', $request->input('user_role', '')));
            $operatorNik   = trim($request->input('operator_nik', $request->input('user_nik', '')));
            $appSource     = $request->input('app_source', Auth::check() ? 'warehouse' : 'production');

            // Cek apakah user juga terdaftar di tabel users Warehouse berdasarkan EMAIL (BUKAN ID integer karena tabel user berbeda!)
            $warehouseUser = $operatorEmail ? User::where('email', $operatorEmail)->first() : null;

            if (empty($operatorName)) {
                $operatorName = $warehouseUser?->nama_lengkap
                    ?? $warehouseUser?->username
                    ?? (Auth::user()?->nama_lengkap ?? Auth::user()?->username ?? Auth::user()?->name ?? 'Operator Produksi');
            }

            // created_by HANYA diisi jika user terverifikasi ada di tabel users Warehouse (via Auth::check() atau email match).
            $creatorId = $warehouseUser?->id ?? (Auth::check() ? Auth::id() : null);

            // Jika prosesnya Transfer Out to WFG, lokasi kempu wajib diset ke IN_TRANSIT
            // (belum masuk stok fisik WFG sampai di-Transfer In oleh WFG)
            $isTransferOutToWfg = ($cardKey === 'transfer-out-to-wfg');
            $targetLocation = $isTransferOutToWfg ? MasterKempuModel::LOC_IN_TRANSIT : $toLocation;

            $mainPayload = [
                'current_status'   => $nextStatus,
                'current_location' => $targetLocation,
                'reused_count'     => $currentReused,
                'condition'        => $condition,
                'last_scanned_at'  => now(),
                'last_action'      => $actionTitle,
            ];

            if ($cardKey === 'scan-1-filling-kempu') {
                $hasBarcode = filter_var($request->input('has_barcode', $existingCycle?->has_barcode ?? $kempu->main?->has_barcode ?? true), FILTER_VALIDATE_BOOLEAN);
                $hasRfid    = filter_var($request->input('has_rfid', $existingCycle?->has_rfid ?? $kempu->main?->has_rfid ?? true), FILTER_VALIDATE_BOOLEAN);
                $hasNti     = filter_var($request->input('has_nti', $existingCycle?->has_nti ?? $kempu->main?->has_nti ?? true), FILTER_VALIDATE_BOOLEAN);

                $mainPayload['no_po']         = $noPo;
                $mainPayload['foto_before_1'] = $finalPhotos['foto_before_1'];
                $mainPayload['foto_before_2'] = $finalPhotos['foto_before_2'];
                $mainPayload['foto_before_3'] = $finalPhotos['foto_before_3'];
                $mainPayload['foto_before_4'] = $finalPhotos['foto_before_4'];
                $mainPayload['foto_after_1']  = $finalPhotos['foto_after_1'];
                $mainPayload['foto_after_2']  = $finalPhotos['foto_after_2'];
                $mainPayload['foto_after_3']  = $finalPhotos['foto_after_3'];
                $mainPayload['foto_after_4']  = $finalPhotos['foto_after_4'];

                // Kompatibilitas mundur dengan legacy foto_1..4
                $mainPayload['foto_1']        = $finalPhotos['foto_before_1'];
                $mainPayload['foto_2']        = $finalPhotos['foto_before_2'];
                $mainPayload['foto_3']        = $finalPhotos['foto_before_3'];
                $mainPayload['foto_4']        = $finalPhotos['foto_before_4'];

                $mainPayload['has_barcode']   = $hasBarcode;
                $mainPayload['has_rfid']      = $hasRfid;
                $mainPayload['has_nti']       = $hasNti;

                // Simpan / perbarui arsip siklus filling kempu per nilai reused_count
                KempuCycleFillingModel::updateOrCreate(
                    [
                        'kempu_master_id' => $kempu->id,
                        'reused_count'    => $currentReused,
                    ],
                    [
                        'id_kempu'       => $kempu->id_kempu,
                        'no_po'          => $noPo,
                        'foto_before_1'  => $finalPhotos['foto_before_1'],
                        'foto_before_2'  => $finalPhotos['foto_before_2'],
                        'foto_before_3'  => $finalPhotos['foto_before_3'],
                        'foto_before_4'  => $finalPhotos['foto_before_4'],
                        'foto_after_1'   => $finalPhotos['foto_after_1'],
                        'foto_after_2'   => $finalPhotos['foto_after_2'],
                        'foto_after_3'   => $finalPhotos['foto_after_3'],
                        'foto_after_4'   => $finalPhotos['foto_after_4'],
                        'foto_1'         => $finalPhotos['foto_before_1'],
                        'foto_2'         => $finalPhotos['foto_before_2'],
                        'foto_3'         => $finalPhotos['foto_before_3'],
                        'foto_4'         => $finalPhotos['foto_before_4'],
                        'is_draft'       => $isDraft,
                        'has_barcode'    => $hasBarcode,
                        'has_rfid'       => $hasRfid,
                        'has_nti'        => $hasNti,
                        'filled_at'      => $isDraft ? ($existingCycle?->filled_at ?? now()) : now(),
                        'created_by'     => $creatorId ?? Auth::id(),
                    ]
                );
            } elseif ($cardKey === 'cuci-kempu') {
                // Saat masuk ke siklus pencucian baru, nomor PO & foto dari siklus sebelumnya tetap tersimpan
                // sampai operator resmi melakukan proses Scan 1 Filling Kempu yang baru.
                $nextCycleFilling = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
                    ->where('reused_count', $currentReused)
                    ->first();

                if ($nextCycleFilling && $nextCycleFilling->no_po) {
                    $mainPayload['no_po'] = $nextCycleFilling->no_po;
                }
                // Pertahankan no_po sebelumnya jika siklus baru belum di-filling
                $mainPayload['has_barcode'] = (bool)($nextCycleFilling?->has_barcode ?? $kempu->main?->has_barcode ?? true);
                $mainPayload['has_rfid']    = (bool)($nextCycleFilling?->has_rfid ?? $kempu->main?->has_rfid ?? true);
                $mainPayload['has_nti']     = (bool)($nextCycleFilling?->has_nti ?? $kempu->main?->has_nti ?? true);
            }

            if (!$kempu->main) {
                $mainPayload['id_kempu']   = $kempu->id_kempu;
                $mainPayload['max_reused'] = 21;
                $kempu->main()->create($mainPayload);
            } else {
                $kempu->main->update($mainPayload);
            }

            // Update data master kempu (kempu_master)
            // Keputusan resmi SCRAP dan penonaktifan kempu berada di tangan Produksi saat scan Create BA Scrap
            $masterUpdate = [
                'updated_by' => $creatorId,
            ];
            if ($cardKey === 'create-ba-scrap' || $nextStatus === MasterKempuModel::STATUS_SCRAPPED) {
                $masterUpdate['status']     = 'nonaktif';
                $masterUpdate['keterangan'] = $notes ?: 'Berita Acara Scrap (Nonaktif) oleh Produksi';
            }
            $kempu->update($masterUpdate);

            $trackingMetadata = [
                'app_source'     => $appSource,
                'operator_name'  => $operatorName,
                'operator_email' => $operatorEmail ?: null,
                'operator_role'  => $operatorRole ?: null,
                'operator_nik'   => $operatorNik ?: null,
                'portal_user_id' => $request->input('portal_user_id', $request->input('operator_id', $request->input('user_id'))),
                'is_force_scan'  => false,
                'input_method'   => $isManual ? 'MANUAL' : 'SCANNER',
                'is_manual'      => $isManual,
            ];

            if ($cardKey === 'scan-1-filling-kempu') {
                $trackingMetadata['no_po']    = $noPo;
                $trackingMetadata['is_draft'] = $isDraft;
                $trackingMetadata['photos']   = $finalPhotos;
            }

            KempuTrackingHistoryModel::create([
                'kempu_master_id' => $kempu->id,
                'id_kempu'        => $kempu->id_kempu,
                'stage'           => 'PRODUKSI',
                'action'          => $actionTitle,
                'action_result'   => $actionResult,
                'from_location'   => $fromLocation,
                'to_location'     => $toLocation,
                'reused_count'    => $currentReused,
                'condition'       => $condition,
                'notes'           => $notes ?: null,
                'metadata'        => $trackingMetadata,
                'created_by'      => $creatorId,
            ]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => $resultMessage,
                'data'    => [
                    'id_kempu'      => $kempu->id_kempu,
                    'new_status'    => $nextStatus,
                    'new_location'  => $targetLocation,
                    'reused_count'  => $currentReused,
                    'new_condition' => $condition,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memproses konfirmasi Produksi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Halaman Web Report Scan Kempu Produksi
     */
    public function report(Request $request)
    {
        $cards = self::getCards();
        return view('kempu.produksi.report', compact('cards'));
    }

    /**
     * API: Statistik KPI untuk Report Produksi Kempu
     */
    public function reportStatsApi(Request $request)
    {
        $today = today();
        $stages = ['PRODUKSI', 'PRODUKSI_FORCE'];
        $baseHistory = KempuTrackingHistoryModel::whereIn('stage', $stages);

        $totalToday = (clone $baseHistory)->whereDate('created_at', $today)->count();
        $totalAll   = (clone $baseHistory)->count();

        // 1. Transfer In WPM
        $transferInWpmQuery = KempuTrackingHistoryModel::whereIn('stage', $stages)
            ->where('action', 'like', '%Transfer in from WPM%');
        $totalTransferInWpmToday = (clone $transferInWpmQuery)->whereDate('created_at', $today)->count();
        $totalTransferInWpmAll   = (clone $transferInWpmQuery)->count();

        // 2. Cuci Kempu
        $cuciQuery = KempuTrackingHistoryModel::whereIn('stage', $stages)
            ->where('action', 'like', '%Cuci Kempu%');
        $totalCuciToday = (clone $cuciQuery)->whereDate('created_at', $today)->count();
        $totalCuciAll   = (clone $cuciQuery)->count();

        // 3. Filling Kempu
        $fillingQuery = KempuTrackingHistoryModel::whereIn('stage', $stages)
            ->where(function ($q) {
                $q->where('action', 'like', '%Filling Kempu%')
                    ->orWhere('action', 'like', '%Scan 1 Filling%');
            });
        $totalFillingToday = (clone $fillingQuery)->whereDate('created_at', $today)->count();
        $totalFillingAll   = (clone $fillingQuery)->count();

        // 4. Transfer Out to WFG
        $transferOutWfgQuery = KempuTrackingHistoryModel::whereIn('stage', $stages)
            ->where('action', 'like', '%Transfer Out to WFG%');
        $totalTransferOutWfgToday = (clone $transferOutWfgQuery)->whereDate('created_at', $today)->count();
        $totalTransferOutWfgAll   = (clone $transferOutWfgQuery)->count();

        // 5. Transfer In from WFG (Retur)
        $transferInWfgQuery = KempuTrackingHistoryModel::whereIn('stage', $stages)
            ->where('action', 'like', '%Transfer in from WFG%');
        $totalTransferInWfgToday = (clone $transferInWfgQuery)->whereDate('created_at', $today)->count();
        $totalTransferInWfgAll   = (clone $transferInWfgQuery)->count();

        // 6. Create BA Scrap
        $scrapQuery = KempuTrackingHistoryModel::whereIn('stage', $stages)
            ->where(function ($q) {
                $q->where('action', 'like', '%BA Scrap%')
                    ->orWhere('action_result', 'BA_SCRAP');
            });
        $totalScrapToday = (clone $scrapQuery)->whereDate('created_at', $today)->count();
        $totalScrapAll   = (clone $scrapQuery)->count();

        // 7. Repro Kempu
        $reproQuery = KempuTrackingHistoryModel::whereIn('stage', $stages)
            ->where(function ($q) {
                $q->where('action', 'like', '%Repro Kempu%')
                    ->orWhere('action_result', 'REPRO_COMPLETED');
            });
        $totalReproToday = (clone $reproQuery)->whereDate('created_at', $today)->count();
        $totalReproAll   = (clone $reproQuery)->count();

        // 8. Force Scan Produksi
        $forceScanQuery = KempuTrackingHistoryModel::where(function ($q) {
            $q->where('stage', 'PRODUKSI_FORCE')
                ->orWhere('action', 'like', '%[FORCE SCAN]%')
                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_force_scan')) = 'true'");
        });
        $totalForceToday = (clone $forceScanQuery)->whereDate('created_at', $today)->count();
        $totalForceAll   = (clone $forceScanQuery)->count();

        // 9. Total Kempu Saat Ini di Produksi
        $totalCurrentProduksi = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_PRODUKSI)
                ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->count();

        // 10. Warning Reused
        $totalWarningReused = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_PRODUKSI)
                ->where('reused_count', '>=', 18)
                ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->count();

        // 11. General Metrics (All Kempu Se-Pabrik)
        $totalAllKempu = MasterKempuModel::count();
        $totalAllScrap = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_status', MasterKempuModel::STATUS_SCRAPPED)
                ->orWhere('current_location', MasterKempuModel::LOC_SCRAP);
        })->count();
        $totalAllActive = max(0, $totalAllKempu - $totalAllScrap);

        $totalWithPhotos = MasterKempuModel::whereHas('main', function ($q) {
            $q->whereNotNull('foto_1')
                ->orWhereNotNull('foto_2')
                ->orWhereNotNull('foto_3')
                ->orWhereNotNull('foto_4');
        })->orWhereHas('cycleFillings', function ($q) {
            $q->whereNotNull('foto_1')
                ->orWhereNotNull('foto_2')
                ->orWhereNotNull('foto_3')
                ->orWhereNotNull('foto_4');
        })->count();

        $locationsCount = [
            'WPM'                  => MasterKempuModel::whereHas('main', fn($q) => $q->where('current_location', MasterKempuModel::LOC_WPM))->count(),
            'QC_PM'                => MasterKempuModel::whereHas('main', fn($q) => $q->where('current_location', MasterKempuModel::LOC_QC_PM))->count(),
            'PRODUKSI'             => $totalCurrentProduksi,
            'QC_PROSES'            => MasterKempuModel::whereHas('main', fn($q) => $q->where('current_location', MasterKempuModel::LOC_QC_PROSES))->count(),
            'WFG'                  => MasterKempuModel::whereHas('main', fn($q) => $q->where('current_location', MasterKempuModel::LOC_WFG))->count(),
            'WAREHOUSE_PAS'        => MasterKempuModel::whereHas('main', fn($q) => $q->where('current_location', MasterKempuModel::LOC_PAS))->count(),
            'ENGINEERING_WORKSHOP' => MasterKempuModel::whereHas('main', fn($q) => $q->where('current_location', MasterKempuModel::LOC_ENG))->count(),
            'IN_TRANSIT'           => MasterKempuModel::whereHas('main', fn($q) => $q->where('current_location', MasterKempuModel::LOC_IN_TRANSIT))->count(),
            'SCRAP'                => $totalAllScrap,
        ];

        return response()->json([
            'status' => true,
            'data'   => [
                'total_current_produksi'        => $totalCurrentProduksi,
                'total_today'                   => $totalToday,
                'total_all'                     => $totalAll,
                'total_transfer_in_wpm_today'   => $totalTransferInWpmToday,
                'total_transfer_in_wpm_all'     => $totalTransferInWpmAll,
                'total_cuci_today'              => $totalCuciToday,
                'total_cuci_all'                => $totalCuciAll,
                'total_filling_today'           => $totalFillingToday,
                'total_filling_all'             => $totalFillingAll,
                'total_transfer_out_wfg_today'  => $totalTransferOutWfgToday,
                'total_transfer_out_wfg_all'    => $totalTransferOutWfgAll,
                'total_repro_today'             => $totalReproToday,
                'total_repro_all'               => $totalReproAll,
                'total_transfer_in_wfg_today'   => $totalTransferInWfgToday,
                'total_transfer_in_wfg_all'     => $totalTransferInWfgAll,
                'total_scrap_today'             => $totalScrapToday,
                'total_scrap_all'               => $totalScrapAll,
                'total_force_today'             => $totalForceToday,
                'total_force_all'               => $totalForceAll,
                'total_warning_reused'          => $totalWarningReused,
                // General Metrics (All Kempu)
                'total_all_kempu'               => $totalAllKempu,
                'total_all_active'              => $totalAllActive,
                'total_all_scrap'               => $totalAllScrap,
                'total_all_with_photos'         => $totalWithPhotos,
                'locations_count'               => $locationsCount,
            ],
        ]);
    }

    /**
     * API: Data Report Produksi Kempu (Server-side Pagination & Filtering)
     */
    public function reportDataApi(Request $request)
    {
        $viewMode = $request->input('view_mode', 'history'); // 'history' | 'current' | 'all'
        $perPage  = min(100, max(5, (int) $request->input('per_page', 20)));

        // =========================================================================
        // VIEW MODE: ALL / GENERAL (Semua Kempu Se-Pabrik untuk General Tracking)
        // =========================================================================
        if ($viewMode === 'all' || $viewMode === 'general') {
            $query = MasterKempuModel::query()->with([
                'main',
                'latestCycleFilling',
                'createdBy:id,username,nama_lengkap',
            ]);

            // Filter Lokasi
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

            // Filter Status / Alur
            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $statusFilter = $request->status_filter;
                $query->whereHas('main', function ($q) use ($statusFilter) {
                    $q->where('current_status', $statusFilter);
                });
            }

            // Filter Reused
            if ($request->filled('reused_status') && $request->reused_status !== 'all') {
                $query->whereHas('main', function ($q) use ($request) {
                    if ($request->reused_status === 'warning') {
                        $q->whereBetween('reused_count', [18, 20]);
                    } elseif ($request->reused_status === 'max') {
                        $q->where('reused_count', '>=', 21);
                    } elseif ($request->reused_status === 'normal') {
                        $q->where('reused_count', '<', 18);
                    }
                });
            }

            // Filter Kondisi
            if ($request->filled('condition') && $request->condition !== 'all') {
                $cond = $request->condition;
                $query->whereHas('main', fn($q) => $q->where('condition', $cond));
            }

            // Filter Memiliki Foto Filling
            if ($request->filled('has_photo') && $request->has_photo !== 'all') {
                if ($request->has_photo === 'yes') {
                    $query->where(function ($q) {
                        $q->whereHas('main', function ($mq) {
                            $mq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4')
                                ->orWhereNotNull('foto_before_1')
                                ->orWhereNotNull('foto_after_1');
                        })->orWhereHas('cycleFillings', function ($cq) {
                            $cq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4')
                                ->orWhereNotNull('foto_before_1')
                                ->orWhereNotNull('foto_after_1');
                        });
                    });
                } elseif ($request->has_photo === 'no') {
                    $query->whereDoesntHave('main', function ($mq) {
                        $mq->whereNotNull('foto_1')
                            ->orWhereNotNull('foto_2')
                            ->orWhereNotNull('foto_3')
                            ->orWhereNotNull('foto_4')
                            ->orWhereNotNull('foto_before_1')
                            ->orWhereNotNull('foto_after_1');
                    })->whereDoesntHave('cycleFillings', function ($cq) {
                        $cq->whereNotNull('foto_1')
                            ->orWhereNotNull('foto_2')
                            ->orWhereNotNull('foto_3')
                            ->orWhereNotNull('foto_4')
                            ->orWhereNotNull('foto_before_1')
                            ->orWhereNotNull('foto_after_1');
                    });
                }
            }

            // Filter Pencarian
            if ($request->filled('search')) {
                $s = trim($request->search);
                $query->where(function ($q) use ($s) {
                    $q->where('kempu_master.id_kempu', 'like', "%{$s}%")
                        ->orWhere('kempu_master.rfid', 'like', "%{$s}%")
                        ->orWhere('kempu_master.no_spb', 'like', "%{$s}%")
                        ->orWhere('kempu_master.keterangan', 'like', "%{$s}%")
                        ->orWhereHas('main', function ($mq) use ($s) {
                            $mq->where('no_po', 'like', "%{$s}%")
                                ->orWhere('current_location', 'like', "%{$s}%")
                                ->orWhere('current_status', 'like', "%{$s}%");
                        })
                        ->orWhereHas('cycleFillings', function ($cq) use ($s) {
                            $cq->where('no_po', 'like', "%{$s}%");
                        });
                    if (is_numeric($s)) {
                        $q->orWhere('kempu_master.id', (int)$s);
                    }
                });
            }

            $summary = MasterKempuModel::buildMasterReportSummary($query);

            $sortBy    = $request->input('sort_by', 'last_scanned_at');
            $sortOrder = $request->input('sort_order', 'desc');
            MasterKempuModel::applyMasterReportSorting($query, $sortBy, $sortOrder);

            $paginated = $query->orderByDesc('kempu_master.id')->paginate($perPage);

            return response()->json([
                'status'     => true,
                'view_mode'  => 'all',
                'summary'    => $summary,
                'data'       => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'total'        => $paginated->total(),
                    'per_page'     => $paginated->perPage(),
                ],
            ]);
        }

        // =========================================================================
        // VIEW MODE: CURRENT (Hanya Kempu di Area Produksi Saat Ini)
        // =========================================================================
        if ($viewMode === 'current') {
            // Data kempu yang saat ini berada di lokasi PRODUKSI (kecuali scrapped)
            $query = MasterKempuModel::whereHas('main', function ($q) {
                $q->where('current_location', MasterKempuModel::LOC_PRODUKSI)
                    ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
            })->with(['main', 'latestCycleFilling', 'createdBy:id,username,nama_lengkap']);

            if ($request->filled('search')) {
                $s = trim($request->search);
                $query->where(function ($q) use ($s) {
                    $q->where('kempu_master.id_kempu', 'like', "%{$s}%")
                        ->orWhere('kempu_master.rfid', 'like', "%{$s}%")
                        ->orWhere('kempu_master.no_spb', 'like', "%{$s}%")
                        ->orWhere('kempu_master.keterangan', 'like', "%{$s}%")
                        ->orWhereHas('main', function ($mq) use ($s) {
                            $mq->where('no_po', 'like', "%{$s}%");
                        })
                        ->orWhereHas('cycleFillings', function ($cq) use ($s) {
                            $cq->where('no_po', 'like', "%{$s}%");
                        });
                    if (is_numeric($s)) {
                        $q->orWhere('kempu_master.id', (int)$s);
                    }
                });
            }

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $statusFilter = $request->status_filter;
                $query->whereHas('main', function ($q) use ($statusFilter) {
                    $q->where('current_status', $statusFilter);
                });
            }

            if ($request->filled('reused_status')) {
                $query->whereHas('main', function ($q) use ($request) {
                    if ($request->reused_status === 'warning') {
                        $q->whereBetween('reused_count', [18, 20]);
                    } elseif ($request->reused_status === 'max') {
                        $q->where('reused_count', '>=', 21);
                    } elseif ($request->reused_status === 'normal') {
                        $q->where('reused_count', '<', 18);
                    }
                });
            }

            if ($request->filled('condition') && $request->condition !== 'all') {
                $query->whereHas('main', fn($q) => $q->where('condition', $request->condition));
            }

            $summary = MasterKempuModel::buildMasterReportSummary($query);

            $sortBy    = $request->input('sort_by', 'last_scanned_at');
            $sortOrder = $request->input('sort_order', 'desc');
            MasterKempuModel::applyMasterReportSorting($query, $sortBy, $sortOrder);

            $paginated = $query->orderByDesc('kempu_master.id')->paginate($perPage);

            return response()->json([
                'status'     => true,
                'view_mode'  => 'current',
                'summary'    => $summary,
                'data'       => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'total'        => $paginated->total(),
                    'per_page'     => $paginated->perPage(),
                ],
            ]);
        }

        // =========================================================================
        // VIEW MODE: HISTORY (Log Transaksi Scan Produksi)
        // =========================================================================
        $query = KempuTrackingHistoryModel::whereIn('stage', ['PRODUKSI', 'PRODUKSI_FORCE'])
            ->with([
                'createdBy:id,username,nama_lengkap',
                'masterKempu:id,id_kempu,rfid,no_spb,status',
                'masterKempu.main',
                'masterKempu.latestCycleFilling',
            ]);

        // Filter Proses / Action
        if ($request->filled('action_filter') && $request->action_filter !== 'all') {
            $actionFilter = $request->action_filter;
            if ($actionFilter === 'prod-force' || $actionFilter === 'force') {
                $query->where(function ($q) {
                    $q->where('stage', 'PRODUKSI_FORCE')
                        ->orWhere('action', 'like', '%[FORCE SCAN]%')
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_force_scan')) = 'true'");
                });
            } elseif ($actionFilter === 'transfer-in-from-wpm') {
                $query->where('action', 'like', '%Transfer in from WPM%');
            } elseif ($actionFilter === 'cuci-kempu') {
                $query->where('action', 'like', '%Cuci Kempu%');
            } elseif ($actionFilter === 'scan-1-filling-kempu') {
                $query->where(function ($q) {
                    $q->where('action', 'like', '%Filling Kempu%')
                        ->orWhere('action', 'like', '%Scan 1 Filling%');
                });
            } elseif ($actionFilter === 'transfer-out-to-wfg') {
                $query->where('action', 'like', '%Transfer Out to WFG%');
            } elseif ($actionFilter === 'repro-kempu') {
                $query->where(function ($q) {
                    $q->where('action', 'like', '%Repro Kempu%')
                        ->orWhere('action_result', 'REPRO_COMPLETED');
                });
            } elseif ($actionFilter === 'transfer-in-from-wfg') {
                $query->where('action', 'like', '%Transfer in from WFG%');
            } elseif ($actionFilter === 'create-ba-scrap') {
                $query->where(function ($q) {
                    $q->where('action', 'like', '%BA Scrap%')
                        ->orWhere('action_result', 'BA_SCRAP');
                });
            }
        }

        // Filter Hanya Force Scan
        if ($request->filled('is_force_scan')) {
            if ($request->is_force_scan === 'yes') {
                $query->where(function ($q) {
                    $q->where('stage', 'PRODUKSI_FORCE')
                        ->orWhere('action', 'like', '%[FORCE SCAN]%')
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.is_force_scan')) = 'true'");
                });
            } elseif ($request->is_force_scan === 'no') {
                $query->where('stage', '!=', 'PRODUKSI_FORCE')
                    ->where('action', 'not like', '%[FORCE SCAN]%');
            }
        }

        // Filter Tanggal
        if ($request->filled('start_date')) {
            $query->whereDate('kempu_tracking_history.created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('kempu_tracking_history.created_at', '<=', $request->end_date);
        }

        // Filter Pencarian
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('kempu_tracking_history.id_kempu', 'like', "%{$s}%")
                    ->orWhere('kempu_tracking_history.notes', 'like', "%{$s}%")
                    ->orWhere('kempu_tracking_history.action', 'like', "%{$s}%")
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(kempu_tracking_history.metadata, '$.operator_name')) LIKE ?", ["%{$s}%"])
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(kempu_tracking_history.metadata, '$.no_po')) LIKE ?", ["%{$s}%"])
                    ->orWhereHas('masterKempu', function ($mq) use ($s) {
                        $mq->where('rfid', 'like', "%{$s}%")
                            ->orWhere('no_spb', 'like', "%{$s}%");
                    })
                    ->orWhereHas('createdBy', function ($uq) use ($s) {
                        $uq->where('username', 'like', "%{$s}%")
                            ->orWhere('nama_lengkap', 'like', "%{$s}%");
                    });
            });
        }

        $summaryBase = clone $query;
        $summary = [
            'total_filtered' => (clone $summaryBase)->count(),
            'cuci_count'     => (clone $summaryBase)->where('kempu_tracking_history.action', 'like', '%Cuci Kempu%')->count(),
            'filling_count'  => (clone $summaryBase)->where(function ($q) {
                $q->where('kempu_tracking_history.action', 'like', '%Filling Kempu%')
                    ->orWhere('kempu_tracking_history.action', 'like', '%Scan 1 Filling%');
            })->count(),
            'transfer_count' => (clone $summaryBase)->where('kempu_tracking_history.action', 'like', '%Transfer%')->count(),
            'force_count'    => (clone $summaryBase)->where(function ($q) {
                $q->where('kempu_tracking_history.stage', 'PRODUKSI_FORCE')
                    ->orWhere('kempu_tracking_history.action', 'like', '%[FORCE SCAN]%');
            })->count(),
            'unique_kempu'   => (clone $summaryBase)->distinct('kempu_tracking_history.id_kempu')->count('kempu_tracking_history.id_kempu'),
            'reused_warning' => (clone $summaryBase)->where('kempu_tracking_history.reused_count', '>=', 18)->count(),
            'po_summary'     => MasterKempuModel::buildHistoryPoSummary($summaryBase),
        ];

        $sortBy    = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        MasterKempuModel::applyHistoryReportSorting($query, $sortBy, $sortOrder);

        $paginated = $query->orderByDesc('kempu_tracking_history.id')->paginate($perPage);

        return response()->json([
            'status'     => true,
            'view_mode'  => 'history',
            'summary'    => $summary,
            'data'       => $paginated->items(),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * API: Export CSV untuk Report Produksi Kempu
     */
    public function exportReportApi(Request $request)
    {
        $viewMode = $request->input('view_mode', 'history');

        // =========================================================================
        // EXPORT ALL / GENERAL (Semua Kempu Se-Pabrik)
        // =========================================================================
        if ($viewMode === 'all' || $viewMode === 'general') {
            $query = MasterKempuModel::query()->with(['main', 'latestCycleFilling', 'createdBy:id,username,nama_lengkap']);

            if ($request->filled('location') && $request->location !== 'all') {
                $loc = $request->location;
                if ($loc === 'SCRAP') {
                    $query->whereHas('main', function ($q) {
                        $q->where('current_status', MasterKempuModel::STATUS_SCRAPPED)
                            ->orWhere('current_location', MasterKempuModel::LOC_SCRAP);
                    });
                } else {
                    $query->whereHas('main', fn($q) => $q->where('current_location', $loc)->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED));
                }
            }

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $statusFilter = $request->status_filter;
                $query->whereHas('main', fn($q) => $q->where('current_status', $statusFilter));
            }

            if ($request->filled('reused_status') && $request->reused_status !== 'all') {
                $query->whereHas('main', function ($q) use ($request) {
                    if ($request->reused_status === 'warning') {
                        $q->whereBetween('reused_count', [18, 20]);
                    } elseif ($request->reused_status === 'max') {
                        $q->where('reused_count', '>=', 21);
                    } elseif ($request->reused_status === 'normal') {
                        $q->where('reused_count', '<', 18);
                    }
                });
            }

            if ($request->filled('condition') && $request->condition !== 'all') {
                $query->whereHas('main', fn($q) => $q->where('condition', $request->condition));
            }

            if ($request->filled('search')) {
                $s = trim($request->search);
                $query->where(function ($q) use ($s) {
                    $q->where('id_kempu', 'like', "%{$s}%")
                        ->orWhere('rfid', 'like', "%{$s}%")
                        ->orWhere('no_spb', 'like', "%{$s}%")
                        ->orWhereHas('main', fn($mq) => $mq->where('no_po', 'like', "%{$s}%"));
                });
            }

            $records = $query->orderByDesc('id')->get();
            $filename = 'Report_All_Kempu_General_' . now()->format('Ymd_His') . '.csv';

            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($records) {
                $file = fopen('php://output', 'w');
                fputs($file, "\xEF\xBB\xBF");

                fputcsv($file, [
                    'No',
                    'ID Kempu',
                    'RFID',
                    'No SPB',
                    'Lokasi Saat Ini',
                    'Status Saat Ini',
                    'No PO Filling',
                    'Foto Filling Tersedia',
                    'Siklus Reused',
                    'Kondisi Fisik',
                    'Tindakan Terakhir',
                    'Terakhir Scan / Update',
                ]);

                $no = 1;
                foreach ($records as $item) {
                    $main = $item->main;
                    $hasPhotos = ($main?->foto_before_1 || $main?->foto_1 || $main?->foto_after_1 ||
                        $item->latestCycleFilling?->foto_before_1 || $item->latestCycleFilling?->foto_1) ? 'YA' : 'TIDAK';

                    fputcsv($file, [
                        $no++,
                        $item->id_kempu,
                        $item->rfid ?: '-',
                        $item->no_spb ?: '-',
                        $main?->current_location ?? 'WPM',
                        MasterKempuModel::formatStatusLabel($main?->current_status ?? '-'),
                        $main?->no_po ?: ($item->latestCycleFilling?->no_po ?: '-'),
                        $hasPhotos,
                        ($main?->reused_count ?? 0) . '/21',
                        $main?->condition ?? 'OK',
                        $main?->last_action ?: '-',
                        $main?->last_scanned_at ? $main->last_scanned_at->format('Y-m-d H:i:s') : ($item->updated_at ? $item->updated_at->format('Y-m-d H:i:s') : '-'),
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        // =========================================================================
        // EXPORT CURRENT (Kempu di Area Produksi Saat Ini)
        // =========================================================================
        if ($viewMode === 'current') {
            $query = MasterKempuModel::whereHas('main', function ($q) {
                $q->where('current_location', MasterKempuModel::LOC_PRODUKSI)
                    ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
            })->with(['main', 'latestCycleFilling', 'createdBy:id,username,nama_lengkap']);

            if ($request->filled('search')) {
                $s = trim($request->search);
                $query->where(function ($q) use ($s) {
                    $q->where('id_kempu', 'like', "%{$s}%")
                        ->orWhere('rfid', 'like', "%{$s}%")
                        ->orWhere('no_spb', 'like', "%{$s}%")
                        ->orWhereHas('main', fn($mq) => $mq->where('no_po', 'like', "%{$s}%"));
                });
            }

            if ($request->filled('status_filter') && $request->status_filter !== 'all') {
                $query->whereHas('main', fn($q) => $q->where('current_status', $request->status_filter));
            }

            if ($request->filled('condition') && $request->condition !== 'all') {
                $query->whereHas('main', fn($q) => $q->where('condition', $request->condition));
            }

            $records = $query->orderByDesc('id')->get();
            $filename = 'Report_Kempu_Produksi_Current_' . now()->format('Ymd_His') . '.csv';

            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($records) {
                $file = fopen('php://output', 'w');
                fputs($file, "\xEF\xBB\xBF");

                fputcsv($file, [
                    'No',
                    'ID Kempu',
                    'RFID',
                    'Status Saat Ini',
                    'Lokasi',
                    'No PO Filling',
                    'Foto Filling Tersedia',
                    'Siklus Reused',
                    'Kondisi Fisik',
                    'Terakhir Scan',
                ]);

                $no = 1;
                foreach ($records as $item) {
                    $main = $item->main;
                    $hasPhotos = ($main?->foto_before_1 || $main?->foto_1 || $main?->foto_after_1 ||
                        $item->latestCycleFilling?->foto_before_1 || $item->latestCycleFilling?->foto_1) ? 'YA' : 'TIDAK';

                    fputcsv($file, [
                        $no++,
                        $item->id_kempu,
                        $item->rfid ?: '-',
                        MasterKempuModel::formatStatusLabel($main?->current_status ?? '-'),
                        $main?->current_location ?? 'PRODUKSI',
                        $main?->no_po ?: ($item->latestCycleFilling?->no_po ?: '-'),
                        $hasPhotos,
                        ($main?->reused_count ?? 0) . '/21',
                        $main?->condition ?? 'OK',
                        $main?->last_scanned_at ? $main->last_scanned_at->format('Y-m-d H:i:s') : '-',
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        // =========================================================================
        // EXPORT HISTORY (Riwayat Scan Produksi)
        // =========================================================================
        $query = KempuTrackingHistoryModel::whereIn('stage', ['PRODUKSI', 'PRODUKSI_FORCE'])
            ->with([
                'createdBy:id,username,nama_lengkap',
                'masterKempu:id,id_kempu,rfid,no_spb,status',
            ]);

        if ($request->filled('action_filter') && $request->action_filter !== 'all') {
            $actionFilter = $request->action_filter;
            if ($actionFilter === 'prod-force' || $actionFilter === 'force') {
                $query->where(function ($q) {
                    $q->where('stage', 'PRODUKSI_FORCE')
                        ->orWhere('action', 'like', '%[FORCE SCAN]%');
                });
            } elseif ($actionFilter === 'transfer-in-from-wpm') {
                $query->where('action', 'like', '%Transfer in from WPM%');
            } elseif ($actionFilter === 'cuci-kempu') {
                $query->where('action', 'like', '%Cuci Kempu%');
            } elseif ($actionFilter === 'scan-1-filling-kempu') {
                $query->where(function ($q) {
                    $q->where('action', 'like', '%Filling Kempu%')
                        ->orWhere('action', 'like', '%Scan 1 Filling%');
                });
            } elseif ($actionFilter === 'transfer-out-to-wfg') {
                $query->where('action', 'like', '%Transfer Out to WFG%');
            } elseif ($actionFilter === 'repro-kempu') {
                $query->where(function ($q) {
                    $q->where('action', 'like', '%Repro Kempu%')
                        ->orWhere('action_result', 'REPRO_COMPLETED');
                });
            } elseif ($actionFilter === 'transfer-in-from-wfg') {
                $query->where('action', 'like', '%Transfer in from WFG%');
            } elseif ($actionFilter === 'create-ba-scrap') {
                $query->where(function ($q) {
                    $q->where('action', 'like', '%BA Scrap%')
                        ->orWhere('action_result', 'BA_SCRAP');
                });
            }
        }

        if ($request->filled('is_force_scan')) {
            if ($request->is_force_scan === 'yes') {
                $query->where(function ($q) {
                    $q->where('stage', 'PRODUKSI_FORCE')
                        ->orWhere('action', 'like', '%[FORCE SCAN]%');
                });
            } elseif ($request->is_force_scan === 'no') {
                $query->where('stage', '!=', 'PRODUKSI_FORCE')
                    ->where('action', 'not like', '%[FORCE SCAN]%');
            }
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('id_kempu', 'like', "%{$s}%")
                    ->orWhere('notes', 'like', "%{$s}%")
                    ->orWhere('action', 'like', "%{$s}%")
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.operator_name')) LIKE ?", ["%{$s}%"]);
            });
        }

        $records = $query->latest('id')->get();

        $filename = 'Report_Scan_Produksi_Kempu_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // UTF-8 BOM

            // Header kolom CSV
            fputcsv($file, [
                'No',
                'Tanggal & Waktu',
                'ID Kempu',
                'RFID',
                'Proses / Tindakan',
                'No PO Filling',
                'Foto Filling',
                'Tipe Scan',
                'Hasil Keputusan',
                'Dari Lokasi',
                'Ke Lokasi',
                'Siklus Reused',
                'Kondisi',
                'Operator',
                'Catatan',
            ]);

            $no = 1;
            foreach ($records as $item) {
                $isForce = ($item->stage === 'PRODUKSI_FORCE' || stripos($item->action, '[FORCE SCAN]') !== false);
                $hasPhotos = !empty($item->photo_urls) ? 'YA (' . count($item->photo_urls) . ' Foto)' : 'TIDAK';
                $noPo = $item->no_po ?: ($item->metadata['no_po'] ?? '-');

                fputcsv($file, [
                    $no++,
                    $item->created_at ? $item->created_at->format('Y-m-d H:i:s') : '-',
                    $item->id_kempu ?? '-',
                    $item->masterKempu->rfid ?? '-',
                    $item->action ?? '-',
                    $noPo,
                    $hasPhotos,
                    $isForce ? 'FORCE SCAN' : 'NORMAL SCAN',
                    $item->action_result ?? '-',
                    $item->from_location ?? '-',
                    $item->to_location ?? '-',
                    $item->reused_count ?? '0',
                    $item->condition ?? 'OK',
                    $item->operator_display_name,
                    $item->notes ?? '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
