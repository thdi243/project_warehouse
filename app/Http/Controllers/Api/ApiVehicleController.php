<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle\Vehicle;
use App\Models\Vehicle\VehicleTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ApiVehicleController extends Controller
{
    /**
     * Get vehicle data (nopol, jam kedatangan, dsb.) berdasarkan pencarian nomor SPB.
     * Khusus untuk data transaksi area WRM dan WPM.
     */
    public function getBySpb(Request $request, $spb = null)
    {
        try {
            $searchSpb = trim((string) ($spb ?? $request->input('spb', $request->input('no_spb', $request->input('search', $request->input('q', ''))))));

            // Query khusus area WRM (B006) dan WPM (C001) yang memiliki No. SPB
            $query = VehicleTransaction::with([
                'vehicle',
                'targetLocation',
                'currentLocation',
                'item',
                'activeTracking',
            ])
                ->whereNotNull('no_spb')
                ->where('no_spb', '!=', '')
                ->where('no_spb', '!=', '-')
                ->where(function ($q) {
                    $q->whereHas('targetLocation', function ($tl) {
                        $tl->whereIn('s_loc', ['B006', 'C001'])
                            ->orWhere('name', 'LIKE', '%WRM%')
                            ->orWhere('name', 'LIKE', '%WPM%');
                    })
                        ->orWhere('status', 'LIKE', '%wrm%')
                        ->orWhere('status', 'LIKE', '%wpm%');
                });

            // Jika parameter SPB diisi, filter berdasarkan SPB (mendukung exact atau partial search)
            // Jika kosong, tampilkan semua data SPB WRM/WPM agar user bisa langsung pilih (select)
            if ($searchSpb !== '') {
                if ($request->boolean('exact', false)) {
                    $query->where('no_spb', $searchSpb);
                } else {
                    $query->where(function ($q) use ($searchSpb) {
                        $q->where('no_spb', 'LIKE', "%{$searchSpb}%")
                            ->orWhereHas('vehicle', fn($v) => $v->where('no_pol', 'LIKE', "%{$searchSpb}%"));
                    });
                }
            }

            // Filter spesifik area jika diinginkan (opsional: ?area=wrm atau ?area=wpm)
            if ($request->filled('area')) {
                $areaFilter = strtoupper($request->input('area'));
                if ($areaFilter === 'WRM') {
                    $query->where(function ($q) {
                        $q->whereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'B006')->orWhere('name', 'LIKE', '%WRM%'))
                            ->orWhere('status', 'LIKE', '%wrm%');
                    });
                } elseif ($areaFilter === 'WPM') {
                    $query->where(function ($q) {
                        $q->whereHas('targetLocation', fn($tl) => $tl->where('s_loc', 'C001')->orWhere('name', 'LIKE', '%WPM%'))
                            ->orWhere('status', 'LIKE', '%wpm%');
                    });
                }
            }

            // Default: hanya tampilkan kendaraan yang masih aktif di area (belum timbangan_out / closed timbangan)
            if (!$request->boolean('include_closed', false)) {
                $query->whereNotIn('status', ['completed', 'timbangan_out'])
                    ->whereNull('check_out_time')
                    ->whereNull('timbangan_out_time');
            }

            $query->orderBy('id', 'desc');

            // Opsional limit (contoh: ?limit=100)
            if ($request->filled('limit') && is_numeric($request->input('limit'))) {
                $query->limit((int) $request->input('limit'));
            }

            $transactions = $query->get();

            if ($transactions->isEmpty()) {
                return response()->json([
                    'status'  => 'success',
                    'found'   => false,
                    'total'   => 0,
                    'message' => $searchSpb !== ''
                        ? 'Data kendaraan WRM/WPM untuk SPB "' . $searchSpb . '" tidak ditemukan.'
                        : 'Belum ada data kendaraan WRM/WPM dengan nomor SPB.',
                    'data'    => $request->boolean('single', false) ? null : [],
                ]);
            }

            $mapped = $transactions->map(function ($tx) {
                $sloc = $tx->targetLocation ? $tx->targetLocation->s_loc : '';
                $locName = strtoupper($tx->targetLocation ? $tx->targetLocation->name : '');
                $status = strtolower($tx->status ?? '');

                $area = 'WRM';
                if ($sloc === 'C001' || str_contains($locName, 'WPM') || str_contains($status, 'wpm')) {
                    $area = 'WPM';
                } elseif ($sloc === 'B006' || str_contains($locName, 'WRM') || str_contains($status, 'wrm')) {
                    $area = 'WRM';
                }

                // Jam kedatangan: checkin Pos 1 Security -> Timbangan -> Created At
                $arrivalTime = $tx->check_in_time ?: $tx->created_at;

                return [
                    'no_spb'         => $tx->no_spb,
                    'no_pol'         => $tx->vehicle ? $tx->vehicle->no_pol : null,
                    'jam_kedatangan' => $arrivalTime ? $arrivalTime->format('Y-m-d H:i:s') : null,
                    'area'           => $area,
                    'vendor'         => $tx->vendor,
                    'driver'         => $tx->nama_driver,
                    'jenis_bahan'    => $tx->item ? $tx->item->name : null,
                    'qty'            => $tx->qty_spb,
                ];
            })->values();

            $data = $request->boolean('single', false) ? $mapped->first() : $mapped;

            return response()->json([
                'status'  => 'success',
                'found'   => true,
                'total'   => $mapped->count(),
                'message' => 'Data kendaraan berhasil ditemukan.',
                'data'    => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Terjadi kesalahan saat mencari data kendaraan berdasarkan SPB.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of vehicle transactions with optional search and filter.
     */
    public function index(Request $request)
    {
        try {
            $query = VehicleTransaction::with([
                'vehicle',
                'targetLocation',
                'currentLocation',
                'item',
            ])->orderBy('id', 'desc');

            if ($request->filled('nopol')) {
                $cleanNopol = strtoupper(str_replace([' ', '-'], '', $request->nopol));
                $query->whereHas('vehicle', function ($q) use ($cleanNopol) {
                    $q->whereRaw("REPLACE(REPLACE(UPPER(no_pol), ' ', ''), '-', '') LIKE ?", ["%{$cleanNopol}%"]);
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('unloading_status')) {
                $query->where('unloading_status', $request->unloading_status);
            }

            $perPage = $request->input('per_page', 25);
            $data = $query->paginate($perPage);

            return response()->json([
                'status'  => 'success',
                'message' => 'Vehicle transactions retrieved successfully.',
                'data'    => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengambil data transaksi kendaraan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get latest vehicle transaction by license plate (no_pol).
     */
    public function showByNopol(Request $request, $nopol)
    {
        try {
            if (empty($nopol)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Nomor polisi tidak boleh kosong.',
                    'found'   => false,
                    'data'    => null,
                ], 400);
            }

            $cleanNopol = strtoupper(str_replace([' ', '-'], '', $nopol));

            $transaction = VehicleTransaction::with([
                'vehicle',
                'targetLocation',
                'currentLocation',
                'item',
            ])
                ->whereHas('vehicle', function ($q) use ($cleanNopol) {
                    $q->whereRaw("REPLACE(REPLACE(UPPER(no_pol), ' ', ''), '-', '') = ?", [$cleanNopol]);
                })
                ->orderBy('id', 'desc')
                ->first();

            if (!$transaction) {
                return response()->json([
                    'status'  => 'success',
                    'found'   => false,
                    'message' => 'Transaksi kendaraan tidak ditemukan untuk nomor polisi: ' . $nopol,
                    'data'    => null,
                ]);
            }

            $formatted = $this->formatTransaction($transaction, $nopol);

            return response()->json([
                'status'  => 'success',
                'found'   => true,
                'message' => 'Transaksi kendaraan ditemukan.',
                'data'    => $formatted,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Terjadi kesalahan saat memproses data kendaraan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Batch query vehicle transactions by an array of nopols.
     */
    public function batch(Request $request)
    {
        try {
            $nopols = $request->input('nopols', []);
            if (is_string($nopols)) {
                $nopols = array_filter(explode(',', $nopols));
            }

            if (empty($nopols) || !is_array($nopols)) {
                return response()->json([
                    'status' => 'success',
                    'data'   => (object)[],
                ]);
            }

            $cleanMap = [];
            foreach ($nopols as $np) {
                $clean = strtoupper(str_replace([' ', '-'], '', trim($np)));
                if ($clean !== '') {
                    $cleanMap[$clean] = $clean;
                }
            }

            if (empty($cleanMap)) {
                return response()->json([
                    'status' => 'success',
                    'data'   => (object)[],
                ]);
            }

            $transactions = VehicleTransaction::with([
                'vehicle',
                'targetLocation',
                'currentLocation',
                'item',
            ])
                ->whereHas('vehicle', function ($q) use ($cleanMap) {
                    $q->whereIn(DB::raw("REPLACE(REPLACE(UPPER(no_pol), ' ', ''), '-', '')"), array_values($cleanMap));
                })
                ->orderBy('id', 'desc')
                ->get();

            $result = [];
            foreach ($transactions as $txn) {
                $nopolVal = $txn->vehicle ? $txn->vehicle->no_pol : '';
                $cleanKey = strtoupper(str_replace([' ', '-'], '', $nopolVal));
                if ($cleanKey && !isset($result[$cleanKey])) {
                    $result[$cleanKey] = $this->formatTransaction($txn);
                }
            }

            return response()->json([
                'status' => 'success',
                'data'   => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengambil batch transaksi kendaraan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update checkout_pos1 timestamp on vehicle transaction from MyBAS Pos Security.
     */
    public function updateCheckoutPos1(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'trnvisitorid'  => 'nullable|string|max:100',
            'no_pol'        => 'nullable|string|max:30',
            'nopol'         => 'nullable|string|max:30',
            'checkout_pos1' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $trnvisitorid = trim((string) $request->input('trnvisitorid', ''));
        $rawNopol = trim((string) ($request->input('no_pol') ?? $request->input('nopol') ?? ''));
        $cleanNopol = strtoupper(str_replace([' ', '-'], '', $rawNopol));

        if ($trnvisitorid === '' && $cleanNopol === '') {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Harap sertakan trnvisitorid atau no_pol.',
            ], 422);
        }

        try {
            $checkoutTime = $request->filled('checkout_pos1')
                ? Carbon::parse($request->input('checkout_pos1'), 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            $transaction = null;

            // Priority 1: match by trnvisitorid
            if ($trnvisitorid !== '') {
                $transaction = VehicleTransaction::where('trnvisitorid', $trnvisitorid)
                    ->orderBy('id', 'desc')
                    ->first();
            }

            // Priority 2: fallback by normalized no_pol
            if (!$transaction && $cleanNopol !== '') {
                $baseQuery = VehicleTransaction::whereHas('vehicle', function ($q) use ($cleanNopol) {
                    $q->whereRaw("REPLACE(REPLACE(UPPER(no_pol), ' ', ''), '-', '') = ?", [$cleanNopol]);
                });

                if ($trnvisitorid !== '') {
                    // Prefer transactions without checkout_pos1 and without a conflicting trnvisitorid
                    $transaction = (clone $baseQuery)
                        ->whereNull('checkout_pos1')
                        ->where(function ($q) {
                            $q->whereNull('trnvisitorid')->orWhere('trnvisitorid', '');
                        })
                        ->orderBy('id', 'desc')
                        ->first();
                }

                if (!$transaction) {
                    $transaction = (clone $baseQuery)
                        ->whereNull('checkout_pos1')
                        ->orderBy('id', 'desc')
                        ->first();
                }

                if (!$transaction) {
                    $transaction = (clone $baseQuery)
                        ->orderBy('id', 'desc')
                        ->first();
                }
            }

            if (!$transaction) {
                return response()->json([
                    'status'  => 'error',
                    'found'   => false,
                    'message' => 'Transaksi kendaraan tidak ditemukan.',
                ], 404);
            }

            $transaction->checkout_pos1 = $checkoutTime;
            if (empty($transaction->trnvisitorid) && $trnvisitorid !== '') {
                $transaction->trnvisitorid = $trnvisitorid;
            }
            $transaction->save();

            return response()->json([
                'status'  => 'success',
                'found'   => true,
                'message' => 'Checkout Pos 1 berhasil diperbarui.',
                'data'    => $this->formatTransaction($transaction->fresh(['vehicle', 'targetLocation', 'currentLocation', 'item'])),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Gagal memperbarui checkout_pos1.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper to format transaction output consistently.
     */
    private function formatTransaction($transaction, $fallbackNopol = null)
    {
        $queueTime = $transaction->queue_taken_time;
        $queueTakenFormatted = null;
        $queueTakenHuman = null;

        if ($queueTime) {
            $queueTakenFormatted = is_object($queueTime) ? $queueTime->format('Y-m-d H:i:s') : (string)$queueTime;
            $queueTakenHuman = is_object($queueTime) ? $queueTime->format('H:i') : substr((string)$queueTime, 11, 5);
        }

        $vehicleNoPol = $transaction->vehicle ? $transaction->vehicle->no_pol : $fallbackNopol;
        $targetLoc = $transaction->targetLocation;
        $currentLoc = $transaction->currentLocation;
        $item = $transaction->item;

        $startLoading = $transaction->start_loading_time;
        $finishLoading = $transaction->finish_loading_time;
        $startSampling = $transaction->start_sampling_time;
        $finishSampling = $transaction->finish_sampling_time;
        $checkinPos1 = $transaction->checkin_pos1;
        $checkoutPos1 = $transaction->checkout_pos1;
        $checkIn = $transaction->check_in_time;
        $checkOut = $transaction->check_out_time;
        $createdAt = $transaction->created_at;

        return [
            'id'                  => $transaction->id,
            'no_transaction'      => $transaction->no_transaction,
            'tranvisitorid'       => $transaction->trnvisitorid,
            'no_pol'              => $vehicleNoPol,
            'vendor'              => $transaction->vendor,
            'nama_driver'         => $transaction->nama_driver,
            'no_hp_driver'        => $transaction->no_hp_driver,
            'jenis'               => $transaction->jenis,
            'item_id'             => $transaction->item_id,
            'item_name'           => $item ? $item->name : null,
            'no_spb'              => $transaction->no_spb,
            'qty_spb'             => $transaction->qty_spb,
            'target_area'         => $targetLoc ? $targetLoc->name : '-',
            'target_area_code'    => $targetLoc ? $targetLoc->s_loc : '-',
            'target_location'     => $targetLoc ? [
                'id'          => $targetLoc->id,
                's_loc'       => $targetLoc->s_loc,
                'name'        => $targetLoc->name,
                'description' => $targetLoc->description,
            ] : null,
            'current_location'    => $currentLoc ? [
                'id'    => $currentLoc->id,
                's_loc' => $currentLoc->s_loc,
                'name'  => $currentLoc->name,
            ] : null,
            'status'              => $transaction->status,
            'qc_status'           => $transaction->qc_status,
            'unloading_status'    => $transaction->unloading_status ? $transaction->unloading_status : 'pending',
            'no_antrian'          => $transaction->no_antrian,
            'queue_taken_time'    => $queueTakenFormatted,
            'queue_taken_human'   => $queueTakenHuman,
            'start_sampling_time' => (is_object($startSampling) ? $startSampling->format('Y-m-d H:i:s') : $startSampling),
            'finish_sampling_time' => (is_object($finishSampling) ? $finishSampling->format('Y-m-d H:i:s') : $finishSampling),
            'start_loading_time'  => (is_object($startLoading) ? $startLoading->format('Y-m-d H:i:s') : $startLoading),
            'finish_loading_time' => (is_object($finishLoading) ? $finishLoading->format('Y-m-d H:i:s') : $finishLoading),
            'checkin_pos1'        => (is_object($checkinPos1) ? $checkinPos1->format('Y-m-d H:i:s') : $checkinPos1),
            'checkout_pos1'       => (is_object($checkoutPos1) ? $checkoutPos1->format('Y-m-d H:i:s') : $checkoutPos1),
            'check_in_time'       => (is_object($checkIn) ? $checkIn->format('Y-m-d H:i:s') : $checkIn),
            'check_out_time'      => (is_object($checkOut) ? $checkOut->format('Y-m-d H:i:s') : $checkOut),
            'created_at'          => (is_object($createdAt) ? $createdAt->format('Y-m-d H:i:s') : $createdAt),
        ];
    }
}
