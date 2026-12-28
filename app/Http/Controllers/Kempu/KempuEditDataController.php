<?php

namespace App\Http\Controllers\Kempu;

use App\Http\Controllers\Controller;
use App\Models\Kempu\KempuCycleFillingModel;
use App\Models\Kempu\MasterKempuModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KempuEditDataController extends Controller
{
    /**
     * Daftar pilihan lokasi standar Kempu.
     */
    private function getLocationOptions(): array
    {
        return [
            MasterKempuModel::LOC_WPM        => 'WPM (Packaging Material)',
            MasterKempuModel::LOC_QC_PM      => 'QC Packaging Material',
            MasterKempuModel::LOC_PRODUKSI   => 'Produksi',
            MasterKempuModel::LOC_QC_PROSES  => 'QC Proses',
            MasterKempuModel::LOC_WFG        => 'WFG (Finished Goods)',
            MasterKempuModel::LOC_PAS        => 'Warehouse PT PAS',
            MasterKempuModel::LOC_ENG        => 'Engineering Workshop',
            MasterKempuModel::LOC_IN_TRANSIT => 'In Transit',
            MasterKempuModel::LOC_SCRAP      => 'Scrap / Afkir',
        ];
    }

    /**
     * Daftar pilihan status standar Kempu dari katalog Force Step + status tambahan.
     */
    private function getStatusOptions(): array
    {
        $steps = KempuForceStepController::getFlowSteps();
        $options = [];

        foreach ($steps as $code => $step) {
            if ($code === 'KEEP_CURRENT') {
                continue;
            }
            $options[$code] = ($step['group'] ? "[{$step['group']}] " : '') . ($step['label'] ?? $code);
        }

        if (!isset($options[MasterKempuModel::STATUS_REGISTERED])) {
            $options[MasterKempuModel::STATUS_REGISTERED] = '[WPM] Registered (Terdaftar)';
        }
        if (!isset($options[MasterKempuModel::STATUS_PROD_FILLING_DRAFT])) {
            $options[MasterKempuModel::STATUS_PROD_FILLING_DRAFT] = '[Produksi (PRD)] Draft Filling (Foto Belum Lengkap)';
        }

        return $options;
    }

    /**
     * Ambil data lengkap Kempu (Master, Main, dan semua Cycle Fillings) untuk modal Edit Data.
     */
    public function show(Request $request, string $id)
    {
        $cleanId = trim($id);

        $kempu = MasterKempuModel::with([
            'main',
            'cycleFillings' => function ($q) {
                $q->orderByDesc('reused_count')->orderByDesc('id');
            },
        ])
            ->where('id', $cleanId)
            ->orWhere('id_kempu', $cleanId)
            ->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu '{$cleanId}' tidak ditemukan.",
            ], 404);
        }

        $main = $kempu->main;

        $cycles = $kempu->cycleFillings->map(function (KempuCycleFillingModel $c) {
            return [
                'id'           => $c->id,
                'reused_count' => (int) ($c->reused_count ?? 0),
                'no_po'        => (string) ($c->no_po ?? ''),
                'has_barcode'  => (bool) ($c->has_barcode ?? true),
                'has_rfid'     => (bool) ($c->has_rfid ?? true),
                'has_nti'      => (bool) ($c->has_nti ?? true),
                'is_draft'     => (bool) ($c->is_draft ?? false),
                'filled_at'    => $c->filled_at ? Carbon::parse($c->filled_at)->format('Y-m-d\TH:i') : '',
            ];
        })->values();

        return response()->json([
            'status' => true,
            'master' => [
                'id'         => $kempu->id,
                'id_kempu'   => $kempu->id_kempu,
                'rfid'       => (string) ($kempu->rfid ?? ''),
                'no_spb'     => (string) ($kempu->no_spb ?? ''),
                'gr_date'    => $kempu->gr_date ? Carbon::parse($kempu->gr_date)->format('Y-m-d') : '',
                'keterangan' => (string) ($kempu->keterangan ?? ''),
                'status'     => (string) ($kempu->status ?? 'aktif'),
            ],
            'main' => [
                'current_location' => $main?->current_location ?? MasterKempuModel::LOC_WPM,
                'current_status'   => $main?->current_status ?? MasterKempuModel::STATUS_QC_PM_PENDING,
                'reused_count'     => (int) ($main?->reused_count ?? 0),
                'max_reused'       => (int) ($main?->max_reused ?? 21),
                'condition'        => $main?->condition ?? 'OK',
                'no_po'            => (string) ($main?->no_po ?? ''),
                'has_barcode'      => (bool) ($main?->has_barcode ?? true),
                'has_rfid'         => (bool) ($main?->has_rfid ?? true),
                'has_nti'          => (bool) ($main?->has_nti ?? true),
            ],
            'cycles'  => $cycles,
            'options' => [
                'locations'       => $this->getLocationOptions(),
                'statuses'        => $this->getStatusOptions(),
                'conditions'      => ['OK' => 'OK', 'NOT_OK' => 'NOT OK'],
                'master_statuses' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'],
            ],
        ]);
    }

    /**
     * Simpan perubahan data Kempu dan catat diff before -> after ke kempu_tracking_history (append-only).
     */
    public function update(Request $request, string $id)
    {
        $cleanId = trim($id);

        $kempu = MasterKempuModel::with('main')
            ->where('id', $cleanId)
            ->orWhere('id_kempu', $cleanId)
            ->first();

        if (!$kempu) {
            return response()->json([
                'status'  => false,
                'message' => "Kempu '{$cleanId}' tidak ditemukan.",
            ], 404);
        }

        // Normalisasi RFID kosong menjadi null sebelum validasi unique
        $masterInput = $request->input('master', []);
        if (is_array($masterInput)) {
            $rfidTrim = trim((string) ($masterInput['rfid'] ?? ''));
            $masterInput['rfid'] = $rfidTrim === '' ? null : $rfidTrim;
            $request->merge(['master' => $masterInput]);
        }

        $validated = $request->validate([
            'reason'                => 'required|string|min:3|max:500',
            'master'                => 'required|array',
            'master.rfid'           => ['nullable', 'string', 'max:100', Rule::unique('kempu_master', 'rfid')->ignore($kempu->id)],
            'master.no_spb'         => 'nullable|string|max:100',
            'master.gr_date'        => 'nullable|date',
            'master.keterangan'     => 'nullable|string|max:500',
            'master.status'         => 'required|in:aktif,nonaktif',

            'main'                  => 'required|array',
            'main.current_location' => 'required|string|max:50',
            'main.current_status'   => 'required|string|max:50',
            'main.reused_count'     => 'required|integer|min:0|max:50',
            'main.max_reused'       => 'required|integer|min:1|max:100',
            'main.condition'        => 'required|in:OK,NOT_OK',
            'main.no_po'            => 'nullable|string|max:100',
            'main.has_barcode'      => 'boolean',
            'main.has_rfid'         => 'boolean',
            'main.has_nti'          => 'boolean',

            'cycle'                 => 'nullable|array',
            'cycle.enabled'         => 'boolean',
            'cycle.reused_count'    => 'nullable|required_if:cycle.enabled,1,true|integer|min:0|max:50',
            'cycle.no_po'           => 'nullable|string|max:100',
            'cycle.has_barcode'     => 'boolean',
            'cycle.has_rfid'        => 'boolean',
            'cycle.has_nti'         => 'boolean',
            'cycle.is_draft'        => 'boolean',
            'cycle.filled_at'       => 'nullable|date',
            'cycle.sync_to_main'    => 'boolean',
            'operator_name'         => 'nullable|string|max:150',
            'operator_email'        => 'nullable|string|max:150',
            'source_portal'         => 'nullable|string|max:50',
        ], [
            'reason.required'            => 'Alasan perubahan data wajib diisi.',
            'reason.min'                 => 'Alasan perubahan minimal 3 karakter.',
            'master.rfid.unique'         => 'RFID tersebut sudah digunakan oleh Kempu lain.',
            'cycle.reused_count.required_if' => 'Nomor siklus reused wajib diisi saat edit siklus diaktifkan.',
        ]);

        $user = Auth::user();
        $userId = $user?->id;
        $extOperatorName = trim((string) ($validated['operator_name'] ?? ''));
        $extOperatorEmail = trim((string) ($validated['operator_email'] ?? '')) ?: null;
        $sourcePortal = trim((string) ($validated['source_portal'] ?? '')) ?: null;

        if ($user) {
            $userName = $user->nama_lengkap ?? $user->username ?? $user->name ?? 'User';
        } elseif ($extOperatorName !== '') {
            $userName = $sourcePortal ? "{$extOperatorName} ({$sourcePortal})" : $extOperatorName;
        } else {
            $userName = $extOperatorEmail ?? 'System';
        }

        $reason = trim((string) $validated['reason']);

        $main = $kempu->main;
        $changes = [];

        $normStr = static fn($v): string => trim((string) ($v ?? ''));
        $dispStr = static fn(string $v): string => $v === '' ? '-' : $v;
        $dispBool = static fn(bool $v): string => $v ? 'Ya' : 'Tidak';

        // ---------------------------------------------------------------------
        // 1. Diff Master (kempu_master)
        // ---------------------------------------------------------------------
        $mIn = $validated['master'];
        $newMaster = [
            'rfid'       => $mIn['rfid'] ?? null,
            'no_spb'     => $normStr($mIn['no_spb'] ?? '') ?: null,
            'gr_date'    => !empty($mIn['gr_date']) ? Carbon::parse($mIn['gr_date'])->format('Y-m-d') : null,
            'keterangan' => $normStr($mIn['keterangan'] ?? '') ?: null,
            'status'     => $mIn['status'],
        ];

        $oldMaster = [
            'rfid'       => $normStr($kempu->rfid) ?: null,
            'no_spb'     => $normStr($kempu->no_spb) ?: null,
            'gr_date'    => $kempu->gr_date ? Carbon::parse($kempu->gr_date)->format('Y-m-d') : null,
            'keterangan' => $normStr($kempu->keterangan) ?: null,
            'status'     => (string) ($kempu->status ?? 'aktif'),
        ];

        $masterLabels = [
            'rfid'       => 'RFID',
            'no_spb'     => 'No. SPB',
            'gr_date'    => 'Tanggal GR',
            'keterangan' => 'Keterangan',
            'status'     => 'Status Master',
        ];

        $masterDirty = false;
        foreach ($masterLabels as $field => $label) {
            $oldVal = $oldMaster[$field];
            $newVal = $newMaster[$field];
            if ((string) ($oldVal ?? '') !== (string) ($newVal ?? '')) {
                $masterDirty = true;
                $changes[] = [
                    'section' => 'Master',
                    'field'   => $field,
                    'label'   => $label,
                    'old'     => $dispStr((string) ($oldVal ?? '')),
                    'new'     => $dispStr((string) ($newVal ?? '')),
                ];
            }
        }

        // ---------------------------------------------------------------------
        // 2. Diff Cycle Filling (kempu_cycle_fillings) - opsional
        // ---------------------------------------------------------------------
        $cIn = $validated['cycle'] ?? [];
        $cycleEnabled = filter_var($cIn['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $cycleReused = $cycleEnabled ? (int) $cIn['reused_count'] : null;
        $existingCycle = null;
        $cyclePayload = [];
        $cycleDirty = false;

        if ($cycleEnabled) {
            $existingCycle = KempuCycleFillingModel::where('kempu_master_id', $kempu->id)
                ->where('reused_count', $cycleReused)
                ->first();

            $newCycle = [
                'no_po'       => $normStr($cIn['no_po'] ?? '') ?: null,
                'has_barcode' => filter_var($cIn['has_barcode'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'has_rfid'    => filter_var($cIn['has_rfid'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'has_nti'     => filter_var($cIn['has_nti'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'is_draft'    => filter_var($cIn['is_draft'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'filled_at'   => !empty($cIn['filled_at']) ? Carbon::parse($cIn['filled_at'])->format('Y-m-d H:i') : null,
            ];

            if (!$existingCycle) {
                $cycleDirty = true;
                $sectionName = "Siklus #{$cycleReused}x (Baru)";
                $changes[] = [
                    'section' => $sectionName,
                    'field'   => 'no_po',
                    'label'   => "No. PO Siklus #{$cycleReused}x",
                    'old'     => '-',
                    'new'     => $dispStr((string) ($newCycle['no_po'] ?? '')),
                ];
            } else {
                $sectionName = "Siklus #{$cycleReused}x";
                $oldCycle = [
                    'no_po'       => $normStr($existingCycle->no_po) ?: null,
                    'has_barcode' => (bool) ($existingCycle->has_barcode ?? true),
                    'has_rfid'    => (bool) ($existingCycle->has_rfid ?? true),
                    'has_nti'     => (bool) ($existingCycle->has_nti ?? true),
                    'is_draft'    => (bool) ($existingCycle->is_draft ?? false),
                    'filled_at'   => $existingCycle->filled_at ? Carbon::parse($existingCycle->filled_at)->format('Y-m-d H:i') : null,
                ];

                $cycleLabels = [
                    'no_po'       => "No. PO (#{$cycleReused}x)",
                    'filled_at'   => "Tgl Filling (#{$cycleReused}x)",
                    'has_barcode' => "Barcode (#{$cycleReused}x)",
                    'has_rfid'    => "RFID (#{$cycleReused}x)",
                    'has_nti'     => "NTI (#{$cycleReused}x)",
                    'is_draft'    => "Status Draft (#{$cycleReused}x)",
                ];

                foreach ($cycleLabels as $field => $label) {
                    $o = $oldCycle[$field];
                    $n = $newCycle[$field];
                    if (is_bool($n)) {
                        if ($o !== $n) {
                            $cycleDirty = true;
                            $changes[] = [
                                'section' => $sectionName,
                                'field'   => $field,
                                'label'   => $label,
                                'old'     => $dispBool($o),
                                'new'     => $dispBool($n),
                            ];
                        }
                    } elseif ((string) ($o ?? '') !== (string) ($n ?? '')) {
                        $cycleDirty = true;
                        $changes[] = [
                            'section' => $sectionName,
                            'field'   => $field,
                            'label'   => $label,
                            'old'     => $dispStr((string) ($o ?? '')),
                            'new'     => $dispStr((string) ($n ?? '')),
                        ];
                    }
                }
            }

            $cyclePayload = [
                'id_kempu'    => $kempu->id_kempu,
                'no_po'       => $newCycle['no_po'],
                'has_barcode' => $newCycle['has_barcode'],
                'has_rfid'    => $newCycle['has_rfid'],
                'has_nti'     => $newCycle['has_nti'],
                'is_draft'    => $newCycle['is_draft'],
                'filled_at'   => $newCycle['filled_at'] ? Carbon::parse($newCycle['filled_at']) : null,
                'created_by'  => $existingCycle?->created_by ?? $userId,
            ];
        }

        // ---------------------------------------------------------------------
        // 3. Diff Status Terkini (kempu_main) + optional sync dari Siklus
        // ---------------------------------------------------------------------
        $mnIn = $validated['main'];
        $oldMain = [
            'current_location' => (string) ($main?->current_location ?? MasterKempuModel::LOC_WPM),
            'current_status'   => (string) ($main?->current_status ?? MasterKempuModel::STATUS_QC_PM_PENDING),
            'reused_count'     => (int) ($main?->reused_count ?? 0),
            'max_reused'       => (int) ($main?->max_reused ?? 21),
            'condition'        => (string) ($main?->condition ?? 'OK'),
            'no_po'            => $normStr($main?->no_po) ?: null,
            'has_barcode'      => (bool) ($main?->has_barcode ?? true),
            'has_rfid'         => (bool) ($main?->has_rfid ?? true),
            'has_nti'          => (bool) ($main?->has_nti ?? true),
        ];

        $newMain = [
            'current_location' => trim((string) $mnIn['current_location']),
            'current_status'   => trim((string) $mnIn['current_status']),
            'reused_count'     => (int) $mnIn['reused_count'],
            'max_reused'       => (int) $mnIn['max_reused'],
            'condition'        => $mnIn['condition'],
            'no_po'            => $normStr($mnIn['no_po'] ?? '') ?: null,
            'has_barcode'      => filter_var($mnIn['has_barcode'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'has_rfid'         => filter_var($mnIn['has_rfid'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'has_nti'          => filter_var($mnIn['has_nti'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ];

        // Sinkronisasi dari tab Siklus ke kempu_main jika diminta atau jika siklus aktif & main.no_po tidak diubah manual
        if ($cycleEnabled) {
            $syncRequested = filter_var($cIn['sync_to_main'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $isActiveCycle = ($cycleReused === $newMain['reused_count']);
            $mainPoUnchanged = ((string) ($oldMain['no_po'] ?? '') === (string) ($newMain['no_po'] ?? ''));

            if ($syncRequested || ($isActiveCycle && $mainPoUnchanged)) {
                $newMain['no_po'] = $cyclePayload['no_po'];
                $newMain['has_barcode'] = $cyclePayload['has_barcode'];
                $newMain['has_rfid'] = $cyclePayload['has_rfid'];
                $newMain['has_nti'] = $cyclePayload['has_nti'];
            }
        }

        $mainLabels = [
            'current_location' => 'Lokasi Terkini',
            'current_status'   => 'Status Terkini',
            'reused_count'     => 'Reused Count',
            'max_reused'       => 'Max Reused',
            'condition'        => 'Kondisi Fisik',
            'no_po'            => 'No. PO Aktif',
            'has_barcode'      => 'Barcode Aktif',
            'has_rfid'         => 'RFID Aktif',
            'has_nti'          => 'NTI Aktif',
        ];

        $mainDirty = !$main;
        foreach ($mainLabels as $field => $label) {
            $o = $oldMain[$field];
            $n = $newMain[$field];
            if (is_bool($n)) {
                if ($o !== $n) {
                    $mainDirty = true;
                    $changes[] = [
                        'section' => 'Status Terkini',
                        'field'   => $field,
                        'label'   => $label,
                        'old'     => $dispBool($o),
                        'new'     => $dispBool($n),
                    ];
                }
            } elseif (is_int($n)) {
                if ((int) $o !== $n) {
                    $mainDirty = true;
                    $changes[] = [
                        'section' => 'Status Terkini',
                        'field'   => $field,
                        'label'   => $label,
                        'old'     => (string) $o,
                        'new'     => (string) $n,
                    ];
                }
            } elseif ((string) ($o ?? '') !== (string) ($n ?? '')) {
                $mainDirty = true;
                $changes[] = [
                    'section' => 'Status Terkini',
                    'field'   => $field,
                    'label'   => $label,
                    'old'     => $dispStr((string) ($o ?? '')),
                    'new'     => $dispStr((string) ($n ?? '')),
                ];
            }
        }

        if (empty($changes)) {
            return response()->json([
                'status'  => false,
                'message' => 'Tidak ada perubahan data yang terdeteksi.',
            ], 422);
        }

        DB::transaction(function () use (
            $kempu,
            $main,
            $masterDirty,
            $newMaster,
            $mainDirty,
            $oldMain,
            $newMain,
            $cycleEnabled,
            $cycleDirty,
            $cycleReused,
            $cyclePayload,
            $changes,
            $reason,
            $userId,
            $userName,
            $extOperatorEmail,
            $sourcePortal
        ) {
            if ($masterDirty) {
                $kempu->update(array_merge($newMaster, [
                    'updated_by' => $userId,
                ]));
            }

            if ($mainDirty) {
                if (!$main) {
                    $kempu->main()->create(array_merge([
                        'id_kempu'        => $kempu->id_kempu,
                        'last_scanned_at' => now(),
                        'last_action'     => 'Edit Data Manual',
                    ], $newMain));
                } else {
                    $main->update($newMain);
                }
            }

            if ($cycleEnabled && $cycleDirty) {
                KempuCycleFillingModel::updateOrCreate(
                    [
                        'kempu_master_id' => $kempu->id,
                        'reused_count'    => $cycleReused,
                    ],
                    $cyclePayload
                );
            }

            // Refresh relasi main agar recordTracking mencatat reused_count terbaru
            $kempu->load('main');

            $shortLabels = collect($changes)->pluck('label')->unique()->take(3)->implode(', ');
            if (collect($changes)->pluck('label')->unique()->count() > 3) {
                $shortLabels .= ', dll';
            }
            $actionText = mb_substr('[EDIT DATA] ' . $shortLabels, 0, 50);

            $humanDiffs = collect($changes)->map(function ($c) {
                return "{$c['label']}: {$c['old']} → {$c['new']}";
            })->implode('; ');

            $effectiveNoPo = $cycleEnabled
                ? ($cyclePayload['no_po'] ?? $newMain['no_po'] ?? null)
                : ($newMain['no_po'] ?? null);

            $kempu->recordTracking(
                stage: 'DATA_EDIT',
                action: $actionText,
                actionResult: 'UPDATED',
                fromLocation: $oldMain['current_location'],
                toLocation: $newMain['current_location'],
                condition: $newMain['condition'],
                notes: "Edit Data ({$userName}) | Alasan: {$reason} | Perubahan: {$humanDiffs}",
                userId: $userId,
                metadata: [
                    'is_data_edit'  => true,
                    'reason'        => $reason,
                    'cycle_reused'  => $cycleEnabled ? $cycleReused : null,
                    'changes'       => $changes,
                    'no_po'          => $effectiveNoPo,
                    'operator_name'  => $userName,
                    'operator_email' => $extOperatorEmail,
                    'source_portal'  => $sourcePortal,
                ]
            );
        });

        return response()->json([
            'status'        => true,
            'message'       => 'Data Kempu berhasil diperbarui dan tercatat di riwayat audit.',
            'changes_count' => count($changes),
            'changes'       => $changes,
        ]);
    }
}
