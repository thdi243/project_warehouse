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
                    // Izinkan juga penerimaan langsung dari hasil QC PM Released (khusus user jabatan != operator)
                    MasterKempuModel::STATUS_QC_PM_RELEASE,
                    MasterKempuModel::STATUS_QC_PM_PASSED,
                    'QC_PM_RELEASE',
                    'QC_PM_PASSED',
                    'QC PM Release',
                    'QC PM Passed',
                    'QC PM Lolos',
                    'QC PM Lolos (Release)',
                    'QC_PM_INCOMING_BULK_LOLOS_RELEASE',
                ],
                'description'     => 'Penerimaan kempu dari WPM menuju Produksi (penerimaan langsung dari status QC PM Release/Passed khusus user jabatan selain Operator). Status selanjutnya diteruskan ke pengecekan QC Pre Cuci.',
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
                    MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                    'CUCI_KEMPU_COMPLETED',
                    'Cuci Kempu Selesai',
                ],
                'description'     => 'Pencucian dan pembersihan kempu yang telah dinyatakan lolos QC Pre Cuci atau pencucian ulang kempu yang kadaluarsa (> H+3).',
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
            'prod-force' => [
                'key'             => 'prod-force',
                'title'           => 'Force Scan Produksi',
                'subtitle'        => 'Manual Override Bebas Alur',
                'status_name'     => 'PROD_FORCE',
                'stage'           => 'PRODUKSI_FORCE',
                'location'        => MasterKempuModel::LOC_PRODUKSI,
                'from_loc'        => MasterKempuModel::LOC_PRODUKSI,
                'to_loc'          => MasterKempuModel::LOC_PRODUKSI,
                'next_status'     => 'PROD_FORCE',
                'icon'            => 'ri-shield-flash-line',
                'badge_color'     => 'danger',
                'btn_text'        => 'Buka Scanner Force Produksi',
                'target_statuses' => ['*'],
                'description'     => 'Eksekusi paksa alur dan status kempu di Produksi tanpa terikat urutan alur normal atau jeda waktu cuci (Khusus Otoritas Produksi).',
                'count'           => 'Otoritas',
                'count_label'     => 'Akses Khusus',
            ],
        ];
    }

    /**
     * Daftar status QC PM Release / Passed yang hanya boleh di-scan Transfer In from WPM
     * oleh user dengan jabatan selain operator.
     */
    public static function getQcPmReleaseStatuses(): array
    {
        return [
            MasterKempuModel::STATUS_QC_PM_RELEASE,
            MasterKempuModel::STATUS_QC_PM_PASSED,
            'QC_PM_RELEASE',
            'QC_PM_PASSED',
            'QC PM Release',
            'QC PM Passed',
            'QC PM Lolos',
            'QC PM Lolos (Release)',
            'QC_PM_INCOMING_BULK_LOLOS_RELEASE',
        ];
    }

    /**
     * Cek apakah suatu status merupakan status QC PM Release / Passed.
     */
    public static function isQcPmReleaseStatus(?string $status): bool
    {
        $status = trim((string) $status);
        if ($status === '') {
            return false;
        }

        foreach (self::getQcPmReleaseStatuses() as $st) {
            if (strcasecmp($status, $st) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah user berhak melakukan scan Transfer In from WPM secara langsung
     * ketika status kempu masih QC PM Release / Passed.
     * Aturan: Hanya user dengan jabatan != operator.
     */
    public static function canScanTransferInFromQcPm($user = null, $request = null): bool
    {
        $req = $request ?? request();
        $user = $user ?? Auth::user();

        if ($user) {
            $jabatan = strtolower(trim($user->jabatan ?? ''));
            if ($jabatan === 'operator' || str_contains($jabatan, 'operator')) {
                return false;
            }

            return true;
        }

        // Fallback untuk pemanggilan stateless API (misal dari Portal Produksi)
        $callerJabatan = strtolower(trim(
            $req->input(
                'user_jabatan',
                $req->input(
                    'operator_jabatan',
                    $req->input(
                        'jabatan',
                        $req->input(
                            'operator_role',
                            $req->input('user_role', '')
                        )
                    )
                )
            )
        ));

        if ($callerJabatan === '' || $callerJabatan === 'operator' || str_contains($callerJabatan, 'operator')) {
            return false;
        }

        return true;
    }

    /**
     * Cek apakah user memiliki otoritas Force Scan di Produksi
     */
    public static function canForceScan($user = null): bool
    {
        $roleName = strtolower(trim(request()->input('user_role', request()->input('operator_role', ''))));
        if ($roleName === 'operator') {
            return false;
        }

        $user = $user ?? Auth::user();
        if ($user) {
            if (method_exists($user, 'hasAnyPermission')) {
                try {
                    if ($user->hasAnyPermission(['super-admin', 'kempu-prod-force', 'kempu-qc-force'])) {
                        return true;
                    }
                } catch (\Throwable $e) {
                }
            }
            if (method_exists($user, 'hasRole')) {
                try {
                    if ($user->hasRole('super-admin')) {
                        return true;
                    }
                    if ($user->hasRole('operator')) {
                        return false;
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        return true;
    }

    /**
     * API: Get Data Card Produksi dan Jumlah Pending
     */
    public function cardsApi()
    {
        $cards = self::getCards();

        foreach ($cards as $key => &$card) {
            $targetStatuses = $card['target_statuses'];
            if ($targetStatuses === ['*'] || in_array('*', $targetStatuses)) {
                $card['count'] = 'Otoritas';
                $card['count_label'] = 'Akses Khusus';
                continue;
            }
            if ($key === 'transfer-in-from-wpm' && !self::canScanTransferInFromQcPm()) {
                $targetStatuses = array_values(array_diff($targetStatuses, self::getQcPmReleaseStatuses()));
            }
            $card['count'] = MasterKempuModel::whereHas('main', function ($q) use ($targetStatuses, $key) {
                $q->whereIn('current_status', $targetStatuses);
                if ($key !== 'create-ba-scrap') {
                    $q->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
                }
            })->where('status', '!=', 'nonaktif')->count();
        }
        unset($card);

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
     * Halaman Hub Index Menu Produksi (Cards)
     */
    public function index()
    {
        $cards = self::getCards();

        // Hitung kempu pada masing-masing proses
        foreach ($cards as $key => &$card) {
            $targetStatuses = $card['target_statuses'];
            if ($targetStatuses === ['*'] || in_array('*', $targetStatuses)) {
                $card['count'] = 'Otoritas';
                $card['count_label'] = 'Akses Khusus';
                continue;
            }
            if ($key === 'transfer-in-from-wpm' && !self::canScanTransferInFromQcPm()) {
                $targetStatuses = array_values(array_diff($targetStatuses, self::getQcPmReleaseStatuses()));
            }
            $card['count'] = MasterKempuModel::whereHas('main', function ($q) use ($targetStatuses, $key) {
                $q->whereIn('current_status', $targetStatuses);
                if ($key !== 'create-ba-scrap') {
                    $q->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
                }
            })->where('status', '!=', 'nonaktif')->count();
        }
        unset($card);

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
        $cards = self::getCards();

        if (!array_key_exists($cardKey, $cards)) {
            return redirect()->route('kempu.produksi.index')->with('error', 'Pilihan proses Produksi tidak valid.');
        }

        $card = $cards[$cardKey];
        $canManualInput = MasterKempuModel::canManualInput();

        return view('kempu.produksi.scan', compact('card', 'cards', 'canManualInput'));
    }

    /**
     * Memeriksa riwayat waktu Cuci Kempu dan menghitung selisih hari (H+X)
     * Aturan SOP:
     * - Wajib H+1 setelah Cuci Kempu baru bisa di-Filling (H+0 belum bisa)
     * - Maksimal H+3 setelah Cuci Kempu. Jika > H+3 maka kadaluarsa dan WAJIB dicuci ulang.
     */
    public static function getCuciKempuTiming($kempu): array
    {
        // 1. Cari riwayat Cuci Kempu terbaru dari tracking history
        $cuciLog = KempuTrackingHistoryModel::where(function ($q) use ($kempu) {
            $q->where('kempu_master_id', $kempu->id)
                ->orWhere('id_kempu', $kempu->id_kempu);
        })
            ->where(function ($q) {
                $q->where('action', 'Cuci Kempu')
                    ->orWhere('action', 'LIKE', '%Cuci Kempu%')
                    ->orWhere('action', 'LIKE', '%cuci%');
            })
            ->latest('id')
            ->first();

        $cuciAt = null;
        if ($cuciLog && $cuciLog->created_at) {
            $cuciAt = Carbon::parse($cuciLog->created_at);
        } elseif ($kempu->main?->last_action && stripos($kempu->main->last_action, 'cuci') !== false && $kempu->main->last_scanned_at) {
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

        $cuciDate     = $cuciAt->copy()->startOfDay();
        $today        = Carbon::now()->startOfDay();
        $diffDays     = (int) $cuciDate->diffInDays($today, false);
        $earliestDate = $cuciDate->copy()->addDay()->format('d/m/Y');
        $maxDate      = $cuciDate->copy()->addDays(3)->format('d/m/Y');
        $cuciDateStr  = $cuciAt->format('d/m/Y H:i');

        if ($diffDays < 1) {
            // H+0 (Hari yang sama dengan pencucian)
            return [
                'has_cuci'       => true,
                'cuci_at'        => $cuciAt->toDateTimeString(),
                'cuci_date'      => $cuciDateStr,
                'diff_days'      => $diffDays,
                'h_label'        => 'H+0 (Hari ini)',
                'earliest_date'  => $earliestDate,
                'max_date'       => $maxDate,
                'status'         => 'TOO_EARLY',
                'is_valid_time'  => false,
                'message'        => "Flow Salah! Kempu baru dicuci hari ini (Wajib H+1, mulai besok {$earliestDate}).",
            ];
        } elseif ($diffDays > 3) {
            // > H+3 (Sudah lebih dari 3 hari, kadaluarsa dan wajib cuci ulang)
            return [
                'has_cuci'       => true,
                'cuci_at'        => $cuciAt->toDateTimeString(),
                'cuci_date'      => $cuciDateStr,
                'diff_days'      => $diffDays,
                'h_label'        => "H+{$diffDays} (Kadaluarsa > H+3)",
                'earliest_date'  => $earliestDate,
                'max_date'       => $maxDate,
                'status'         => 'EXPIRED',
                'is_valid_time'  => false,
                'message'        => "Flow Salah! Masa higienis kempu kadaluarsa (> H+3). Kempu wajib scan Cuci Kempu ulang.",
            ];
        } else {
            // H+1, H+2, H+3 (Memenuhi syarat)
            return [
                'has_cuci'       => true,
                'cuci_at'        => $cuciAt->toDateTimeString(),
                'cuci_date'      => $cuciDateStr,
                'diff_days'      => $diffDays,
                'h_label'        => "H+{$diffDays}",
                'earliest_date'  => $earliestDate,
                'max_date'       => $maxDate,
                'status'         => 'VALID',
                'is_valid_time'  => true,
                'message'        => null,
            ];
        }
    }

    /**
     * Validasi alur kempu untuk card tertentu di Produksi
     */
    public static function validateProduksiFlow($kempu, string $cardKey): array
    {
        $currentStatus   = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $currentLocation = trim($kempu->main?->current_location ?? $kempu->current_location ?? '');
        $idKempu         = $kempu->id_kempu;

        // Force Scan Produksi: Membebaskan urutan normal, KECUALI jika kempu sedang berstatus REJECT / REPAIR di Workshop Engineering
        if ($cardKey === 'prod-force') {
            $isReject = (
                strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 ||
                strcasecmp($currentLocation, MasterKempuModel::LOC_ENG) === 0 ||
                str_contains(strtoupper($currentStatus), 'REJECT') ||
                str_contains(strtoupper($currentStatus), 'REPAIR') ||
                in_array(strtolower($kempu->status ?? ''), ['maintenance', 'damaged', 'reject'])
            );

            if ($isReject) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu berstatus REPAIR. Silahkan scan oleh Tim QC PM untuk melanjutkan.",
                ];
            }

            return ['valid' => true, 'message' => null];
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

        // Validasi Khusus Transfer In from WPM:
        // Jika status kempu masih QC PM Release / Passed (belum Transfer Out dari WPM),
        // HANYA user dengan jabatan != operator yang diizinkan melakukan scan.
        if ($cardKey === 'transfer-in-from-wpm' && self::isQcPmReleaseStatus($currentStatus)) {
            if (!self::canScanTransferInFromQcPm()) {
                return [
                    'valid'       => false,
                    'status_code' => 403,
                    'message'     => 'Akses ditolak! Kempu masih berstatus QC PM Release/Passed (belum Transfer Out dari WPM). Scan Transfer In langsung dari status QC PM Release/Passed hanya diperbolehkan untuk user selain jabatan Operator, atau tunggu WPM melakukan scan Transfer Out ke Produksi terlebih dahulu.',
                ];
            }
        }

        // Pengecekan Khusus untuk Cuci Kempu:
        // Jika kempu sudah berstatus Cuci Kempu, HANYA boleh dicuci ulang jika sudah lewat batas waktu (> H+3 / Kadaluarsa).
        // Jika masih dalam rentang masa berlaku higienis (H+0 s/d H+3), maka ditolak karena DUPLIKAT.
        if ($cardKey === 'cuci-kempu') {
            $cuciStatuses = [
                MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                MasterKempuModel::STATUS_CUCI_KEMPU_COMPLETED,
                'PROD_CUCI_KEMPU',
                'CUCI_KEMPU_COMPLETED',
                'Cuci Kempu Selesai',
            ];

            $isAlreadyCuci = false;
            foreach ($cuciStatuses as $cs) {
                if (strcasecmp($currentStatus, $cs) === 0) {
                    $isAlreadyCuci = true;
                    break;
                }
            }

            if ($isAlreadyCuci) {
                $timing = self::getCuciKempuTiming($kempu);
                // Jika masih dalam masa berlaku (H+0 s/d H+3), tolak karena duplikat
                if ($timing['has_cuci'] && $timing['diff_days'] !== null && $timing['diff_days'] <= 3) {
                    $hLabel      = $timing['h_label'] ?? "H+{$timing['diff_days']}";
                    $cuciDateStr = $timing['cuci_date'] ?? '-';
                    $maxDate     = $timing['max_date'] ?? '-';

                    return [
                        'valid'   => false,
                        'message' => "Flow Salah! Kempu sudah dicuci pada {$cuciDateStr} ({$hLabel}), masa higienis masih berlaku hingga {$maxDate}.",
                    ];
                }
                // Jika $timing['diff_days'] > 3 (sudah kadaluarsa > H+3), lolos validasi untuk cuci ulang
            }
        }

        // Pengecekan Waktu Khusus untuk Scan Filling Kempu (Wajib H+1 s/d H+3 dari Cuci Kempu)
        if ($cardKey === 'scan-1-filling-kempu') {
            $isDraft = (
                strcasecmp($currentStatus, MasterKempuModel::STATUS_PROD_FILLING_DRAFT) === 0 ||
                str_contains(strtoupper($currentStatus), 'FILLING_DRAFT')
            );
            // Jika kempu baru pertama kali masuk filling (bukan kelanjutan draft), wajib validasi jeda waktu cuci (H+1 s/d H+3)
            if (!$isDraft) {
                $timing = self::getCuciKempuTiming($kempu);
                if (!$timing['is_valid_time']) {
                    return [
                        'valid'   => false,
                        'message' => $timing['message'],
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

        $isFillingDraft = (
            strcasecmp($kempu->main?->current_status ?? '', MasterKempuModel::STATUS_PROD_FILLING_DRAFT) === 0 ||
            str_contains(strtoupper($kempu->main?->current_status ?? ''), 'FILLING_DRAFT') ||
            (bool)($currentCycleFilling?->is_draft ?? false)
        );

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

        // Resolusi foto-foto siklus filling saat ini
        $sourceCycle = $currentCycleFilling ?? $cycleFilling;
        $fb1 = $sourceCycle?->foto_before_1 ?: ($sourceCycle?->foto_1 ?: ($kempu->main?->foto_before_1 ?: $kempu->main?->foto_1));
        $fb2 = $sourceCycle?->foto_before_2 ?: ($sourceCycle?->foto_2 ?: ($kempu->main?->foto_before_2 ?: $kempu->main?->foto_2));
        $fb3 = $sourceCycle?->foto_before_3 ?: ($sourceCycle?->foto_3 ?: ($kempu->main?->foto_before_3 ?: $kempu->main?->foto_3));
        $fb4 = $sourceCycle?->foto_before_4 ?: ($sourceCycle?->foto_4 ?: ($kempu->main?->foto_before_4 ?: $kempu->main?->foto_4));

        $fa1 = $sourceCycle?->foto_after_1 ?: ($kempu->main?->foto_after_1);
        $fa2 = $sourceCycle?->foto_after_2 ?: ($kempu->main?->foto_after_2);
        $fa3 = $sourceCycle?->foto_after_3 ?: ($kempu->main?->foto_after_3);
        $fa4 = $sourceCycle?->foto_after_4 ?: ($kempu->main?->foto_after_4);

        return response()->json([
            'status' => true,
            'data'   => [
                'id'                    => $kempu->id,
                'id_kempu'              => $kempu->id_kempu,
                'rfid'                  => $kempu->rfid ?? '-',
                'current_location'      => $kempu->main->current_location ?? 'PRODUKSI',
                'current_status'        => $kempu->main->current_status ?? '-',
                'reused_count'          => $currentReusedCount,
                'target_reused_count'   => ($cardKey === 'cuci-kempu') ? min(21, $currentReusedCount + 1) : $currentReusedCount,
                'will_increment_reused' => ($flowValidation['valid'] && $cardKey === 'cuci-kempu'),
                'max_reused'            => (int)($kempu->main->max_reused ?? 21),
                'no_po'                 => $cycleNoPo,
                'cycle_photos'          => [
                    'foto_before_1' => $fb1 ? asset('storage/' . $fb1) : null,
                    'foto_before_2' => $fb2 ? asset('storage/' . $fb2) : null,
                    'foto_before_3' => $fb3 ? asset('storage/' . $fb3) : null,
                    'foto_before_4' => $fb4 ? asset('storage/' . $fb4) : null,
                    'foto_after_1'  => $fa1 ? asset('storage/' . $fa1) : null,
                    'foto_after_2'  => $fa2 ? asset('storage/' . $fa2) : null,
                    'foto_after_3'  => $fa3 ? asset('storage/' . $fa3) : null,
                    'foto_after_4'  => $fa4 ? asset('storage/' . $fa4) : null,
                    'foto_1'        => $fb1 ? asset('storage/' . $fb1) : null,
                    'foto_2'        => $fb2 ? asset('storage/' . $fb2) : null,
                    'foto_3'        => $fb3 ? asset('storage/' . $fb3) : null,
                    'foto_4'        => $fb4 ? asset('storage/' . $fb4) : null,
                ],
                'is_filling_draft'      => $isFillingDraft,
                'draft_no_po'           => $isFillingDraft ? ($currentCycleFilling?->no_po ?: ($kempu->main?->no_po ?: '')) : '',
                'condition'             => $kempu->main->condition ?? 'OK',
                'has_barcode'           => (bool)($sourceCycle?->has_barcode ?? $kempu->main?->has_barcode ?? true),
                'has_rfid'              => (bool)($sourceCycle?->has_rfid ?? $kempu->main?->has_rfid ?? true),
                'has_nti'               => (bool)($cycleFilling?->has_nti ?? $kempu->main?->has_nti ?? true),
                'card_title'            => $card['title'],
                'is_force_scan'         => ($cardKey === 'prod-force'),
                'is_flow_valid'         => $flowValidation['valid'],
                'flow_error'            => $flowValidation['message'],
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

        $forceTarget = ($cardKey === 'prod-force')
            ? strtoupper(trim($request->input('force_target', $request->input('target_status', ''))))
            : null;

        $isBypassWpm = false;
        $isTargetingTransferInWpm = ($cardKey === 'transfer-in-from-wpm') ||
            ($cardKey === 'prod-force' && in_array($forceTarget ?? '', ['PROD_TRANSFER_IN_WPM', 'TRANSFER-IN-FROM-WPM']));

        if ($isTargetingTransferInWpm) {
            $isBypassWpm = self::isQcPmReleaseStatus($currentStatus);
        }

        // Logika khusus per Card
        if ($cardKey === 'prod-force') {
            if (!$notes) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Catatan/alasan wajib diisi untuk eksekusi Force Scan Produksi.',
                ], 422);
            }

            switch ($forceTarget) {
                case 'PROD_TRANSFER_IN_WPM':
                case 'TRANSFER-IN-FROM-WPM':
                    $nextStatus    = MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING;
                    $toLocation    = MasterKempuModel::LOC_PRODUKSI;
                    $actionResult  = 'RECEIVED';
                    $actionTitle   = '[FORCE SCAN] Transfer in from WPM';
                    $resultMessage = "Force Scan: Kempu {$idKempu} berhasil dipaksa Transfer In dari WPM (Status: Menuju QC Pre Cuci).";
                    $notes         = $notes ?: 'Force Decision: Paksa Transfer In dari WPM';
                    break;

                case 'PROD_CUCI_KEMPU':
                case 'CUCI-KEMPU':
                    // Reused siklus bertambah +1 di Force Scan Cuci Kempu (sama seperti scan Cuci Kempu normal)
                    $currentReused = min(21, $currentReused + 1);
                    $nextStatus    = MasterKempuModel::STATUS_PROD_CUCI_KEMPU;
                    $toLocation    = MasterKempuModel::LOC_PRODUKSI;
                    $condition     = 'OK';
                    $actionResult  = 'OK';
                    $actionTitle   = '[FORCE SCAN] Cuci Kempu Selesai';
                    $resultMessage = "Force Scan: Pencucian kempu {$idKempu} berhasil dipaksa selesai (Siklus Reused bertambah: {$currentReused}/21x, Siap Filling).";
                    $notes         = $notes ?: 'Force Decision: Paksa Selesai Cuci Kempu';
                    break;

                case 'PROD_FILLING_KEMPU':
                case 'SCAN-1-FILLING-KEMPU':
                    $nextStatus    = MasterKempuModel::STATUS_PROD_FILLING_KEMPU;
                    $toLocation    = MasterKempuModel::LOC_PRODUKSI;
                    $condition     = 'OK';
                    $actionResult  = 'OK';
                    $actionTitle   = '[FORCE SCAN] Filling Kempu (Scan 1)';
                    $resultMessage = "Force Scan: Pengisian (Filling) kempu {$idKempu} berhasil dipaksa selesai (Bypass Waktu Cuci, Siap QC After Filling).";
                    $notes         = $notes ?: 'Force Decision: Paksa Filling Kempu (Bypass Aturan Waktu Cuci)';
                    break;

                case 'PROD_TRANSFER_OUT_WFG':
                case 'TRANSFER-OUT-TO-WFG':
                    $nextStatus    = MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG;
                    $toLocation    = MasterKempuModel::LOC_WFG;
                    $actionResult  = 'TRANSFERRED';
                    $actionTitle   = '[FORCE SCAN] Transfer Out to WFG';
                    $resultMessage = "Force Scan: Kempu {$idKempu} berhasil dipaksa Transfer Out menuju WFG (Status: Dalam Perjalanan / In Transit).";
                    $notes         = $notes ?: 'Force Decision: Paksa Transfer Out ke WFG';
                    break;

                case 'PROD_TRANSFER_IN_WFG':
                case 'TRANSFER-IN-FROM-WFG':
                    $nextStatus    = MasterKempuModel::STATUS_PROD_TRANSFER_IN_WFG;
                    $toLocation    = MasterKempuModel::LOC_PRODUKSI;
                    $actionResult  = 'RECEIVED';
                    $actionTitle   = '[FORCE SCAN] Transfer in from WFG (Retur)';
                    $resultMessage = "Force Scan: Kempu retur/reject dari WFG {$idKempu} berhasil dipaksa diterima di Produksi.";
                    $notes         = $notes ?: 'Force Decision: Paksa Terima Retur WFG ke Produksi';
                    break;

                case 'SCRAPPED':
                case 'CREATE-BA-SCRAP':
                    $nextStatus    = MasterKempuModel::STATUS_SCRAPPED;
                    $toLocation    = MasterKempuModel::LOC_SCRAP;
                    $condition     = 'NOT_OK';
                    $actionResult  = 'BA_SCRAP';
                    $actionTitle   = '[FORCE SCAN] Create BA Scrap';
                    $resultMessage = "Force Scan: Berita Acara Scrap kempu {$idKempu} berhasil dibuat. Status kempu resmi menjadi SCRAP.";
                    $notes         = $notes ?: 'Force Decision: Paksa Pembuatan BA Scrap';
                    break;

                case 'PROD_REPRO_KEMPU':
                case 'REPRO-KEMPU':
                case 'REPRO':
                    $nextStatus    = MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING;
                    $toLocation    = MasterKempuModel::LOC_QC_PROSES;
                    $condition     = 'OK';
                    $actionResult  = 'REPRO_COMPLETED';
                    $actionTitle   = '[FORCE SCAN] Repro Kempu (Kirim ke QC Pre Cuci)';
                    $resultMessage = "Force Scan: Repro Kempu {$idKempu} berhasil dipaksa selesai dan diteruskan ke QC Cek Pre Cuci.";
                    $notes         = $notes ?: 'Force Decision: Paksa Repro Kempu ke QC Pre Cuci';
                    break;

                default:
                    return response()->json([
                        'status'  => false,
                        'message' => 'Pilihan target keputusan Force Scan Produksi tidak valid.',
                    ], 400);
            }

            // Proteksi Duplikat Force Scan Produksi:
            // Jika kempu saat ini sudah berstatus sama dengan target force scan atau
            // riwayat force scan terakhir sudah menghasilkan aksi/status yang sama, tolak sebagai duplikat.
            $currentStatus = strtoupper(trim($kempu->main?->current_status ?? $kempu->current_status ?? ''));
            $cleanCurrent  = strtoupper(preg_replace('/[^A-Z0-9]/', '_', $currentStatus));
            $cleanNext     = strtoupper(preg_replace('/[^A-Z0-9]/', '_', $nextStatus));

            $isSameTransferIn = in_array($forceTarget, ['PROD_TRANSFER_IN_WPM', 'TRANSFER-IN-FROM-WPM']) && in_array($cleanCurrent, ['QC_PRE_CUCI_PENDING', 'PROD_TRANSFER_IN_FROM_WPM', 'PROD_TRANSFER_IN_WPM', 'TRANSFER_IN_FROM_WPM']);
            $isSameCuci       = in_array($forceTarget, ['PROD_CUCI_KEMPU', 'CUCI-KEMPU']) && in_array($cleanCurrent, ['PROD_CUCI_KEMPU', 'CUCI_KEMPU_COMPLETED', 'CUCI_KEMPU', 'CUCI_KEMPU_SELESAI']);
            $isSameFilling    = in_array($forceTarget, ['PROD_FILLING_KEMPU', 'SCAN-1-FILLING-KEMPU']) && in_array($cleanCurrent, ['PROD_FILLING_KEMPU', 'SCAN1_FILLED', 'SCAN_1_FILLED', 'SCAN_1_FILLING_KEMPU']);
            $isSameOutWfg     = in_array($forceTarget, ['PROD_TRANSFER_OUT_WFG', 'TRANSFER-OUT-TO-WFG']) && in_array($cleanCurrent, ['PROD_TRANSFER_OUT_WFG', 'IN_TRANSIT_WFG', 'TRANSFER_OUT_TO_WFG']);
            $isSameInWfg      = in_array($forceTarget, ['PROD_TRANSFER_IN_WFG', 'TRANSFER-IN-FROM-WFG']) && in_array($cleanCurrent, ['PROD_TRANSFER_IN_FROM_WFG', 'PROD_TRANSFER_IN_WFG', 'TRANSFER_IN_FROM_WFG']);
            $isSameScrap      = in_array($forceTarget, ['SCRAPPED', 'CREATE-BA-SCRAP']) && in_array($cleanCurrent, ['SCRAPPED', 'SCRAP', 'NONAKTIF']);
            $isSameRepro      = in_array($forceTarget, ['PROD_REPRO_KEMPU', 'REPRO-KEMPU', 'REPRO']) && in_array($cleanCurrent, ['PROD_REPRO_KEMPU', 'REPRO']);

            $lastTracking = KempuTrackingHistoryModel::where('kempu_master_id', $kempu->id)->latest('id')->first();
            $isLastSameForce = $lastTracking && (
                $lastTracking->stage === 'PRODUKSI_FORCE' && (
                    $lastTracking->action === $actionTitle ||
                    ($lastTracking->to_location === $toLocation && $lastTracking->action_result === $actionResult)
                )
            );

            if ($cleanCurrent === $cleanNext || $isSameTransferIn || $isSameCuci || $isSameFilling || $isSameOutWfg || $isSameInWfg || $isSameScrap || $isSameRepro || $isLastSameForce) {
                return response()->json([
                    'status'  => false,
                    'message' => "Flow Salah! Kempu {$idKempu} saat ini sudah berstatus '{$currentStatus}' ({$actionTitle}). Force Scan dengan status yang sama ditolak (duplikat).",
                ], 422);
            }
        } elseif ($cardKey === 'scan-1-filling-kempu') {
            $isDraft = $request->boolean('is_draft');
            $noPo    = trim($request->input('no_po', ''));
            if (!$noPo) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Nomor PO (no_po) wajib diisi untuk proses Filling Kempu.',
                ], 422);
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

            // Simpan foto yang baru diunggah
            $uploadedPhotos = [];
            foreach ($photoKeys as $pKey) {
                if ($request->hasFile($pKey)) {
                    $uploadedPhotos[$pKey] = $request->file($pKey)->store('kempu/filling', 'public');
                }
            }

            // Kompatibilitas mundur: jika foto dikirim dengan key foto_1..4
            for ($i = 1; $i <= 4; $i++) {
                if (!isset($uploadedPhotos["foto_before_{$i}"]) && $request->hasFile("foto_{$i}")) {
                    $uploadedPhotos["foto_before_{$i}"] = $request->file("foto_{$i}")->store('kempu/filling', 'public');
                }
            }

            // Susun status foto akhir (gabungan foto baru dan arsip foto sebelumnya)
            $finalPhotos = [];
            foreach ($photoKeys as $pKey) {
                if (isset($uploadedPhotos[$pKey])) {
                    $finalPhotos[$pKey] = $uploadedPhotos[$pKey];
                } else {
                    $prevPhoto = $existingCycle?->{$pKey} ?? $kempu->main?->{$pKey};
                    if (!$prevPhoto && str_starts_with($pKey, 'foto_before_')) {
                        $idx = substr($pKey, -1);
                        $prevPhoto = $existingCycle?->{"foto_{$idx}"} ?? $kempu->main?->{"foto_{$idx}"};
                    }
                    $finalPhotos[$pKey] = $prevPhoto;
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
                $resultMessage = "Scan Filling Kempu (PO: {$noPo}) selesai. Seluruh 8 foto Before & After telah lengkap. Kempu siap untuk pemeriksaan QC After Filling.";
            } else {
                // Simpan Sementara / Draft Filling
                $nextStatus    = MasterKempuModel::STATUS_PROD_FILLING_DRAFT;
                $toLocation    = MasterKempuModel::LOC_PRODUKSI;
                $condition     = 'OK';
                $actionResult  = 'DRAFT';
                $actionTitle   = 'Filling Kempu (Simpan Sementara / Draft)';
                $resultMessage = "Data Filling Kempu (PO: {$noPo}) berhasil disimpan sementara (Draft). Kempu dapat discan ulang setelah pengisian selesai untuk melengkapi foto.";
            }
        } elseif ($cardKey === 'cuci-kempu') {
            // Reused siklus bertambah +1 di Cuci Kempu Produksi
            $currentReused = min(21, $currentReused + 1);
            $nextStatus    = MasterKempuModel::STATUS_PROD_CUCI_KEMPU;
            $toLocation    = MasterKempuModel::LOC_PRODUKSI;
            $condition     = 'OK';
            $actionResult  = 'OK';
            $resultMessage = "Cuci Kempu berhasil diselesaikan (Siklus Reused bertambah: {$currentReused}/21x). Kempu siap untuk proses Scan 1 Filling.";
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

            // Jika prosesnya Transfer Out to WFG (baik scan normal maupun force scan),
            // lokasi kempu wajib diset ke IN_TRANSIT (belum masuk stok fisik WFG sampai di-Transfer In oleh WFG)
            $isTransferOutToWfg = ($cardKey === 'transfer-out-to-wfg') ||
                ($cardKey === 'prod-force' && in_array($forceTarget ?? '', ['PROD_TRANSFER_OUT_WFG', 'TRANSFER-OUT-TO-WFG']));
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
            } elseif ($cardKey === 'cuci-kempu' || ($cardKey === 'prod-force' && in_array($forceTarget, ['PROD_CUCI_KEMPU', 'CUCI-KEMPU']))) {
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
                'is_force_scan'  => ($cardKey === 'prod-force'),
                'force_target'   => $forceTarget ?? null,
                'input_method'   => $isManual ? 'MANUAL' : 'SCANNER',
                'is_manual'      => $isManual,
            ];

            if ($cardKey === 'scan-1-filling-kempu') {
                $trackingMetadata['no_po']    = $noPo;
                $trackingMetadata['is_draft'] = $isDraft;
                $trackingMetadata['photos']   = $finalPhotos;
            }

            // Auto-insert step "Transfer Out To Produksi" di WPM jika kempu bypass langsung dari QC PM Release
            if ($isBypassWpm) {
                // User ID 93 adalah akun dari database project_warehouse (BUKAN ID dari aplikasi/portal produksi)
                $wpmWarehouseUserId = 48;
                $wpmWarehouseUser   = User::find($wpmWarehouseUserId);

                if (!$wpmWarehouseUser) {
                    // Fallback jika belum ada di database lokal/baru
                    DB::table('users')->insert([
                        'id'           => 93,
                        'username'     => 'wpm_system',
                        'nama_lengkap' => 'WPM System (Warehouse)',
                        'email'        => 'wpm_system@pt-bas.co.id',
                        'password'     => bcrypt('wpm_auto_system_93'),
                        'jabatan'      => 'operator',
                        'departemen'   => 'Warehouse',
                        'bagian'       => 'WPM',
                        'is_active'    => 1,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                    $wpmWarehouseUser = User::find($wpmWarehouseUserId);
                }

                $wpmOperatorName = $wpmWarehouseUser?->nama_lengkap
                    ?? $wpmWarehouseUser?->username
                    ?? $wpmWarehouseUser?->name
                    ?? 'Foreman';

                KempuTrackingHistoryModel::create([
                    'kempu_master_id' => $kempu->id,
                    'id_kempu'        => $kempu->id_kempu,
                    'stage'           => 'WPM',
                    'action'          => 'Transfer Out To Produksi',
                    'action_result'   => 'SUCCESS',
                    'from_location'   => MasterKempuModel::LOC_WPM,
                    'to_location'     => MasterKempuModel::LOC_PRODUKSI,
                    'reused_count'    => $currentReused,
                    'condition'       => $condition,
                    'notes'           => '[Fisik: Barcode: Ada, RFID: Ada, Kitir: Ada] [Input Manual] [Supervisi: Bypass Alur Status PAS]',
                    'metadata'        => [
                        'app_source'        => 'warehouse', // Sumber aplikasi adalah Warehouse (project_warehouse), bukan produksi
                        'operator_name'     => $wpmOperatorName,
                        'operator_email'    => $wpmWarehouseUser?->email ?? null,
                        'operator_nik'      => $wpmWarehouseUser?->nik ?? null,
                        'warehouse_user_id' => $wpmWarehouseUserId,
                        'is_auto_step'      => true,
                        'auto_reason'       => 'Bypass Transfer In from WPM (QC PM Released)',
                        'previous_status'   => $currentStatus,
                        'triggered_by'      => $operatorName,
                        'triggered_source'  => $appSource,
                    ],
                    'created_by'      => $wpmWarehouseUserId, // Strictly ID 93 dari database project_warehouse
                ]);

                $trackingMetadata['is_wpm_bypassed'] = true;
            }

            KempuTrackingHistoryModel::create([
                'kempu_master_id' => $kempu->id,
                'id_kempu'        => $kempu->id_kempu,
                'stage'           => ($cardKey === 'prod-force' ? 'PRODUKSI_FORCE' : 'PRODUKSI'),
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
                    $q->where('id_kempu', 'like', "%{$s}%")
                        ->orWhere('rfid', 'like', "%{$s}%")
                        ->orWhere('no_spb', 'like', "%{$s}%")
                        ->orWhere('keterangan', 'like', "%{$s}%")
                        ->orWhereHas('main', function ($mq) use ($s) {
                            $mq->where('no_po', 'like', "%{$s}%")
                                ->orWhere('current_location', 'like', "%{$s}%")
                                ->orWhere('current_status', 'like', "%{$s}%");
                        })
                        ->orWhereHas('cycleFillings', function ($cq) use ($s) {
                            $cq->where('no_po', 'like', "%{$s}%");
                        });
                    if (is_numeric($s)) {
                        $q->orWhere('id', (int)$s);
                    }
                });
            }

            $paginated = $query->latest('updated_at')->paginate($perPage);

            return response()->json([
                'status'     => true,
                'view_mode'  => 'all',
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
                    $q->where('id_kempu', 'like', "%{$s}%")
                        ->orWhere('rfid', 'like', "%{$s}%")
                        ->orWhere('no_spb', 'like', "%{$s}%")
                        ->orWhere('keterangan', 'like', "%{$s}%")
                        ->orWhereHas('main', function ($mq) use ($s) {
                            $mq->where('no_po', 'like', "%{$s}%");
                        })
                        ->orWhereHas('cycleFillings', function ($cq) use ($s) {
                            $cq->where('no_po', 'like', "%{$s}%");
                        });
                    if (is_numeric($s)) {
                        $q->orWhere('id', (int)$s);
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

            $paginated = $query->orderBy(
                KempuMainModel::selectRaw('COALESCE(last_scanned_at, updated_at)')
                    ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                    ->latest('id')
                    ->limit(1),
                'desc'
            )->orderByDesc('id')->paginate($perPage);

            return response()->json([
                'status'     => true,
                'view_mode'  => 'current',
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
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Filter Pencarian
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('id_kempu', 'like', "%{$s}%")
                    ->orWhere('notes', 'like', "%{$s}%")
                    ->orWhere('action', 'like', "%{$s}%")
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.operator_name')) LIKE ?", ["%{$s}%"])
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

        $paginated = $query->latest('id')->paginate($perPage);

        return response()->json([
            'status'     => true,
            'view_mode'  => 'history',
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
                        $main?->current_status ?? '-',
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
                        $main?->current_status ?? '-',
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
