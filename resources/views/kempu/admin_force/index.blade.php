@extends('layouts.app')

@section('title', '| Force Step Kempu (Admin Only)')

@section('styles')
    <style>
        .force-hero-card {
            border-left: 4px solid #f06548;
            background: linear-gradient(135deg, rgba(240, 101, 72, 0.08) 0%, rgba(64, 81, 137, 0.05) 100%);
        }

        .kempu-preview-box {
            border: 1px dashed rgba(64, 81, 137, 0.35);
            border-radius: 10px;
            background: rgba(64, 81, 137, 0.03);
        }

        .force-tab-nav .nav-link.active {
            background-color: #405189;
            color: #fff;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            {{-- Page Title --}}
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">
                            <i class="ri-shield-flash-line text-danger me-1 align-middle"></i>Force Step Kempu (All Flow)
                        </h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="javascript:void(0);">Kempu</a></li>
                                <li class="breadcrumb-item active">Force Step Admin</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Admin Notice Banner --}}
            <div class="row mb-3">
                <div class="col-12">
                    <div class="card force-hero-card shadow-sm border-0 mb-0">
                        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-danger text-white">ADMIN ONLY</span>
                                    <h5 class="mb-0 fw-bold">Panel Bypass / Force Step Seluruh Alur Kempu &amp; Koreksi Reused</h5>
                                </div>
                                <p class="text-muted mb-0 fs-13">
                                    Memaksa status &amp; lokasi kempu ke step manapun (<strong>WPM, QC PM, Produksi, QC Proses, WFG, PT PAS, Engineering Workshop, hingga Scrap</strong>) sekaligus koreksi <strong>Reused (0–21x)</strong>. Proses <strong>Filling Kempu tidak memerlukan upload foto</strong>.
                                </p>
                            </div>
                            <a href="{{ route('kempu.admin_force.template') }}" class="btn btn-soft-success fw-semibold">
                                <i class="ri-file-excel-2-line me-1 align-middle"></i>Download Template Excel
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Main Action Card (Tabs: Add Satu-Satu vs Upload Excel) --}}
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header border-bottom bg-transparent py-3">
                            <ul class="nav nav-pills force-tab-nav gap-2" id="forceModeTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold" id="tabSingleBtn" data-bs-toggle="pill"
                                        data-bs-target="#paneSingle" type="button" role="tab">
                                        <i class="ri-qr-scan-2-line me-1 align-middle"></i>Add Satu-Satu / Scan Manual
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold" id="tabUploadBtn" data-bs-toggle="pill"
                                        data-bs-target="#paneUpload" type="button" role="tab">
                                        <i class="ri-upload-cloud-2-line me-1 align-middle"></i>Upload Excel / CSV (Massal)
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body">
                            <div class="tab-content">
                                {{-- TAB 1: ADD SATU-SATU / SCAN MANUAL --}}
                                <div class="tab-pane fade show active" id="paneSingle" role="tabpanel">
                                    <div class="row g-3">
                                        {{-- Kiri: Lookup & Pengaturan Step --}}
                                        <div class="col-lg-5">
                                            <div class="p-3 border rounded-3 h-100">
                                                <h6 class="fw-bold mb-3">
                                                    <i class="ri-search-eye-line text-primary me-1"></i>1. Cari / Scan ID Kempu
                                                </h6>
                                                <div class="input-group mb-3">
                                                    <input type="text" class="form-control text-uppercase fw-semibold"
                                                        id="inputKempuCode" placeholder="Scan atau ketik ID Kempu / RFID..."
                                                        autocomplete="off">
                                                    <button class="btn btn-primary" type="button" id="btnLookupKempu">
                                                        <i class="ri-search-line me-1"></i>Cek Kempu
                                                    </button>
                                                </div>

                                                {{-- Preview Kempu Saat Ini --}}
                                                <div id="kempuPreviewEmpty" class="kempu-preview-box p-3 text-center text-muted small mb-3">
                                                    Masukkan ID Kempu atau RFID lalu tekan <strong>Enter</strong> / <strong>Cek Kempu</strong> untuk melihat status &amp; reused saat ini.
                                                </div>

                                                <div id="kempuPreviewCard" class="kempu-preview-box p-3 mb-3 d-none">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <span class="text-muted fs-11 text-uppercase fw-semibold d-block">ID Kempu</span>
                                                            <h5 class="mb-0 fw-bold text-primary" id="pvIdKempu">-</h5>
                                                            <small class="text-muted">RFID: <span id="pvRfid">-</span></small>
                                                        </div>
                                                        <div class="text-end">
                                                            <span class="badge bg-soft-info text-info fs-12" id="pvLocation">-</span>
                                                            <div class="mt-1" id="pvTrashedBadge"></div>
                                                        </div>
                                                    </div>
                                                    <div class="row g-2 fs-12 pt-2 border-top">
                                                        <div class="col-7">
                                                            <span class="text-muted d-block">Status Saat Ini:</span>
                                                            <span class="fw-semibold" id="pvStatus">-</span>
                                                        </div>
                                                        <div class="col-5 text-end">
                                                            <span class="text-muted d-block">Reused:</span>
                                                            <span class="badge bg-soft-primary text-primary fs-12" id="pvReused">0 / 21x</span>
                                                        </div>
                                                        <div class="col-6">
                                                            <span class="text-muted">Kondisi: </span>
                                                            <strong id="pvCondition">-</strong>
                                                        </div>
                                                        <div class="col-6 text-end">
                                                            <span class="text-muted">PO: </span>
                                                            <strong id="pvPo">-</strong>
                                                        </div>
                                                    </div>
                                                </div>

                                                <h6 class="fw-bold mb-2">
                                                    <i class="ri-settings-4-line text-danger me-1"></i>2. Target Step &amp; Koreksi Reused
                                                </h6>

                                                <div class="mb-2">
                                                    <label class="form-label small fw-semibold mb-1">Target Step / Status <span class="text-danger">*</span></label>
                                                    <select id="singleTargetStep" class="form-select form-select-sm">
                                                        @foreach ($groupedSteps as $groupName => $groupItems)
                                                            <optgroup label="{{ $groupName }}">
                                                                @foreach ($groupItems as $code => $step)
                                                                    <option value="{{ $code }}">[{{ $code }}] {{ $step['label'] }}</option>
                                                                @endforeach
                                                            </optgroup>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="row g-2 mb-2">
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold mb-1">Koreksi Reused</label>
                                                        <select id="singleReusedMode" class="form-select form-select-sm">
                                                            <option value="keep">Tetap (Tidak Diubah)</option>
                                                            <option value="set">Set Nilai Tertentu (0–21)</option>
                                                            <option value="inc">Tambah (+N)</option>
                                                            <option value="dec">Kurangi (-N)</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold mb-1" id="singleReusedValLabel">Nilai Reused</label>
                                                        <input type="number" id="singleReusedVal" class="form-control form-control-sm"
                                                            min="0" max="21" value="0" disabled>
                                                    </div>
                                                </div>

                                                <div class="row g-2 mb-3">
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold mb-1">No. PO (Opsional)</label>
                                                        <input type="text" id="singleNoPo" class="form-control form-control-sm"
                                                            placeholder="Kosongkan jika tetap...">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold mb-1">Catatan (Opsional)</label>
                                                        <input type="text" id="singleNotes" class="form-control form-control-sm"
                                                            placeholder="Alasan koreksi / force...">
                                                    </div>
                                                </div>

                                                <div class="d-flex flex-wrap gap-2">
                                                    <button type="button" id="btnAddToQueue" class="btn btn-soft-primary fw-semibold flex-grow-1" disabled>
                                                        <i class="ri-add-circle-line me-1"></i>Tambah ke Daftar
                                                    </button>
                                                    <button type="button" id="btnExecuteSingleNow" class="btn btn-danger fw-semibold flex-grow-1" disabled>
                                                        <i class="ri-flashlight-line me-1"></i>Eksekusi Langsung (1)
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Kanan: Daftar Antrian Add Satu-Satu --}}
                                        <div class="col-lg-7">
                                            <div class="p-3 border rounded-3 h-100 d-flex flex-column">
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                                    <div>
                                                        <h6 class="fw-bold mb-0">
                                                            <i class="ri-list-check-2 text-info me-1"></i>Daftar Kempu Siap Eksekusi
                                                            <span class="badge bg-primary ms-1" id="queueCountBadge">0</span>
                                                        </h6>
                                                        <small class="text-muted">Tambahkan satu per satu dari panel kiri lalu eksekusi sekaligus.</small>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-1">
                                                        <button type="button" id="btnApplyFormToAll" class="btn btn-sm btn-soft-info" title="Samakan target step & koreksi reused di seluruh baris sesuai form kiri" disabled>
                                                            <i class="ri-equalizer-line me-1"></i>Samakan Semua Baris
                                                        </button>
                                                        <button type="button" id="btnClearQueue" class="btn btn-sm btn-soft-secondary" disabled>
                                                            <i class="ri-delete-bin-line me-1"></i>Kosongkan
                                                        </button>
                                                    </div>
                                                </div>

                                                <div class="table-responsive flex-grow-1">
                                                    <table class="table table-sm table-hover align-middle mb-0">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th class="text-center" style="width:40px">No</th>
                                                                <th>ID Kempu</th>
                                                                <th>Status &amp; Lokasi Asal</th>
                                                                <th>Target Step</th>
                                                                <th class="text-center">Reused</th>
                                                                <th class="text-center" style="width:50px">Hapus</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="stagingTableBody">
                                                            <tr>
                                                                <td colspan="6" class="text-center py-5 text-muted">
                                                                    Belum ada kempu di daftar. Scan / cek ID Kempu di sebelah kiri lalu klik <strong>Tambah ke Daftar</strong>.
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <div class="pt-3 mt-3 border-top d-flex justify-content-end">
                                                    <button type="button" id="btnExecuteAllQueue" class="btn btn-danger fw-semibold px-4" disabled>
                                                        <i class="ri-shield-flash-line me-1"></i>Eksekusi Semua (<span id="btnExecuteCount">0</span> Kempu)
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- TAB 2: UPLOAD EXCEL / CSV --}}
                                <div class="tab-pane fade" id="paneUpload" role="tabpanel">
                                    <form id="formUploadForceStep" enctype="multipart/form-data">
                                        @csrf
                                        <div class="row g-3">
                                            <div class="col-lg-6">
                                                <div class="p-3 border rounded-3 h-100">
                                                    <h6 class="fw-bold mb-2">
                                                        <i class="ri-file-excel-2-line text-success me-1"></i>Upload File Excel / CSV
                                                    </h6>
                                                    <p class="text-muted small mb-3">
                                                        Format kolom Excel: <code>ID Kempu</code>, <code>Target Step / Status</code> (opsional jika diisi di default kanan), <code>Koreksi Reused (0-21)</code> (opsional), <code>No. PO</code> (opsional), <code>Catatan</code> (opsional). Daftar kode step valid ada di sheet kedua file template.
                                                    </p>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Pilih File (.xlsx / .xls / .csv) <span class="text-danger">*</span></label>
                                                        <input type="file" name="file" id="uploadForceFile" class="form-control"
                                                            accept=".xlsx,.xls,.csv" required>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <a href="{{ route('kempu.admin_force.template') }}" class="btn btn-soft-success">
                                                            <i class="ri-download-2-line me-1"></i>Download Template
                                                        </a>
                                                        <button type="submit" id="btnSubmitUpload" class="btn btn-danger fw-semibold">
                                                            <i class="ri-upload-cloud-2-line me-1"></i>Upload &amp; Eksekusi Force Step
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-lg-6">
                                                <div class="p-3 border rounded-3 h-100">
                                                    <h6 class="fw-bold mb-2">
                                                        <i class="ri-sliders-line text-primary me-1"></i>Pengaturan Default (Opsional)
                                                    </h6>
                                                    <p class="text-muted small mb-3">
                                                        Digunakan otomatis jika kolom Target Step / Reused / Catatan pada baris Excel dikosongkan.
                                                    </p>
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-semibold mb-1">Default Target Step</label>
                                                        <select name="default_target_step" id="uploadDefaultStep" class="form-select form-select-sm">
                                                            <option value="">-- Wajib diisi di kolom Excel --</option>
                                                            @foreach ($groupedSteps as $groupName => $groupItems)
                                                                <optgroup label="{{ $groupName }}">
                                                                    @foreach ($groupItems as $code => $step)
                                                                        <option value="{{ $code }}">[{{ $code }}] {{ $step['label'] }}</option>
                                                                    @endforeach
                                                                </optgroup>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold mb-1">Default Koreksi Reused</label>
                                                            <select name="default_reused_mode" id="uploadDefaultReusedMode" class="form-select form-select-sm">
                                                                <option value="keep">Tetap (Sesuai DB / Kolom Excel)</option>
                                                                <option value="set">Set Nilai Tertentu (0–21)</option>
                                                                <option value="inc">Tambah (+N)</option>
                                                                <option value="dec">Kurangi (-N)</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label small fw-semibold mb-1">Nilai Reused Default</label>
                                                            <input type="number" name="default_reused_value" id="uploadDefaultReusedVal"
                                                                class="form-control form-control-sm" min="0" max="21" value="0" disabled>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <label class="form-label small fw-semibold mb-1">Default Catatan</label>
                                                        <input type="text" name="default_notes" class="form-control form-control-sm"
                                                            placeholder="Opsional, berlaku jika kolom Catatan di Excel kosong...">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </form>

                                    <div id="uploadResultBox" class="mt-3 d-none"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Riwayat Eksekusi Force Step Admin --}}
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header border-bottom bg-transparent py-3 d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0 fw-bold">
                                <i class="ri-history-line text-primary me-1 align-middle"></i>Riwayat Force Step Admin Terbaru
                            </h5>
                            <button type="button" id="btnRefreshForceLogs" class="btn btn-sm btn-soft-primary">
                                <i class="ri-refresh-line me-1"></i>Refresh Log
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Waktu</th>
                                            <th>ID Kempu</th>
                                            <th>Aksi / Target Step</th>
                                            <th class="text-center">Rute Lokasi</th>
                                            <th class="text-center">Reused</th>
                                            <th>PO</th>
                                            <th>Admin</th>
                                            <th class="pe-3">Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody id="forceLogsTableBody">
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">Memuat riwayat...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const URLS = {
                lookup: "{{ route('kempu.admin_force.lookup') }}",
                execute: "{{ route('kempu.admin_force.execute') }}",
                upload: "{{ route('kempu.admin_force.upload') }}",
                logs: "{{ route('kempu.admin_force.logs') }}",
            };
            const CSRF = "{{ csrf_token() }}";
            const FLOW_STEPS = @json($steps);

            let currentPreview = null;
            let stagedQueue = [];

            const formatStatus = (st) => {
                if (!st) return '-';
                return typeof window.normalizeKempuStatus === 'function' ? window.normalizeKempuStatus(st) : st;
            };

            function computePreviewReused(currentReused, mode, val, maxReused) {
                const maxVal = maxReused || 21;
                const v = parseInt(val, 10) || 0;
                let next = currentReused;
                if (mode === 'set') next = v;
                else if (mode === 'inc') next = currentReused + Math.max(0, v);
                else if (mode === 'dec') next = currentReused - Math.max(0, v);
                return Math.max(0, Math.min(maxVal, next));
            }

            // Reused mode toggle handlers
            function syncReusedInput($modeSelect, $valInput, $label) {
                const mode = $modeSelect.val();
                if (mode === 'keep') {
                    $valInput.prop('disabled', true).val(0);
                    if ($label) $label.text('Nilai Reused');
                } else if (mode === 'set') {
                    $valInput.prop('disabled', false);
                    if ($label) $label.text('Set Nilai (0–21)');
                } else {
                    $valInput.prop('disabled', false);
                    if ($valInput.val() === '' || parseInt($valInput.val(), 10) === 0) {
                        $valInput.val(1);
                    }
                    if ($label) $label.text(mode === 'inc' ? 'Tambah (+N)' : 'Kurangi (-N)');
                }
            }

            $('#singleReusedMode').on('change', function() {
                syncReusedInput($(this), $('#singleReusedVal'), $('#singleReusedValLabel'));
            });

            $('#uploadDefaultReusedMode').on('change', function() {
                syncReusedInput($(this), $('#uploadDefaultReusedVal'));
            });

            // Lookup Kempu
            function lookupKempu() {
                const code = $('#inputKempuCode').val().trim();
                if (!code) {
                    $('#inputKempuCode').focus();
                    return;
                }

                $('#btnLookupKempu').prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i>');

                $.ajax({
                    url: URLS.lookup,
                    method: 'POST',
                    data: { _token: CSRF, code: code },
                    success: function(res) {
                        const d = res.data;
                        currentPreview = d;

                        $('#kempuPreviewEmpty').addClass('d-none');
                        $('#kempuPreviewCard').removeClass('d-none');
                        $('#pvIdKempu').text(d.id_kempu);
                        $('#pvRfid').text(d.rfid || '-');
                        $('#pvLocation').text(d.current_location || '-');
                        $('#pvStatus').text(d.status_label || formatStatus(d.current_status));
                        $('#pvReused').text(`${d.reused_count} / ${d.max_reused || 21}x`);
                        $('#pvCondition').text(d.condition || 'OK');
                        $('#pvPo').text(d.no_po || '-');
                        $('#pvTrashedBadge').html(d.is_trashed
                            ? '<span class="badge bg-danger">Nonaktif / Terhapus (Akan Dipulihkan)</span>'
                            : '');

                        if ($('#singleReusedMode').val() === 'set') {
                            $('#singleReusedVal').val(d.reused_count);
                        }

                        $('#btnAddToQueue, #btnExecuteSingleNow').prop('disabled', false);
                    },
                    error: function(xhr) {
                        currentPreview = null;
                        $('#kempuPreviewCard').addClass('d-none');
                        $('#kempuPreviewEmpty').removeClass('d-none');
                        $('#btnAddToQueue, #btnExecuteSingleNow').prop('disabled', true);

                        Swal.fire({
                            icon: 'error',
                            title: 'Kempu Tidak Ditemukan',
                            text: xhr.responseJSON?.message || 'ID Kempu / RFID tidak terdaftar di sistem.',
                        });
                    },
                    complete: function() {
                        $('#btnLookupKempu').prop('disabled', false).html('<i class="ri-search-line me-1"></i>Cek Kempu');
                    }
                });
            }

            $('#btnLookupKempu').on('click', lookupKempu);
            $('#inputKempuCode').on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    lookupKempu();
                }
            });

            function buildSinglePayload() {
                if (!currentPreview) return null;
                const targetStep = $('#singleTargetStep').val();
                const reusedMode = $('#singleReusedMode').val();
                const reusedValue = reusedMode === 'keep' ? null : (parseInt($('#singleReusedVal').val(), 10) || 0);
                return {
                    id_kempu: currentPreview.id_kempu,
                    old_status: currentPreview.current_status,
                    old_status_label: currentPreview.status_label || formatStatus(currentPreview.current_status),
                    old_location: currentPreview.current_location,
                    old_reused: currentPreview.reused_count,
                    max_reused: currentPreview.max_reused || 21,
                    target_step: targetStep,
                    reused_mode: reusedMode,
                    reused_value: reusedValue,
                    no_po: $('#singleNoPo').val().trim(),
                    notes: $('#singleNotes').val().trim(),
                };
            }

            function renderStagingTable() {
                const count = stagedQueue.length;
                $('#queueCountBadge, #btnExecuteCount').text(count);
                $('#btnApplyFormToAll, #btnClearQueue, #btnExecuteAllQueue').prop('disabled', count === 0);

                if (count === 0) {
                    $('#stagingTableBody').html(
                        '<tr><td colspan="6" class="text-center py-5 text-muted">Belum ada kempu di daftar. Scan / cek ID Kempu di sebelah kiri lalu klik <strong>Tambah ke Daftar</strong>.</td></tr>'
                    );
                    return;
                }

                let html = '';
                stagedQueue.forEach((item, idx) => {
                    const stepInfo = FLOW_STEPS[item.target_step] || {};
                    const nextReused = computePreviewReused(item.old_reused, item.reused_mode, item.reused_value, item.max_reused);
                    const reusedChanged = nextReused !== item.old_reused;
                    html += `<tr>
                        <td class="text-center text-muted">${idx + 1}</td>
                        <td>
                            <strong class="text-primary">${item.id_kempu}</strong>
                            ${item.no_po ? `<div class="fs-11 text-muted">PO: ${item.no_po}</div>` : ''}
                        </td>
                        <td>
                            <div class="fs-12 fw-semibold">${item.old_status_label}</div>
                            <span class="badge bg-soft-secondary text-secondary fs-11">${item.old_location}</span>
                        </td>
                        <td>
                            <div class="fs-12 fw-semibold text-danger">${stepInfo.code || item.target_step}</div>
                            <small class="text-muted">${stepInfo.location || 'Tetap'}</small>
                        </td>
                        <td class="text-center">
                            <span class="badge ${reusedChanged ? 'bg-warning text-dark' : 'bg-soft-info text-info'}">
                                ${item.old_reused}x &rarr; ${nextReused}x
                            </span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-soft-danger btn-remove-staged" data-index="${idx}">
                                <i class="ri-close-line"></i>
                            </button>
                        </td>
                    </tr>`;
                });
                $('#stagingTableBody').html(html);
            }

            $('#btnAddToQueue').on('click', function() {
                const item = buildSinglePayload();
                if (!item) return;

                const existingIdx = stagedQueue.findIndex(x => x.id_kempu === item.id_kempu);
                if (existingIdx >= 0) {
                    stagedQueue[existingIdx] = item;
                } else {
                    stagedQueue.push(item);
                }

                renderStagingTable();
                $('#inputKempuCode').val('').focus();
            });

            $(document).on('click', '.btn-remove-staged', function() {
                const idx = parseInt($(this).data('index'), 10);
                if (!isNaN(idx)) {
                    stagedQueue.splice(idx, 1);
                    renderStagingTable();
                }
            });

            $('#btnClearQueue').on('click', function() {
                stagedQueue = [];
                renderStagingTable();
            });

            $('#btnApplyFormToAll').on('click', function() {
                if (stagedQueue.length === 0) return;
                const targetStep = $('#singleTargetStep').val();
                const reusedMode = $('#singleReusedMode').val();
                const reusedValue = reusedMode === 'keep' ? null : (parseInt($('#singleReusedVal').val(), 10) || 0);
                const noPo = $('#singleNoPo').val().trim();
                const notes = $('#singleNotes').val().trim();

                stagedQueue = stagedQueue.map(item => ({
                    ...item,
                    target_step: targetStep,
                    reused_mode: reusedMode,
                    reused_value: reusedValue,
                    no_po: noPo !== '' ? noPo : item.no_po,
                    notes: notes !== '' ? notes : item.notes,
                }));
                renderStagingTable();
            });

            function runForceExecute(items, clearQueueOnSuccess, $btn, origBtnHtml) {
                $btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin me-1"></i>Memproses...');

                $.ajax({
                    url: URLS.execute,
                    method: 'POST',
                    contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    data: JSON.stringify({
                        items: items.map(it => ({
                            id_kempu: it.id_kempu,
                            target_step: it.target_step,
                            reused_mode: it.reused_mode,
                            reused_value: it.reused_value,
                            no_po: it.no_po,
                            notes: it.notes,
                        }))
                    }),
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Force Step Berhasil',
                            text: res.message,
                        });
                        if (clearQueueOnSuccess) {
                            stagedQueue = [];
                            renderStagingTable();
                        }
                        if (currentPreview) {
                            $('#inputKempuCode').val(currentPreview.id_kempu);
                            lookupKempu();
                        }
                        loadForceLogs();
                    },
                    error: function(xhr) {
                        const errList = xhr.responseJSON?.errors;
                        const detail = Array.isArray(errList) ? '<ul class="text-start mb-0">' + errList.map(e => `<li>${e}</li>`).join('') + '</ul>' : '';
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Eksekusi',
                            html: (xhr.responseJSON?.message || 'Terjadi kesalahan.') + detail,
                        });
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(origBtnHtml);
                    }
                });
            }

            $('#btnExecuteSingleNow').on('click', function() {
                const item = buildSinglePayload();
                if (!item) return;

                const stepInfo = FLOW_STEPS[item.target_step] || {};
                const nextReused = computePreviewReused(item.old_reused, item.reused_mode, item.reused_value, item.max_reused);

                Swal.fire({
                    title: `Force Step Kempu ${item.id_kempu}?`,
                    html: `Target: <strong>${stepInfo.code || item.target_step}</strong> (${stepInfo.location || 'Lokasi Tetap'})<br>Reused: <strong>${item.old_reused}x &rarr; ${nextReused}x</strong>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#f06548',
                    confirmButtonText: 'Ya, Force Step!',
                    cancelButtonText: 'Batal'
                }).then(r => {
                    if (r.isConfirmed) {
                        const $btn = $('#btnExecuteSingleNow');
                        runForceExecute([item], false, $btn, '<i class="ri-flashlight-line me-1"></i>Eksekusi Langsung (1)');
                    }
                });
            });

            $('#btnExecuteAllQueue').on('click', function() {
                if (stagedQueue.length === 0) return;

                Swal.fire({
                    title: `Eksekusi Force Step untuk ${stagedQueue.length} Kempu?`,
                    text: 'Seluruh daftar kempu akan dipindahkan ke target step & nilai reused yang ditentukan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#f06548',
                    confirmButtonText: 'Ya, Eksekusi Semua!',
                    cancelButtonText: 'Batal'
                }).then(r => {
                    if (r.isConfirmed) {
                        const $btn = $('#btnExecuteAllQueue');
                        runForceExecute(stagedQueue, true, $btn, `<i class="ri-shield-flash-line me-1"></i>Eksekusi Semua (<span id="btnExecuteCount">${stagedQueue.length}</span> Kempu)`);
                    }
                });
            });

            // Upload Excel / CSV
            $('#formUploadForceStep').on('submit', function(e) {
                e.preventDefault();
                const fileEl = document.getElementById('uploadForceFile');
                if (!fileEl.files.length) {
                    Swal.fire('Peringatan', 'Pilih file Excel atau CSV terlebih dahulu.', 'warning');
                    return;
                }

                const formData = new FormData(this);
                const $btn = $('#btnSubmitUpload');
                const origHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin me-1"></i>Mengunggah...');
                $('#uploadResultBox').addClass('d-none').empty();

                $.ajax({
                    url: URLS.upload,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        const rows = Array.isArray(res.results) ? res.results : [];
                        const previewRows = rows.slice(0, 15).map(r => `<tr>
                            <td><strong>${r.id_kempu}</strong></td>
                            <td>${r.old_status_label} (${r.old_location})</td>
                            <td class="text-danger fw-semibold">${r.new_status_label} (${r.new_location})</td>
                            <td class="text-center">${r.old_reused}x &rarr; ${r.new_reused}x</td>
                        </tr>`).join('');

                        $('#uploadResultBox').removeClass('d-none').html(`
                            <div class="alert alert-success mb-2">
                                <i class="ri-checkbox-circle-line me-1"></i><strong>${res.message}</strong>
                            </div>
                            ${rows.length ? `<div class="table-responsive"><table class="table table-sm table-bordered mb-0">
                                <thead class="table-light"><tr><th>ID Kempu</th><th>Asal</th><th>Hasil Force</th><th class="text-center">Reused</th></tr></thead>
                                <tbody>${previewRows}</tbody>
                            </table></div>` : ''}
                        `);
                        $('#formUploadForceStep')[0].reset();
                        syncReusedInput($('#uploadDefaultReusedMode'), $('#uploadDefaultReusedVal'));
                        loadForceLogs();
                    },
                    error: function(xhr) {
                        const errs = xhr.responseJSON?.errors;
                        const errHtml = Array.isArray(errs) ? '<ul class="mb-0 mt-1">' + errs.map(x => `<li>${x}</li>`).join('') + '</ul>' : '';
                        $('#uploadResultBox').removeClass('d-none').html(`
                            <div class="alert alert-danger mb-0">
                                <i class="ri-error-warning-line me-1"></i><strong>${xhr.responseJSON?.message || 'Upload gagal.'}</strong>${errHtml}
                            </div>
                        `);
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(origHtml);
                    }
                });
            });

            // Load recent ADMIN_FORCE logs
            function loadForceLogs() {
                $.ajax({
                    url: URLS.logs,
                    method: 'GET',
                    success: function(res) {
                        const list = Array.isArray(res.data) ? res.data : [];
                        if (list.length === 0) {
                            $('#forceLogsTableBody').html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada riwayat Force Step Admin.</td></tr>');
                            return;
                        }
                        let html = '';
                        list.forEach(item => {
                            const statusChip = item.new_status
                                ? `<div class="fs-11 text-muted">${formatStatus(item.new_status)}</div>`
                                : '';
                            html += `<tr>
                                <td class="ps-3 fs-12 text-nowrap">${item.time}</td>
                                <td><strong class="text-primary">${item.id_kempu}</strong></td>
                                <td><span class="fw-semibold">${item.action}</span>${statusChip}</td>
                                <td class="text-center fs-12"><span class="badge bg-soft-secondary text-secondary">${item.from_location}</span> &rarr; <span class="badge bg-soft-info text-info">${item.to_location}</span></td>
                                <td class="text-center"><span class="badge bg-soft-primary text-primary">${item.reused_count}x</span></td>
                                <td class="fs-12">${item.no_po}</td>
                                <td class="fs-12">${item.operator}</td>
                                <td class="pe-3 fs-12 text-muted">${item.notes}</td>
                            </tr>`;
                        });
                        $('#forceLogsTableBody').html(html);
                    }
                });
            }

            $('#btnRefreshForceLogs').on('click', loadForceLogs);
            loadForceLogs();
        });
    </script>
@endsection
