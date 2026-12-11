<?php

namespace App\Http\Controllers\Wfg;

use App\Http\Controllers\Controller;
use App\Models\Kempu\KempuCycleFillingModel;
use App\Models\Kempu\KempuMainModel;
use App\Models\Kempu\KempuTrackingHistoryModel;
use App\Models\Kempu\MasterKempuModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WfgKempuController extends Controller
{
    /**
     * Konfigurasi Card di WFG
     */
    public static function getCards(): array
    {
        return [
            'transfer-in-from-produksi' => [
                'key'         => 'transfer-in-from-produksi',
                'title'       => 'Transfer in From Produksi',
                'status_name' => MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD,
                'location'    => MasterKempuModel::LOC_WFG,
                'from_loc'    => MasterKempuModel::LOC_PRODUKSI,
                'to_loc'      => MasterKempuModel::LOC_WFG,
                'stage'       => 'WFG',
                'description' => 'Penerimaan kempu yang telah terisi (filling) dari bagian Produksi ke Warehouse Finished Goods (WFG).',
                'icon'        => 'ri-inbox-archive-line',
                'badge_color' => 'teal',
                'bg_tint'     => '#f0fdfa',
                'icon_color'  => '#0d9488',
                'btn_color'   => '#0f766e',
                'btn_text'    => 'Buka Scanner Transfer In',
            ],
            'transfer-out-to-pas' => [
                'key'         => 'transfer-out-to-pas',
                'title'       => 'Transfer Out to PAS',
                'status_name' => MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS,
                'location'    => MasterKempuModel::LOC_IN_TRANSIT,
                'from_loc'    => MasterKempuModel::LOC_WFG,
                'to_loc'      => MasterKempuModel::LOC_PAS,
                'stage'       => 'WFG',
                'description' => 'Pengiriman kempu muatan Finished Goods dari WFG menuju Warehouse PT PAS.',
                'icon'        => 'ri-truck-line',
                'badge_color' => 'purple',
                'bg_tint'     => '#f5f3ff',
                'icon_color'  => '#7c3aed',
                'btn_color'   => '#6d28d9',
                'btn_text'    => 'Buka Scanner Transfer Out',
            ],
            'retur-from-pas' => [
                'key'          => 'retur-from-pas',
                'title'        => 'Retur From PAS',
                'status_name'  => MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
                'queue_status' => 'PAS_RETUR_TO_WFG',
                'location'     => MasterKempuModel::LOC_WFG,
                'from_loc'     => MasterKempuModel::LOC_WFG,
                'to_loc'       => MasterKempuModel::LOC_WFG,
                'stage'        => 'WFG',
                'description'  => 'Penerimaan kempu retur yang masih ada isinya dari Warehouse PAS. Menunggu pemeriksaan QC (Cek Retur).',
                'icon'         => 'ri-reply-all-line',
                'badge_color'  => 'warning',
                'bg_tint'      => '#fffbeb',
                'icon_color'   => '#d97706',
                'btn_color'    => '#b45309',
                'btn_text'     => 'Buka Scanner Retur PAS',
            ],
        ];
    }

    /**
     * Halaman Card Hub Kempu WFG
     */
    public function index()
    {
        $cards = self::getCards();

        // Hitung kempu dengan status masing-masing card beserta daftar ID kempu
        foreach ($cards as $key => &$card) {
            $filterStatus = $card['queue_status'] ?? $card['status_name'];
            $pendingItems = MasterKempuModel::getPendingItemsByStatuses([$filterStatus], true);
            $card['pending_items'] = $pendingItems;
            $card['count'] = count($pendingItems);
        }
        unset($card);

        $totalWfg = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_WFG)
                ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->count();

        return view('wfg.kempu.index', compact('cards', 'totalWfg'));
    }

    /**
     * Halaman Scanner Khusus Card di WFG
     */
    public function scan($cardKey)
    {
        $cards = self::getCards();

        if (!array_key_exists($cardKey, $cards)) {
            return redirect()->route('wfg.kempu.index')->with('error', 'Pilihan proses kempu tidak valid.');
        }

        $card = $cards[$cardKey];
        $filterStatus = $card['queue_status'] ?? $card['status_name'];
        $pendingItems = MasterKempuModel::getPendingItemsByStatuses([$filterStatus], true);
        $canManualInput = MasterKempuModel::canManualInput();

        return view('wfg.kempu.scan', compact('card', 'cards', 'canManualInput', 'pendingItems'));
    }

    /**
     * Cek apakah user saat ini memiliki wewenang untuk input/koreksi reused kempu
     */
    public static function canEditReused($user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        // Permission berwenang
        if ($user->hasAnyPermission(['super-admin', 'wfg-kempu-reused'])) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah user saat ini memiliki wewenang supervisi untuk bypass alur proses di WFG Kempu.
     */
    public static function canSupervisi($user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        return $user->hasAnyPermission(['super-admin', 'wfg-kempu-supervisi'])
            || (method_exists($user, 'hasRole') && $user->hasRole('super-admin'))
            || ($user->is_admin ?? false);
    }

    /**
     * Cek apakah status kempu saat ini adalah status yang belum melalui Scan 1 Filling di Produksi
     * (misal datang langsung dari WPM, QC PM, atau tahap awal Produksi) sehingga perlu +1 reused saat tiba di WFG.
     */
    public static function isPreScan1Status(string $status): bool
    {
        $statusUpper = strtoupper(trim($status));
        $statusNormalized = str_replace([' ', '-'], '_', $statusUpper);

        $allowedStatuses = [
            // 1. WPM Transfer Out to Produksi
            MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD, // 'WPM_TRANSFER_OUT_TO_PROD'
            'WPM_TRANSFER_OUT_TO_PROD',
            'WPM_TRANSFER_OUT_PROD',
            'TRANSFER OUT TO PRODUKSI',
            'TRANSFER_OUT_TO_PRODUKSI',
            'TRANSFER OUT TO PROD',
            'TRANSFER_OUT_TO_PROD',
            'WPM TRANSFER OUT TO PRODUKSI',
            'WPM_TRANSFER_OUT_TO_PRODUKSI',
            'IN_TRANSIT_PRODUKSI',
            'IN TRANSIT PRODUKSI',
            'IN_TRANSIT_PROD',
            MasterKempuModel::STATUS_IN_TRANSIT_PROD,

            // 2. Produksi Penerimaan (Transfer In)
            MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM, // 'PROD_TRANSFER_IN_FROM_WPM'
            'PROD_TRANSFER_IN_FROM_WPM',
            'PROD_TRANSFER_IN_WPM',
            'TRANSFER IN FROM WPM',
            'TRANSFER_IN_FROM_WPM',
            'PROD_RECEIVED',
            MasterKempuModel::STATUS_PROD_RECEIVED,

            // 3. QC Pre Cuci & Produksi Cuci
            MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
            MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE,
            MasterKempuModel::STATUS_QC_PRE_CUCI_PASSED,
            'QC_PRE_CUCI_PENDING',
            'QC_PRE_CUCI_RELEASE',
            'QC_PRE_CUCI_PASSED',
            'QC PRE CUCI RELEASE',
            'QC PRE CUCI PASSED',
            'QC PRE CUCI LOLOS (OK)',
            'QC_PRE_CUCI_LOLOS_(OK)',
            'QC_PROD_PENDING',
            MasterKempuModel::STATUS_QC_PROD_PENDING,
            'QC_PROD_PASSED',
            MasterKempuModel::STATUS_QC_PROD_PASSED,
            'QC PROSES PASSED',
            'QC PROSES LOLOS (OK)',
            'QC_PROSES_PASSED',
            'QC_PROSES_LOLOS_(OK)',
            MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
            'PROD_CUCI_KEMPU',
            'CUCI KEMPU',
            'CUCI_KEMPU',
            'CUCI_KEMPU_COMPLETED',
            'CUCI KEMPU COMPLETED',
            'CUCI KEMPU SELESAI',

            // 4. Produksi Filling & QC After Filling
            MasterKempuModel::STATUS_PROD_FILLING_KEMPU,
            'PROD_FILLING_KEMPU',
            'FILLING KEMPU',
            'FILLING_KEMPU',
            MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
            MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE,
            MasterKempuModel::STATUS_QC_AFTER_FILLING_PASSED,
            'QC_AFTER_FILLING_PENDING',
            'QC_AFTER_FILLING_RELEASE',
            'QC_AFTER_FILLING_PASSED',
            'QC AFTER FILLING RELEASE',
            'QC AFTER FILLING PASSED',
            'QC AFTER FILLING LOLOS (OK)',
            'QC_AFTER_FILLING_LOLOS_(OK)',

            // 5. Produksi Transfer Out to WFG
            MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG,
            'PROD_TRANSFER_OUT_TO_WFG',
            'PROD_TRANSFER_OUT_WFG',
            'TRANSFER OUT TO WFG',
            'TRANSFER_OUT_TO_WFG',
            'PRODUKSI TRANSFER OUT TO WFG',
            'PRODUKSI_TRANSFER_OUT_TO_WFG',

            // 6. QC PM & Registrasi Awal di WPM
            MasterKempuModel::STATUS_QC_PM_PENDING,
            MasterKempuModel::STATUS_QC_PM_RELEASE,
            MasterKempuModel::STATUS_QC_PM_PASSED,
            'QC_PM_PENDING',
            'QC_PM_RELEASE',
            'QC PM RELEASE',
            'QC PM PASSED',
            'QC_PM_PASSED',
            MasterKempuModel::STATUS_REGISTERED,
            'REGISTERED',
            MasterKempuModel::STATUS_GR_COMPLETED,
            'GR_COMPLETED',

            // 7. WPM Penerimaan Kempu dari PAS
            MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS,
            'WPM_TRANSFER_IN_FROM_PAS',
            'WPM_TRANSFER_IN_PAS',
            'TRANSFER_IN_FROM_PAS',
            'TRANSFER IN FROM PAS',
        ];

        return in_array($statusUpper, $allowedStatuses, true) ||
            in_array($statusNormalized, $allowedStatuses, true);
    }

    /**
     * Validasi alur urutan status dan pencegahan duplikat scan di WFG
     */
    public static function validateStatusFlow($kempu, string $cardKey, $user = null): array
    {
        $result = self::evaluateStatusFlow($kempu, $cardKey, $user);
        if (empty($result['valid']) && !empty($result['message'])) {
            $currentStatus = trim((string) ($kempu->main?->current_status ?? $kempu->current_status ?? ''));
            $result['message'] = MasterKempuModel::appendNormalizedStatus((string) $result['message'], $currentStatus);
        }

        return $result;
    }

    /**
     * Evaluasi inti alur urutan status dan pencegahan duplikat scan di WFG
     */
    private static function evaluateStatusFlow($kempu, string $cardKey, $user = null): array
    {
        $user = $user ?? Auth::user();
        $currentStatus   = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $currentLocation = trim($kempu->main?->current_location ?? $kempu->current_location ?? '');
        $statusLabel     = MasterKempuModel::formatStatusLabel($currentStatus);

        // 1. Cek jika kempu berstatus SCRAP
        if (strcasecmp($currentStatus, MasterKempuModel::STATUS_SCRAPPED) === 0 || strcasecmp($kempu->status ?? '', 'nonaktif') === 0) {
            return [
                'valid'     => false,
                'is_bypass' => false,
                'message'   => "Flow Salah! Kempu sudah berstatus SCRAP / Nonaktif dan tidak dapat diproses lagi.",
            ];
        }

        // 2. Cek jika kempu berstatus REPAIR di Workshop Engineering
        if (strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 || strcasecmp($currentStatus, 'ENG_REPAIR') === 0) {
            return [
                'valid'     => false,
                'is_bypass' => false,
                'message'   => "Flow Salah! Kempu belum scan Repair oleh Tim Engineering.",
            ];
        }

        // 3. Cek jika kempu berstatus REPRO di Produksi (Produk Reject After Filling)
        if (
            strcasecmp($currentStatus, MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO) === 0 ||
            strcasecmp($currentStatus, 'QC_AFTER_FILLING_REPRO') === 0 ||
            strcasecmp($currentStatus, 'REPRO') === 0 ||
            str_contains(strtoupper($currentStatus), 'REPRO')
        ) {
            return [
                'valid'     => false,
                'is_bypass' => false,
                'message'   => MasterKempuModel::getNextRequiredStepMessage($currentStatus, $currentLocation)
                    ?? "Flow Salah! Kempu belum scan Repro Kempu oleh Tim Produksi.",
            ];
        }

        // 4. Cek jika kempu masih berstatus Ditahan / HOLD oleh QC
        if (
            strcasecmp($currentStatus, MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD) === 0 ||
            strcasecmp($currentStatus, MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD) === 0 ||
            strcasecmp($currentStatus, MasterKempuModel::STATUS_QC_PM_HOLD) === 0 ||
            str_contains(strtoupper($currentStatus), '_HOLD')
        ) {
            return [
                'valid'     => false,
                'is_bypass' => false,
                'message'   => MasterKempuModel::getNextRequiredStepMessage($currentStatus, $currentLocation)
                    ?? "Flow Salah! Kempu masih ditahan (HOLD) oleh Tim QC.",
            ];
        }

        switch ($cardKey) {
            case 'transfer-in-from-produksi':
                // 1. Cek duplikat scan
                if (
                    strcasecmp($currentStatus, 'Transfer in From Produksi') === 0 ||
                    strcasecmp($currentStatus, MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD) === 0 ||
                    strcasecmp($currentStatus, 'WFG_TRANSFER_IN_PROD') === 0 ||
                    strcasecmp($currentStatus, MasterKempuModel::STATUS_WFG_RECEIVED) === 0
                ) {
                    return [
                        'valid'     => false,
                        'is_bypass' => false,
                        'message'   => 'Flow Salah! Kempu sudah scan Transfer In From Produksi. Silakan lanjutkan ke tahap Transfer Out to PAS oleh Tim WFG.',
                    ];
                }

                // 2. Wajib berstatus PROD_TRANSFER_OUT_TO_WFG (sudah ditransfer out oleh Produksi)
                $allowedPrev = [
                    'transfer out to wfg',
                    'transfer_out_to_wfg',
                    'prod_transfer_out_to_wfg',
                    'prod_transfer_out_wfg',
                    'in_transit_wfg',
                    strtolower(MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG),
                    strtolower(MasterKempuModel::STATUS_IN_TRANSIT_WFG),
                ];

                $currentStatusClean = strtolower(str_replace(['-', ' '], '_', $currentStatus));
                $isNormalValid = in_array(strtolower($currentStatus), $allowedPrev, true) ||
                    in_array($currentStatusClean, $allowedPrev, true);

                if (!$isNormalValid) {
                    // Status bukan PROD_TRANSFER_OUT_TO_WFG -> Memerlukan wfg-kempu-supervisi untuk bypass
                    if (!self::canSupervisi($user)) {
                        $flowMsg = MasterKempuModel::getNextRequiredStepMessage($currentStatus, $currentLocation);
                        return [
                            'valid'     => false,
                            'is_bypass' => false,
                            'message'   => $flowMsg ?? "Flow Salah! Kempu belum scan Transfer Out to WFG oleh Tim Produksi.",
                        ];
                    }

                    // User memiliki permission supervisi, diizinkan bypass
                    return [
                        'valid'     => true,
                        'is_bypass' => true,
                        'message'   => "Mode Supervisi: Kempu diproses dengan Bypass Alur (Status sebelumnya: {$statusLabel}).",
                    ];
                }
                break;

            case 'transfer-out-to-pas':
                // 1. Cek duplikat scan
                if (
                    strcasecmp($currentStatus, 'Transfer Out to PAS') === 0 ||
                    strcasecmp($currentStatus, MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS) === 0 ||
                    strcasecmp($currentStatus, 'WFG_TRANSFER_OUT_PAS') === 0 ||
                    strcasecmp($currentStatus, MasterKempuModel::STATUS_IN_TRANSIT_PAS) === 0
                ) {
                    return [
                        'valid'     => false,
                        'is_bypass' => false,
                        'message'   => 'Flow Salah! Kempu sudah scan Transfer Out to PAS. Silakan lanjutkan ke tahap Transfer In From BAS oleh Tim PAS.',
                    ];
                }

                // 2. Wajib berstatus STATUS_WFG_TRANSFER_IN_PROD (harus transfer in dulu di WFG)
                $allowedPrev = [
                    'transfer in from produksi',
                    'wfg_transfer_in_from_prod',
                    'wfg_transfer_in_prod',
                    'wfg_received',
                    strtolower(MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD),
                    strtolower(MasterKempuModel::STATUS_WFG_RECEIVED),
                ];

                $currentStatusClean = strtolower(str_replace(['-', ' '], '_', $currentStatus));
                $isNormalValid = in_array(strtolower($currentStatus), $allowedPrev, true) ||
                    in_array($currentStatusClean, $allowedPrev, true);

                if (!$isNormalValid) {
                    // Status bukan STATUS_WFG_TRANSFER_IN_PROD -> Memerlukan wfg-kempu-supervisi untuk bypass
                    if (!self::canSupervisi($user)) {
                        $flowMsg = MasterKempuModel::getNextRequiredStepMessage($currentStatus, $currentLocation);
                        return [
                            'valid'     => false,
                            'is_bypass' => false,
                            'message'   => $flowMsg ?? "Flow Salah! Kempu belum scan Transfer In From Produksi oleh Tim WFG.",
                        ];
                    }

                    // User memiliki permission supervisi, diizinkan bypass
                    return [
                        'valid'     => true,
                        'is_bypass' => true,
                        'message'   => "Mode Supervisi: Kempu diproses dengan Bypass Alur (Status sebelumnya: {$statusLabel}).",
                    ];
                }
                break;

            case 'retur-from-pas':
                // 1. Cek duplikat scan
                if (
                    strcasecmp($currentStatus, MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS) === 0 ||
                    strcasecmp($currentStatus, 'WFG_RETUR_FROM_PAS') === 0 ||
                    strcasecmp($currentStatus, 'Retur From PAS') === 0
                ) {
                    return [
                        'valid'     => false,
                        'is_bypass' => false,
                        'message'   => 'Flow Salah! Kempu sudah scan Retur From PAS. Silakan lanjutkan ke tahap Cek Retur oleh Tim QC.',
                    ];
                }

                // 2. Wajib dari Transfer Out to BAS yang berisi (PAS_RETUR_TO_WFG)
                $allowedPrev = [
                    'pas_retur_to_wfg',
                    'transfer out to wfg (retur berisi)',
                    'transfer out to bas (retur berisi ke wfg)',
                    'pas_retur_to_bas_isi',
                    'retur to wfg',
                ];
                if (!in_array(strtolower($currentStatus), $allowedPrev)) {
                    if (!self::canSupervisi($user)) {
                        $flowMsg = MasterKempuModel::getNextRequiredStepMessage($currentStatus, $currentLocation);
                        return [
                            'valid'     => false,
                            'is_bypass' => false,
                            'message'   => $flowMsg ?? "Flow Salah! Kempu belum scan Transfer Out Retur oleh Tim PAS.",
                        ];
                    }

                    return [
                        'valid'     => true,
                        'is_bypass' => true,
                        'message'   => "Mode Supervisi: Kempu diproses dengan Bypass Alur (Status sebelumnya: {$statusLabel}).",
                    ];
                }
                break;
        }

        return ['valid' => true, 'is_bypass' => false, 'message' => null];
    }

    /**
     * Lookup Barcode / ID Kempu (Menampilkan info dasar & validasi status reused)
     */
    public function lookup(Request $request)
    {
        $idKempu = strtoupper(trim($request->input('id_kempu', '')));
        $cardKey = $request->input('card_key');

        if (!$idKempu) {
            return response()->json([
                'status'  => false,
                'message' => 'Barcode / ID Kempu tidak boleh kosong.',
            ], 400);
        }

        $cards = self::getCards();
        if (!isset($cards[$cardKey])) {
            return response()->json([
                'status'  => false,
                'message' => 'Tipe proses kempu tidak valid.',
            ], 400);
        }
        $card = $cards[$cardKey];

        $kempu = MasterKempuModel::with('main')->where('id_kempu', $idKempu)->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu dengan barcode '{$idKempu}' tidak ditemukan dalam Master Kempu.",
            ], 404);
        }

        // Auto-create main jika belum ada
        if (!$kempu->main) {
            $kempu->main()->create([
                'id_kempu'         => $kempu->id_kempu,
                'current_location' => MasterKempuModel::LOC_WFG,
                'current_status'   => 'REGISTERED',
                'reused_count'     => 0,
                'max_reused'       => 21,
                'condition'        => 'OK',
            ]);
            $kempu->load('main');
        }

        $currentStatus = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $reusedCount   = (int)($kempu->main->reused_count ?? 0);
        $isOldKempu    = MasterKempuModel::isOldKempu($kempu->id_kempu);
        $canEditReused = self::canEditReused();
        $flowValidation = self::validateStatusFlow($kempu, $cardKey);

        $willIncrementReused = false;
        $targetReused = $reusedCount;

        // Hanya hitung rencana penambahan reused jika validasi alur status berhasil (valid)
        if ($flowValidation['valid']) {
            if ($cardKey === 'transfer-in-from-produksi') {
                if ($reusedCount > 0) {
                    // Kempu sudah punya siklus pemakaian (> 0x), nilainya tetap dan tidak bertambah di WFG karena siklus sudah dihitung di QC Pre-Cuci
                    $hasReused = true;
                    $willIncrementReused = false;
                    $targetReused = $reusedCount;
                } else {
                    // reusedCount == 0
                    if (!$isOldKempu) {
                        // Kempu Baru (YYMMDD) -> Masuk siklus pemakaian pertama (1x) jika belum di-increment di QC
                        $hasReused = true;
                        $willIncrementReused = true;
                        $targetReused = 1;
                    } else {
                        // Kempu Lama -> jika masih 0, wajib registrasi reused oleh otoritator
                        $hasReused = false;
                    }
                }
            } else {
                // Transfer Out to PAS
                $hasReused = (!$isOldKempu || $reusedCount > 0);
            }
        } else {
            $hasReused = (!$isOldKempu || $reusedCount > 0);
        }

        $isManual = $request->boolean('is_manual') || $request->input('input_type') === 'manual';
        if ($isManual) {
            if (!MasterKempuModel::canManualInput()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Akses ditolak: Operator tidak memiliki izin untuk mengetik ID kempu secara manual. Wajib menggunakan pemindai kamera/barcode.',
                ], 403);
            }
        }

        $cycleFilling = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
            ->where('reused_count', $reusedCount)
            ->whereNotNull('no_po')
            ->where('no_po', '!=', '')
            ->first();

        $latestFilledCycle = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
            ->whereNotNull('no_po')
            ->where('no_po', '!=', '')
            ->latest('id')
            ->first();

        $cycleNoPo = $cycleFilling?->no_po
            ?: ($kempu->main?->no_po
                ?: ($latestFilledCycle?->no_po
                    ?: ($kempu->no_spb ?? '')));

        if (empty($cycleNoPo)) {
            $lastTracking = KempuTrackingHistoryModel::where('kempu_master_id', $kempu->id)
                ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.no_po')) IS NOT NULL AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.no_po')) != ''")
                ->latest('id')
                ->first();
            if ($lastTracking && !empty($lastTracking->metadata['no_po'])) {
                $cycleNoPo = $lastTracking->metadata['no_po'];
            }
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'id'                     => $kempu->id,
                'id_kempu'               => $kempu->id_kempu,
                'is_old_kempu'           => $isOldKempu,
                'is_new_kempu'           => !$isOldKempu,
                'rfid'                   => $kempu->rfid ?? '-',
                'no_po'                  => $cycleNoPo,
                'current_location'       => $kempu->current_location ?? 'WFG',
                'current_status'         => $currentStatus ?: 'REGISTERED',
                'current_status_label'   => MasterKempuModel::formatStatusLabel($currentStatus ?: 'REGISTERED'),
                'reused_count'           => $reusedCount,
                'target_reused_count'    => $targetReused,
                'will_increment_reused'  => $willIncrementReused,
                'max_reused'             => $kempu->max_reused ?? 21,
                'has_reused'             => $hasReused,
                'can_edit_reused'        => $canEditReused,
                'condition'              => $kempu->condition ?? 'OK',
                'has_barcode'            => (bool)($cycleFilling?->has_barcode ?? $kempu->main?->has_barcode ?? true),
                'has_rfid'               => (bool)($cycleFilling?->has_rfid ?? $kempu->main?->has_rfid ?? true),
                'has_nti'                => (bool)($cycleFilling?->has_nti ?? $kempu->main?->has_nti ?? true),
                'last_scanned_at'        => $kempu->last_scanned_at ? $kempu->last_scanned_at->format('d/m/Y H:i') : '-',
                'last_action'            => $kempu->last_action ?? '-',
                'target_status'          => $card['status_name'],
                'card_title'             => $card['title'],
                'is_flow_valid'          => $flowValidation['valid'],
                'is_bypass'              => $flowValidation['is_bypass'] ?? false,
                'bypass_message'         => ($flowValidation['is_bypass'] ?? false) ? $flowValidation['message'] : null,
                'can_supervisi'          => self::canSupervisi(),
                'flow_error'             => $flowValidation['message'],
            ],
        ]);
    }

    /**
     * Konfirmasi Perubahan Status Kempu sesuai Nama Card
     */
    public function confirm(Request $request)
    {
        $idKempu        = strtoupper(trim($request->input('id_kempu', '')));
        $cardKey        = $request->input('card_key');
        $notes          = $request->input('notes');
        $newReusedCount = $request->input('new_reused_count');

        if (!$idKempu || !$cardKey) {
            return response()->json([
                'status'  => false,
                'message' => 'Data input barcode atau proses tidak lengkap.',
            ], 400);
        }

        $cards = self::getCards();
        if (!isset($cards[$cardKey])) {
            return response()->json([
                'status'  => false,
                'message' => 'Tipe proses kempu tidak valid.',
            ], 400);
        }
        $card = $cards[$cardKey];

        $kempu = MasterKempuModel::with('main')->where('id_kempu', $idKempu)->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu dengan barcode '{$idKempu}' tidak ditemukan.",
            ], 404);
        }

        $isManual       = $request->boolean('is_manual');

        if ($isManual && !MasterKempuModel::canManualInput()) {
            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak: Operator tidak memiliki izin untuk mengonfirmasi transaksi dari pengetikan ID manual.',
            ], 403);
        }

        // Validasi Alur Status (Urutan & Cegah Duplikat Scan)
        $flowValidation = self::validateStatusFlow($kempu, $cardKey);
        if (!$flowValidation['valid']) {
            return response()->json([
                'status'  => false,
                'message' => $flowValidation['message'],
            ], 422);
        }

        $isBypass = $flowValidation['is_bypass'] ?? false;
        if ($isBypass && !self::canSupervisi()) {
            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak: Anda tidak memiliki permission wfg-kempu-supervisi untuk melakukan bypass step.',
            ], 403);
        }

        $currentStatus = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $currentReused = (int)($kempu->main?->reused_count ?? 0);
        $isOldKempu    = MasterKempuModel::isOldKempu($kempu->id_kempu);

        $targetReused = $currentReused;

        if ($cardKey === 'transfer-in-from-produksi') {
            if ($currentReused > 0) {
                // Kempu sudah memiliki siklus pemakaian (> 0x), pertahankan nilai reused yang sudah tercatat
                $targetReused = $currentReused;
            } else {
                // currentReused == 0
                if (!$isOldKempu) {
                    // Kempu baru siklus baru -> otomatis menjadi 1x saat pertama kali tiba di WFG
                    $targetReused = 1;
                } else {
                    // Kempu lama belum punya nilai reused
                    if ($newReusedCount !== null && $newReusedCount !== '') {
                        if (!self::canEditReused()) {
                            return response()->json([
                                'status'  => false,
                                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk menetapkan siklus Reused kempu lama. Harap hubungi Foreman / Supervisor.',
                            ], 403);
                        }

                        if (!is_numeric($newReusedCount) || $newReusedCount < 1 || $newReusedCount > 21) {
                            return response()->json([
                                'status'  => false,
                                'message' => 'Nilai siklus Reused harus berupa angka antara 1 sampai 21x.',
                            ], 422);
                        }

                        $targetReused = (int)$newReusedCount;
                    } else {
                        return response()->json([
                            'status'  => false,
                            'message' => 'Kempu lama belum memiliki data siklus Reused. Silakan input nilai Reused fisik terlebih dahulu oleh user yang berwenang.',
                        ], 422);
                    }
                }
            }
        } else {
            // Transfer Out to PAS
            if ($currentReused <= 0 && $isOldKempu) {
                if ($newReusedCount !== null && $newReusedCount !== '') {
                    if (!self::canEditReused()) {
                        return response()->json([
                            'status'  => false,
                            'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk menetapkan siklus Reused kempu lama.',
                        ], 403);
                    }
                    $targetReused = (int)$newReusedCount;
                } else {
                    return response()->json([
                        'status'  => false,
                        'message' => 'Kempu lama belum memiliki data siklus Reused.',
                    ], 422);
                }
            }
        }

        $hasBarcode     = filter_var($request->input('has_barcode', true), FILTER_VALIDATE_BOOLEAN);
        $hasRfid        = filter_var($request->input('has_rfid', true), FILTER_VALIDATE_BOOLEAN);
        $hasNti         = filter_var($request->input('has_nti', true), FILTER_VALIDATE_BOOLEAN);

        // Ringkasan Checklist Fisik
        $physicalCheck = [];
        $physicalCheck[] = 'Barcode: ' . ($hasBarcode ? 'Ada' : 'Tidak Ada');
        $physicalCheck[] = 'RFID: ' . ($hasRfid ? 'Ada' : 'Tidak Ada');
        $physicalCheck[] = 'NTI: ' . ($hasNti ? 'Ada' : 'Tidak Ada');
        $checklistStr = '[Fisik: ' . implode(', ', $physicalCheck) . ']';
        $finalNotes = $notes ? $checklistStr . ' - ' . $notes : $checklistStr;
        if ($isManual) {
            $finalNotes .= ' [Input Manual]';
        }

        if ($isBypass) {
            $finalNotes .= ' [Bypass Alur - Supervisi]';
        }

        $targetStatus   = $card['status_name'];
        $targetLocation = $card['location'];
        $toLocation     = $card['to_loc'];
        $actionTitle    = $card['title'];

        if ($cardKey === 'retur-from-pas') {
            $targetStatus   = MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS;
            $targetLocation = MasterKempuModel::LOC_WFG;
            $toLocation     = MasterKempuModel::LOC_WFG;
            $actionTitle    = 'Retur From PAS (Diterima di WFG)';
        }

        DB::beginTransaction();
        try {
            if (!$kempu->main) {
                $kempu->main()->create([
                    'id_kempu'         => $kempu->id_kempu,
                    'current_location' => $targetLocation,
                    'current_status'   => $targetStatus,
                    'reused_count'     => $targetReused,
                    'max_reused'       => 21,
                    'condition'        => 'OK',
                    'has_barcode'      => $hasBarcode,
                    'has_rfid'         => $hasRfid,
                    'has_nti'        => $hasNti,
                    'last_scanned_at'  => now(),
                    'last_action'      => $actionTitle,
                ]);
            } else {
                $kempu->main->update([
                    'current_status'   => $targetStatus,
                    'current_location' => $targetLocation,
                    'reused_count'     => $targetReused,
                    'has_barcode'      => $hasBarcode,
                    'has_rfid'         => $hasRfid,
                    'has_nti'          => $hasNti,
                    'last_scanned_at'  => now(),
                    'last_action'      => $actionTitle,
                ]);
            }

            // Simpan / perbarui status kelengkapan fisik per siklus reused
            KempuCycleFillingModel::updateOrCreate(
                [
                    'kempu_master_id' => $kempu->id,
                    'reused_count'    => $targetReused,
                ],
                [
                    'id_kempu'    => $kempu->id_kempu,
                    'has_barcode' => $hasBarcode,
                    'has_rfid'    => $hasRfid,
                    'has_nti'     => $hasNti,
                ]
            );

            KempuTrackingHistoryModel::create([
                'kempu_master_id' => $kempu->id,
                'id_kempu'        => $kempu->id_kempu,
                'stage'           => $card['stage'],
                'action'          => $actionTitle,
                'action_result'   => ($cardKey === 'transfer-out-to-pas') ? 'TRANSFERRED' : 'SUCCESS',
                'from_location'   => $card['from_loc'],
                'to_location'     => $toLocation,
                'reused_count'    => $targetReused,
                'condition'       => $kempu->main->condition ?? 'OK',
                'notes'           => $finalNotes,
                'metadata'        => [
                    'has_barcode'  => $hasBarcode,
                    'has_rfid'     => $hasRfid,
                    'has_nti'      => $hasNti,
                    'input_method' => $isManual ? 'MANUAL' : 'SCANNER',
                    'is_manual'    => $isManual,
                    'is_bypass'    => $isBypass,
                ],
                'created_by'      => Auth::id(),
            ]);

            DB::commit();

            if ($cardKey === 'retur-from-pas') {
                $successMsg = "Kempu {$kempu->id_kempu} berhasil diterima sebagai Retur dari PAS di WFG dan siap untuk diperiksa oleh QC (Cek Retur).";
            } else {
                $targetStatusLabel = MasterKempuModel::formatStatusLabel($targetStatus);
                $successMsg = "Kempu {$kempu->id_kempu} berhasil dikonfirmasi ke status '{$targetStatusLabel}'";
                if ($targetReused > $currentReused) {
                    $successMsg .= " (Siklus Reused otomatis bertambah: {$currentReused}x → {$targetReused}/21x).";
                } else {
                    $successMsg .= " (Reused: {$targetReused}/21x).";
                }
            }

            return response()->json([
                'status'  => true,
                'message' => $successMsg,
                'data'    => [
                    'id_kempu'        => $kempu->id_kempu,
                    'rfid'            => $kempu->rfid ?? '-',
                    'new_status'      => $targetStatus,
                    'new_location'    => $toLocation,
                    'reused_count'    => $targetReused,
                    'timestamp'       => now()->format('d/m/Y H:i:s'),
                    'user'            => Auth::user()->nama_lengkap ?? Auth::user()->username ?? 'Operator',
                    'notes'           => $notes,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengonfirmasi kempu: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update/Koreksi Nilai Reused Khusus User Berwenang
     */
    public function updateReused(Request $request)
    {
        if (!self::canEditReused()) {
            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah siklus Reused kempu.',
            ], 403);
        }

        $idKempu = strtoupper(trim($request->input('id_kempu', '')));
        $newReused = $request->input('reused_count');

        if (!$idKempu || !is_numeric($newReused) || $newReused < 0 || $newReused > 21) {
            return response()->json([
                'status'  => false,
                'message' => 'ID Kempu dan nilai Reused (0 - 21x) wajib valid.',
            ], 422);
        }

        $kempu = MasterKempuModel::with('main')->where('id_kempu', $idKempu)->first();
        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu {$idKempu} tidak ditemukan.",
            ], 404);
        }

        $cycleFilling = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
            ->where('reused_count', (int)$newReused)
            ->first();

        $mainData = [
            'reused_count' => (int)$newReused,
            'has_barcode'  => (bool)($cycleFilling?->has_barcode ?? true),
            'has_rfid'     => (bool)($cycleFilling?->has_rfid ?? true),
            'has_nti'      => (bool)($cycleFilling?->has_nti ?? true),
            'no_po'        => $cycleFilling?->no_po ?? null,
            'foto_1'       => $cycleFilling?->foto_1 ?? null,
            'foto_2'       => $cycleFilling?->foto_2 ?? null,
            'foto_3'       => $cycleFilling?->foto_3 ?? null,
            'foto_4'       => $cycleFilling?->foto_4 ?? null,
            'last_action'  => 'Koreksi Reused Manual oleh ' . (Auth::user()->nama_lengkap ?? Auth::user()->username),
        ];

        if (!$kempu->main) {
            $mainData['id_kempu']         = $kempu->id_kempu;
            $mainData['current_location'] = MasterKempuModel::LOC_WFG;
            $mainData['current_status']   = 'REGISTERED';
            $mainData['max_reused']       = 21;
            $mainData['condition']        = 'OK';
            $kempu->main()->create($mainData);
        } else {
            $kempu->main->update($mainData);
        }

        $kempu->recordTracking(
            stage: 'WFG',
            action: 'Koreksi Reused Manual',
            actionResult: 'UPDATED',
            fromLocation: $kempu->main?->current_location ?? MasterKempuModel::LOC_WFG,
            toLocation: $kempu->main?->current_location ?? MasterKempuModel::LOC_WFG,
            condition: $kempu->main?->condition ?? 'OK',
            notes: "Siklus Reused disesuaikan manual ke {$newReused}x",
            userId: Auth::id()
        );

        return response()->json([
            'status'       => true,
            'message'      => "Nilai Reused kempu {$idKempu} berhasil diperbarui menjadi {$newReused}x.",
            'reused_count' => (int)$newReused,
            'data'         => [
                'id_kempu'     => $idKempu,
                'reused_count' => (int)$newReused,
            ],
        ]);
    }

    /**
     * Riwayat scan sesi terkini di WFG
     */
    public function recentScans(Request $request)
    {
        $cardKey = $request->input('card_key');
        $query = KempuTrackingHistoryModel::where('stage', 'WFG')
            ->with(['createdBy:id,username,nama_lengkap', 'masterKempu:id,id_kempu,rfid'])
            ->latest('id')
            ->take(20);

        if ($cardKey) {
            $cards = self::getCards();
            if (isset($cards[$cardKey])) {
                $query->where('action', $cards[$cardKey]['title']);
            }
        }

        $list = $query->get();

        return response()->json([
            'status' => true,
            'data'   => $list,
        ]);
    }

    /**
     * Halaman Report Scan Kempu WFG
     */
    public function report(Request $request)
    {
        $cards = self::getCards();

        $totalCurrentWfg = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_WFG)
                ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->count();

        $totalTransferInToday = KempuTrackingHistoryModel::where('stage', 'WFG')
            ->where('action', 'like', '%Transfer in%')
            ->whereDate('created_at', today())
            ->count();

        $totalTransferInAll = KempuTrackingHistoryModel::where('stage', 'WFG')
            ->where('action', 'like', '%Transfer in%')
            ->count();

        $totalTransferOutToday = KempuTrackingHistoryModel::where('stage', 'WFG')
            ->where('action', 'like', '%Transfer Out%')
            ->whereDate('created_at', today())
            ->count();

        $totalTransferOutAll = KempuTrackingHistoryModel::where('stage', 'WFG')
            ->where('action', 'like', '%Transfer Out%')
            ->count();

        $totalWarning = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_WFG)
                ->where('reused_count', '>=', 18);
        })->count();

        return view('wfg.kempu.report', compact(
            'cards',
            'totalCurrentWfg',
            'totalTransferInToday',
            'totalTransferInAll',
            'totalTransferOutToday',
            'totalTransferOutAll',
            'totalWarning'
        ));
    }

    /**
     * AJAX Endpoint untuk Data Report Kempu WFG (Server-side Pagination, Filtering & Dynamic Summary)
     */
    public function reportData(Request $request)
    {
        $viewMode = $request->input('view_mode', 'history'); // 'history' | 'current'
        $perPage  = min(100, max(5, (int) $request->input('per_page', 20)));

        if ($viewMode === 'current') {
            // Data kempu yang saat ini berada di lokasi WFG (tanpa kolom foto agar ringan)
            $query = MasterKempuModel::whereHas('main', function ($q) {
                $q->where('current_location', MasterKempuModel::LOC_WFG)
                    ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
            })->with([
                'main:id,kempu_master_id,id_kempu,current_location,current_status,reused_count,max_reused,condition,has_barcode,has_rfid,has_nti,no_po,last_scanned_at,last_action,updated_at',
                'createdBy:id,username,nama_lengkap',
            ]);

            if ($request->filled('search')) {
                $s = trim($request->search);
                $query->where(function ($q) use ($s) {
                    $q->where('kempu_master.id_kempu', 'like', "%{$s}%")
                        ->orWhere('kempu_master.rfid', 'like', "%{$s}%")
                        ->orWhere('kempu_master.no_spb', 'like', "%{$s}%")
                        ->orWhere('kempu_master.keterangan', 'like', "%{$s}%")
                        ->orWhereHas('main', function ($mq) use ($s) {
                            $mq->where('no_po', 'like', "%{$s}%")
                                ->orWhere('last_action', 'like', "%{$s}%");
                        });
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

            // Summary dinamis mengikuti filter aktif
            $summaryBase = clone $query;
            $poSummaryRows = (clone $summaryBase)
                ->leftJoin('kempu_main as km_sum', 'km_sum.kempu_master_id', '=', 'kempu_master.id')
                ->selectRaw("COALESCE(NULLIF(TRIM(km_sum.no_po), ''), NULLIF(TRIM(kempu_master.no_spb), ''), 'Tanpa PO') as po_number, COUNT(DISTINCT kempu_master.id_kempu) as kempu_count")
                ->groupBy('po_number')
                ->orderByDesc('kempu_count')
                ->orderBy('po_number')
                ->get();

            $summary = [
                'total_filtered' => (clone $summaryBase)->count(),
                'normal_count'   => (clone $summaryBase)->whereHas('main', fn($q) => $q->where('reused_count', '<', 18))->count(),
                'warning_count'  => (clone $summaryBase)->whereHas('main', fn($q) => $q->whereBetween('reused_count', [18, 20]))->count(),
                'max_count'      => (clone $summaryBase)->whereHas('main', fn($q) => $q->where('reused_count', '>=', 21))->count(),
                'has_po_count'   => (clone $summaryBase)->whereHas('main', fn($q) => $q->whereNotNull('no_po')->where('no_po', '!=', ''))->count(),
                'po_summary'     => [
                    'rows'        => $poSummaryRows,
                    'total_po'    => $poSummaryRows->filter(fn($r) => $r->po_number !== 'Tanpa PO')->count(),
                    'grand_total' => (int) $poSummaryRows->sum('kempu_count'),
                ],
            ];

            $sortBy    = $request->input('sort_by');
            $sortOrder = strtolower($request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';

            if ($sortBy === 'id_kempu') {
                $query->orderBy('kempu_master.id_kempu', $sortOrder);
            } elseif ($sortBy === 'no_po') {
                $query->orderByRaw(
                    "COALESCE(NULLIF((SELECT no_po FROM kempu_main WHERE kempu_main.kempu_master_id = kempu_master.id ORDER BY id DESC LIMIT 1), ''), kempu_master.no_spb, '') {$sortOrder}"
                );
            } elseif ($sortBy === 'current_location') {
                $query->orderBy(
                    KempuMainModel::select('current_location')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->latest('id')
                        ->limit(1),
                    $sortOrder
                );
            } elseif ($sortBy === 'current_status') {
                $query->orderBy(
                    KempuMainModel::select('current_status')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->latest('id')
                        ->limit(1),
                    $sortOrder
                );
            } elseif ($sortBy === 'condition') {
                $query->orderBy(
                    KempuMainModel::select('condition')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->latest('id')
                        ->limit(1),
                    $sortOrder
                );
            } elseif (in_array($sortBy, ['reused_count', 'reused', 'siklus_reused'])) {
                $query->orderBy(
                    KempuMainModel::select('reused_count')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->latest('id')
                        ->limit(1),
                    $sortOrder
                );
            } else {
                $query->orderBy(
                    KempuMainModel::selectRaw('COALESCE(last_scanned_at, updated_at)')
                        ->whereColumn('kempu_main.kempu_master_id', 'kempu_master.id')
                        ->latest('id')
                        ->limit(1),
                    $sortBy && in_array($sortBy, ['last_scanned_at', 'terakhir_di_scan', 'waktu_scan']) ? $sortOrder : 'desc'
                );
            }

            $paginated = $query->orderByDesc('id')->paginate($perPage);

            $items = collect($paginated->items())->map(function ($row) {
                $main = $row->main;
                $row->is_old_kempu = MasterKempuModel::isOldKempu($row->id_kempu);
                $row->resolved_po = $main?->no_po ?: ($row->no_spb ?: '-');
                $row->status_label = MasterKempuModel::formatStatusLabel($main?->current_status ?? 'WFG_TRANSFER_IN_FROM_PROD');
                return $row;
            });

            return response()->json([
                'status'     => true,
                'view_mode'  => 'current',
                'summary'    => $summary,
                'data'       => $items,
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'total'        => $paginated->total(),
                    'per_page'     => $paginated->perPage(),
                ],
            ]);
        }

        // Default: Log Riwayat Scan WFG (Hanya scan yang berasal dari stasiun WFG)
        $query = KempuTrackingHistoryModel::where(function ($q) {
            $q->where('kempu_tracking_history.stage', 'WFG')
                ->orWhere('kempu_tracking_history.stage', 'like', 'WFG%');
        })->with([
            'createdBy:id,username,nama_lengkap',
            'masterKempu:id,id_kempu,rfid,no_spb,status',
            'masterKempu.main:id,kempu_master_id,no_po',
        ]);

        if ($request->filled('start_date')) {
            $query->whereDate('kempu_tracking_history.created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('kempu_tracking_history.created_at', '<=', $request->end_date);
        }

        if ($request->filled('action') && $request->action !== 'all') {
            $query->where('kempu_tracking_history.action', $request->action);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('kempu_tracking_history.id_kempu', 'like', "%{$s}%")
                    ->orWhere('kempu_tracking_history.notes', 'like', "%{$s}%")
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(kempu_tracking_history.metadata, '$.no_po')) LIKE ?", ["%{$s}%"])
                    ->orWhereHas('masterKempu', function ($mq) use ($s) {
                        $mq->where('rfid', 'like', "%{$s}%")
                            ->orWhere('no_spb', 'like', "%{$s}%")
                            ->orWhereHas('main', fn($mm) => $mm->where('no_po', 'like', "%{$s}%"));
                    })
                    ->orWhereHas('createdBy', function ($uq) use ($s) {
                        $uq->where('username', 'like', "%{$s}%")
                            ->orWhere('nama_lengkap', 'like', "%{$s}%");
                    });
            });
        }

        // Summary dinamis mengikuti filter aktif
        $summaryBase = clone $query;
        $poSummaryRows = (clone $summaryBase)
            ->leftJoin('kempu_master as kmas_sum', 'kmas_sum.id', '=', 'kempu_tracking_history.kempu_master_id')
            ->leftJoin('kempu_main as kmain_sum', 'kmain_sum.kempu_master_id', '=', 'kmas_sum.id')
            ->selectRaw("COALESCE(NULLIF(NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(kempu_tracking_history.metadata, '$.no_po'))), ''), 'null'), NULLIF(TRIM(kmain_sum.no_po), ''), NULLIF(TRIM(kmas_sum.no_spb), ''), 'Tanpa PO') as po_number, COUNT(DISTINCT kempu_tracking_history.id_kempu) as kempu_count")
            ->groupBy('po_number')
            ->orderByDesc('kempu_count')
            ->orderBy('po_number')
            ->get();

        $summary = [
            'total_filtered' => (clone $summaryBase)->count(),
            'transfer_in'    => (clone $summaryBase)->where('kempu_tracking_history.action', 'like', '%Transfer in%')->count(),
            'transfer_out'   => (clone $summaryBase)->where('kempu_tracking_history.action', 'like', '%Transfer Out%')->count(),
            'retur_pas'      => (clone $summaryBase)->where('kempu_tracking_history.action', 'like', '%Retur%')->count(),
            'unique_kempu'   => (clone $summaryBase)->distinct('kempu_tracking_history.id_kempu')->count('kempu_tracking_history.id_kempu'),
            'reused_warning' => (clone $summaryBase)->where('kempu_tracking_history.reused_count', '>=', 18)->count(),
            'po_summary'     => [
                'rows'        => $poSummaryRows,
                'total_po'    => $poSummaryRows->filter(fn($r) => $r->po_number !== 'Tanpa PO')->count(),
                'grand_total' => (int) $poSummaryRows->sum('kempu_count'),
            ],
        ];

        $sortBy    = $request->input('sort_by');
        $sortOrder = strtolower($request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'id_kempu') {
            $query->orderBy('kempu_tracking_history.id_kempu', $sortOrder);
        } elseif ($sortBy === 'no_po') {
            $query->orderByRaw("COALESCE(NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(kempu_tracking_history.metadata, '$.no_po')), ''), 'null'), '') {$sortOrder}");
        } elseif ($sortBy === 'action') {
            $query->orderBy('kempu_tracking_history.action', $sortOrder);
        } elseif ($sortBy === 'condition') {
            $query->orderBy('kempu_tracking_history.condition', $sortOrder);
        } elseif (in_array($sortBy, ['reused_count', 'reused', 'siklus_reused'])) {
            $query->orderBy('kempu_tracking_history.reused_count', $sortOrder);
        } elseif (in_array($sortBy, ['created_at', 'waktu_scan', 'terakhir_di_scan'])) {
            $query->orderBy('kempu_tracking_history.created_at', $sortOrder);
        }

        $paginated = $query->latest('id')->paginate($perPage);

        $items = collect($paginated->items())->map(function ($row) {
            $meta = is_array($row->metadata) ? $row->metadata : [];
            $row->is_old_kempu = MasterKempuModel::isOldKempu($row->id_kempu);
            $row->resolved_po = $meta['no_po'] ?? ($row->masterKempu?->main?->no_po ?: ($row->masterKempu?->no_spb ?: '-'));
            return $row;
        });

        return response()->json([
            'status'     => true,
            'view_mode'  => 'history',
            'summary'    => $summary,
            'data'       => $items,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * Export Report CSV untuk Scan Kempu WFG
     */
    public function exportReport(Request $request)
    {
        $query = KempuTrackingHistoryModel::where(function ($q) {
            $q->where('stage', 'WFG')
                ->orWhere('stage', 'like', 'WFG%');
        })->with([
            'createdBy:id,username,nama_lengkap',
            'masterKempu:id,id_kempu,rfid,no_spb,status',
            'masterKempu.main:id,kempu_master_id,no_po',
        ]);

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('action') && $request->action !== 'all') {
            $query->where('action', $request->action);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('id_kempu', 'like', "%{$s}%")
                    ->orWhere('notes', 'like', "%{$s}%")
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.no_po')) LIKE ?", ["%{$s}%"])
                    ->orWhereHas('masterKempu', function ($mq) use ($s) {
                        $mq->where('rfid', 'like', "%{$s}%")
                            ->orWhere('no_spb', 'like', "%{$s}%")
                            ->orWhereHas('main', fn($mm) => $mm->where('no_po', 'like', "%{$s}%"));
                    })
                    ->orWhereHas('createdBy', function ($uq) use ($s) {
                        $uq->where('username', 'like', "%{$s}%")
                            ->orWhere('nama_lengkap', 'like', "%{$s}%");
                    });
            });
        }

        $sortBy    = $request->input('sort_by');
        $sortOrder = strtolower($request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'id_kempu') {
            $query->orderBy('kempu_tracking_history.id_kempu', $sortOrder);
        } elseif ($sortBy === 'no_po') {
            $query->orderByRaw("COALESCE(NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(kempu_tracking_history.metadata, '$.no_po')), ''), 'null'), '') {$sortOrder}");
        } elseif ($sortBy === 'action') {
            $query->orderBy('kempu_tracking_history.action', $sortOrder);
        } elseif ($sortBy === 'condition') {
            $query->orderBy('kempu_tracking_history.condition', $sortOrder);
        } elseif (in_array($sortBy, ['reused_count', 'reused', 'siklus_reused'])) {
            $query->orderBy('kempu_tracking_history.reused_count', $sortOrder);
        } elseif (in_array($sortBy, ['created_at', 'waktu_scan', 'terakhir_di_scan'])) {
            $query->orderBy('kempu_tracking_history.created_at', $sortOrder);
        }

        $records = $query->latest('id')->get();
        $filename = 'Report_Scan_Kempu_WFG_' . now()->format('Ymd_His') . '.csv';

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            // Write UTF-8 BOM
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // CSV Header
            fputcsv($file, [
                'No',
                'Tanggal & Waktu',
                'ID Kempu',
                'RFID',
                'No. PO / SPB',
                'Aksi / Status Flow',
                'Dari Lokasi',
                'Menuju Lokasi',
                'Siklus Reused',
                'Kondisi',
                'Catatan / Surat Jalan',
                'Petugas Scan',
            ]);

            $no = 1;
            foreach ($records as $row) {
                $meta = is_array($row->metadata) ? $row->metadata : [];
                $noPo = $meta['no_po'] ?? ($row->masterKempu?->main?->no_po ?: ($row->masterKempu?->no_spb ?: '-'));
                fputcsv($file, [
                    $no++,
                    $row->created_at ? $row->created_at->format('d/m/Y H:i:s') : '-',
                    $row->id_kempu,
                    $row->masterKempu->rfid ?? '-',
                    $noPo,
                    $row->action,
                    $row->from_location ?? '-',
                    $row->to_location ?? '-',
                    ($row->reused_count ?? 0) . ' / 21x',
                    $row->condition ?? 'OK',
                    $row->notes ?? '-',
                    $row->createdBy->nama_lengkap ?? $row->createdBy->username ?? '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
