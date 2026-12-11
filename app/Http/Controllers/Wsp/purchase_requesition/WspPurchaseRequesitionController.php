<?php

namespace App\Http\Controllers\Wsp\purchase_requesition;

use App\Http\Controllers\Controller;
use App\Jobs\SendPrApprovalEmail;
use App\Jobs\SendPrRejectedEmail;
use App\Models\NotificationsModel;
use App\Models\User;
use App\Services\FonnteService;
use App\Models\UserSignatureModel;
use App\Models\Wsp\BarangModel;
use App\Models\Wsp\purchase_requesition\WspPrWaLogModel;
use App\Models\Wsp\purchase_requesition\WspPurchaseRequesitionApprovalModel;
use App\Models\Wsp\purchase_requesition\WspPurchaseRequesitionItemApprovalModel;
use App\Models\Wsp\purchase_requesition\WspPurchaseRequesitionItemsModel;
use App\Models\Wsp\purchase_requesition\WspPurchaseRequesitionModel;
use App\Models\Wsp\purchase_requesition\WspStockReservations;
use App\Models\Wsp\stock_manage\StockOnHandWspModel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class WspPurchaseRequesitionController extends Controller
{
    public function index()
    {
        $signature = Auth::user()->signature;
        $departemen = WspPurchaseRequesitionModel::distinct()->pluck('department')->toArray();

        return view('wsp.purchase_requesition.index', compact('signature', 'departemen'));
    }

    public function approvalIndex()
    {
        $signature = Auth::user()->signature;
        return view('wsp.purchase_requesition.approval', compact('signature'));
    }

    public function history()
    {
        return view('wsp.purchase_requesition.history');
    }

    public function exportApprovalHistory(Request $request)
    {
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '512M');

        try {
            $query = WspPurchaseRequesitionModel::with(['user', 'approval' => function ($q) {
                $q->orderBy('level', 'asc');
            }]);

            if ($request->filled('start_date')) {
                $query->whereDate('pr_date', '>=', $request->start_date);
            }

            if ($request->filled('end_date')) {
                $query->whereDate('pr_date', '<=', $request->end_date);
            }

            if ($request->filled('departemen') && $request->departemen !== 'all') {
                $query->where('department', $request->departemen);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('requested_by', 'like', "%{$search}%")
                        ->orWhere('no_doc', 'like', "%{$search}%")
                        ->orWhere('pr_number', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('no_io', 'like', "%{$search}%")
                        ->orWhere('jenis', 'like', "%{$search}%")
                        ->orWhere('detail_jenis', 'like', "%{$search}%")
                        ->orWhereHas('items', function ($itemQuery) use ($search) {
                            $itemQuery->where('desc', 'like', "%{$search}%")
                                ->orWhere('keterangan', 'like', "%{$search}%")
                                ->orWhereHas('barang', function ($barangQuery) use ($search) {
                                    $barangQuery->where('mid_barang', 'like', "%{$search}%")
                                        ->orWhere('nama_barang', 'like', "%{$search}%");
                                });
                        });
                });
            }

            if ($request->filled('status') && $request->status !== 'all') {
                if ($request->status === 'rejected') {
                    $query->where('status', 'rejected');
                } elseif (in_array((string)$request->status, ['1', '2', '3', '4', '5'])) {
                    $level = (int)$request->status;
                    $query->where('status', '!=', 'rejected')
                        ->whereRaw("COALESCE((
                            SELECT MIN(level) FROM wsp_purchase_requesition_approval 
                            WHERE pr_id = wsp_purchase_requesition.id AND status = 'pending'
                        ), 5) = ?", [$level]);
                } else {
                    $query->where('status', $request->status);
                }
            }

            $prs = $query->orderBy('pr_date', 'desc')->orderBy('id', 'desc')->get();

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('History Approval PR');

            // Header title
            $sheet->setCellValue('A1', 'DATA HISTORY WAKTU APPROVAL PURCHASE REQUISITION');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
            $sheet->mergeCells('A1:L1');

            $periodeText = 'Semua Tanggal';
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $periodeText = Carbon::parse($request->start_date)->format('d/m/Y') . ' s/d ' . Carbon::parse($request->end_date)->format('d/m/Y');
            } elseif ($request->filled('start_date')) {
                $periodeText = 'Mulai ' . Carbon::parse($request->start_date)->format('d/m/Y');
            } elseif ($request->filled('end_date')) {
                $periodeText = 'Sampai ' . Carbon::parse($request->end_date)->format('d/m/Y');
            }

            $sheet->setCellValue('A2', 'Periode: ' . $periodeText . ' | Tanggal Export: ' . Carbon::now()->format('d/m/Y H:i:s'));
            $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);
            $sheet->mergeCells('A2:L2');

            $headers = [
                'A' => 'No',
                'B' => 'No Doc',
                'C' => 'Peminta',
                'D' => 'Dept',
                'E' => 'Jenis',
                'F' => 'Status PR',
                'G' => 'Level 1 (Peminta)',
                'H' => 'Level 2 (Supervisor)',
                'I' => 'Level 3 (Mgr Dept)',
                'J' => 'Level 4 (Mgr WH)',
                'K' => 'Level 5 (Admin WSP)',
                'L' => 'Total Waktu (Menit)',
            ];

            $headerRow = 4;
            foreach ($headers as $col => $title) {
                $sheet->setCellValue($col . $headerRow, $title);
                $sheet->getStyle($col . $headerRow)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
                $sheet->getStyle($col . $headerRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1F497D'); // Dark Navy
                $sheet->getStyle($col . $headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            }
            $sheet->getRowDimension($headerRow)->setRowHeight(28);

            $currentRow = $headerRow + 1;
            $no = 1;

            $level2Diffs = [];
            $level3Diffs = [];
            $level4Diffs = [];
            $level5Diffs = [];

            if ($prs->isEmpty()) {
                $sheet->setCellValue('A' . $currentRow, 'Tidak ada data Purchase Requisition pada periode ini');
                $sheet->mergeCells("A{$currentRow}:L{$currentRow}");
                $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$currentRow}")->getFont()->setItalic(true);
                $currentRow++;
            } else {
                foreach ($prs as $pr) {
                    $approvals = $pr->approval->keyBy('level');

                    $l1 = $approvals->get(1);
                    $l2 = $approvals->get(2);
                    $l3 = $approvals->get(3);
                    $l4 = $approvals->get(4);
                    $l5 = $approvals->get(5);

                    $l1Date = ($l1 && $l1->action_at) ? Carbon::parse($l1->action_at) : ($pr->created_at ? Carbon::parse($pr->created_at) : null);
                    $l2Date = ($l2 && $l2->action_at) ? Carbon::parse($l2->action_at) : null;
                    $l3Date = ($l3 && $l3->action_at) ? Carbon::parse($l3->action_at) : null;
                    $l4Date = ($l4 && $l4->action_at) ? Carbon::parse($l4->action_at) : null;
                    $l5Date = ($l5 && $l5->action_at) ? Carbon::parse($l5->action_at) : null;

                    $formatApproval = function ($approval, $date) {
                        if (!$approval) return '-';
                        if ($approval->status === 'approved' && $date) {
                            return $date->format('Y-m-d H:i:s');
                        }
                        if ($approval->status === 'rejected') {
                            return $date ? 'Rejected (' . $date->format('Y-m-d H:i:s') . ')' : 'Rejected';
                        }
                        if ($approval->status === 'pending') {
                            return 'Pending';
                        }
                        return ucfirst($approval->status ?? '-');
                    };

                    // Hitung durasi per tahapan (dalam menit)
                    if ($l1Date && $l2Date) {
                        $level2Diffs[] = max(0, $l1Date->diffInMinutes($l2Date));
                    }
                    if ($l2Date && $l3Date) {
                        $level3Diffs[] = max(0, $l2Date->diffInMinutes($l3Date));
                    }
                    if ($l3Date && $l4Date) {
                        $level4Diffs[] = max(0, $l3Date->diffInMinutes($l4Date));
                    }
                    if ($l4Date && $l5Date) {
                        $level5Diffs[] = max(0, $l4Date->diffInMinutes($l5Date));
                    }

                    $totalMinutes = null;
                    if ($l1Date && $l5Date && $l5 && $l5->status === 'approved') {
                        $totalMinutes = max(0, $l1Date->diffInMinutes($l5Date));
                    }

                    $sheet->setCellValue('A' . $currentRow, $no++);
                    $sheet->setCellValueExplicit('B' . $currentRow, $pr->no_doc ?: ($pr->pr_number ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    $sheet->setCellValue('C' . $currentRow, $pr->requested_by ?: ($pr->user ? $pr->user->nama_lengkap : '-'));
                    $sheet->setCellValue('D' . $currentRow, strtoupper(str_replace('_', ' ', $pr->department ?? '-')));
                    $sheet->setCellValue('E' . $currentRow, ucfirst($pr->jenis ?? '-'));
                    $sheet->setCellValue('F' . $currentRow, strtoupper($pr->status ?? '-'));
                    $sheet->setCellValue('G' . $currentRow, $formatApproval($l1, $l1Date));
                    $sheet->setCellValue('H' . $currentRow, $formatApproval($l2, $l2Date));
                    $sheet->setCellValue('I' . $currentRow, $formatApproval($l3, $l3Date));
                    $sheet->setCellValue('J' . $currentRow, $formatApproval($l4, $l4Date));
                    $sheet->setCellValue('K' . $currentRow, $formatApproval($l5, $l5Date));

                    if ($totalMinutes !== null) {
                        $sheet->setCellValue('L' . $currentRow, $totalMinutes);
                    } else {
                        $sheet->setCellValue('L' . $currentRow, '');
                    }

                    $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('E' . $currentRow . ':F' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('G' . $currentRow . ':K' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle('L' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    $currentRow++;
                }
            }

            $lastDataRow = $currentRow - 1;

            // Summary Rows: Total & Average
            $totalRow = $currentRow;
            $avgRow = $currentRow + 1;

            $sheet->setCellValue('A' . $totalRow, 'TOTAL WAKTU (MENIT)');
            $sheet->mergeCells("A{$totalRow}:F{$totalRow}");
            $sheet->getStyle("A{$totalRow}:F{$totalRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$totalRow}:F{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setCellValue('G' . $totalRow, '-');
            $sheet->setCellValue('H' . $totalRow, count($level2Diffs) > 0 ? array_sum($level2Diffs) : '-');
            $sheet->setCellValue('I' . $totalRow, count($level3Diffs) > 0 ? array_sum($level3Diffs) : '-');
            $sheet->setCellValue('J' . $totalRow, count($level4Diffs) > 0 ? array_sum($level4Diffs) : '-');
            $sheet->setCellValue('K' . $totalRow, count($level5Diffs) > 0 ? array_sum($level5Diffs) : '-');
            $sheet->setCellValue('L' . $totalRow, $prs->isNotEmpty() ? "=IFERROR(SUM(L5:L{$lastDataRow}), 0)" : 0);

            $sheet->setCellValue('A' . $avgRow, 'RATA-RATA / AVG WAKTU (MENIT)');
            $sheet->mergeCells("A{$avgRow}:F{$avgRow}");
            $sheet->getStyle("A{$avgRow}:F{$avgRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$avgRow}:F{$avgRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setCellValue('G' . $avgRow, '-');
            $sheet->setCellValue('H' . $avgRow, count($level2Diffs) > 0 ? round(array_sum($level2Diffs) / count($level2Diffs), 2) : '-');
            $sheet->setCellValue('I' . $avgRow, count($level3Diffs) > 0 ? round(array_sum($level3Diffs) / count($level3Diffs), 2) : '-');
            $sheet->setCellValue('J' . $avgRow, count($level4Diffs) > 0 ? round(array_sum($level4Diffs) / count($level4Diffs), 2) : '-');
            $sheet->setCellValue('K' . $avgRow, count($level5Diffs) > 0 ? round(array_sum($level5Diffs) / count($level5Diffs), 2) : '-');
            $sheet->setCellValue('L' . $avgRow, $prs->isNotEmpty() ? "=IFERROR(ROUND(AVERAGE(L5:L{$lastDataRow}), 2), 0)" : 0);

            // Styles for summary rows
            foreach ([$totalRow, $avgRow] as $sRow) {
                $sheet->getStyle("A{$sRow}:L{$sRow}")->getFont()->setBold(true);
                $sheet->getStyle("A{$sRow}:L{$sRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF2F4F7');
                $sheet->getStyle("G{$sRow}:L{$sRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("L{$sRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }

            // Auto size columns B to L, set fixed compact width for column A (No)
            $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(7);
            foreach (range('B', 'L') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Apply borders
            $styleBorder = [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['argb' => 'FFD0D5DD'],
                    ],
                ],
            ];
            $sheet->getStyle("A{$headerRow}:L{$avgRow}")->applyFromArray($styleBorder);

            $filename = 'History_Approval_PR_' . date('Ymd_His') . '.xlsx';

            return response()->streamDownload(function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengekspor data history approval: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pr_date'       => 'required|date',
            'hal'           => 'nullable|string|max:255',
            'no_doc'        => 'nullable|string|max:100',
            'requested_by'  => 'required|string|max:255',
            'department'    => 'required|string|max:255',
            'jenis'         => 'required|string|max:255',
            'detail_jenis'  => 'nullable|string|max:255',
            'no_io'         => 'nullable|string|max:255',
            'ttd'           => 'nullable|string',

            'items'                 => 'required|array|min:1',
            'items.*.mid'           => 'nullable|string',
            'items.*.qty'           => 'required|numeric|min:1',
            'items.*.keterangan'    => 'nullable|string|max:255',
            'items.*.desc'          => 'nullable|string|max:500',
        ], [
            'pr_date.required'      => 'Tanggal PR wajib diisi.',
            'pr_date.date'          => 'Format tanggal PR tidak valid.',
            'requested_by.required' => 'Nama pengaju (User) wajib diisi.',
            'department.required'   => 'Departemen wajib diisi.',
            'jenis.required'        => 'Jenis PR wajib diisi.',
            'ttd.required'          => 'Tanda tangan wajib diisi.',
            'items.required'        => 'Daftar barang/jasa tidak boleh kosong.',
            'items.array'           => 'Format daftar barang/jasa tidak valid.',
            'items.min'             => 'Minimal harus menambahkan 1 barang/jasa.',
            'items.*.qty.required'  => 'Jumlah (Qty) barang/jasa wajib diisi.',
            'items.*.qty.numeric'   => 'Jumlah (Qty) barang/jasa harus berupa angka.',
            'items.*.qty.min'       => 'Jumlah (Qty) barang/jasa minimal 1.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            DB::beginTransaction();

            $sessionId = $request->session_id;
            $reservations = collect();

            if ($request->jenis !== 'Jasa') {
                $reservations = WspStockReservations::where('session_id', $sessionId)
                    ->where('status', 'booked')
                    ->where('expired_at', '>', now())
                    ->lockForUpdate()
                    ->get();

                if ($reservations->isEmpty()) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => false,
                        'message' => 'Booking telah expired atau tidak valid. Silakan booking ulang.'
                    ], 422);
                }

                // 2. Validasi qty masih sesuai dengan yang direserve
                foreach ($request->items as $index => $item) {
                    $reservation = $reservations->firstWhere('id', $item['reservation_id']);

                    if (!$reservation) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => false,
                            'message' => "Reservasi untuk MID {$item['mid']} tidak ditemukan"
                        ], 422);
                    }

                    if ($reservation->qty != $item['qty']) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => false,
                            'message' => "Qty tidak sesuai dengan booking untuk MID {$item['mid']}"
                        ], 422);
                    }

                    if ($reservation->mid_barang != $item['mid']) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => false,
                            'message' => "MID tidak sesuai dengan booking"
                        ], 422);
                    }
                }
            }

            // $noDoc = 
            // $prNumber = '50000' . random_int(10000, 99999);

            $no = WspPurchaseRequesitionModel::count() + 1;
            $formattedNo = sprintf('%03d', $no);

            // Ambil department code
            $rawDept = strtolower(trim($request->department));
            $deptMap = [
                'engineering'     => 'ENG',
                'ite'             => 'ENG',
                'warehouse'       => 'WRH',
                'produksi'        => 'PRD',
                'quality_control' => 'QC',
                'qc'              => 'QC',
                'expedisi'        => 'EXP',
                'timbangan'       => 'EXP',
                'hrga'            => 'HRGA',
            ];
            $deptCode = $deptMap[$rawDept] ?? strtoupper(substr($rawDept, 0, 3));

            // Ambil bulan romawi dan tahun
            $romanMonths = [
                1 => 'I',
                2 => 'II',
                3 => 'III',
                4 => 'IV',
                5 => 'V',
                6 => 'VI',
                7 => 'VII',
                8 => 'VIII',
                9 => 'IX',
                10 => 'X',
                11 => 'XI',
                12 => 'XII'
            ];
            $bulanRomawi = $romanMonths[(int)date('m')] ?? 'I';
            $tahun = date('Y');

            // Format no_doc (contoh: 001/ENG/VII/2026)
            $noDoc = $formattedNo . '/' . $deptCode . '/' . $bulanRomawi . '/' . $tahun;

            $pr = WspPurchaseRequesitionModel::create([
                'pr_number'     => null,
                'pr_date'       => $request->pr_date,
                'hal'           => $request->hal,
                'no_doc'        => $noDoc,
                'requested_by'  => $request->requested_by,
                'department'    => strtolower(trim($request->department)),
                'jenis'         => $request->jenis,
                'detail_jenis'  => $request->detail_jenis,
                'no_io'         => $request->no_io,
                'status'        => 'pending',
                'user_id'       => Auth::id() ?? 1,
            ]);

            // 5. Create PR Items & Confirm Reservations
            $createdItems = [];

            foreach ($request->items as $item) {
                $barang = null;
                $reservation = null;

                if ($request->jenis !== 'Jasa') {
                    $barang = BarangModel::where('mid_barang', $item['mid'])->first();

                    if (!$barang) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => false,
                            'message' => "MID {$item['mid']} tidak ditemukan"
                        ], 422);
                    }

                    $reservation = WspStockReservations::find($item['reservation_id']);

                    $stock = StockOnHandWspModel::where('barang_id', $barang->id)
                        ->orderBy('last_update', 'desc')
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        DB::rollBack();
                        return response()->json([
                            'status'  => false,
                            'message' => "Stock tidak ditemukan untuk MID {$item['mid']}"
                        ], 422);
                    }
                }

                $prItem = $pr->items()->create([
                    'pr_id'        => $pr->id,
                    'barang_id'    => $barang ? $barang->id : null,
                    'jenis'        => $item['jenis'] ?? 'pr',
                    'qty'          => $item['qty'],
                    'alasan'       => isset($item['alasan']) && !empty($item['alasan']) ? strtoupper(trim($item['alasan'])) : null,
                    'keterangan'   => isset($item['keterangan']) && !empty($item['keterangan']) ? strtoupper(trim($item['keterangan'])) : null,
                    'desc'         => isset($item['desc']) && !empty($item['desc']) ? strtoupper(trim($item['desc'])) : null,
                ]);

                $createdItems[] = $prItem;

                if ($reservation) {
                    $reservation->update([
                        'pr_id' => $pr->id,
                        'status' => 'confirmed',
                        'confirmed_at' => now(),
                    ]);
                }
            }

            // Confirm any remaining reservation items (jenis = blocked) in this session
            WspStockReservations::where('session_id', $sessionId)
                ->where('status', 'booked')
                ->update([
                    'pr_id' => $pr->id,
                    'status' => 'confirmed',
                    'confirmed_at' => now(),
                ]);

            $approvals = $this->createApprovalFlow($pr, $request->ttd);

            // Item Approval
            $filteredApprovals = collect($approvals)->whereIn('role', [
                'Manager User',
                'Manager Warehouse'
            ]);

            $bulkInsert = [];

            foreach ($createdItems as $item) {

                foreach ($filteredApprovals as $approval) {

                    $bulkInsert[] = [
                        'pr_item_id'  => $item->id,
                        'approval_id' => $approval->id,
                        'status'      => 'pending',
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ];
                }
            }

            WspPurchaseRequesitionItemApprovalModel::insert($bulkInsert);

            // Notification: Send only to level 2 initially
            $firstPending = $pr->approval()
                ->where('status', 'pending')
                ->where('level', 2)
                ->first();

            if ($firstPending) {
                $this->sendNotification($pr, $firstPending);
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Purchase Requisition berhasil dibuat.',
                'no_doc'  => $noDoc,
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'status'      => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $data = WspPurchaseRequesitionModel::with([
            'user:id,nama_lengkap',
            'items.barang'
        ])->find($id);

        if (!$data) {
            return response()->json([
                'message' => 'Data tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'message' => 'Data berhasil diambil',
            'data' => $data
        ]);
    }

    public function getDataPR(Request $request)
    {
        $query = WspPurchaseRequesitionModel::with(
            'user',
            'items:id,pr_id,barang_id,jenis,qty,alasan,keterangan,desc,status,pr_number',
            'items.barang:id,mid_barang,nama_barang,uom',
            'items.approval.approval',
            'approval.approver',
            'items.barang.activeStockLocation.rak:id,plant,s_loc,detail_loc'
        );

        if ($request->filled('start_date')) {
            $query->whereDate('pr_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('pr_date', '<=', $request->end_date);
        }

        if ($request->filled('departemen') && $request->departemen !== 'all') {
            $query->where('department', $request->departemen);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('requested_by', 'like', "%{$search}%")
                    ->orWhere('no_doc', 'like', "%{$search}%")
                    ->orWhere('pr_number', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('no_io', 'like', "%{$search}%")
                    ->orWhere('jenis', 'like', "%{$search}%")
                    ->orWhere('detail_jenis', 'like', "%{$search}%")
                    ->orWhereHas('items', function ($itemQuery) use ($search) {
                        $itemQuery->where('desc', 'like', "%{$search}%")
                            ->orWhere('keterangan', 'like', "%{$search}%")
                            ->orWhere('pr_number', 'like', "%{$search}%")
                            ->orWhereHas('barang', function ($barangQuery) use ($search) {
                                $barangQuery->where('mid_barang', 'like', "%{$search}%")
                                    ->orWhere('nama_barang', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'rejected') {
                $query->where('status', 'rejected');
            } elseif (in_array((string)$request->status, ['1', '2', '3', '4', '5'])) {
                $level = (int)$request->status;
                $query->where('status', '!=', 'rejected')
                    ->whereRaw("COALESCE((
                        SELECT MAX(level) 
                        FROM wsp_purchase_requesition_approval 
                        WHERE wsp_purchase_requesition_approval.pr_id = wsp_purchase_requesition.id 
                          AND wsp_purchase_requesition_approval.status = 'approved'
                    ), 1) = ?", [$level]);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('jenis') && $request->jenis !== 'all') {
            $jenis = $request->jenis;
            $query->whereHas('items', function ($q) use ($jenis) {
                $q->where('jenis', $jenis);
            });
        }

        // Calculate summary statistics
        $subquery = (clone $query)->select('wsp_purchase_requesition.id');
        $totalDocs = (clone $query)->count();
        $totalPendingDocs = (clone $query)->where('status', 'pending')->count();
        $totalItemPR = DB::table('wsp_purchase_requesition_items')->whereIn('pr_id', $subquery)->where('jenis', 'pr')->count('id') ?? 0;
        $totalItemReservasi = DB::table('wsp_stock_reservations')->whereIn('pr_id', $subquery)->where('status', 'confirmed')->where('type', 'reservation')->count('id') ?? 0;

        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');

        if (!in_array($sortDir, ['asc', 'desc'])) {
            $sortDir = 'desc';
        }

        if ($sortBy === 'status_approved') {
            $query->orderBy(DB::raw("
                CASE 
                    WHEN wsp_purchase_requesition.status = 'rejected' THEN 0
                    ELSE COALESCE(
                        (SELECT MAX(level) 
                         FROM wsp_purchase_requesition_approval 
                         WHERE wsp_purchase_requesition_approval.pr_id = wsp_purchase_requesition.id 
                           AND wsp_purchase_requesition_approval.status = 'approved'
                        ), 
                        1
                    )
                END
            "), $sortDir);
        } else {
            $validSortColumns = ['created_at', 'pr_date', 'no_doc', 'pr_number', 'requested_by', 'department', 'jenis'];
            if (in_array($sortBy, $validSortColumns)) {
                $query->orderBy($sortBy, $sortDir);
            } else {
                $query->orderBy('created_at', 'desc');
            }
        }

        $pr = $query->paginate(15);

        $pr->getCollection()->each(function ($requisition) {
            if ($requisition->items) {
                $requisition->items->each(function ($item) {
                    if ($item->barang) {
                        $rak = $item->barang->activeStockLocation->rak ?? null;
                        $item->barang->setRelation('rak', $rak);
                        $item->barang->unsetRelation('activeStockLocation');
                    }
                });
            }
        });

        return response()->json([
            'success' => true,
            'data'   => $pr,
            'summary' => [
                'total_docs' => $totalDocs,
                'total_pending_docs' => $totalPendingDocs,
                'total_item_pr' => (int)$totalItemPR,
                'total_item_reservasi' => (int)$totalItemReservasi,
            ]
        ], 200);
    }

    public function searchSOH(Request $request)
    {
        $keyword = $request->keyword;
        $currentSessionId = $request->header('X-Session-Id');

        // subquery: last SOH per barang
        $latestSOH = StockOnHandWspModel::select('barang_id')
            ->selectRaw('MAX(last_update) as last_update')
            ->groupBy('barang_id');

        // subquery: total qty_book_soh per barang (dari wsp_stock_reservations yang statusnya 'confirmed' dan tipenya 'reservation' dan PR nya pending/approved)
        $bookedSohSub = DB::table('wsp_stock_reservations as res')
            ->join('wsp_purchase_requesition as pr', 'res.pr_id', '=', 'pr.id')
            ->select('res.mid_barang')
            ->selectRaw('SUM(res.qty) as total_book_soh')
            ->where('res.status', 'confirmed')
            ->where('res.type', 'reservation')
            ->whereIn('pr.status', ['pending', 'approved'])
            ->groupBy('res.mid_barang');

        // START DARI MASTER BARANG
        $query = BarangModel::query()
            ->leftJoinSub($latestSOH, 'latest', function ($join) {
                $join->on('wsp_barang.id', '=', 'latest.barang_id');
            })
            ->leftJoin('wsp_stock_on_hand as soh', function ($join) {
                $join->on('wsp_barang.id', '=', 'soh.barang_id')
                    ->on('soh.last_update', '=', 'latest.last_update');
            })
            ->leftJoinSub($bookedSohSub, 'booked', function ($join) {
                $join->on('wsp_barang.mid_barang', '=', 'booked.mid_barang');
            })
            ->where(function ($q) use ($keyword) {
                $q->where('wsp_barang.mid_barang', 'LIKE', "%{$keyword}%")
                    ->orWhere('wsp_barang.nama_barang', 'LIKE', "%{$keyword}%");
            })
            ->select([
                'soh.id as soh_id',
                'wsp_barang.id as barang_id',
                'wsp_barang.mid_barang',
                'wsp_barang.nama_barang',
                'wsp_barang.uom',
                DB::raw('COALESCE(soh.unrest, 0) as unrest'),
                DB::raw('COALESCE(booked.total_book_soh, 0) as total_book_soh'),
                'soh.last_update',
            ])
            ->orderBy('soh.last_update', 'desc')
            ->limit(10)
            ->get();

        $data = $query->map(function ($item) use ($currentSessionId) {

            // reservasi (TETAP SAMA)
            $activeReservations = WspStockReservations::where('mid_barang', $item->mid_barang)
                ->where('status', 'booked')
                ->where('expired_at', '>', now())
                ->get();

            $reservedByOthers = $activeReservations
                ->where('session_id', '!=', $currentSessionId)
                ->where('type', 'reservation')
                ->sum('qty');

            $prByOthers = $activeReservations
                ->where('session_id', '!=', $currentSessionId)
                ->where('type', 'pr')
                ->sum('qty');

            $reservedByMe = $activeReservations
                ->where('session_id', '=', $currentSessionId)
                ->where('type', 'reservation')
                ->sum('qty');

            $prByMe = $activeReservations
                ->where('session_id', '=', $currentSessionId)
                ->where('type', 'pr')
                ->sum('qty');

            $totalReserved = $reservedByOthers + $reservedByMe;
            $qtySoh = max(0, (int)$item->unrest - (int)$item->total_book_soh);
            $availableQty = max(0, $qtySoh - $totalReserved);

            $isBeingBooked = $activeReservations->where('session_id', '!=', $currentSessionId)->count() > 0;
            // $isAvailable = $item->qty_soh > 0 && !$isBeingBooked;
            $isAvailable = !$isBeingBooked;

            $byUsers = '-';
            if ((int)$item->total_book_soh > 0) {
                $userNames = DB::table('wsp_stock_reservations as res')
                    ->join('wsp_purchase_requesition as pr', 'res.pr_id', '=', 'pr.id')
                    ->join('users as u', 'res.user_id', '=', 'u.id')
                    ->where('res.mid_barang', $item->mid_barang)
                    ->where('res.status', 'confirmed')
                    ->where('res.type', 'reservation')
                    ->whereIn('pr.status', ['pending', 'approved'])
                    ->distinct()
                    ->pluck('u.username')
                    ->toArray();

                if (!empty($userNames)) {
                    $byUsers = implode(', ', $userNames);
                }
            }

            return [
                // ID TETAP ADA (pakai SOH ID kalau ada, fallback barang_id)
                'id' => $item->soh_id ?? $item->barang_id,
                'barang' => [
                    'id' => $item->barang_id,
                    'mid_barang' => $item->mid_barang,
                    'nama_barang' => $item->nama_barang,
                    'uom' => $item->uom,
                ],

                'qty_soh' => $qtySoh,
                'total_book_soh' => (int) $item->total_book_soh,
                'reservasi_oleh' => $byUsers,
                'reserved_by_others' => $reservedByOthers,
                'reserved_by_me' => $reservedByMe,
                'total_reserved' => $totalReserved,
                'available_qty' => $availableQty,
                'is_being_booked' => $isBeingBooked,
                'is_available' => $isAvailable,
                'last_update' => $item->last_update,

                // booking_info TETAP
                'booking_info' => $this->getBookingInfo(
                    $isBeingBooked,
                    $reservedByOthers,
                    $prByOthers,
                    $reservedByMe,
                    $prByMe,
                    $availableQty,
                    $qtySoh,
                    (int) $item->total_book_soh,
                    $byUsers
                ),
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    public function uploadExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5000'
        ]);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            $items = [];
            $headerSkipped = false;

            foreach ($rows as $row) {
                $mid = trim($row['A'] ?? '');
                $qty = trim($row['B'] ?? '');
                $keterangan = trim($row['C'] ?? '');

                if (empty($mid) && empty($qty)) {
                    continue;
                }

                // Skip header row: if A starts with "mid" or Qty is not numeric
                if (!$headerSkipped) {
                    $headerSkipped = true;
                    if (strtolower($mid) === 'mid' || strtolower($mid) === 'mid barang' || !is_numeric($qty)) {
                        continue;
                    }
                }

                $qty = (int)$qty;
                if ($qty <= 0) {
                    continue;
                }

                $barang = BarangModel::where('mid_barang', $mid)->first();
                if (!$barang) {
                    $items[] = [
                        'mid' => $mid,
                        'nama_barang' => 'Barang tidak ditemukan',
                        'qty' => $qty,
                        'keterangan' => $keterangan,
                        'uom' => 'PCS',
                        'available_qty' => 0,
                        'is_available' => false,
                        'error' => 'MID tidak terdaftar di sistem'
                    ];
                    continue;
                }

                // Hitung stock
                $latestSOH = StockOnHandWspModel::where('barang_id', $barang->id)
                    ->orderBy('last_update', 'desc')
                    ->first();

                $unrest = $latestSOH ? (int)$latestSOH->unrest : 0;

                $totalBookSoh = DB::table('wsp_stock_reservations as res')
                    ->join('wsp_purchase_requesition as pr', 'res.pr_id', '=', 'pr.id')
                    ->where('res.mid_barang', $mid)
                    ->where('res.status', 'confirmed')
                    ->where('res.type', 'reservation')
                    ->whereIn('pr.status', ['pending', 'approved'])
                    ->sum('res.qty') ?? 0;

                $activeReservations = WspStockReservations::where('mid_barang', $mid)
                    ->where('status', 'booked')
                    ->where('expired_at', '>', now())
                    ->get();

                $currentSessionId = $request->header('X-Session-Id');

                $reservedByOthers = $activeReservations
                    ->where('session_id', '!=', $currentSessionId)
                    ->where('type', 'reservation')
                    ->sum('qty');

                $reservedByMe = $activeReservations
                    ->where('session_id', '=', $currentSessionId)
                    ->where('type', 'reservation')
                    ->sum('qty');

                $totalReserved = $reservedByOthers + $reservedByMe;
                $qtySoh = max(0, $unrest - (int)$totalBookSoh);
                $availableQty = max(0, $qtySoh - $totalReserved);

                $isBeingBooked = $activeReservations->where('session_id', '!=', $currentSessionId)->count() > 0;

                $items[] = [
                    'mid' => $mid,
                    'nama_barang' => $barang->nama_barang,
                    'qty' => $qty,
                    'keterangan' => $keterangan,
                    'uom' => $barang->uom,
                    'available_qty' => $availableQty,
                    'is_being_booked' => $isBeingBooked,
                    'is_available' => !$isBeingBooked,
                ];
            }

            return response()->json([
                'success' => true,
                'items' => $items
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getBookingInfo($isBeingBooked, $reservedByOthers, $prByOthers, $reservedByMe, $prByMe, $available, $soh, $totalBookSoh = 0, $byUsers = '-')
    {
        $info = "";
        if ($reservedByMe > 0 || $prByMe > 0) {
            $parts = [];
            if ($reservedByMe > 0) {
                $parts[] = "booking {$reservedByMe} qty";
            }
            if ($prByMe > 0) {
                $parts[] = "PR {$prByMe} qty";
            }
            $info = "Anda sedang " . implode(" & ", $parts) . " dari total {$soh} qty";
        } else if ($isBeingBooked) {
            $parts = [];
            if ($reservedByOthers > 0) {
                $parts[] = "booking {$reservedByOthers} qty";
            }
            if ($prByOthers > 0) {
                $parts[] = "PR {$prByOthers} qty";
            }
            $info = "Sedang dibooking/PR orang lain (" . implode(" & ", $parts) . ")";
        } else if ($available <= 0) {
            $info = "Stok habis";
        } else {
            $info = "✓ Tersedia {$available} dari {$soh} qty";
        }

        return $info;
    }

    public function destroy($id)
    {
        $data = WspPurchaseRequesitionModel::find($id);

        if (!$data) {
            return response()->json([
                'message' => 'Data tidak ditemukan'
            ], 404);
        }

        $data->delete();

        return response()->json([
            'message' => 'Data berhasil dihapus'
        ]);
    }

    public function getRiwayatPR(Request $request)
    {
        $user = Auth::user();
        $dept = strtolower(trim($user->departemen));

        $query = WspPurchaseRequesitionModel::with('user', 'items.barang', 'items.approval.approval', 'approval.approver')
            ->where(function ($q) use ($user, $dept) {
                $q->where('user_id', $user->id)
                    ->orWhere('department', $dept);
            });

        // Search spesifik berdasarkan MID
        if ($request->filled('mid')) {
            $mid = trim($request->input('mid'));
            $query->whereHas('items.barang', function ($q) use ($mid) {
                $q->where('mid_barang', 'like', "%{$mid}%");
            });
        }

        // Search spesifik berdasarkan nama barang / deskripsi
        if ($request->filled('nama_barang')) {
            $namaBarang = trim($request->input('nama_barang'));
            $query->where(function ($q) use ($namaBarang) {
                $q->whereHas('items.barang', function ($b) use ($namaBarang) {
                    $b->where('nama_barang', 'like', "%{$namaBarang}%");
                })->orWhereHas('items', function ($i) use ($namaBarang) {
                    $i->where('desc', 'like', "%{$namaBarang}%");
                });
            });
        }

        // Search umum (search / keyword / q)
        $search = trim($request->input('search') ?? $request->input('keyword') ?? $request->input('q') ?? '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('no_doc', 'like', "%{$search}%")
                    ->orWhere('pr_number', 'like', "%{$search}%")
                    ->orWhere('requested_by', 'like', "%{$search}%")
                    ->orWhereHas('items', function ($itemQuery) use ($search) {
                        $itemQuery->where('desc', 'like', "%{$search}%")
                            ->orWhere('keterangan', 'like', "%{$search}%")
                            ->orWhere('pr_number', 'like', "%{$search}%")
                            ->orWhereHas('barang', function ($barangQuery) use ($search) {
                                $barangQuery->where('mid_barang', 'like', "%{$search}%")
                                    ->orWhere('nama_barang', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $pr = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data'   => $pr
        ], 200);
    }

    public function printRiwayat($id)
    {
        $pr = WspPurchaseRequesitionModel::with([
            'user',
            'items' => function ($query) {
                $query->where('jenis', 'pr');
            },
            'items.barang',
            'items.latestStock',
            'approval.approver.signature'
        ])
            ->findOrFail($id);

        // dd($pr);

        // Dummy TTD berdasarkan status
        $dummyApproved = public_path('storage/images/ttd/approved_sticker.png');
        $dummyRejected = public_path('storage/images/ttd/rejected_sticker.png');

        // Cek apakah file dummy ada, kalau tidak fallback ke path kosong atau log warning
        $dummyApproved = file_exists($dummyApproved) ? $dummyApproved : null;
        $dummyRejected = file_exists($dummyRejected) ? $dummyRejected : null;

        $approvers = [];

        foreach ($pr->approval->sortBy('level') as $approval) {
            $status = strtolower($approval->status ?? 'pending');

            // Khusus level 1 (requester) — biasanya tidak punya status approved/rejected
            if ((int)$approval->level === 1) {
                $approvers[] = [
                    'nama'      => $pr->requested_by ?? '-',
                    'dept'      => $pr->department ?? '-',
                    'action_at' => $approval->action_at
                        ? \Carbon\Carbon::parse($approval->action_at)->format('d-m-Y')
                        : '-',
                    'ttd'       => $approval->ttd && file_exists(public_path('storage/' . $approval->ttd))
                        ? public_path('storage/' . $approval->ttd)
                        : null, // requester jarang punya TTD, boleh null atau pakai sticker khusus kalau mau
                ];
                continue;
            }

            $user = $approval->approver;
            $isApproved = $status === 'approved';
            $isRejected = $status === 'rejected';

            // Tentukan path TTD
            $ttdPath = null;

            if ($approval->ttd && file_exists(public_path('storage/' . $approval->ttd))) {
                // Prioritas utama: TTD digital yang di-upload saat approve
                $ttdPath = public_path('storage/' . $approval->ttd);
            } elseif ($isApproved && $dummyApproved) {
                // Kalau approved tapi tidak ada TTD digital → pakai sticker approved
                $ttdPath = $dummyApproved;
            } elseif ($isRejected && $dummyRejected) {
                // Kalau rejected → pakai sticker rejected
                $ttdPath = $dummyRejected;
            }
            // Kalau pending atau tidak ada dummy → null (tidak tampil TTD)

            $approvers[] = [
                'nama'      => $user->nama_lengkap ?? '-',
                'dept'      => $user->departemen ?? '-',
                'action_at' => ($isApproved || $isRejected) && $approval->action_at
                    ? \Carbon\Carbon::parse($approval->action_at)->format('d-m-Y')
                    : '-',
                'status'    => ucfirst($status), // optional: kirim status ke view kalau butuh
                'ttd'       => $ttdPath,
            ];
        }

        // Log::info('PR APPROVERS RIWAYAT', $pr[]);

        $pdf = Pdf::loadView('pdf.wsp_pr_riwayat', [
            'pr'        => $pr,
            'approvers' => $approvers
        ])->setPaper('A5', 'landscape');

        $prNumber = $pr->pr_number ?? $pr->department;

        return $pdf->stream("PR-{$prNumber}.pdf");
    }

    public function reserved(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mid' => 'required',
            'qty' => 'required|numeric|min:1',
            'session_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 422);
        }

        return DB::transaction(function () use ($request) {
            $mid = $request->mid;
            $requestedQty = $request->qty;
            $sessionId = $request->session_id;

            $type = $request->type ?? 'pr';
            if ($type === 'blocked') {
                $type = 'reservation';
            }

            // Lock query cek existing booked (ini pencegah race condition utama)
            $existingBooked = WspStockReservations::where('mid_barang', $mid)
                ->where('status', 'booked')
                ->where('session_id', '!=', $sessionId)
                ->where('expired_at', '>', now())
                ->lockForUpdate()  // <--- LOCK DI SINI, agar request lain tunggu
                ->exists();  // Atau gunakan ->count() > 0 untuk lebih aman

            if ($existingBooked) {
                return response()->json([
                    'message' => 'Barang sedang dibooking. Silakan tunggu hingga expired.',
                ], 423);
            }

            // Cek barang
            $barang = BarangModel::where('mid_barang', $mid)->first();
            if (!$barang) {
                return response()->json([
                    'success' => false,
                    'message' => 'Barang tidak ditemukan',
                ], 422);
            }

            // Lock stok juga (untuk cek available stock akurat)
            $stock = StockOnHandWspModel::where('barang_id', $barang->id)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data stok tidak ditemukan',
                ], 422);
            }

            // Hitung total reserved (fresh setelah lock)
            $totalReserved = WspStockReservations::where('mid_barang', $mid)
                ->where('status', 'booked')
                ->where('expired_at', '>', now())
                ->sum('qty');

            // $availableStock = $stock->qty_soh - $totalReserved;

            // if ($availableStock < $requestedQty) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Stok tidak cukup',
            //         'available_stock' => $availableStock,
            //     ], 422);
            // }

            // Buat reservasi baru (hanya satu yang bisa sampai sini)
            $reservation = WspStockReservations::create([
                'mid_barang' => $mid,
                'qty' => $requestedQty,
                'keterangan' => $request->keterangan,
                'type' => $type,
                'session_id' => $sessionId,
                'user_id' => Auth::id(),
                'status' => 'booked',
                'reserved_at' => now(),
                'expired_at' => now()->addMinutes(15),
            ]);

            return response()->json([
                'reservation_id' => $reservation->id,
                'message' => 'Barang berhasil dibooking',
                'expires_in_minutes' => 15,
                'expired_at' => $reservation->expired_at->format('Y-m-d H:i:s'),
            ]);
        }, 5);
    }

    public function release($reservationId)
    {
        $reservation = WspStockReservations::findOrFail($reservationId);

        $reservation->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Booking dibatalkan'
        ]);
    }

    public function releaseSession($sessionId)
    {
        WspStockReservations::where('session_id', $sessionId)
            ->where('status', 'booked')
            ->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Semua booking dibatalkan']);
    }

    public function myReservations(Request $request)
    {
        $request->validate([
            'session_id' => 'required'
        ]);

        $reservations = WspStockReservations::with('barang')
            ->where('user_id', Auth::id())
            ->where('session_id', $request->session_id)
            ->where('status', 'booked')
            ->where('expired_at', '>', now())
            ->orderBy('reserved_at')
            ->get();

        return response()->json([
            'items' => $reservations,
            'expired_at' => optional($reservations->first())->expired_at,
        ]);
    }

    private function createApprovalFlow(WspPurchaseRequesitionModel $pr, $signatureBase64 = null)
    {
        // 1. Prioritaskan user_id dari data PR (Auth::id() saat submit)
        $user = null;
        if ($pr->user_id) {
            $user = User::where('id', $pr->user_id)->where('is_active', true)->first();
        }

        // 2. Jika tidak ditemukan lewat user_id, cari berdasarkan requested_by
        if (!$user && !empty($pr->requested_by)) {
            $requestedName = strtolower(trim($pr->requested_by));

            // Cari exact match terlebih dahulu (nama_lengkap atau username)
            $user = User::where('is_active', true)
                ->where(function ($q) use ($requestedName) {
                    $q->whereRaw('LOWER(nama_lengkap) = ?', [$requestedName])
                        ->orWhereRaw('LOWER(username) = ?', [$requestedName]);
                })
                ->first();

            // Jika belum ketemu, baru LIKE nama_lengkap/username
            if (!$user && strlen($requestedName) >= 3) {
                $user = User::where('is_active', true)
                    ->where(function ($q) use ($requestedName) {
                        $q->whereRaw('LOWER(nama_lengkap) LIKE ?', ["%{$requestedName}%"])
                            ->orWhereRaw('LOWER(username) LIKE ?', ["%{$requestedName}%"]);
                    })
                    ->first();
            }
        }

        $userId = $user ? $user->id : ($pr->user_id ?: Auth::id());

        $deptMap = [
            'ite' => 'engineering',
            'it' => 'engineering',
            'quality control' => 'quality_control',
            'qc' => 'quality_control',
            'production' => 'produksi',
            'timbangan' => 'expedisi',
        ];

        $approvalDept = $deptMap[$pr->department] ?? $pr->department;

        // Supervisor User
        $requesterBagian = '';
        if ($user) {
            $requesterBagian = strtolower(trim($user->bagian));
        } else {
            $reqUser = User::find($userId);
            if ($reqUser) {
                $requesterBagian = strtolower(trim($reqUser->bagian));
            }
        }

        if ($approvalDept === 'engineering') {
            if (str_contains($requesterBagian, 'engineering_utility')) {
                $supervisor = User::where('departemen', 'engineering')
                    ->where('jabatan', 'supervisor')
                    ->where('bagian', 'engineering_utility')
                    ->where('is_active', true)
                    ->first();
            } elseif (str_contains($requesterBagian, 'engineering_production')) {
                $supervisor = User::where('departemen', 'engineering')
                    ->where('jabatan', 'supervisor')
                    ->where('bagian', 'engineering_production')
                    ->where('is_active', true)
                    ->first();
            } elseif (str_contains($requesterBagian, 'engineering_project')) {
                $supervisor = User::where('departemen', 'engineering')
                    ->where('jabatan', 'supervisor')
                    ->where('bagian', 'engineering_project')
                    ->where('is_active', true)
                    ->first();
            } else {
                $supervisor = User::where('departemen', 'engineering')
                    ->where('jabatan', 'supervisor')
                    ->where('bagian', 'engineering')
                    ->where('is_active', true)
                    ->first();
            }
        } elseif ($approvalDept === 'quality_control') {
            if (str_contains($requesterBagian, 'quality_control_rmpm')) {
                $supervisor = User::where('departemen', 'quality_control')
                    ->where('jabatan', 'supervisor')
                    ->where('bagian', 'quality_control_rmpm')
                    ->where('is_active', true)
                    ->first();
            } elseif (str_contains($requesterBagian, 'quality_control_proses')) {
                $supervisor = User::where('departemen', 'quality_control')
                    ->where('jabatan', 'supervisor')
                    ->where('bagian', 'quality_control_proses')
                    ->where('is_active', true)
                    ->first();
            } else {
                $supervisor = User::where('departemen', 'quality_control')
                    ->where('jabatan', 'supervisor')
                    ->where('bagian', 'quality_control')
                    ->where('is_active', true)
                    ->first();
            }
        } else {
            $supervisor = User::where('departemen', $approvalDept)
                ->where('jabatan', 'supervisor')
                ->where('bagian', $approvalDept)
                ->where('is_active', true)
                ->first();
        }

        if (!$supervisor) {
            $detail = '';
            if ($approvalDept === 'engineering') {
                if (str_contains($requesterBagian, 'utility')) {
                    $detail = ' (Utility)';
                } elseif (str_contains($requesterBagian, 'produksi') || str_contains($requesterBagian, 'production')) {
                    $detail = ' (Produksi)';
                }
            } elseif ($approvalDept === 'quality_control') {
                if (str_contains($requesterBagian, 'rmpm')) {
                    $detail = ' (RMPM)';
                } elseif (str_contains($requesterBagian, 'proses')) {
                    $detail = ' (Proses)';
                }
            }
            return response()->json([
                'success' => false,
                'message' => 'Supervisor untuk departemen ' . $approvalDept . $detail . ' tidak ditemukan',
            ], 422);
        }

        // Dept Head User
        $deptHead = User::where('departemen', $approvalDept)
            ->where('jabatan', 'dept_head')
            ->where('is_active', true)
            ->first();

        if (!$deptHead) {
            return response()->json([
                'success' => false,
                'message' => 'Dept Head untuk departemen ' . $approvalDept . ' tidak ditemukan',
            ], 422);
        }

        // Dept Head Warehouse
        $warehouseHead = User::where('departemen', 'warehouse')
            ->where('jabatan', 'dept_head')
            ->where('is_active', true)
            ->first();

        if (!$warehouseHead) {
            return response()->json([
                'success' => false,
                'message' => 'Dept Head warehouse tidak ditemukan',
            ], 422);
        }

        // Admin WSP / User with role 'level_5_pr'
        $foreman = User::role('level_5_pr')
            ->where('is_active', true)
            ->first();

        if (!$foreman) {
            $foreman = User::where('jabatan', 'foreman')
                ->where('bagian', 'warehouse_sparepart')
                ->where('is_active', true)
                ->first();
        }

        if (!$foreman) {
            return response()->json([
                'success' => false,
                'message' => 'Approver Level 5 (Admin WSP / Role level_5_pr) tidak ditemukan',
            ], 422);
        }

        $ttdPath = null;

        if ($signatureBase64 && preg_match('#^data:image/\w+;base64,#i', trim($signatureBase64))) {
            $base64 = preg_replace('#^data:image/\w+;base64,#i', '', trim($signatureBase64));
            $base64 = str_replace(' ', '+', $base64);
            $image = base64_decode($base64, true);

            if ($image !== false && @getimagesizefromstring($image) !== false) {
                $fileName = "pengaju_{$pr->id}_" . Str::slug($pr->requested_by) . '.png';
                $ttdPath = 'uploads/signatures_approval_pr/' . $fileName;
                Storage::disk('public')->put($ttdPath, $image);
            }
        }

        $approvals = [
            [
                'level'       => 1,
                'role'        => 'user',
                'approver_id' => $userId,
                'status'      => 'approved',
                'action_at'   => now(),
                'action_by'   => $userId,
                'ttd'         => $ttdPath,
            ],
            [
                'level'       => 2,
                'role'        => 'Supervisor User',
                'approver_id' => $supervisor->id,
                'status'      => 'pending',
            ],
            [
                'level'       => 3,
                'role'        => 'Manager User',
                'approver_id' => $deptHead->id,
                'status'      => 'pending',
            ],
            [
                'level'       => 4,
                'role'        => 'Manager Warehouse',
                'approver_id' => $warehouseHead->id,
                'status'      => 'pending',
            ],
            [
                'level'       => 5,
                'role'        => 'Admin Wsp',
                'approver_id' => $foreman->id,
                'status'      => 'pending',
            ],
        ];

        $createdApprovals = [];

        foreach ($approvals as $approvalData) {

            $approval = WspPurchaseRequesitionApprovalModel::create([
                'pr_id'       => $pr->id,
                'level'       => $approvalData['level'],
                'role'        => $approvalData['role'],
                'approver_id' => $approvalData['approver_id'],
                'status'      => $approvalData['status'],
                'action_at'   => $approvalData['action_at'] ?? null,
                'action_by'   => $approvalData['action_by'] ?? null,
                'ttd'         => $approvalData['ttd'] ?? null,
            ]);

            $createdApprovals[] = $approval;
        }

        return $createdApprovals;
    }

    public function getDataApproval($id)
    {
        $pr = WspPurchaseRequesitionModel::with(['user', 'items.barang.stock', 'approval.approver'])
            ->findOrFail($id);

        $currentUser = Auth::user();
        $currentUserId = $currentUser->id;
        $isLevel5Role = $currentUser->hasRole('level_5_pr') || ($currentUser->jabatan === 'foreman' && $currentUser->bagian === 'warehouse_sparepart');

        // 1. Apakah user ini masih bisa approve?
        $canApprove = $pr->approval()
            ->where(function ($q) use ($currentUserId, $isLevel5Role) {
                $q->where('approver_id', $currentUserId);
                if ($isLevel5Role) {
                    $q->orWhere('level', 5);
                }
            })
            ->where('status', 'pending')
            ->exists();

        // 2. Apakah user ini sudah pernah action (approve/reject)?
        $userApproval = $pr->approval()
            ->where(function ($q) use ($currentUserId, $isLevel5Role) {
                $q->where('approver_id', $currentUserId);
                if ($isLevel5Role) {
                    $q->orWhere(function ($sub) use ($currentUserId) {
                        $sub->where('level', 5)->where('action_by', $currentUserId);
                    });
                }
            })
            ->whereIn('status', ['approved', 'rejected'])
            ->with('approver') // pastikan approver di-load
            ->first(); // ambil satu record (harusnya cuma satu)

        return response()->json([
            'status' => true,
            'data' => array_merge($pr->toArray(), [
                'can_approve'     => $canApprove,
                'user_has_acted'  => $userApproval ? true : false,
                'user_action'     => $userApproval ? $userApproval->toArray() : null,
                // 'user_action' ini berisi: status, action_at, catatan, approver{nama_lengkap, ...}
            ])
        ]);
    }

    public function action(Request $request, $id)
    {
        $request->validate([
            'status'  => 'required|in:approved,rejected',
            'comment' => $request->status === 'rejected' ? 'required|string|max:500' : 'nullable|string|max:500',
            'ttd'     => 'required_if:status,approved|nullable',
            'no_pr'   => 'nullable',
            'items'   => 'nullable|array',
            'items.*' => 'exists:wsp_purchase_requesition_items,id',
            'update_signature' => 'nullable'
        ]);

        try {
            DB::beginTransaction();

            $res = $this->processApproval(
                $id,
                Auth::id(),
                $request->status,
                $request->comment,
                $request->ttd,
                $request->no_pr,
                $request->items,
                $request->boolean('use_stored_signature'),
                $request->boolean('update_signature')
            );

            if (!$res['status']) {
                DB::rollBack();
                Log::warning("WSP PR Single Action Gagal untuk PR ID $id", [
                    'pr_id'     => $id,
                    'user_id'   => Auth::id(),
                    'user_name' => Auth::user()?->nama_lengkap ?? Auth::user()?->username,
                    'status'    => $request->status,
                    'message'   => $res['message'] ?? 'Unknown error'
                ]);
                return response()->json($res, 422);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => $res['message'] ?? 'Aksi berhasil diproses',
                'is_partial' => $res['is_partial'] ?? false
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("WSP PR Single Action Exception untuk PR ID $id: " . $e->getMessage(), [
                'pr_id'             => $id,
                'user_id'           => Auth::id(),
                'user_name'         => Auth::user()?->nama_lengkap ?? Auth::user()?->username,
                'status'            => $request->status,
                'exception_message' => $e->getMessage(),
                'file'              => $e->getFile(),
                'line'              => $e->getLine(),
                'trace'             => $e->getTraceAsString()
            ]);
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    private function processApproval($prId, $userId, $status, $comment = null, $ttd = null, $noPr = null, $itemIds = [], $useStoredSignature = false, $updateSignature = false)
    {
        $pr = WspPurchaseRequesitionModel::with('approval')->findOrFail($prId);

        $currentUser = Auth::user();
        $isLevel5Role = $currentUser->hasRole('level_5_pr') || ($currentUser->jabatan === 'foreman' && $currentUser->bagian === 'warehouse_sparepart');

        $approval = $pr->approval()
            ->where(function ($q) use ($userId, $isLevel5Role) {
                $q->where('approver_id', $userId);
                if ($isLevel5Role) {
                    $q->orWhere('level', 5);
                }
            })
            ->where('status', 'pending')
            ->first();

        if (!$approval) {
            return [
                'status' => false,
                'message' => 'Anda tidak memiliki hak untuk melakukan approval PR ini atau sudah diproses.'
            ];
        }

        // Hapus notifikasi terkait PR ini untuk level ini
        if ($approval->level == 5) {
            $level5UserIds = User::role('level_5_pr')->where('is_active', true)->pluck('id')
                ->merge(
                    User::where('jabatan', 'foreman')
                        ->where('bagian', 'warehouse_sparepart')
                        ->where('is_active', true)
                        ->pluck('id')
                )->unique()->values();

            NotificationsModel::whereIn('user_id', $level5UserIds)
                ->where('notifiable_id', $prId)
                ->where('notifiable_type', WspPurchaseRequesitionModel::class)
                ->where(function ($q) use ($approval) {
                    $q->where('message', 'like', '%' . $approval->role . '%')
                        ->orWhere('url', 'like', '%level=5%');
                })
                ->delete();
        } else {
            NotificationsModel::where('user_id', $userId)
                ->where('notifiable_id', $prId)
                ->where('notifiable_type', WspPurchaseRequesitionModel::class)
                ->where('message', 'like', '%' . $approval->role . '%')
                ->delete();
        }

        $currentLevel = $approval->level;

        // Check sequence
        $previousPending = $pr->approval()
            ->where('level', '<', $currentLevel)
            ->where('status', 'pending')
            ->exists();

        if ($previousPending) {
            return [
                'status' => false,
                'message' => 'Harap tunggu urutan approval sebelumnya.'
            ];
        }

        // Update items if provided
        if (!empty($itemIds)) {
            // First, update all 'blocked' (reservasi) items automatically since they are not checkable on the frontend
            WspPurchaseRequesitionItemApprovalModel::where('approval_id', $approval->id)
                ->whereHas('prItem', function ($q) {
                    $q->where('jenis', 'blocked');
                })
                ->update([
                    'status' => $status,
                    'catatan' => $comment
                ]);

            // Then, update the selected 'pr' items
            WspPurchaseRequesitionItemApprovalModel::where('approval_id', $approval->id)
                ->whereIn('pr_item_id', $itemIds)
                ->update([
                    'status' => $status,
                    'catatan' => $comment
                ]);
        } else {
            // Default: update all items for this approval
            WspPurchaseRequesitionItemApprovalModel::where('approval_id', $approval->id)
                ->update([
                    'status' => $status,
                    'catatan' => $comment
                ]);
        }

        // Simpan TTD jika status approved
        if ($status === 'approved') {
            if ($useStoredSignature) {
                $userSig = UserSignatureModel::where('user_id', $userId)->first();
                if ($userSig) {
                    $approval->ttd = $userSig->signature;
                }
            } elseif ($ttd && preg_match('#^data:image/\w+;base64,#i', trim($ttd))) {
                $base64 = preg_replace('#^data:image/\w+;base64,#i', '', trim($ttd));
                $base64 = str_replace(' ', '+', $base64);
                $image = base64_decode($base64, true);

                if ($image !== false && @getimagesizefromstring($image) !== false) {
                    $fileName = "approval_{$approval->id}_" . Auth::user()->username . '_' . time() . '.png';
                    $path = 'uploads/signatures_approval_pr/' . $fileName;
                    Storage::disk('public')->put($path, $image);
                    $approval->ttd = $path;

                    // Simpan atau update signature ke user_signature jika dipilih/belum punya
                    if ($updateSignature || !UserSignatureModel::where('user_id', $userId)->exists()) {
                        UserSignatureModel::updateOrCreate(
                            ['user_id' => $userId],
                            ['signature' => $path]
                        );
                    }
                }
            }
        }

        $approvalUpdateData = [
            'catatan'   => $comment,
            'action_at' => now(),
            'action_by' => $userId,
        ];

        if ($currentLevel == 5) {
            $approvalUpdateData['approver_id'] = $userId;

            if ($status === 'approved') {
                // Konfirmasi otomatis semua item reservasi (blocked)
                $pr->items()->where('jenis', 'blocked')->update(['status' => true]);

                // Update item 'pr' yang dipilih / dicentang
                $selectedPrItemsQuery = $pr->items()->where('jenis', 'pr');
                if (!empty($itemIds)) {
                    $selectedPrItemsQuery->whereIn('id', $itemIds);
                } else {
                    $selectedPrItemsQuery->whereNull('status');
                }

                $selectedPrItemsQuery->update([
                    'status'    => true,
                    'pr_number' => $noPr,
                ]);

                // Hitung sisa item jenis 'pr' yang masih outstanding (status IS NULL)
                $remainingPendingCount = $pr->items()->where('jenis', 'pr')->whereNull('status')->count();
                $processedCount = !empty($itemIds) ? count($itemIds) : $pr->items()->where('jenis', 'pr')->where('status', true)->count();

                if ($remainingPendingCount > 0) {
                    // Masih ada item PR yang belum dinaikkan (Partial Confirmation)
                    $pr->update(['status' => 'partial']);
                    if (empty($pr->pr_number) && $noPr) {
                        $pr->update(['pr_number' => $noPr]);
                    }

                    // Approval Level 5 TETAP berstatus 'pending' agar PR tetap muncul di tab Level 5 Admin WSP
                    $approvalUpdateData['status'] = 'pending';
                    $approval->update($approvalUpdateData);

                    return [
                        'status'     => true,
                        'is_partial' => true,
                        'message'    => "Sebanyak {$processedCount} item PR berhasil dinaikkan dengan No PR {$noPr}. Masih ada {$remainingPendingCount} item outstanding yang dapat dilanjut nanti.",
                    ];
                } else {
                    // Semua item PR sudah selesai dinaikkan
                    $pr->update(['status' => 'finished']);
                    if (empty($pr->pr_number) && $noPr) {
                        $pr->update(['pr_number' => $noPr]);
                    }

                    $approvalUpdateData['status'] = 'approved';
                    $approval->update($approvalUpdateData);

                    return [
                        'status'     => true,
                        'is_partial' => false,
                        'message'    => "Semua item PR berhasil disetujui dengan No PR {$noPr}. Dokumen PR selesai (Finished).",
                    ];
                }
            } else if ($status === 'rejected') {
                if (!empty($itemIds)) {
                    // Reject item terpilih saja
                    $pr->items()->whereIn('id', $itemIds)->update([
                        'status'  => false,
                        'alasan'  => $comment,
                    ]);

                    $remainingPendingCount = $pr->items()->where('jenis', 'pr')->whereNull('status')->count();

                    if ($remainingPendingCount > 0) {
                        $pr->update(['status' => 'partial']);
                        $approvalUpdateData['status'] = 'pending';
                        $approval->update($approvalUpdateData);

                        return [
                            'status'     => true,
                            'is_partial' => true,
                            'message'    => "Item yang dipilih berhasil ditolak. Masih ada {$remainingPendingCount} item outstanding.",
                        ];
                    } else {
                        $hasApproved = $pr->items()->where('status', true)->exists();
                        $pr->update(['status' => $hasApproved ? 'finished' : 'rejected']);
                        $approvalUpdateData['status'] = $hasApproved ? 'approved' : 'rejected';
                        $approval->update($approvalUpdateData);

                        if (!$hasApproved) {
                            $this->sendRejectionNotification($pr, $approval);
                        }

                        return [
                            'status'     => true,
                            'is_partial' => false,
                            'message'    => "Item yang dipilih ditolak. Seluruh item PR telah selesai diproses.",
                        ];
                    }
                } else {
                    // Reject seluruh dokumen PR
                    $pr->update(['status' => 'rejected']);
                    $pr->items()->whereNull('status')->update(['status' => false]);
                    $approvalUpdateData['status'] = 'rejected';
                    $approval->update($approvalUpdateData);

                    $this->sendRejectionNotification($pr, $approval);

                    return [
                        'status'  => true,
                        'message' => 'Dokumen PR berhasil ditolak.'
                    ];
                }
            }
        } else {
            // Flow untuk Level 1 s.d. Level 4
            $approvalUpdateData['status'] = $status;
            $approval->update($approvalUpdateData);

            if ($noPr) {
                $pr->update(['pr_number' => $noPr]);
            }

            // Refresh status PR
            if ($status === 'rejected') {
                $pr->update(['status' => 'rejected']);
                $this->sendRejectionNotification($pr, $approval);
            } else if ($status === 'approved') {
                if ($currentLevel == 3) {
                    // Auto-approve level 4 (Manager Warehouse)
                    $level4Approval = $pr->approval()
                        ->where('level', 4)
                        ->where('status', 'pending')
                        ->first();

                    if ($level4Approval) {
                        $level4Approval->update([
                            'status'    => 'approved',
                            'action_at' => now(),
                            'action_by' => $userId,
                            'catatan'   => 'Auto Approved'
                        ]);

                        // Copy item approval status/catatan from level 3 to level 4
                        $level3ItemApprovals = WspPurchaseRequesitionItemApprovalModel::where('approval_id', $approval->id)->get();
                        if ($level3ItemApprovals->isNotEmpty()) {
                            foreach ($level3ItemApprovals as $l3ItemApproval) {
                                WspPurchaseRequesitionItemApprovalModel::where('approval_id', $level4Approval->id)
                                    ->where('pr_item_id', $l3ItemApproval->pr_item_id)
                                    ->update([
                                        'status'  => $l3ItemApproval->status,
                                        'catatan' => $l3ItemApproval->catatan ?: 'Auto Approved'
                                    ]);
                            }
                        } else {
                            WspPurchaseRequesitionItemApprovalModel::where('approval_id', $level4Approval->id)
                                ->update([
                                    'status'  => 'approved',
                                    'catatan' => 'Auto Approved'
                                ]);
                        }
                    }
                }

                if ($currentLevel == 4) {
                    $pr->update(['status' => 'approved']);
                }

                // Notify next level (find next pending level dynamically)
                $nextApproval = $pr->approval()
                    ->where('status', 'pending')
                    ->orderBy('level', 'asc')
                    ->first();

                if ($nextApproval) {
                    $this->sendNotification($pr, $nextApproval);
                }
            }

            return ['status' => true];
        }
    }

    public function getPendingApprovals()
    {
        $user = Auth::user();
        $userId = $user->id;
        $isLevel5Role = $user->hasRole('level_5_pr') || ($user->jabatan === 'foreman' && $user->bagian === 'warehouse_sparepart');

        // Ambil PR yang user terlibat sebagai approver pending, atau jika user punya role level 5, sertakan juga level 5 pending
        // Prioritaskan dokumen berstatus 'partial' agar muncul di paling atas
        $prs = WspPurchaseRequesitionModel::whereHas('approval', function ($q) use ($userId, $isLevel5Role) {
            $q->where(function ($sub) use ($userId, $isLevel5Role) {
                $sub->where('approver_id', $userId);
                if ($isLevel5Role) {
                    $sub->orWhere('level', 5);
                }
            })->where('status', 'pending');
        })
            ->with(['approval', 'items.barang', 'user'])
            ->orderByRaw("CASE WHEN wsp_purchase_requesition.status = 'partial' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        // Filter: hanya yang level sebelumnya sudah approved
        $filtered = $prs->filter(function ($pr) use ($userId, $isLevel5Role) {
            $myApproval = $pr->approval->first(function ($a) use ($userId, $isLevel5Role) {
                if ($a->status !== 'pending') return false;
                if ($a->approver_id == $userId) return true;
                if ($isLevel5Role && $a->level == 5) return true;
                return false;
            });
            if (!$myApproval) return false;

            $currentLevel = $myApproval->level;
            $previousPending = $pr->approval->where('level', '<', $currentLevel)->where('status', '!=', 'approved');

            return $previousPending->isEmpty();
        });

        return response()->json([
            'success' => true,
            'data' => array_values($filtered->toArray())
        ]);
    }

    public function bulkAction(Request $request)
    {
        $userId = Auth::id();
        $userName = Auth::user()?->nama_lengkap ?? Auth::user()?->username ?? 'Unknown';

        $request->validate([
            'ids'              => 'required|array|min:1',
            'ids.*'            => 'exists:wsp_purchase_requesition,id',
            'status'           => 'required|in:approved,rejected',
            'comment'          => $request->status === 'rejected' ? 'required|string|max:500' : 'nullable|string|max:500',
            'ttd'              => 'nullable|string', // bulk approval might share one signature
            'no_pr'            => 'nullable|string',
            'update_signature' => 'nullable'
        ]);


        try {
            $successCount = 0;
            $errors = [];
            $lastSuccessMessage = null;

            foreach ($request->ids as $id) {
                try {
                    DB::beginTransaction();
                    $res = $this->processApproval(
                        $id,
                        $userId,
                        $request->status,
                        $request->comment,
                        $request->ttd,
                        $request->no_pr,
                        $request->items ?? [],
                        $request->boolean('use_stored_signature'),
                        $request->boolean('update_signature')
                    );

                    if (!empty($res['status'])) {
                        DB::commit();
                        $successCount++;
                        if (!empty($res['message'])) {
                            $lastSuccessMessage = $res['message'];
                        }
                    } else {
                        DB::rollBack();
                        $errMsg = $res['message'] ?? 'Gagal memproses approval.';
                        $errors[] = "PR ID $id: " . $errMsg;
                        Log::warning("WSP PR Bulk Action: Approval Gagal untuk PR ID $id", [
                            'pr_id'     => $id,
                            'user_id'   => $userId,
                            'user_name' => $userName,
                            'status'    => $request->status,
                            'reason'    => $errMsg
                        ]);
                    }
                } catch (\Throwable $e) {
                    DB::rollBack();
                    $errors[] = "PR ID $id: " . $e->getMessage();
                    Log::error("WSP PR Bulk Action: Exception saat memproses PR ID $id", [
                        'pr_id'             => $id,
                        'user_id'           => $userId,
                        'user_name'         => $userName,
                        'status'            => $request->status,
                        'exception_message' => $e->getMessage(),
                        'file'              => $e->getFile(),
                        'line'              => $e->getLine(),
                        'trace'             => $e->getTraceAsString()
                    ]);
                }
            }

            if ($successCount === 0 && count($errors) > 0) {
                Log::error("WSP PR Bulk Action: Seluruh dokumen gagal diproses", [
                    'user_id'      => $userId,
                    'user_name'    => $userName,
                    'status'       => $request->status,
                    'total_failed' => count($errors),
                    'errors'       => $errors
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses seluruh dokumen (' . count($errors) . ' gagal).',
                    'errors'  => $errors
                ], 422);
            }

            if (count($errors) > 0) {
                Log::warning("WSP PR Bulk Action: Berhasil sebagian dengan catatan", [
                    'user_id'       => $userId,
                    'user_name'     => $userName,
                    'status'        => $request->status,
                    'success_count' => $successCount,
                    'total_failed'  => count($errors),
                    'errors'        => $errors
                ]);

                return response()->json([
                    'success' => true,
                    'partial' => true,
                    'message' => "Berhasil memproses $successCount data. Terjadi " . count($errors) . " kesalahan.",
                    'errors'  => $errors
                ]);
            }

            Log::info("WSP PR Bulk Action: Berhasil seluruhnya", [
                'user_id'       => $userId,
                'user_name'     => $userName,
                'status'        => $request->status,
                'success_count' => $successCount
            ]);

            return response()->json([
                'success' => true,
                'message' => ($successCount === 1 && $lastSuccessMessage)
                    ? $lastSuccessMessage
                    : "Berhasil memproses $successCount data.",
                'errors'  => []
            ]);
        } catch (\Throwable $e) {
            Log::error("WSP PR Bulk Action: Fatal Error", [
                'user_id'           => $userId,
                'user_name'         => $userName,
                'payload'           => $request->except(['ttd']),
                'exception_message' => $e->getMessage(),
                'file'              => $e->getFile(),
                'line'              => $e->getLine(),
                'trace'             => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat memproses bulk action: ' . $e->getMessage(),
                'errors'  => [$e->getMessage()]
            ], 500);
        }
    }

    public function updateItem(Request $request, $itemId)
    {
        $request->validate([
            'qty' => 'required|numeric|min:1',
            'keterangan' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $item = \App\Models\Wsp\purchase_requesition\WspPurchaseRequesitionItemsModel::findOrFail($itemId);

            // Check if PR is still pending
            $pr = WspPurchaseRequesitionModel::findOrFail($item->pr_id);
            if ($pr->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'PR sudah diproses dan tidak dapat diedit.'
                ], 422);
            }

            // Check if current user is allowed to approve (Supervisor/Manager Level 2/3)
            $currentUserId = Auth::id();
            $allowed = $pr->approval()
                ->where('approver_id', $currentUserId)
                ->whereIn('level', [2, 3])
                ->where('status', 'pending')
                ->exists();

            if (!$allowed) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki wewenang untuk mengedit item PR ini.'
                ], 403);
            }

            // Update item
            $item->update([
                'qty' => $request->qty,
                'keterangan' => $request->keterangan,
            ]);

            // If it's a blocked (reservation) item, update the associated reservation as well
            if ($item->jenis === 'blocked') {
                $barang = BarangModel::find($item->barang_id);
                if ($barang) {
                    $reservation = WspStockReservations::where('pr_id', $item->pr_id)
                        ->where('mid_barang', $barang->mid_barang)
                        ->where('status', 'confirmed') // since it is confirmed when stored
                        ->first();
                    if ($reservation) {
                        $reservation->update([
                            'qty' => $request->qty,
                            'keterangan' => $request->keterangan,
                        ]);
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Item berhasil diperbarui.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function sendNotification($pr, $approval)
    {
        if ($approval->level == 5) {
            $level5Users = User::role('level_5_pr')->where('is_active', true)->get();
            $foremanUsers = User::where('jabatan', 'foreman')
                ->where('bagian', 'warehouse_sparepart')
                ->where('is_active', true)
                ->get();
            $allLevel5Users = $level5Users->merge($foremanUsers)->unique('id');

            $url = "/purchase-requesition/approval?level=5";

            foreach ($allLevel5Users as $user) {
                NotificationsModel::create([
                    'user_id' => $user->id,
                    'notifiable_type' => WspPurchaseRequesitionModel::class,
                    'notifiable_id' => $pr->id,
                    'title'   => "Approval PR - {$pr->no_doc}",
                    'message' => "Anda approve sebagai {$approval->role}. PR dari {$pr->requested_by} dept. {$pr->department} menunggu persetujuan Anda",
                    'url'     => $url,
                    'is_read' => false,
                ]);

                if ($user->email) {
                    SendPrApprovalEmail::dispatch(
                        $pr->id,
                        $approval->id,
                        $user->email,
                        $user->nama_lengkap
                    )->afterCommit();
                }
            }

            return;
        }

        if (!$approval->approver_id) return;

        $user = User::find($approval->approver_id);
        if (!$user || !$user->is_active) return;

        $url = "/purchase-requesition/approval?level=" . $approval->level;

        NotificationsModel::create([
            'user_id' => $approval->approver_id,
            'notifiable_type' => WspPurchaseRequesitionModel::class,
            'notifiable_id' => $pr->id,
            'title'   => "Approval PR - {$pr->no_doc}",
            'message' => "Anda approve sebagai {$approval->role}. PR dari {$pr->requested_by} dept. {$pr->department} menunggu persetujuan Anda",
            'url'     => $url,
            'is_read' => false,
        ]);

        if ($user->email) {
            SendPrApprovalEmail::dispatch(
                $pr->id,
                $approval->id,
                $user->email
            )->afterCommit();
        }

        return;
    }

    private function sendRejectionNotification($pr, $approval)
    {
        if (!$pr->user_id) return;

        $user = User::find($pr->user_id);
        if (!$user || !$user->is_active) return;

        $url = "/purchase-requesition/report";

        // Ambil nama approver yang menolak
        $approverName = $approval->approver ? $approval->approver->nama_lengkap : 'Approver';
        $reason = $approval->catatan ? " dengan alasan: \"{$approval->catatan}\"" : "";

        NotificationsModel::create([
            'user_id' => $pr->user_id,
            'notifiable_type' => WspPurchaseRequesitionModel::class,
            'notifiable_id' => $pr->id,
            'title'   => "PR Ditolak - {$pr->no_doc}",
            'message' => "Permintaan PR Anda dengan No. Doc {$pr->no_doc} ditolak oleh {$approverName} ({$approval->role}){$reason}.",
            'url'     => $url,
            'is_read' => false,
        ]);

        if ($user->email) {
            SendPrRejectedEmail::dispatch(
                $pr->id,
                $approval->id,
                $user->email
            )->afterCommit();
        }

        return;
    }

    public function followUpWhatsApp(Request $request, FonnteService $fonnteService)
    {
        $validator = Validator::make($request->all(), [
            'pr_id'       => 'required|exists:wsp_purchase_requesition,id',
            'approval_id' => 'nullable|exists:wsp_purchase_requesition_approval,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $pr = WspPurchaseRequesitionModel::with(['approval.approver'])->findOrFail($request->pr_id);

        // Cari approver terkait
        $targetApproval = null;
        if ($request->filled('approval_id')) {
            $targetApproval = $pr->approval->firstWhere('id', $request->approval_id);
        } else {
            // Ambil approver pending dengan level terendah
            $targetApproval = $pr->approval
                ->where('status', 'pending')
                ->sortBy('level')
                ->first();
        }

        if (!$targetApproval) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ditemukan approver berstatus pending untuk dokumen PR ini.',
            ], 404);
        }

        $approver = $targetApproval->approver;
        $recipientName = $approver ? $approver->nama_lengkap : ($targetApproval->role ?? 'Approver');

        // Ambil target nomor HP resmi dari database user approver
        $targetNoHp = trim($approver ? ($approver->no_hp ?? '') : '');
        $targetNoHp = preg_replace('/[^0-9]/', '', $targetNoHp);

        if (empty($targetNoHp)) {
            return response()->json([
                'success'       => false,
                'empty_hp'      => true,
                'approver_name' => $recipientName,
                'approval_id'   => $targetApproval->id,
                'message'       => "Nomor WhatsApp untuk approver {$recipientName} belum terdaftar di sistem. Silakan hubungi Tim IT atau Admin WSP untuk mendaftarkan nomor telepon.",
            ], 422);
        }

        // Format angka bersih untuk perbandingan anti-spam (standar 62...)
        $cleanPhone = $targetNoHp;
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }

        // 1. Anti-spam: Periksa apakah persetujuan tahap ini sudah di-follow up hari ini
        if ($targetApproval->last_wa_follow_up_at && Carbon::parse($targetApproval->last_wa_follow_up_at)->isToday()) {
            $jam = Carbon::parse($targetApproval->last_wa_follow_up_at)->format('H:i');
            return response()->json([
                'success'            => false,
                'already_sent_today' => true,
                'message'            => "Pengingat persetujuan tahap ini (Level {$targetApproval->level} - {$targetApproval->role}) sudah dikirim hari ini pada pukul {$jam} WIB. Untuk mencegah spam, follow up hanya dapat dikirim maksimal 1 kali sehari.",
            ], 429);
        }

        // 2. Anti-spam: Periksa apakah nomor tujuan yang sama sudah pernah dikirim follow up hari ini
        $todayPhoneLog = WspPrWaLogModel::where('phone_number', $cleanPhone)
            ->whereDate('created_at', Carbon::today())
            ->latest()
            ->first();

        if ($todayPhoneLog) {
            $jam = Carbon::parse($todayPhoneLog->created_at)->format('H:i');
            return response()->json([
                'success'            => false,
                'already_sent_today' => true,
                'message'            => "Nomor WhatsApp ({$targetNoHp}) sudah pernah menerima pesan follow up hari ini pada pukul {$jam} WIB. Untuk mencegah spam, pengiriman ke nomor yang sama dibatasi maksimal 1 kali sehari.",
            ], 429);
        }

        $urlDwm = 'https://tinyurl.com/ApprovalPR';
        $dept = ucwords(str_replace('_', ' ', $pr->department ?? '-'));

        // Pesan otomatis by sistem (Format Formal, Rapi & Elegan)
        $message = "🔔 *PEMBERITAHUAN SISTEM*\n\n"
            . "Yth. *Bapak/Ibu {$recipientName}*,\n\n"
            . "Terdapat dokumen *Purchase Requisition (PR)* yang memerlukan persetujuan (*approval*) Anda:\n\n"
            . "• *No. Dokumen:* `{$pr->no_doc}`\n"
            . "• *Pengaju:* {$pr->requested_by} ({$dept})\n"
            . "• *Tahap:* Level {$targetApproval->level} - {$targetApproval->role}\n\n"
            . "Mohon periksa notifikasi pada email (Inbox/Spam) Anda, atau langsung lakukan persetujuan melalui tautan berikut:\n\n"
            . "*Setujui Sekarang:*\n"
            . "{$urlDwm}\n\n"
            . "Terima kasih atas perhatian dan kerja samanya.\n"
            . "─────────────────\n"
            . "_Sistem PR Online_";

        $sendResult = $fonnteService->sendMessage($targetNoHp, $message);

        if ($sendResult['status']) {
            // Simpan log pengiriman WA
            WspPrWaLogModel::create([
                'pr_id'        => $pr->id,
                'approval_id'  => $targetApproval->id,
                'user_id'      => Auth::id(),
                'phone_number' => $cleanPhone,
                'status'       => 'success',
                'message'      => $message,
            ]);

            // Update timestamp follow up terakhir pada tahap approval
            $targetApproval->update([
                'last_wa_follow_up_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Pesan WhatsApp berhasil dikirim ke {$recipientName} ({$targetNoHp}).",
                'data'    => $sendResult['data'] ?? [],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Gagal mengirim pesan WhatsApp: ' . ($sendResult['message'] ?? 'Terjadi kesalahan pengiriman'),
            'raw'     => $sendResult['raw'] ?? null,
        ], 500);
    }

    public function reportIndex()
    {
        $user = Auth::user();
        $userDept = strtolower(trim($user->departemen ?? ''));
        $isAdmin = $user->hasRole('super-admin')
            || $user->hasRole('admin')
            || $user->hasPermission('super-admin')
            || in_array($userDept, ['admin', 'super-admin'])
            || str_contains(strtolower($user->username ?? ''), 'admin')
            || strtolower(trim($user->jabatan ?? '')) === 'admin';

        $canViewAll = $isAdmin;

        $departments = [];
        if ($canViewAll) {
            $departments = WspPurchaseRequesitionModel::whereNotNull('department')
                ->where('department', '!=', '')
                ->distinct()
                ->pluck('department')
                ->sort()
                ->values();
        }

        return view('wsp.purchase_requesition.report', compact('departments', 'userDept', 'canViewAll'));
    }

    private function buildReportPRQuery(Request $request)
    {
        $user = Auth::user();
        $userDept = strtolower(trim($user->departemen ?? ''));
        $isAdmin = $user->hasRole('super-admin')
            || $user->hasRole('admin')
            || $user->hasPermission('super-admin')
            || in_array($userDept, ['admin', 'super-admin'])
            || str_contains(strtolower($user->username ?? ''), 'admin')
            || strtolower(trim($user->jabatan ?? '')) === 'admin';

        $canViewAll = $isAdmin;

        $query = WspPurchaseRequesitionItemsModel::with([
            'pr' => function ($q) {
                $q->with([
                    'user:id,nama_lengkap,departemen',
                    'approval' => function ($appQ) {
                        $appQ->with('approver:id,nama_lengkap,departemen,jabatan')
                            ->orderBy('level', 'asc');
                    }
                ]);
            },
            'barang:id,mid_barang,nama_barang,uom',
            'approval.approval'
        ])->whereHas('pr');

        // Jika bukan admin: kunci data sesuai departemen user masing-masing
        if (!$canViewAll) {
            $query->whereHas('pr', function ($q) use ($user, $userDept) {
                if ($userDept !== '') {
                    $q->where(function ($sub) use ($user, $userDept) {
                        $sub->whereRaw('LOWER(TRIM(department)) = ?', [$userDept])
                            ->orWhere('user_id', $user->id);
                    });
                } else {
                    $q->where('user_id', $user->id);
                }
            });
        } else {
            // Khusus Admin: default all dept, atau filter departemen tertentu jika dipilih
            if ($request->filled('departemen') && $request->departemen !== 'all') {
                $dept = strtolower(trim($request->departemen));
                $query->whereHas('pr', function ($q) use ($dept) {
                    $q->whereRaw('LOWER(TRIM(department)) = ?', [$dept]);
                });
            }
        }

        // Filter: Tanggal PR (start_date & end_date)
        if ($request->filled('start_date')) {
            $query->whereHas('pr', function ($q) use ($request) {
                $q->whereDate('pr_date', '>=', $request->start_date);
            });
        }
        if ($request->filled('end_date')) {
            $query->whereHas('pr', function ($q) use ($request) {
                $q->whereDate('pr_date', '<=', $request->end_date);
            });
        }

        // Filter: Status Dokumen PR
        if ($request->filled('status_pr') && $request->status_pr !== 'all') {
            $statusPr = $request->status_pr;
            if ($statusPr === 'rejected') {
                $query->whereHas('pr', function ($q) {
                    $q->where('status', 'rejected');
                });
            } elseif ($statusPr === 'approved') {
                $query->whereHas('pr', function ($q) {
                    $q->whereIn('status', ['approved', 'finished']);
                });
            } elseif ($statusPr === 'finished') {
                $query->whereHas('pr', function ($q) {
                    $q->where('status', 'finished');
                });
            } elseif ($statusPr === 'pending') {
                $query->whereHas('pr', function ($q) {
                    $q->where('status', 'pending');
                });
            } elseif (in_array((string)$statusPr, ['1', '2', '3', '4', '5'])) {
                $level = (int)$statusPr;
                $query->whereHas('pr', function ($q) use ($level) {
                    $q->where('status', '!=', 'rejected')
                        ->whereRaw("COALESCE((
                            SELECT MAX(level) 
                            FROM wsp_purchase_requesition_approval 
                            WHERE wsp_purchase_requesition_approval.pr_id = wsp_purchase_requesition.id 
                              AND wsp_purchase_requesition_approval.status = 'approved'
                        ), 1) = ?", [$level]);
                });
            } elseif (str_starts_with($statusPr, 'pending_lvl_')) {
                $pendingLevel = (int)str_replace('pending_lvl_', '', $statusPr);
                $query->whereHas('pr', function ($q) use ($pendingLevel) {
                    $q->where('status', 'pending')
                        ->whereRaw("COALESCE((
                            SELECT MIN(level)
                            FROM wsp_purchase_requesition_approval
                            WHERE wsp_purchase_requesition_approval.pr_id = wsp_purchase_requesition.id
                              AND wsp_purchase_requesition_approval.status = 'pending'
                        ), 0) = ?", [$pendingLevel]);
                });
            }
        }

        // Filter: Status Item
        if ($request->filled('status_item') && $request->status_item !== 'all') {
            $statusItem = $request->status_item;
            if ($statusItem === 'approved') {
                $query->where('status', 1);
            } elseif ($statusItem === 'rejected') {
                $query->where('status', 0);
            } elseif ($statusItem === 'pending') {
                $query->whereNull('status');
            }
        }

        // Filter: Tipe Item (pr / blocked)
        if ($request->filled('tipe_item') && $request->tipe_item !== 'all') {
            $query->where('jenis', $request->tipe_item);
        }

        // Filter: Kategori PR (Barang / Jasa)
        if ($request->filled('kategori_pr') && $request->kategori_pr !== 'all') {
            $kategori = $request->kategori_pr;
            $query->whereHas('pr', function ($q) use ($kategori) {
                $q->where('jenis', $kategori);
            });
        }

        // Filter: MID spesifik
        if ($request->filled('mid')) {
            $mid = trim($request->mid);
            $query->whereHas('barang', function ($q) use ($mid) {
                $q->where('mid_barang', 'like', "%{$mid}%");
            });
        }

        // Filter: Nama Barang spesifik
        if ($request->filled('nama_barang')) {
            $nama = trim($request->nama_barang);
            $query->where(function ($q) use ($nama) {
                $q->whereHas('barang', function ($b) use ($nama) {
                    $b->where('nama_barang', 'like', "%{$nama}%");
                })->orWhere('desc', 'like', "%{$nama}%");
            });
        }

        // Filter: Search universal
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('pr', function ($prQ) use ($search) {
                    $prQ->where('no_doc', 'like', "%{$search}%")
                        ->orWhere('pr_number', 'like', "%{$search}%")
                        ->orWhere('requested_by', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('no_io', 'like', "%{$search}%")
                        ->orWhere('detail_jenis', 'like', "%{$search}%");
                })
                    ->orWhere('desc', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('alasan', 'like', "%{$search}%")
                    ->orWhereHas('barang', function ($bQ) use ($search) {
                        $bQ->where('mid_barang', 'like', "%{$search}%")
                            ->orWhere('nama_barang', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    public function getReportPRData(Request $request)
    {
        $query = $this->buildReportPRQuery($request);

        // Summary KPI statistics
        $summaryQuery = clone $query;
        $totalItems = $summaryQuery->count();
        $totalQty = (float)$summaryQuery->sum('qty');
        $totalDocs = (clone $query)->distinct('pr_id')->count('pr_id');
        $totalPRType = (clone $query)->where('jenis', 'pr')->count();
        $totalReservationType = (clone $query)->where('jenis', 'blocked')->count();

        $totalApprovedDocs = (clone $query)->whereHas('pr', function ($q) {
            $q->whereIn('status', ['approved', 'finished']);
        })->distinct('pr_id')->count('pr_id');

        $totalPendingDocs = (clone $query)->whereHas('pr', function ($q) {
            $q->where('status', 'pending');
        })->distinct('pr_id')->count('pr_id');

        $totalRejectedDocs = (clone $query)->whereHas('pr', function ($q) {
            $q->where('status', 'rejected');
        })->distinct('pr_id')->count('pr_id');

        // Sorting
        $sortBy = $request->input('sort_by', 'pr_date');
        $sortDir = strtolower($request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'pr_date') {
            $query->orderBy(
                WspPurchaseRequesitionModel::select('pr_date')
                    ->whereColumn('wsp_purchase_requesition.id', 'wsp_purchase_requesition_items.pr_id'),
                $sortDir
            )->orderBy('id', $sortDir);
        } elseif ($sortBy === 'no_doc') {
            $query->orderBy(
                WspPurchaseRequesitionModel::select('no_doc')
                    ->whereColumn('wsp_purchase_requesition.id', 'wsp_purchase_requesition_items.pr_id'),
                $sortDir
            );
        } elseif ($sortBy === 'pr_number') {
            $query->orderBy(
                WspPurchaseRequesitionModel::select('pr_number')
                    ->whereColumn('wsp_purchase_requesition.id', 'wsp_purchase_requesition_items.pr_id'),
                $sortDir
            );
        } elseif ($sortBy === 'department') {
            $query->orderBy(
                WspPurchaseRequesitionModel::select('department')
                    ->whereColumn('wsp_purchase_requesition.id', 'wsp_purchase_requesition_items.pr_id'),
                $sortDir
            );
        } elseif ($sortBy === 'requested_by') {
            $query->orderBy(
                WspPurchaseRequesitionModel::select('requested_by')
                    ->whereColumn('wsp_purchase_requesition.id', 'wsp_purchase_requesition_items.pr_id'),
                $sortDir
            );
        } elseif ($sortBy === 'qty') {
            $query->orderBy('qty', $sortDir);
        } elseif ($sortBy === 'jenis') {
            $query->orderBy('jenis', $sortDir);
        } else {
            $query->orderBy('id', $sortDir);
        }

        $perPage = min(max((int)$request->input('per_page', 25), 5), 250);
        $paginated = $query->paginate($perPage);

        // Map and enrich data for frontend
        $items = $paginated->getCollection()->map(function ($item) {
            $pr = $item->pr;
            $barang = $item->barang;

            // Current PR Stage info
            $currentStage = 'Pending';
            $pendingApproverName = null;
            $pendingRole = null;
            $pendingApprovalId = null;
            $lastWaDate = null;
            $waSentToday = false;

            if ($pr) {
                if ($pr->status === 'rejected') {
                    $currentStage = 'Rejected';
                } elseif ($pr->status === 'finished') {
                    $currentStage = 'Finished';
                } else {
                    $pendingApp = $pr->approval->firstWhere('status', 'pending');
                    if ($pendingApp) {
                        $currentStage = "Level {$pendingApp->level} - {$pendingApp->role}";
                        $pendingRole = $pendingApp->role;
                        $pendingApprovalId = $pendingApp->id;
                        $pendingApproverName = $pendingApp->approver->nama_lengkap ?? '-';
                        if ($pendingApp->last_wa_follow_up_at) {
                            $lastWaDate = Carbon::parse($pendingApp->last_wa_follow_up_at)->format('d/m/Y H:i');
                            $waSentToday = Carbon::parse($pendingApp->last_wa_follow_up_at)->isToday();
                        }
                    } else {
                        $currentStage = ($pr->status === 'approved') ? 'Approved' : 'Finished';
                    }
                }
            }

            // Approvals array
            $approvalsData = [];
            if ($pr && $pr->approval) {
                foreach ($pr->approval->sortBy('level') as $app) {
                    $approvalsData[] = [
                        'id' => $app->id,
                        'level' => $app->level,
                        'role' => $app->role,
                        'status' => $app->status ?? 'pending',
                        'approver_name' => $app->approver->nama_lengkap ?? '-',
                        'action_at' => $app->action_at ? Carbon::parse($app->action_at)->format('d/m/Y H:i') : null,
                        'catatan' => $app->catatan,
                        'ttd' => $app->ttd ? asset('storage/' . $app->ttd) : null,
                        'last_wa_follow_up_at' => $app->last_wa_follow_up_at ? Carbon::parse($app->last_wa_follow_up_at)->format('d/m/Y H:i') : null,
                    ];
                }
            }

            // Item approval details (Manager User, Manager WH)
            $itemApprovalsData = [];
            if ($item->approval) {
                foreach ($item->approval as $ia) {
                    $itemApprovalsData[] = [
                        'id' => $ia->id,
                        'status' => $ia->status,
                        'catatan' => $ia->catatan,
                        'role' => $ia->approval->role ?? '-',
                    ];
                }
            }

            return [
                'id' => $item->id,
                'pr_id' => $item->pr_id,
                'pr_date' => $pr ? ($pr->pr_date ? Carbon::parse($pr->pr_date)->format('d/m/Y') : '-') : '-',
                'pr_date_raw' => $pr ? $pr->pr_date : null,
                'no_doc' => $pr->no_doc ?? '-',
                'pr_number' => $item->pr_number ?? $pr->pr_number ?? '-',
                'department' => $pr ? strtoupper(str_replace('_', ' ', $pr->department ?? '')) : '-',
                'requested_by' => $pr->requested_by ?? '-',
                'kategori_pr' => $pr->jenis ?? 'Barang',
                'detail_jenis' => $pr->detail_jenis ?? '-',
                'no_io' => $pr->no_io ?? '-',
                'pr_status' => $pr->status ?? 'pending',
                'current_stage' => $currentStage,
                'pending_approval_id' => $pendingApprovalId,
                'pending_approver_name' => $pendingApproverName,
                'pending_role' => $pendingRole,
                'last_wa_date' => $lastWaDate,
                'wa_sent_today' => $waSentToday,
                'barang_id' => $item->barang_id,
                'mid_barang' => $barang->mid_barang ?? '-',
                'nama_barang' => $barang->nama_barang ?? $item->desc ?? '-',
                'desc' => $item->desc ?? null,
                'qty' => (float)$item->qty,
                'uom' => $barang->uom ?? 'PCS',
                'tipe_item' => $item->jenis === 'blocked' ? 'Reservasi' : 'PR',
                'tipe_item_raw' => $item->jenis,
                'alasan' => $item->alasan ?? '-',
                'keterangan' => $item->keterangan ?? '-',
                'status_item' => $item->status === 1 ? 'approved' : ($item->status === 0 ? 'rejected' : 'pending'),
                'created_at' => $item->created_at ? Carbon::parse($item->created_at)->format('d/m/Y H:i') : '-',
                'approvals' => $approvalsData,
                'item_approvals' => $itemApprovalsData,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $paginated->currentPage(),
                'data' => $items,
                'from' => $paginated->firstItem(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'to' => $paginated->lastItem(),
                'total' => $paginated->total(),
            ],
            'summary' => [
                'total_items' => $totalItems,
                'total_qty' => $totalQty,
                'total_docs' => $totalDocs,
                'total_pr_type' => $totalPRType,
                'total_reservation_type' => $totalReservationType,
                'total_approved_docs' => $totalApprovedDocs,
                'total_pending_docs' => $totalPendingDocs,
                'total_rejected_docs' => $totalRejectedDocs,
            ]
        ]);
    }

    public function exportReportPR(Request $request)
    {
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '512M');

        $query = $this->buildReportPRQuery($request);

        // Sorting by pr_date desc
        $query->orderBy(
            WspPurchaseRequesitionModel::select('pr_date')
                ->whereColumn('wsp_purchase_requesition.id', 'wsp_purchase_requesition_items.pr_id'),
            'desc'
        )->orderBy('id', 'desc');

        $items = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report Detail PR');

        // Main Title
        $sheet->setCellValue('A1', 'LAPORAN DETAIL PURCHASE REQUISITION (PR)');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF1E3A8A'));
        $sheet->mergeCells('A1:R1');

        $periodeText = 'Semua Tanggal';
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $periodeText = Carbon::parse($request->start_date)->format('d/m/Y') . ' s/d ' . Carbon::parse($request->end_date)->format('d/m/Y');
        } elseif ($request->filled('start_date')) {
            $periodeText = 'Mulai ' . Carbon::parse($request->start_date)->format('d/m/Y');
        } elseif ($request->filled('end_date')) {
            $periodeText = 'Sampai ' . Carbon::parse($request->end_date)->format('d/m/Y');
        }

        $deptText = ($request->filled('departemen') && $request->departemen !== 'all') ? strtoupper($request->departemen) : 'Semua Departemen';
        $statusText = ($request->filled('status_pr') && $request->status_pr !== 'all') ? strtoupper($request->status_pr) : 'Semua Status PR';

        $sheet->setCellValue('A2', "Periode: {$periodeText} | Dept: {$deptText} | Status: {$statusText}");
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF4B5563'));
        $sheet->mergeCells('A2:R2');

        $headers = [
            'A' => 'No',
            'B' => 'Tanggal PR',
            'C' => 'No. Dokumen',
            'D' => 'No. PR',
            'E' => 'Departemen',
            'F' => 'Peminta',
            'G' => 'Kategori PR',
            'H' => 'No. IO',
            'I' => 'MID Barang',
            'J' => 'Nama Barang / Deskripsi',
            'K' => 'Tipe Item',
            'L' => 'Qty',
            'M' => 'Satuan (UOM)',
            'N' => 'Alasan Pengajuan',
            'O' => 'Keterangan Item',
            'P' => 'Status PR',
            'Q' => 'Tahap Approval',
            'R' => 'Tanggal Dibuat',
        ];

        $headerRow = 4;
        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . $headerRow, $title);
            $sheet->getStyle($col . $headerRow)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
            $sheet->getStyle($col . $headerRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E3A8A'); // Navy Blue
            $sheet->getStyle($col . $headerRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(28);

        $currentRow = $headerRow + 1;
        $no = 1;
        $totalQtySum = 0;

        if ($items->isEmpty()) {
            $sheet->setCellValue('A' . $currentRow, 'Tidak ada data item Purchase Requisition sesuai filter.');
            $sheet->mergeCells("A{$currentRow}:R{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$currentRow}")->getFont()->setItalic(true);
            $currentRow++;
        } else {
            foreach ($items as $item) {
                $pr = $item->pr;
                $barang = $item->barang;

                $stage = 'Pending';
                if ($pr) {
                    if ($pr->status === 'rejected') {
                        $stage = 'Rejected';
                    } elseif ($pr->status === 'finished') {
                        $stage = 'Finished';
                    } else {
                        $pendingApp = $pr->approval->firstWhere('status', 'pending');
                        if ($pendingApp) {
                            $stage = "Level {$pendingApp->level} - {$pendingApp->role}";
                        } else {
                            $stage = ($pr->status === 'approved') ? 'Approved' : 'Finished';
                        }
                    }
                }

                $qty = (float)$item->qty;
                $totalQtySum += $qty;

                $sheet->setCellValue('A' . $currentRow, $no++);
                $sheet->setCellValue('B' . $currentRow, $pr && $pr->pr_date ? Carbon::parse($pr->pr_date)->format('d/m/Y') : '-');
                $sheet->setCellValue('C' . $currentRow, $pr->no_doc ?? '-');
                $sheet->setCellValue('D' . $currentRow, $pr->pr_number ?? '-');
                $sheet->setCellValue('E' . $currentRow, $pr ? strtoupper(str_replace('_', ' ', $pr->department ?? '')) : '-');
                $sheet->setCellValue('F' . $currentRow, $pr->requested_by ?? '-');
                $sheet->setCellValue('G' . $currentRow, $pr->jenis ?? 'Barang');
                $sheet->setCellValue('H' . $currentRow, $pr->no_io ?? '-');
                $sheet->setCellValue('I' . $currentRow, $barang->mid_barang ?? '-');
                $sheet->setCellValue('J' . $currentRow, $barang->nama_barang ?? $item->desc ?? '-');
                $sheet->setCellValue('K' . $currentRow, $item->jenis === 'blocked' ? 'Reservasi' : 'PR');
                $sheet->setCellValue('L' . $currentRow, $qty);
                $sheet->setCellValue('M' . $currentRow, $barang->uom ?? 'PCS');
                $sheet->setCellValue('N' . $currentRow, $item->alasan ?? '-');
                $sheet->setCellValue('O' . $currentRow, $item->keterangan ?? '-');
                $sheet->setCellValue('P' . $currentRow, $pr ? strtoupper($pr->status) : '-');
                $sheet->setCellValue('Q' . $currentRow, $stage);
                $sheet->setCellValue('R' . $currentRow, $item->created_at ? Carbon::parse($item->created_at)->format('d/m/Y H:i') : '-');

                // Alignments
                $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('C' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('G' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('I' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('K' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('L' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle('M' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('P' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('R' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Alternating row background
                if ($currentRow % 2 === 0) {
                    $sheet->getStyle("A{$currentRow}:R{$currentRow}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFF8FAFC');
                }

                $currentRow++;
            }

            // Total summary row
            $sheet->setCellValue('A' . $currentRow, 'TOTAL');
            $sheet->mergeCells("A{$currentRow}:K{$currentRow}");
            $sheet->setCellValue('L' . $currentRow, $totalQtySum);
            $sheet->getStyle("A{$currentRow}:R{$currentRow}")->getFont()->setBold(true);
            $sheet->getStyle("A{$currentRow}:R{$currentRow}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE2E8F0');
            $sheet->getStyle('A' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('L' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $currentRow++;
        }

        // Borders
        $sheet->getStyle("A4:R" . ($currentRow - 1))->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFCBD5E1'));

        // Auto size columns
        foreach (range('A', 'R') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Report_Detail_PR_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
