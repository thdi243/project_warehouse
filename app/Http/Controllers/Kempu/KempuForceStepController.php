<?php

namespace App\Http\Controllers\Kempu;

use App\Http\Controllers\Controller;
use App\Models\Kempu\KempuTrackingHistoryModel;
use App\Models\Kempu\MasterKempuModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KempuForceStepController extends Controller
{
    /**
     * Cek apakah user yang login adalah Admin / Super Admin.
     */
    public static function isAdminUser($user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        return $user->hasRole('super-admin')
            || $user->hasRole('admin')
            || $user->hasPermission('super-admin')
            || (bool) ($user->is_admin ?? false);
    }

    /**
     * Pastikan request berasal dari Admin.
     */
    private function authorizeAdmin(Request $request): void
    {
        if (!self::isAdminUser()) {
            if ($request->expectsJson() || $request->ajax()) {
                abort(response()->json([
                    'status'  => false,
                    'message' => 'Akses ditolak. Menu Force Step Kempu hanya untuk Admin.',
                ], 403));
            }
            abort(403, 'Akses ditolak. Menu Force Step Kempu hanya untuk Admin.');
        }
    }

    /**
     * Katalog lengkap seluruh step flow Kempu di semua area + opsi KEEP_CURRENT (khusus koreksi reused).
     */
    public static function getFlowSteps(): array
    {
        return [
            'KEEP_CURRENT' => [
                'code'        => 'KEEP_CURRENT',
                'group'       => 'KHUSUS',
                'label'       => 'Pertahankan Status & Lokasi Saat Ini (Hanya Koreksi Reused / Catatan)',
                'location'    => null,
                'result'      => 'OK',
                'condition'   => null,
                'stage'       => 'ADMIN_FORCE',
                'description' => 'Tidak mengubah status & lokasi saat ini, hanya memperbarui nilai reused / No. PO / catatan.',
            ],

            // 1. WPM
            MasterKempuModel::STATUS_GR_COMPLETED => [
                'code'        => MasterKempuModel::STATUS_GR_COMPLETED,
                'group'       => 'WPM (Packaging Material)',
                'label'       => 'GR Completed (Diterima WPM)',
                'location'    => MasterKempuModel::LOC_WPM,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'WPM',
                'description' => 'Kempu berada di WPM selesai Good Receipt.',
            ],
            MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD => [
                'code'        => MasterKempuModel::STATUS_WPM_TRANSFER_OUT_PROD,
                'group'       => 'WPM (Packaging Material)',
                'label'       => 'Transfer Out To Produksi (In Transit -> PRD)',
                'location'    => MasterKempuModel::LOC_IN_TRANSIT,
                'result'      => 'TRANSFERRED',
                'condition'   => 'OK',
                'stage'       => 'WPM',
                'description' => 'Kempu keluar dari WPM menuju Produksi.',
            ],
            MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS => [
                'code'        => MasterKempuModel::STATUS_WPM_TRANSFER_IN_PAS,
                'group'       => 'WPM (Packaging Material)',
                'label'       => 'Transfer In From PAS (Diterima WPM)',
                'location'    => MasterKempuModel::LOC_WPM,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'WPM',
                'description' => 'Kempu kembali diterima oleh WPM dari PT PAS.',
            ],

            // 2. QC PM
            MasterKempuModel::STATUS_QC_PM_PENDING => [
                'code'        => MasterKempuModel::STATUS_QC_PM_PENDING,
                'group'       => 'QC PM',
                'label'       => 'QC PM Pending (Menunggu Cek QC PM)',
                'location'    => MasterKempuModel::LOC_QC_PM,
                'result'      => 'PENDING',
                'condition'   => 'OK',
                'stage'       => 'QC_PM',
                'description' => 'Menunggu pengecekan Incoming QC Packaging Material.',
            ],
            MasterKempuModel::STATUS_QC_PM_RELEASE => [
                'code'        => MasterKempuModel::STATUS_QC_PM_RELEASE,
                'group'       => 'QC PM',
                'label'       => 'QC PM Release (Siap Transfer ke Produksi)',
                'location'    => MasterKempuModel::LOC_WPM,
                'result'      => 'RELEASE',
                'condition'   => 'OK',
                'stage'       => 'QC_PM',
                'description' => 'Lolos QC PM, berada di WPM siap Transfer Out to Produksi.',
            ],
            MasterKempuModel::STATUS_QC_PM_HOLD => [
                'code'        => MasterKempuModel::STATUS_QC_PM_HOLD,
                'group'       => 'QC PM',
                'label'       => 'QC PM Hold',
                'location'    => MasterKempuModel::LOC_QC_PM,
                'result'      => 'HOLD',
                'condition'   => 'NOT_OK',
                'stage'       => 'QC_PM',
                'description' => 'Ditahan / evaluasi QC Packaging Material.',
            ],

            // 3. Produksi (PRD)
            MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM => [
                'code'        => MasterKempuModel::STATUS_PROD_TRANSFER_IN_WPM,
                'group'       => 'Produksi (PRD)',
                'label'       => 'Transfer In From WPM (Diterima Produksi)',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'PRODUKSI',
                'description' => 'Diterima area Produksi dari WPM.',
            ],
            MasterKempuModel::STATUS_PROD_CUCI_KEMPU => [
                'code'        => MasterKempuModel::STATUS_PROD_CUCI_KEMPU,
                'group'       => 'Produksi (PRD)',
                'label'       => 'Prod Cuci Kempu (Selesai Cuci)',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'PRODUKSI',
                'description' => 'Selesai Cuci Kempu di Produksi, siap Filling.',
            ],
            MasterKempuModel::STATUS_PROD_FILLING_KEMPU => [
                'code'        => MasterKempuModel::STATUS_PROD_FILLING_KEMPU,
                'group'       => 'Produksi (PRD)',
                'label'       => 'Prod Filling Kempu (Tanpa Foto)',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'PRODUKSI',
                'description' => 'Force step selesai Filling Kempu di Produksi tanpa perlu upload foto before/after.',
            ],
            MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG => [
                'code'        => MasterKempuModel::STATUS_PROD_TRANSFER_OUT_WFG,
                'group'       => 'Produksi (PRD)',
                'label'       => 'Transfer Out To WFG (In Transit -> WFG)',
                'location'    => MasterKempuModel::LOC_IN_TRANSIT,
                'result'      => 'TRANSFERRED',
                'condition'   => 'OK',
                'stage'       => 'PRODUKSI',
                'description' => 'Kempu terisi dikirim Produksi menuju WFG.',
            ],
            MasterKempuModel::STATUS_PROD_REPRO_KEMPU => [
                'code'        => MasterKempuModel::STATUS_PROD_REPRO_KEMPU,
                'group'       => 'Produksi (PRD)',
                'label'       => 'Prod Repro Kempu',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'PRODUKSI',
                'description' => 'Sedang proses Repro di Produksi.',
            ],
            MasterKempuModel::STATUS_PROD_TRANSFER_IN_WFG => [
                'code'        => MasterKempuModel::STATUS_PROD_TRANSFER_IN_WFG,
                'group'       => 'Produksi (PRD)',
                'label'       => 'Transfer In From WFG (Retur ke Produksi)',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'PRODUKSI',
                'description' => 'Kempu dikembalikan dari WFG ke Produksi.',
            ],

            // 4. QC Proses
            MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING => [
                'code'        => MasterKempuModel::STATUS_QC_PRE_CUCI_PENDING,
                'group'       => 'QC Proses',
                'label'       => 'QC Pre Cuci Pending (Menunggu Cek Pre-Cuci)',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'result'      => 'PENDING',
                'condition'   => 'OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Menunggu pemeriksaan QC Pre-Cuci.',
            ],
            MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE => [
                'code'        => MasterKempuModel::STATUS_QC_PRE_CUCI_RELEASE,
                'group'       => 'QC Proses',
                'label'       => 'QC Pre Cuci Release (Siap Cuci Kempu)',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'RELEASE',
                'condition'   => 'OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Lolos QC Pre-Cuci, siap Cuci Kempu di Produksi.',
            ],
            MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD => [
                'code'        => MasterKempuModel::STATUS_QC_PRE_CUCI_HOLD,
                'group'       => 'QC Proses',
                'label'       => 'QC Pre Cuci Hold',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'result'      => 'HOLD',
                'condition'   => 'NOT_OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Ditahan saat QC Pre-Cuci.',
            ],
            MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING => [
                'code'        => MasterKempuModel::STATUS_QC_AFTER_FILLING_PENDING,
                'group'       => 'QC Proses',
                'label'       => 'QC After Filling Pending',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'result'      => 'PENDING',
                'condition'   => 'OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Menunggu keputusan QC After Filling.',
            ],
            MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE => [
                'code'        => MasterKempuModel::STATUS_QC_AFTER_FILLING_RELEASE,
                'group'       => 'QC Proses',
                'label'       => 'QC After Filling Release (Siap Transfer Out WFG)',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'RELEASE',
                'condition'   => 'OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Lolos QC After Filling, siap Transfer Out to WFG.',
            ],
            MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD => [
                'code'        => MasterKempuModel::STATUS_QC_AFTER_FILLING_HOLD,
                'group'       => 'QC Proses',
                'label'       => 'QC After Filling Hold',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'result'      => 'HOLD',
                'condition'   => 'NOT_OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Ditahan saat QC After Filling.',
            ],
            MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO => [
                'code'        => MasterKempuModel::STATUS_QC_AFTER_FILLING_REPRO,
                'group'       => 'QC Proses',
                'label'       => 'QC After Filling Repro',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'REPRO',
                'condition'   => 'NOT_OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Dikembalikan ke Produksi untuk Repro.',
            ],
            MasterKempuModel::STATUS_QC_AFTER_FILLING_REJECT => [
                'code'        => MasterKempuModel::STATUS_QC_AFTER_FILLING_REJECT,
                'group'       => 'QC Proses',
                'label'       => 'QC After Filling Reject',
                'location'    => MasterKempuModel::LOC_QC_PROSES,
                'result'      => 'NOT_OK',
                'condition'   => 'NOT_OK',
                'stage'       => 'QC_PROSES',
                'description' => 'Ditolak saat QC After Filling.',
            ],

            // 5. WFG
            MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD => [
                'code'        => MasterKempuModel::STATUS_WFG_TRANSFER_IN_PROD,
                'group'       => 'WFG (Finished Goods)',
                'label'       => 'WFG Transfer In From Prod (Diterima WFG)',
                'location'    => MasterKempuModel::LOC_WFG,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'WFG',
                'description' => 'Kempu berisi diterima di Gudang WFG.',
            ],
            MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS => [
                'code'        => MasterKempuModel::STATUS_WFG_TRANSFER_OUT_PAS,
                'group'       => 'WFG (Finished Goods)',
                'label'       => 'WFG Transfer Out To PAS (In Transit -> PAS)',
                'location'    => MasterKempuModel::LOC_IN_TRANSIT,
                'result'      => 'TRANSFERRED',
                'condition'   => 'OK',
                'stage'       => 'WFG',
                'description' => 'Kempu keluar dari WFG menuju PT PAS.',
            ],
            MasterKempuModel::STATUS_WFG_REJECT_PROD => [
                'code'        => MasterKempuModel::STATUS_WFG_REJECT_PROD,
                'group'       => 'WFG (Finished Goods)',
                'label'       => 'WFG Reject From Prod',
                'location'    => MasterKempuModel::LOC_PRODUKSI,
                'result'      => 'NOT_OK',
                'condition'   => 'NOT_OK',
                'stage'       => 'WFG',
                'description' => 'Kempu ditolak WFG dan dikembalikan ke Produksi.',
            ],
            MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS => [
                'code'        => MasterKempuModel::STATUS_WFG_RETUR_FROM_PAS,
                'group'       => 'WFG (Finished Goods)',
                'label'       => 'WFG Retur From PAS',
                'location'    => MasterKempuModel::LOC_WFG,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'WFG',
                'description' => 'Kempu retur dari PT PAS di WFG.',
            ],

            // 6. Warehouse PT PAS
            MasterKempuModel::STATUS_PAS_TRANSFER_IN_BAS => [
                'code'        => MasterKempuModel::STATUS_PAS_TRANSFER_IN_BAS,
                'group'       => 'Warehouse PT PAS',
                'label'       => 'PAS Transfer In From BAS (Diterima PT PAS)',
                'location'    => MasterKempuModel::LOC_PAS,
                'result'      => 'OK',
                'condition'   => 'OK',
                'stage'       => 'PAS',
                'description' => 'Kempu diterima oleh Warehouse PT PAS.',
            ],
            MasterKempuModel::STATUS_PAS_TRANSFER_OUT_BAS => [
                'code'        => MasterKempuModel::STATUS_PAS_TRANSFER_OUT_BAS,
                'group'       => 'Warehouse PT PAS',
                'label'       => 'PAS Transfer Out To BAS (In Transit -> WPM)',
                'location'    => MasterKempuModel::LOC_IN_TRANSIT,
                'result'      => 'TRANSFERRED',
                'condition'   => 'OK',
                'stage'       => 'PAS',
                'description' => 'Kempu kosong dikirim balik dari PT PAS menuju WPM PT BAS.',
            ],

            // 7. Engineering & Scrap
            MasterKempuModel::STATUS_ENG_REPAIR => [
                'code'        => MasterKempuModel::STATUS_ENG_REPAIR,
                'group'       => 'Engineering & Scrap',
                'label'       => 'ENG Repair (Workshop Engineering)',
                'location'    => MasterKempuModel::LOC_ENG,
                'result'      => 'REPAIR',
                'condition'   => 'NOT_OK',
                'stage'       => 'ENG',
                'description' => 'Sedang dalam perbaikan di Workshop Engineering.',
            ],
            MasterKempuModel::STATUS_ENG_SCRAP_PROD => [
                'code'        => MasterKempuModel::STATUS_ENG_SCRAP_PROD,
                'group'       => 'Engineering & Scrap',
                'label'       => 'ENG Scrap Produksi (NTI)',
                'location'    => MasterKempuModel::LOC_ENG,
                'result'      => 'NOT_OK',
                'condition'   => 'NOT_OK',
                'stage'       => 'ENG',
                'description' => 'Kempu NTI / Scrap Produksi di Engineering.',
            ],
            MasterKempuModel::STATUS_SCRAPPED => [
                'code'        => MasterKempuModel::STATUS_SCRAPPED,
                'group'       => 'Engineering & Scrap',
                'label'       => 'Scrapped (Afkir Permanen)',
                'location'    => MasterKempuModel::LOC_SCRAP,
                'result'      => 'SCRAPPED',
                'condition'   => 'NOT_OK',
                'stage'       => 'ADMIN_FORCE',
                'description' => 'Kempu dinonaktifkan / afkir permanen.',
            ],
        ];
    }

    /**
     * Hitung nilai reused baru yang ter-clamp ke rentang 0..maxReused (default 21).
     */
    public static function computeCorrectedReused(int $currentReused, string $mode, $value = null, int $maxReused = 21): int
    {
        $maxReused = max(1, $maxReused);
        $next = match ($mode) {
            'set' => (int) ($value ?? $currentReused),
            'inc' => $currentReused + max(0, (int) ($value ?: 1)),
            'dec' => $currentReused - max(0, (int) ($value ?: 1)),
            default => $currentReused,
        };

        return max(0, min($maxReused, $next));
    }

    /**
     * Halaman utama Admin Force Step All Flow & Koreksi Reused.
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $steps = self::getFlowSteps();
        $groupedSteps = [];
        foreach ($steps as $code => $step) {
            $groupedSteps[$step['group']][$code] = $step;
        }

        return view('kempu.admin_force.index', compact('steps', 'groupedSteps'));
    }

    /**
     * Lookup status & reused terkini suatu Kempu berdasarkan ID Kempu atau RFID.
     */
    public function lookup(Request $request)
    {
        $this->authorizeAdmin($request);

        $request->validate([
            'code' => 'required|string|max:120',
        ]);

        $code = strtoupper(trim((string) $request->input('code')));

        $kempu = MasterKempuModel::withTrashed()
            ->with('main')
            ->where('id_kempu', $code)
            ->orWhere('rfid', $code)
            ->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu dengan ID / RFID '{$code}' tidak ditemukan di Master Kempu.",
            ], 404);
        }

        $main = $kempu->main;
        $currentStatus = $main?->current_status ?? MasterKempuModel::STATUS_QC_PM_PENDING;
        $currentLocation = $main?->current_location ?? MasterKempuModel::LOC_WPM;

        return response()->json([
            'status' => true,
            'data'   => [
                'id'               => $kempu->id,
                'id_kempu'         => $kempu->id_kempu,
                'rfid'             => $kempu->rfid ?: '-',
                'master_status'    => $kempu->status,
                'is_trashed'       => $kempu->trashed(),
                'current_location' => $currentLocation,
                'current_status'   => $currentStatus,
                'status_label'     => MasterKempuModel::formatStatusLabel($currentStatus),
                'reused_count'     => (int) ($main?->reused_count ?? 0),
                'max_reused'       => (int) ($main?->max_reused ?? 21),
                'condition'        => $main?->condition ?? 'OK',
                'no_po'            => $main?->no_po ?? '',
                'last_scanned_at'  => $main?->last_scanned_at ? $main->last_scanned_at->format('d/m/Y H:i:s') : '-',
                'last_action'      => $main?->last_action ?? '-',
            ],
        ]);
    }

    /**
     * Eksekusi Force Step (bisa 1 item langsung atau daftar banyak item hasil add satu-satu).
     */
    public function execute(Request $request)
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'items'                => 'required|array|min:1',
            'items.*.id_kempu'     => 'required|string|max:120',
            'items.*.target_step'  => 'required|string|max:80',
            'items.*.reused_mode'  => 'nullable|in:keep,set,inc,dec',
            'items.*.reused_value' => 'nullable|integer|min:0|max:21',
            'items.*.no_po'        => 'nullable|string|max:100',
            'items.*.notes'        => 'nullable|string|max:500',
        ]);

        $steps = self::getFlowSteps();
        $items = $validated['items'];

        // Validasi semua target_step & keberadaan Kempu terlebih dahulu
        $errors = [];
        $codes = [];
        foreach ($items as $idx => $item) {
            $rowNum = $idx + 1;
            $code = strtoupper(trim((string) $item['id_kempu']));
            $targetStep = strtoupper(trim((string) $item['target_step']));
            if (!isset($steps[$targetStep])) {
                $errors[] = "Baris {$rowNum} ({$code}): Target step '{$targetStep}' tidak valid.";
            }
            $codes[] = $code;
        }

        $kempuMap = MasterKempuModel::withTrashed()
            ->with('main')
            ->where(function ($q) use ($codes) {
                $q->whereIn('id_kempu', $codes)
                    ->orWhereIn('rfid', $codes);
            })
            ->get();

        $lookupByCode = [];
        foreach ($kempuMap as $k) {
            $lookupByCode[strtoupper(trim($k->id_kempu))] = $k;
            if (!empty($k->rfid)) {
                $lookupByCode[strtoupper(trim($k->rfid))] = $k;
            }
        }

        foreach ($items as $idx => $item) {
            $rowNum = $idx + 1;
            $code = strtoupper(trim((string) $item['id_kempu']));
            if (!isset($lookupByCode[$code])) {
                $errors[] = "Baris {$rowNum}: ID Kempu / RFID '{$code}' tidak ditemukan di Master Kempu.";
            }
        }

        if (!empty($errors)) {
            return response()->json([
                'status'  => false,
                'message' => 'Terdapat data yang tidak valid. Silakan periksa kembali.',
                'errors'  => $errors,
            ], 422);
        }

        $results = [];
        $userId = Auth::id();
        $userName = Auth::user()->nama_lengkap ?? Auth::user()->username ?? 'Admin';

        DB::transaction(function () use ($items, $lookupByCode, $userId, $userName, &$results) {
            foreach ($items as $item) {
                $code = strtoupper(trim((string) $item['id_kempu']));
                $kempu = $lookupByCode[$code];
                $results[] = $this->applyForceStep($kempu, $item, 'manual_single', $userId, $userName);
            }
        });

        $count = count($results);
        return response()->json([
            'status'        => true,
            'message'       => "Berhasil menjalankan Force Step untuk {$count} kempu.",
            'success_count' => $count,
            'results'       => $results,
        ]);
    }

    /**
     * Download Template Excel (.xlsx) untuk Upload Force Step & Koreksi Reused (2 Sheet).
     */
    public function downloadTemplate(Request $request)
    {
        $this->authorizeAdmin($request);

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Template Input
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Force_Step_Kempu');

        $headers = [
            'A1' => 'ID Kempu',
            'B1' => 'Target Step / Status',
            'C1' => 'Koreksi Reused (0-21, Opsional)',
            'D1' => 'No. PO (Opsional)',
            'E1' => 'Catatan (Opsional)',
        ];
        foreach ($headers as $cell => $text) {
            $sheet1->setCellValue($cell, $text);
        }

        $sheet1->getStyle('A1:E1')->getFont()->setBold(true)->setColor(new Color('FFFFFF'));
        $sheet1->getStyle('A1:E1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF405189');
        $sheet1->getStyle('A1:E1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet1->getRowDimension(1)->setRowHeight(24);

        $examples = [
            ['10001', 'PROD_FILLING_KEMPU', 5, 'PO-450001234', 'Force step filling tanpa foto & koreksi reused ke 5'],
            ['10002', 'WFG_TRANSFER_IN_FROM_PROD', '', '', 'Force terima di WFG'],
            ['10003', 'KEEP_CURRENT', 3, '', 'Hanya koreksi reused tanpa ubah status'],
        ];

        $rowNum = 2;
        foreach ($examples as $ex) {
            $sheet1->setCellValueExplicit('A' . $rowNum, (string) $ex[0], DataType::TYPE_STRING);
            $sheet1->setCellValue('B' . $rowNum, $ex[1]);
            $sheet1->setCellValue('C' . $rowNum, $ex[2]);
            $sheet1->setCellValueExplicit('D' . $rowNum, (string) $ex[3], DataType::TYPE_STRING);
            $sheet1->setCellValue('E' . $rowNum, $ex[4]);
            $rowNum++;
        }

        foreach (range('A', 'E') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Referensi Daftar Kode Step Valid
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Daftar_Kode_Step');

        $refHeaders = [
            'A1' => 'Kode Step / Status',
            'B1' => 'Area / Grup',
            'C1' => 'Nama Step',
            'D1' => 'Lokasi Tujuan',
            'E1' => 'Keterangan',
        ];
        foreach ($refHeaders as $cell => $text) {
            $sheet2->setCellValue($cell, $text);
        }
        $sheet2->getStyle('A1:E1')->getFont()->setBold(true)->setColor(new Color('FFFFFF'));
        $sheet2->getStyle('A1:E1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0AB39C');
        $sheet2->getRowDimension(1)->setRowHeight(22);

        $refRow = 2;
        foreach (self::getFlowSteps() as $step) {
            $sheet2->setCellValue('A' . $refRow, $step['code']);
            $sheet2->setCellValue('B' . $refRow, $step['group']);
            $sheet2->setCellValue('C' . $refRow, $step['label']);
            $sheet2->setCellValue('D' . $refRow, $step['location'] ?: '(Sesuai Lokasi Saat Ini)');
            $sheet2->setCellValue('E' . $refRow, $step['description']);
            $refRow++;
        }
        $sheet2->getStyle('A1:E' . ($refRow - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('CBD5E1'));
        foreach (range('A', 'E') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'Template_Force_Step_Kempu_' . now()->format('Ymd') . '.xlsx';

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
     * Upload Excel / CSV untuk Force Step All Flow + Koreksi Reused secara massal.
     */
    public function upload(Request $request)
    {
        $this->authorizeAdmin($request);

        $request->validate([
            'file'                 => 'required|mimes:xls,xlsx,csv|max:5120',
            'default_target_step'  => 'nullable|string|max:80',
            'default_reused_mode'  => 'nullable|in:keep,set,inc,dec',
            'default_reused_value' => 'nullable|integer|min:0|max:21',
            'default_notes'        => 'nullable|string|max:500',
        ], [
            'file.required' => 'File Excel / CSV wajib diunggah.',
            'file.mimes'    => 'Format file harus berupa Excel (.xls / .xlsx) atau CSV (.csv).',
            'file.max'      => 'Ukuran file maksimal 5MB.',
        ]);

        $steps = self::getFlowSteps();
        $defaultStep = strtoupper(trim((string) $request->input('default_target_step', '')));
        if ($defaultStep !== '' && !isset($steps[$defaultStep])) {
            return response()->json([
                'status'  => false,
                'message' => "Default Target Step '{$defaultStep}' tidak valid.",
            ], 422);
        }

        $defaultReusedMode = (string) ($request->input('default_reused_mode') ?: 'keep');
        $defaultReusedValue = $request->input('default_reused_value');
        $defaultNotes = trim((string) $request->input('default_notes', ''));

        try {
            $spreadsheet = IOFactory::load($request->file('file'));
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            // Hapus baris header
            unset($rows[0]);

            $errors = [];
            $seenIds = [];
            $cleanRows = [];

            foreach ($rows as $i => $row) {
                $line = $i + 1;
                $idKempuRaw = strtoupper(trim((string) ($row[0] ?? '')));
                $stepRaw    = strtoupper(trim((string) ($row[1] ?? '')));
                $reusedRaw  = trim((string) ($row[2] ?? ''));
                $noPoRaw    = trim((string) ($row[3] ?? ''));
                $notesRaw   = trim((string) ($row[4] ?? ''));

                if ($idKempuRaw === '' && $stepRaw === '' && $reusedRaw === '' && $noPoRaw === '' && $notesRaw === '') {
                    continue;
                }

                if ($idKempuRaw === '') {
                    $errors[] = "Baris {$line}: Kolom ID Kempu tidak boleh kosong.";
                    continue;
                }

                $resolvedStep = $stepRaw !== '' ? $stepRaw : $defaultStep;
                if ($resolvedStep === '') {
                    $errors[] = "Baris {$line} ({$idKempuRaw}): Kolom Target Step kosong dan Default Target Step belum dipilih.";
                    continue;
                }
                if (!isset($steps[$resolvedStep])) {
                    $errors[] = "Baris {$line} ({$idKempuRaw}): Kode Target Step '{$resolvedStep}' tidak valid. Lihat sheet Daftar_Kode_Step pada template.";
                    continue;
                }

                $rowReusedMode = $defaultReusedMode;
                $rowReusedVal = $defaultReusedValue;

                if ($reusedRaw !== '') {
                    if (!is_numeric($reusedRaw)) {
                        $errors[] = "Baris {$line} ({$idKempuRaw}): Nilai Reused '{$reusedRaw}' harus berupa angka bulat 0 - 21.";
                        continue;
                    }
                    $reusedInt = (int) $reusedRaw;
                    if ($reusedInt < 0 || $reusedInt > 21) {
                        $errors[] = "Baris {$line} ({$idKempuRaw}): Nilai Reused ({$reusedInt}x) harus antara 0 - 21.";
                        continue;
                    }
                    $rowReusedMode = 'set';
                    $rowReusedVal = $reusedInt;
                }

                if (in_array($idKempuRaw, $seenIds, true)) {
                    $errors[] = "Baris {$line}: ID Kempu '{$idKempuRaw}' terduplikasi di dalam file.";
                    continue;
                }
                $seenIds[] = $idKempuRaw;

                $cleanRows[] = [
                    'line'         => $line,
                    'id_kempu'     => $idKempuRaw,
                    'target_step'  => $resolvedStep,
                    'reused_mode'  => $rowReusedMode,
                    'reused_value' => $rowReusedVal,
                    'no_po'        => $noPoRaw,
                    'notes'        => $notesRaw !== '' ? $notesRaw : $defaultNotes,
                ];
            }

            if (empty($cleanRows) && empty($errors)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'File Excel / CSV kosong atau tidak memiliki data yang valid.',
                ], 422);
            }

            if (!empty($errors)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Ditemukan kesalahan pada file upload:',
                    'errors'  => $errors,
                ], 422);
            }

            $ids = array_column($cleanRows, 'id_kempu');
            $kempuList = MasterKempuModel::withTrashed()
                ->with('main')
                ->where(function ($q) use ($ids) {
                    $q->whereIn('id_kempu', $ids)
                        ->orWhereIn('rfid', $ids);
                })
                ->get();

            $lookupByCode = [];
            foreach ($kempuList as $k) {
                $lookupByCode[strtoupper(trim($k->id_kempu))] = $k;
                if (!empty($k->rfid)) {
                    $lookupByCode[strtoupper(trim($k->rfid))] = $k;
                }
            }

            foreach ($cleanRows as $item) {
                if (!isset($lookupByCode[$item['id_kempu']])) {
                    $errors[] = "Baris {$item['line']}: ID Kempu / RFID '{$item['id_kempu']}' tidak ditemukan di Master Kempu.";
                }
            }

            if (!empty($errors)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Beberapa ID Kempu tidak ditemukan di database:',
                    'errors'  => $errors,
                ], 422);
            }

            $results = [];
            $userId = Auth::id();
            $userName = Auth::user()->nama_lengkap ?? Auth::user()->username ?? 'Admin';

            DB::transaction(function () use ($cleanRows, $lookupByCode, $userId, $userName, &$results) {
                foreach ($cleanRows as $item) {
                    $kempu = $lookupByCode[$item['id_kempu']];
                    $results[] = $this->applyForceStep($kempu, $item, 'excel_upload', $userId, $userName);
                }
            });

            $count = count($results);
            return response()->json([
                'status'        => true,
                'message'       => "Upload & Force Step selesai untuk {$count} kempu.",
                'success_count' => $count,
                'results'       => $results,
            ]);
        } catch (\Throwable $e) {
            Log::error('[KempuForceStep] Gagal upload file Force Step: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal memproses file Excel / CSV: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ambil 30 riwayat Force Step Admin terbaru untuk ditampilkan di tabel audit trail.
     */
    public function recentLogs(Request $request)
    {
        $this->authorizeAdmin($request);

        $logs = KempuTrackingHistoryModel::with('createdBy:id,username,nama_lengkap')
            ->where('stage', 'ADMIN_FORCE')
            ->latest('id')
            ->take(30)
            ->get()
            ->map(function (KempuTrackingHistoryModel $h) {
                return [
                    'id'            => $h->id,
                    'time'          => $h->created_at ? $h->created_at->format('d/m/Y H:i:s') : '-',
                    'id_kempu'      => $h->id_kempu,
                    'action'        => $h->action,
                    'action_result' => $h->action_result ?: 'OK',
                    'from_location' => $h->from_location ?: '-',
                    'to_location'   => $h->to_location ?: '-',
                    'reused_count'  => (int) ($h->reused_count ?? 0),
                    'condition'     => $h->condition ?: 'OK',
                    'no_po'         => $h->no_po ?: '-',
                    'operator'      => $h->operator_display_name,
                    'notes'         => $h->notes ?: '-',
                    'mode'          => $h->metadata['mode'] ?? 'manual',
                    'new_status'    => $h->metadata['new_status'] ?? null,
                ];
            });

        return response()->json([
            'status' => true,
            'data'   => $logs,
        ]);
    }

    /**
     * Terapkan perubahan Force Step + Koreksi Reused ke master, main, dan tracking history.
     */
    private function applyForceStep(MasterKempuModel $kempu, array $payload, string $mode, ?int $userId, string $userName): array
    {
        $steps = self::getFlowSteps();
        $targetStep = strtoupper(trim((string) $payload['target_step']));
        $stepDef = $steps[$targetStep];

        $main = $kempu->main;
        $oldStatus = $main?->current_status ?? MasterKempuModel::STATUS_QC_PM_PENDING;
        $oldLocation = $main?->current_location ?? MasterKempuModel::LOC_WPM;
        $oldReused = (int) ($main?->reused_count ?? 0);
        $oldCondition = $main?->condition ?? 'OK';
        $maxReused = (int) ($main?->max_reused ?? 21);

        // Tangani restore / scrap pada master record
        if ($targetStep !== MasterKempuModel::STATUS_SCRAPPED && $kempu->trashed()) {
            $kempu->restore();
            $kempu->status = 'active';
            $kempu->saveQuietly();
            $kempu->refresh();
            $main = $kempu->main;
        } elseif ($targetStep !== MasterKempuModel::STATUS_SCRAPPED && in_array(strtolower((string) $kempu->status), ['scrap', 'damaged', 'nonaktif'], true)) {
            $kempu->status = 'active';
            $kempu->saveQuietly();
        } elseif ($targetStep === MasterKempuModel::STATUS_SCRAPPED) {
            $kempu->status = 'scrap';
            $kempu->saveQuietly();
        }

        $reusedMode = (string) ($payload['reused_mode'] ?? 'keep');
        $reusedVal = $payload['reused_value'] ?? null;
        $newReused = self::computeCorrectedReused($oldReused, $reusedMode, $reusedVal, $maxReused);

        $isKeepStatus = ($targetStep === 'KEEP_CURRENT');
        $newStatus = $isKeepStatus ? $oldStatus : $stepDef['code'];
        $newLocation = $isKeepStatus ? $oldLocation : ($stepDef['location'] ?? $oldLocation);
        $newCondition = $isKeepStatus ? $oldCondition : ($stepDef['condition'] ?? 'OK');

        $noPo = trim((string) ($payload['no_po'] ?? ''));
        $customNotes = trim((string) ($payload['notes'] ?? ''));
        $now = Carbon::now();

        $actionLabel = $isKeepStatus
            ? "[FORCE ADMIN] Koreksi Reused ({$oldReused}x -> {$newReused}x)"
            : "[FORCE ADMIN] " . MasterKempuModel::formatStatusLabel($stepDef['code']);
        $actionLabel = mb_substr($actionLabel, 0, 50);

        $mainUpdate = [
            'current_status'   => $newStatus,
            'current_location' => $newLocation,
            'reused_count'     => $newReused,
            'condition'        => $newCondition,
            'last_scanned_at'  => $now,
            'last_action'      => $actionLabel,
        ];

        if ($noPo !== '') {
            $mainUpdate['no_po'] = $noPo;
        }

        if (!$main) {
            $kempu->main()->create(array_merge([
                'id_kempu'   => $kempu->id_kempu,
                'max_reused' => $maxReused,
            ], $mainUpdate));
        } else {
            $main->update($mainUpdate);
        }

        // Refresh relasi main sebelum recordTracking agar reused_count & to_location terbaru ikut tercatat
        $kempu->load('main');

        $statusSummary = $isKeepStatus
            ? "Status tetap " . MasterKempuModel::formatStatusLabel($newStatus)
            : "Status diubah: " . MasterKempuModel::formatStatusLabel($oldStatus) . " -> " . MasterKempuModel::formatStatusLabel($newStatus);
        $reusedSummary = "Reused: {$oldReused}x -> {$newReused}x";
        $notesText = "Force Step Admin ({$userName}) | {$statusSummary} | {$reusedSummary}"
            . ($noPo !== '' ? " | PO: {$noPo}" : '')
            . ($customNotes !== '' ? " | Catatan: {$customNotes}" : '');

        $kempu->recordTracking(
            stage: 'ADMIN_FORCE',
            action: $actionLabel,
            actionResult: $stepDef['result'] ?? 'OK',
            fromLocation: $oldLocation,
            toLocation: $newLocation,
            condition: $newCondition,
            notes: $notesText,
            userId: $userId,
            metadata: [
                'is_admin_force' => true,
                'is_force_scan'  => true,
                'skip_photo'     => true,
                'mode'           => $mode,
                'target_step'    => $targetStep,
                'old_status'     => $oldStatus,
                'new_status'     => $newStatus,
                'old_location'   => $oldLocation,
                'new_location'   => $newLocation,
                'old_reused'     => $oldReused,
                'new_reused'     => $newReused,
                'no_po'          => $noPo !== '' ? $noPo : ($main?->no_po ?? null),
                'operator_name'  => $userName,
            ]
        );

        return [
            'id_kempu'         => $kempu->id_kempu,
            'old_status'       => $oldStatus,
            'old_status_label' => MasterKempuModel::formatStatusLabel($oldStatus),
            'new_status'       => $newStatus,
            'new_status_label' => MasterKempuModel::formatStatusLabel($newStatus),
            'old_location'     => $oldLocation,
            'new_location'     => $newLocation,
            'old_reused'       => $oldReused,
            'new_reused'       => $newReused,
            'condition'        => $newCondition,
        ];
    }
}
