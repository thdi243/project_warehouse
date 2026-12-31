<?php

namespace App\Http\Controllers\Wpm;

use App\Events\VehicleStatusUpdated;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vehicle\VehicleTrackingController;
use App\Models\NotificationsModel;
use App\Models\P2h\UserForkliftAssignmentModel;
use App\Models\User;
use App\Models\Vehicle\Location;
use App\Models\Vehicle\VehicleTracking;
use App\Models\Vehicle\VehicleTransaction;
use App\Models\Wfg\BongkarMuat;
use App\Models\Wpm\WpmBongkarMuat;
use App\Models\Wpm\WpmBongkarMuatDetail;
use App\Models\Wpm\WpmMasterBarangModel;
use App\Models\Wrm\WrmBongkarMuat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WpmBongkarMuatController extends Controller
{
    public function index()
    {
        return view('wpm.bongkar_muat.index');
    }

    public function data(Request $request)
    {
        $perPage = 10;
        $search = $request->input('search');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $status = $request->input('status');
        $tipe = $request->input('tipe');

        $query = WpmBongkarMuat::with(['forkliftDriver', 'checker', 'qcUser', 'details.material', 'verificator'])
            ->whereNotNull('jam_muat');

        if ($tipe) {
            $query->where('tipe', $tipe);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_dokumen', 'like', "%{$search}%")
                    ->orWhere('no_spkb', 'like', "%{$search}%")
                    ->orWhere('no_ecp', 'like', "%{$search}%")
                    ->orWhere('supplier_vendor', 'like', "%{$search}%")
                    ->orWhere('no_mobil', 'like', "%{$search}%");
            });
        }

        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $paginated = $query->latest()->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $paginated
        ]);
    }

    public function approval()
    {
        if (!auth()->user()->can('permission', 'verifikasi-bongkar-muat-wpm') && !auth()->user()->hasRole('verificator-bongkar-muat-wpm')) {
            abort(403, 'Anda tidak memiliki izin (verifikasi-bongkar-muat-wpm) untuk mengakses halaman verifikasi.');
        }

        return view('wpm.bongkar_muat.approval');
    }

    public function approvalData(Request $request)
    {
        if (!auth()->user()->can('permission', 'verifikasi-bongkar-muat-wpm') && !auth()->user()->hasRole('verificator-bongkar-muat-wpm')) {
            return response()->json(['status' => false, 'message' => 'Anda tidak memiliki izin (verifikasi-bongkar-muat-wpm).'], 403);
        }

        $perPage = 10;
        $search = $request->input('search');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = WpmBongkarMuat::with(['forkliftDriver', 'checker', 'qcUser', 'details.material'])
            ->where('status', 'finished');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('no_dokumen', 'like', "%{$search}%")
                    ->orWhere('no_spkb', 'like', "%{$search}%")
                    ->orWhere('no_ecp', 'like', "%{$search}%")
                    ->orWhere('supplier_vendor', 'like', "%{$search}%")
                    ->orWhere('no_mobil', 'like', "%{$search}%");
            });
        }

        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        $paginated = $query->latest()->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $paginated
        ]);
    }

    public function create(Request $request)
    {
        if ($request->query('create_new')) {
            $draft = WpmBongkarMuat::create([
                'tipe' => 'bongkar',
                'created_by' => Auth::id(),
                'status' => 'draft',
                'tanggal' => date('Y-m-d'),
                'sloc' => 'C001',
            ]);
            return redirect()->route('wpm.bongkar_muat.form', ['draft_id' => $draft->id]);
        }

        $draftId = $request->query('draft_id');

        if (!$draftId) {
            $latestActive = WpmBongkarMuat::where('created_by', Auth::id())
                ->whereIn('status', ['draft', 'submitted', 'approved'])
                ->orderByRaw("CASE WHEN status = 'draft' THEN 0 ELSE 1 END, id DESC")
                ->first();

            if ($latestActive) {
                if ($latestActive->status === 'draft') {
                    return redirect()->route('wpm.bongkar_muat.form', ['draft_id' => $latestActive->id]);
                } else {
                    return redirect()->route('wpm.bongkar_muat.show', $latestActive->id);
                }
            }

            $newDraft = WpmBongkarMuat::create([
                'tipe' => 'bongkar',
                'created_by' => Auth::id(),
                'status' => 'draft',
                'tanggal' => date('Y-m-d'),
                'sloc' => 'C001',
            ]);

            return redirect()->route('wpm.bongkar_muat.form', ['draft_id' => $newDraft->id]);
        }

        $draft = WpmBongkarMuat::with('details.material')->find($draftId);

        if (!$draft || $draft->created_by != Auth::id()) {
            return redirect()->route('wpm.bongkar_muat.form')
                ->with('error', 'Draft tidak ditemukan atau bukan milik Anda.');
        }

        if ($draft->status !== 'draft') {
            return redirect()->route('wpm.bongkar_muat.show', $draft->id);
        }

        $hasItems = $draft->details->contains(fn($d) => !empty($d->material_id) || !empty($d->mid));
        if (!$hasItems) {
            $draft->update(['tanggal' => date('Y-m-d')]);
        }

        $allDrafts = WpmBongkarMuat::where('created_by', Auth::id())
            ->whereIn('status', ['draft', 'submitted', 'approved'])
            ->latest()
            ->get();

        $forkliftDrivers = UserForkliftAssignmentModel::with('user')
            ->where('is_active', true)
            ->get()
            ->pluck('user')
            ->unique('id');

        $checkers = User::role('checker')->get();

        $bookedGates = $this->queryAllBookedGates($draftId);

        // Kendaraan aktif di area WPM (bongkaran / retur)
        $wpmVehicles = VehicleTransaction::with(['vehicle', 'targetLocation'])
            ->where(function ($q) {
                $q->whereIn('status', ['wpm'])
                    ->orWhere(function ($sub) {
                        $sub->whereNotIn('status', ['completed', 'timbangan_out'])
                            ->whereHas('targetLocation', function ($tl) {
                                $tl->whereIn('s_loc', ['C001'])
                                    ->orWhere('name', 'like', '%WPM%');
                            });
                    });
            })
            ->whereNotIn('status', ['completed', 'timbangan_out'])
            ->whereNull('check_out_time')
            ->whereNull('timbangan_out_time')
            ->get()
            ->filter(fn($tx) => $tx->vehicle && !empty($tx->vehicle->no_pol))
            ->unique(fn($tx) => strtoupper(str_replace([' ', '-', '.', '_'], '', $tx->vehicle->no_pol)))
            ->values();

        if (!empty($draft->no_mobil)) {
            [$resolvedNoMobil, $resolvedDriver, $resolvedVendor, $resolvedJamDoc, $resolvedJamRel] = $this->resolveVehicleInfo($draft->no_mobil, $draft->driver_name, $draft->supplier_vendor);
            $updateDraft = [];
            if ($resolvedNoMobil && $draft->no_mobil !== $resolvedNoMobil) {
                $updateDraft['no_mobil'] = $resolvedNoMobil;
                $draft->no_mobil = $resolvedNoMobil;
            }
            if ($resolvedDriver && empty($draft->driver_name)) {
                $updateDraft['driver_name'] = $resolvedDriver;
                $draft->driver_name = $resolvedDriver;
            }
            if ($resolvedVendor && empty($draft->supplier_vendor)) {
                $updateDraft['supplier_vendor'] = $resolvedVendor;
                $draft->supplier_vendor = $resolvedVendor;
            }
            if ($resolvedJamDoc && empty($draft->jam_serah_terima_qc)) {
                $updateDraft['jam_serah_terima_qc'] = $resolvedJamDoc;
                $draft->jam_serah_terima_qc = $resolvedJamDoc;
            }
            if ($resolvedJamRel && empty($draft->jam_release_qc)) {
                $updateDraft['jam_release_qc'] = $resolvedJamRel;
                $draft->jam_release_qc = $resolvedJamRel;
            }
            if (!empty($updateDraft)) {
                $draft->update($updateDraft);
            }
            $this->applyVehicleQcSignature($draft);
        }

        return view('wpm.bongkar_muat.form', compact(
            'forkliftDrivers',
            'checkers',
            'draft',
            'bookedGates',
            'allDrafts',
            'wpmVehicles'
        ));
    }

    private function queryAllBookedGates($excludeDraftId = null): array
    {
        return WpmBongkarMuat::whereIn('status', ['draft', 'submitted', 'approved'])
            ->when($excludeDraftId, fn($q) => $q->where('id', '!=', $excludeDraftId))
            ->whereNotNull('gate')
            ->pluck('gate')
            ->filter()
            ->map(fn($g) => (int) $g)
            ->unique()
            ->values()
            ->toArray();
    }

    public function getBookedGates(Request $request)
    {
        $excludeId = $request->input('draft_id');
        $booked = $this->queryAllBookedGates($excludeId);

        return response()->json([
            'status' => true,
            'booked_gates' => $booked
        ]);
    }

    private function defaultInspectionData(): array
    {
        return [
            'doc_coa' => 'Ada',
            'doc_kartu_checkpoint' => 'Ada',
            'kondisi_lantai' => 'Baik',
            'kondisi_dinding' => 'Baik',
            'kondisi_sealed' => 'Baik',
            'kondisi_pintu' => 'Baik',
            'kondisi_kebersihan' => 'Bersih',
            'kondisi_bau_tajam' => 'Tidak',
            'foto_plat_nomor' => true,
            'foto_no_container' => false,
            'foto_sealed_container' => false,
            'foto_absorber_fumigan' => false,
            'foto_material_bermasalah' => false,
            'foto_container_berlubang' => false,
            'jumlah_absorber' => '-',
            'jumlah_fumigan' => '-',
            'catatan_penyimpangan' => '',
        ];
    }

    private function extractInspectionData(Request $request, ?array $existing = null): array
    {
        $base = array_merge($this->defaultInspectionData(), $existing ?? []);
        $in = $request->input('inspection', []);
        if (!is_array($in)) {
            $in = [];
        }

        return [
            'doc_coa' => $in['doc_coa'] ?? $base['doc_coa'],
            'doc_kartu_checkpoint' => $in['doc_kartu_checkpoint'] ?? $base['doc_kartu_checkpoint'],
            'kondisi_lantai' => $in['kondisi_lantai'] ?? $base['kondisi_lantai'],
            'kondisi_dinding' => $in['kondisi_dinding'] ?? $base['kondisi_dinding'],
            'kondisi_sealed' => $in['kondisi_sealed'] ?? $base['kondisi_sealed'],
            'kondisi_pintu' => $in['kondisi_pintu'] ?? $base['kondisi_pintu'],
            'kondisi_kebersihan' => $in['kondisi_kebersihan'] ?? $base['kondisi_kebersihan'],
            'kondisi_bau_tajam' => $in['kondisi_bau_tajam'] ?? $base['kondisi_bau_tajam'],
            'foto_plat_nomor' => !empty($in['foto_plat_nomor']),
            'foto_no_container' => !empty($in['foto_no_container']),
            'foto_sealed_container' => !empty($in['foto_sealed_container']),
            'foto_absorber_fumigan' => !empty($in['foto_absorber_fumigan']),
            'foto_material_bermasalah' => !empty($in['foto_material_bermasalah']),
            'foto_container_berlubang' => !empty($in['foto_container_berlubang']),
            'jumlah_absorber' => $in['jumlah_absorber'] ?? $base['jumlah_absorber'],
            'jumlah_fumigan' => $in['jumlah_fumigan'] ?? $base['jumlah_fumigan'],
            'catatan_penyimpangan' => $in['catatan_penyimpangan'] ?? $base['catatan_penyimpangan'],
        ];
    }

    public function saveDraft(Request $request)
    {
        try {
            DB::beginTransaction();

            $draftId = $request->input('id');
            if (!$draftId) {
                return response()->json(['status' => false, 'message' => 'Draft ID is required.'], 400);
            }

            $order = WpmBongkarMuat::where('id', $draftId)
                ->where('created_by', Auth::id())
                ->where('status', 'draft')
                ->first();

            if (!$order) {
                return response()->json(['status' => false, 'message' => 'Draft tidak ditemukan atau bukan milik Anda.'], 404);
            }

            [$resolvedNoMobil, $driverName, $resolvedVendor] = $this->resolveVehicleInfo($request->no_mobil, $request->driver_name, $request->supplier_vendor);

            $order->update([
                'tipe' => 'bongkar',
                'tanggal' => $request->tanggal ?: date('Y-m-d'),
                'no_spkb' => $this->cleanNull($request->no_spkb),
                'no_ecp' => $this->cleanNull($request->no_ecp),
                'jumlah_tkbm' => $this->cleanNull($request->jumlah_tkbm),
                'sloc' => $this->cleanNull($request->sloc) ?? 'C001',
                'supplier_vendor' => $resolvedVendor ?: $this->cleanNull($request->supplier_vendor),
                'no_segel_bas' => $this->cleanNull($request->no_segel_bas),
                'jenis_pengiriman' => $this->cleanNull($request->jenis_pengiriman) ?? 'Lokal',
                'no_mobil' => $resolvedNoMobil,
                'driver_name' => $driverName,
                'gate' => $this->cleanNull($request->gate),
                'no_kontainer' => $this->cleanNull($request->no_kontainer),
                'jam_serah_terima_qc' => $this->cleanNull($request->jam_serah_terima_qc),
                'jam_release_qc' => $this->cleanNull($request->jam_release_qc),
                'forklift_driver_id' => is_numeric($request->forklift_driver_id) ? $request->forklift_driver_id : null,
                'inspection_data' => $this->extractInspectionData($request, $order->inspection_data),
                'catatan' => $this->cleanNull($request->catatan),
                'updated_by' => Auth::id(),
                'checker_id' => Auth::id(),
            ]);

            $this->applyVehicleQcSignature($order);

            $hasMaterialDetails = collect($request->details ?? [])->contains(fn($d) => !empty($d['material_id']) || !empty($d['mid']));

            if ($hasMaterialDetails) {
                if (empty($order->jam_muat)) {
                    $order->jam_muat = Carbon::now()->format('H:i:s');
                    $order->save();
                }
            } else {
                $order->jam_muat = null;
                $order->tanggal = date('Y-m-d');
                $order->save();
            }

            $order->details()->delete();
            if ($request->has('details')) {
                foreach ($request->details as $detail) {
                    $matId = $this->cleanNull($detail['material_id'] ?? null);
                    $mid = $this->cleanNull($detail['mid'] ?? null);
                    $namaBarang = $this->cleanNull($detail['nama_barang'] ?? null);
                    $uomVal = $this->cleanNull($detail['uom'] ?? null);

                    if ($matId && (empty($namaBarang) || empty($mid))) {
                        $mat = WpmMasterBarangModel::find($matId);
                        if ($mat) {
                            $mid = $mid ?: $mat->mid;
                            $namaBarang = $namaBarang ?: $mat->nama_barang;
                            $uomVal = $uomVal ?: ($mat->uom ?? 'BOX');
                        }
                    }

                    WpmBongkarMuatDetail::create([
                        'wpm_bongkar_muat_id' => $order->id,
                        'material_id' => $matId,
                        'mid' => $mid,
                        'nama_barang' => $namaBarang,
                        'uom' => $uomVal ?: 'BOX',
                        'qty' => $detail['qty'] ?? 0,
                        'batch_number' => $this->cleanNull($detail['batch_number'] ?? null),
                        'jenis' => $this->cleanNull($detail['jenis'] ?? null) ?: 'P',
                        'keterangan' => $this->cleanNull($detail['keterangan'] ?? null),
                    ]);
                }
            }

            DB::commit();

            $this->applyVehicleQcSignature($order);

            if (!empty($order->no_mobil)) {
                $this->syncVehicleDraftLoading($order->no_mobil, 'WPM');
            }

            $formattedTanggal = $order->tanggal instanceof \DateTimeInterface
                ? $order->tanggal->format('Y-m-d')
                : substr((string) $order->tanggal, 0, 10);

            return response()->json([
                'status' => true,
                'message' => 'Progress draft WPM disimpan.',
                'jam_muat' => $order->jam_muat,
                'tanggal' => $formattedTanggal,
                'driver_name' => $order->driver_name,
                'no_mobil' => $order->no_mobil,
                'supplier_vendor' => $order->supplier_vendor,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tanggal' => 'required|date',
            'no_mobil' => 'required',
            'details' => 'required|array|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        $draftId = $request->input('id');
        if ($request->filled('gate')) {
            $bookedGates = $this->queryAllBookedGates($draftId);
            if (in_array((int) $request->gate, $bookedGates)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gate ' . $request->gate . ' sudah digunakan oleh proses bongkar muat lain di area WPM.'
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            $order = null;
            if ($draftId) {
                $order = WpmBongkarMuat::where('id', $draftId)
                    ->where('created_by', Auth::id())
                    ->where('status', 'draft')
                    ->first();
            }

            if (!$order) {
                return response()->json(['status' => false, 'message' => 'Draft tidak ditemukan atau bukan milik Anda.'], 404);
            }

            $noDok = ($order->no_dokumen === null || $order->no_dokumen === '')
                ? $this->generateNoDokumen()
                : $order->no_dokumen;

            [$resolvedNoMobil, $driverName, $resolvedVendor] = $this->resolveVehicleInfo($request->no_mobil, $request->driver_name, $request->supplier_vendor);

            $order->update([
                'tipe' => 'bongkar',
                'tanggal' => $request->tanggal,
                'no_dokumen' => $noDok,
                'no_spkb' => $this->cleanNull($request->no_spkb),
                'no_ecp' => $this->cleanNull($request->no_ecp),
                'jumlah_tkbm' => $this->cleanNull($request->jumlah_tkbm),
                'sloc' => $this->cleanNull($request->sloc) ?? 'C001',
                'supplier_vendor' => $resolvedVendor ?: $this->cleanNull($request->supplier_vendor),
                'no_segel_bas' => $this->cleanNull($request->no_segel_bas),
                'jenis_pengiriman' => $this->cleanNull($request->jenis_pengiriman) ?? 'Lokal',
                'no_mobil' => $resolvedNoMobil,
                'driver_name' => $driverName,
                'gate' => $this->cleanNull($request->gate),
                'no_kontainer' => $this->cleanNull($request->no_kontainer),
                'jam_serah_terima_qc' => $this->cleanNull($request->jam_serah_terima_qc),
                'jam_release_qc' => $this->cleanNull($request->jam_release_qc),
                'forklift_driver_id' => is_numeric($request->forklift_driver_id) ? $request->forklift_driver_id : null,
                'checker_id' => $order->checker_id ?? Auth::id(),
                'jam_muat' => $order->jam_muat ?: ($request->jam_muat ?: Carbon::now()->format('H:i:s')),
                'jam_selesai' => Carbon::now()->format('H:i:s'),
                'inspection_data' => $this->extractInspectionData($request, $order->inspection_data),
                'catatan' => $this->cleanNull($request->catatan),
                'status' => 'submitted',
                'created_by' => Auth::id(),
            ]);

            $order->details()->delete();
            foreach ($request->details as $detail) {
                $matId = $this->cleanNull($detail['material_id'] ?? null);
                $mid = $this->cleanNull($detail['mid'] ?? null);
                $namaBarang = $this->cleanNull($detail['nama_barang'] ?? null);
                $uomVal = $this->cleanNull($detail['uom'] ?? null);

                if ($matId && (empty($namaBarang) || empty($mid))) {
                    $mat = WpmMasterBarangModel::find($matId);
                    if ($mat) {
                        $mid = $mid ?: $mat->mid;
                        $namaBarang = $namaBarang ?: $mat->nama_barang;
                        $uomVal = $uomVal ?: ($mat->uom ?? 'BOX');
                    }
                }

                WpmBongkarMuatDetail::create([
                    'wpm_bongkar_muat_id' => $order->id,
                    'material_id' => $matId,
                    'mid' => $mid,
                    'nama_barang' => $namaBarang,
                    'uom' => $uomVal ?: 'BOX',
                    'qty' => $detail['qty'] ?? 0,
                    'batch_number' => $this->cleanNull($detail['batch_number'] ?? null),
                    'jenis' => $this->cleanNull($detail['jenis'] ?? null) ?: 'P',
                    'keterangan' => $this->cleanNull($detail['keterangan'] ?? null),
                ]);
            }

            DB::commit();

            $this->applyVehicleQcSignature($order);

            if (!empty($order->no_mobil)) {
                $this->syncVehicleDraftLoading($order->no_mobil, 'WPM');
            }

            return response()->json([
                'status' => true,
                'message' => 'Form Bongkar WPM berhasil disubmit.',
                'redirect' => route('wpm.bongkar_muat.show', $order->id),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function show(Request $request, $id)
    {
        $order = WpmBongkarMuat::with(['details.material', 'forkliftDriver', 'checker', 'qcUser', 'verificator'])->findOrFail($id);

        if (empty($order->driver_name) && !empty($order->no_mobil)) {
            [$resolvedNoMobil, $resolvedDriver, $resolvedVendor] = $this->resolveVehicleInfo($order->no_mobil, $order->driver_name, $order->supplier_vendor);
            if ($resolvedDriver && empty($order->driver_name)) {
                $order->driver_name = $resolvedDriver;
                $order->saveQuietly();
            }
        }

        $this->applyVehicleQcSignature($order);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => true, 'order' => $order]);
        }

        $allDrafts = WpmBongkarMuat::where('created_by', Auth::id())
            ->whereIn('status', ['draft', 'submitted', 'approved'])
            ->latest()
            ->get();

        return view('wpm.bongkar_muat.show', compact('order', 'allDrafts'));
    }

    public function cancelDraft(Request $request)
    {
        try {
            DB::beginTransaction();
            $draftId = $request->input('id');
            $draft = WpmBongkarMuat::where('id', $draftId)
                ->where('created_by', Auth::id())
                ->where('status', 'draft')
                ->firstOrFail();

            $draft->details()->delete();
            $draft->delete();
            DB::commit();

            return response()->json(['status' => true, 'message' => 'Draft WPM berhasil dibatalkan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'Gagal membatalkan draft: ' . $e->getMessage()], 500);
        }
    }

    private function normalizeStoredSignaturePath(string $path): string
    {
        $sig = ltrim(trim($path), '/');
        if (!Str::startsWith($sig, ['storage/', 'http://', 'https://'])) {
            $sig = 'storage/' . $sig;
        }
        return $sig;
    }

    public function approveChecker(Request $request, $id)
    {
        $order = WpmBongkarMuat::findOrFail($id);

        $signaturePath = null;
        if ($request->boolean('use_stored_signature')) {
            $userSig = auth()->user()->signature;
            if ($userSig && $userSig->signature) {
                $signaturePath = $this->normalizeStoredSignaturePath($userSig->signature);
            } else {
                return back()->with('error', 'Anda memilih gunakan TTD tersimpan, tetapi profil Anda belum memiliki TTD tersimpan.');
            }
        } else {
            $request->validate(['signature' => 'required|string']);
            $signaturePath = $this->saveSignature($request->signature, '/wpm/checker_' . $id);
            if (!$signaturePath) {
                return back()->with('error', 'Gagal menyimpan tanda tangan Pengawas.');
            }

            \App\Models\UserSignatureModel::firstOrCreate(
                ['user_id' => Auth::id()],
                ['signature' => $signaturePath]
            );
        }

        $order->update([
            'checker_signature' => $signaturePath,
            'approved_at' => Carbon::now(),
            'status' => 'approved',
        ]);

        return back()->with('success', 'Tanda tangan Pengawas berhasil disimpan.');
    }

    public function approveQc(Request $request, $id)
    {
        $request->validate(['signature' => 'required|string']);
        $order = WpmBongkarMuat::findOrFail($id);

        $signaturePath = $this->saveSignature($request->signature, '/wpm/qc_' . $id);
        $order->update([
            'qc_signature' => $signaturePath,
            'qc_user_id' => Auth::id(),
            'qc_signer_name' => Auth::user()?->nama_lengkap ?? Auth::user()?->username,
            'qc_approved_at' => Carbon::now(),
        ]);

        return back()->with('success', 'Tanda tangan Quality Control (QC) berhasil disimpan.');
    }

    private function getVerificatorRecipients()
    {
        return User::where('is_active', true)
            ->where(function ($q) {
                // 1. User yang memiliki permission verifikasi WPM (langsung atau via role)
                $q->whereHas('permissions', function ($pq) {
                    $pq->whereIn('name', ['verifikasi-bongkar-muat-wpm']);
                })
                ->orWhereHas('roles', function ($rq) {
                    $rq->where('name', 'verificator-bongkar-muat-wpm')
                        ->orWhereHas('permissions', function ($rpq) {
                            $rpq->whereIn('name', ['verifikasi-bongkar-muat-wpm']);
                        });
                })
                // 2. Foreman Warehouse bagian Raw Material / Packaging Material (skip Admin)
                ->orWhere(function ($u) {
                    $u->where('departemen', 'warehouse')
                        ->whereIn('bagian', ['warehouse_raw_material', 'warehouse_packaging_material'])
                        ->where('jabatan', 'foreman');
                });
            })
            ->get()
            ->unique('id');
    }

    public function approveDriver(Request $request, $id)
    {
        $request->validate([
            'driver_name' => 'required|string|max:255',
            'signature' => 'required|string',
        ]);

        $order = WpmBongkarMuat::findOrFail($id);
        $signaturePath = $this->saveSignature($request->signature, '/wpm/driver_' . $id);

        $order->update([
            'driver_name' => $request->driver_name,
            'driver_signature' => $signaturePath,
            'driver_approved_at' => Carbon::now(),
            'status' => 'finished',
        ]);

        // Hapus notifikasi follow-up checker sebelumnya terkait order ini
        NotificationsModel::where('notifiable_type', WpmBongkarMuat::class)
            ->where('notifiable_id', $order->id)
            ->delete();

        // Kirim notifikasi aplikasi ke Admin / Foreman (Verificator WPM)
        $verificators = $this->getVerificatorRecipients();
        $docLabel = $order->no_dokumen ?: ('#' . $order->id);
        $nopolLabel = $order->no_mobil ? " ({$order->no_mobil})" : '';
        foreach ($verificators as $verificator) {
            NotificationsModel::create([
                'user_id' => $verificator->id,
                'notifiable_type' => WpmBongkarMuat::class,
                'notifiable_id' => $order->id,
                'title' => 'Bongkar WPM Menunggu Verifikasi',
                'message' => "Bongkar WPM {$docLabel}{$nopolLabel} telah diselesaikan dan menunggu verifikasi Anda.",
                'url' => route('wpm.bongkar_muat.show', $order->id),
                'is_read' => false,
            ]);
        }

        return redirect()->route('wpm.bongkar_muat.index')->with('success', 'Tanda tangan Sopir berhasil disimpan.');
    }

    public function validateOrder(Request $request, $id)
    {
        if (!auth()->user()->can('permission', 'verifikasi-bongkar-muat-wpm') && !auth()->user()->hasRole('verificator-bongkar-muat-wpm')) {
            return back()->with('error', 'Akses ditolak. Anda tidak memiliki izin verificator (verifikasi-bongkar-muat-wpm).');
        }

        $order = WpmBongkarMuat::findOrFail($id);

        if ($order->status !== 'finished') {
            return back()->with('error', 'Order belum siap untuk diverifikasi.');
        }

        $signaturePath = null;
        if ($request->boolean('use_stored_signature')) {
            $userSig = auth()->user()->signature;
            if ($userSig && $userSig->signature) {
                $signaturePath = $this->normalizeStoredSignaturePath($userSig->signature);
            } else {
                return back()->with('error', 'Anda memilih gunakan TTD tersimpan, tetapi profil Anda belum memiliki TTD tersimpan.');
            }
        } else {
            $request->validate(['signature' => 'required|string']);
            $signaturePath = $this->saveSignature($request->signature, '/wpm/verificator_' . $id);
            if (!$signaturePath) {
                return back()->with('error', 'Gagal menyimpan tanda tangan Verifikator.');
            }

            \App\Models\UserSignatureModel::firstOrCreate(
                ['user_id' => Auth::id()],
                ['signature' => $signaturePath]
            );
        }

        // Hapus semua notifikasi terkait order ini untuk semua verificator
        NotificationsModel::where('notifiable_type', WpmBongkarMuat::class)
            ->where('notifiable_id', $order->id)
            ->delete();

        $order->update([
            'status' => 'verified',
            'verified_by' => Auth::id(),
            'verified_at' => Carbon::now(),
            'verified_note' => $request->note,
            'verified_signature' => $signaturePath,
        ]);

        return redirect()->route('wpm.bongkar_muat.approval')->with('success', 'Bongkar WPM berhasil diverifikasi.');
    }

    public function searchMaterials(Request $request)
    {
        $q = $request->input('q');
        $query = WpmMasterBarangModel::query();

        if ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->where('mid', 'like', "%{$q}%")
                    ->orWhere('nama_barang', 'like', "%{$q}%");
            });
        }

        $materials = $query->limit(30)->get()->map(function ($m) {
            return [
                'id' => $m->id,
                'text' => "[{$m->mid}] {$m->nama_barang}",
                'mid' => $m->mid,
                'nama' => $m->nama_barang,
                'uom' => $m->uom ?? 'BOX',
                'qty_pallet' => $m->qty_pallet !== null ? (float) $m->qty_pallet : 0,
            ];
        });

        return response()->json($materials);
    }

    public function downloadBlankTemplate()
    {
        $pdf = Pdf::loadView('pdf.bongkar_blank_template', [
            'warehouse' => 'WPM',
            'formCode' => 'FRM/WPM/01/000/004-01',
            'rowCount' => 18,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('Template_Form_Bongkar_Kosong_WPM.pdf');
    }

    public function download($id)
    {
        $order = WpmBongkarMuat::with(['details.material', 'forkliftDriver', 'checker', 'qcUser', 'verificator'])->findOrFail($id);

        $groupedBongkar = [];
        $totalAllQty = 0;
        $totalAllPallet = 0;

        foreach ($order->details->groupBy(fn($d) => $d->mid ?: $d->material_id) as $key => $details) {
            $first = $details->first();
            $namaBarang = $first->nama_barang ?: ($first->material->nama_barang ?? '-');
            $mid = $first->mid ?: ($first->material->mid ?? '-');
            $uom = $first->uom ?: ($first->material->uom ?? 'BOX');
            $sumQty = $details->sum('qty');
            $palletCount = $details->count();
            $notes = $details->pluck('keterangan')->filter()->unique()->implode(', ');

            $groupedBongkar[] = [
                'mid' => $mid,
                'nama_barang' => $namaBarang,
                'uom' => $uom,
                'qty' => $sumQty,
                'pallet_count' => $palletCount,
                'keterangan' => $notes,
            ];
            $totalAllQty += $sumQty;
            $totalAllPallet += $palletCount;
        }

        $pdf = Pdf::loadView('pdf.wpm_bongkar', compact('order', 'groupedBongkar', 'totalAllQty', 'totalAllPallet'));
        $filename = 'BONGKAR_WPM_' . preg_replace('/[\/\\\\]/', '-', $order->no_dokumen ?? $order->id) . '.pdf';
        return $pdf->stream($filename);
    }

    private function resolveVehicleInfo(?string $noMobil, ?string $driverName, ?string $vendor = null): array
    {
        if (empty($noMobil)) {
            return [null, null, null, null, null];
        }

        $cleanNoMobil = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $noMobil));
        $noMobilSuffix = preg_replace('/^[A-Z]{1,2}/', '', $cleanNoMobil);

        $matchedTx = VehicleTransaction::with('vehicle')->whereHas('vehicle', function ($q) use ($cleanNoMobil) {
            $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(no_pol, ' ', ''), '-', ''), '.', ''), '_', '') = ?", [$cleanNoMobil]);
        })->whereNotIn('status', ['completed', 'timbangan_out'])->latest()->first();

        if (!$matchedTx && !empty($noMobilSuffix) && strlen($noMobilSuffix) >= 3) {
            $matchedTx = VehicleTransaction::with('vehicle')->whereHas('vehicle', function ($q) use ($noMobilSuffix) {
                $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(no_pol, ' ', ''), '-', ''), '.', ''), '_', '') LIKE ?", ['%' . $noMobilSuffix]);
            })->whereNotIn('status', ['completed', 'timbangan_out'])->latest()->first();
        }

        $resolvedNoMobil = $noMobil;
        $resolvedDriver = $driverName;
        $resolvedVendor = $vendor;
        $jamDocQc = null;
        $jamReleaseQc = null;

        if ($matchedTx) {
            if ($matchedTx->vehicle && !empty($matchedTx->vehicle->no_pol)) {
                $resolvedNoMobil = $matchedTx->vehicle->no_pol;
            }
            if (empty($resolvedDriver) && !empty($matchedTx->nama_driver)) {
                $resolvedDriver = $matchedTx->nama_driver;
            }
            if (empty($resolvedVendor) && !empty($matchedTx->vendor)) {
                $resolvedVendor = $matchedTx->vendor;
            }
            if ($matchedTx->queue_taken_time) {
                $jamDocQc = $matchedTx->queue_taken_time->format('H:i');
            } elseif ($matchedTx->notif_qc_doc_at) {
                $jamDocQc = $matchedTx->notif_qc_doc_at->format('H:i');
            }
            if ($matchedTx->finish_sampling_time) {
                $jamReleaseQc = $matchedTx->finish_sampling_time->format('H:i');
            } elseif ($matchedTx->notif_qc_release_at) {
                $jamReleaseQc = $matchedTx->notif_qc_release_at->format('H:i');
            }
        }

        return [$resolvedNoMobil, $resolvedDriver, $resolvedVendor, $jamDocQc, $jamReleaseQc];
    }

    /**
     * Salin TTD QC & metadata penanda tangan dari VehicleTransaction (hasil sync Digimon RMPM)
     * ke record WpmBongkarMuat bila qc_signature masih kosong.
     */
    private function applyVehicleQcSignature(WpmBongkarMuat $order, ?VehicleTransaction $matchedTx = null): void
    {
        if (!empty($order->qc_signature)) {
            return;
        }

        if (!$matchedTx) {
            $cleanSpkb = trim((string) ($order->no_spkb ?? ''));
            if ($cleanSpkb === '-') {
                $cleanSpkb = '';
            }
            $cleanNoMobil = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) ($order->no_mobil ?? '')));

            if ($cleanSpkb === '' && $cleanNoMobil === '') {
                return;
            }

            $baseQuery = VehicleTransaction::query()
                ->where(function ($q) {
                    $q->whereNotNull('qc_signature_path')
                        ->orWhereNotNull('qc_signer_name');
                })
                ->where('created_at', '>=', Carbon::now()->subDays(7));

            if ($cleanSpkb !== '') {
                $matchedTx = (clone $baseQuery)
                    ->whereRaw('LOWER(TRIM(no_spb)) = LOWER(?)', [$cleanSpkb])
                    ->orderBy('id', 'desc')
                    ->first();
            }

            if (!$matchedTx && $cleanNoMobil !== '') {
                $matchedTx = (clone $baseQuery)
                    ->whereHas('vehicle', function ($q) use ($cleanNoMobil) {
                        $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(UPPER(no_pol), ' ', ''), '-', ''), '.', ''), '_', '') = ?", [$cleanNoMobil]);
                    })
                    ->orderBy('id', 'desc')
                    ->first();
            }
        }

        if (!$matchedTx || (empty($matchedTx->qc_signature_path) && empty($matchedTx->qc_signer_name))) {
            return;
        }

        $localQcUserId = null;
        if (!empty($matchedTx->qc_signer_nik)) {
            $localQcUserId = User::where('nik', $matchedTx->qc_signer_nik)->value('id');
        }
        if (!$localQcUserId && !empty($matchedTx->qc_signer_name)) {
            $cleanName = strtolower(trim($matchedTx->qc_signer_name));
            $localQcUserId = User::whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [$cleanName])
                ->orWhereRaw('LOWER(TRIM(username)) = ?', [$cleanName])
                ->value('id');
        }

        $updates = [];
        if (!empty($matchedTx->qc_signature_path)) {
            $updates['qc_signature'] = $matchedTx->qc_signature_path;
        }
        if (empty($order->qc_signer_name) && !empty($matchedTx->qc_signer_name)) {
            $updates['qc_signer_name'] = $matchedTx->qc_signer_name;
        }
        if (empty($order->qc_user_id) && $localQcUserId) {
            $updates['qc_user_id'] = $localQcUserId;
        }
        if (empty($order->qc_approved_at) && !empty($matchedTx->qc_signed_at)) {
            $updates['qc_approved_at'] = $matchedTx->qc_signed_at;
        }
        if (empty($order->jam_release_qc) && !empty($matchedTx->finish_sampling_time)) {
            $updates['jam_release_qc'] = $matchedTx->finish_sampling_time->format('H:i');
        }

        if (!empty($updates)) {
            $order->forceFill($updates)->saveQuietly();
        }
    }

    private function generateNoDokumen()
    {
        $bulanRomawi = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        $now = now();
        $currentYear = $now->year;
        $romanMonth = $bulanRomawi[$now->month] ?? 'I';

        // Running number reset setiap tahun baru mulai dari 1 lagi (format: 00001/WPM/XI/2026)
        $lastNumber = WpmBongkarMuat::whereNotNull('no_dokumen')
            ->where(function ($q) use ($currentYear) {
                $q->where('no_dokumen', 'like', "%/{$currentYear}")
                  ->orWhere(function ($sub) use ($currentYear) {
                      $sub->whereYear('tanggal', $currentYear)
                          ->where('no_dokumen', 'like', '%/WPM/%');
                  });
            })
            ->selectRaw('MAX(CAST(SUBSTRING_INDEX(no_dokumen, "/", 1) AS UNSIGNED)) as max_no')
            ->value('max_no');

        $nextNumber = ((int) $lastNumber) + 1;
        $formattedNumber = str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

        return "{$formattedNumber}/WPM/{$romanMonth}/{$currentYear}";
    }

    private function releaseKantongParkirSlot(?string $noPol, ?string $keterangan = null): void
    {
        try {
            if (empty($noPol)) return;
            $baseUrl = env('MYBAS_API_URL', 'http://127.0.0.1:8081');
            $url = rtrim($baseUrl, '/') . '/api/kantong-parkir/release';

            Http::timeout(3)->post($url, [
                'no_polisi' => $noPol,
                'keterangan' => $keterangan ?? 'Mulai proses Bongkar di WPM (Form Bongkar WPM)',
            ]);
        } catch (\Throwable $th) {
            Log::warning("Gagal mengirim release parkir ke MyBAS untuk {$noPol}: " . $th->getMessage());
        }
    }

    /**
     * Sinkronisasi "Mulai Bongkar" ke Vehicle Monitoring WPM saat Form Bongkar WPM diisi (draft / submit).
     * Khusus untuk mulai bongkar saja (tidak memicu selesai bongkar / timbangan_out).
     */
    private function syncVehicleDraftLoading($noMobil, $area = 'WPM')
    {
        try {
            if (!$noMobil) return;
            $cleanNoMobil = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $noMobil));
            if ($cleanNoMobil === '') return;

            $baseQuery = VehicleTransaction::with(['vehicle', 'targetLocation'])
                ->whereNotIn('status', ['completed', 'timbangan_out'])
                ->whereNull('check_out_time')
                ->whereNull('timbangan_out_time')
                ->where(function ($q) {
                    $q->whereNull('unloading_status')
                        ->orWhere('unloading_status', '!=', 'completed');
                })
                ->where(function ($q) {
                    $q->where('status', 'wpm')
                        ->orWhereHas('targetLocation', function ($tl) {
                            $tl->where('s_loc', 'C001')
                                ->orWhere('name', 'like', '%WPM%');
                        });
                });

            $transaction = (clone $baseQuery)
                ->whereHas('vehicle', function ($q) use ($cleanNoMobil) {
                    $q->whereRaw("UPPER(REPLACE(REPLACE(REPLACE(REPLACE(no_pol, ' ', ''), '-', ''), '.', ''), '_', '')) = ?", [$cleanNoMobil]);
                })
                ->latest('id')
                ->first();

            // Fallback suffix match (jika nopol di form tanpa kode wilayah)
            if (!$transaction) {
                $noMobilSuffix = preg_replace('/^[A-Z]{1,2}/', '', $cleanNoMobil);
                if (!empty($noMobilSuffix) && strlen($noMobilSuffix) >= 3) {
                    $transaction = (clone $baseQuery)
                        ->whereHas('vehicle', function ($q) use ($noMobilSuffix) {
                            $q->whereRaw("UPPER(REPLACE(REPLACE(REPLACE(REPLACE(no_pol, ' ', ''), '-', ''), '.', ''), '_', '')) LIKE ?", ['%' . $noMobilSuffix]);
                        })
                        ->latest('id')
                        ->first();
                }
            }

            if ($transaction && ($transaction->unloading_status !== 'process' || empty($transaction->start_loading_time))) {
                DB::beginTransaction();

                $now = Carbon::now();
                $wpmLoc = Location::where('s_loc', 'C001')->first();

                $updateData = [
                    'status' => 'wpm',
                    'unloading_status' => 'process',
                    'start_loading_time' => $transaction->start_loading_time ?? $now,
                    'start_loading_by' => $transaction->start_loading_by ?? Auth::id(),
                    'updated_by' => Auth::id(),
                ];

                if ($wpmLoc && $transaction->current_location_id !== $wpmLoc->id) {
                    $prevTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                        ->whereNull('departure_time')
                        ->latest()
                        ->first();

                    if ($prevTrack) {
                        $prevTrack->update([
                            'departure_time' => $now,
                            'duration_seconds' => $prevTrack->arrival_time ? abs($now->diffInSeconds($prevTrack->arrival_time, false)) : 0,
                            'status_notes' => $prevTrack->status_notes ?: "Menuju area {$area} (Mulai Bongkar dari Form Bongkar {$area}).",
                        ]);
                    }

                    VehicleTracking::create([
                        'vehicle_transaction_id' => $transaction->id,
                        'location_id' => $wpmLoc->id,
                        'arrival_time' => $now,
                        'status_notes' => "Mulai Proses Bongkar di {$area} (Sinkron dari Form Bongkar {$area}).",
                        'created_by' => Auth::id(),
                    ]);

                    $updateData['current_location_id'] = $wpmLoc->id;
                } else {
                    $activeTrack = VehicleTracking::where('vehicle_transaction_id', $transaction->id)
                        ->where('location_id', $transaction->current_location_id)
                        ->whereNull('departure_time')
                        ->latest()
                        ->first();

                    if ($activeTrack) {
                        $activeTrack->update([
                            'status_notes' => "Mulai Proses Bongkar di {$area} (Sinkron dari Form Bongkar {$area}).",
                        ]);
                    }
                }

                $transaction->update($updateData);

                $noPol = $transaction->vehicle ? $transaction->vehicle->no_pol : $noMobil;

                // Pastikan ter-release dari slot kantong parkir jika masih menempati slot
                $this->releaseKantongParkirSlot($noPol, "Mulai proses Bongkar di {$area} (Form Bongkar {$area})");

                event(new VehicleStatusUpdated([
                    'transaction_id' => $transaction->id,
                    'no_pol' => $noPol,
                    'current_location' => 'C001',
                    'status' => 'wpm',
                    'message' => "Truk {$noPol} mulai proses Bongkar di {$area} (Sinkron dari Form Bongkar {$area}).",
                    'time' => $now->format('H:i:s'),
                ]));

                DB::commit();
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::warning("Gagal sinkronisasi mulai bongkar WPM ke Vehicle Monitoring untuk {$noMobil}: " . $e->getMessage());
        }
    }

    private function saveSignature($base64Data, $prefix)
    {
        try {
            $raw = trim((string) $base64Data);
            if (preg_match('/^data:image\/(\w+);base64,/', $raw, $type)) {
                $base64Data = str_replace(' ', '+', substr($raw, strpos($raw, ',') + 1));
                $type = strtolower($type[1]);
                if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) throw new \Exception('invalid image type');
                $binaryData = base64_decode($base64Data, true);
                if ($binaryData === false || @getimagesizefromstring($binaryData) === false) {
                    throw new \Exception('invalid or corrupted image data');
                }
            } else {
                throw new \Exception('did not match data URI with image data');
            }

            $fileName = $prefix . '_' . time() . '.png';
            $path = 'signatures/' . ltrim($fileName, '/');
            Storage::disk('public')->put($path, $binaryData);
            return 'storage/' . $path;
        } catch (\Exception $e) {
            Log::error('Signature save error: ' . $e->getMessage());
            return null;
        }
    }

    private function cleanNull($value)
    {
        return in_array($value, [null, '', 'null', 'undefined'], true) ? null : $value;
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('permission', 'data-bongkar-muat-wpm-plus')) {
            return response()->json(['status' => false, 'message' => 'Anda tidak memiliki izin (data-bongkar-muat-wpm-plus) untuk mengubah data ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'tanggal' => 'required|date',
            'no_mobil' => 'nullable|string|max:50',
            'driver_name' => 'nullable|string|max:100',
            'supplier_vendor' => 'nullable|string|max:150',
            'no_spkb' => 'nullable|string|max:100',
            'no_ecp' => 'nullable|string|max:100',
            'sloc' => 'nullable|string|max:50',
            'gate' => 'nullable|string|max:50',
            'no_kontainer' => 'nullable|string|max:50',
            'no_segel_bas' => 'nullable|string|max:50',
            'catatan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        // Gate collision check within WPM
        if ($request->filled('gate')) {
            $gateCollision = WpmBongkarMuat::whereIn('status', ['draft', 'submitted', 'approved'])
                ->where('id', '!=', $id)
                ->where('gate', $request->gate)
                ->exists();

            if ($gateCollision) {
                return response()->json([
                    'status' => false,
                    'message' => 'Gate ' . $request->gate . ' sudah digunakan oleh draft/order lain di area WPM.'
                ], 422);
            }
        }

        try {
            $order = WpmBongkarMuat::findOrFail($id);
            $order->update($request->only([
                'tanggal',
                'no_mobil',
                'driver_name',
                'supplier_vendor',
                'no_spkb',
                'no_ecp',
                'sloc',
                'gate',
                'no_kontainer',
                'no_segel_bas',
                'catatan',
            ]));

            return response()->json(['status' => true, 'message' => 'Data Bongkar Muat WPM berhasil diperbarui.']);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        if (!auth()->user()->can('permission', 'data-bongkar-muat-wpm-plus')) {
            return response()->json(['status' => false, 'message' => 'Anda tidak memiliki izin (data-bongkar-muat-wpm-plus) untuk menghapus data ini.'], 403);
        }

        $order = WpmBongkarMuat::findOrFail($id);

        if (in_array($order->status, ['draft', 'submitted', 'rejected', 'approved', 'finished'])) {
            NotificationsModel::where('notifiable_type', WpmBongkarMuat::class)
                ->where('notifiable_id', $order->id)
                ->delete();

            $order->details()->delete();
            $order->delete();
            return response()->json(['status' => true, 'message' => 'Data Bongkar Muat WPM berhasil dihapus.']);
        }

        return response()->json(['status' => false, 'message' => 'Tidak dapat menghapus data dengan status ' . $order->status], 403);
    }

    public function followUpChecker($id)
    {
        if (!auth()->user()->can('permission', 'data-bongkar-muat-wpm-plus')) {
            return response()->json(['status' => false, 'message' => 'Anda tidak memiliki izin (data-bongkar-muat-wpm-plus) untuk mengirim follow up.'], 403);
        }

        $order = WpmBongkarMuat::with('checker')->findOrFail($id);

        if (!in_array($order->status, ['submitted', 'draft', 'approved'])) {
            return response()->json([
                'status' => false,
                'message' => 'Follow up hanya bisa dikirim untuk status draft, submitted, atau approved.'
            ], 422);
        }

        if (!$order->checker_id) {
            return response()->json([
                'status' => false,
                'message' => 'Checker belum ditentukan untuk Bongkar Muat ini.'
            ], 422);
        }

        $url = $order->status === 'draft'
            ? route('wpm.bongkar_muat.form', ['draft_id' => $order->id])
            : route('wpm.bongkar_muat.show', $order->id);

        $message = $order->status === 'draft'
            ? 'Form Bongkar Muat WPM Anda belum disubmit, tolong segera disubmit.'
            : 'Ada form Bongkar Muat WPM yang menunggu approval Anda.';

        NotificationsModel::create([
            'user_id' => $order->checker_id,
            'title' => 'Follow Up Bongkar Muat WPM',
            'message' => $message,
            'url' => $url,
            'is_read' => 0,
            'notifiable_type' => WpmBongkarMuat::class,
            'notifiable_id' => $order->id,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Notifikasi follow up berhasil dikirim ke checker.'
        ]);
    }
}
