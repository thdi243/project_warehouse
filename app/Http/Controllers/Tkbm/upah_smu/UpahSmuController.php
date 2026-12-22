<?php

namespace App\Http\Controllers\Tkbm\upah_smu;

use App\Http\Controllers\Controller;
use App\Models\Tkbm\upah_smu\TkbmUpahSmuBatch;
use App\Models\Tkbm\upah_smu\TkbmUpahSmuItem;
use App\Models\Tkbm\upah_smu\TkbmUpahSmuMaster;
use App\Models\Wfg\BongkarMuat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class UpahSmuController extends Controller
{
    /**
     * Halaman Form & Olah Data Upah Bongkar SMU
     */
    public function index()
    {
        $activeMaster = TkbmUpahSmuMaster::getActive();
        $masterHistory = TkbmUpahSmuMaster::with('user')->latest('id')->limit(20)->get();

        return view('tkbm.upah_smu.index', compact('activeMaster', 'masterHistory'));
    }

    /**
     * Halaman Report & History Upah Bongkar SMU
     */
    public function report()
    {
        $activeMaster = TkbmUpahSmuMaster::getActive();

        return view('tkbm.upah_smu.report', compact('activeMaster'));
    }

    /**
     * Ambil daftar riwayat Master Tarif (AJAX)
     */
    public function masterHistory()
    {
        $masters = TkbmUpahSmuMaster::with('user:id,nama_lengkap,username')
            ->latest('id')
            ->get();

        return response()->json([
            'status' => true,
            'active' => TkbmUpahSmuMaster::getActive(),
            'data'   => $masters,
        ]);
    }

    /**
     * Simpan Master Tarif baru (menonaktifkan tarif lama agar riwayat tetap terjaga)
     */
    public function masterStore(Request $request)
    {
        $validated = $request->validate([
            'rp_per_kg'   => 'required|numeric|min:0',
            'fee_percent' => 'required|numeric|min:0|max:100',
            'ppn_percent' => 'required|numeric|min:0|max:100',
            'pph_percent' => 'required|numeric|min:0|max:100',
            'keterangan'  => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            TkbmUpahSmuMaster::where('is_active', true)->update(['is_active' => false]);

            $master = TkbmUpahSmuMaster::create([
                'rp_per_kg'   => (float) $validated['rp_per_kg'],
                'fee_percent' => (float) $validated['fee_percent'],
                'ppn_percent' => (float) $validated['ppn_percent'],
                'pph_percent' => (float) $validated['pph_percent'],
                'keterangan'  => $validated['keterangan'] ?? null,
                'is_active'   => true,
                'user_id'     => Auth::id(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Master tarif Upah SMU berhasil diperbarui.',
                'data'    => $master->load('user:id,nama_lengkap,username'),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Upah SMU masterStore error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal menyimpan master tarif: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload 2 file Excel (ECP & SAP) lalu compare melalui jembatan Form Bongkar WFG:
     * - File ECP: Kolom C (No ECP), Kolom F (No Truk / Nopol), Kolom BI (Berat Netto Kg)
     * - File SAP: Kolom D (Tanggal), Kolom G (Purchase Order), Kolom H (Reference / SPB), Kolom I (Matdoc)
     * - Bridge wfg_bongkar_muats: no_ecp <-> ECP Kolom C, no_spkb <-> SAP Kolom H, plus ambil jumlah_tkbm
     */
    public function previewCompare(Request $request)
    {
        $request->validate([
            'file_ecp' => 'required|file|mimes:xlsx,xls,csv|max:20480',
            'file_sap' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ], [
            'file_ecp.required' => 'File Excel ECP wajib diunggah.',
            'file_sap.required' => 'File Excel SAP wajib diunggah.',
        ]);

        $activeMaster = TkbmUpahSmuMaster::getActive();
        if (!$activeMaster) {
            return response()->json([
                'status'  => false,
                'message' => 'Master tarif Upah SMU belum diatur. Silakan isi Master Tarif terlebih dahulu.',
            ], 422);
        }

        try {
            // 1. Parse File ECP — hanya baca kolom C (No ECP), F (Nopol), BI (Berat Netto Kg)
            $ecpFile = $request->file('file_ecp');
            $ecpRows = $this->parseEcpExcel($ecpFile->getRealPath());

            if (empty($ecpRows)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada baris data valid ditemukan pada file ECP (pastikan Kolom C berisi No ECP, Kolom F berisi Nopol, dan Kolom BI berisi Berat Netto Kg).',
                ], 422);
            }

            // 2. Parse File SAP — hanya baca kolom D (Tanggal), G (PO), H (Reference / SPB), I (Matdoc)
            $sapFile = $request->file('file_sap');
            $sapMap = $this->parseSapExcel($sapFile->getRealPath());

            // 3. Query Form Bongkar WFG berdasarkan seluruh No ECP dari file ECP
            $normalizedEcps = array_values(array_unique(array_filter(array_column($ecpRows, 'ecp_key'))));

            $wfgRecords = collect();
            if (!empty($normalizedEcps)) {
                $wfgRecords = BongkarMuat::query()
                    ->select(['id', 'tanggal', 'no_ecp', 'no_spkb', 'jumlah_tkbm', 'grup', 'no_mobil'])
                    ->whereNotNull('no_ecp')
                    ->where('no_ecp', '!=', '')
                    ->whereIn(DB::raw('UPPER(TRIM(no_ecp))'), $normalizedEcps)
                    ->orderByDesc('id')
                    ->get();
            }

            // Index Form Bongkar WFG by normalized no_ecp
            $wfgByEcp = [];
            foreach ($wfgRecords as $rec) {
                $key = $this->normalizeKey($rec->no_ecp);
                if ($key !== '' && !isset($wfgByEcp[$key])) {
                    $wfgByEcp[$key] = $rec;
                }
            }

            // 4. Gabungkan ECP + WFG Bongkar Muat + SAP
            $rpPerKg    = (float) $activeMaster->rp_per_kg;
            $feePercent = (float) $activeMaster->fee_percent;

            $resultRows = [];
            $stats = [
                'total_ecp' => count($ecpRows),
                'matched'   => 0,
                'no_sap'    => 0,
                'no_tkbm'   => 0,
                'no_wfg'    => 0,
            ];

            foreach ($ecpRows as $row) {
                $ecpKey = $row['ecp_key'];
                $wfg    = $wfgByEcp[$ecpKey] ?? null;

                $wfgId      = null;
                $noSpb      = null;
                $jumlahTkbm = 0;
                $wfgGrup    = null;
                $wfgTanggal = null;

                if ($wfg) {
                    $wfgId      = $wfg->id;
                    $noSpb      = trim((string) $wfg->no_spkb);
                    $jumlahTkbm = $this->parseJumlahTkbm($wfg->jumlah_tkbm);
                    $wfgGrup    = $wfg->grup;
                    $wfgTanggal = $wfg->tanggal ? Carbon::parse($wfg->tanggal)->format('Y-m-d') : null;
                }

                // Cocokkan no_spkb dari WFG ke Kolom H (Reference / SPB) di file SAP
                $sapData = null;
                $spbKey  = $this->normalizeKey($noSpb);
                if ($spbKey !== '' && isset($sapMap[$spbKey])) {
                    $sapData = $sapMap[$spbKey];
                }

                // Tentukan status match & default centang
                if (!$wfg) {
                    $matchStatus = 'no_wfg';
                    $defaultSelected = false;
                    $stats['no_wfg']++;
                } elseif ($jumlahTkbm <= 0) {
                    $matchStatus = 'no_tkbm';
                    $defaultSelected = false;
                    $stats['no_tkbm']++;
                } elseif (!$sapData) {
                    $matchStatus = 'no_sap';
                    $defaultSelected = true;
                    $stats['no_sap']++;
                } else {
                    $matchStatus = 'matched';
                    $defaultSelected = true;
                    $stats['matched']++;
                }

                $netWeight = (float) $row['net_weight'];
                $total     = round($netWeight * $rpPerKg, 2);
                $fee       = round($total * ($feePercent / 100), 2);

                $resultRows[] = [
                    'wfg_bongkar_muat_id' => $wfgId,
                    'no_ecp'              => $row['no_ecp'],
                    'tanggal'             => $sapData['tanggal'] ?? $wfgTanggal,
                    'no_truk'             => $row['no_truk'] ?: ($wfg->no_mobil ?? ''),
                    'no_po'               => $sapData['no_po'] ?? '',
                    'no_ref'              => $sapData['no_ref'] ?? ($noSpb ?: ''),
                    'no_matdoc'           => $sapData['no_matdoc'] ?? '',
                    'jumlah_tkbm'         => $jumlahTkbm,
                    'wfg_grup'            => $wfgGrup,
                    'match_status'        => $matchStatus,
                    'default_selected'    => $defaultSelected,
                    'net_weight'          => $netWeight,
                    'rp_per_kg'           => $rpPerKg,
                    'total'               => $total,
                    'fee'                 => $fee,
                ];
            }

            // Urutkan berdasarkan tanggal asc, lalu no_ref
            usort($resultRows, function ($a, $b) {
                $tA = $a['tanggal'] ?? '9999-12-31';
                $tB = $b['tanggal'] ?? '9999-12-31';
                if ($tA !== $tB) {
                    return strcmp($tA, $tB);
                }
                return strcmp((string) $a['no_ref'], (string) $b['no_ref']);
            });

            return response()->json([
                'status'       => true,
                'message'      => 'Berhasil memproses & membandingkan file ECP dan SAP dengan Form Bongkar WFG.',
                'ecp_filename' => $ecpFile->getClientOriginalName(),
                'sap_filename' => $sapFile->getClientOriginalName(),
                'master'       => [
                    'id'          => $activeMaster->id,
                    'rp_per_kg'   => (float) $activeMaster->rp_per_kg,
                    'fee_percent' => (float) $activeMaster->fee_percent,
                    'ppn_percent' => (float) $activeMaster->ppn_percent,
                    'pph_percent' => (float) $activeMaster->pph_percent,
                ],
                'stats'        => $stats,
                'rows'         => $resultRows,
            ]);
        } catch (\Throwable $e) {
            Log::error('Upah SMU previewCompare error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status'  => false,
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Simpan transaksi Upah Bongkar SMU + snapshot Master Tarif aktif
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal_dokumen' => 'required|date',
            'grup'            => 'required|string|max:150',
            'ecp_filename'    => 'nullable|string|max:255',
            'sap_filename'    => 'nullable|string|max:255',
            'catatan'         => 'nullable|string',
            'items'           => 'required|array|min:1',
            'items.*.net_weight' => 'required|numeric|min:0',
        ], [
            'items.required' => 'Minimal harus ada 1 baris data yang dipilih untuk disimpan.',
            'items.min'      => 'Minimal harus ada 1 baris data yang dipilih untuk disimpan.',
        ]);

        $activeMaster = TkbmUpahSmuMaster::getActive();
        if (!$activeMaster) {
            return response()->json([
                'status'  => false,
                'message' => 'Master tarif Upah SMU belum diatur.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $rpPerKg    = (float) $activeMaster->rp_per_kg;
            $feePercent = (float) $activeMaster->fee_percent;
            $ppnPercent = (float) $activeMaster->ppn_percent;
            $pphPercent = (float) $activeMaster->pph_percent;

            $totalNetWeight = 0.0;
            $totalUpah      = 0.0;
            $totalFee       = 0.0;
            $preparedItems  = [];

            foreach ($validated['items'] as $item) {
                $netWeight = (float) ($item['net_weight'] ?? 0);
                $rowTotal  = $netWeight * $rpPerKg;
                $rowFee    = $rowTotal * ($feePercent / 100);

                $totalNetWeight += $netWeight;
                $totalUpah      += $rowTotal;
                $totalFee       += $rowFee;

                $preparedItems[] = [
                    'wfg_bongkar_muat_id' => !empty($item['wfg_bongkar_muat_id']) ? (int) $item['wfg_bongkar_muat_id'] : null,
                    'tanggal'             => !empty($item['tanggal']) ? Carbon::parse($item['tanggal'])->format('Y-m-d') : null,
                    'no_ecp'              => $item['no_ecp'] ?? null,
                    'no_truk'             => $item['no_truk'] ?? null,
                    'no_po'               => $item['no_po'] ?? null,
                    'no_ref'              => $item['no_ref'] ?? null,
                    'no_matdoc'           => $item['no_matdoc'] ?? null,
                    'jumlah_tkbm'         => (int) ($item['jumlah_tkbm'] ?? 0),
                    'match_status'        => $item['match_status'] ?? 'matched',
                    'net_weight'          => round($netWeight, 2),
                    'rp_per_kg'           => $rpPerKg,
                    'total'               => round($rowTotal, 2),
                    'fee'                 => round($rowFee, 2),
                ];
            }

            // Rumus summary sesuai Excel:
            // PPN = Total Fee * PPN%
            // PPH = Total Fee * -PPH%
            // Grand Total = Total Upah + Total Fee + PPN + PPH
            $ppnAmount  = $totalFee * ($ppnPercent / 100);
            $pphAmount  = $totalFee * -($pphPercent / 100);
            $grandTotal = $totalUpah + $totalFee + $ppnAmount + $pphAmount;

            $itemDates = array_values(array_filter(array_column($preparedItems, 'tanggal')));
            $minItemDate = !empty($itemDates) ? Carbon::parse(min($itemDates)) : null;
            $maxItemDate = !empty($itemDates) ? Carbon::parse(max($itemDates)) : null;

            $refDate      = $minItemDate ?? Carbon::parse($validated['tanggal_dokumen']);
            $autoNoDok    = $this->generateNoDok($refDate);
            $periodeLabel = $this->formatPeriodeLabel($minItemDate, $maxItemDate);

            $batch = TkbmUpahSmuBatch::create([
                'no_dok'           => $autoNoDok,
                'rev'              => '0',
                'tanggal_dokumen'  => $validated['tanggal_dokumen'],
                'periode_start'    => $minItemDate ? $minItemDate->format('Y-m-d') : null,
                'periode_end'      => $maxItemDate ? $maxItemDate->format('Y-m-d') : null,
                'periode_label'    => $periodeLabel ?: null,
                'grup'             => $validated['grup'],
                'master_id'        => $activeMaster->id,
                'rp_per_kg'        => $rpPerKg,
                'fee_percent'      => $feePercent,
                'ppn_percent'      => $ppnPercent,
                'pph_percent'      => $pphPercent,
                'total_rows'       => count($preparedItems),
                'total_net_weight' => round($totalNetWeight, 2),
                'total_upah'       => round($totalUpah, 2),
                'total_fee'        => round($totalFee, 2),
                'ppn_amount'       => round($ppnAmount, 2),
                'pph_amount'       => round($pphAmount, 2),
                'grand_total'      => round($grandTotal, 2),
                'ecp_filename'     => $validated['ecp_filename'] ?? null,
                'sap_filename'     => $validated['sap_filename'] ?? null,
                'catatan'          => $validated['catatan'] ?? null,
                'created_by'       => Auth::id(),
            ]);

            $now = now();
            foreach ($preparedItems as &$pi) {
                $pi['batch_id']   = $batch->id;
                $pi['created_at'] = $now;
                $pi['updated_at'] = $now;
            }
            unset($pi);

            foreach (array_chunk($preparedItems, 200) as $chunk) {
                TkbmUpahSmuItem::insert($chunk);
            }

            DB::commit();

            return response()->json([
                'status'   => true,
                'message'  => 'Transaksi Upah Bongkar SMU berhasil disimpan (' . count($preparedItems) . ' baris).',
                'batch_id' => $batch->id,
                'pdf_url'  => route('tkbm.upah-smu.export-pdf', $batch->id),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Upah SMU store error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal menyimpan transaksi Upah SMU: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ambil daftar batch untuk halaman Report Upah SMU (AJAX)
     */
    public function getReportData(Request $request)
    {
        $query = TkbmUpahSmuBatch::with('creator:id,nama_lengkap,username')
            ->orderByDesc('tanggal_dokumen')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('no_dok', 'like', "%{$s}%")
                    ->orWhere('grup', 'like', "%{$s}%")
                    ->orWhere('periode_label', 'like', "%{$s}%")
                    ->orWhere('ecp_filename', 'like', "%{$s}%")
                    ->orWhere('sap_filename', 'like', "%{$s}%");
            });
        }

        if ($request->filled('start_date') || $request->filled('end_date')) {
            $startD = $request->input('start_date');
            $endD   = $request->input('end_date');
            $query->where(function ($q) use ($startD, $endD) {
                $q->whereHas('items', function ($iq) use ($startD, $endD) {
                    if ($startD) {
                        $iq->whereDate('tanggal', '>=', $startD);
                    }
                    if ($endD) {
                        $iq->whereDate('tanggal', '<=', $endD);
                    }
                })->orWhere(function ($bq) use ($startD, $endD) {
                    $bq->whereDoesntHave('items', fn ($iq) => $iq->whereNotNull('tanggal'));
                    if ($startD) {
                        $bq->whereDate('tanggal_dokumen', '>=', $startD);
                    }
                    if ($endD) {
                        $bq->whereDate('tanggal_dokumen', '<=', $endD);
                    }
                });
            });
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = in_array($perPage, [10, 15, 25, 50, 100]) ? $perPage : 15;

        $summary = [
            'total_batches'    => (clone $query)->count(),
            'total_rows'       => (int) (clone $query)->sum('total_rows'),
            'total_net_weight' => (float) (clone $query)->sum('total_net_weight'),
            'grand_total'      => (float) (clone $query)->sum('grand_total'),
        ];

        $paginator = $query->paginate($perPage);

        return response()->json([
            'status'     => true,
            'summary'    => $summary,
            'data'       => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /**
     * Detail 1 batch + semua item untuk modal preview report
     */
    public function show($id)
    {
        $batch = TkbmUpahSmuBatch::with(['items', 'creator:id,nama_lengkap,username'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => $batch,
        ]);
    }

    /**
     * Hapus batch Upah SMU
     */
    public function destroy($id)
    {
        $batch = TkbmUpahSmuBatch::findOrFail($id);
        $batch->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Transaksi Upah Bongkar SMU berhasil dihapus.',
        ]);
    }

    /**
     * Export PDF Report Summary Upah Bongkar SMU sesuai format standar BAS
     */
    public function exportPdf($id)
    {
        $batch = TkbmUpahSmuBatch::with(['items', 'creator:id,nama_lengkap,username'])->findOrFail($id);

        if (empty($batch->no_dok)) {
            $ref = $batch->tanggal_dokumen ? Carbon::parse($batch->tanggal_dokumen) : now();
            $batch->no_dok = $this->generateNoDok($ref);
        }
        if (empty($batch->periode_label) && $batch->items->isNotEmpty()) {
            $dates = $batch->items->pluck('tanggal')->filter()->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))->all();
            if (!empty($dates)) {
                $batch->periode_label = $this->formatPeriodeLabel(Carbon::parse(min($dates)), Carbon::parse(max($dates)));
            }
        }

        $pdf = Pdf::loadView('pdf.tkbm_upah_smu', compact('batch'))
            ->setPaper('a4', 'landscape');

        $safeNoDok = preg_replace('/[^A-Za-z0-9_\-]/', '_', $batch->no_dok ?: 'Upah_SMU_' . $batch->id);

        return $pdf->stream("Upah_Bongkar_SMU_{$safeNoDok}.pdf");
    }

    /**
     * Export PDF Report Summary Upah Bongkar SMU berdasarkan filter rentang tanggal item harian
     */
    public function exportPdfByRange(Request $request)
    {
        $query = TkbmUpahSmuItem::with('batch')->whereNotNull('tanggal');

        if ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->end_date);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('no_truk', 'like', "%{$s}%")
                    ->orWhere('no_po', 'like', "%{$s}%")
                    ->orWhere('no_ref', 'like', "%{$s}%")
                    ->orWhere('no_matdoc', 'like', "%{$s}%")
                    ->orWhereHas('batch', function ($bq) use ($s) {
                        $bq->where('grup', 'like', "%{$s}%")
                            ->orWhere('no_dok', 'like', "%{$s}%");
                    });
            });
        }

        $items = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();

        if ($items->isEmpty()) {
            return response('Tidak ada data Upah Bongkar SMU pada rentang tanggal yang dipilih.', 404);
        }

        $firstBatch   = $items->first()->batch;
        $activeMaster = TkbmUpahSmuMaster::getActive();

        $feePercent = (float) ($firstBatch->fee_percent ?? $activeMaster->fee_percent ?? 6.5);
        $ppnPercent = (float) ($firstBatch->ppn_percent ?? $activeMaster->ppn_percent ?? 11);
        $pphPercent = (float) ($firstBatch->pph_percent ?? $activeMaster->pph_percent ?? 2);

        $totalNetWeight = (float) $items->sum('net_weight');
        $totalUpah      = (float) $items->sum('total');
        $totalFee       = (float) $items->sum('fee');
        $ppnAmount      = $totalFee * ($ppnPercent / 100);
        $pphAmount      = $totalFee * -($pphPercent / 100);
        $grandTotal     = $totalUpah + $totalFee + $ppnAmount + $pphAmount;

        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)
            : Carbon::parse($items->min('tanggal'));
        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)
            : Carbon::parse($items->max('tanggal'));

        $uniqueBatches = $items->pluck('batch')->filter()->unique('id');
        if ($uniqueBatches->count() === 1 && !empty($uniqueBatches->first()->no_dok)) {
            $noDok = $uniqueBatches->first()->no_dok;
        } else {
            $seq   = $startDate->day <= 15 ? '001' : '002';
            $noDok = sprintf('%s/WFG/%s/%s', $seq, $this->monthToRoman((int) $startDate->month), $startDate->year);
        }

        $grups = $uniqueBatches->pluck('grup')->filter()->unique()->values()->all();

        $batch = (object) [
            'id'               => 0,
            'no_dok'           => $noDok,
            'rev'              => '0',
            'tanggal_dokumen'  => now()->format('Y-m-d'),
            'periode_label'    => $this->formatPeriodeLabel($startDate, $endDate),
            'grup'             => !empty($grups) ? implode(', ', $grups) : 'Alvi Yana Jaya',
            'fee_percent'      => $feePercent,
            'ppn_percent'      => $ppnPercent,
            'pph_percent'      => $pphPercent,
            'total_net_weight' => round($totalNetWeight, 2),
            'total_upah'       => round($totalUpah, 2),
            'total_fee'        => round($totalFee, 2),
            'ppn_amount'       => round($ppnAmount, 2),
            'pph_amount'       => round($pphAmount, 2),
            'grand_total'      => round($grandTotal, 2),
            'items'            => $items,
        ];

        $pdf = Pdf::loadView('pdf.tkbm_upah_smu', compact('batch'))
            ->setPaper('a4', 'landscape');

        $safeNoDok = preg_replace('/[^A-Za-z0-9_\-]/', '_', $noDok);

        return $pdf->stream("Upah_Bongkar_SMU_{$safeNoDok}.pdf");
    }

    private function monthToRoman(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        return $map[$month] ?? 'I';
    }

    private function generateNoDok(Carbon $refDate): string
    {
        $roman  = $this->monthToRoman((int) $refDate->month);
        $suffix = "/WFG/{$roman}/{$refDate->year}";

        $existing = TkbmUpahSmuBatch::where('no_dok', 'like', "%{$suffix}")
            ->pluck('no_dok');

        $maxSeq = 0;
        foreach ($existing as $nd) {
            if (preg_match('/^(\d+)\/WFG\//', (string) $nd, $m)) {
                $num = (int) $m[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        return sprintf('%03d%s', $maxSeq + 1, $suffix);
    }

    private function formatPeriodeLabel(?Carbon $start, ?Carbon $end): string
    {
        if (!$start && !$end) {
            return '';
        }
        $s = $start ?? $end;
        $e = $end ?? $start;
        if ($s->gt($e)) {
            [$s, $e] = [$e, $s];
        }

        $monthsId = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $mS = $monthsId[(int) $s->month] ?? $s->format('F');
        $mE = $monthsId[(int) $e->month] ?? $e->format('F');

        if ($s->format('Y-m-d') === $e->format('Y-m-d')) {
            return $s->day . ' ' . $mS . ' ' . $s->year;
        }
        if ($s->year === $e->year && $s->month === $e->month) {
            return $s->day . '-' . $e->day . ' ' . $mE . ' ' . $e->year;
        }
        if ($s->year === $e->year) {
            return $s->day . ' ' . $mS . ' - ' . $e->day . ' ' . $mE . ' ' . $e->year;
        }
        return $s->day . ' ' . $mS . ' ' . $s->year . ' - ' . $e->day . ' ' . $mE . ' ' . $e->year;
    }

    /* =========================================================================
     * EXCEL PARSING HELPERS (Selective Column ReadFilter untuk performa optimal)
     * ========================================================================= */

    /**
     * Parse File ECP — hanya membaca kolom C (No ECP), F (Nopol), BI (Berat Netto Kg)
     */
    private function parseEcpExcel(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new ColumnSubsetReadFilter(['C', 'F', 'BI']));

        $spreadsheet = $reader->load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();
        $highestRow  = $sheet->getHighestDataRow();

        $rows = [];
        for ($r = 1; $r <= $highestRow; $r++) {
            $rawEcp    = $sheet->getCell("C{$r}")->getValue();
            $rawNopol  = $sheet->getCell("F{$r}")->getValue();
            $rawWeight = $sheet->getCell("BI{$r}")->getValue();

            $noEcp = $this->cleanExcelScalar($rawEcp);
            if ($noEcp === '') {
                continue;
            }

            // Skip baris header
            $ecpLower = strtolower($noEcp);
            if (
                str_contains($ecpLower, 'no ecp') ||
                str_contains($ecpLower, 'no. ecp') ||
                $ecpLower === 'ecp' ||
                $ecpLower === 'no_ecp' ||
                str_contains(strtolower($this->cleanExcelScalar($rawNopol)), 'nopol') ||
                str_contains(strtolower($this->cleanExcelScalar($rawNopol)), 'no truk')
            ) {
                continue;
            }

            $netWeight = $this->parseNumericValue($rawWeight);
            $noTruk    = strtoupper(trim($this->cleanExcelScalar($rawNopol)));

            $rows[] = [
                'ecp_key'    => $this->normalizeKey($noEcp),
                'no_ecp'     => $noEcp,
                'no_truk'    => $noTruk,
                'net_weight' => $netWeight,
            ];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $rows;
    }

    /**
     * Parse File SAP — hanya membaca kolom D (Tanggal), G (PO), H (Reference / SPB), I (Matdoc)
     * Diindeks berdasarkan normalized Kolom H (Reference / SPB)
     */
    private function parseSapExcel(string $filePath): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new ColumnSubsetReadFilter(['D', 'G', 'H', 'I']));

        $spreadsheet = $reader->load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();
        $highestRow  = $sheet->getHighestDataRow();

        $map = [];
        for ($r = 1; $r <= $highestRow; $r++) {
            $rawDate   = $sheet->getCell("D{$r}")->getValue();
            $rawPo     = $sheet->getCell("G{$r}")->getValue();
            $rawRef    = $sheet->getCell("H{$r}")->getValue();
            $rawMatdoc = $sheet->getCell("I{$r}")->getValue();

            $noRef = $this->cleanExcelScalar($rawRef);
            if ($noRef === '') {
                continue;
            }

            // Skip baris header
            $refLower = strtolower($noRef);
            if (
                str_contains($refLower, 'reference') ||
                str_contains($refLower, 'no ref') ||
                str_contains($refLower, 'spb') ||
                str_contains(strtolower($this->cleanExcelScalar($rawPo)), 'purchase')
            ) {
                continue;
            }

            $refKey   = $this->normalizeKey($noRef);
            $tanggal  = $this->parseExcelDate($rawDate);
            $noPo     = $this->cleanExcelScalar($rawPo);
            $noMatdoc = $this->cleanExcelScalar($rawMatdoc);

            if (!isset($map[$refKey])) {
                $map[$refKey] = [
                    'tanggal'   => $tanggal,
                    'no_po'     => $noPo,
                    'no_ref'    => $noRef,
                    'no_matdoc' => $noMatdoc,
                ];
            } else {
                // Lengkapi field jika baris pertama kosong
                if (empty($map[$refKey]['tanggal']) && $tanggal) {
                    $map[$refKey]['tanggal'] = $tanggal;
                }
                if (empty($map[$refKey]['no_po']) && $noPo !== '') {
                    $map[$refKey]['no_po'] = $noPo;
                }
                if (empty($map[$refKey]['no_matdoc']) && $noMatdoc !== '') {
                    $map[$refKey]['no_matdoc'] = $noMatdoc;
                }
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $map;
    }

    private function cleanExcelScalar($value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_float($value) || is_int($value)) {
            if (floor((float) $value) == (float) $value) {
                return number_format((float) $value, 0, '', '');
            }
            return trim((string) $value);
        }
        $str = trim((string) $value);
        // Hilangkan trailing .0 jika angka tersimpan sebagai string float
        if (preg_match('/^\d+\.0+$/', $str)) {
            $str = preg_replace('/\.0+$/', '', $str);
        }
        return $str;
    }

    private function normalizeKey(?string $val): string
    {
        if ($val === null) {
            return '';
        }
        return strtoupper(trim($val));
    }

    private function parseNumericValue($val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_int($val) || is_float($val)) {
            return (float) $val;
        }
        $str = trim((string) $val);
        $str = preg_replace('/[^\d.,\-]/', '', $str);
        if ($str === '' || $str === '-') {
            return 0.0;
        }

        // Deteksi format ribuan vs desimal (mis. 13,000 vs 13.000 vs 13,000.50)
        $hasComma = str_contains($str, ',');
        $hasDot   = str_contains($str, '.');

        if ($hasComma && $hasDot) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                // Format Indonesia: 13.000,50
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                // Format Inggris: 13,000.50
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasComma) {
            // Jika bagian setelah koma tepat 3 digit (mis. 13,000), anggap pemisah ribuan
            if (preg_match('/^\-?\d{1,3}(,\d{3})+$/', $str)) {
                $str = str_replace(',', '', $str);
            } else {
                $str = str_replace(',', '.', $str);
            }
        } elseif ($hasDot) {
            if (preg_match('/^\-?\d{1,3}(\.\d{3})+$/', $str)) {
                $str = str_replace('.', '', $str);
            }
        }

        return is_numeric($str) ? (float) $str : 0.0;
    }

    private function parseExcelDate($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        $str = trim((string) $value);
        // Format SAP umum: dd.mm.yyyy atau dd/mm/yyyy
        if (preg_match('/^(\d{1,2})[\.\/\-](\d{1,2})[\.\/\-](\d{4})$/', $str, $m)) {
            try {
                return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }
        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseJumlahTkbm($value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_numeric($value)) {
            return max(0, (int) $value);
        }
        if (preg_match('/\d+/', (string) $value, $m)) {
            return max(0, (int) $m[0]);
        }
        return 0;
    }
}

/**
 * Filter pembacaan kolom PhpSpreadsheet agar file ECP 99 kolom tetap cepat & hemat memori.
 */
class ColumnSubsetReadFilter implements IReadFilter
{
    private array $columns;

    public function __construct(array $columns)
    {
        $this->columns = array_flip(array_map('strtoupper', $columns));
    }

    public function readCell($columnAddress, $row, $worksheetName = ''): bool
    {
        return isset($this->columns[strtoupper($columnAddress)]);
    }
}
