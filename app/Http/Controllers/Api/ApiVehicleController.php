<?php

namespace App\Http\Controllers\Api;

use App\Events\VehicleStatusUpdated;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vehicle\VehicleTrackingController;
use App\Models\User;
use App\Models\Vehicle\Vehicle;
use App\Models\Vehicle\VehicleTracking;
use App\Models\Vehicle\VehicleTransaction;
use App\Models\Wpm\WpmBongkarMuat;
use App\Models\Wrm\WrmBongkarMuat;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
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
     * Auto-start QC sampling from Digimon RMPM (after Konfirmasi Jam Sampling 1).
     */
    public function syncQcStartSampling(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'no_spb'              => 'nullable|string|max:100',
            'no_pol'              => 'nullable|string|max:30',
            'no_plat'             => 'nullable|string|max:30',
            'start_sampling_time' => 'nullable|date',
            'actor_name'          => 'nullable|string|max:120',
            'identitas_id'        => 'nullable|integer',
            'jenis_bahan'         => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $noSpb = trim((string) $request->input('no_spb', ''));
        $rawNopol = trim((string) ($request->input('no_pol') ?? $request->input('no_plat') ?? ''));

        if (($noSpb === '' || $noSpb === '-') && $rawNopol === '') {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Harap sertakan no_spb atau no_pol.',
            ], 422);
        }

        try {
            $samplingTime = $request->filled('start_sampling_time')
                ? Carbon::parse($request->input('start_sampling_time'), 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            $transaction = $this->findVehicleTransactionForQcSync($noSpb, $rawNopol);

            if (!$transaction) {
                return response()->json([
                    'status'  => 'not_found',
                    'found'   => false,
                    'message' => 'Transaksi kendaraan tidak ditemukan untuk sinkronisasi mulai sampling QC.',
                ], 404);
            }

            $actorName = trim((string) $request->input('actor_name', ''));
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : ($rawNopol ?: 'N/A');

            DB::beginTransaction();

            $currentQcStatus = strtolower(trim((string) ($transaction->qc_status ?? '')));
            if (in_array($currentQcStatus, ['released', 'rejected'], true)) {
                if (empty($transaction->start_sampling_time)) {
                    $transaction->start_sampling_time = $samplingTime;
                    $transaction->save();
                }

                DB::commit();

                return response()->json([
                    'status'                => 'success',
                    'found'                 => true,
                    'skipped_status_update' => true,
                    'message'               => "QC status kendaraan {$noPol} sudah final ({$currentQcStatus}); jam mulai sampling dilengkapi.",
                    'data'                  => $this->formatTransaction($transaction->fresh(['vehicle', 'targetLocation', 'currentLocation', 'item'])),
                ]);
            }

            $transaction->update([
                'qc_status'           => 'on_check',
                'start_sampling_time' => $transaction->start_sampling_time ?? $samplingTime,
            ]);

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => 'Mulai Proses Sampling QC (Auto dari Digimon RMPM' . ($actorName !== '' ? " - {$actorName}" : '') . ').',
                ]);
            }

            app(VehicleTrackingController::class)->releaseKantongParkirSlot($noPol, 'Mulai proses sampling QC (Auto Digimon RMPM)');

            $targetLoc = $transaction->targetLocation;
            $sLoc = $targetLoc ? $targetLoc->s_loc : 'QC';

            DB::commit();

            try {
                event(new VehicleStatusUpdated([
                    'transaction_id'   => $transaction->id,
                    'no_pol'           => $noPol,
                    'current_location' => $sLoc,
                    'status'           => $transaction->status,
                    'qc_status'        => 'on_check',
                    'message'          => "Truk {$noPol} mulai proses sampling QC (Auto Digimon RMPM).",
                    'time'             => $samplingTime->format('H:i:s'),
                ]));
            } catch (\Throwable $broadcastEx) {
                Log::warning("ApiVehicleController::syncQcStartSampling broadcast error for {$noPol}: " . $broadcastEx->getMessage());
            }

            return response()->json([
                'status'  => 'success',
                'found'   => true,
                'message' => "Proses sampling QC untuk truk {$noPol} berhasil disinkronkan.",
                'data'    => $this->formatTransaction($transaction->fresh(['vehicle', 'targetLocation', 'currentLocation', 'item'])),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('ApiVehicleController::syncQcStartSampling error: ' . $e->getMessage());

            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Gagal menyinkronkan mulai sampling QC.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Auto-update QC disposition (released/rejected) from Digimon RMPM (after final analisa/disposisi).
     */
    public function syncQcDisposition(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'no_spb'               => 'nullable|string|max:100',
            'no_pol'               => 'nullable|string|max:30',
            'no_plat'              => 'nullable|string|max:30',
            'disposisi'            => 'nullable|string|max:100',
            'qc_status'            => 'nullable|in:released,rejected',
            'finish_sampling_time' => 'nullable|date',
            'notes'                => 'nullable|string|max:500',
            'actor_name'           => 'nullable|string|max:120',
            'actor_nik'            => 'nullable|string|max:50',
            'qc_signature_base64'  => 'nullable|string',
            'kategori'             => 'nullable|string|max:50',
            'identitas_id'         => 'nullable|integer',
            'jenis_bahan'          => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $noSpb = trim((string) $request->input('no_spb', ''));
        $rawNopol = trim((string) ($request->input('no_pol') ?? $request->input('no_plat') ?? ''));

        if (($noSpb === '' || $noSpb === '-') && $rawNopol === '') {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Harap sertakan no_spb atau no_pol.',
            ], 422);
        }

        $rawDisposisi = trim((string) $request->input('disposisi', ''));
        $qcStatus = $request->input('qc_status');
        if (empty($qcStatus) && $rawDisposisi !== '') {
            $normDisp = strtolower($rawDisposisi);
            if ($normDisp === 'reject') {
                $qcStatus = 'rejected';
            } elseif (in_array($normDisp, ['release', 'release bersyarat', 'diterima bersyarat'], true)) {
                $qcStatus = 'released';
            }
        }

        if (!in_array($qcStatus, ['released', 'rejected'], true)) {
            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Disposisi atau qc_status tidak valid (harus released/rejected).',
            ], 422);
        }

        try {
            $finishTime = $request->filled('finish_sampling_time')
                ? Carbon::parse($request->input('finish_sampling_time'), 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            $transaction = $this->findVehicleTransactionForQcSync($noSpb, $rawNopol);

            if (!$transaction) {
                return response()->json([
                    'status'  => 'not_found',
                    'found'   => false,
                    'message' => 'Transaksi kendaraan tidak ditemukan untuk sinkronisasi disposisi QC.',
                ], 404);
            }

            $actorName = trim((string) $request->input('actor_name', ''));
            $actorNik = trim((string) $request->input('actor_nik', ''));
            $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : ($rawNopol ?: 'N/A');
            $rawNotes = trim((string) $request->input('notes', ''));
            $dispPrefix = $rawDisposisi !== '' ? "[Digimon RMPM - {$rawDisposisi}]" : '[Digimon RMPM]';
            $qcNotes = $rawNotes !== '' ? "{$dispPrefix} {$rawNotes}" : $dispPrefix;

            $savedSigPath = $this->saveQcSignatureFromBase64(
                $request->input('qc_signature_base64'),
                (int) $transaction->id
            );
            $effectiveSigPath = $savedSigPath ?: $transaction->qc_signature_path;
            $localQcUserId = $this->resolveLocalQcUserId($actorNik, $actorName);

            DB::beginTransaction();

            $actionLabel = $qcStatus === 'released'
                ? 'QC Lolos (Released - Auto Digimon RMPM)'
                : 'QC Ditolak (Rejected - Auto Digimon RMPM)';
            app(VehicleTrackingController::class)->releaseKantongParkirSlot($noPol, $actionLabel);

            $updateData = [
                'qc_status'            => $qcStatus,
                'qc_notes'             => $qcNotes,
                'qc_signer_name'       => $actorName !== '' ? $actorName : $transaction->qc_signer_name,
                'qc_signer_nik'        => $actorNik !== '' ? $actorNik : $transaction->qc_signer_nik,
                'qc_signature_path'    => $effectiveSigPath,
                'qc_signed_at'         => $finishTime,
                'start_sampling_time'  => $transaction->start_sampling_time ?? $finishTime,
                'finish_sampling_time' => $finishTime,
            ];
            if ($qcNotes !== '') {
                $updateData['follow_up_notes'] = $qcNotes;
            }

            $transaction->update($updateData);
            $transaction->refresh();

            $this->propagateQcSignatureToBongkarMuat($transaction, $localQcUserId);

            $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                ->where('location_id', $transaction->current_location_id)
                ->whereNull('departure_time')
                ->latest()
                ->first();

            $qcResultLabel = strtoupper($qcStatus);
            $noteText = "QC Hasil: {$qcResultLabel} (Auto Digimon RMPM" . ($actorName !== '' ? " - {$actorName}" : '') . ').' . ($qcNotes !== '' ? " Catatan: {$qcNotes}" : '');

            if ($activeTrack) {
                $activeTrack->update([
                    'status_notes' => $noteText,
                ]);
            }

            $currentLocCode = $transaction->currentLocation ? $transaction->currentLocation->s_loc : 'QC';
            $msgLabel = ($qcStatus === 'released') ? 'RELEASED' : 'REJECTED';

            DB::commit();

            try {
                event(new VehicleStatusUpdated([
                    'transaction_id'   => $transaction->id,
                    'no_pol'           => $noPol,
                    'current_location' => $currentLocCode,
                    'status'           => $transaction->status,
                    'qc_status'        => $qcStatus,
                    'message'          => "Hasil QC Truk {$noPol}: {$msgLabel} (Auto Digimon RMPM)." . ($qcNotes !== '' ? " Catatan: {$qcNotes}" : ''),
                    'time'             => $finishTime->format('H:i:s'),
                ]));
            } catch (\Throwable $broadcastEx) {
                Log::warning("ApiVehicleController::syncQcDisposition broadcast error for {$noPol}: " . $broadcastEx->getMessage());
            }

            // Trigger driver WA notification outside DB transaction (non-blocking)
            try {
                $trackingController = app(VehicleTrackingController::class);
                if ($qcStatus === 'released') {
                    $trackingController->notifyDriverQcReleased($transaction);
                } else {
                    $trackingController->notifyDriverQcRejected($transaction, $qcNotes);
                }
            } catch (\Throwable $notifEx) {
                Log::warning("ApiVehicleController::syncQcDisposition WA notify error for {$noPol}: " . $notifEx->getMessage());
            }

            return response()->json([
                'status'  => 'success',
                'found'   => true,
                'message' => "Status QC Truk {$noPol} diperbarui ke {$msgLabel}.",
                'data'    => $this->formatTransaction($transaction->fresh(['vehicle', 'targetLocation', 'currentLocation', 'item'])),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('ApiVehicleController::syncQcDisposition error: ' . $e->getMessage());

            return response()->json([
                'status'  => 'error',
                'found'   => false,
                'message' => 'Gagal menyinkronkan disposisi QC.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Find the best matching VehicleTransaction for QC auto-sync from Digimon RMPM.
     */
    private function findVehicleTransactionForQcSync(?string $noSpb, ?string $noPol): ?VehicleTransaction
    {
        $cleanSpb = trim((string) $noSpb);
        if ($cleanSpb === '-') {
            $cleanSpb = '';
        }
        $cleanNopol = strtoupper(str_replace([' ', '-'], '', trim((string) $noPol)));

        $activeFilter = function ($q) {
            $q->whereNull('check_out_time')
                ->whereNotIn('status', ['completed', 'timbangan_out']);
        };

        // Priority 1: Active transaction matching both SPB and normalized No Pol
        if ($cleanSpb !== '' && $cleanNopol !== '') {
            $tx = VehicleTransaction::with(['vehicle', 'targetLocation', 'currentLocation', 'item'])
                ->where($activeFilter)
                ->whereRaw('LOWER(TRIM(no_spb)) = LOWER(?)', [$cleanSpb])
                ->whereHas('vehicle', function ($q) use ($cleanNopol) {
                    $q->whereRaw("REPLACE(REPLACE(UPPER(no_pol), ' ', ''), '-', '') = ?", [$cleanNopol]);
                })
                ->orderBy('id', 'desc')
                ->first();

            if ($tx) {
                return $tx;
            }
        }

        // Priority 2: Active transaction matching SPB (prioritize pending QC statuses)
        if ($cleanSpb !== '') {
            $tx = VehicleTransaction::with(['vehicle', 'targetLocation', 'currentLocation', 'item'])
                ->where($activeFilter)
                ->whereRaw('LOWER(TRIM(no_spb)) = LOWER(?)', [$cleanSpb])
                ->orderByRaw("CASE WHEN qc_status IN ('waiting_dokumen', 'waiting_sampling', 'on_check') THEN 0 ELSE 1 END ASC")
                ->orderBy('id', 'desc')
                ->first();

            if ($tx) {
                return $tx;
            }

            // Fallback: recent transaction (last 7 days) with same SPB even if truck already checked out
            $tx = VehicleTransaction::with(['vehicle', 'targetLocation', 'currentLocation', 'item'])
                ->whereRaw('LOWER(TRIM(no_spb)) = LOWER(?)', [$cleanSpb])
                ->where('created_at', '>=', Carbon::now('Asia/Jakarta')->subDays(7))
                ->orderBy('id', 'desc')
                ->first();

            if ($tx) {
                return $tx;
            }
        }

        // Priority 3: Active transaction matching normalized No Pol with pending QC status
        if ($cleanNopol !== '') {
            return VehicleTransaction::with(['vehicle', 'targetLocation', 'currentLocation', 'item'])
                ->where($activeFilter)
                ->whereIn('qc_status', ['waiting_dokumen', 'waiting_sampling', 'on_check'])
                ->whereHas('vehicle', function ($q) use ($cleanNopol) {
                    $q->whereRaw("REPLACE(REPLACE(UPPER(no_pol), ' ', ''), '-', '') = ?", [$cleanNopol]);
                })
                ->orderBy('id', 'desc')
                ->first();
        }

        return null;
    }

    /**
     * Simpan file gambar TTD QC dari base64 data URI ke storage/signatures/qc/.
     */
    private function saveQcSignatureFromBase64(?string $base64Data, int $transactionId): ?string
    {
        if (empty($base64Data)) {
            return null;
        }

        try {
            $ext = 'png';
            $payload = trim($base64Data);
            if (preg_match('/^data:image\/(\w+);base64,/', $payload, $matches)) {
                $ext = strtolower($matches[1]);
                if ($ext === 'jpeg') {
                    $ext = 'jpg';
                }
                if (!in_array($ext, ['png', 'jpg', 'gif', 'webp'], true)) {
                    $ext = 'png';
                }
                $payload = substr($payload, strpos($payload, ',') + 1);
            }

            $payload = str_replace(' ', '+', $payload);
            $binary = base64_decode($payload, true);
            if ($binary === false || $binary === '' || @getimagesizefromstring($binary) === false) {
                return null;
            }

            $relativePath = 'signatures/qc/tx_' . $transactionId . '_' . time() . '.' . $ext;
            Storage::disk('public')->put($relativePath, $binary);

            return 'storage/' . $relativePath;
        } catch (\Throwable $e) {
            Log::warning('ApiVehicleController::saveQcSignatureFromBase64 error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Cari user lokal di project_warehouse berdasarkan NIK atau nama/username.
     */
    private function resolveLocalQcUserId(?string $nik, ?string $name): ?int
    {
        $cleanNik = trim((string) $nik);
        if ($cleanNik !== '') {
            $byNik = User::where('nik', $cleanNik)->value('id');
            if ($byNik) {
                return (int) $byNik;
            }
        }

        $cleanName = strtolower(trim((string) $name));
        if ($cleanName !== '') {
            $byName = User::whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [$cleanName])
                ->orWhereRaw('LOWER(TRIM(username)) = ?', [$cleanName])
                ->value('id');
            if ($byName) {
                return (int) $byName;
            }
        }

        return null;
    }

    /**
     * Propagate TTD QC & jam release dari VehicleTransaction ke Form Bongkar Muat (WRM / WPM) yang sudah ada.
     */
    private function propagateQcSignatureToBongkarMuat(VehicleTransaction $tx, ?int $localQcUserId): void
    {
        if (empty($tx->qc_signature_path) && empty($tx->qc_signer_name)) {
            return;
        }

        $cleanSpb = trim((string) ($tx->no_spb ?? ''));
        if ($cleanSpb === '-') {
            $cleanSpb = '';
        }
        $nopolRaw = $tx->vehicle ? $tx->vehicle->no_pol : '';
        $cleanNopol = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $nopolRaw));

        if ($cleanSpb === '' && $cleanNopol === '') {
            return;
        }

        $cutoff = Carbon::now('Asia/Jakarta')->subDays(7);

        foreach ([WrmBongkarMuat::class, WpmBongkarMuat::class] as $modelClass) {
            $query = $modelClass::where('created_at', '>=', $cutoff)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->where(function ($q) use ($cleanSpb, $cleanNopol) {
                    if ($cleanSpb !== '') {
                        $q->whereRaw('LOWER(TRIM(no_spkb)) = LOWER(?)', [$cleanSpb]);
                    }
                    if ($cleanNopol !== '') {
                        $method = $cleanSpb !== '' ? 'orWhereRaw' : 'whereRaw';
                        $q->{$method}("REPLACE(REPLACE(REPLACE(REPLACE(UPPER(no_mobil), ' ', ''), '-', ''), '.', ''), '_', '') = ?", [$cleanNopol]);
                    }
                })
                ->orderBy('id', 'desc')
                ->get();

            foreach ($query as $order) {
                $updates = [];
                if (empty($order->qc_signature) && !empty($tx->qc_signature_path)) {
                    $updates['qc_signature'] = $tx->qc_signature_path;
                }
                if (empty($order->qc_signer_name) && !empty($tx->qc_signer_name)) {
                    $updates['qc_signer_name'] = $tx->qc_signer_name;
                }
                if (empty($order->qc_user_id) && $localQcUserId) {
                    $updates['qc_user_id'] = $localQcUserId;
                }
                if (empty($order->qc_approved_at) && !empty($tx->qc_signed_at)) {
                    $updates['qc_approved_at'] = $tx->qc_signed_at;
                }
                if (empty($order->jam_release_qc) && !empty($tx->finish_sampling_time)) {
                    $updates['jam_release_qc'] = $tx->finish_sampling_time->format('H:i');
                }

                if (!empty($updates)) {
                    $order->update($updates);
                }
            }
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
            'qc_signer_name'      => $transaction->qc_signer_name,
            'qc_signature_path'   => $transaction->qc_signature_path,
            'qc_signed_at'        => (is_object($transaction->qc_signed_at) ? $transaction->qc_signed_at->format('Y-m-d H:i:s') : $transaction->qc_signed_at),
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
