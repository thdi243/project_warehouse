<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle\Vehicle;
use App\Models\Vehicle\VehicleTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiVehicleController extends Controller
{
    /**
     * Get vehicle data (nopol, jam kedatangan, dsb.) berdasarkan pencarian nomor SPB.
     * Khusus untuk data transaksi area WRM dan WPM.
     */
    public function getBySpb(Request $request, $spb = null)
    {
        try {
            $searchSpb = trim($spb ?? $request->input('spb', $request->input('no_spb', $request->input('search', ''))));

            if ($searchSpb === '') {
                return response()->json([
                    'status'  => 'error',
                    'found'   => false,
                    'message' => 'Parameter nomor SPB tidak boleh kosong. Gunakan parameter ?spb=... atau route /api/vehicle/spb/{spb}.',
                    'data'    => null,
                ], 400);
            }

            // Query khusus area WRM (B006) dan WPM (C001)
            $query = VehicleTransaction::with([
                'vehicle',
                'targetLocation',
                'currentLocation',
                'item',
                'activeTracking',
            ])
            ->where(function ($q) {
                $q->whereHas('targetLocation', function ($tl) {
                    $tl->whereIn('s_loc', ['B006', 'C001'])
                       ->orWhere('name', 'LIKE', '%WRM%')
                       ->orWhere('name', 'LIKE', '%WPM%');
                })
                ->orWhere('status', 'LIKE', '%wrm%')
                ->orWhere('status', 'LIKE', '%wpm%');
            });

            // Filter nomor SPB (mendukung exact atau partial search)
            if ($request->boolean('exact', false)) {
                $query->where('no_spb', $searchSpb);
            } else {
                $query->where('no_spb', 'LIKE', "%{$searchSpb}%");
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

            $transactions = $query->orderBy('id', 'desc')->get();

            if ($transactions->isEmpty()) {
                return response()->json([
                    'status'  => 'success',
                    'found'   => false,
                    'message' => 'Data transaksi kendaraan untuk area WRM/WPM dengan nomor SPB "' . $searchSpb . '" tidak ditemukan.',
                    'total'   => 0,
                    'data'    => $request->boolean('single', false) ? null : [],
                ]);
            }

            $results = $transactions->map(function ($tx) {
                $sloc = $tx->targetLocation ? $tx->targetLocation->s_loc : '';
                $locName = strtoupper($tx->targetLocation ? $tx->targetLocation->name : '');
                $status = strtolower($tx->status ?? '');

                $area = 'WRM';
                if ($sloc === 'C001' || str_contains($locName, 'WPM') || str_contains($status, 'wpm')) {
                    $area = 'WPM';
                } elseif ($sloc === 'B006' || str_contains($locName, 'WRM') || str_contains($status, 'wrm')) {
                    $area = 'WRM';
                }

                // Jam kedatangan: utamakan checkin_pos1 (Security Pos 1), lalu check_in_time (Timbangan), lalu created_at
                $arrivalTime = $tx->checkin_pos1 ?: ($tx->check_in_time ?: ($tx->activeTracking ? $tx->activeTracking->arrival_time : $tx->created_at));

                return [
                    'id'                    => $tx->id,
                    'no_transaction'        => $tx->no_transaction,
                    'no_spb'                => $tx->no_spb,
                    'no_pol'                => $tx->vehicle ? $tx->vehicle->no_pol : null,
                    'jam_kedatangan'        => $arrivalTime ? $arrivalTime->format('Y-m-d H:i:s') : null,
                    'jam_kedatangan_format' => $arrivalTime ? $arrivalTime->format('H:i') : null,
                    'checkin_pos1'          => $tx->checkin_pos1 ? $tx->checkin_pos1->format('Y-m-d H:i:s') : null,
                    'check_in_time'         => $tx->check_in_time ? $tx->check_in_time->format('Y-m-d H:i:s') : null,
                    'area_arrival_time'     => ($tx->activeTracking && $tx->activeTracking->arrival_time) ? $tx->activeTracking->arrival_time->format('Y-m-d H:i:s') : null,
                    'area'                  => $area,
                    'target_location'       => $tx->targetLocation ? [
                        'id'    => $tx->targetLocation->id,
                        's_loc' => $tx->targetLocation->s_loc,
                        'name'  => $tx->targetLocation->name,
                    ] : null,
                    'vendor'                => $tx->vendor,
                    'nama_driver'           => $tx->nama_driver,
                    'no_hp_driver'          => $tx->no_hp_driver,
                    'item_id'               => $tx->item_id,
                    'item_name'             => $tx->item ? $tx->item->name : null,
                    'qty_spb'               => $tx->qty_spb,
                    'status'                => $tx->status,
                    'qc_status'             => $tx->qc_status,
                    'unloading_status'      => $tx->unloading_status ?? 'pending',
                    'no_antrian'            => $tx->no_antrian,
                    'start_loading_time'    => $tx->start_loading_time ? $tx->start_loading_time->format('Y-m-d H:i:s') : null,
                    'finish_loading_time'   => $tx->finish_loading_time ? $tx->finish_loading_time->format('Y-m-d H:i:s') : null,
                    'created_at'            => $tx->created_at ? $tx->created_at->format('Y-m-d H:i:s') : null,
                ];
            });

            $isSingle = $request->boolean('single', false);

            return response()->json([
                'status'  => 'success',
                'found'   => true,
                'message' => 'Data kendaraan untuk area WRM/WPM berhasil ditemukan.',
                'total'   => $results->count(),
                'data'    => $isSingle ? $results->first() : $results,
                'latest'  => $results->first(),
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
            'check_in_time'       => (is_object($checkIn) ? $checkIn->format('Y-m-d H:i:s') : $checkIn),
            'check_out_time'      => (is_object($checkOut) ? $checkOut->format('Y-m-d H:i:s') : $checkOut),
            'created_at'          => (is_object($createdAt) ? $createdAt->format('Y-m-d H:i:s') : $createdAt),
        ];
    }
}
