<?php

namespace App\Http\Controllers\Kempu;

use App\Http\Controllers\Controller;
use App\Models\Kempu\KempuTrackingHistoryModel;
use App\Models\Kempu\KempuMainModel;
use App\Models\Kempu\MasterKempuModel;
use App\Models\Kempu\KempuCycleFillingModel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KempuQcController extends Controller
{
    /**
     * Cek apakah user saat ini memiliki otoritas Force Scan QC
     * Syarat: Bukan operator (roles != operator), ATAU memiliki permission 'kempu-qc-force' / 'super-admin'
     */
    public static function canForceScan($user = null): bool
    {
        // 1. Cek jika request datang dari API eksternal terpercaya (Digimon / QC App)
        $appSource = request()->input('app_source') ?? request()->header('X-App-Source');
        $qcRole    = strtolower(trim(request()->input('operator_role', request()->input('role', request()->input('user_role', '')))));
        $secret    = request()->header('X-QC-App-Secret') ?? request()->input('app_secret');
        $expectedSecret = env('QC_API_SECRET', 'BAS_QC_SECRET_2026');

        if ($qcRole === 'operator') {
            return false;
        }

        if (($appSource === 'digimon_v2' || request()->hasHeader('X-QC-App-Secret')) && $secret === $expectedSecret) {
            // Otoritas valid jika role di Digimon BUKAN operator
            return ($qcRole !== '' && $qcRole !== 'operator');
        }

        // Jika request dari luar membawa role otoritas (bukan operator)
        if ($qcRole !== '' && $qcRole !== 'operator') {
            return true;
        }

        $user = $user ?? Auth::user();
        if (!$user) {
            $userEmail = request()->input('operator_email', request()->input('email', request()->input('user_email')));
            if ($userEmail) {
                $user = User::where('email', $userEmail)->first();
            }
        }

        if (!$user) {
            return false;
        }

        // 1. Punya permission eksplisit kempu-qc-force atau super-admin
        if (method_exists($user, 'hasAnyPermission')) {
            try {
                if ($user->hasAnyPermission(['super-admin', 'kempu-qc-force'])) {
                    return true;
                }
            } catch (\Throwable $e) {
            }
        }
        if (method_exists($user, 'hasPermission')) {
            try {
                if ($user->hasPermission('kempu-qc-force')) {
                    return true;
                }
            } catch (\Throwable $e) {
            }
        }

        // 2. Role super-admin
        if (method_exists($user, 'hasRole')) {
            try {
                if ($user->hasRole('super-admin')) {
                    return true;
                }
            } catch (\Throwable $e) {
            }
        }

        // 3. Cek apakah user adalah operator (otoritas harus != operator)
        // Cek via Spatie hasRole('operator')
        if (method_exists($user, 'hasRole')) {
            try {
                if ($user->hasRole('operator')) {
                    return false;
                }
            } catch (\Throwable $e) {
            }
        }

        // Cek via atribut / relasi role (misal di digimon_v2 atau kolom role)
        $roleName = '';
        if (isset($user->role) && is_string($user->role)) {
            $roleName = strtolower(trim($user->role));
        } elseif (isset($user->roles) && $user->roles instanceof \Illuminate\Support\Collection && $user->roles->isNotEmpty()) {
            $roleName = strtolower(trim($user->roles->first()->name ?? ''));
        }

        if ($roleName === 'operator') {
            return false;
        }

        return true;
    }

    /**
     * Konfigurasi Tipe QC
     */
    public static function getQcConfig(): array
    {
        return [
            'qc-pm' => [
                'key'         => 'qc-pm',
                'title'       => 'QC PM',
                'subtitle'    => 'QC Packaging Material',
                'description' => 'Pemeriksaan kempu baru (GR) atau kempu masuk dari PAS di WPM.',
                'icon'        => 'ri-shield-check-line',
                'badge_color' => 'primary',
                'stage'       => 'QC_PM',
                'location'    => MasterKempuModel::LOC_QC_PM,
                'target_statuses' => [
                    MasterKempuModel::STATUS_QC_PM_PENDING,
                    MasterKempuModel::STATUS_QC_PM_HOLD,
                    MasterKempuModel::STATUS_GR_COMPLETED,
                    MasterKempuModel::STATUS_REGISTERED,
                    MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS,
                    MasterKempuModel::STATUS_ENG_REPAIR,
                    'REGISTERED',
                    'Transfer In From PAS',
                    'ENG_REPAIR',
                    'REPAIR',
                ],
            ],
            'qc-pre-cuci' => [
                'key'         => 'qc-pre-cuci',
                'title'       => 'Cek Incoming & Pre Cuci',
                'subtitle'    => 'Pemeriksaan Masuk & Pre-Cuci',
                'description' => 'Pemeriksaan kempu masuk dari WPM atau pasca Repro untuk evaluasi kelayakan pre-cuci sebelum proses Cuci Kempu di Produksi.',
                'icon'        => 'ri-shield-check-line',
                'badge_color' => 'primary',
                'stage'       => 'QC_PROSES',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'target_statuses' => [
                    MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                    MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD,
                    MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM,
                    MasterKempuModel::STATUS_PROD_REPRO_KEMPU,
                    'QC_PRE_CUCI_PENDING',
                    'Transfer in from WPM',
                    'Transfer In From WPM',
                    'PROD_RECEIVED',
                    'PROD_REPRO_KEMPU',
                    'REPRO',
                    'REPRO_COMPLETED',
                    'Repro Kempu (Kirim ke QC Pre Cuci)',
                ],
            ],
            'qc-after-filling' => [
                'key'         => 'qc-after-filling',
                'title'       => 'Cek After Filling',
                'subtitle'    => 'Pemeriksaan Pasca Pengisian (OK / Hold / Repro / Reject)',
                'description' => 'Pemeriksaan kempu setelah proses Scan 1 Filling. Tentukan status Lolos (OK), Tahan (Hold), Repro (Produk Reject ke Produksi), atau Tidak OK (Repair).',
                'icon'        => 'ri-flask-line',
                'badge_color' => 'success',
                'stage'       => 'QC_PROSES',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'target_statuses' => [
                    MasterKempuModel::STATUS_PROD_FILLING_KEMPU,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                    'SCAN1_FILLED',
                    'Scan 1: Filling / Pengisian Kempu',
                    'Scan 1 Filling Kempu',
                    'QC_AFTER_FILLING_HOLD',
                    'QC After Filling Hold',
                ],
            ],
            'qc-pm-force' => [
                'key'         => 'qc-pm-force',
                'title'       => 'Force Scan QC PM',
                'subtitle'    => 'Manual Override QC PM (Release / Hold / Reject)',
                'description' => 'Inspeksi & manual override keputusan QC PM untuk kempu kapanpun dan dimanapun tanpa terikat alur urutan status normal (Khusus Otoritas QC / Non-Operator).',
                'icon'        => 'ri-shield-flash-line',
                'badge_color' => 'danger',
                'stage'       => 'QC_FORCE',
                'location'    => MasterKempuModel::LOC_QC_PM,
                'target_statuses' => ['*'],
            ],
            'qc-proses-force' => [
                'key'         => 'qc-proses-force',
                'title'       => 'Force Scan QC Proses',
                'subtitle'    => 'Manual Override QC Proses (Pre Cuci & After Filling)',
                'description' => 'Inspeksi & manual override keputusan QC Proses (Pre Cuci & After Filling) untuk kempu kapanpun dan dimanapun tanpa terikat alur urutan status normal (Khusus Otoritas QC / Non-Operator).',
                'icon'        => 'ri-shield-flash-line',
                'badge_color' => 'danger',
                'stage'       => 'QC_FORCE',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'target_statuses' => ['*'],
            ],
            'qc-force' => [
                'key'         => 'qc-force',
                'title'       => 'Force Scan QC',
                'subtitle'    => 'Decision Bebas Kapanpun & Dimanapun',
                'description' => 'Inspeksi & manual override keputusan QC untuk kempu kapanpun dan dimanapun tanpa terikat alur urutan status normal (Khusus Otoritas QC / Non-Operator).',
                'icon'        => 'ri-shield-flash-line',
                'badge_color' => 'danger',
                'stage'       => 'QC_FORCE',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'target_statuses' => ['*'],
            ],
            'qc-retur' => [
                'key'             => 'qc-retur',
                'title'           => 'Cek Retur',
                'subtitle'        => 'Pemeriksaan Kempu Retur dari PAS (Repro / Reject)',
                'description'     => 'Pemeriksaan kempu retur yang diterima dari PAS di WFG. Tentukan keputusan: Repro (Kirim ke Produksi) atau Reject (Kirim ke Workshop Engineering).',
                'icon'            => 'ri-reply-all-line',
                'badge_color'     => 'warning',
                'stage'           => 'QC_PROSES',
                'location'        => MasterKempuModel::LOC_QC_PROSES,
                'target_statuses' => [
                    MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
                    'WFG_RETUR_FROM_PAS',
                    'PAS_RETUR_TO_WFG',
                    'Retur From PAS',
                ],
            ],
            // Alias backward compatibility untuk 'qc-proses'
            'qc-proses' => [
                'key'         => 'qc-pre-cuci',
                'title'       => 'Cek Incoming & Pre Cuci',
                'subtitle'    => 'Pemeriksaan Masuk & Pre-Cuci',
                'description' => 'Pemeriksaan kempu masuk dari WPM sekaligus inspeksi kelayakan pre-cuci sebelum proses Cuci Kempu di Produksi.',
                'icon'        => 'ri-shield-check-line',
                'badge_color' => 'primary',
                'stage'       => 'QC_PROSES',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'target_statuses' => [
                    MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                    MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM,
                    'QC_PRE_CUCI_PENDING',
                    'Transfer in from WPM',
                    'Transfer In From WPM',
                    'PROD_RECEIVED',
                ],
            ],
        ];
    }

    /**
     * API: Daftar Konfigurasi Tipe QC
     */
    public function getConfigsApi()
    {
        return response()->json([
            'status' => true,
            'data'   => self::getQcConfig(),
        ]);
    }

    /**
     * API: Data Kartu & Pending Count untuk QC PM
     */
    /**
     * Helper: Ambil daftar kempu pending untuk QC PM.
     */
    private static function getPmPendingData(): array
    {
        $configs = self::getQcConfig();
        $pmConfig = $configs['qc-pm'];

        $qcPmItems = MasterKempuModel::getPendingItemsByStatuses(
            $pmConfig['target_statuses'] ?? [],
            true
        );

        $bulkItems = MasterKempuModel::with('main')
            ->whereNotNull('no_spb')
            ->whereHas('main', function ($q) {
                $q->whereIn('current_status', [
                    MasterKempuModel::STATUS_QC_PM_PENDING,
                    MasterKempuModel::STATUS_GR_COMPLETED,
                    'REGISTERED',
                ])->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
            })
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (MasterKempuModel $kempu) {
                $main = $kempu->main;
                $updated = $main?->updated_at ?? $kempu->updated_at;
                return [
                    'id_kempu'         => $kempu->id_kempu,
                    'rfid'             => $kempu->rfid,
                    'current_status'   => $main?->current_status,
                    'status_label'     => MasterKempuModel::formatStatusLabel($main?->current_status),
                    'current_location' => $main?->current_location,
                    'reused_count'     => (int) ($main?->reused_count ?? 0),
                    'no_po'            => $kempu->no_spb ?: $main?->no_po,
                    'last_action'      => $main?->last_action,
                    'updated_at'       => $updated ? $updated->format('d/m/Y H:i') : '-',
                    'updated_ago'      => $updated ? $updated->diffForHumans() : '-',
                ];
            })
            ->values()
            ->all();

        $totalSpbPending = count(array_unique(array_filter(array_column($bulkItems, 'no_po'))));

        return [
            'qc-pm'     => $qcPmItems,
            'bulk'      => $bulkItems,
            'spb_count' => $totalSpbPending,
        ];
    }

    /**
     * API: Data Kartu & Pending Count untuk QC PM
     */
    public function pmCardsApi()
    {
        $pmData = self::getPmPendingData();
        $totalQcPmPending = count($pmData['qc-pm']);
        $totalSpbPending  = $pmData['spb_count'];

        return response()->json([
            'status' => true,
            'data'   => [
                'total_qc_pm_pending' => $totalQcPmPending,
                'total_spb_pending'   => $totalSpbPending,
                'cards'               => [
                    'biasa' => [
                        'key'           => 'biasa',
                        'title'         => 'Cek Incoming',
                        'subtitle'      => 'Scan Satu per Satu',
                        'description'   => 'Pemeriksaan kempu secara individual menggunakan camera scanner atau barcode scanner (Keputusan OK / Reject per kempu).',
                        'count'         => $totalQcPmPending,
                        'count_label'   => 'kempu siap periksa',
                        'pending_items' => $pmData['qc-pm'],
                    ],
                    'bulk' => [
                        'key'           => 'bulk',
                        'title'         => 'Cek Massal Incoming',
                        'subtitle'      => 'Pemeriksaan Masal Berdasarkan No SPB',
                        'description'   => 'Scan salah satu barcode kempu untuk menarik seluruh kempu dalam SPB incoming terkait, lalu tentukan keputusan secara serentak.',
                        'count'         => $totalSpbPending,
                        'count_label'   => 'SPB Incoming aktif',
                        'pending_items' => $pmData['bulk'],
                    ],
                    'qc-force' => [
                        'key'         => 'qc-pm-force',
                        'title'       => 'Force Scan QC PM',
                        'subtitle'    => 'Manual Override QC PM (Release / Hold / Reject)',
                        'description' => 'Inspeksi darurat & manual override keputusan QC PM (Release / Hold / Reject) untuk kempu kapanpun (Khusus Otoritas QC / Non-Operator).',
                        'badge_color' => 'danger',
                        'icon'        => 'ri-shield-flash-line',
                        'count'       => 'Otoritas',
                        'count_label' => 'Akses Terbatas',
                    ],
                ],
            ],
        ]);
    }

    /**
     * API: Data Kartu & Pending Count untuk QC Proses
     */
    /**
     * Helper: Ambil daftar kempu pending untuk masing-masing stasiun QC Proses.
     */
    private static function getProsesPendingData(): array
    {
        $configs = self::getQcConfig();

        $preCuciItems = MasterKempuModel::getPendingItemsByStatuses(
            $configs['qc-pre-cuci']['target_statuses'] ?? [],
            true
        );

        $afterFillingItems = MasterKempuModel::getPendingItemsByStatuses(
            $configs['qc-after-filling']['target_statuses'] ?? [],
            true
        );

        $returItems = MasterKempuModel::getPendingItemsByStatuses([
            MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
            'WFG_RETUR_FROM_PAS',
            'PAS_RETUR_TO_WFG',
            'Retur From PAS',
        ], true);

        return [
            'qc-pre-cuci'      => $preCuciItems,
            'qc-after-filling' => $afterFillingItems,
            'qc-retur'         => $returItems,
        ];
    }

    public function prosesCardsApi()
    {
        $pendingByStation = self::getProsesPendingData();
        $totalPreCuciPending      = count($pendingByStation['qc-pre-cuci']);
        $totalAfterFillingPending = count($pendingByStation['qc-after-filling']);
        $totalReturPending        = count($pendingByStation['qc-retur']);

        return response()->json([
            'status' => true,
            'data'   => [
                'total_pre_cuci_pending'      => $totalPreCuciPending,
                'total_after_filling_pending' => $totalAfterFillingPending,
                'total_retur_pending'         => $totalReturPending,
                'cards'                       => [
                    'qc-pre-cuci' => [
                        'key'           => 'qc-pre-cuci',
                        'title'         => 'Cek Incoming & Pre Cuci',
                        'subtitle'      => 'Pemeriksaan Masuk & Pre-Cuci',
                        'description'   => 'Pemeriksaan kempu masuk (Incoming dari WPM) atau pasca Repro untuk evaluasi kelayakan Pre-Cuci.',
                        'count'         => $totalPreCuciPending,
                        'count_label'   => 'kempu siap periksa',
                        'pending_items' => $pendingByStation['qc-pre-cuci'],
                    ],
                    'qc-after-filling' => [
                        'key'           => 'qc-after-filling',
                        'title'         => 'Cek After Filling',
                        'subtitle'      => 'Pemeriksaan Pasca Pengisian (OK / Hold / Repro / Reject)',
                        'description'   => 'Pemeriksaan kempu setelah pengisian muatan (Scan 1 Filling).',
                        'count'         => $totalAfterFillingPending,
                        'count_label'   => 'kempu siap periksa',
                        'pending_items' => $pendingByStation['qc-after-filling'],
                    ],
                    'qc-retur' => [
                        'key'           => 'qc-retur',
                        'title'         => 'Cek Retur',
                        'subtitle'      => 'Pemeriksaan Kempu Retur dari PAS (Repro / Reject)',
                        'description'   => 'Pemeriksaan kempu retur yang diterima dari PAS di WFG. Tentukan keputusan: Repro (Kirim ke Produksi) atau Reject (Kirim Workshop Engineering).',
                        'badge_color'   => 'warning',
                        'icon'          => 'ri-reply-all-line',
                        'count'         => $totalReturPending,
                        'count_label'   => 'kempu retur siap periksa',
                        'pending_items' => $pendingByStation['qc-retur'],
                    ],
                    'qc-force' => [
                        'key'         => 'qc-proses-force',
                        'title'       => 'Force Scan QC Proses',
                        'subtitle'    => 'Manual Override QC Proses (Pre Cuci & After Filling)',
                        'description' => 'Inspeksi darurat & manual override keputusan QC Proses (Pre Cuci & After Filling) untuk kempu kapanpun (Khusus Otoritas QC / Non-Operator).',
                        'badge_color' => 'danger',
                        'icon'        => 'ri-shield-flash-line',
                        'count'       => 'Otoritas',
                        'count_label' => 'Akses Terbatas',
                    ],
                ],
            ],
        ]);
    }

    /**
     * API: Get daftar kempu pending untuk satu stasiun scan QC.
     */
    public function pendingApi($type)
    {
        $pendingByStation = self::getProsesPendingData();
        if ($type === 'qc-pm') {
            $pmData = self::getPmPendingData();
            $pendingByStation['qc-pm'] = $pmData['qc-pm'];
        }
        if (!array_key_exists($type, $pendingByStation)) {
            return response()->json([
                'status'  => false,
                'message' => 'Stasiun QC tidak memiliki antrean tetap atau tidak valid.',
                'data'    => [
                    'key'           => $type,
                    'count'         => 0,
                    'pending_items' => [],
                ],
            ], 200);
        }

        $items = $pendingByStation[$type];
        return response()->json([
            'status' => true,
            'data'   => [
                'key'           => $type,
                'count'         => count($items),
                'pending_items' => $items,
            ],
        ]);
    }

    /**
     * Halaman Menu Utama QC (Redirect ke QC PM)
     */
    public function index()
    {
        return redirect()->route('kempu.qc.pm.index');
    }

    /**
     * Halaman Menu Utama QC PM (Cek Incoming, Cek Incoming Bulk, & Force Scan)
     */
    public function pmIndex()
    {
        $pmData = self::getPmPendingData();
        $totalQcPmPending = count($pmData['qc-pm']);
        $totalSpbPending  = $pmData['spb_count'];

        $cards = [
            'biasa' => [
                'key'           => 'biasa',
                'title'         => 'Cek Incoming',
                'subtitle'      => 'Scan Satu per Satu',
                'description'   => 'Pemeriksaan kempu secara individual menggunakan camera scanner atau barcode scanner (Keputusan OK / Reject per kempu).',
                'icon'          => 'ri-qr-scan-2-line',
                'badge_color'   => 'primary',
                'route'         => route('kempu.qc.scan', 'qc-pm'),
                'count'         => $totalQcPmPending,
                'count_label'   => 'kempu siap periksa',
                'pending_items' => $pmData['qc-pm'],
            ],
            'bulk' => [
                'key'           => 'bulk',
                'title'         => 'Cek Massal Incoming',
                'subtitle'      => 'Pemeriksaan Masal Berdasarkan No SPB',
                'description'   => 'Scan salah satu barcode kempu untuk menarik seluruh kempu dalam SPB incoming terkait, lalu tentukan keputusan secara serentak.',
                'icon'          => 'ri-stack-line',
                'badge_color'   => 'success',
                'route'         => route('kempu.qc.pm.bulk'),
                'count'         => $totalSpbPending,
                'count_label'   => 'SPB Incoming aktif',
                'pending_items' => $pmData['bulk'],
            ],
            'qc-force' => [
                'key'         => 'qc-pm-force',
                'title'       => 'Force Scan QC PM',
                'subtitle'    => 'Manual Override QC PM (Release / Hold / Reject / Scrap)',
                'description' => 'Inspeksi darurat & manual override keputusan QC PM (Release / Hold / Reject / Scrap) untuk kempu kapanpun (Khusus Otoritas QC / Non-Operator).',
                'icon'        => 'ri-shield-flash-line',
                'badge_color' => 'danger',
                'route'       => route('kempu.qc.scan', 'qc-pm-force'),
                'count'       => 'Otoritas',
                'count_label' => 'Akses Terbatas',
            ],
        ];

        if (!self::canForceScan()) {
            unset($cards['qc-force']);
        }

        return view('kempu.qc.pm.index', compact('cards', 'totalQcPmPending', 'totalSpbPending'));
    }

    /**
     * Halaman Menu Utama QC Proses (QC Pre Cuci, QC After Filling, & Force Scan)
     */
    public function prosesIndex()
    {
        $pendingByStation = self::getProsesPendingData();
        $totalPreCuciPending      = count($pendingByStation['qc-pre-cuci']);
        $totalAfterFillingPending = count($pendingByStation['qc-after-filling']);
        $totalReturPending        = count($pendingByStation['qc-retur']);

        $cards = [
            'qc-pre-cuci' => [
                'key'           => 'qc-pre-cuci',
                'title'         => 'Cek Incoming & Pre Cuci',
                'subtitle'      => 'Pemeriksaan Masuk & Pre-Cuci',
                'description'   => 'Pemeriksaan kempu masuk (Incoming dari WPM) sekaligus verifikasi kelayakan Pre-Cuci sebelum proses Cuci Kempu di Produksi.',
                'icon'          => 'ri-shield-check-line',
                'badge_color'   => 'primary',
                'route'         => route('kempu.qc.scan', 'qc-pre-cuci'),
                'count'         => $totalPreCuciPending,
                'count_label'   => 'kempu siap periksa',
                'pending_items' => $pendingByStation['qc-pre-cuci'],
            ],
            'qc-after-filling' => [
                'key'           => 'qc-after-filling',
                'title'         => 'Cek After Filling',
                'subtitle'      => 'Pemeriksaan Pasca Pengisian (OK / Hold / Repro / Reject)',
                'description'   => 'Pemeriksaan kempu setelah pengisian muatan (Scan 1 Filling). Tentukan status Lolos (OK), Tahan (Hold), Repro (Produk Reject ke Produksi), atau Tidak OK (Repair).',
                'icon'          => 'ri-flask-line',
                'badge_color'   => 'success',
                'route'         => route('kempu.qc.scan', 'qc-after-filling'),
                'count'         => $totalAfterFillingPending,
                'count_label'   => 'kempu siap periksa',
                'pending_items' => $pendingByStation['qc-after-filling'],
            ],
            'qc-retur' => [
                'key'           => 'qc-retur',
                'title'         => 'Cek Retur',
                'subtitle'      => 'Pemeriksaan Kempu Retur PAS (Repro / Reject)',
                'description'   => 'Pemeriksaan kempu retur yang diterima dari PAS di WFG. Tentukan keputusan: Repro (Kirim ke Produksi) atau Reject (Kirim Workshop Engineering).',
                'icon'          => 'ri-reply-all-line',
                'badge_color'   => 'warning',
                'route'         => route('kempu.qc.scan', 'qc-retur'),
                'count'         => $totalReturPending,
                'count_label'   => 'kempu retur siap periksa',
                'pending_items' => $pendingByStation['qc-retur'],
            ],
            'qc-force' => [
                'key'         => 'qc-force',
                'title'       => 'Force Scan QC',
                'subtitle'    => 'Decision Bebas Kapanpun & Dimanapun',
                'description' => 'Inspeksi darurat & manual override keputusan QC untuk kempu kapanpun dan dimanapun (Khusus Otoritas QC / Non-Operator).',
                'icon'        => 'ri-shield-flash-line',
                'badge_color' => 'danger',
                'route'       => route('kempu.qc.scan', 'qc-force'),
                'count'       => 'Otoritas',
                'count_label' => 'Akses Terbatas',
            ],
        ];

        if (!self::canForceScan()) {
            unset($cards['qc-force']);
        }

        return view('kempu.qc.proses.index', compact('cards', 'totalPreCuciPending', 'totalAfterFillingPending', 'totalReturPending'));
    }

    /**
     * Halaman Scanner / Input Cek Incoming Bulk (QC PM)
     */
    public function bulkView()
    {
        return view('kempu.qc.pm.bulk');
    }

    /**
     * AJAX Lookup Barcode untuk Incoming Bulk
     * Menemukan no_spb dari barcode kempu dan memuat semua kempu dalam SPB tersebut
     */
    public function bulkLookup(Request $request)
    {
        $barcode = strtoupper(trim($request->input('barcode', $request->input('id_kempu', ''))));

        if (!$barcode) {
            return response()->json([
                'status'  => false,
                'message' => 'Barcode / ID Kempu tidak boleh kosong.',
            ], 400);
        }

        $kempu = MasterKempuModel::with('main')
            ->where(function ($q) use ($barcode) {
                $q->where('id_kempu', $barcode)
                    ->orWhere('rfid', $barcode)
                    ->orWhere('no_spb', $barcode);
            })
            ->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu dengan barcode/RFID '{$barcode}' tidak ditemukan dalam sistem Master Kempu.",
            ], 404);
        }

        $noSpb = trim($kempu->no_spb ?? '');

        if (!$noSpb) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu {$barcode} tidak memiliki No SPB terkait (bukan dari pendaftaran incoming SPB). Silakan gunakan menu 'Cek Incoming'.",
            ], 422);
        }

        // Ambil semua kempu yang memiliki nomor SPB yang sama
        $allKempu = MasterKempuModel::with('main')
            ->where('no_spb', $noSpb)
            ->orderBy('id_kempu', 'asc')
            ->get();

        if ($allKempu->isEmpty()) {
            return response()->json([
                'status'  => false,
                'message' => "Tidak ada kempu yang terdaftar dengan No SPB '{$noSpb}'.",
            ], 404);
        }

        $items = $allKempu->map(function ($item) {
            $status = trim($item->main?->current_status ?? $item->current_status ?? 'REGISTERED');
            $isRelease = (
                strcasecmp($status, 'QC_PM_RELEASE') === 0 ||
                strcasecmp($status, 'QC PM Release') === 0 ||
                strcasecmp($status, MasterKempuModel::STATUS_QC_PM_RELEASE) === 0 ||
                strcasecmp($status, 'QC PM Passed') === 0 ||
                strcasecmp($status, 'QC_PM_PASSED') === 0
            );
            $isReject = (strcasecmp($status, MasterKempuModel::STATUS_ENG_REPAIR) === 0 || strcasecmp($status, 'ENG_REPAIR') === 0);
            $isScrapped = (strcasecmp($status, MasterKempuModel::STATUS_SCRAPPED) === 0);

            return [
                'id'             => $item->id,
                'id_kempu'       => $item->id_kempu,
                'rfid'           => $item->rfid ?? '-',
                'current_status' => $status,
                'reused_count'   => (int)($item->main?->reused_count ?? $item->reused_count ?? 0),
                'is_release'     => $isRelease,
                'is_passed'      => $isRelease,
                'is_reject'      => $isReject,
                'is_scrapped'    => $isScrapped,
                // Default checked: true jika kempu belum release, belum reject, dan belum scrap
                'default_checked' => !$isRelease && !$isReject && !$isScrapped,
            ];
        });

        $grDate = $kempu->gr_date ? \Carbon\Carbon::parse($kempu->gr_date)->format('d/m/Y') : '-';

        return response()->json([
            'status'  => true,
            'message' => "Ditemukan {$allKempu->count()} kempu untuk No SPB '{$noSpb}'.",
            'data'    => [
                'scanned_id'  => $kempu->id_kempu,
                'no_spb'      => $noSpb,
                'gr_date'     => $grDate,
                'total_count' => $allKempu->count(),
                'items'       => $items,
            ],
        ]);
    }

    /**
     * AJAX Eksekusi Keputusan Bulk QC PM untuk satu SPB
     */
    public function bulkDecision(Request $request)
    {
        $noSpb      = strtoupper(trim($request->input('no_spb', '')));
        $allIds     = (array)$request->input('all_ids', []);
        $checkedIds = (array)$request->input('checked_ids', []);
        $notes      = trim($request->input('notes', ''));

        if (!$noSpb) {
            return response()->json([
                'status'  => false,
                'message' => 'No SPB tidak valid atau kosong.',
            ], 400);
        }

        if (empty($allIds)) {
            return response()->json([
                'status'  => false,
                'message' => 'Daftar ID Kempu yang akan diproses tidak boleh kosong.',
            ], 400);
        }

        // Ambil data kempu dari database
        $kempuList = MasterKempuModel::with('main')
            ->where('no_spb', $noSpb)
            ->whereIn('id_kempu', $allIds)
            ->get();

        if ($kempuList->isEmpty()) {
            return response()->json([
                'status'  => false,
                'message' => "Data kempu untuk No SPB '{$noSpb}' tidak ditemukan.",
            ], 404);
        }

        $checkedLookup = array_flip($checkedIds);
        $okCount = 0;
        $rejectCount = 0;
        $now = now();
        $operatorEmail = $request->input('operator_email');
        $warehouseUser = $operatorEmail ? User::where('email', $operatorEmail)->first() : null;
        if (!$warehouseUser && $request->filled('user_id')) {
            $warehouseUser = User::find($request->input('user_id'));
        }
        $creatorId = $warehouseUser?->id ?? (Auth::check() ? Auth::id() : null);

        $trackingMetadata = [
            'app_source'     => $request->input('app_source', 'warehouse'),
            'operator_name'  => $request->input('operator_name', $warehouseUser?->nama_lengkap ?? ($warehouseUser?->username ?? 'System QC')),
            'operator_role'  => $request->input('operator_role', 'QC'),
            'operator_email' => $operatorEmail,
        ];

        DB::beginTransaction();
        try {
            foreach ($kempuList as $kempu) {
                $isOk = isset($checkedLookup[$kempu->id_kempu]);
                $currentStatus = strtoupper(trim($kempu->main?->current_status ?? $kempu->current_status ?? ''));

                // Cegah duplikat scan: jika kempu sudah berstatus QC_PM_RELEASE dan keputusannya tetap OK, lewati
                $isAlreadyRelease = in_array($cleanStatus = preg_replace('/[^A-Z0-9]/', '_', $currentStatus), [
                    'QC_PM_RELEASE',
                    'QC_PM_PASSED',
                    'RELEASE_QC_PM',
                ]) || (str_contains($cleanStatus, 'QC_PM') && (str_contains($cleanStatus, 'RELEASE') || str_contains($cleanStatus, 'PASSED')));

                if ($isOk && $isAlreadyRelease) {
                    continue;
                }

                $currentReused = (int)($kempu->main?->reused_count ?? $kempu->reused_count ?? 0);
                $fromLocation  = $kempu->current_location ?? MasterKempuModel::LOC_WPM;

                if ($isOk) {
                    $nextStatus   = MasterKempuModel::STATUS_QC_PM_RELEASE;
                    $nextLocation = MasterKempuModel::LOC_WPM;
                    $actionResult = 'OK';
                    $condition    = 'OK';
                    $actionTitle  = 'QC PM Incoming Bulk Lolos (Release)';
                    $actionNote   = $notes ?: "Pemeriksaan Incoming Bulk SPB {$noSpb}: Lolos (Release)";
                    $okCount++;
                } else {
                    $nextStatus   = MasterKempuModel::STATUS_ENG_REPAIR;
                    $nextLocation = MasterKempuModel::LOC_ENG;
                    $actionResult = 'NOT_OK';
                    $condition    = 'NOT_OK';
                    $actionTitle  = 'QC PM Incoming Bulk Reject (Kirim Workshop)';
                    $actionNote   = $notes ?: "Pemeriksaan Incoming Bulk SPB {$noSpb}: Reject (NOT OK) - Kirim ke Workshop";
                    $rejectCount++;
                }

                if (!$kempu->main) {
                    $kempu->main()->create([
                        'id_kempu'         => $kempu->id_kempu,
                        'current_location' => $nextLocation,
                        'current_status'   => $nextStatus,
                        'reused_count'     => $currentReused,
                        'max_reused'       => 21,
                        'condition'        => $condition,
                        'last_scanned_at'  => $now,
                        'last_action'      => $actionTitle,
                    ]);
                } else {
                    $kempu->main->update([
                        'current_status'   => $nextStatus,
                        'current_location' => $nextLocation,
                        'condition'        => $condition,
                        'last_scanned_at'  => $now,
                        'last_action'      => $actionTitle,
                    ]);
                }

                // Update data master kempu (kempu_master)
                $masterUpdate = [
                    'updated_by' => $creatorId,
                ];
                if ($nextStatus === MasterKempuModel::STATUS_ENG_REPAIR) {
                    $masterUpdate['status']     = 'maintenance';
                    $masterUpdate['keterangan'] = $actionNote;
                } elseif ($actionResult === 'OK') {
                    $masterUpdate['status'] = 'active';
                }
                $kempu->update($masterUpdate);

                KempuTrackingHistoryModel::create([
                    'kempu_master_id' => $kempu->id,
                    'id_kempu'        => $kempu->id_kempu,
                    'stage'           => MasterKempuModel::LOC_QC_PM,
                    'action'          => $actionTitle,
                    'action_result'   => $actionResult,
                    'from_location'   => $fromLocation,
                    'to_location'     => $nextLocation,
                    'reused_count'    => $currentReused,
                    'condition'       => $condition,
                    'notes'           => $actionNote,
                    'metadata'        => $trackingMetadata,
                    'created_by'      => $creatorId,
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => "Pemeriksaan Incoming Bulk untuk No SPB '{$noSpb}' berhasil disimpan. Total: {$kempuList->count()} kempu ({$okCount} Lolos OK, {$rejectCount} Reject).",
                'data'    => [
                    'no_spb'       => $noSpb,
                    'total'        => $kempuList->count(),
                    'ok_count'     => $okCount,
                    'reject_count' => $rejectCount,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memproses keputusan bulk: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Halaman Scanner QC (QC PM / QC Proses / Force Scan)
     */
    public function scan($type)
    {
        if ($type === 'qc-proses') {
            return redirect()->route('kempu.qc.proses.index');
        }

        if (in_array($type, ['qc-force', 'qc-pm-force', 'qc-proses-force'])) {
            if (!self::canForceScan()) {
                return redirect()->route('kempu.qc.pm.index')
                    ->with('error', 'Akses ditolak: Fitur Force Scan hanya diperuntukkan bagi Supervisor / Leader atau user dengan hak akses kempu-qc-force.');
            }
        }

        $cards = self::getQcConfig();

        if (!array_key_exists($type, $cards)) {
            return redirect()->route('kempu.qc.index')->with('error', 'Tipe QC tidak valid.');
        }

        $card = $cards[$type];
        $pendingByStation = self::getProsesPendingData();
        if ($type === 'qc-pm') {
            $pendingByStation['qc-pm'] = self::getPmPendingData()['qc-pm'];
        }
        $pendingItems = $pendingByStation[$type] ?? [];
        $canManualInput = MasterKempuModel::canManualInput();

        return view('kempu.qc.proses.scan', compact('card', 'cards', 'canManualInput', 'pendingItems'));
    }

    /**
     * Validasi alur kempu untuk QC
     */
    public static function validateQcFlow($kempu, string $qcType): array
    {
        $result = self::evaluateQcFlow($kempu, $qcType);
        if (empty($result['valid']) && !empty($result['message'])) {
            $currentStatus = trim((string) ($kempu->main?->current_status ?? $kempu->current_status ?? ''));
            $result['message'] = MasterKempuModel::appendNormalizedStatus((string) $result['message'], $currentStatus);
        }

        return $result;
    }

    /**
     * Evaluasi inti alur kempu untuk QC
     */
    private static function evaluateQcFlow($kempu, string $qcType): array
    {
        $currentStatus = trim($kempu->main?->current_status ?? $kempu->current_status ?? '');
        $currentLocation = trim($kempu->main?->current_location ?? $kempu->current_location ?? '');
        $idKempu = $kempu->id_kempu;

        // 1. Kempu SCRAP / Non-aktif tidak dapat diproses di QC manapun (termasuk Force Scan)
        if (
            strcasecmp($currentStatus, MasterKempuModel::STATUS_SCRAPPED) === 0 ||
            strcasecmp($currentStatus, 'SCRAP') === 0 ||
            strcasecmp($currentStatus, 'nonaktif') === 0 ||
            strcasecmp($kempu->status ?? '', 'nonaktif') === 0
        ) {
            return [
                'valid'   => false,
                'message' => "Flow Salah! Kempu {$idKempu} berstatus SCRAP / Non-aktif dan tidak dapat diproses di QC.",
            ];
        }

        // 2. ATURAN REJECT INCOMING & ALUR BALIK QC PROSES (GABISA WALAUPUN FORCE SCAN):
        // Jika kempu reject di QC Proses (Cek Pre Cuci & Incoming) ke Engineering, kempu WAJIB mengikuti alur:
        // Engineering (Bisa Repair) -> QC PM (WPM) -> QC PM Release -> WPM Transfer Out -> Produksi Transfer In.
        // Di QC Proses (baik Cek Pre Cuci biasa maupun Force Scan QC Proses), reject di incoming GABOLEH di-force:
        // a. Masih berstatus ENG_REPAIR (sedang di Engineering)
        // b. Masih berstatus di alur WPM / QC PM / In Transit (belum di-Transfer In oleh Produksi)
        $isQcProsesContext = in_array($qcType, ['qc-pre-cuci', 'qc-proses', 'qc-proses-force']);
        if ($isQcProsesContext) {
            // a. Jika kempu berstatus REPAIR di Workshop Engineering (Reject Incoming / QC)
            if (
                strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 ||
                strcasecmp($currentStatus, 'ENG_REPAIR') === 0 ||
                strcasecmp($currentLocation, MasterKempuModel::LOC_ENG) === 0
            ) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu belum scan Repair oleh Tim Engineering. Silakan scan di QC PM untuk melanjutkan.",
                ];
            }

            // b. Jika kempu masih di WPM / QC PM / In Transit ke Produksi (belum di-Transfer In oleh Produksi)
            $wpmOrTransitStatuses = [
                MasterKempuModel::STATUS_QC_PM_PENDING,
                MasterKempuModel::STATUS_QC_PM_HOLD,
                MasterKempuModel::STATUS_QC_PM_RELEASE,
                MasterKempuModel::STATUS_QC_PM_PASSED,
                'QC_PM_PENDING',
                'QC_PM_HOLD',
                'QC_PM_RELEASE',
                'QC PM Release',
                'QC PM Passed',
                'QC PM Lolos (OK)',
                MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD,
                MasterKempuModel::STATUS_IN_TRANSIT_PROD,
                'WPM_TRANSFER_OUT_TO_PROD',
                'IN_TRANSIT_PRODUKSI',
                'Transfer Out To Produksi',
                'Transfer Out to Produksi',
                MasterKempuModel::STATUS_REGISTERED,
                'REGISTERED',
                MasterKempuModel::STATUS_GR_COMPLETED,
                'GR_COMPLETED',
                MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS,
                'WPM_TRANSFER_IN_FROM_PAS',
                'Transfer In From PAS',
            ];

            $isWpmOrTransit = false;
            foreach ($wpmOrTransitStatuses as $st) {
                if (strcasecmp($currentStatus, $st) === 0) {
                    $isWpmOrTransit = true;
                    break;
                }
            }

            // Di QC Proses (baik pre-cuci biasa maupun qc-proses-force), kempu yang belum di-transfer in oleh produksi dilarang keras diproses
            if ($qcType === 'qc-proses-force' || $qcType === 'qc-pre-cuci' || $qcType === 'qc-proses') {
                if ($isWpmOrTransit || in_array(strtoupper($currentLocation), [MasterKempuModel::LOC_WPM, MasterKempuModel::LOC_QC_PM])) {
                    $flowMsg = MasterKempuModel::getNextRequiredStepMessage($currentStatus, $currentLocation);
                    return [
                        'valid'   => false,
                        'message' => $flowMsg ?? "Flow Salah! Kempu belum scan Transfer In from WPM oleh Tim Produksi.",
                    ];
                }
            }
        }

        // 2b. ATURAN STATUS PAS PADA QC PM (DILARANG KERAS DI-BYPASS WALAUPUN FORCE SCAN):
        // Kempu dari alur PAS (Transfer Out to PAS, di PAS, Transfer Out dari PAS, atau In Transit WPM)
        // WAJIB sudah di-scan Transfer In From PAS oleh Tim WPM (status WPM_TRANSFER_IN_FROM_PAS).
        // Tidak boleh di-bypass ke QC PM maupun di-force scan jika belum berstatus WPM_TRANSFER_IN_FROM_PAS.
        $isQcPmContext = in_array($qcType, ['qc-pm', 'qc-pm-force', 'qc-force']);
        if ($isQcPmContext) {
            $pasStatuses = [
                MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS,
                MasterKempuModel::STATUS_IN_TRANSIT_PAS,
                MasterKempuModel::STATUS_PAS_TRANSFER_IN_BAS,
                MasterKempuModel::STATUS_PAS_RECEIVED,
                MasterKempuModel::STATUS_PAS_TRANSFER_OUT_BAS,
                MasterKempuModel::STATUS_IN_TRANSIT_WPM,
                'WFG_TRANSFER_OUT_TO_PAS',
                'IN_TRANSIT_PAS',
                'TRANSFER_OUT_TO_PAS',
                'PAS_TRANSFER_IN_FROM_BAS',
                'PAS_RECEIVED',
                'TRANSFER_IN_FROM_BAS',
                'PAS_TRANSFER_OUT_TO_BAS',
                'IN_TRANSIT_WPM',
                'TRANSFER_OUT_TO_BAS',
                'PAS_RETUR_TO_WFG',
                'PAS_RETUR_TO_BAS_ISI',
            ];

            $isStillInPas = false;
            foreach ($pasStatuses as $st) {
                if (strcasecmp($currentStatus, $st) === 0) {
                    $isStillInPas = true;
                    break;
                }
            }

            if (
                !$isStillInPas &&
                (strcasecmp($currentLocation, MasterKempuModel::LOC_PAS) === 0 ||
                    strcasecmp($currentLocation, 'PAS') === 0 ||
                    strcasecmp($currentLocation, 'WAREHOUSE_PAS') === 0)
            ) {
                $isStillInPas = true;
            }

            if ($isStillInPas) {
                return [
                    'valid'          => false,
                    'is_pas_blocked' => true,
                    'message'        => "Flow Salah! Kempu belum scan Transfer In From PAS oleh Tim WPM. Kempu yang masih di PAS tidak boleh di-bypass.",
                ];
            }

            // Jika kempu pernah melewati alur WFG/PAS (siklus retur/reused), pastikan sudah benar-benar WPM_TRANSFER_IN_FROM_PAS atau ENG_REPAIR
            if ($kempu->hasPassedWfg()) {
                $validPrevStatuses = [
                    MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS,
                    'WPM_TRANSFER_IN_FROM_PAS',
                    'WPM_TRANSFER_IN_PAS',
                    'Transfer In From PAS',
                    MasterKempuModel::STATUS_ENG_REPAIR,
                    'ENG_REPAIR',
                    'REPAIR',
                ];

                $hasValidPrev = false;
                foreach ($validPrevStatuses as $st) {
                    if (strcasecmp($currentStatus, $st) === 0) {
                        $hasValidPrev = true;
                        break;
                    }
                }

                if (!$hasValidPrev) {
                    // Kecualikan jika status adalah status internal QC PM yang sedang berjalan (QC_PM_PENDING / QC_PM_HOLD / QC_PM_RELEASE)
                    $qcPmInternalStatuses = [
                        MasterKempuModel::STATUS_QC_PM_PENDING,
                        MasterKempuModel::STATUS_QC_PM_HOLD,
                        MasterKempuModel::STATUS_QC_PM_RELEASE,
                        MasterKempuModel::STATUS_QC_PM_PASSED,
                        'QC_PM_PENDING',
                        'QC_PM_HOLD',
                        'QC_PM_RELEASE',
                        'QC_PM_PASSED',
                        'QC PM Release',
                        'QC PM Passed',
                    ];
                    $isInternalQcPm = false;
                    foreach ($qcPmInternalStatuses as $st) {
                        if (strcasecmp($currentStatus, $st) === 0) {
                            $isInternalQcPm = true;
                            break;
                        }
                    }

                    // Pada mode QC PM normal (bukan Force), biarkan kempu yang sudah melangkah melewati QC PM
                    // (WPM Out / Produksi / WFG) diteruskan ke pesan duplikat/already-passed di bawah.
                    $cleanForPmGuard = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '_', $currentStatus));
                    $isAlreadyPastQcPmNormal = ($qcType === 'qc-pm') && (
                        in_array($cleanForPmGuard, [
                            'WPM_TRANSFER_OUT_TO_PROD',
                            'WPM_TRANSFER_OUT_PROD',
                            'IN_TRANSIT_PRODUKSI',
                            'WFG_TRANSFER_IN_FROM_PROD',
                            'WFG_TRANSFER_IN_PROD',
                            'WFG_RECEIVED',
                        ], true) ||
                        str_starts_with($cleanForPmGuard, 'PROD_') ||
                        str_starts_with($cleanForPmGuard, 'QC_PRE_CUCI_') ||
                        str_starts_with($cleanForPmGuard, 'QC_AFTER_FILLING_')
                    );

                    if (!$isInternalQcPm && !$isAlreadyPastQcPmNormal) {
                        $requiredStatusLabel = MasterKempuModel::formatStatusLabel(MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS);
                        $currentStatusLabel  = MasterKempuModel::formatStatusLabel($currentStatus);
                        return [
                            'valid'          => false,
                            'is_pas_blocked' => true,
                            'message'        => "Flow Salah! Kempu retur dari PAS harus berstatus '{$requiredStatusLabel}' (harus sudah di-Transfer In di WPM). Status kempu saat ini: '{$currentStatusLabel}'. Kempu tidak boleh di-bypass.",
                        ];
                    }
                }
            }
        }

        // 3. Batas Maksimal Reused untuk QC
        $reused = (int)($kempu->main?->reused_count ?? 0);

        // Khusus QC Proses (Pre-Cuci, After Filling, Retur, & Force Scan QC Proses), jika kempu telah mencapai batas pemakaian (>= 21x),
        // JANGAN kirim error alur. Izinkan scan berhasil agar QC dapat mengonfirmasi keputusan SCRAP.
        if (!in_array($qcType, ['qc-pre-cuci', 'qc-proses', 'qc-after-filling', 'qc-retur', 'qc-proses-force', 'qc-force'])) {
            // Yang ke-22 (> 21) dilarang secara mutlak untuk pemeriksaan QC PM
            if ($reused > 21) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} telah melebihi batas maksimal 21x reused (saat ini: {$reused}x). Kempu harus dialihkan ke SCRAP.",
                ];
            }
        }

        // 4. Force Scan membebaskan validasi urutan flow selain kondisi alur wajib di atas
        if (in_array($qcType, ['qc-force', 'qc-pm-force', 'qc-proses-force'])) {
            return ['valid' => true, 'message' => null];
        }

        // 5. Cek Duplikat Scan & Alur Khusus per Tipe QC
        $cleanStatus        = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '_', $currentStatus));
        $cleanLoc           = strtoupper(trim($currentLocation));
        $nextStepSuggestion = MasterKempuModel::formatNextStepSuggestion($currentStatus, $currentLocation);
        $nextSuffix         = $nextStepSuggestion ? " {$nextStepSuggestion}" : '';

        // a. Cek Duplikat di QC Pre Cuci (Cek Incoming & Pre Cuci)
        if (in_array($qcType, ['qc-pre-cuci', 'qc-proses'])) {
            $isPreCuciDone = (
                in_array($cleanStatus, [
                    'QC_PRE_CUCI_RELEASE',
                    'QC_PRE_CUCI_PASSED',
                    'RELEASE_QC_PRE_CUCI',
                    'QC_PROD_PASSED',
                    'CEK_INCOMING_PRE_CUCI_LOLOS_RELEASE',
                    'CEK_PRE_CUCI_LOLOS_RELEASE',
                ]) ||
                (str_contains($cleanStatus, 'PRE_CUCI') && (str_contains($cleanStatus, 'RELEASE') || str_contains($cleanStatus, 'PASSED') || str_contains($cleanStatus, 'LOLOS')))
            );
            if ($isPreCuciDone) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah scan Cek Incoming & Pre Cuci (Lolos/Release). Silakan lanjutkan ke tahap Cuci Kempu oleh Tim Produksi.",
                ];
            }

            if (
                in_array($cleanStatus, ['PROD_CUCI_KEMPU', 'CUCI_KEMPU_COMPLETED', 'CUCI_KEMPU', 'CUCI_KEMPU_SELESAI', 'PROD_FILLING_KEMPU', 'SCAN1_FILLED', 'SCAN_1_FILLED']) ||
                str_contains($cleanStatus, 'FILLING') ||
                str_contains($cleanStatus, 'WFG') ||
                $cleanLoc === strtoupper(MasterKempuModel::LOC_WFG)
            ) {
                $currentStatusLabel = MasterKempuModel::formatStatusLabel($currentStatus);
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah melewati tahap Cek Incoming & Pre Cuci (Status saat ini: '{$currentStatusLabel}').{$nextSuffix}",
                ];
            }
        }

        // b. Cek Duplikat & Status Draft di QC After Filling
        if ($qcType === 'qc-after-filling') {
            if (
                in_array($cleanStatus, ['PROD_FILLING_DRAFT', 'FILLING_DRAFT', 'FILLING_KEMPU_DRAFT', 'PROD_FILLING_IN_PROGRESS'], true) ||
                (str_contains($cleanStatus, 'FILLING') && str_contains($cleanStatus, 'DRAFT'))
            ) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} masih berstatus Filling Kempu (Draft) dan belum selesai. Silakan selesaikan proses Filling Kempu (lengkapi foto Before & After lalu konfirmasi selesai) oleh Tim Produksi terlebih dahulu.",
                ];
            }

            $isAfterFillingDone = (
                in_array($cleanStatus, [
                    'QC_AFTER_FILLING_RELEASE',
                    'QC_AFTER_FILLING_PASSED',
                    'RELEASE_QC_AFTER_FILLING',
                    'AFTER_FILLING_LOLOS_RELEASE',
                ]) ||
                (str_contains($cleanStatus, 'AFTER_FILLING') && (str_contains($cleanStatus, 'RELEASE') || str_contains($cleanStatus, 'PASSED') || str_contains($cleanStatus, 'LOLOS')))
            );
            if ($isAfterFillingDone) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah scan QC After Filling (Lolos/Release). Silakan lanjutkan ke tahap Transfer Out to WFG oleh Tim Produksi.",
                ];
            }

            if (in_array($cleanStatus, ['QC_AFTER_FILLING_REPRO', 'AFTER_FILLING_REPRO', 'AFTER_FILLING_REPRO_PRODUK_REJECT'])) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah scan QC After Filling (Keputusan: Repro). Silakan lanjutkan ke tahap Repro Kempu oleh Tim Produksi.",
                ];
            }

            if (
                in_array($cleanStatus, [
                    'PROD_TRANSFER_OUT_TO_WFG',
                    'IN_TRANSIT_WFG',
                    'TRANSFER_OUT_TO_WFG',
                    'WFG_TRANSFER_IN_FROM_PROD',
                    'WFG_TRANSFER_IN_PROD',
                    'WFG_RECEIVED',
                ]) ||
                str_contains($cleanStatus, 'WFG') ||
                $cleanLoc === strtoupper(MasterKempuModel::LOC_WFG)
            ) {
                $currentStatusLabel = MasterKempuModel::formatStatusLabel($currentStatus);
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah melewati tahap QC After Filling (Status saat ini: '{$currentStatusLabel}').{$nextSuffix}",
                ];
            }
        }

        // c. Cek Duplikat di QC PM
        if ($qcType === 'qc-pm') {
            $isPmDone = (
                in_array($cleanStatus, [
                    'QC_PM_RELEASE',
                    'QC_PM_PASSED',
                    'RELEASE_QC_PM',
                    'QC_PM_LOLOS_RELEASE',
                    'QC_PM_INCOMING_BULK_LOLOS_RELEASE',
                ]) ||
                (str_contains($cleanStatus, 'QC_PM') && (str_contains($cleanStatus, 'RELEASE') || str_contains($cleanStatus, 'PASSED') || str_contains($cleanStatus, 'LOLOS')))
            );
            if ($isPmDone) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah scan QC PM (Lolos/Release). Silakan lanjutkan ke tahap Transfer Out To Produksi oleh Tim WPM.",
                ];
            }

            if (
                in_array($cleanStatus, [
                    'WPM_TRANSFER_OUT_TO_PROD',
                    'WPM_TRANSFER_OUT_PROD',
                    'IN_TRANSIT_PRODUKSI',
                    'PROD_TRANSFER_IN_FROM_WPM',
                    'PROD_TRANSFER_IN_WPM',
                    'QC_PRE_CUCI_PENDING',
                    'WFG_TRANSFER_IN_FROM_PROD',
                    'WFG_TRANSFER_IN_PROD',
                    'WFG_RECEIVED',
                ]) ||
                str_starts_with($cleanStatus, 'PROD_') ||
                str_starts_with($cleanStatus, 'QC_PRE_CUCI_') ||
                str_starts_with($cleanStatus, 'QC_AFTER_FILLING_') ||
                $cleanLoc === strtoupper(MasterKempuModel::LOC_PRODUKSI) ||
                $cleanLoc === strtoupper(MasterKempuModel::LOC_WFG)
            ) {
                $currentStatusLabel = MasterKempuModel::formatStatusLabel($currentStatus);
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah melewati tahap QC PM (Status saat ini: '{$currentStatusLabel}').{$nextSuffix}",
                ];
            }
        }

        // d. Cek Duplikat di QC Retur
        if ($qcType === 'qc-retur') {
            if (in_array($cleanStatus, ['PROD_REPRO_KEMPU', 'REPRO', 'QC_RETUR_REPRO_PRODUKSI'])) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah scan QC Retur (Keputusan: Repro). Silakan lanjutkan ke tahap Repro Kempu oleh Tim Produksi.",
                ];
            }

            if (in_array($cleanStatus, ['ENG_REPAIR', 'REPAIR', 'QC_RETUR_REJECT_WORKSHOP'])) {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu {$idKempu} sudah scan QC Retur (Keputusan: Reject Workshop). Silakan lanjutkan ke tahap Repair oleh Tim Engineering.",
                ];
            }
        }

        $configs = self::getQcConfig();
        if (!isset($configs[$qcType])) {
            return ['valid' => false, 'message' => 'Tipe QC tidak valid.'];
        }

        $card = $configs[$qcType];
        $allowedStatuses = $card['target_statuses'];

        $isMatch = false;
        foreach ($allowedStatuses as $st) {
            if (strcasecmp($currentStatus, $st) === 0) {
                $isMatch = true;
                break;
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

            if ($qcType === 'qc-pm') {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu belum scan Goods Receipt / Transfer In PAS oleh Tim WPM.",
                ];
            } elseif ($qcType === 'qc-pre-cuci' || $qcType === 'qc-proses') {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu belum scan Transfer In from WPM oleh Tim Produksi.",
                ];
            } elseif ($qcType === 'qc-after-filling') {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu belum scan Filling Kempu oleh Tim Produksi.",
                ];
            } elseif ($qcType === 'qc-retur') {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu belum scan Penerimaan Retur dari PAS oleh Tim WFG.",
                ];
            } else {
                return [
                    'valid'   => false,
                    'message' => "Flow Salah! Kempu belum scan {$card['title']} oleh Tim terkait.",
                ];
            }
        }

        return ['valid' => true, 'message' => null];
    }

    /**
     * Lookup Barcode/RFID Kempu saat di-scan
     */
    public function lookup(Request $request)
    {
        $idKempu = strtoupper(trim($request->input('id_kempu', $request->input('barcode', ''))));
        $qcType  = $request->input('qc_type', $request->input('scan_type'));

        if (!$idKempu || !$qcType) {
            return response()->json([
                'status'  => false,
                'message' => 'Parameter scan tidak lengkap.',
            ], 400);
        }

        if (in_array($qcType, ['qc-force', 'qc-pm-force', 'qc-proses-force'])) {
            if (!self::canForceScan()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk melakukan Force Scan QC.',
                ], 403);
            }
        }

        $configs = self::getQcConfig();
        if (!isset($configs[$qcType])) {
            return response()->json([
                'status'  => false,
                'message' => 'Tipe QC tidak valid.',
            ], 400);
        }

        $card = $configs[$qcType];

        $kempu = MasterKempuModel::with('main')
            ->where(function ($q) use ($idKempu) {
                $q->where('id_kempu', $idKempu)
                    ->orWhere('rfid', $idKempu);
            })
            ->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu dengan barcode/RFID '{$idKempu}' tidak ditemukan.",
            ], 404);
        }

        // Auto-create main jika belum ada
        if (!$kempu->main) {
            $kempu->main()->create([
                'id_kempu'         => $kempu->id_kempu,
                'current_location' => MasterKempuModel::LOC_WPM,
                'current_status'   => 'REGISTERED',
                'reused_count'     => 0,
                'max_reused'       => 21,
                'condition'        => 'OK',
            ]);
            $kempu->load('main');
        }

        // Auto-sync jika kempu masih berstatus PROD_CUCI_KEMPU namun sudah lewat H+3 (kadaluarsa) -> pindah ke QC_PRE_CUCI_PENDING
        KempuProduksiController::syncExpiredCuciStatus($kempu);

        $currentLoc = strtoupper(trim($kempu->main?->current_location ?? $kempu->current_location ?? ''));
        $currentSt  = strtoupper(trim($kempu->main?->current_status ?? $kempu->current_status ?? ''));

        // Deteksi konteks alur proses (Pre Cuci vs After Filling)
        // Posisi kempu diantara cuci, filling, out to wfg, atau wfg -> after_filling
        $isAfterFilling = (
            $currentLoc === MasterKempuModel::LOC_WFG ||
            str_contains($currentSt, 'WFG') ||
            in_array($currentSt, [
                MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                MasterKempuModel::STATUS_PROD_FILLING_DRAFT,
                MasterKempuModel::STATUS_PROD_FILLING_KEMPU,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO,
                MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG,
                MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD,
                MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS,
                MasterKempuModel::STATUS_WFG_REJECT_PROD,
                'SCAN1_FILLED',
                'IN_TRANSIT_WFG',
            ])
        );

        if (str_contains($qcType, 'pm')) {
            $qcStageContext = 'qc_pm';
        } elseif ($qcType === 'qc-retur') {
            $qcStageContext = 'qc_retur';
        } else {
            $qcStageContext = $isAfterFilling ? 'after_filling' : 'pre_cuci';
        }

        $flowValidation = self::validateQcFlow($kempu, $qcType);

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
        $cycleFilling = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
            ->where('reused_count', $currentReusedCount)
            ->whereNotNull('no_po')
            ->where('no_po', '!=', '')
            ->first();

        $latestFilledCycle = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
            ->whereNotNull('no_po')
            ->where('no_po', '!=', '')
            ->latest('id')
            ->first();

        // Nomor PO/SPB tetap tampil di area WPM, Retur WFG, Pre Cuci, hingga Cuci, dan baru di-reset saat Filling Kempu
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

        // Ambil foto dokumentasi pengisian (filling) HANYA untuk QC After Filling & QC Retur
        $shouldIncludeFillingPhotos = in_array($qcType, ['qc-after-filling', 'qc-retur'], true);
        $activeCycle = $cycleFilling ?: $latestFilledCycle;
        $cyclePhotos = [];

        if ($shouldIncludeFillingPhotos) {
            $cyclePhotos = $activeCycle?->photo_urls ?: ($kempu->main?->photo_urls ?: []);

            // Jika foto di cycleFilling / main kosong, coba cari di tracking history proses filling terakhir
            if (empty(array_filter($cyclePhotos))) {
                $lastFillingTracking = KempuTrackingHistoryModel::where('kempu_master_id', $kempu->id)
                    ->where('action', 'like', '%Filling%')
                    ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos')) IS NOT NULL")
                    ->latest('id')
                    ->first();
                if ($lastFillingTracking && !empty($lastFillingTracking->photo_urls)) {
                    $cyclePhotos = $lastFillingTracking->photo_urls;
                }
            }
        }

        $isFillingDraft = ($activeCycle && $activeCycle->is_draft) || ($kempu->main?->current_status === MasterKempuModel::STATUS_PROD_FILLING_DRAFT);

        return response()->json([
            'status' => true,
            'data'   => [
                'id'               => $kempu->id,
                'id_kempu'         => $kempu->id_kempu,
                'rfid'             => $kempu->rfid ?? '-',
                'no_po'            => $cycleNoPo,
                'current_location' => $kempu->main?->current_location ?? $kempu->current_location ?? 'WPM',
                'current_status'   => $kempu->main?->current_status ?? $kempu->current_status ?? 'REGISTERED',
                'reused_count'     => (int)($kempu->main->reused_count ?? 0),
                'condition'        => $kempu->condition ?? 'OK',
                'qc_title'         => $card['title'],
                'cycle_photos'     => $cyclePhotos,
                'photo_urls'       => $cyclePhotos,
                'photos'           => $cyclePhotos,
                'is_filling_draft' => $isFillingDraft,
                'is_force_scan'    => in_array($qcType, ['qc-force', 'qc-pm-force', 'qc-proses-force', 'qc-retur']),
                'can_force_scan'   => self::canForceScan(),
                'can_manual_reused' => !str_contains($qcType, 'pm') && $qcType !== 'qc-retur' && self::canForceScan(),
                'next_auto_reused' => (int)($kempu->main->reused_count ?? 0),
                'will_increment_reused' => false,
                'is_in_wfg'        => $isAfterFilling,
                'qc_stage_context' => $qcStageContext,
                'is_max_reused'    => ((int)($kempu->main->reused_count ?? 0) >= 21),
                'is_flow_valid'    => $flowValidation['valid'],
                'is_pas_blocked'   => $flowValidation['is_pas_blocked'] ?? false,
                'flow_error'       => $flowValidation['message'],
            ],
        ]);
    }

    /**
     * Simpan Keputusan QC (OK atau TIDAK OKE / Force Decision)
     */
    public function decision(Request $request)
    {
        $idKempu  = strtoupper(trim($request->input('id_kempu', $request->input('barcode', ''))));
        $qcType   = $request->input('qc_type', $request->input('scan_type'));
        $decision = strtoupper(trim($request->input('decision', $request->input('force_target', ''))));
        $notes    = trim($request->input('notes', ''));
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

        if (!$idKempu || !$qcType) {
            return response()->json([
                'status'  => false,
                'message' => 'Parameter ID kempu atau tipe QC tidak lengkap.',
            ], 400);
        }

        $configs = self::getQcConfig();
        $card    = $configs[$qcType] ?? null;

        if (in_array($qcType, ['qc-force', 'qc-pm-force', 'qc-proses-force'])) {
            if (!self::canForceScan()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk melakukan Force Decision QC.',
                ], 403);
            }

            if (!$notes) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Catatan/alasan wajib diisi untuk eksekusi Force Scan QC.',
                ], 422);
            }
        }

        $kempu = MasterKempuModel::with('main')
            ->where(function ($q) use ($idKempu) {
                $q->where('id_kempu', $idKempu)
                    ->orWhere('rfid', $idKempu);
            })
            ->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu dengan barcode/RFID '{$idKempu}' tidak ditemukan.",
            ], 404);
        }

        // Auto-sync jika kempu masih berstatus PROD_CUCI_KEMPU namun sudah lewat H+3 (kadaluarsa) -> pindah ke QC_PRE_CUCI_PENDING
        KempuProduksiController::syncExpiredCuciStatus($kempu);

        $fromLocation  = strtoupper(trim($kempu->main?->current_location ?? $kempu->current_location ?? MasterKempuModel::LOC_WPM));
        $currentStatus = strtoupper(trim($kempu->main?->current_status ?? $kempu->current_status ?? MasterKempuModel::STATUS_REGISTERED));
        $currentReused = (int)($kempu->main?->reused_count ?? 0);

        // Validasi Alur QC & Proteksi Duplikat Scan pada State yang Sama
        $flowValidation = self::validateQcFlow($kempu, $qcType);
        if (!$flowValidation['valid']) {
            return response()->json([
                'status'  => false,
                'message' => $flowValidation['message'],
            ], 422);
        }

        // Tentukan Status dan Lokasi Tujuan Berdasarkan Tipe QC & Keputusan
        // Konteks After Filling: diantara cuci, filling, out to wfg, atau sedang di WFG
        $isAfterFilling = (
            $fromLocation === MasterKempuModel::LOC_WFG ||
            str_contains($currentStatus, 'WFG') ||
            in_array($currentStatus, [
                MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                MasterKempuModel::STATUS_PROD_FILLING_DRAFT,
                MasterKempuModel::STATUS_PROD_FILLING_KEMPU,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO,
                MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG,
                'PROD_TRANSFER_OUT_TO_WFG',
                MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD,
                'WFG_TRANSFER_IN_FROM_PROD',
                MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS,
                'WFG_TRANSFER_OUT_TO_PAS',
                MasterKempuModel::STATUS_WFG_REJECT_PROD,
                'WFG_REJECT_FROM_PROD',
                'SCAN1_FILLED',
                'IN_TRANSIT_WFG',
            ])
        );

        if ($qcType === 'qc-pm') {
            if ($decision === 'OK') {
                $nextStatus   = MasterKempuModel::STATUS_QC_PM_RELEASE;
                $nextLocation = MasterKempuModel::LOC_WPM;
                $actionResult = 'OK';
                $condition    = 'OK';
                $actionTitle  = 'QC PM Lolos (Release)';
                $notes        = $notes ?: 'Lolos QC PM (Release)';
            } elseif ($decision === 'HOLD') {
                $nextStatus   = MasterKempuModel::STATUS_QC_PM_HOLD;
                $nextLocation = MasterKempuModel::LOC_WPM;
                $actionResult = 'HOLD';
                $condition    = 'HOLD';
                $actionTitle  = 'QC PM Ditahan (Hold)';
                $notes        = $notes ?: 'Ditahan di QC PM untuk evaluasi / sampling';
            } else {
                $nextStatus   = MasterKempuModel::STATUS_ENG_REPAIR;
                $nextLocation = MasterKempuModel::LOC_ENG;
                $actionResult = 'NOT_OK';
                $condition    = 'NOT_OK';
                $actionTitle  = 'QC PM Reject (Kirim Workshop)';
                $notes        = $notes ?: 'Reject QC PM - Menunggu Perbaikan';
            }
        } elseif ($qcType === 'qc-pre-cuci' || $qcType === 'qc-proses') {
            if ($decision === 'SCRAP') {
                $nextStatus   = MasterKempuModel::STATUS_SCRAPPED;
                $nextLocation = MasterKempuModel::LOC_SCRAP;
                $actionResult = 'SCRAPPED';
                $condition    = 'NOT_OK';
                $actionTitle  = 'Cek Pre Cuci Scrap (Batas Maksimal 21x)';
                $notes        = $notes ?: "Scrap Kempu di QC Pre Cuci - Telah mencapai batas maksimal siklus pemakaian {$currentReused}/21x";
            } elseif ($decision === 'OK') {
                $isExpiredRewash = KempuProduksiController::isExpiredCuciRewash($kempu);
                // Jika siklus >= 21x dan BUKAN cuci ulang pasca expired (> H+3) (yang tidak menambah Reused), wajib SCRAP kecuali ada override manual
                if ($currentReused >= 21 && !($currentReused === 21 && $isExpiredRewash)) {
                    $manualReused = $request->input('manual_reused', $request->input('custom_reused', $request->input('reused_count')));
                    if ($manualReused === null || $manualReused === '') {
                        return response()->json([
                            'status'  => false,
                            'message' => "Kempu {$idKempu} telah mencapai batas pemakaian 21x Reused. Kempu tidak dapat di-Release dan hanya dapat dikonfirmasi untuk SCRAP.",
                        ], 422);
                    }
                }

                $manualReused = $request->input('manual_reused', $request->input('custom_reused', $request->input('reused_count')));

                if ($manualReused !== null && $manualReused !== '') {
                    // Validasi wewenang otoritas (Non-Operator / Supervisor / Permission)
                    if (!self::canForceScan()) {
                        return response()->json([
                            'status'  => false,
                            'message' => 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah nilai Reused kempu secara manual (Khusus Otoritas QC / Non-Operator).',
                        ], 403);
                    }

                    $targetReused = (int)$manualReused;
                    if ($targetReused < 0 || $targetReused > 21) {
                        return response()->json([
                            'status'  => false,
                            'message' => 'Nilai Reused manual harus berada di rentang 0 sampai 21x.',
                        ], 422);
                    }

                    $oldReused     = $currentReused;
                    $currentReused = $targetReused;
                    $actionTitle   = 'Cek Pre Cuci Lolos (Manual Reused)';
                    $notes         = $notes ?: "Lolos Cek Pre Cuci (Release) - Nilai Reused diubah manual menjadi {$currentReused}/21 (sebelumnya {$oldReused}/21) oleh Otoritas QC";
                } else {
                    // Siklus reused tidak ditambah di QC Pre Cuci (Reused +1 dilakukan saat Filling Kempu di Produksi)
                    $actionTitle  = 'Cek Incoming & Pre Cuci Lolos (Release)';
                    $notes        = $notes ?: "Lolos Cek Incoming & Pre Cuci (Release) - Siap Cuci Kempu (Siklus Reused: {$currentReused}/21x)";
                }

                $nextStatus   = MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE;
                $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                $actionResult = 'OK';
                $condition    = 'OK';
            } elseif ($decision === 'HOLD') {
                if ($currentReused >= 21) {
                    return response()->json([
                        'status'  => false,
                        'message' => "Kempu {$idKempu} telah mencapai batas pemakaian 21x Reused. Kempu tidak dapat di-Hold dan hanya dapat dikonfirmasi untuk SCRAP.",
                    ], 422);
                }
                $nextStatus   = MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD;
                $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                $actionResult = 'HOLD';
                $condition    = 'HOLD';
                $actionTitle  = 'Cek Pre Cuci Ditahan (Hold)';
                $notes        = $notes ?: 'Ditahan di QC Pre Cuci untuk evaluasi kelayakan kempu';
            } else {
                $nextStatus   = MasterKempuModel::STATUS_ENG_REPAIR;
                $nextLocation = MasterKempuModel::LOC_ENG;
                $actionResult = 'NOT_OK';
                $condition    = 'NOT_OK';
                $actionTitle  = 'Cek Incoming & Pre Cuci Reject (Kirim Workshop)';
                $notes        = $notes ?: 'Reject Cek Incoming & Pre Cuci - Menunggu Perbaikan Engineering';
            }
        } elseif ($qcType === 'qc-after-filling') {
            if ($decision === 'SCRAP') {
                $nextStatus   = MasterKempuModel::STATUS_SCRAPPED;
                $nextLocation = MasterKempuModel::LOC_SCRAP;
                $actionResult = 'SCRAPPED';
                $condition    = 'NOT_OK';
                $actionTitle  = 'After Filling Scrap (Batas Maksimal 21x)';
                $notes        = $notes ?: "Scrap Kempu di QC After Filling - Telah mencapai batas maksimal siklus pemakaian {$currentReused}/21x";
            } elseif ($currentReused >= 21) {
                return response()->json([
                    'status'  => false,
                    'message' => "Kempu {$idKempu} telah mencapai batas pemakaian 21x Reused. Kempu tidak dapat diproses lagi dan hanya dapat dikonfirmasi untuk SCRAP.",
                ], 422);
            } elseif ($decision === 'OK') {
                $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE;
                $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                $actionResult = 'OK';
                $condition    = 'OK';
                $actionTitle  = 'After Filling Lolos (Release)';
                $notes        = $notes ?: 'Lolos After Filling (Release) - Siap Transfer Out ke WFG';
            } elseif ($decision === 'HOLD') {
                $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD;
                $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                $actionResult = 'HOLD';
                $condition    = 'HOLD';
                $actionTitle  = 'After Filling Tahan (HOLD)';
                $notes        = $notes ?: 'After Filling Ditahan (Hold) - Menunggu Evaluasi Lanjutan';
            } elseif ($decision === 'REPRO') {
                $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO;
                $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                $actionResult = 'REPRO';
                $condition    = 'NOT_OK';
                $actionTitle  = 'After Filling Repro (Produk Reject)';
                $notes        = $notes ?: 'Reject Produk (Repro) - Kirim ke Produksi untuk Pengosongan Muatan';
            } else {
                $nextStatus   = MasterKempuModel::STATUS_ENG_REPAIR;
                $nextLocation = MasterKempuModel::LOC_ENG;
                $actionResult = 'NOT_OK';
                $condition    = 'NOT_OK';
                $actionTitle  = 'After Filling Reject (Kirim Repair)';
                $notes        = $notes ?: 'Reject Kempu After Filling - Langsung Kirim ke Workshop Engineering (Repair)';
            }
        } elseif ($qcType === 'qc-retur') {
            $returDecision = strtoupper(trim($request->input('force_target', $decision)));
            if ($returDecision === 'SCRAP') {
                $nextStatus   = MasterKempuModel::STATUS_SCRAPPED;
                $nextLocation = MasterKempuModel::LOC_SCRAP;
                $actionResult = 'SCRAPPED';
                $condition    = 'NOT_OK';
                $actionTitle  = 'QC Retur Scrap (Batas Maksimal 21x)';
                $notes        = $notes ?: "Scrap Kempu di QC Cek Retur - Telah mencapai batas maksimal siklus pemakaian {$currentReused}/21x";
            } elseif ($currentReused >= 21) {
                return response()->json([
                    'status'  => false,
                    'message' => "Kempu {$idKempu} telah mencapai batas pemakaian 21x Reused. Kempu tidak dapat di-Repro atau Reject Workshop dan hanya dapat dikonfirmasi untuk SCRAP.",
                ], 422);
            } elseif ($returDecision === 'REPRO') {
                $nextStatus   = MasterKempuModel::STATUS_PROD_REPRO_KEMPU;
                $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                $actionResult = 'REPRO';
                $condition    = 'NOT_OK';
                $actionTitle  = 'QC Retur (Repro Produksi)';
                $notes        = $notes ?: 'QC Cek Retur: Keputusan Repro - Kirim ke Produksi untuk Pengosongan Muatan';
            } else {
                // REJECT
                $nextStatus   = MasterKempuModel::STATUS_ENG_REPAIR;
                $nextLocation = MasterKempuModel::LOC_ENG;
                $actionResult = 'NOT_OK';
                $condition    = 'NOT_OK';
                $actionTitle  = 'QC Retur (Reject Workshop)';
                $notes        = $notes ?: 'QC Cek Retur: Keputusan Reject - Kirim ke Workshop Engineering';
            }
        } elseif (in_array($qcType, ['qc-force', 'qc-pm-force', 'qc-proses-force'])) {
            $forceTarget = strtoupper(trim($request->input('force_target', $decision)));

            if (in_array($qcType, ['qc-proses-force', 'qc-force']) && $currentReused >= 21 && $forceTarget !== 'SCRAP') {
                return response()->json([
                    'status'  => false,
                    'message' => "Kempu {$idKempu} telah mencapai batas pemakaian 21x Reused. Force Scan tidak dapat diarahkan ke status lain dan hanya dapat dikonfirmasi untuk SCRAP.",
                ], 422);
            }

            switch ($forceTarget) {
                case 'RELEASE':
                case 'OK':
                case 'RELEASE_PM':
                case 'RELEASE_PRE_CUCI':
                case 'RELEASE_AFTER_FILLING':
                    $isPmRelease = (
                        $qcType === 'qc-pm-force' ||
                        $forceTarget === 'RELEASE_PM' ||
                        ($qcType === 'qc-force' && (
                            strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 ||
                            strcasecmp($currentStatus, 'ENG_REPAIR') === 0 ||
                            strcasecmp($fromLocation, MasterKempuModel::LOC_ENG) === 0 ||
                            in_array($fromLocation, [MasterKempuModel::LOC_WPM, MasterKempuModel::LOC_QC_PM])
                        ))
                    );
                    if ($isPmRelease) {
                        $nextStatus   = MasterKempuModel::STATUS_QC_PM_RELEASE;
                        $nextLocation = MasterKempuModel::LOC_WPM;
                        $actionResult = 'OK';
                        $condition    = 'OK';
                        $actionTitle  = '[FORCE SCAN] QC PM Lolos (Release)';
                        $notes        = $notes ?: 'Force Decision: Lolos QC PM (Release ke WPM)';
                    } elseif ($isAfterFilling || $forceTarget === 'RELEASE_AFTER_FILLING') {
                        $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE;
                        $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        $actionResult = 'OK';
                        $condition    = 'OK';
                        $actionTitle  = '[FORCE SCAN] After Filling Lolos (Release)';
                        $notes        = $notes ?: 'Force Decision: Lolos After Filling (Release ke WFG)';
                    } else {
                        // Konteks Pre Cuci (Incoming / Sebelum Cuci)
                        if (strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 || strcasecmp($fromLocation, MasterKempuModel::LOC_ENG) === 0) {
                            return response()->json([
                                'status'  => false,
                                'message' => "Kempu {$idKempu} sedang berstatus REPAIR di Workshop Engineering (Reject Incoming / QC). Kempu wajib diperbaiki oleh Engineering, lalu diverifikasi di QC PM dan ditransfer oleh WPM ke Produksi terlebih dahulu sebelum dapat diproses Pre Cuci. Status reject di incoming tidak boleh di-force.",
                            ], 422);
                        }
                        if (in_array($currentStatus, [
                            MasterKempuModel::STATUS_QC_PM_PENDING,
                            MasterKempuModel::STATUS_QC_PM_HOLD,
                            MasterKempuModel::STATUS_QC_PM_RELEASE,
                            MasterKempuModel::STATUS_QC_PM_PASSED,
                            MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD,
                            MasterKempuModel::STATUS_IN_TRANSIT_PROD,
                            MasterKempuModel::STATUS_REGISTERED,
                            MasterKempuModel::STATUS_GR_COMPLETED,
                            MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS,
                        ]) || in_array($fromLocation, [MasterKempuModel::LOC_WPM, MasterKempuModel::LOC_QC_PM])) {
                            $currentStatusLabel = MasterKempuModel::formatStatusLabel($currentStatus);
                            return response()->json([
                                'status'  => false,
                                'message' => "Alur Wajib: Kempu {$idKempu} saat ini berstatus '{$currentStatusLabel}' (Lokasi: {$fromLocation}). Kempu reject incoming / dari WPM wajib menyelesaikan verifikasi QC PM, Transfer Out WPM, dan di-Transfer In oleh bagian Produksi terlebih dahulu sebelum dapat diproses Pre Cuci. Status tidak boleh di-force.",
                            ], 422);
                        }

                        // Jika kempu telah mencapai batas 21x reused di konteks Pre Cuci, wajib Scrap (tidak boleh di-Release tanpa override manual)
                        if ($currentReused >= 21) {
                            $manualReused = $request->input('manual_reused', $request->input('custom_reused', $request->input('reused_count')));
                            if ($manualReused === null || $manualReused === '') {
                                return response()->json([
                                    'status'  => false,
                                    'message' => "Kempu {$idKempu} telah mencapai batas pemakaian 21x Reused. Kempu tidak dapat di-Release dan harus dikonfirmasi untuk SCRAP.",
                                ], 422);
                            }
                        }

                        $manualReused = $request->input('manual_reused', $request->input('custom_reused', $request->input('reused_count')));
                        if ($manualReused !== null && $manualReused !== '') {
                            $oldReused     = $currentReused;
                            $currentReused = min(21, max(0, (int)$manualReused));
                            $notes         = $notes ?: "Force Decision: Lolos Pre Cuci - Nilai Reused diset manual ke {$currentReused}/21";
                        } else {
                            $notes = $notes ?: "Force Decision: Lolos Pre Cuci - Siklus Reused {$currentReused}/21";
                        }
                        $nextStatus   = MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE;
                        $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        $actionResult = 'OK';
                        $condition    = 'OK';
                        $actionTitle  = '[FORCE SCAN] Cek Pre Cuci Lolos (Release)';
                    }
                    break;

                case 'HOLD':
                case 'HOLD_PM':
                case 'HOLD_PRE_CUCI':
                case 'HOLD_AFTER_FILLING':
                    $isPmHold = (
                        $qcType === 'qc-pm-force' ||
                        $forceTarget === 'HOLD_PM' ||
                        ($qcType === 'qc-force' && (
                            strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 ||
                            strcasecmp($currentStatus, 'ENG_REPAIR') === 0 ||
                            strcasecmp($fromLocation, MasterKempuModel::LOC_ENG) === 0 ||
                            in_array($fromLocation, [MasterKempuModel::LOC_WPM, MasterKempuModel::LOC_QC_PM])
                        ))
                    );
                    if ($isPmHold) {
                        $nextStatus   = MasterKempuModel::STATUS_QC_PM_HOLD;
                        $nextLocation = MasterKempuModel::LOC_WPM;
                        $actionResult = 'HOLD';
                        $condition    = 'HOLD';
                        $actionTitle  = '[FORCE SCAN] QC PM Ditahan (Hold)';
                        $notes        = $notes ?: 'Force Decision: Ditahan di QC PM (Hold) untuk evaluasi / sampling';
                    } elseif ($isAfterFilling || $forceTarget === 'HOLD_AFTER_FILLING') {
                        $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD;
                        $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        $actionResult = 'HOLD';
                        $condition    = 'HOLD';
                        $actionTitle  = '[FORCE SCAN] After Filling Ditahan (Hold)';
                        $notes        = $notes ?: 'Force Decision: Ditahan After Filling (Hold) untuk evaluasi lanjutan';
                    } else {
                        $nextStatus   = MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD;
                        $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        $actionResult = 'HOLD';
                        $condition    = 'HOLD';
                        $actionTitle  = '[FORCE SCAN] Cek Pre Cuci Ditahan (Hold)';
                        $notes        = $notes ?: 'Force Decision: Ditahan di QC Pre Cuci (Hold) untuk evaluasi kelayakan kempu';
                    }
                    break;

                case 'REPRO':
                case 'REPRO_PRODUKSI':
                    $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO;
                    $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                    $actionResult = 'REPRO';
                    $condition    = 'NOT_OK';
                    $actionTitle  = ($qcType === 'qc-pm-force') ? '[FORCE SCAN] QC PM Repro (WFG ke Produksi)' : '[FORCE SCAN] QC After Filling Repro';
                    $notes        = $notes ?: 'Force Decision: Repro Produk - Kirim ke Produksi untuk Pengosongan Muatan';
                    break;

                case 'SCRAP':
                    $nextStatus   = MasterKempuModel::STATUS_SCRAPPED;
                    $nextLocation = MasterKempuModel::LOC_SCRAP;
                    $actionResult = 'SCRAPPED';
                    $condition    = 'NOT_OK';
                    $actionTitle  = ($qcType === 'qc-pm-force') ? '[FORCE SCAN] QC PM Scrap' : '[FORCE SCAN] QC Scrap';
                    $notes        = $notes ?: 'Force Decision: Scrap';
                    break;

                case 'REJECT':
                case 'NOT_OK':
                case 'REJECT_WORKSHOP':
                    $nextStatus   = MasterKempuModel::STATUS_ENG_REPAIR;
                    $nextLocation = MasterKempuModel::LOC_ENG;
                    $actionResult = 'NOT_OK';
                    $condition    = 'NOT_OK';
                    $actionTitle  = ($qcType === 'qc-pm-force') ? '[FORCE SCAN] QC PM Reject (Kirim Workshop)' : '[FORCE SCAN] QC Reject (Kirim Workshop)';
                    $notes        = $notes ?: 'Force Decision: Reject QC - Kirim Workshop Engineering';
                    break;

                default:
                    if ($decision === 'OK') {
                        if ($qcType === 'qc-pm-force' || ($qcType === 'qc-force' && (
                            strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 ||
                            strcasecmp($currentStatus, 'ENG_REPAIR') === 0 ||
                            strcasecmp($fromLocation, MasterKempuModel::LOC_ENG) === 0 ||
                            in_array($fromLocation, [MasterKempuModel::LOC_WPM, MasterKempuModel::LOC_QC_PM])
                        ))) {
                            $nextStatus   = MasterKempuModel::STATUS_QC_PM_RELEASE;
                            $nextLocation = MasterKempuModel::LOC_WPM;
                        } elseif ($isAfterFilling) {
                            $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE;
                            $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        } else {
                            $nextStatus   = MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE;
                            $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        }
                        $actionResult = 'OK';
                        $condition    = 'OK';
                        $actionTitle  = '[FORCE SCAN] QC Lolos (Release)';
                        $notes        = $notes ?: 'Force Decision: Lolos QC';
                    } elseif ($decision === 'HOLD') {
                        if ($qcType === 'qc-pm-force' || ($qcType === 'qc-force' && (
                            strcasecmp($currentStatus, MasterKempuModel::STATUS_ENG_REPAIR) === 0 ||
                            strcasecmp($currentStatus, 'ENG_REPAIR') === 0 ||
                            strcasecmp($fromLocation, MasterKempuModel::LOC_ENG) === 0 ||
                            in_array($fromLocation, [MasterKempuModel::LOC_WPM, MasterKempuModel::LOC_QC_PM])
                        ))) {
                            $nextStatus   = MasterKempuModel::STATUS_QC_PM_HOLD;
                            $nextLocation = MasterKempuModel::LOC_WPM;
                        } elseif ($isAfterFilling) {
                            $nextStatus   = MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD;
                            $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        } else {
                            $nextStatus   = MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD;
                            $nextLocation = MasterKempuModel::LOC_PRODUKSI;
                        }
                        $actionResult = 'HOLD';
                        $condition    = 'HOLD';
                        $actionTitle  = '[FORCE SCAN] QC Ditahan (HOLD)';
                        $notes        = $notes ?: 'Force Decision: Ditahan (HOLD)';
                    } else {
                        $nextStatus   = MasterKempuModel::STATUS_ENG_REPAIR;
                        $nextLocation = MasterKempuModel::LOC_ENG;
                        $actionResult = 'NOT_OK';
                        $condition    = 'NOT_OK';
                        $actionTitle  = ($qcType === 'qc-pm-force') ? '[FORCE SCAN] QC PM Reject (Kirim Workshop)' : '[FORCE SCAN] QC Reject (Kirim Workshop)';
                        $notes        = $notes ?: 'Force Decision: Reject QC - Kirim Workshop Engineering';
                    }
                    break;
            }
        }

        // Proteksi Duplikat Force Scan QC:
        // Jika kempu saat ini sudah berstatus sama dengan target force scan atau
        // riwayat force scan terakhir sudah menghasilkan aksi/status yang sama, tolak sebagai duplikat.
        if (in_array($qcType, ['qc-force', 'qc-pm-force', 'qc-proses-force'])) {
            $cleanCurrent = strtoupper(preg_replace('/[^A-Z0-9]/', '_', $currentStatus));
            $cleanNext    = strtoupper(preg_replace('/[^A-Z0-9]/', '_', $nextStatus));

            $isSameStatus = ($cleanCurrent === $cleanNext);

            if ($nextStatus === MasterKempuModel::STATUS_QC_PM_RELEASE && in_array($cleanCurrent, ['QC_PM_RELEASE', 'QC_PM_PASSED', 'RELEASE_QC_PM'])) {
                $isSameStatus = true;
            }
            if ($nextStatus === MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE && in_array($cleanCurrent, ['QC_PRE_CUCI_RELEASE', 'QC_PRE_CUCI_PASSED', 'RELEASE_QC_PRE_CUCI', 'QC_PROD_PASSED'])) {
                $isSameStatus = true;
            }
            if ($nextStatus === MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE && in_array($cleanCurrent, ['QC_AFTER_FILLING_RELEASE', 'QC_AFTER_FILLING_PASSED', 'RELEASE_QC_AFTER_FILLING'])) {
                $isSameStatus = true;
            }
            if ($actionResult === 'HOLD' && str_contains($cleanCurrent, 'HOLD') && $fromLocation === $nextLocation) {
                $isSameStatus = true;
            }
            if ($actionResult === 'REPRO' && in_array($cleanCurrent, ['QC_AFTER_FILLING_REPRO', 'PROD_REPRO_KEMPU', 'REPRO'])) {
                $isSameStatus = true;
            }
            if ($actionResult === 'SCRAPPED' && in_array($cleanCurrent, ['SCRAPPED', 'SCRAP', 'NONAKTIF'])) {
                $isSameStatus = true;
            }
            if ($nextStatus === MasterKempuModel::STATUS_ENG_REPAIR && in_array($cleanCurrent, ['ENG_REPAIR', 'REPAIR', 'MAINTENANCE'])) {
                $isSameStatus = true;
            }

            $lastTracking = KempuTrackingHistoryModel::where('kempu_master_id', $kempu->id)->latest('id')->first();
            $isLastSameForce = $lastTracking && (
                str_contains($lastTracking->stage, 'FORCE') && (
                    $lastTracking->action === $actionTitle ||
                    ($lastTracking->action_result === $actionResult && $lastTracking->to_location === $nextLocation)
                )
            );

            if ($isSameStatus || $isLastSameForce) {
                $currentStatusLabel = MasterKempuModel::formatStatusLabel($currentStatus);
                return response()->json([
                    'status'  => false,
                    'message' => "Flow Salah! Kempu {$idKempu} saat ini sudah berstatus '{$currentStatusLabel}' ({$actionTitle}). Force Scan dengan status yang sama ditolak (duplikat).",
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            if (!$kempu->main) {
                $kempu->main()->create([
                    'id_kempu'         => $kempu->id_kempu,
                    'current_location' => $nextLocation,
                    'current_status'   => $nextStatus,
                    'reused_count'     => $currentReused,
                    'max_reused'       => 21,
                    'condition'        => $condition,
                    'last_scanned_at'  => now(),
                    'last_action'      => $actionTitle,
                ]);
            } else {
                $kempu->main->update([
                    'current_status'   => $nextStatus,
                    'current_location' => $nextLocation,
                    'reused_count'     => $currentReused,
                    'condition'        => $condition,
                    'last_scanned_at'  => now(),
                    'last_action'      => $actionTitle,
                ]);
            }

            $operatorEmail = $request->input('operator_email');
            $warehouseUser = $operatorEmail ? User::where('email', $operatorEmail)->first() : null;
            $creatorId     = $warehouseUser?->id ?? (Auth::check() ? Auth::id() : null);

            // Update data master kempu (kempu_master)
            $masterUpdate = [
                'updated_by' => $creatorId,
            ];
            if ($nextStatus === MasterKempuModel::STATUS_ENG_REPAIR) {
                $masterUpdate['status']     = 'maintenance';
                $masterUpdate['keterangan'] = $notes ?: 'Reject QC - Kirim Workshop Engineering (Repair)';
            } elseif ($nextStatus === MasterKempuModel::STATUS_SCRAPPED) {
                $masterUpdate['status']     = 'scrap';
                $masterUpdate['keterangan'] = $notes ?: 'Force Decision Scrap oleh QC';
            } elseif ($actionResult === 'OK') {
                $masterUpdate['status'] = 'active';
            }

            $kempu->update($masterUpdate);

            $trackingMetadata = [
                'app_source'            => $request->input('app_source', 'warehouse'),
                'operator_name'         => $request->input('operator_name', $warehouseUser?->nama_lengkap ?? ($warehouseUser?->username ?? 'System QC')),
                'operator_role'         => $request->input('operator_role', 'QC'),
                'operator_email'        => $operatorEmail,
                'portal_user_id'        => $request->input('portal_user_id', $request->input('operator_id', $request->input('user_id'))),
                'is_manual_reused'      => isset($oldReused),
                'manual_reused_from'    => $oldReused ?? null,
                'manual_reused_to'      => isset($oldReused) ? $currentReused : null,
                'input_method'          => $isManual ? 'MANUAL' : 'SCANNER',
                'is_manual'             => $isManual,
            ];

            KempuTrackingHistoryModel::create([
                'kempu_master_id' => $kempu->id,
                'id_kempu'        => $kempu->id_kempu,
                'stage'           => $card['stage'] ?? (str_contains($qcType, 'pm') ? 'QC_PM' : (str_contains($qcType, 'force') ? 'QC_FORCE' : 'QC_PROSES')),
                'action'          => $actionTitle,
                'action_result'   => $actionResult,
                'from_location'   => $fromLocation,
                'to_location'     => $nextLocation,
                'reused_count'    => $currentReused,
                'condition'       => $condition,
                'notes'           => $notes,
                'metadata'        => $trackingMetadata,
                'created_by'      => $creatorId,
            ]);

            DB::commit();

            $decisionLabel = match ($actionResult) {
                'OK'       => 'OK (Lolos)',
                'HOLD'     => 'HOLD (Tahan)',
                'REPRO'    => 'REPRO (Kirim ke Produksi)',
                'SCRAPPED' => 'Scrap',
                default    => 'TIDAK OK (Reject)',
            };

            return response()->json([
                'status'  => true,
                'message' => "Kempu {$kempu->id_kempu} berhasil dicatat: {$decisionLabel}",
                'data'    => [
                    'id_kempu'     => $kempu->id_kempu,
                    'decision'     => $decision,
                    'new_status'   => $nextStatus,
                    'new_location' => $nextLocation,
                    'reused_count' => $currentReused,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Gagal menyimpan hasil QC: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * API: Statistik KPI untuk Report QC Kempu
     */
    public function reportStatsApi(Request $request)
    {
        $today = today();

        // Query dasar riwayat QC (QC_PM, QC_PROSES, QC_FORCE)
        $qcStages = ['QC_PM', 'QC_PROSES', 'QC_FORCE'];
        $baseHistory = KempuTrackingHistoryModel::whereIn('stage', $qcStages);

        $totalQcToday = (clone $baseHistory)->whereDate('created_at', $today)->count();
        $totalQcAll   = (clone $baseHistory)->count();

        // QC PM
        $qcPmQuery = KempuTrackingHistoryModel::where(function ($q) {
            $q->where('stage', 'QC_PM')
                ->orWhere(function ($sub) {
                    $sub->where('stage', 'QC_FORCE')
                        ->where('action', 'like', '%QC PM%');
                });
        });
        $totalQcPmToday = (clone $qcPmQuery)->whereDate('created_at', $today)->count();
        $totalQcPmAll   = (clone $qcPmQuery)->count();

        // QC Proses
        $qcProsesQuery = KempuTrackingHistoryModel::where(function ($q) {
            $q->where('stage', 'QC_PROSES')
                ->orWhere(function ($sub) {
                    $sub->where('stage', 'QC_FORCE')
                        ->where('action', 'not like', '%QC PM%');
                });
        });
        $totalQcProsesToday = (clone $qcProsesQuery)->whereDate('created_at', $today)->count();
        $totalQcProsesAll   = (clone $qcProsesQuery)->count();

        // Force Scan
        $forceScanQuery = KempuTrackingHistoryModel::where('stage', 'QC_FORCE');
        $totalForceToday = (clone $forceScanQuery)->whereDate('created_at', $today)->count();
        $totalForceAll   = (clone $forceScanQuery)->count();

        // Hasil Keputusan QC
        $totalOkAll     = (clone $baseHistory)->where('action_result', 'OK')->count();
        $totalHoldAll   = (clone $baseHistory)->where('action_result', 'HOLD')->count();
        $totalRejectAll = (clone $baseHistory)->where('action_result', 'NOT_OK')->count();
        $totalScrapAll  = (clone $baseHistory)->where('action_result', 'SCRAPPED')->count();

        // Stok Kempu di Area QC Saat Ini
        $totalInQcPm = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_QC_PM)
                ->orWhereIn('current_status', [
                    MasterKempuModel::STATUS_QC_PM_PENDING,
                    MasterKempuModel::STATUS_GR_COMPLETED,
                    'REGISTERED',
                ]);
        })->whereHas('main', function ($q) {
            $q->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->count();

        $totalInQcProses = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('current_location', MasterKempuModel::LOC_QC_PROSES)
                ->orWhereIn('current_status', [
                    MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
                    MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                ]);
        })->whereHas('main', function ($q) {
            $q->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->count();

        $totalWarningReused = MasterKempuModel::whereHas('main', function ($q) {
            $q->where('reused_count', '>=', 18)
                ->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
        })->count();

        return response()->json([
            'status' => true,
            'data'   => [
                'total_qc_today'         => $totalQcToday,
                'total_qc_all'           => $totalQcAll,
                'total_qc_pm_today'      => $totalQcPmToday,
                'total_qc_pm_all'        => $totalQcPmAll,
                'total_qc_proses_today'  => $totalQcProsesToday,
                'total_qc_proses_all'    => $totalQcProsesAll,
                'total_force_today'      => $totalForceToday,
                'total_force_all'        => $totalForceAll,
                'total_ok_all'           => $totalOkAll,
                'total_hold_all'         => $totalHoldAll,
                'total_reject_all'       => $totalRejectAll,
                'total_scrap_all'        => $totalScrapAll,
                'total_in_qc_pm'         => $totalInQcPm,
                'total_in_qc_proses'     => $totalInQcProses,
                'total_warning_reused'   => $totalWarningReused,
            ],
        ]);
    }

    /**
     * API: Data Report QC Kempu (Server-side Pagination & Filtering)
     */
    public function reportDataApi(Request $request)
    {
        $viewMode = $request->input('view_mode', 'history'); // 'history' | 'current'
        $perPage  = min(100, max(5, (int) $request->input('per_page', 20)));

        if ($viewMode === 'current') {
            // Kempu yang saat ini berada di area QC atau berstatus pending QC
            $query = MasterKempuModel::whereHas('main', function ($q) use ($request) {
                $category = $request->input('qc_category', 'all');
                if ($category === 'qc-pm') {
                    $q->where(function ($sub) {
                        $sub->where('current_location', MasterKempuModel::LOC_QC_PM)
                            ->orWhereIn('current_status', [
                                MasterKempuModel::STATUS_QC_PM_PENDING,
                                MasterKempuModel::STATUS_GR_COMPLETED,
                                'REGISTERED',
                            ]);
                    });
                } elseif ($category === 'qc-proses') {
                    $q->where(function ($sub) {
                        $sub->where('current_location', MasterKempuModel::LOC_QC_PROSES)
                            ->orWhereIn('current_status', [
                                MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                                MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
                                MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                            ]);
                    });
                } else {
                    $q->where(function ($sub) {
                        $sub->whereIn('current_location', [MasterKempuModel::LOC_QC_PM, MasterKempuModel::LOC_QC_PROSES])
                            ->orWhereIn('current_status', [
                                MasterKempuModel::STATUS_QC_PM_PENDING,
                                MasterKempuModel::STATUS_GR_COMPLETED,
                                'REGISTERED',
                                MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                                MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
                                MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                            ]);
                    });
                }

                $q->where('current_status', '!=', MasterKempuModel::STATUS_SCRAPPED);
            })->with(['main', 'latestCycleFilling', 'createdBy:id,username,nama_lengkap']);

            if ($request->filled('search')) {
                $s = trim($request->search);
                $query->where(function ($q) use ($s) {
                    $q->where('kempu_master.id_kempu', 'like', "%{$s}%")
                        ->orWhere('kempu_master.rfid', 'like', "%{$s}%")
                        ->orWhere('kempu_master.no_spb', 'like', "%{$s}%")
                        ->orWhere('kempu_master.keterangan', 'like', "%{$s}%");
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

            if ($request->filled('has_photo') && $request->has_photo !== 'all') {
                if ($request->has_photo === 'yes') {
                    $query->where(function ($q) {
                        $q->whereHas('latestCycleFilling', function ($fq) {
                            $fq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        })->orWhereHas('main', function ($mq) {
                            $mq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        });
                    });
                } elseif ($request->has_photo === 'no') {
                    $query->whereDoesntHave('latestCycleFilling', function ($fq) {
                        $fq->whereNotNull('foto_1')
                            ->orWhereNotNull('foto_2')
                            ->orWhereNotNull('foto_3')
                            ->orWhereNotNull('foto_4');
                    })->whereDoesntHave('main', function ($mq) {
                        $mq->whereNotNull('foto_1')
                            ->orWhereNotNull('foto_2')
                            ->orWhereNotNull('foto_3')
                            ->orWhereNotNull('foto_4');
                    });
                }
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

        // View Mode: History
        $query = KempuTrackingHistoryModel::whereIn('stage', ['QC_PM', 'QC_PROSES', 'QC_FORCE'])
            ->with([
                'createdBy:id,username,nama_lengkap',
                'masterKempu:id,id_kempu,rfid,no_spb,status',
                'masterKempu.main',
                'masterKempu.latestCycleFilling',
            ]);

        // Klasifikasi QC
        $qcCategory = $request->input('qc_category', 'all');
        if ($qcCategory === 'qc-pm') {
            $query->where(function ($q) {
                $q->where('stage', 'QC_PM')
                    ->orWhere(function ($sub) {
                        $sub->where('stage', 'QC_FORCE')
                            ->where('action', 'like', '%QC PM%');
                    });
            });
        } elseif ($qcCategory === 'qc-proses') {
            $query->where(function ($q) {
                $q->where('stage', 'QC_PROSES')
                    ->orWhere(function ($sub) {
                        $sub->where('stage', 'QC_FORCE')
                            ->where('action', 'not like', '%QC PM%');
                    });
            });
        } elseif ($qcCategory === 'qc-force') {
            $query->where('stage', 'QC_FORCE');
        }

        // Filter Hasil Keputusan
        if ($request->filled('action_result') && $request->action_result !== 'all') {
            $query->where('action_result', $request->action_result);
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
                            ->orWhere('no_spb', 'like', "%{$s}%")
                            ->orWhereHas('latestCycleFilling', function ($fq) use ($s) {
                                $fq->where('no_po', 'like', "%{$s}%");
                            });
                    })
                    ->orWhereHas('createdBy', function ($uq) use ($s) {
                        $uq->where('username', 'like', "%{$s}%")
                            ->orWhere('nama_lengkap', 'like', "%{$s}%");
                    });
            });
        }

        // Filter Foto Filling
        if ($request->filled('has_photo') && $request->has_photo !== 'all') {
            if ($request->has_photo === 'yes') {
                $query->where(function ($q) {
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_1')) IS NOT NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_2')) IS NOT NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_3')) IS NOT NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_4')) IS NOT NULL")
                        ->orWhereHas('masterKempu.latestCycleFilling', function ($fq) {
                            $fq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        })
                        ->orWhereHas('masterKempu.main', function ($mq) {
                            $mq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        });
                });
            } elseif ($request->has_photo === 'no') {
                $query->where(function ($q) {
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos')) IS NULL")
                        ->whereDoesntHave('masterKempu.latestCycleFilling', function ($fq) {
                            $fq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        })
                        ->whereDoesntHave('masterKempu.main', function ($mq) {
                            $mq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        });
                });
            }
        }

        $summaryBase = clone $query;
        $summary = [
            'total_filtered'  => (clone $summaryBase)->count(),
            'ok_count'        => (clone $summaryBase)->whereIn('kempu_tracking_history.action_result', ['OK', 'RELEASE'])->count(),
            'hold_count'      => (clone $summaryBase)->where('kempu_tracking_history.action_result', 'HOLD')->count(),
            'reject_count'    => (clone $summaryBase)->whereIn('kempu_tracking_history.action_result', ['NOT_OK', 'REJECT', 'SCRAPPED'])->count(),
            'qc_pm_count'     => (clone $summaryBase)->where('kempu_tracking_history.stage', 'QC_PM')->count(),
            'qc_proses_count' => (clone $summaryBase)->where('kempu_tracking_history.stage', 'QC_PROSES')->count(),
            'force_count'     => (clone $summaryBase)->where(function ($q) {
                $q->where('kempu_tracking_history.stage', 'QC_FORCE')
                    ->orWhere('kempu_tracking_history.action', 'like', '%[FORCE SCAN]%');
            })->count(),
            'unique_kempu'    => (clone $summaryBase)->distinct('kempu_tracking_history.id_kempu')->count('kempu_tracking_history.id_kempu'),
            'po_summary'      => MasterKempuModel::buildHistoryPoSummary($summaryBase),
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
     * API: Export CSV untuk Report QC Kempu
     */
    public function exportReportApi(Request $request)
    {
        $query = KempuTrackingHistoryModel::whereIn('stage', ['QC_PM', 'QC_PROSES', 'QC_FORCE'])
            ->with([
                'createdBy:id,username,nama_lengkap',
                'masterKempu:id,id_kempu,rfid,no_spb,status',
            ]);

        $qcCategory = $request->input('qc_category', 'all');
        if ($qcCategory === 'qc-pm') {
            $query->where(function ($q) {
                $q->where('stage', 'QC_PM')
                    ->orWhere(function ($sub) {
                        $sub->where('stage', 'QC_FORCE')
                            ->where('action', 'like', '%QC PM%');
                    });
            });
        } elseif ($qcCategory === 'qc-proses') {
            $query->where(function ($q) {
                $q->where('stage', 'QC_PROSES')
                    ->orWhere(function ($sub) {
                        $sub->where('stage', 'QC_FORCE')
                            ->where('action', 'not like', '%QC PM%');
                    });
            });
        } elseif ($qcCategory === 'qc-force') {
            $query->where('stage', 'QC_FORCE');
        }

        if ($request->filled('action_result') && $request->action_result !== 'all') {
            $query->where('action_result', $request->action_result);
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
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.operator_name')) LIKE ?", ["%{$s}%"])
                    ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.no_po')) LIKE ?", ["%{$s}%"])
                    ->orWhereHas('masterKempu', function ($mq) use ($s) {
                        $mq->where('rfid', 'like', "%{$s}%")
                            ->orWhere('no_spb', 'like', "%{$s}%")
                            ->orWhereHas('latestCycleFilling', function ($fq) use ($s) {
                                $fq->where('no_po', 'like', "%{$s}%");
                            });
                    })
                    ->orWhereHas('createdBy', function ($uq) use ($s) {
                        $uq->where('username', 'like', "%{$s}%")
                            ->orWhere('nama_lengkap', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('has_photo') && $request->has_photo !== 'all') {
            if ($request->has_photo === 'yes') {
                $query->where(function ($q) {
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_1')) IS NOT NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_2')) IS NOT NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_3')) IS NOT NULL")
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos.foto_4')) IS NOT NULL")
                        ->orWhereHas('masterKempu.latestCycleFilling', function ($fq) {
                            $fq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        });
                });
            } elseif ($request->has_photo === 'no') {
                $query->where(function ($q) {
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.photos')) IS NULL")
                        ->whereDoesntHave('masterKempu.latestCycleFilling', function ($fq) {
                            $fq->whereNotNull('foto_1')
                                ->orWhereNotNull('foto_2')
                                ->orWhereNotNull('foto_3')
                                ->orWhereNotNull('foto_4');
                        });
                });
            }
        }

        $records = $query->latest('id')->get();
        $filename = 'Report_Scan_QC_Kempu_' . now()->format('Ymd_His') . '.csv';

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'No',
                'Tanggal & Waktu',
                'ID Kempu',
                'RFID',
                'No SPB',
                'Klasifikasi QC',
                'Aksi Pemeriksaan',
                'Hasil Keputusan',
                'Dari Lokasi',
                'Ke Lokasi',
                'Siklus Reused',
                'Kondisi',
                'Catatan',
                'Petugas QC',
            ]);

            $no = 1;
            foreach ($records as $row) {
                $stageName = 'QC PM';
                if ($row->stage === 'QC_PROSES') {
                    $stageName = 'QC Proses';
                } elseif ($row->stage === 'QC_FORCE') {
                    $stageName = 'Force Scan (Override)';
                }

                $actor = $row->operator_display_name ?? ($row->createdBy->nama_lengkap ?? $row->createdBy->username ?? ($row->metadata['operator_name'] ?? 'System'));

                fputcsv($file, [
                    $no++,
                    $row->created_at ? $row->created_at->format('d/m/Y H:i:s') : '-',
                    $row->id_kempu,
                    $row->masterKempu->rfid ?? '-',
                    $row->masterKempu->no_spb ?? '-',
                    $stageName,
                    $row->action,
                    $row->action_result ?? 'OK',
                    $row->from_location ?? '-',
                    $row->to_location ?? '-',
                    ($row->reused_count ?? 0) . ' / 21x',
                    $row->condition ?? 'OK',
                    $row->notes ?? '-',
                    $actor,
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
