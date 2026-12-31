<?php

namespace App\Http\Controllers\Wsp\mrp;

use App\Http\Controllers\Controller;
use App\Jobs\SendMrpApprovalEmail;
use App\Jobs\SendMrpNeedReviewEmail;
use App\Models\User;
use App\Models\NotificationsModel;
use App\Models\Wsp\BarangModel;
use App\Models\Wsp\mrp\WspMrpApprovalConfigModel;
use App\Models\Wsp\mrp\WspMrpApprovalModel;
use App\Models\Wsp\mrp\WspMrpItemApprovalModel;
use App\Models\Wsp\mrp\WspMrpLogModel;
use App\Models\Wsp\mrp\WspMrpMasterModel;
use App\Models\Wsp\mrp\WspMrpMonthlyRecordModel;
use App\Models\Wsp\mrp\WspMrpReservationModel;
use App\Models\Wsp\mrp\WspMrpPrModel;
use App\Models\Wsp\mrp\WspMrpRequestItemModel;
use App\Models\Wsp\mrp\WspMrpRequestModel;
use App\Models\UserSignatureModel;
use App\Models\Master\MasterDepartemenModel;
use App\Models\Master\MasterBagianModel;
use App\Models\Master\MasterJabatanModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class WspMrpController extends Controller
{
    // ==========================================
    // 1. MASTER MRP (MONITORING & COMPARING)
    // ==========================================

    public function masterIndex()
    {
        $departemens = WspMrpMasterModel::select('departemen')->distinct()->pluck('departemen');
        return view('wsp.mrp.master', compact('departemens'));
    }

    public function getMasterData(Request $request)
    {
        $window = $this->getRolling3MonthWindow();
        $resDateFilterSql = $window['has_data']
            ? " AND wsp_mrp_reservations.pstng_date BETWEEN '{$window['start_date']}' AND '{$window['end_date']}'"
            : '';

        $query = WspMrpMasterModel::select(
            'mid',
            DB::raw('MAX(deskripsi) as deskripsi'),
            DB::raw('MAX(uom) as uom'),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%produksi%' OR LOWER(departemen) = 'prd' THEN qty_mrp ELSE 0 END) as qty_produksi"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%quality%' OR LOWER(departemen) LIKE '%qc%' THEN qty_mrp ELSE 0 END) as qty_qc"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) = 'epr' OR (LOWER(departemen) LIKE '%engineer%' AND (LOWER(COALESCE(bagian, '')) LIKE '%production%' OR LOWER(COALESCE(bagian, '')) IN ('epr', 'mec'))) THEN qty_mrp ELSE 0 END) as qty_epr"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) = 'eut' OR (LOWER(departemen) LIKE '%engineer%' AND NOT (LOWER(COALESCE(bagian, '')) LIKE '%production%' OR LOWER(COALESCE(bagian, '')) IN ('epr', 'mec'))) THEN qty_mrp ELSE 0 END) as qty_eut"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%warehouse%' OR LOWER(departemen) IN ('wrh', 'wsp', 'wfg', 'wrm', 'wcp') THEN qty_mrp ELSE 0 END) as qty_wrh"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%hr%' OR LOWER(departemen) LIKE '%ga%' OR LOWER(departemen) IN ('hrg', 'hrd') THEN qty_mrp ELSE 0 END) as qty_hrg"),
            DB::raw('SUM(qty_mrp) as total_mrp_month'),
            DB::raw('(SUM(qty_mrp) * 3) as total_mrp_3month'),
            DB::raw("COALESCE(MAX(usage_3m), (SELECT SUM(quantity) FROM wsp_mrp_reservations WHERE wsp_mrp_reservations.material = wsp_mrp_master.mid{$resDateFilterSql})) as usage_3month"),
            DB::raw('MAX(notes) as notes'),
            DB::raw('MAX(last_pr_number) as last_pr_number'),
            DB::raw('MAX(last_pr_date) as last_pr_date'),
            DB::raw('COUNT(DISTINCT departemen) as total_departemen'),
            DB::raw("GROUP_CONCAT(DISTINCT departemen SEPARATOR ', ') as list_departemen"),
            DB::raw("CASE WHEN SUM(CASE WHEN status_health = 'need_review' THEN 1 ELSE 0 END) > 0 THEN 'need_review' ELSE 'healthy' END as aggregate_health"),
            DB::raw("CASE WHEN SUM(CASE WHEN has_reservation_3m = 1 THEN 1 ELSE 0 END) > 0 THEN 1 ELSE 0 END as aggregate_reservation"),
            DB::raw('MAX(updated_at) as last_updated_at')
        );

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('mid', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('departemen')) {
            $departemen = strtolower($request->departemen);
            $query->whereIn('mid', function ($sq) use ($departemen) {
                $sq->select('mid')->from('wsp_mrp_master');
                if ($departemen === 'produksi') {
                    $sq->where(function ($q) {
                        $q->whereRaw("LOWER(departemen) LIKE '%produksi%'")->orWhereRaw("LOWER(departemen) = 'prd'");
                    });
                } elseif ($departemen === 'qc') {
                    $sq->where(function ($q) {
                        $q->whereRaw("LOWER(departemen) LIKE '%quality%'")->orWhereRaw("LOWER(departemen) LIKE '%qc%'");
                    });
                } elseif ($departemen === 'epr') {
                    $sq->where(function ($q) {
                        $q->whereRaw("LOWER(departemen) = 'epr'")
                            ->orWhere(function ($qe) {
                                $qe->whereRaw("LOWER(departemen) LIKE '%engineer%'")
                                    ->where(function ($qp) {
                                        $qp->whereRaw("LOWER(COALESCE(bagian, '')) LIKE '%production%'")
                                            ->orWhereRaw("LOWER(COALESCE(bagian, '')) IN ('epr', 'mec')");
                                    });
                            });
                    });
                } elseif ($departemen === 'eut') {
                    $sq->where(function ($q) {
                        $q->whereRaw("LOWER(departemen) = 'eut'")
                            ->orWhere(function ($qe) {
                                $qe->whereRaw("LOWER(departemen) LIKE '%engineer%'")
                                    ->whereRaw("NOT (LOWER(COALESCE(bagian, '')) LIKE '%production%' OR LOWER(COALESCE(bagian, '')) IN ('epr', 'mec'))");
                            });
                    });
                } elseif ($departemen === 'wrh') {
                    $sq->where(function ($q) {
                        $q->whereRaw("LOWER(departemen) LIKE '%warehouse%'")->orWhereRaw("LOWER(departemen) IN ('wrh', 'wsp', 'wfg', 'wrm', 'wcp')");
                    });
                } elseif ($departemen === 'hrg') {
                    $sq->where(function ($q) {
                        $q->whereRaw("LOWER(departemen) LIKE '%hr%'")->orWhereRaw("LOWER(departemen) LIKE '%ga%'")->orWhereRaw("LOWER(departemen) IN ('hrg', 'hrd')");
                    });
                } else {
                    $sq->whereRaw("LOWER(departemen) = ?", [$departemen]);
                }
            });
        }

        if ($request->filled('status_health')) {
            $health = $request->status_health;
            if ($health === 'need_review') {
                $query->whereIn('mid', function ($sq) {
                    $sq->select('mid')
                        ->from('wsp_mrp_master')
                        ->where('status_health', 'need_review');
                });
            } elseif ($health === 'healthy') {
                $query->whereNotIn('mid', function ($sq) {
                    $sq->select('mid')
                        ->from('wsp_mrp_master')
                        ->where('status_health', 'need_review');
                });
            }
        }

        $query->groupBy('mid');

        $summaryRow = DB::query()
            ->fromSub((clone $query), 'mrp_agg')
            ->selectRaw("
                COUNT(*) as total_items,
                COALESCE(SUM(total_mrp_month), 0) as sum_mrp_month,
                COALESCE(SUM(total_mrp_3month), 0) as sum_mrp_3month,
                SUM(CASE WHEN aggregate_health = 'healthy' THEN 1 ELSE 0 END) as healthy_count,
                SUM(CASE WHEN aggregate_health = 'need_review' THEN 1 ELSE 0 END) as need_review_count
            ")
            ->first();

        $data = $query->orderBy('mid', 'asc')->paginate($request->per_page ?? 15);

        // Lampirkan rincian kepemilikan departemen untuk setiap MID di halaman aktif
        $mids = collect($data->items())->pluck('mid')->toArray();
        if (!empty($mids)) {
            $deptDetails = WspMrpMasterModel::with(['user:id,nama_lengkap,username'])
                ->whereIn('mid', $mids)
                ->orderBy('departemen', 'asc')
                ->get()
                ->groupBy('mid');

            $data->getCollection()->transform(function ($item) use ($deptDetails) {
                $item->departments = $deptDetails->get($item->mid) ?? [];
                return $item;
            });
        }

        return response()->json([
            'success' => true,
            'summary' => [
                'total_items'       => (int) ($summaryRow->total_items ?? 0),
                'sum_mrp_month'     => (float) ($summaryRow->sum_mrp_month ?? 0),
                'sum_mrp_3month'    => (float) ($summaryRow->sum_mrp_3month ?? 0),
                'healthy_count'     => (int) ($summaryRow->healthy_count ?? 0),
                'need_review_count' => (int) ($summaryRow->need_review_count ?? 0),
            ],
            'data' => $data,
        ]);
    }

    public function uploadMaster(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt'
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        DB::beginTransaction();
        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (empty($rows)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File Excel kosong atau tidak terbaca.'
                ], 422);
            }

            // Cari baris header
            $headerRowIdx = null;
            $colMap = [];
            foreach ($rows as $rIdx => $row) {
                $rowLower = array_map(function ($val) {
                    return strtolower(trim((string)$val));
                }, $row);

                if (in_array('mid', $rowLower) || in_array('material', $rowLower) || in_array('material description', $rowLower)) {
                    $headerRowIdx = $rIdx;
                    foreach ($rowLower as $colLetter => $headerName) {
                        if ($headerName === 'mid' || $headerName === 'material') {
                            $colMap['mid'] = $colLetter;
                        } elseif ($headerName === 'material description' || $headerName === 'deskripsi' || $headerName === 'short text') {
                            $colMap['deskripsi'] = $colLetter;
                        } elseif ($headerName === 'uom' || $headerName === 'un' || $headerName === 'satuan') {
                            $colMap['uom'] = $colLetter;
                        } elseif ($headerName === 'produksi') {
                            $colMap['produksi'] = $colLetter;
                        } elseif ($headerName === 'qc' || str_contains($headerName, 'quality')) {
                            $colMap['qc'] = $colLetter;
                        } elseif ($headerName === 'epr') {
                            $colMap['epr'] = $colLetter;
                        } elseif ($headerName === 'eut') {
                            $colMap['eut'] = $colLetter;
                        } elseif ($headerName === 'wrh' || str_contains($headerName, 'warehouse')) {
                            $colMap['wrh'] = $colLetter;
                        } elseif ($headerName === 'hrg' || str_contains($headerName, 'hrd') || str_contains($headerName, 'hrga')) {
                            $colMap['hrg'] = $colLetter;
                        } elseif (str_contains($headerName, 'notes') || str_contains($headerName, 'catatan')) {
                            $colMap['notes'] = $colLetter;
                        }
                    }
                    break;
                }
            }

            if (!$headerRowIdx || !isset($colMap['mid'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format file tidak sesuai. Header kolom MID atau Material tidak ditemukan.'
                ], 422);
            }

            $importedCount = 0;
            // Mapping departemen & bagian persis instruksi:
            // produksi = produksi
            // qc = quality control
            // epr = Engineering -> bagian Engineering Production
            // eut = Engineering -> selain bagian epr
            // wrh = warehouse
            // hrg = hrga / hrd
            $deptMapping = [
                'produksi' => ['departemen' => 'produksi', 'bagian' => 'produksi'],
                'qc'       => ['departemen' => 'quality_control', 'bagian' => 'quality_control'],
                'epr'      => ['departemen' => 'engineering', 'bagian' => 'engineering_production'],
                'eut'      => ['departemen' => 'engineering', 'bagian' => 'engineering_utility'],
                'wrh'      => ['departemen' => 'warehouse', 'bagian' => 'warehouse'],
                'hrg'      => ['departemen' => 'hrga', 'bagian' => 'hrga'],
            ];

            foreach ($rows as $rIdx => $row) {
                if ($rIdx <= $headerRowIdx) continue;

                $mid = trim((string)($row[$colMap['mid']] ?? ''));
                if (empty($mid) || strtolower($mid) === 'mid') continue;

                $deskripsi = isset($colMap['deskripsi']) ? trim((string)($row[$colMap['deskripsi']] ?? '')) : '';
                $uom = isset($colMap['uom']) ? strtoupper(trim((string)($row[$colMap['uom']] ?? 'PCS'))) : 'PCS';
                $notes = isset($colMap['notes']) ? trim((string)($row[$colMap['notes']] ?? '')) : null;
                if ($notes === '#N/A' || $notes === 'N/A' || $notes === '') $notes = null;

                if (empty($deskripsi)) {
                    $barang = BarangModel::where('mid_barang', $mid)->first();
                    if ($barang) {
                        $deskripsi = $barang->nama_barang;
                        if (empty($uom) || $uom === 'PCS') $uom = $barang->satuan_barang ?: 'PCS';
                    } else {
                        $deskripsi = 'Item ' . $mid;
                    }
                }

                $hasAnyDeptQty = false;
                foreach ($deptMapping as $dKey => $dInfo) {
                    if (isset($colMap[$dKey])) {
                        $rawQty = $row[$colMap[$dKey]] ?? 0;
                        $qty = $this->parseQuantityValue($rawQty, $uom);
                        if ($qty > 0) {
                            $hasAnyDeptQty = true;
                            WspMrpMasterModel::updateOrCreate(
                                [
                                    'mid' => $mid,
                                    'departemen' => $dInfo['departemen'],
                                    'bagian' => $dInfo['bagian']
                                ],
                                [
                                    'deskripsi' => $deskripsi,
                                    'uom' => $uom,
                                    'qty_mrp' => $qty,
                                    'notes' => $notes,
                                    'status_health' => 'healthy',
                                    'last_updated_by' => Auth::id()
                                ]
                            );
                        }
                    }
                }

                // Jika semua departemen bernilai 0, buat baris default pada 'warehouse'
                if (!$hasAnyDeptQty) {
                    WspMrpMasterModel::updateOrCreate(
                        ['mid' => $mid, 'departemen' => 'warehouse', 'bagian' => 'warehouse'],
                        [
                            'deskripsi' => $deskripsi,
                            'uom' => $uom,
                            'qty_mrp' => 0,
                            'notes' => $notes,
                            'status_health' => 'need_review',
                            'last_updated_by' => Auth::id()
                        ]
                    );
                }

                $importedCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Berhasil mengimpor/memperbarui {$importedCount} MID pada Master MRP."
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Upload Master Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimpor file Master MRP: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadMasterTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Master MRP');

        $headers = [
            'A1' => 'NO',
            'B1' => 'MID',
            'C1' => 'Material Description',
            'D1' => 'Uom',
            'E1' => 'produksi',
            'F1' => 'qc',
            'G1' => 'epr',
            'H1' => 'eut',
            'I1' => 'wrh',
            'J1' => 'hrg',
            'K1' => 'total mrp/ month',
            'L1' => 'total mrp/ 3 month',
            'M1' => 'Usage 3 month',
            'N1' => 'Notes'
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        // Styling headers bersih tanpa warna-warni
        $sheet->getStyle('A1:N1')->getFont()->setBold(true);
        $sheet->getStyle('A1:N1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:N1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('F2F2F2');

        // Sample Data rows tanpa kolom ITE
        $samples = [
            [1, '60015950', 'PN9000008791 LOAD ROLLER 84X84', 'PCS', 6, 0, 0, 0, 4, 0, '=SUM(E2:J2)', '=K2*3', '#N/A', '#N/A'],
            [2, '60015995', 'PN9000009515 DRIVE WHEEL', 'PCS', 2, 0, 0, 0, 1, 0, '=SUM(E3:J3)', '=K3*3', '#N/A', '#N/A'],
            [3, '60015959', 'PN1000403008 CASTOR 100X40', 'PCS', 24, 0, 0, 0, 2, 0, '=SUM(E4:J4)', '=K4*3', '#N/A', '#N/A'],
        ];

        $rowNum = 2;
        foreach ($samples as $row) {
            $colLetter = 'A';
            foreach ($row as $val) {
                $sheet->setCellValue($colLetter . $rowNum, $val);
                $colLetter++;
            }
            $rowNum++;
        }

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Master_MRP_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportMaster(Request $request)
    {
        $items = WspMrpMasterModel::select(
            'mid',
            DB::raw('MAX(deskripsi) as deskripsi'),
            DB::raw('MAX(uom) as uom'),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%produksi%' OR LOWER(departemen) = 'prd' THEN qty_mrp ELSE 0 END) as qty_produksi"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%quality%' OR LOWER(departemen) LIKE '%qc%' THEN qty_mrp ELSE 0 END) as qty_qc"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) = 'epr' OR (LOWER(departemen) LIKE '%engineer%' AND (LOWER(COALESCE(bagian, '')) LIKE '%production%' OR LOWER(COALESCE(bagian, '')) IN ('epr', 'mec'))) THEN qty_mrp ELSE 0 END) as qty_epr"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) = 'eut' OR (LOWER(departemen) LIKE '%engineer%' AND NOT (LOWER(COALESCE(bagian, '')) LIKE '%production%' OR LOWER(COALESCE(bagian, '')) IN ('epr', 'mec'))) THEN qty_mrp ELSE 0 END) as qty_eut"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%warehouse%' OR LOWER(departemen) IN ('wrh', 'wsp', 'wfg', 'wrm', 'wcp') THEN qty_mrp ELSE 0 END) as qty_wrh"),
            DB::raw("SUM(CASE WHEN LOWER(departemen) LIKE '%hr%' OR LOWER(departemen) LIKE '%ga%' OR LOWER(departemen) IN ('hrg', 'hrd') THEN qty_mrp ELSE 0 END) as qty_hrg"),
            DB::raw('SUM(qty_mrp) as total_mrp_month'),
            DB::raw('(SUM(qty_mrp) * 3) as total_mrp_3month'),
            DB::raw("COALESCE(MAX(usage_3m), (SELECT SUM(quantity) FROM wsp_mrp_reservations WHERE wsp_mrp_reservations.material = wsp_mrp_master.mid)) as usage_3month"),
            DB::raw('MAX(notes) as notes')
        )->groupBy('mid')->orderBy('mid', 'asc')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Master MRP');

        $headers = [
            'A1' => 'NO',
            'B1' => 'MID',
            'C1' => 'Material Description',
            'D1' => 'Uom',
            'E1' => 'produksi',
            'F1' => 'qc',
            'G1' => 'epr',
            'H1' => 'eut',
            'I1' => 'wrh',
            'J1' => 'hrg',
            'K1' => 'total mrp/ month',
            'L1' => 'total mrp/ 3 month',
            'M1' => 'Usage 3 month',
            'N1' => 'Notes'
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        // Header tanpa warna-warni
        $sheet->getStyle('A1:N1')->getFont()->setBold(true);
        $sheet->getStyle('A1:N1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:N1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('F2F2F2');

        $rowNum = 2;
        foreach ($items as $idx => $item) {
            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $item->mid);
            $sheet->setCellValue('C' . $rowNum, $item->deskripsi);
            $sheet->setCellValue('D' . $rowNum, $item->uom);
            $sheet->setCellValue('E' . $rowNum, (float)$item->qty_produksi);
            $sheet->setCellValue('F' . $rowNum, (float)$item->qty_qc);
            $sheet->setCellValue('G' . $rowNum, (float)$item->qty_epr);
            $sheet->setCellValue('H' . $rowNum, (float)$item->qty_eut);
            $sheet->setCellValue('I' . $rowNum, (float)$item->qty_wrh);
            $sheet->setCellValue('J' . $rowNum, (float)$item->qty_hrg);
            $sheet->setCellValue('K' . $rowNum, (float)$item->total_mrp_month);
            $sheet->setCellValue('L' . $rowNum, (float)$item->total_mrp_3month);
            $sheet->setCellValue('M' . $rowNum, $item->usage_3month !== null ? (float)$item->usage_3month : '#N/A');
            $sheet->setCellValue('N' . $rowNum, $item->notes ?: '#N/A');
            $rowNum++;
        }

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Master_MRP_Export_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function getMidDetail(Request $request)
    {
        $mid = $request->mid;
        $items = WspMrpMasterModel::with(['user:id,nama_lengkap,username'])
            ->where('mid', $mid)
            ->orderBy('departemen', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    public function getLogs(Request $request)
    {
        $query = WspMrpLogModel::with([
            'user:id,nama_lengkap,username',
            'request:id,no_doc,user_id,departemen,bagian',
            'request.user:id,nama_lengkap,username'
        ]);

        if ($request->filled('mid')) {
            $query->where('mid', $request->mid);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 25);

        return response()->json([
            'success' => true,
            'data' => $logs
        ]);
    }

    // ==========================================
    // 2. MRP REQUEST (ADD, REVISE, DELETE)
    // ==========================================

    public function requestIndex()
    {
        $currentUser = Auth::user();
        $departemens = User::select('departemen')->whereNotNull('departemen')->distinct()->pluck('departemen');
        return view('wsp.mrp.request', compact('departemens', 'currentUser'));
    }

    public function historyIndex()
    {
        $currentUser = Auth::user();
        $departemens = User::select('departemen')->whereNotNull('departemen')->distinct()->pluck('departemen');
        return view('wsp.mrp.history', compact('departemens', 'currentUser'));
    }

    public function getRequestData(Request $request)
    {
        $query = WspMrpRequestModel::with([
            'user:id,nama_lengkap,username',
            'items',
            'approvals.approver:id,nama_lengkap,username'
        ]);

        $currentUser = Auth::user();
        $isWspAdmin = $currentUser->departemen === 'warehouse' || $currentUser->hasRole('admin');

        // Jika bukan admin WSP, hanya tampilkan request dari departemen atau user terkait
        if (!$isWspAdmin) {
            $query->where(function ($q) use ($currentUser) {
                $q->where('user_id', $currentUser->id)
                    ->orWhere('departemen', $currentUser->departemen);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('no_doc', 'like', "%{$search}%")
                    ->orWhereHas('items', function ($qi) use ($search) {
                        $qi->where('mid', 'like', "%{$search}%")
                            ->orWhere('deskripsi', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('departemen')) {
            $query->where('departemen', $request->departemen);
        }

        $data = $query->orderBy('id', 'desc')->paginate($request->per_page ?? 10);

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    private function findMasterMrpForUser(array $mids, string $departemen, ?string $bagian = null)
    {
        if (empty($mids)) {
            return collect();
        }

        $deptNorm = strtolower(trim($departemen));
        $bagianClean = trim((string) ($bagian ?? ''));
        $hasBagian = ($bagianClean !== '' && $bagianClean !== '-');
        $bagianNorm = $hasBagian ? strtolower(str_replace(' ', '_', $bagianClean)) : '';

        $query = WspMrpMasterModel::whereIn('mid', $mids)
            ->whereRaw('LOWER(TRIM(departemen)) = ?', [$deptNorm]);

        if ($hasBagian) {
            $query->where(function ($q) use ($bagianNorm) {
                $q->whereRaw("LOWER(REPLACE(TRIM(COALESCE(bagian, '')), ' ', '_')) = ?", [$bagianNorm])
                    ->orWhereNull('bagian')
                    ->orWhereRaw("TRIM(bagian) = ''");
            })->orderByRaw("CASE WHEN LOWER(REPLACE(TRIM(COALESCE(bagian, '')), ' ', '_')) = ? THEN 0 ELSE 1 END", [$bagianNorm]);
        }

        return $query->get()->groupBy('mid')->map(fn($group) => $group->first());
    }

    public function searchBarang(Request $request)
    {
        $search = $request->q;
        $departemen = $request->departemen ?? Auth::user()?->departemen;
        $bagian = $request->input('bagian', Auth::user()?->bagian);

        $barangs = BarangModel::where(function ($q) use ($search) {
            $q->where('mid_barang', 'like', "%{$search}%")
                ->orWhere('nama_barang', 'like', "%{$search}%");
        })->limit(20)->get(['id', 'mid_barang', 'nama_barang', 'uom']);

        $mids = $barangs->pluck('mid_barang')->toArray();
        $masterMrps = $this->findMasterMrpForUser($mids, (string) $departemen, $bagian);

        $result = $barangs->map(function ($b) use ($masterMrps) {
            $master = $masterMrps->get($b->mid_barang);
            $qtyAsIs = $master ? (float) $master->qty_mrp : 0;
            $existsInMaster = $master !== null;

            return [
                'id' => $b->id,
                'mid' => $b->mid_barang,
                'deskripsi' => $b->nama_barang,
                'uom' => $b->uom ?? 'PCS',
                'exists_in_master' => $existsInMaster,
                'qty_as_is' => $qtyAsIs,
                'suggested_action' => $existsInMaster ? 'revise' : 'add',
            ];
        });

        return response()->json($result);
    }

    public function checkMidAsIs(Request $request)
    {
        $request->validate([
            'mid' => 'required|string',
            'departemen' => 'required|string',
        ]);

        $bagian = $request->input('bagian', Auth::user()?->bagian);
        $master = $this->findMasterMrpForUser([$request->mid], (string) $request->departemen, $bagian)->get($request->mid);

        if ($master) {
            return response()->json([
                'exists' => true,
                'qty_as_is' => (float) $master->qty_mrp,
                'deskripsi' => $master->deskripsi,
                'uom' => $master->uom,
            ]);
        }

        $barang = BarangModel::where('mid_barang', $request->mid)->first();

        return response()->json([
            'exists' => false,
            'qty_as_is' => 0,
            'deskripsi' => $barang ? $barang->nama_barang : '',
            'uom' => $barang ? ($barang->uom ?? 'PCS') : 'PCS',
        ]);
    }

    public function storeRequest(Request $request)
    {
        $request->validate([
            'request_date' => 'required|date',
            'departemen' => 'required|string',
            'catatan' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.mid' => 'required|string',
            'items.*.deskripsi' => 'required|string',
            'items.*.uom' => 'required|string',
            'items.*.tipe_aksi' => 'required|in:add,revise,delete',
            'items.*.qty_as_is' => 'required|numeric|min:0',
            'items.*.qty_requirement' => 'required|numeric|min:0',
            'items.*.catatan' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $reqDate = Carbon::parse($request->request_date);
            $month = (int) $reqDate->format('n');
            $year = $reqDate->format('Y');
            $romanMonth = $this->getRomanMonth($month);
            $dept = strtoupper(trim($request->departemen));

            // Ambil kode singkatan departemen dari Master Departemen secara dinamis
            $masterDept = MasterDepartemenModel::where('kode', $dept)
                ->orWhere('nama', $dept)
                ->orWhereRaw('UPPER(nama) = ?', [$dept])
                ->orWhereRaw('UPPER(REPLACE(nama, " ", "_")) = ?', [$dept])
                ->first();

            $deptDoc = $masterDept ? $masterDept->kode : (substr(preg_replace('/[^A-Z]/', '', $dept), 0, 3) ?: 'BAS');

            // Format No Dokumen: running number/MRP/Dept User/Bulan Romawi/Tahun (Contoh: 001/MRP/ENG/XI/2026)
            // Reset ke 001 setiap bulan baru
            $lastDoc = WspMrpRequestModel::where('no_doc', 'like', "%/MRP/%/{$romanMonth}/{$year}")
                ->orderBy('id', 'desc')
                ->lockForUpdate()
                ->first();

            $nextNumber = 1;
            if ($lastDoc && preg_match('/^(\d+)\/MRP\//', $lastDoc->no_doc, $matches)) {
                $nextNumber = ((int) $matches[1]) + 1;
            }

            $runningNumber = str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            $noDoc = "{$runningNumber}/MRP/{$deptDoc}/{$romanMonth}/{$year}";

            $bagian = $request->filled('bagian') ? trim($request->bagian) : (Auth::user()->bagian ?? null);

            $mrpRequest = WspMrpRequestModel::create([
                'no_doc' => $noDoc,
                'request_date' => $request->request_date,
                'user_id' => Auth::id(),
                'departemen' => $dept,
                'bagian' => $bagian,
                'status' => 'pending',
                'status_sap' => 'pending',
                'catatan' => $request->catatan,
            ]);

            foreach ($request->items as $item) {
                $qtyAsIs = $item['tipe_aksi'] === 'add' ? 0 : (float) $item['qty_as_is'];
                $qtyReq = $item['tipe_aksi'] === 'delete' ? 0 : (float) $item['qty_requirement'];

                WspMrpRequestItemModel::create([
                    'mrp_request_id' => $mrpRequest->id,
                    'mid' => $item['mid'],
                    'deskripsi' => $item['deskripsi'],
                    'uom' => $item['uom'],
                    'tipe_aksi' => $item['tipe_aksi'],
                    'qty_as_is' => $qtyAsIs,
                    'qty_requirement' => $qtyReq,
                    'catatan' => $item['catatan'] ?? null,
                    'status_sap' => 'pending',
                ]);
            }

            // Generate Approval Steps berdasarkan Dynamic Approval Config
            $this->generateApprovalWorkflow($mrpRequest);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Pengajuan MRP <b>({$noDoc})</b> berhasil dibuat dan diteruskan ke approval.",
                'data' => $mrpRequest
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Store Request Error: ' . $e->getMessage(), [
                'exception' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat pengajuan MRP: ' . $e->getMessage()
            ], 500);
        }
    }

    private function generateApprovalWorkflow(WspMrpRequestModel $mrpRequest)
    {
        $dept = $mrpRequest->departemen;
        $bagian = $mrpRequest->bagian ?: ($mrpRequest->user ? $mrpRequest->user->bagian : null);

        // Level 1: User Pengaju (Otomatis Approved oleh pemohon saat submit)
        $level1 = WspMrpApprovalModel::create([
            'mrp_request_id' => $mrpRequest->id,
            'level' => 1,
            'role_name' => 'User Pengaju',
            'approver_id' => $mrpRequest->user_id,
            'status' => 'approved',
            'catatan' => 'Diajukan oleh pemohon',
            'action_at' => now(),
            'action_by' => $mrpRequest->user_id,
        ]);

        foreach ($mrpRequest->items as $item) {
            WspMrpItemApprovalModel::create([
                'mrp_request_item_id' => $item->id,
                'mrp_approval_id' => $level1->id,
                'status' => 'approved',
                'catatan' => 'Diajukan oleh pemohon',
            ]);
        }

        // Level 2: SPV User (Cari SPV untuk BAGIAN ini terlebih dahulu, jika tidak ada fallback ke Departemen)
        $cleanDept = strtolower(trim($dept));
        $cleanBagian = $bagian ? strtolower(trim(str_replace(' ', '_', $bagian))) : null;

        $cfg2Query = WspMrpApprovalConfigModel::whereRaw('LOWER(REPLACE(departemen, " ", "_")) = ?', [str_replace(' ', '_', $cleanDept)])
            ->where('level', 2)
            ->where('is_active', true);

        if ($cleanBagian) {
            $cfg2Query->where(function ($q) use ($cleanBagian) {
                $q->whereNull('bagian')
                    ->orWhere('bagian', '')
                    ->orWhereRaw('LOWER(REPLACE(bagian, " ", "_")) = ?', [$cleanBagian]);
            })->orderByRaw("CASE WHEN LOWER(REPLACE(bagian, ' ', '_')) = ? THEN 1 WHEN bagian IS NULL OR bagian = '' THEN 2 ELSE 3 END", [$cleanBagian]);
        } else {
            $cfg2Query->where(function ($q) {
                $q->whereNull('bagian')->orWhere('bagian', '');
            });
        }
        $cfg2 = $cfg2Query->first();

        $approverId2 = $cfg2 ? $cfg2->approver_id : null;
        $roleName2 = $cfg2 ? $cfg2->role_name : ('SPV ' . strtoupper(str_replace('_', ' ', $bagian ?: $dept)));

        if (!$approverId2) {
            // Fallback 1: Cari user supervisor dengan departemen & bagian yang sama
            $fallbackSpv = User::whereRaw('LOWER(REPLACE(departemen, " ", "_")) = ?', [str_replace(' ', '_', $cleanDept)])
                ->when($cleanBagian, function ($q) use ($cleanBagian) {
                    $q->whereRaw('LOWER(REPLACE(bagian, " ", "_")) = ?', [$cleanBagian]);
                })
                ->where('jabatan', 'supervisor')
                ->where('is_active', true)
                ->first();

            // Fallback 2: Jika tidak ada supervisor spesifik bagian, cari supervisor departemen
            if (!$fallbackSpv) {
                $fallbackSpv = User::whereRaw('LOWER(REPLACE(departemen, " ", "_")) = ?', [str_replace(' ', '_', $cleanDept)])
                    ->where('jabatan', 'supervisor')
                    ->where('is_active', true)
                    ->first();
            }

            $approverId2 = $fallbackSpv ? $fallbackSpv->id : $mrpRequest->user_id;
        }

        WspMrpApprovalModel::create([
            'mrp_request_id' => $mrpRequest->id,
            'level' => 2,
            'role_name' => $roleName2,
            'approver_id' => $approverId2,
            'status' => 'pending',
        ]);

        // Level 3: Dept Head User
        $cfg3Query = WspMrpApprovalConfigModel::whereRaw('LOWER(REPLACE(departemen, " ", "_")) = ?', [str_replace(' ', '_', $cleanDept)])
            ->where('level', 3)
            ->where('is_active', true);

        if ($cleanBagian) {
            $cfg3Query->where(function ($q) use ($cleanBagian) {
                $q->whereNull('bagian')
                    ->orWhere('bagian', '')
                    ->orWhereRaw('LOWER(REPLACE(bagian, " ", "_")) = ?', [$cleanBagian]);
            })->orderByRaw("CASE WHEN LOWER(REPLACE(bagian, ' ', '_')) = ? THEN 1 WHEN bagian IS NULL OR bagian = '' THEN 2 ELSE 3 END", [$cleanBagian]);
        } else {
            $cfg3Query->where(function ($q) {
                $q->whereNull('bagian')->orWhere('bagian', '');
            });
        }
        $cfg3 = $cfg3Query->first();

        $approverId3 = $cfg3 ? $cfg3->approver_id : null;
        $roleName3 = $cfg3 ? $cfg3->role_name : ('Dept Head ' . strtoupper(str_replace('_', ' ', $dept)));

        if (!$approverId3) {
            $fallbackDeptHead = User::whereRaw('LOWER(REPLACE(departemen, " ", "_")) = ?', [str_replace(' ', '_', $cleanDept)])
                ->whereIn('jabatan', ['dept_head', 'manager'])
                ->where('is_active', true)
                ->first();
            $approverId3 = $fallbackDeptHead ? $fallbackDeptHead->id : $approverId2;
        }

        WspMrpApprovalModel::create([
            'mrp_request_id' => $mrpRequest->id,
            'level' => 3,
            'role_name' => $roleName3,
            'approver_id' => $approverId3,
            'status' => 'pending',
        ]);

        // Level 4: Dept Head Warehouse (Auto Approve)
        $cfg4 = WspMrpApprovalConfigModel::where('level', 4)->where('is_active', true)->first();
        $approverId4 = $cfg4 ? $cfg4->approver_id : null;
        $roleName4 = $cfg4 ? $cfg4->role_name : 'Dept Head Warehouse (Auto Approve)';

        if (!$approverId4) {
            $fallbackWhHead = User::where('departemen', 'warehouse')
                ->whereIn('jabatan', ['dept_head', 'manager'])
                ->where('is_active', true)
                ->first();
            $approverId4 = $fallbackWhHead ? $fallbackWhHead->id : Auth::id();
        }

        WspMrpApprovalModel::create([
            'mrp_request_id' => $mrpRequest->id,
            'level' => 4,
            'role_name' => $roleName4,
            'approver_id' => $approverId4,
            'status' => 'pending', // Otomatis diset approved saat level 3 diapprove
        ]);

        // Level 5: Admin WSP
        $cfg5 = WspMrpApprovalConfigModel::where('level', 5)->where('is_active', true)->first();
        $approverId5 = $cfg5 ? $cfg5->approver_id : null;
        $roleName5 = $cfg5 ? $cfg5->role_name : 'Admin WSP';

        if (!$approverId5) {
            $fallbackAdmin = User::where('departemen', 'warehouse')
                ->whereIn('jabatan', ['admin', 'staff'])
                ->where('is_active', true)
                ->first();
            $approverId5 = $fallbackAdmin ? $fallbackAdmin->id : Auth::id();
        }

        WspMrpApprovalModel::create([
            'mrp_request_id' => $mrpRequest->id,
            'level' => 5,
            'role_name' => $roleName5,
            'approver_id' => $approverId5,
            'status' => 'pending',
        ]);

        // Kirim Notifikasi Portal & Email ke Approver Level 2 (SPV Bagian / Departemen)
        $creator = Auth::user();
        $bagianText = $mrpRequest->bagian ? ' - Bagian ' . strtoupper(str_replace('_', ' ', $mrpRequest->bagian)) : '';
        $this->sendMrpNotification(
            $approverId2,
            $mrpRequest,
            "Approval MRP Baru: {$mrpRequest->no_doc}",
            "Pengajuan MRP {$mrpRequest->no_doc} diajukan oleh {$creator->nama_lengkap} (Dept. {$mrpRequest->departemen}{$bagianText}). Menunggu persetujuan Anda.",
            '/mrp/approval',
            [
                'mode' => 'approval',
                'custom_title' => 'Menunggu Persetujuan SPV'
            ]
        );
    }

    public function deleteRequest($id)
    {
        /** @var WspMrpRequestModel $request */
        $request = WspMrpRequestModel::findOrFail($id);

        if ($request->status !== 'draft' && $request->status !== 'pending' && $request->status !== 'rejected') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan yang sudah diproses tidak dapat dihapus.'
            ], 422);
        }

        $request->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan MRP berhasil dihapus.'
        ]);
    }

    /**
     * Helper untuk membuat notifikasi internal portal & kirim email approval
     */
    protected function sendMrpNotification($userId, $mrpRequest, $title, $message, $url = '/mrp/approval', array $emailOptions = [])
    {
        try {
            if (!$userId) return;

            // 1. Notifikasi Internal Portal & Realtime Broadcast
            NotificationsModel::create([
                'user_id' => $userId,
                'notifiable_type' => WspMrpRequestModel::class,
                'notifiable_id' => $mrpRequest->id,
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'is_read' => false,
            ]);

            // 2. Notifikasi Email ke Pengguna (HANYA UNTUK APPROVAL KE APPROVER)
            // Catatan: Notifikasi status pengajuan (approved/rejected/finished) ke pemohon ditangguhkan dari email
            // dan disiapkan untuk dikirim via WhatsApp (Fonnte) ke nomor HP pemohon.
            $mode = $emailOptions['mode'] ?? 'approval';
            if ($mode === 'approval') {
                $targetUser = User::find($userId);
                if ($targetUser && !empty($targetUser->email)) {
                    $recipientName = $targetUser->nama_lengkap ?: $targetUser->username;
                    $approvalId = $emailOptions['approval_id'] ?? null;
                    $extra = array_merge([
                        'url' => url($url),
                        'custom_title' => $title,
                    ], $emailOptions);

                    SendMrpApprovalEmail::dispatch(
                        $mrpRequest->id,
                        $approvalId,
                        $targetUser->email,
                        $recipientName,
                        'approval',
                        $extra
                    )->afterCommit();
                }
            }
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim notifikasi/email MRP ke user {$userId}: " . $e->getMessage());
        }
    }

    // ==========================================
    // 3. APPROVAL WORKFLOW
    // ==========================================

    public function approvalIndex()
    {
        $userId = Auth::id();
        $userSignature = UserSignatureModel::where('user_id', $userId)->first();
        $savedSignatureUrl = null;

        if ($userSignature && $userSignature->signature) {
            $rawSig = $userSignature->signature;
            if (str_starts_with($rawSig, 'data:image')) {
                $savedSignatureUrl = $rawSig;
            } elseif (str_starts_with($rawSig, 'storage/') || str_starts_with($rawSig, '/storage/')) {
                $savedSignatureUrl = asset(ltrim($rawSig, '/'));
            } else {
                $savedSignatureUrl = asset('storage/' . $rawSig);
            }
        }

        return view('wsp.mrp.approval', compact('userSignature', 'savedSignatureUrl'));
    }

    public function getPendingApprovals(Request $request)
    {
        $userId = Auth::id();

        $approvals = WspMrpApprovalModel::with([
            'request.user:id,nama_lengkap,username,departemen',
            'request.items.itemApprovals',
            'request.approvals.approver:id,nama_lengkap,username'
        ])
            ->where('approver_id', $userId)
            ->where('status', 'pending')
            ->whereHas('request', function ($q) {
                $q->where('status', 'pending');
            })
            ->get()
            ->filter(function ($approval) {
                // Pastikan level sebelumnya sudah approved
                $pr = $approval->request;
                $previousPending = $pr->approvals()
                    ->where('level', '<', $approval->level)
                    ->where('status', '!=', 'approved')
                    ->exists();

                return !$previousPending;
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $approvals
        ]);
    }

    public function actionApproval(Request $request, $approvalId)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'comment' => $request->status === 'rejected' ? 'required|string|max:500' : 'nullable|string|max:500',
            'ttd' => 'nullable|string',
            'use_stored_signature' => 'nullable',
            'save_to_profile' => 'nullable',
            'approved_item_ids' => 'nullable|array',
            'approved_item_ids.*' => 'integer',
            'rejected_item_ids' => 'nullable|array',
            'rejected_item_ids.*' => 'integer',
        ], [
            'status.required' => 'Status persetujuan harus dipilih.',
            'comment.required' => 'Alasan penolakan wajib diisi jika menolak pengajuan.',
        ]);

        $userId = Auth::id();
        /** @var WspMrpApprovalModel $approval */
        $approval = WspMrpApprovalModel::with(['request.approvals', 'request.items'])->findOrFail($approvalId);

        if ($approval->approver_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak untuk melakukan approval ini.'
            ], 403);
        }

        if ($approval->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Approval ini sudah pernah diproses.'
            ], 422);
        }

        // Cek urutan approval
        $previousPending = $approval->request->approvals()
            ->where('level', '<', $approval->level)
            ->where('status', '!=', 'approved')
            ->exists();

        if ($previousPending) {
            return response()->json([
                'success' => false,
                'message' => 'Harap menunggu urutan approval sebelumnya selesai terlebih dahulu.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Handle Signature
            $signaturePath = null;
            if ($request->status === 'approved') {
                if ($request->boolean('use_stored_signature')) {
                    $userSig = UserSignatureModel::where('user_id', $userId)->first();
                    $signaturePath = $userSig?->signature;
                } elseif ($request->ttd && preg_match('#^data:image/\w+;base64,#i', trim($request->ttd))) {
                    $base64 = preg_replace('#^data:image/\w+;base64,#i', '', trim($request->ttd));
                    $base64 = str_replace(' ', '+', $base64);
                    $image = base64_decode($base64, true);
                    if ($image !== false && @getimagesizefromstring($image) !== false) {
                        $fileName = "mrp_sig_{$approval->id}_" . time() . '.png';
                        $signaturePath = 'uploads/signatures_mrp/' . $fileName;
                        Storage::disk('public')->put($signaturePath, $image);

                        // Simpan ke UserSignatureModel jika approver belum punya TTD tersimpan atau memilih simpan ke profil
                        $hasExistingSig = UserSignatureModel::where('user_id', $userId)
                            ->whereNotNull('signature')
                            ->where('signature', '!=', '')
                            ->exists();

                        if (!$hasExistingSig || $request->boolean('save_to_profile')) {
                            UserSignatureModel::updateOrCreate(
                                ['user_id' => $userId],
                                ['signature' => $signaturePath]
                            );
                        }
                    }
                }
            }

            $mrpRequest = $approval->request;
            $allItems = $mrpRequest->items;
            $approvedIds = $request->input('approved_item_ids');
            $rejectedIds = $request->input('rejected_item_ids');

            if ($request->status === 'approved') {
                if (is_array($approvedIds)) {
                    // Update item yang disetujui
                    foreach ($allItems->whereIn('id', $approvedIds) as $item) {
                        $item->update(['status' => 'approved']);
                        WspMrpItemApprovalModel::updateOrCreate(
                            ['mrp_request_item_id' => $item->id, 'mrp_approval_id' => $approval->id],
                            ['status' => 'approved', 'catatan' => $request->comment]
                        );
                    }

                    // Update item yang ditolak
                    if (is_array($rejectedIds)) {
                        foreach ($allItems->whereIn('id', $rejectedIds) as $item) {
                            $item->update([
                                'status' => 'rejected',
                                'catatan_approval' => $request->comment,
                            ]);
                            WspMrpItemApprovalModel::updateOrCreate(
                                ['mrp_request_item_id' => $item->id, 'mrp_approval_id' => $approval->id],
                                ['status' => 'rejected', 'catatan' => $request->comment]
                            );
                        }
                    }
                } else {
                    // Default approve all items
                    foreach ($allItems as $item) {
                        if ($item->status !== 'rejected') {
                            $item->update(['status' => 'approved']);
                            WspMrpItemApprovalModel::updateOrCreate(
                                ['mrp_request_item_id' => $item->id, 'mrp_approval_id' => $approval->id],
                                ['status' => 'approved', 'catatan' => $request->comment]
                            );
                        }
                    }
                }

                $hasApprovedItems = $mrpRequest->items()->where('status', 'approved')->exists();
                $finalApprovalStatus = $hasApprovedItems ? 'approved' : 'rejected';
            } else {
                $finalApprovalStatus = 'rejected';
                if (is_array($rejectedIds) && count($rejectedIds) > 0) {
                    foreach ($allItems->whereIn('id', $rejectedIds) as $item) {
                        $item->update([
                            'status' => 'rejected',
                            'catatan_approval' => $request->comment,
                        ]);
                        WspMrpItemApprovalModel::updateOrCreate(
                            ['mrp_request_item_id' => $item->id, 'mrp_approval_id' => $approval->id],
                            ['status' => 'rejected', 'catatan' => $request->comment]
                        );
                    }
                } else {
                    foreach ($allItems as $item) {
                        $item->update([
                            'status' => 'rejected',
                            'catatan_approval' => $request->comment,
                        ]);
                        WspMrpItemApprovalModel::updateOrCreate(
                            ['mrp_request_item_id' => $item->id, 'mrp_approval_id' => $approval->id],
                            ['status' => 'rejected', 'catatan' => $request->comment]
                        );
                    }
                }
            }

            $approval->update([
                'status' => $finalApprovalStatus,
                'catatan' => $request->comment,
                'ttd' => $signaturePath,
                'action_at' => now(),
                'action_by' => $userId,
            ]);

            if ($finalApprovalStatus === 'rejected') {
                $hasApprovedItems = $mrpRequest->items()->where('status', 'approved')->exists();
                if (!$hasApprovedItems) {
                    $mrpRequest->update(['status' => 'rejected']);
                }
            } else {
                // Jika yang diapprove adalah Level 3 (Dept Head User), otomatis lakukan Auto Approve pada Level 4 (Dept Head Warehouse)
                if ($approval->level === 3) {
                    $level4 = $mrpRequest->approvals()
                        ->where('level', 4)
                        ->where('status', 'pending')
                        ->first();

                    if ($level4) {
                        $level4->update([
                            'status' => 'approved',
                            'catatan' => 'Auto Approved by System (Dept Head Warehouse)',
                            'action_at' => now(),
                            'action_by' => $level4->approver_id,
                        ]);

                        // Copy item approvals dari level 3 ke level 4 (sama seperti alur PR)
                        $level3ItemApprovals = WspMrpItemApprovalModel::where('mrp_approval_id', $approval->id)->get();
                        foreach ($level3ItemApprovals as $l3Item) {
                            WspMrpItemApprovalModel::updateOrCreate(
                                ['mrp_request_item_id' => $l3Item->mrp_request_item_id, 'mrp_approval_id' => $level4->id],
                                ['status' => $l3Item->status, 'catatan' => 'Auto Approved by System']
                            );
                        }
                    }
                }

                // Cek apakah hierarki approval Level 1 s.d. Level 4 sudah disetujui
                // Level 5 adalah Admin WSP (Eksekusi SAP). Saat Level 4 selesai diapprove,
                // status dokumen MRP resmi menjadi 'approved' dan siap dieksekusi di menu Eksekusi WSP!
                $hierarchyPending = $mrpRequest->approvals()
                    ->where('level', '<=', 4)
                    ->where('status', 'pending')
                    ->exists();

                if (!$hierarchyPending) {
                    $mrpRequest->update(['status' => 'approved']);
                }
            }

            DB::commit();

            // Kirim Notifikasi Portal & Email Terkait Keputusan Approval
            $approverUser = Auth::user();
            if ($finalApprovalStatus === 'rejected') {
                $reason = $request->comment ? " Catatan: \"{$request->comment}\"" : "";
                $this->sendMrpNotification(
                    $mrpRequest->user_id,
                    $mrpRequest,
                    "Pengajuan MRP Ditolak: {$mrpRequest->no_doc}",
                    "Pengajuan MRP {$mrpRequest->no_doc} Anda ditolak oleh {$approverUser->nama_lengkap} ({$approval->role_name}).{$reason}",
                    '/mrp/history',
                    [
                        'mode' => 'status',
                        'status_type' => 'rejected',
                        'reason' => $request->comment,
                        'actor_name' => "{$approverUser->nama_lengkap} ({$approval->role_name})",
                    ]
                );
            } else {
                if (!$hierarchyPending) {
                    // Dokumen telah disetujui penuh sampai Level 4 -> Notifikasi ke Admin WSP (Level 5)
                    $lvl5 = $mrpRequest->approvals()->where('level', 5)->first();
                    if ($lvl5) {
                        $this->sendMrpNotification(
                            $lvl5->approver_id,
                            $mrpRequest,
                            "MRP Siap Eksekusi SAP: {$mrpRequest->no_doc}",
                            "Dokumen MRP {$mrpRequest->no_doc} (Dept. {$mrpRequest->departemen}) telah disetujui Dept Head dan siap dieksekusi ke SAP.",
                            '/mrp/wsp-execution',
                            [
                                'mode' => 'approval',
                                'approval_id' => $lvl5->id,
                                'custom_title' => 'Dokumen Siap Eksekusi SAP (Admin WSP)'
                            ]
                        );
                    }

                    // Notifikasi ke Pemohon
                    $this->sendMrpNotification(
                        $mrpRequest->user_id,
                        $mrpRequest,
                        "Pengajuan MRP Disetujui: {$mrpRequest->no_doc}",
                        "Pengajuan MRP {$mrpRequest->no_doc} Anda telah disetujui Dept Head dan sedang menunggu eksekusi SAP oleh Tim WSP.",
                        '/mrp/history',
                        [
                            'mode' => 'status',
                            'status_type' => 'approved',
                        ]
                    );
                } else {
                    // Masih menunggu persetujuan tahap berikutnya (Level 3)
                    $nextPending = $mrpRequest->approvals()
                        ->where('level', '>', $approval->level)
                        ->where('status', 'pending')
                        ->orderBy('level', 'asc')
                        ->first();

                    if ($nextPending && $nextPending->level <= 3) {
                        $requesterName = $mrpRequest->user ? ($mrpRequest->user->nama_lengkap ?? $mrpRequest->user->username) : 'Pemohon';
                        $this->sendMrpNotification(
                            $nextPending->approver_id,
                            $mrpRequest,
                            "Approval MRP: {$mrpRequest->no_doc}",
                            "Pengajuan MRP {$mrpRequest->no_doc} dari {$requesterName} (Dept. {$mrpRequest->departemen}) menunggu persetujuan Anda.",
                            '/mrp/approval',
                            [
                                'mode' => 'approval',
                                'approval_id' => $nextPending->id,
                                'custom_title' => 'Menunggu Persetujuan Dept Head'
                            ]
                        );
                    }
                }
            }

            // Ambil URL signature profil terbaru jika ada
            $freshUserSig = UserSignatureModel::where('user_id', $userId)->first();
            $savedSignatureUrl = null;
            if ($freshUserSig && $freshUserSig->signature) {
                $rawSig = $freshUserSig->signature;
                if (str_starts_with($rawSig, 'data:image')) {
                    $savedSignatureUrl = $rawSig;
                } elseif (str_starts_with($rawSig, 'storage/') || str_starts_with($rawSig, '/storage/')) {
                    $savedSignatureUrl = asset(ltrim($rawSig, '/'));
                } else {
                    $savedSignatureUrl = asset('storage/' . $rawSig);
                }
            }

            return response()->json([
                'success' => true,
                'message' => $finalApprovalStatus === 'approved' ? 'Approval MRP berhasil disetujui.' : 'Pengajuan MRP berhasil ditolak.',
                'saved_signature_url' => $savedSignatureUrl
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Action Approval Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses approval: ' . $e->getMessage()
            ], 500);
        }
    }

    public function massActionApproval(Request $request)
    {
        $request->validate([
            'approval_ids' => 'required|array|min:1',
            'approval_ids.*' => 'required|integer',
            'status' => 'required|in:approved,rejected',
            'comment' => $request->status === 'rejected' ? 'required|string|max:500' : 'nullable|string|max:500',
            'ttd' => 'nullable|string',
            'use_stored_signature' => 'nullable',
        ], [
            'approval_ids.required' => 'Pilih minimal satu dokumen untuk diproses massal.',
            'status.required' => 'Status persetujuan harus dipilih.',
            'comment.required' => 'Alasan penolakan wajib diisi jika menolak pengajuan.',
        ]);

        $userId = Auth::id();
        $signaturePath = null;

        if ($request->status === 'approved') {
            if ($request->boolean('use_stored_signature')) {
                $userSig = UserSignatureModel::where('user_id', $userId)->first();
                $signaturePath = $userSig?->signature;
            } elseif ($request->ttd && preg_match('#^data:image/\w+;base64,#i', trim($request->ttd))) {
                $base64 = preg_replace('#^data:image/\w+;base64,#i', '', trim($request->ttd));
                $base64 = str_replace(' ', '+', $base64);
                $image = base64_decode($base64, true);
                if ($image !== false && @getimagesizefromstring($image) !== false) {
                    $fileName = "mrp_sig_mass_{$userId}_" . time() . '.png';
                    $signaturePath = 'uploads/signatures_mrp/' . $fileName;
                    Storage::disk('public')->put($signaturePath, $image);
                }
            } else {
                // Fallback cek signature user jika ada
                $userSig = UserSignatureModel::where('user_id', $userId)->first();
                $signaturePath = $userSig?->signature;
            }
        }

        DB::beginTransaction();
        try {
            $processedCount = 0;

            foreach ($request->approval_ids as $approvalId) {
                $approval = WspMrpApprovalModel::with(['request.approvals', 'request.items'])->find($approvalId);
                if (!$approval || $approval->approver_id !== $userId || $approval->status !== 'pending') {
                    continue;
                }

                // Cek urutan approval sebelumnya
                $previousPending = $approval->request->approvals()
                    ->where('level', '<', $approval->level)
                    ->where('status', '!=', 'approved')
                    ->exists();

                if ($previousPending) {
                    continue;
                }

                $mrpRequest = $approval->request;

                // Update status item pengajuan
                foreach ($mrpRequest->items as $item) {
                    if ($request->status === 'approved') {
                        if ($item->status !== 'rejected') {
                            $item->update(['status' => 'approved']);
                            WspMrpItemApprovalModel::updateOrCreate(
                                ['mrp_request_item_id' => $item->id, 'mrp_approval_id' => $approval->id],
                                ['status' => 'approved', 'catatan' => $request->comment]
                            );
                        }
                    } else {
                        $item->update([
                            'status' => 'rejected',
                            'catatan_approval' => $request->comment,
                        ]);
                        WspMrpItemApprovalModel::updateOrCreate(
                            ['mrp_request_item_id' => $item->id, 'mrp_approval_id' => $approval->id],
                            ['status' => 'rejected', 'catatan' => $request->comment]
                        );
                    }
                }

                $approval->update([
                    'status' => $request->status,
                    'catatan' => $request->comment,
                    'ttd' => $signaturePath,
                    'action_at' => now(),
                    'action_by' => $userId,
                ]);

                if ($request->status === 'rejected') {
                    $mrpRequest->update(['status' => 'rejected']);
                } else {
                    // Jika yang diapprove adalah Level 3 (Dept Head User), otomatis lakukan Auto Approve pada Level 4 (Dept Head Warehouse)
                    if ($approval->level === 3) {
                        $level4 = $mrpRequest->approvals()
                            ->where('level', 4)
                            ->where('status', 'pending')
                            ->first();

                        if ($level4) {
                            $level4->update([
                                'status' => 'approved',
                                'catatan' => 'Auto Approved by System (Dept Head Warehouse)',
                                'action_at' => now(),
                                'action_by' => $level4->approver_id,
                            ]);

                            // Copy item approval dari Level 3 ke Level 4
                            $level3ItemApprovals = WspMrpItemApprovalModel::where('mrp_approval_id', $approval->id)->get();
                            foreach ($level3ItemApprovals as $l3Item) {
                                WspMrpItemApprovalModel::updateOrCreate(
                                    ['mrp_request_item_id' => $l3Item->mrp_request_item_id, 'mrp_approval_id' => $level4->id],
                                    ['status' => $l3Item->status, 'catatan' => 'Auto Approved by System']
                                );
                            }
                        }
                    }

                    // Cek apakah hierarki approval Level 1 s.d. Level 4 sudah disetujui
                    $hierarchyPending = $mrpRequest->approvals()
                        ->where('level', '<=', 4)
                        ->where('status', 'pending')
                        ->exists();

                    if (!$hierarchyPending) {
                        $mrpRequest->update(['status' => 'approved']);
                    }
                }

                // Kirim notifikasi portal & email per dokumen yang diproses massal
                $approverUser = Auth::user();
                if ($request->status === 'rejected') {
                    $reason = $request->comment ? " Catatan: \"{$request->comment}\"" : "";
                    $this->sendMrpNotification(
                        $mrpRequest->user_id,
                        $mrpRequest,
                        "Pengajuan MRP Ditolak: {$mrpRequest->no_doc}",
                        "Pengajuan MRP {$mrpRequest->no_doc} Anda ditolak oleh {$approverUser->nama_lengkap} ({$approval->role_name}).{$reason}",
                        '/mrp/history',
                        [
                            'mode' => 'status',
                            'status_type' => 'rejected',
                            'reason' => $request->comment,
                            'actor_name' => "{$approverUser->nama_lengkap} ({$approval->role_name})",
                        ]
                    );
                } else {
                    if (isset($hierarchyPending) && !$hierarchyPending) {
                        $lvl5 = $mrpRequest->approvals()->where('level', 5)->first();
                        if ($lvl5) {
                            $this->sendMrpNotification(
                                $lvl5->approver_id,
                                $mrpRequest,
                                "MRP Siap Eksekusi SAP: {$mrpRequest->no_doc}",
                                "Dokumen MRP {$mrpRequest->no_doc} (Dept. {$mrpRequest->departemen}) telah disetujui Dept Head dan siap dieksekusi ke SAP.",
                                '/mrp/wsp-execution',
                                [
                                    'mode' => 'approval',
                                    'approval_id' => $lvl5->id,
                                    'custom_title' => 'Dokumen Siap Eksekusi SAP (Admin WSP)'
                                ]
                            );
                        }
                        $this->sendMrpNotification(
                            $mrpRequest->user_id,
                            $mrpRequest,
                            "Pengajuan MRP Disetujui: {$mrpRequest->no_doc}",
                            "Pengajuan MRP {$mrpRequest->no_doc} Anda telah disetujui Dept Head dan sedang menunggu eksekusi SAP oleh Tim WSP.",
                            '/mrp/history',
                            [
                                'mode' => 'status',
                                'status_type' => 'approved',
                            ]
                        );
                    } else {
                        $nextPending = $mrpRequest->approvals()
                            ->where('level', '>', $approval->level)
                            ->where('status', 'pending')
                            ->orderBy('level', 'asc')
                            ->first();

                        if ($nextPending && $nextPending->level <= 3) {
                            $requesterName = $mrpRequest->user ? ($mrpRequest->user->nama_lengkap ?? $mrpRequest->user->username) : 'Pemohon';
                            $this->sendMrpNotification(
                                $nextPending->approver_id,
                                $mrpRequest,
                                "Approval MRP: {$mrpRequest->no_doc}",
                                "Pengajuan MRP {$mrpRequest->no_doc} dari {$requesterName} (Dept. {$mrpRequest->departemen}) menunggu persetujuan Anda.",
                                '/mrp/approval',
                                [
                                    'mode' => 'approval',
                                    'approval_id' => $nextPending->id,
                                    'custom_title' => 'Menunggu Persetujuan Dept Head'
                                ]
                            );
                        }
                    }
                }

                $processedCount++;
            }

            DB::commit();

            if ($processedCount === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada dokumen yang valid atau memenuhi syarat urutan approval untuk diproses.'
                ], 422);
            }

            $actionText = $request->status === 'approved' ? 'disetujui' : 'ditolak';

            return response()->json([
                'success' => true,
                'message' => "Sebanyak {$processedCount} dokumen pengajuan MRP berhasil {$actionText} secara massal."
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Mass Action Approval Error: ' . $e->getMessage(), [
                'exception' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses approval massal: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // 4. WSP SAP EXECUTION & MASTER MRP UPDATER
    // ==========================================

    public function wspExecutionIndex()
    {
        return view('wsp.mrp.wsp_execution');
    }

    public function copySapData($requestId)
    {
        /** @var WspMrpRequestModel $mrpRequest */
        $mrpRequest = WspMrpRequestModel::with('items')->findOrFail($requestId);

        $activeItems = $mrpRequest->items->filter(fn($it) => strtolower((string) $it->status) !== 'rejected')->values();
        $mids = $activeItems->pluck('mid')->filter()->unique()->values()->all();
        $masterRowsByMid = !empty($mids)
            ? WspMrpMasterModel::whereIn('mid', $mids)->get()->groupBy('mid')
            : collect();

        $reqDept = strtolower(trim((string) $mrpRequest->departemen));
        $reqBagian = strtolower(trim((string) ($mrpRequest->bagian ?? '')));

        $fmtNum = function ($val) {
            $num = (float) $val;
            return floor($num) == $num
                ? (string) (int) round($num)
                : rtrim(rtrim(number_format($num, 3, '.', ''), '0'), '.');
        };

        $itemsData = [];
        $mrp1Lines = ["T-Code\tMaterial\tPlant\tMRP Group\tMRP Type\tMRP Controller\tLot Size\tMaximum Stock Level"];
        $mrp2Lines = ["T-Code\tMaterial\tPlant\tProcurement Type\tStorage Loc EP\tSchedMargin Key\tSafety Stock"];
        $mrp3Lines = ["T-Code\tMaterial\tPlant\tPeriod Indicator\tStrategy Group\tAvailability Check"];
        $summaryLines = ["T-Code\tMID\tDeskripsi\tUoM\tAksi\tTotal Stock\tSafety Stock (MRP 2)\tMax Stock Level (MRP 1)"];

        foreach ($activeItems as $item) {
            $otherDeptQty = 0.0;
            $existingRows = $masterRowsByMid->get($item->mid) ?? collect();
            foreach ($existingRows as $mRow) {
                $mDept = strtolower(trim((string) $mRow->departemen));
                $mBagian = strtolower(trim((string) ($mRow->bagian ?? '')));
                if ($mDept === $reqDept && $mBagian === $reqBagian) {
                    continue;
                }
                $otherDeptQty += (float) $mRow->qty_mrp;
            }

            $aksi = strtolower((string) $item->tipe_aksi);
            $targetDeptQty = $aksi === 'delete' ? 0.0 : (float) $item->qty_requirement;
            $totalStock = $otherDeptQty + $targetDeptQty;
            $safetyStock = $totalStock * 3;
            $maxStockLevel = $safetyStock * 2;
            $tcode = $aksi === 'add' ? 'MM01' : 'MM02';
            $mrpType = ($aksi === 'delete' && $totalStock <= 0) ? 'ND' : 'PD';

            $mrp1 = [
                'material' => $item->mid,
                'plant' => '1006',
                'mrp_group' => '0000',
                'mrp_type' => $mrpType,
                'mrp_controller' => '003',
                'lot_size' => 'HB',
                'max_stock_level' => $maxStockLevel,
            ];
            $mrp2 = [
                'material' => $item->mid,
                'plant' => '1006',
                'procurement_type' => 'F',
                'storage_loc_ep' => 'G001',
                'sched_margin_key' => '000',
                'safety_stock' => $safetyStock,
            ];
            $mrp3 = [
                'material' => $item->mid,
                'plant' => '1006',
                'period_indicator' => 'M',
                'strategy_group' => '40',
                'availability_check' => '01',
            ];

            $itemsData[] = [
                'id' => $item->id,
                'mid' => $item->mid,
                'deskripsi' => $item->deskripsi,
                'uom' => $item->uom,
                'tipe_aksi' => $aksi,
                'tcode' => $tcode,
                'qty_as_is' => (float) $item->qty_as_is,
                'qty_requirement' => (float) $item->qty_requirement,
                'other_dept_qty' => $otherDeptQty,
                'total_stock' => $totalStock,
                'safety_stock' => $safetyStock,
                'max_stock_level' => $maxStockLevel,
                'status_sap' => $item->status_sap,
                'mrp1' => $mrp1,
                'mrp2' => $mrp2,
                'mrp3' => $mrp3,
            ];

            $mrp1Lines[] = "{$tcode}\t{$item->mid}\t1006\t0000\t{$mrpType}\t003\tHB\t" . $fmtNum($maxStockLevel);
            $mrp2Lines[] = "{$tcode}\t{$item->mid}\t1006\tF\tG001\t000\t" . $fmtNum($safetyStock);
            $mrp3Lines[] = "{$tcode}\t{$item->mid}\t1006\tM\t40\t01";
            $summaryLines[] = "{$tcode}\t{$item->mid}\t{$item->deskripsi}\t{$item->uom}\t" . strtoupper($aksi) . "\t" . $fmtNum($totalStock) . "\t" . $fmtNum($safetyStock) . "\t" . $fmtNum($maxStockLevel);
        }

        return response()->json([
            'success' => true,
            'no_doc' => $mrpRequest->no_doc,
            'total_items' => count($itemsData),
            'items' => $itemsData,
            'tsv_mrp1' => implode("\n", $mrp1Lines),
            'tsv_mrp2' => implode("\n", $mrp2Lines),
            'tsv_mrp3' => implode("\n", $mrp3Lines),
            'raw_tsv' => implode("\n", $summaryLines),
        ]);
    }

    public function markItemSapCompleted(Request $request, $itemId)
    {
        /** @var WspMrpRequestItemModel $item */
        $item = WspMrpRequestItemModel::with('request')->findOrFail($itemId);

        if ($item->status_sap === 'updated') {
            return response()->json([
                'success' => false,
                'message' => 'Item ini sudah berstatus selesai diupdate ke SAP.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            $item->update([
                'status_sap' => 'updated',
                'sap_updated_at' => now(),
                'sap_updated_by' => Auth::id(),
            ]);

            // Sinkronisasi otomatis ke wsp_mrp_master
            $departemen = $item->request->departemen;
            $bagian = $item->request->bagian ?? '';
            $master = WspMrpMasterModel::where('mid', $item->mid)
                ->where('departemen', $departemen)
                ->where('bagian', $bagian)
                ->first();

            $qtyBefore = $master ? (float) $master->qty_mrp : 0;
            $qtyAfter = (float) $item->qty_requirement;

            if ($item->tipe_aksi === 'add' || !$master) {
                $master = WspMrpMasterModel::updateOrCreate(
                    ['mid' => $item->mid, 'departemen' => $departemen, 'bagian' => $bagian],
                    [
                        'deskripsi' => $item->deskripsi,
                        'uom' => $item->uom,
                        'qty_mrp' => $qtyAfter,
                        'status_health' => 'healthy',
                        'last_updated_by' => Auth::id(),
                    ]
                );
            } elseif ($item->tipe_aksi === 'delete') {
                $master->update([
                    'qty_mrp' => 0,
                    'last_updated_by' => Auth::id(),
                ]);
            } else { // revise
                $master->update([
                    'qty_mrp' => $qtyAfter,
                    'deskripsi' => $item->deskripsi,
                    'uom' => $item->uom,
                    'last_updated_by' => Auth::id(),
                ]);
            }

            // Catat Log Perubahan
            WspMrpLogModel::create([
                'mrp_master_id' => $master->id,
                'mrp_request_id' => $item->request->id,
                'mid' => $item->mid,
                'tipe_aksi' => $item->tipe_aksi,
                'qty_before' => $qtyBefore,
                'qty_after' => $qtyAfter,
                'user_id' => Auth::id(),
                'keterangan' => "Update SAP via Dokumen {$item->request->no_doc}",
            ]);

            // Cek apakah seluruh items yang disetujui pada request ini sudah updated
            $pendingApprovedItems = WspMrpRequestItemModel::where('mrp_request_id', $item->request->id)
                ->where('status', '!=', 'rejected')
                ->where('status_sap', 'pending')
                ->exists();

            $allDone = !$pendingApprovedItems;

            if ($allDone) {
                $item->request->update([
                    'status' => 'finished',
                    'status_sap' => 'completed',
                    'completed_at' => now(),
                    'completed_by' => Auth::id(),
                ]);

                // Level 5 (Admin WSP) disetujui / selesai
                $level5 = $item->request->approvals()->where('level', 5)->first();
                if ($level5) {
                    $level5->update([
                        'status' => 'approved',
                        'catatan' => 'Selesai dieksekusi ke SAP dan Master MRP oleh Admin WSP',
                        'action_at' => now(),
                        'action_by' => Auth::id(),
                    ]);
                }

                // Kirim notifikasi portal & email ke Pemohon bahwa seluruh item dokumen telah selesai dieksekusi SAP
                $this->sendMrpNotification(
                    $item->request->user_id,
                    $item->request,
                    "Eksekusi SAP Selesai: {$item->request->no_doc}",
                    "Pengajuan MRP {$item->request->no_doc} Anda telah selesai dieksekusi ke SAP oleh Tim WSP dan Master MRP telah diperbarui.",
                    '/mrp/history',
                    [
                        'mode' => 'status',
                        'status_type' => 'finished',
                    ]
                );
            } else {
                $item->request->update(['status_sap' => 'partial']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "MID {$item->mid} berhasil ditandai selesai ke SAP & Data Master MRP otomatis terupdate.",
                'is_all_done' => $allDone
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Mark Item SAP Completed Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses update SAP: ' . $e->getMessage()
            ], 500);
        }
    }

    public function markAllSapCompleted(Request $request, $requestId)
    {
        /** @var WspMrpRequestModel $mrpRequest */
        $mrpRequest = WspMrpRequestModel::with('items')->findOrFail($requestId);

        $pendingItems = $mrpRequest->items()
            ->where('status', '!=', 'rejected')
            ->where('status_sap', 'pending')
            ->get();

        if ($pendingItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Semua item pada dokumen ini sudah berstatus selesai ke SAP.'
            ], 422);
        }

        DB::beginTransaction();
        try {
            $departemen = $mrpRequest->departemen;

            foreach ($pendingItems as $item) {
                $item->update([
                    'status_sap' => 'updated',
                    'sap_updated_at' => now(),
                    'sap_updated_by' => Auth::id(),
                ]);

                $bagian = $item->request->bagian ?? '';
                $master = WspMrpMasterModel::where('mid', $item->mid)
                    ->where('departemen', $departemen)
                    ->where('bagian', $bagian)
                    ->first();

                $qtyBefore = $master ? (float) $master->qty_mrp : 0;
                $qtyAfter = (float) $item->qty_requirement;

                if ($item->tipe_aksi === 'add' || !$master) {
                    $master = WspMrpMasterModel::updateOrCreate(
                        ['mid' => $item->mid, 'departemen' => $departemen, 'bagian' => $bagian],
                        [
                            'deskripsi' => $item->deskripsi,
                            'uom' => $item->uom,
                            'qty_mrp' => $qtyAfter,
                            'status_health' => 'healthy',
                            'last_updated_by' => Auth::id(),
                        ]
                    );
                } elseif ($item->tipe_aksi === 'delete') {
                    $master->update([
                        'qty_mrp' => 0,
                        'last_updated_by' => Auth::id(),
                    ]);
                } else { // revise
                    $master->update([
                        'qty_mrp' => $qtyAfter,
                        'deskripsi' => $item->deskripsi,
                        'uom' => $item->uom,
                        'last_updated_by' => Auth::id(),
                    ]);
                }

                WspMrpLogModel::create([
                    'mrp_master_id' => $master->id,
                    'mrp_request_id' => $mrpRequest->id,
                    'mid' => $item->mid,
                    'tipe_aksi' => $item->tipe_aksi,
                    'qty_before' => $qtyBefore,
                    'qty_after' => $qtyAfter,
                    'user_id' => Auth::id(),
                    'keterangan' => "Update SAP Massal via Dokumen {$mrpRequest->no_doc}",
                ]);
            }

            $mrpRequest->update([
                'status' => 'finished',
                'status_sap' => 'completed',
                'completed_at' => now(),
                'completed_by' => Auth::id(),
            ]);

            $level5 = $mrpRequest->approvals()->where('level', 5)->first();
            if ($level5) {
                $level5->update([
                    'status' => 'approved',
                    'catatan' => 'Selesai dieksekusi ke SAP dan Master MRP oleh Admin WSP',
                    'action_at' => now(),
                    'action_by' => Auth::id(),
                ]);
            }

            // Kirim notifikasi portal & email ke Pemohon bahwa seluruh item dokumen telah selesai dieksekusi SAP
            $this->sendMrpNotification(
                $mrpRequest->user_id,
                $mrpRequest,
                "Eksekusi SAP Selesai: {$mrpRequest->no_doc}",
                "Pengajuan MRP {$mrpRequest->no_doc} Anda telah selesai dieksekusi ke SAP oleh Tim WSP dan Master MRP telah diperbarui.",
                '/mrp/history',
                [
                    'mode' => 'status',
                    'status_type' => 'finished',
                ]
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Seluruh item pada dokumen {$mrpRequest->no_doc} berhasil dieksekusi ke SAP dan status dokumen kini Finished."
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Mark All SAP Completed Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses eksekusi SAP: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // 5. PR BULANAN & RESERVASI (HEALTH CHECK)
    // ==========================================

    public function monthlyIndex()
    {
        return view('wsp.mrp.monthly');
    }

    public function getMonthlyData(Request $request)
    {
        $query = WspMrpMonthlyRecordModel::with('user:id,nama_lengkap,username');

        if ($request->filled('periode')) {
            $query->where('periode_bulan', $request->periode);
        }

        if ($request->filled('status_health')) {
            $query->where('status_health', $request->status_health);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('mid', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('no_pr', 'like', "%{$search}%");
            });
        }

        $data = $query->orderBy('mid', 'asc')->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function storeMonthlyRecord(Request $request)
    {
        $request->validate([
            'periode_bulan' => 'required|string|regex:/^\d{4}-\d{2}$/',
            'mid' => 'required|string',
            'no_pr' => 'nullable|string',
            'pr_date' => 'nullable|date',
            'qty_pr' => 'required|numeric|min:0',
            'qty_reservasi_3m' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $hasReservation = (float) $request->qty_reservasi_3m > 0;
            $statusHealth = $hasReservation ? 'healthy' : 'need_review';

            $barang = BarangModel::where('mid_barang', $request->mid)->first();
            $master = WspMrpMasterModel::where('mid', $request->mid)->first();

            $record = WspMrpMonthlyRecordModel::updateOrCreate(
                [
                    'periode_bulan' => $request->periode_bulan,
                    'mid' => $request->mid
                ],
                [
                    'deskripsi' => $master ? $master->deskripsi : ($barang ? $barang->nama_barang : $request->mid),
                    'departemen' => $master ? $master->departemen : 'WSP',
                    'no_pr' => $request->no_pr,
                    'pr_date' => $request->pr_date,
                    'qty_pr' => $request->qty_pr,
                    'qty_reservasi_3m' => $request->qty_reservasi_3m,
                    'has_reservation' => $hasReservation,
                    'status_health' => $statusHealth,
                    'uploaded_by' => Auth::id(),
                ]
            );

            // Update master health status jika master ada
            if ($master) {
                $master->update([
                    'status_health' => $statusHealth,
                    'has_reservation_3m' => $hasReservation,
                    'last_reservation_check_at' => now(),
                    'last_pr_number' => $request->no_pr ?: $master->last_pr_number,
                    'last_pr_date' => $request->pr_date ?: $master->last_pr_date,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Data bulanan periode {$request->periode_bulan} untuk MID {$request->mid} berhasil disimpan (Status: {$statusHealth}).",
                'data' => $record
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Store Monthly Record Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data bulanan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getNeedReviewItems(Request $request)
    {
        try {
            $window = $this->getRolling3MonthWindow();
            $hasResData = $window['has_data'];
            $periodeLabel = $window['periode_label'];

            $resTotals = $hasResData
                ? WspMrpReservationModel::whereBetween('pstng_date', [$window['start_date'], $window['end_date']])
                ->select('material', DB::raw('SUM(quantity) as total_qty'), DB::raw('COUNT(*) as trx_count'))
                ->groupBy('material')
                ->get()
                ->keyBy('material')
                : collect();

            $allMasters = WspMrpMasterModel::orderBy('departemen', 'asc')
                ->orderBy('mid', 'asc')
                ->get();

            $departments = $allMasters->pluck('departemen')
                ->filter()
                ->map(fn($d) => strtoupper(trim($d)))
                ->unique()
                ->sort()
                ->values()
                ->all();

            $filterDept = $request->filled('departemen') ? strtoupper(trim($request->departemen)) : null;
            $filterSearch = $request->filled('search') ? strtolower(trim($request->search)) : null;

            $items = $allMasters->map(function ($row) use ($hasResData, $resTotals) {
                $liveUsage = $hasResData
                    ? (float) ($resTotals->get($row->mid)->total_qty ?? 0)
                    : (float) ($row->usage_3m ?? 0);

                return [
                    'id' => $row->id,
                    'mid' => $row->mid,
                    'deskripsi' => $row->deskripsi,
                    'uom' => $row->uom ?: 'PCS',
                    'departemen' => strtoupper(trim((string) $row->departemen)),
                    'bagian' => $row->bagian,
                    'qty_mrp' => (float) $row->qty_mrp,
                    'qty_mrp_3m' => (float) $row->qty_mrp * 3,
                    'usage_3m' => $liveUsage,
                    'status_health' => $liveUsage > 0 ? 'healthy' : 'need_review',
                ];
            })->filter(function ($item) use ($filterDept, $filterSearch) {
                if ($item['usage_3m'] > 0 && $item['status_health'] !== 'need_review') {
                    return false;
                }
                if ($filterDept && $item['departemen'] !== $filterDept) {
                    return false;
                }
                if ($filterSearch) {
                    $haystack = strtolower($item['mid'] . ' ' . ($item['deskripsi'] ?? ''));
                    if (!str_contains($haystack, $filterSearch)) {
                        return false;
                    }
                }
                return true;
            })->values();

            $users = User::where('is_active', true)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->whereRaw("LOWER(COALESCE(jabatan, '')) != 'operator'")
                ->orderBy('departemen', 'asc')
                ->orderBy('nama_lengkap', 'asc')
                ->get(['id', 'nama_lengkap', 'username', 'email', 'departemen', 'bagian', 'jabatan']);

            return response()->json([
                'success' => true,
                'has_reservation_data' => $hasResData,
                'reservation_rows' => $window['window_rows'],
                'total_history_rows' => $window['total_rows'],
                'periode_label' => $periodeLabel,
                'departments' => $departments,
                'items' => $items,
                'users' => $users,
            ]);
        } catch (\Throwable $e) {
            Log::error('WSP MRP Get Need Review Items Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data Need Review: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function sendNeedReviewEmail(Request $request)
    {
        $request->validate([
            'emails' => 'required|array|min:1',
            'emails.*' => 'required|email',
            'master_ids' => 'required|array|min:1',
            'master_ids.*' => 'integer|exists:wsp_mrp_master,id',
            'departemen' => 'nullable|string|max:100',
            'catatan' => 'nullable|string|max:1000',
        ]);

        try {
            $mastersQuery = WspMrpMasterModel::whereIn('id', $request->master_ids);
            if ($request->filled('departemen')) {
                $mastersQuery->whereRaw('UPPER(TRIM(departemen)) = ?', [strtoupper(trim($request->departemen))]);
            }
            $masters = $mastersQuery
                ->orderBy('departemen', 'asc')
                ->orderBy('mid', 'asc')
                ->get();

            if ($masters->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada item MRP yang valid untuk dikirim.'
                ], 422);
            }

            $window = $this->getRolling3MonthWindow();
            $hasResData = $window['has_data'];
            $resTotals = $hasResData
                ? WspMrpReservationModel::whereBetween('pstng_date', [$window['start_date'], $window['end_date']])
                ->whereIn('material', $masters->pluck('mid')->unique())
                ->select('material', DB::raw('SUM(quantity) as total_qty'))
                ->groupBy('material')
                ->pluck('total_qty', 'material')
                : collect();

            $periodeLabel = $hasResData
                ? $window['periode_label']
                : Carbon::now()->translatedFormat('F Y');

            $itemsPayload = $masters->map(function ($row) use ($hasResData, $resTotals) {
                $liveUsage = $hasResData
                    ? (float) ($resTotals[$row->mid] ?? 0)
                    : (float) ($row->usage_3m ?? 0);

                return [
                    'id' => $row->id,
                    'mid' => $row->mid,
                    'deskripsi' => $row->deskripsi,
                    'uom' => $row->uom ?: 'PCS',
                    'departemen' => strtoupper(trim((string) $row->departemen)),
                    'bagian' => $row->bagian,
                    'qty_mrp' => (float) $row->qty_mrp,
                    'qty_mrp_3m' => (float) $row->qty_mrp * 3,
                    'usage_3m' => $liveUsage,
                ];
            })->values()->all();

            $departemenLabel = $request->filled('departemen')
                ? strtoupper(trim($request->departemen))
                : ($masters->pluck('departemen')->filter()->map(fn($d) => strtoupper(trim($d)))->unique()->implode(', ') ?: 'Semua Departemen');

            $senderName = Auth::user()->nama_lengkap ?? Auth::user()->username ?? 'Admin WSP';
            $emails = collect($request->emails)
                ->map(fn($e) => strtolower(trim($e)))
                ->filter()
                ->unique()
                ->values()
                ->all();

            SendMrpNeedReviewEmail::dispatch(
                $emails,
                $itemsPayload,
                $departemenLabel,
                $periodeLabel,
                $request->catatan,
                $senderName,
                url('/mrp/request')
            );

            Log::info('WSP MRP Email Need Review masuk antrean queue', [
                'recipients' => $emails,
                'sender' => $senderName,
                'departemen' => $departemenLabel,
                'total_items' => count($itemsPayload),
                'mids' => collect($itemsPayload)->pluck('mid')->unique()->values()->all(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Email evaluasi Need Review untuk ' . count($itemsPayload) . ' item MRP telah dimasukkan ke antrean pengiriman untuk ' . count($emails) . ' penerima.'
            ]);
        } catch (\Throwable $e) {
            Log::error('WSP MRP Send Email Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // 6. DYNAMIC APPROVAL CONFIGURATION (ADMIN)
    // ==========================================

    public function configIndex()
    {
        $users = User::where('is_active', true)
            ->orderBy('nama_lengkap', 'asc')
            ->get(['id', 'nama_lengkap', 'username', 'jabatan', 'departemen', 'bagian']);

        // Mengambil data departemen dan bagian langsung dari Master Organisasi (Super cepat & dinamis)
        $masterDepts = MasterDepartemenModel::where('is_active', true)->orderBy('nama', 'asc')->get();
        $departemens = $masterDepts->pluck('nama')->toArray();
        if (empty($departemens)) {
            $departemens = User::select('departemen')->whereNotNull('departemen')->distinct()->pluck('departemen')->toArray();
        }

        $bagians = MasterBagianModel::with('departemen')
            ->where('is_active', true)
            ->orderBy('nama', 'asc')
            ->get()
            ->map(function ($b) {
                return (object) [
                    'id' => $b->id,
                    'kode' => $b->kode,
                    'nama' => $b->nama,
                    'bagian' => \Illuminate\Support\Str::snake(strtolower($b->nama)),
                    'departemen' => $b->departemen ? $b->departemen->nama : '',
                    'dept_code' => $b->departemen ? $b->departemen->kode : '',
                ];
            });

        return view('wsp.mrp.config_approval', compact('users', 'departemens', 'bagians', 'masterDepts'));
    }

    public function getConfigData(Request $request)
    {
        $query = WspMrpApprovalConfigModel::with('approver:id,nama_lengkap,username,jabatan,departemen,bagian');

        if ($request->filled('departemen')) {
            $query->where('departemen', $request->departemen);
        }

        if ($request->filled('bagian')) {
            if ($request->bagian === 'ALL') {
                $query->whereNull('bagian');
            } else {
                $query->where('bagian', $request->bagian);
            }
        }

        $configs = $query->orderBy('departemen', 'asc')
            ->orderBy('bagian', 'asc')
            ->orderBy('level', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $configs
        ]);
    }

    public function storeConfig(Request $request)
    {
        $request->validate([
            'rule_id' => 'nullable|exists:wsp_mrp_approval_configs,id',
            'departemen' => 'required|string',
            'bagian' => 'nullable|string|max:100',
            'level' => 'required|integer|min:1|max:10',
            'role_name' => 'required|string|max:100',
            'approver_id' => 'required|exists:users,id',
        ]);

        $bagian = ($request->filled('bagian') && $request->bagian !== 'ALL') ? trim($request->bagian) : null;

        if ($request->filled('rule_id')) {
            $config = WspMrpApprovalConfigModel::findOrFail($request->rule_id);
            $config->update([
                'departemen' => $request->departemen,
                'bagian' => $bagian,
                'level' => $request->level,
                'role_name' => $request->role_name,
                'approver_id' => $request->approver_id,
                'is_active' => true,
            ]);
        } else {
            $config = WspMrpApprovalConfigModel::updateOrCreate(
                [
                    'departemen' => $request->departemen,
                    'bagian' => $bagian,
                    'level' => $request->level,
                ],
                [
                    'role_name' => $request->role_name,
                    'approver_id' => $request->approver_id,
                    'is_active' => true,
                ]
            );
        }

        $bagianLabel = $bagian ? " (Bagian: " . strtoupper(str_replace('_', ' ', $bagian)) . ")" : " (Semua Bagian)";

        return response()->json([
            'success' => true,
            'message' => "Rule approval untuk {$request->departemen}{$bagianLabel} Level {$request->level} berhasil disimpan.",
            'data' => $config
        ]);
    }

    public function deleteConfig($id)
    {
        $config = WspMrpApprovalConfigModel::findOrFail($id);
        $config->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rule approval berhasil dihapus.'
        ]);
    }

    // ==========================================
    // 7. RESERVASI 3 BULAN (GAMBAR 2)
    // ==========================================

    public function getReservationData(Request $request)
    {
        $window = $this->getRolling3MonthWindow();
        $query = WspMrpReservationModel::with('user:id,nama_lengkap,username');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('material', 'like', "%{$search}%")
                    ->orWhere('material_description', 'like', "%{$search}%")
                    ->orWhere('mat_doc', 'like', "%{$search}%")
                    ->orWhere('order_no', 'like', "%{$search}%")
                    ->orWhere('cost_ctr', 'like', "%{$search}%");
            });
        }

        if ($request->filled('mvt')) {
            $query->where('mvt', $request->mvt);
        }

        if ($request->filled('batch')) {
            $query->where('batch_upload', $request->batch);
        }

        $dateFrom = $request->filled('date_from') ? $request->date_from : null;
        $dateTo = $request->filled('date_to') ? $request->date_to : null;
        $periodMode = $request->input('period_mode', 'rolling_3m');

        if ($dateFrom || $dateTo) {
            if ($dateFrom) {
                $query->whereDate('pstng_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('pstng_date', '<=', $dateTo);
            }
        } elseif ($periodMode === 'rolling_3m' && $window['has_data']) {
            $query->whereBetween('pstng_date', [$window['start_date'], $window['end_date']]);
        }

        $data = $query->orderBy('pstng_date', 'desc')->orderBy('id', 'desc')->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'window' => $window,
            'data' => $data
        ]);
    }

    public function uploadReservation(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt'
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        DB::beginTransaction();
        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (empty($rows)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File Excel kosong atau tidak terbaca.'
                ], 422);
            }

            // Cari baris header secara fleksibel (mendukung header di row 1 maupun baris lainnya)
            $headerRowIdx = null;
            $colMap = [];
            foreach ($rows as $rIdx => $row) {
                $rowLower = array_map(function ($val) {
                    $clean = ltrim((string) $val, "\xEF\xBB\xBF");
                    return strtolower(trim($clean));
                }, $row);

                if (in_array('material', $rowLower) || in_array('mid', $rowLower)) {
                    $headerRowIdx = $rIdx;
                    foreach ($rowLower as $colLetter => $headerName) {
                        if ($headerName === 'material' || $headerName === 'mid') {
                            $colMap['material'] = $colLetter;
                        } elseif ($headerName === 'mvt' || str_contains($headerName, 'movement type') && !str_contains($headerName, 'text')) {
                            $colMap['mvt'] = $colLetter;
                        } elseif ($headerName === 'time' || $headerName === 'waktu') {
                            $colMap['time'] = $colLetter;
                        } elseif (str_contains($headerName, 'entry date') || $headerName === 'entry_date') {
                            $colMap['entry_date'] = $colLetter;
                        } elseif (str_contains($headerName, 'pstng date') || str_contains($headerName, 'posting date') || $headerName === 'pstng_date') {
                            $colMap['pstng_date'] = $colLetter;
                        } elseif ($headerName === 'quantity' || $headerName === 'qty' || $headerName === 'jumlah') {
                            $colMap['quantity'] = $colLetter;
                        } elseif ($headerName === 'eun' || $headerName === 'uom' || $headerName === 'satuan' || $headerName === 'un') {
                            $colMap['eun'] = $colLetter;
                        } elseif (str_contains($headerName, 'mat. doc') || str_contains($headerName, 'mat doc') || str_contains($headerName, 'material document')) {
                            $colMap['mat_doc'] = $colLetter;
                        } elseif (str_contains($headerName, 'material description') || $headerName === 'deskripsi') {
                            $colMap['material_description'] = $colLetter;
                        } elseif (str_contains($headerName, 'movement type text') || str_contains($headerName, 'mvt text')) {
                            $colMap['movement_type_text'] = $colLetter;
                        } elseif ($headerName === 'order' || $headerName === 'order no' || $headerName === 'wo') {
                            $colMap['order_no'] = $colLetter;
                        } elseif (str_contains($headerName, 'cost ctr') || str_contains($headerName, 'cost center') || $headerName === 'cc') {
                            $colMap['cost_ctr'] = $colLetter;
                        }
                    }
                    break;
                }
            }

            if (!$headerRowIdx || !isset($colMap['material']) || !isset($colMap['quantity'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format file tidak sesuai. Header Material dan Quantity wajib ada.'
                ], 422);
            }

            $batchId = 'RES_' . date('Ymd_His');
            $parsedRows = [];
            $fileMinDate = null;
            $fileMaxDate = null;

            foreach ($rows as $rIdx => $row) {
                if ($rIdx <= $headerRowIdx) continue;

                $material = trim((string)($row[$colMap['material']] ?? ''));
                if (empty($material) || strtolower($material) === 'material') continue;

                $eun = isset($colMap['eun']) ? strtoupper(trim((string)($row[$colMap['eun']] ?? 'PCS'))) : 'PCS';
                $rawQty = $row[$colMap['quantity']] ?? 0;
                $qty = $this->parseQuantityValue($rawQty, $eun);

                $entryDate = isset($colMap['entry_date']) ? $this->parseDateValue($row[$colMap['entry_date']]) : null;
                $pstngDate = isset($colMap['pstng_date']) ? $this->parseDateValue($row[$colMap['pstng_date']]) : null;
                if (!$pstngDate) $pstngDate = $entryDate ?: date('Y-m-d');

                if ($fileMinDate === null || $pstngDate < $fileMinDate) $fileMinDate = $pstngDate;
                if ($fileMaxDate === null || $pstngDate > $fileMaxDate) $fileMaxDate = $pstngDate;

                $matDesc = isset($colMap['material_description']) ? trim((string)($row[$colMap['material_description']] ?? '')) : null;
                if (empty($matDesc)) {
                    $barang = BarangModel::where('mid_barang', $material)->first();
                    $matDesc = $barang ? $barang->nama_barang : 'Material ' . $material;
                }

                $mvt = isset($colMap['mvt']) ? trim((string)($row[$colMap['mvt']] ?? '')) : null;
                $time = isset($colMap['time']) ? trim((string)($row[$colMap['time']] ?? '')) : null;
                $matDoc = isset($colMap['mat_doc']) ? trim((string)($row[$colMap['mat_doc']] ?? '')) : null;
                $orderNo = isset($colMap['order_no']) ? trim((string)($row[$colMap['order_no']] ?? '')) : null;
                $costCtr = isset($colMap['cost_ctr']) ? trim((string)($row[$colMap['cost_ctr']] ?? '')) : null;

                $sig = strtolower(trim((string) $matDoc))
                    . '|' . trim((string) $material)
                    . '|' . $pstngDate
                    . '|' . trim((string) $mvt)
                    . '|' . trim((string) $time)
                    . '|' . number_format((float) $qty, 3, '.', '')
                    . '|' . trim((string) $orderNo)
                    . '|' . trim((string) $costCtr);

                $parsedRows[] = [
                    '_sig' => $sig,
                    'material' => $material,
                    'mvt' => $mvt,
                    'time' => $time,
                    'entry_date' => $entryDate,
                    'pstng_date' => $pstngDate,
                    'quantity' => $qty,
                    'eun' => $eun,
                    'mat_doc' => $matDoc,
                    'material_description' => $matDesc,
                    'movement_type_text' => isset($colMap['movement_type_text']) ? trim((string)($row[$colMap['movement_type_text']] ?? '')) : null,
                    'order_no' => $orderNo,
                    'cost_ctr' => $costCtr,
                    'batch_upload' => $batchId,
                    'uploaded_by' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Anti-duplikat multiset terhadap histori yang sudah ada pada rentang tanggal file
            $existingCounts = [];
            if ($fileMinDate && $fileMaxDate) {
                $existingRows = DB::table('wsp_mrp_reservations')
                    ->whereBetween('pstng_date', [$fileMinDate, $fileMaxDate])
                    ->get(['mat_doc', 'material', 'pstng_date', 'mvt', 'time', 'quantity', 'order_no', 'cost_ctr']);

                foreach ($existingRows as $er) {
                    $eSig = strtolower(trim((string) $er->mat_doc))
                        . '|' . trim((string) $er->material)
                        . '|' . substr((string) $er->pstng_date, 0, 10)
                        . '|' . trim((string) $er->mvt)
                        . '|' . trim((string) $er->time)
                        . '|' . number_format((float) $er->quantity, 3, '.', '')
                        . '|' . trim((string) $er->order_no)
                        . '|' . trim((string) $er->cost_ctr);
                    $existingCounts[$eSig] = ($existingCounts[$eSig] ?? 0) + 1;
                }
            }

            $insertData = [];
            $importedCount = 0;
            $skippedCount = 0;
            $seenInFile = [];

            foreach ($parsedRows as $pRow) {
                $sig = $pRow['_sig'];
                unset($pRow['_sig']);

                $seenInFile[$sig] = ($seenInFile[$sig] ?? 0) + 1;
                if ($seenInFile[$sig] <= ($existingCounts[$sig] ?? 0)) {
                    $skippedCount++;
                    continue;
                }

                $insertData[] = $pRow;
                $importedCount++;

                if (count($insertData) >= 500) {
                    WspMrpReservationModel::insert($insertData);
                    $insertData = [];
                }
            }

            if (!empty($insertData)) {
                WspMrpReservationModel::insert($insertData);
            }

            // Hitung akumulasi total reservasi per Material khusus jendela Rolling 3 Bulan Terakhir
            $window = $this->getRolling3MonthWindow();
            $latestResTotals = $window['has_data']
                ? WspMrpReservationModel::whereBetween('pstng_date', [$window['start_date'], $window['end_date']])
                    ->select('material', DB::raw('SUM(quantity) as total_qty'))
                    ->groupBy('material')
                    ->pluck('total_qty', 'material')
                : collect();

            // Update Master MRP untuk semua MID yang ada
            $allMasterMids = WspMrpMasterModel::pluck('mid')->unique();
            $updatedMidCount = 0;

            foreach ($allMasterMids as $mid) {
                $usage = (float)($latestResTotals[$mid] ?? 0);
                $hasReservation = ($usage > 0);
                $health = $hasReservation ? 'healthy' : 'need_review';

                WspMrpMasterModel::where('mid', $mid)->update([
                    'usage_3m' => $usage,
                    'has_reservation_3m' => $hasReservation,
                    'status_health' => $health,
                    'last_reservation_check_at' => now(),
                ]);

                // Sinkronkan ke monthly records
                WspMrpMonthlyRecordModel::updateOrCreate(
                    ['periode_bulan' => date('Y-m'), 'mid' => $mid],
                    [
                        'qty_reservasi_3m' => $usage,
                        'has_reservation' => $hasReservation,
                        'status_health' => $health,
                        'uploaded_by' => Auth::id()
                    ]
                );

                $updatedMidCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Import selesai (Batch: {$batchId}): {$importedCount} baris baru masuk histori, {$skippedCount} baris duplikat dilewati. Usage 3 Bulan diperbarui untuk {$updatedMidCount} MID (Periode aktif: {$window['periode_label']})."
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Upload Reservation Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimpor file Reservasi 3 Bulan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadReservationTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reservasi 3 Bulan');


        // Row 1: Headers
        $headers = [
            'A1' => 'Material',
            'B1' => 'MvT',
            'C1' => 'Time',
            'D1' => 'Entry Date',
            'E1' => 'Pstng Date',
            'F1' => 'Quantity',
            'G1' => 'EUn',
            'H1' => 'Mat. Doc.',
            'I1' => 'Material Description',
            'J1' => 'Movement Type Text',
            'K1' => 'Order',
            'L1' => 'Cost Ctr'
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A1:L1')->getFont()->setBold(true);
        $sheet->getStyle('A1:L1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('EFEFEF');

        // Sample rows persis dari Gambar 2
        $samples = [
            ['60021266', '261', '9:22:35', '01.07.2026', '01.07.2026', 6, 'L', '4900724928', 'OLI RORED EPA 90', 'GI for order', '4040000009', ''],
            ['60021270', '261', '9:22:35', '01.07.2026', '01.07.2026', 25, 'L', '4900724928', 'OLI TURALIK 43', 'GI for order', '4040000009', ''],
            ['60022309', '261', '9:22:35', '01.07.2026', '01.07.2026', 1, 'PCS', '4900724928', 'PN70000-02070 FILTER RETURN', 'GI for order', '4040000009', ''],
            ['60002411', '201', '9:28:27', '01.07.2026', '01.07.2026', 1, 'KLG', '4900724974', 'CAT NIPPON PAINT NIPPE SILVER 315 @ 1KG', 'GI for cost center', '', '121104'],
            ['60007305', '201', '9:28:27', '01.07.2026', '01.07.2026', 2, 'PCS', '4900724974', 'KUAS CAT 3"', 'GI for cost center', '', '121104'],
            ['60025078', '201', '9:28:27', '01.07.2026', '01.07.2026', 20, 'PCS', '4900724974', 'MATA GERINDA POTONG SS 4" MEREK WD', 'GI for cost center', '', '121104'],
        ];

        $rowNum = 2;
        foreach ($samples as $row) {
            $colLetter = 'A';
            foreach ($row as $val) {
                $sheet->setCellValue($colLetter . $rowNum, $val);
                $colLetter++;
            }
            $rowNum++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Reservasi_3_Bulan_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function clearReservations()
    {
        WspMrpReservationModel::truncate();

        // Reset usage_3m pada master
        WspMrpMasterModel::query()->update([
            'usage_3m' => null,
            'has_reservation_3m' => false,
            'status_health' => 'need_review',
            'last_reservation_check_at' => null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Seluruh data reservasi 3 bulan berhasil dikosongkan dan Master MRP telah di-reset.'
        ]);
    }

    // ==========================================
    // 8. DATA PR MRP (GAMBAR 3)
    // ==========================================

    public function getPrData(Request $request)
    {
        $query = WspMrpPrModel::with('user:id,nama_lengkap,username');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('material', 'like', "%{$search}%")
                    ->orWhere('short_text', 'like', "%{$search}%")
                    ->orWhere('purch_req', 'like', "%{$search}%")
                    ->orWhere('pgr', 'like', "%{$search}%");
            });
        }

        if ($request->filled('batch')) {
            $query->where('batch_upload', $request->batch);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('release_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('release_date', '<=', $request->date_to);
        }

        $data = $query->orderBy('release_date', 'desc')->orderBy('id', 'desc')->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function uploadPr(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt'
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        DB::beginTransaction();
        try {
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (empty($rows)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File Excel kosong atau tidak terbaca.'
                ], 422);
            }

            // Cari baris header secara fleksibel (mendukung header di row 1 maupun baris lainnya)
            $headerRowIdx = null;
            $colMap = [];
            foreach ($rows as $rIdx => $row) {
                $rowLower = array_map(function ($val) {
                    $clean = ltrim((string) $val, "\xEF\xBB\xBF");
                    return strtolower(trim($clean));
                }, $row);

                if (in_array('purch.req.', $rowLower) || in_array('material', $rowLower) || in_array('short text', $rowLower)) {
                    $headerRowIdx = $rIdx;
                    foreach ($rowLower as $colLetter => $headerName) {
                        if (str_contains($headerName, 'req. date') || str_contains($headerName, 'req date')) {
                            $colMap['req_date'] = $colLetter;
                        } elseif (str_contains($headerName, 'release dt') || str_contains($headerName, 'release date')) {
                            $colMap['release_date'] = $colLetter;
                        } elseif (str_contains($headerName, 'purch.req') || str_contains($headerName, 'purch req') || str_contains($headerName, 'no pr')) {
                            $colMap['purch_req'] = $colLetter;
                        } elseif ($headerName === 'material' || $headerName === 'mid') {
                            $colMap['material'] = $colLetter;
                        } elseif (str_contains($headerName, 'short text') || str_contains($headerName, 'deskripsi')) {
                            $colMap['short_text'] = $colLetter;
                        } elseif ($headerName === 'quantity' || $headerName === 'qty') {
                            $colMap['quantity'] = $colLetter;
                        } elseif ($headerName === 'un' || $headerName === 'uom' || $headerName === 'satuan') {
                            $colMap['un'] = $colLetter;
                        } elseif ($headerName === 'pgr' || str_contains($headerName, 'purchasing group')) {
                            $colMap['pgr'] = $colLetter;
                        }
                    }
                    break;
                }
            }

            if (!$headerRowIdx || !isset($colMap['purch_req']) || !isset($colMap['material'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format file tidak sesuai. Header Purch.Req. dan Material wajib ada.'
                ], 422);
            }

            $batchId = 'PR_' . date('Ymd_His');
            $parsedRows = [];
            $fileMinDate = null;
            $fileMaxDate = null;

            foreach ($rows as $rIdx => $row) {
                if ($rIdx <= $headerRowIdx) continue;

                $purchReq = trim((string)($row[$colMap['purch_req']] ?? ''));
                $material = trim((string)($row[$colMap['material']] ?? ''));
                if (empty($purchReq) || empty($material) || strtolower($purchReq) === 'purch.req.' || strtolower($material) === 'material') continue;

                $un = isset($colMap['un']) ? strtoupper(trim((string)($row[$colMap['un']] ?? 'PCS'))) : 'PCS';
                $rawQty = $row[$colMap['quantity']] ?? 0;
                $qty = $this->parseQuantityValue($rawQty, $un);

                $reqDate = isset($colMap['req_date']) ? $this->parseDateValue($row[$colMap['req_date']]) : null;
                $releaseDate = isset($colMap['release_date']) ? $this->parseDateValue($row[$colMap['release_date']]) : null;
                if (!$releaseDate) $releaseDate = $reqDate ?: date('Y-m-d');

                if ($fileMinDate === null || $releaseDate < $fileMinDate) $fileMinDate = $releaseDate;
                if ($fileMaxDate === null || $releaseDate > $fileMaxDate) $fileMaxDate = $releaseDate;

                $shortText = isset($colMap['short_text']) ? trim((string)($row[$colMap['short_text']] ?? '')) : null;
                if (empty($shortText)) {
                    $barang = BarangModel::where('mid_barang', $material)->first();
                    $shortText = $barang ? $barang->nama_barang : 'Material ' . $material;
                }

                $pgr = isset($colMap['pgr']) ? trim((string)($row[$colMap['pgr']] ?? '')) : null;

                $sig = trim((string) $purchReq)
                    . '|' . trim((string) $material)
                    . '|' . $releaseDate
                    . '|' . number_format((float) $qty, 3, '.', '')
                    . '|' . trim((string) $pgr);

                $parsedRows[] = [
                    '_sig' => $sig,
                    'req_date' => $reqDate,
                    'release_date' => $releaseDate,
                    'purch_req' => $purchReq,
                    'material' => $material,
                    'short_text' => $shortText,
                    'quantity' => $qty,
                    'un' => $un,
                    'pgr' => $pgr,
                    'batch_upload' => $batchId,
                    'uploaded_by' => Auth::id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Anti-duplikat multiset terhadap histori PR yang sudah ada
            $existingCounts = [];
            if ($fileMinDate && $fileMaxDate) {
                $existingPrRows = DB::table('wsp_mrp_prs')
                    ->whereBetween('release_date', [$fileMinDate, $fileMaxDate])
                    ->get(['purch_req', 'material', 'release_date', 'quantity', 'pgr']);

                foreach ($existingPrRows as $ep) {
                    $eSig = trim((string) $ep->purch_req)
                        . '|' . trim((string) $ep->material)
                        . '|' . substr((string) $ep->release_date, 0, 10)
                        . '|' . number_format((float) $ep->quantity, 3, '.', '')
                        . '|' . trim((string) $ep->pgr);
                    $existingCounts[$eSig] = ($existingCounts[$eSig] ?? 0) + 1;
                }
            }

            $insertData = [];
            $importedCount = 0;
            $skippedCount = 0;
            $seenInFile = [];
            $affectedMaterials = [];

            foreach ($parsedRows as $pRow) {
                $sig = $pRow['_sig'];
                unset($pRow['_sig']);

                $affectedMaterials[$pRow['material']] = true;

                $seenInFile[$sig] = ($seenInFile[$sig] ?? 0) + 1;
                if ($seenInFile[$sig] <= ($existingCounts[$sig] ?? 0)) {
                    $skippedCount++;
                    continue;
                }

                $insertData[] = $pRow;
                $importedCount++;

                if (count($insertData) >= 500) {
                    WspMrpPrModel::insert($insertData);
                    $insertData = [];
                }
            }

            if (!empty($insertData)) {
                WspMrpPrModel::insert($insertData);
            }

            // Update Master MRP dengan PR terbaru (berdasarkan release_date paling baru di histori)
            foreach (array_keys($affectedMaterials) as $mat) {
                $latestPr = WspMrpPrModel::where('material', $mat)
                    ->orderBy('release_date', 'desc')
                    ->orderBy('id', 'desc')
                    ->first();

                if ($latestPr) {
                    $latestDate = $latestPr->release_date ? $latestPr->release_date->format('Y-m-d') : null;
                    WspMrpMasterModel::where('mid', $mat)->update([
                        'last_pr_number' => $latestPr->purch_req,
                        'last_pr_date' => $latestDate,
                    ]);

                    WspMrpMonthlyRecordModel::updateOrCreate(
                        ['periode_bulan' => date('Y-m'), 'mid' => $mat],
                        [
                            'no_pr' => $latestPr->purch_req,
                            'pr_date' => $latestDate,
                            'qty_pr' => $latestPr->quantity,
                            'uploaded_by' => Auth::id()
                        ]
                    );
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Import PR MRP selesai (Batch: {$batchId}): {$importedCount} baris baru masuk histori, {$skippedCount} baris duplikat dilewati."
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WSP MRP Upload PR Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimpor file PR MRP: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadPrTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data PR MRP');

        // Row 1: Headers persis Gambar 3
        $headers = [
            'A1' => 'Req. Date',
            'B1' => 'Release Dt',
            'C1' => 'Purch.Req.',
            'D1' => 'Material',
            'E1' => 'Short Text',
            'F1' => 'Quantity',
            'G1' => 'Un',
            'H1' => 'PGr'
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->getStyle('A1:H1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('EFEFEF');

        // Sample rows persis dari Gambar 3
        $samples = [
            ['28.10.2026', '28.10.2026', '5000034881', '70003170', 'LAKBAN BENING 2"', 1453, 'PCS', '110'],
            ['28.10.2026', '28.10.2026', '5000034882', '60000054', 'STECKER ARDE BROCO', 18, 'PCS', '107'],
            ['28.10.2026', '28.10.2026', '5000034883', '60000335', 'SKUN Y 1.5MM', 200, 'PCS', '107'],
            ['28.10.2026', '28.10.2026', '5000034884', '60000336', 'SKUN Y 2.5MM', 200, 'PCS', '107'],
            ['28.10.2026', '28.10.2026', '5000034916', '60000381', 'KAWAT LAS SS 308 NIKO 2.6MM @PACK 4 KG', 14, 'KG', '108'],
            ['28.10.2026', '28.10.2026', '5000034917', '60000855', 'PENGKI GAGANG', 2, 'PCS', '110'],
            ['28.10.2026', '28.10.2026', '5000034918', '60000860', 'PLR900 SOKLIN LANTAI 900 ML', 2, 'PCS', '110'],
        ];

        $rowNum = 2;
        foreach ($samples as $row) {
            $colLetter = 'A';
            foreach ($row as $val) {
                $sheet->setCellValue($colLetter . $rowNum, $val);
                $colLetter++;
            }
            $rowNum++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Data_PR_MRP_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function clearPrs()
    {
        WspMrpPrModel::truncate();

        WspMrpMasterModel::query()->update([
            'last_pr_number' => null,
            'last_pr_date' => null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Seluruh data PR MRP berhasil dikosongkan dan Master MRP telah di-reset.'
        ]);
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    private function getRolling3MonthWindow(): array
    {
        $stats = WspMrpReservationModel::selectRaw('COUNT(*) as total_rows, MAX(pstng_date) as max_date, MIN(pstng_date) as min_date')->first();
        $totalRows = (int) ($stats->total_rows ?? 0);

        if ($totalRows === 0 || empty($stats->max_date)) {
            return [
                'has_data' => false,
                'start_date' => null,
                'end_date' => null,
                'total_rows' => 0,
                'window_rows' => 0,
                'periode_label' => 'Belum ada data reservasi (Evaluasi Master MRP)',
            ];
        }

        $endDate = Carbon::parse($stats->max_date)->format('Y-m-d');
        $startDate = Carbon::parse($stats->max_date)->subMonthsNoOverflow(3)->format('Y-m-d');
        $windowRows = WspMrpReservationModel::whereBetween('pstng_date', [$startDate, $endDate])->count();
        $periodeLabel = Carbon::parse($startDate)->translatedFormat('d M Y') . ' s/d ' . Carbon::parse($endDate)->translatedFormat('d M Y');

        return [
            'has_data' => true,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_rows' => $totalRows,
            'window_rows' => $windowRows,
            'periode_label' => $periodeLabel,
        ];
    }

    private function parseQuantityValue($val, $uom = '')
    {
        if ($val === null || $val === '') return 0.0;
        if (is_int($val)) return (float)$val;
        if (is_float($val)) return $val;

        $val = trim((string)$val);
        $clean = preg_replace('/[^\d.,]/', '', $val);
        if ($clean === '') return 0.0;

        $uomUpper = strtoupper(trim((string)$uom));
        $isIntegerUom = in_array($uomUpper, ['PCS', 'PC', 'IKT', 'ROL', 'ROLL', 'SET', 'UNIT', 'BTG', 'LBR', 'BOX', 'DUS', 'PAK', 'PACK', 'KANTONG', 'ZAK']);

        // Format dengan titik dan koma (e.g. 1.453,50 atau 1,453.50)
        if (strpos($clean, '.') !== false && strpos($clean, ',') !== false) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
            return (float)$clean;
        }

        // Format hanya dengan titik
        if (strpos($clean, '.') !== false) {
            $parts = explode('.', $clean);
            if (count($parts) === 2 && strlen($parts[1]) === 3 && $isIntegerUom) {
                return (float)($parts[0] . $parts[1]);
            }
        }

        // Format hanya dengan koma
        if (strpos($clean, ',') !== false) {
            $parts = explode(',', $clean);
            if (count($parts) === 2 && strlen($parts[1]) === 3 && $isIntegerUom) {
                return (float)($parts[0] . $parts[1]);
            }
            return (float)str_replace(',', '.', $clean);
        }

        return (float)$clean;
    }

    private function parseDateValue($val)
    {
        if (empty($val)) return null;
        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d');
        }
        if (is_numeric($val)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($val)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }
        $val = trim((string)$val);

        // e.g. 01.07.2026 atau 28.10.2026
        if (preg_match('/^\d{1,2}\.\d{1,2}\.\d{4}$/', $val)) {
            try {
                return Carbon::createFromFormat('d.m.Y', $val)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        // e.g. 01/07/2026 atau 28/10/2026
        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $val)) {
            try {
                return Carbon::createFromFormat('d/m/Y', $val)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        // Standard parse
        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function getRomanMonth($monthNumber)
    {
        $romans = [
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

        return $romans[(int) $monthNumber] ?? 'I';
    }
}
