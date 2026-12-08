@extends('layouts.app')

@section('title', '| WRM Area')

@php
    $canPengawasWrm =
        auth()->user()->can('permission', 'vms-pengawas-wrm') ||
        auth()->user()->can('permission', 'vms-admin-wrm') ||
        auth()->user()->hasRole('super-admin');
    $canAdminWrm = auth()->user()->can('permission', 'vms-admin-wrm') || auth()->user()->hasRole('super-admin');
    $canUpdateForeman =
        auth()->user()->hasPermission('vehicle-update-foreman') ||
        auth()->user()->can('permission', 'vehicle-update-foreman') ||
        auth()->user()->hasRole('super-admin');
    $canSyncQueue =
        auth()->user()->hasRole('super-admin') ||
        auth()->user()->hasRole('admin') ||
        auth()->user()->hasPermission('super-admin') ||
        (bool) (auth()->user()->is_admin ?? false) ||
        auth()->user()->hasAnyPermission([
            'vms-admin-smu',
            'vms-admin-wfg',
            'vms-admin-wpm-wrm',
            'vms-admin-wpm',
            'vms-admin-wrm',
        ]);
@endphp

@section('styles')
    <style>
        .vehicle-table-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .vehicle-search-wrap {
            width: 250px;
            max-width: 100%;
        }

        @media (max-width: 767.98px) {
            .vehicle-table-controls {
                width: 100%;
            }

            .vehicle-search-wrap {
                flex: 1 1 200px;
                width: 100%;
                min-width: 0;
            }
        }

        @media (max-width: 575.98px) {
            .vehicle-table-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .vehicle-table-controls .btn,
            .vehicle-search-wrap {
                width: 100% !important;
                min-width: 0 !important;
                flex: 1 1 100%;
            }
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">WRM Area (Bongkar & Muat)</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="javascript: void(0);">Vehicle Monitoring</a></li>
                                <li class="breadcrumb-item active">WRM</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header align-items-center d-flex flex-wrap gap-2 border-0 bg-transparent py-3">
                            <h4 class="card-title mb-0 flex-grow-1">
                                <i class="ri-truck-line me-2 align-middle text-primary"></i>Aktivitas Bongkar & Muat Raw
                                Material (WRM)
                            </h4>
                            <div class="vehicle-table-controls">
                                @if ($canSyncQueue)
                                    <button type="button" class="btn btn-info btn-sm fw-semibold shadow-sm text-nowrap"
                                        id="btnSyncAntrian" title="Sinkronkan ulang nomor antrian WRM aktif secara berurutan (ASC)">
                                        <i class="ri-refresh-line me-1 align-middle"></i> Sync Antrian
                                    </button>
                                @endif
                                <button type="button" class="btn btn-warning btn-sm fw-semibold shadow-sm text-nowrap"
                                    id="btnFollowUpTimbangan">
                                    <i class="ri-alarm-warning-line me-1 align-middle"></i> Follow Up Timbangan
                                </button>
                                <div class="vehicle-search-wrap">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light text-muted"><i class="ri-search-line"></i></span>
                                        <input type="text" class="form-control" id="search_table"
                                            placeholder="Cari No. Polisi / Vendor / SPB...">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info border-0 d-flex align-items-center py-2 px-3 mb-3 fs-13"
                                role="alert">
                                <i class="ri-information-line fs-17 me-2 text-info"></i>
                                <div>
                                    Klik pada <strong>No. Polisi</strong> untuk melihat rincian lengkap kendaraan (waktu,
                                    item, no SPB, status QC, status aktivitas, durasi, dll).
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle text-nowrap" id="wrmTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center">No</th>
                                            <th>Waktu</th>
                                            <th>No. Polisi</th>
                                            <th>Vendor</th>
                                            <th>No. ECP</th>
                                            @if ($canAdminWrm)
                                                <th>Item</th>
                                                <th>No. SPB / Qty</th>
                                                <th>Jenis</th>
                                                <th>Status QC</th>
                                                <th>Status Aktivitas</th>
                                                <th>Durasi Aktivitas</th>
                                            @endif
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="{{ $canAdminWrm ? 12 : 6 }}" class="text-center py-4 text-muted">
                                                Loading data...</td>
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

    {{-- Modal Detail Kendaraan & Aktivitas (Dapat diakses Pengawas & Admin dengan klik No. Polisi) --}}
    <div class="modal fade" id="modalDetailTruck" tabindex="-1" aria-labelledby="modalDetailTruckLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light border-0 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary fs-14 px-3 py-2 fw-semibold" id="dtNopol">-</span>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalDetailTruckLabel">Detail Rincian Kendaraan
                            (WRM)</h5>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if ($canUpdateForeman)
                            <button type="button" class="btn btn-outline-warning btn-sm px-2 btn-edit-ajax btn-edit-from-detail" title="Edit Data Transaksi">
                                <i class="ri-edit-line me-1"></i> Edit Data
                            </button>
                        @endif
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 rounded bg-light border h-100">
                                <h6 class="text-muted text-uppercase fs-11 fw-bold mb-2"><i
                                        class="ri-truck-line me-1"></i>Kendaraan & Vendor</h6>
                                <table class="table table-sm table-borderless mb-0 fs-13">
                                    <tr>
                                        <td class="text-muted ps-0" style="width: 110px;">Vendor:</td>
                                        <td class="fw-semibold text-dark" id="dtVendor">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted ps-0">Driver:</td>
                                        <td class="text-dark" id="dtDriver">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted ps-0">Area / Jenis:</td>
                                        <td class="text-dark" id="dtJenis">-</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded bg-light border h-100">
                                <h6 class="text-muted text-uppercase fs-11 fw-bold mb-2"><i
                                        class="ri-file-list-3-line me-1"></i>Dokumen & Item</h6>
                                <table class="table table-sm table-borderless mb-0 fs-13">
                                    <tr>
                                        <td class="text-muted ps-0" style="width: 110px;">Nama Item:</td>
                                        <td class="fw-semibold text-primary" id="dtItem">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted ps-0">No. SPB:</td>
                                        <td class="fw-semibold text-dark" id="dtNoSpb">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted ps-0">Qty SPB:</td>
                                        <td class="fw-bold text-success" id="dtQtySpb">-</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 rounded border text-center bg-white shadow-sm">
                                <span class="text-muted fs-11 text-uppercase fw-bold d-block mb-1">Status Aktivitas</span>
                                <div id="dtStatusBadge">-</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded border text-center bg-white shadow-sm">
                                <span class="text-muted fs-11 text-uppercase fw-bold d-block mb-1">Status QC</span>
                                <div id="dtQcBadge"><span class="badge bg-soft-secondary text-secondary">N/A</span></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded border text-center bg-white shadow-sm">
                                <span class="text-muted fs-11 text-uppercase fw-bold d-block mb-1">Target SLoc</span>
                                <div id="dtSlocBadge"><span class="badge bg-soft-info text-info">WRM (B006)</span></div>
                            </div>
                        </div>
                    </div>

                    <div class="card border mb-0">
                        <div class="card-header bg-soft-light py-2 px-3 border-bottom">
                            <h6 class="mb-0 fs-12 fw-bold text-muted text-uppercase"><i
                                    class="ri-time-line me-1"></i>Timeline Waktu & Durasi</h6>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-3 fs-13">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Jam Tiba</div>
                                    <div class="fw-bold text-dark mt-1" id="dtTimeArrival">-</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Mulai Bongkar/Muat</div>
                                    <div class="fw-bold text-info mt-1" id="dtTimeStart">-</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small">Selesai</div>
                                    <div class="fw-bold text-success mt-1" id="dtTimeFinish">-</div>
                                </div>
                            </div>
                            <hr class="my-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-12 text-muted fw-semibold">Durasi Saat Ini:</span>
                                    <span class="fs-13 fw-bold" id="dtLiveDuration">-</span>
                                </div>
                                <div id="dtDurationBreakdown" class="small text-muted"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light py-2 d-flex justify-content-between">
                    <div>
                        @if ($canUpdateForeman)
                            <button type="button" class="btn btn-warning px-3 btn-edit-ajax btn-edit-from-detail" id="btnEditFromDetail" data-id="" title="Edit Data Transaksi">
                                <i class="ri-edit-line me-1"></i> Edit Data Transaksi
                            </button>
                        @endif
                    </div>
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const canPengawasWrm = {{ $canPengawasWrm ? 'true' : 'false' }};
            const canAdminWrm = {{ $canAdminWrm ? 'true' : 'false' }};
            const totalCols = canAdminWrm ? 12 : 6;

            function formatDuration(diffSeconds) {
                if (isNaN(diffSeconds) || diffSeconds < 0) return '0d';
                const hours = Math.floor(diffSeconds / 3600);
                const minutes = Math.floor((diffSeconds % 3600) / 60);
                const seconds = diffSeconds % 60;
                let res = '';
                if (hours > 0) res += hours + 'j ';
                if (minutes > 0 || hours > 0) res += minutes + 'm ';
                res += seconds + 'd';
                return res;
            }

            // Setup real-time timers
            function updateTimers() {
                $('.timer').each(function() {
                    const startTimestamp = parseInt($(this).data('start'));
                    if (!startTimestamp || isNaN(startTimestamp)) return;
                    const nowTimestamp = Math.floor(Date.now() / 1000);
                    const diffSeconds = Math.max(0, nowTimestamp - startTimestamp);

                    const hours = Math.floor(diffSeconds / 3600);
                    const minutes = Math.floor((diffSeconds % 3600) / 60);
                    const seconds = diffSeconds % 60;

                    let timeStr = '';
                    if (hours > 0) {
                        timeStr += hours + 'j ';
                    }
                    timeStr += minutes + 'm ' + seconds + 'd';

                    $(this).text(timeStr);
                });
            }

            let allWrmData = [];
            let searchQuery = '';
            const canUpdateForeman = @json($canUpdateForeman);

            function renderWrmTable() {
                let filtered = allWrmData;
                if (searchQuery) {
                    filtered = allWrmData.filter(function(tx) {
                        const noPol = (tx.no_pol || '').toLowerCase();
                        const vendor = (tx.vendor || '').toLowerCase();
                        const noSpb = (tx.no_spb || '').toLowerCase();
                        const noEcp = (tx.no_ecp || '').toLowerCase();
                        const item = (tx.item_name || '').toLowerCase();
                        return noPol.includes(searchQuery) || vendor.includes(searchQuery) ||
                            noSpb.includes(searchQuery) || noEcp.includes(searchQuery) || item.includes(searchQuery);
                    });
                }

                let html = '';
                if (filtered.length === 0) {
                    html = `<tr>
                        <td colspan="${totalCols}" class="text-center py-4 text-muted">Tidak ada kendaraan aktif di area WRM.</td>
                    </tr>`;
                } else {
                    filtered.forEach(function(tx, index) {
                        const actionLabel = tx.action_label || (tx.jenis === 'bongkaran' ? 'Bongkar' :
                            'Muat');
                        const isProcess = tx.unloading_status === 'process';

                        // Badge Jenis (Bongkar / Muat)
                        let jenisBadge = '';
                        if (tx.jenis === 'bongkaran') {
                            jenisBadge =
                                `<span class="badge bg-soft-primary text-primary px-2 py-1"><i class="ri-download-2-line me-1 align-middle"></i>Bongkar</span>`;
                        } else {
                            jenisBadge =
                                `<span class="badge bg-soft-success text-success px-2 py-1"><i class="ri-upload-2-line me-1 align-middle"></i>Muat (${tx.jenis || 'Muat'})</span>`;
                        }

                        // Badge Status QC
                        let qcBadge = '';
                        if (tx.qc_status === 'released') {
                            qcBadge =
                                `<span class="badge bg-soft-success text-success"><i class="ri-checkbox-circle-line me-1 align-middle"></i>Released</span>`;
                        } else if (tx.qc_status === 'rejected') {
                            qcBadge =
                                `<span class="badge bg-soft-danger text-danger"><i class="ri-close-circle-line me-1 align-middle"></i>Rejected</span>`;
                        } else if (tx.qc_status === 'on_check') {
                            qcBadge =
                                `<span class="badge bg-soft-info text-info"><i class="ri-loader-4-line ri-spin me-1 align-middle"></i>Sampling QC</span>`;
                        } else if (tx.qc_status === 'waiting_sampling') {
                            qcBadge =
                                `<span class="badge bg-soft-warning text-warning"><i class="ri-time-line me-1 align-middle"></i>Antri QC</span>`;
                        } else if (tx.qc_status === 'waiting_dokumen') {
                            qcBadge =
                                `<span class="badge bg-soft-secondary text-secondary"><i class="ri-file-list-line me-1 align-middle"></i>Waiting Dokumen</span>`;
                        } else if (tx.qc_status === 'not_required') {
                            qcBadge =
                                `<span class="badge bg-soft-light text-muted"><i class="ri-subtract-line me-1 align-middle"></i>Tanpa QC</span>`;
                        } else {
                            qcBadge = `<span class="badge bg-soft-light text-muted">-</span>`;
                        }

                        // Badge Status Aktivitas
                        let statusBadge = '';
                        if (!isProcess) {
                            statusBadge =
                                `<span class="badge bg-soft-secondary text-secondary"><i class="ri-hourglass-line me-1 align-middle"></i>Menunggu ${actionLabel}</span>`;
                        } else {
                            statusBadge =
                                `<span class="badge bg-soft-info text-info"><i class="ri-loader-4-line ri-spin me-1 align-middle"></i>Proses ${actionLabel}</span>`;
                        }

                        // Tombol Aksi
                        let actionBtn = '';
                        const isQcRejected = String(tx.qc_status || '').toLowerCase() === 'rejected';
                        const waBtn = isQcRejected ? `<button type="button" class="btn btn-sm btn-secondary text-white opacity-50"
                            style="cursor: not-allowed;"
                            disabled
                            data-qc="rejected"
                            title="Tidak dapat mengirim WhatsApp: Hasil sampling QC Rejected">
                            <i class="ri-whatsapp-line align-middle me-1"></i>Push WA
                        </button>` : `<button type="button" class="btn btn-sm btn-push-wa text-white" 
                            style="background-color: #25D366; border-color: #21ba5b;"
                            data-id="${tx.id}" 
                            data-nopol="${tx.no_pol}"
                            data-driver="${tx.nama_driver || ''}"
                            data-phone="${tx.no_hp_driver || ''}"
                            data-qc="${tx.qc_status || ''}"
                            data-area="WRM"
                            title="Kirim Notifikasi Panggilan WhatsApp ke Nomor Pribadi Supir">
                            <i class="ri-whatsapp-line align-middle me-1"></i>Push WA
                        </button>`;

                        if (!isProcess) {
                            actionBtn = `<div class="d-flex gap-1 justify-content-center">
                                ${waBtn}
                                <button type="button" class="btn btn-sm btn-primary btn-start-loading" 
                                    data-id="${tx.id}" 
                                    data-nopol="${tx.no_pol}"
                                    data-qc="${tx.qc_status || ''}"
                                    data-action="${actionLabel}">
                                    <i class="ri-play-circle-line me-1 align-middle"></i> Mulai ${actionLabel}
                                </button>
                                <button type="button" class="btn btn-sm btn-danger btn-cancel-loading" 
                                    data-id="${tx.id}" 
                                    data-nopol="${tx.no_pol}"
                                    data-action="Batal ${actionLabel}"
                                    title="Batal ${actionLabel}">
                                    <i class="ri-close-circle-line me-1 align-middle"></i> Batal ${actionLabel}
                                </button>
                            </div>`;
                        } else {
                            actionBtn = `<div class="d-flex gap-1 justify-content-center">
                                <button type="button" class="btn btn-sm btn-success btn-complete-loading" 
                                    data-id="${tx.id}" 
                                    data-nopol="${tx.no_pol}"
                                    data-action="${actionLabel}">
                                    <i class="ri-checkbox-circle-line me-1 align-middle"></i> Selesai ${actionLabel}
                                </button>
                                <button type="button" class="btn btn-sm btn-soft-danger btn-cancel-loading" 
                                    data-id="${tx.id}" 
                                    data-nopol="${tx.no_pol}"
                                    data-action="Batal ${actionLabel}"
                                    title="Batal ${actionLabel}">
                                    <i class="ri-close-circle-line me-1 align-middle"></i> Batal ${actionLabel}
                                </button>
                            </div>`;
                        }

                        // Timeline breakdown
                        let timelineHtml =
                            `<div class="d-flex flex-column gap-1">
                            <span class="fs-12 text-muted">Tiba: <strong class="text-dark">${tx.arrival_time}</strong></span>`;
                        if (tx.start_loading_time) {
                            timelineHtml +=
                                `<span class="fs-12 text-muted">Mulai: <strong class="text-info">${tx.start_loading_time}</strong></span>`;
                        }
                        timelineHtml += `</div>`;

                        // Phase Duration breakdown
                        let durasiHtml = '';
                        if (!isProcess) {
                            durasiHtml = `
                                <div>
                                    <span class="timer badge bg-soft-secondary text-secondary fs-12 px-2 py-1" data-start="${tx.arrival_timestamp}">
                                        0m 0d
                                    </span>
                                    <div style="font-size: 10.5px;" class="text-muted mt-1"><i class="ri-hourglass-line me-1"></i>Tunggu ${actionLabel}</div>
                                </div>
                            `;
                        } else {
                            const waitToStartSec = tx.start_loading_timestamp ? Math.max(0, tx
                                .start_loading_timestamp - tx.arrival_timestamp) : 0;
                            const startProcessFrom = tx.start_loading_timestamp || tx.arrival_timestamp;
                            durasiHtml = `
                                <div>
                                    <span class="timer badge bg-soft-info text-info fs-12 px-2 py-1" data-start="${startProcessFrom}">
                                        0m 0d
                                    </span>
                                    <div style="font-size: 10.5px;" class="text-info fw-medium mt-1"><i class="ri-loader-4-line ri-spin me-1"></i>Durasi ${actionLabel}</div>
                                    ${waitToStartSec > 0 ? `<div style="font-size: 10px;" class="text-muted">Tunggu: ${formatDuration(waitToStartSec)}</div>` : ''}
                                </div>
                            `;
                        }

                        let detailsHtml = '';
                        if (canAdminWrm) {
                            detailsHtml = `
                                <td>${tx.item_name}</td>
                                <td>
                                    <strong>${tx.no_spb}</strong><br>
                                    <small class="text-muted">${tx.qty_spb}</small>
                                </td>
                                <td>${jenisBadge}</td>
                                <td>${qcBadge}</td>
                                <td>${statusBadge}</td>
                                <td>${durasiHtml}</td>
                            `;
                        }

                        const ecpHtml = tx.no_ecp ?
                            `<span class="badge bg-soft-info text-info fs-12 fw-semibold"><i class="ri-file-text-line me-1"></i>${tx.no_ecp}</span>` :
                            `<span class="text-muted small">-</span>`;

                        html += `
                            <tr id="row-${tx.id}">
                            <td class="text-center">${index + 1}</td>
                            <td>${timelineHtml}</td>
                            <td>
                                <span class="badge bg-soft-primary text-primary fs-12 btn-detail-truck" 
                                      data-id="${tx.id}" 
                                      style="cursor: pointer;" 
                                      title="Klik untuk melihat rincian detail kendaraan & aktivitas">
                                    <i class="ri-truck-line me-1"></i><strong>${tx.no_pol}</strong>
                                </span>
                            </td>
                            <td>
                                <strong>${tx.vendor || '-'}</strong><br>
                                <small class="text-muted">Driver: ${tx.nama_driver || '-'} (${tx.no_hp_driver || '-'})</small>
                            </td>
                            <td>${ecpHtml}</td>
                            ${detailsHtml}
                            <td class="text-center">
                                ${actionBtn}
                            </td>
                        </tr>`;
                    });
                }
                $('#wrmTable tbody').html(html);
                updateTimers();
            }

            const handledFollowUps = new Set();

            function playFollowUpNotificationSound() {
                try {
                    const audioCtx = new(window.AudioContext || window.webkitAudioContext)();
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(587.33, audioCtx.currentTime);
                    osc.frequency.setValueAtTime(880, audioCtx.currentTime + 0.15);
                    gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.5);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start();
                    osc.stop(audioCtx.currentTime + 0.5);
                } catch (e) {}
            }

            function triggerFollowUpAlert(data) {
                console.log('🔥 FOLLOW UP ALERT TRIGGERED:', data);
                const items = Array.isArray(data) ? data : [data];
                const unhandled = items.filter(item => {
                    const alertKey = (item.transaction_id || item.id) + '_' + (item.time || item
                        .follow_up_time || item.follow_up_timestamp || '');
                    return !handledFollowUps.has(alertKey);
                });

                if (unhandled.length === 0) {
                    return;
                }

                unhandled.forEach(item => {
                    const alertKey = (item.transaction_id || item.id) + '_' + (item.time || item
                        .follow_up_time || item.follow_up_timestamp || '');
                    handledFollowUps.add(alertKey);
                });

                console.log('🔔 Playing notification sound...');
                playFollowUpNotificationSound();

                const cardsHtml = unhandled.map(item => `
                    <div class="card bg-light border-0 mb-2 p-3">
                        <p class="mb-1"><strong>No. Polisi:</strong> <span class="badge bg-primary fs-13">${item.no_pol}</span></p>
                        ${item.no_spb ? `<p class="mb-1"><strong>No. SPB:</strong> ${item.no_spb}</p>` : ''}
                        ${item.notes ? `<p class="mb-1 text-danger"><strong>Pesan:</strong> "${item.notes}"</p>` : ''}
                        <p class="mb-0 text-muted small"><i class="ri-time-line me-1"></i>Waktu: ${item.time || item.follow_up_time || '-'}</p>
                    </div>
                `).join('');

                const countText = unhandled.length > 1 ? `Ada ${unhandled.length} kendaraan membutuhkan` :
                    'Kendaraan berikut membutuhkan';

                Swal.fire({
                    title: '<span class="text-danger fw-bold"><i class="ri-alarm-warning-line me-1"></i> FOLLOW UP TIMBANGAN!</span>',
                    html: `
                        <div class="text-start">
                            <div class="alert alert-danger border-0 mb-3 py-2 px-3">
                                <strong>Peringatan dari Timbangan:</strong> ${countText} konfirmasi / tindak lanjut segera di area WRM!
                            </div>
                            ${cardsHtml}
                            <p class="text-muted small mb-0">Truk dilaporkan sudah berada di timbangan. Mohon segera selesaikan konfirmasi di area WRM.</p>
                        </div>
                    `,
                    icon: 'warning',
                    confirmButtonText: '<i class="ri-check-line me-1"></i> Saya Mengerti, Proses Sekarang',
                    confirmButtonColor: '#3085d6',
                    allowOutsideClick: false
                });
            }

            // AJAX Data Loader
            function loadWrmData() {
                $.ajax({
                    url: "{{ route('vehicle.monitoring.wrm.data') }}",
                    type: 'GET',
                    success: function(response) {
                        allWrmData = response.queue || [];
                        renderWrmTable();

                        // Check for follow up alerts (always pops up on page load/reload, suppressed during active polling once acknowledged)
                        if (allWrmData.length > 0) {
                            const followUps = allWrmData.filter(tx => {
                                return (tx.follow_up_timestamp || tx.follow_up_time) &&
                                    (tx.follow_up_target === 'WRM' || tx.follow_up_target ===
                                        'ALL' || tx.sloc === 'B006' || tx.target_sloc === 'B006'
                                    );
                            }).map(tx => ({
                                id: tx.id,
                                transaction_id: tx.id,
                                no_pol: tx.no_pol,
                                no_spb: tx.no_spb,
                                notes: tx.follow_up_notes,
                                follow_up_time: tx.follow_up_time,
                                time: tx.follow_up_time,
                                follow_up_timestamp: tx.follow_up_timestamp
                            }));

                            if (followUps.length > 0) {
                                triggerFollowUpAlert(followUps);
                            }
                        }
                    },
                    error: function(xhr) {
                        console.error('Gagal mengambil data WRM:', xhr);
                    }
                });
            }

            // Initial load & loops
            loadWrmData();
            setInterval(updateTimers, 1000);
            setInterval(loadWrmData, 15000);

            // Search filter
            $('#search_table').on('keyup', function() {
                searchQuery = $(this).val().toLowerCase().trim();
                renderWrmTable();
            });

            // Echo Realtime Listener
            function setupRealtimeEcho() {
                if (window.Echo && typeof window.Echo.channel === 'function') {
                    console.log('Listening for vehicle updates in WRM Area...');
                    window.Echo.channel('vehicle-tracking')
                        .subscribed(() => {
                            console.log('✅ Subscribed successfully to vehicle-tracking channel in WRM');
                        })
                        .error((err) => {
                            console.error('❌ Echo connection error on vehicle-tracking channel:', err);
                        })
                        .listen('.vehicle.updated', (payload) => {
                            console.log('Echo event received in WRM:', payload);
                            if (payload.type === 'follow_up' && (payload.target_area === 'WRM' || payload
                                    .target_area === 'ALL' || payload.target_sloc === 'B006' || payload
                                    .target_sloc === 'WRM')) {
                                triggerFollowUpAlert(payload);
                            } else {
                                if (window.toastr) {
                                    toastr.info(payload.message, 'Update WRM');
                                }
                            }
                            loadWrmData();
                        });
                } else {
                    setTimeout(setupRealtimeEcho, 100);
                }
            }
            setupRealtimeEcho();

            // Mulai Bongkar / Mulai Muat Click Handler
            $(document).on('click', '.btn-start-loading', function() {
                const id = $(this).data('id');
                const nopol = $(this).data('nopol');
                const action = $(this).data('action');
                const qcStatus = $(this).data('qc');

                let warningNote = '';
                if (qcStatus && qcStatus !== 'released' && qcStatus !== 'not_required') {
                    warningNote =
                        `<br><span class="text-warning small"><i class="ri-alert-line me-1"></i>Catatan: Status QC saat ini adalah <strong>${qcStatus.toUpperCase()}</strong>.</span>`;
                }

                Swal.fire({
                    title: `Mulai ${action}?`,
                    html: `Mulai proses ${action.toLowerCase()} untuk truk <strong>${nopol}</strong>? Durasi aktivitas akan mulai dihitung.${warningNote}`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0ab39c',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Ya, Mulai ${action}!`,
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('vehicle-monitoring/wrm/start-loading') }}/${id}`,
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                Swal.fire('Berhasil!', response.message, 'success');
                                loadWrmData();
                            },
                            error: function(xhr) {
                                Swal.fire('Error!', xhr.responseJSON ? xhr.responseJSON
                                    .message : 'Gagal memulai aktivitas.', 'error');
                            }
                        });
                    }
                });
            });

            // Selesai Bongkar / Selesai Muat Click Handler
            $(document).on('click', '.btn-complete-loading', function() {
                const id = $(this).data('id');
                const nopol = $(this).data('nopol');
                const action = $(this).data('action');

                Swal.fire({
                    title: `Selesaikan ${action}?`,
                    text: `Konfirmasi bahwa proses ${action.toLowerCase()} truk ${nopol} telah selesai? Truk akan diarahkan kembali ke Timbangan untuk Check-Out.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3577f1',
                    cancelButtonColor: '#d33',
                    confirmButtonText: `Ya, Selesai ${action}!`,
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('vehicle-monitoring/wrm/update-unloading') }}/${id}`,
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                Swal.fire('Berhasil!', response.message, 'success');
                                loadWrmData();
                            },
                            error: function(xhr) {
                                Swal.fire('Error!', xhr.responseJSON ? xhr.responseJSON
                                    .message : 'Gagal menyelesaikan aktivitas.',
                                    'error');
                            }
                        });
                    }
                });
            });

            // Batal Bongkar / Batal Muat Click Handler
            $(document).on('click', '.btn-cancel-loading', function() {
                const id = $(this).data('id');
                const nopol = $(this).data('nopol');
                const action = $(this).data('action');

                Swal.fire({
                    title: `${action}?`,
                    html: `Apakah Anda yakin membatalkan proses ${action.toLowerCase().replace('batal ', '')} untuk truk <strong>${nopol}</strong>?<br><span class="text-muted small">Truk akan diarahkan kembali ke Timbangan untuk Check-Out tanpa ${action.toLowerCase().replace('batal ', '')}.</span>`,
                    input: 'text',
                    inputPlaceholder: 'Masukkan alasan pembatalan (opsional)...',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: `Ya, ${action}!`,
                    cancelButtonText: 'Kembali'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const reason = result.value || '';
                        $.ajax({
                            url: `{{ url('vehicle-monitoring/wrm/cancel-loading') }}/${id}`,
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                reason: reason
                            },
                            success: function(response) {
                                Swal.fire('Berhasil!', response.message, 'success');
                                loadWrmData();
                            },
                            error: function(xhr) {
                                Swal.fire('Error!', xhr.responseJSON ? xhr.responseJSON
                                    .message : 'Gagal membatalkan aktivitas.',
                                    'error');
                            }
                        });
                    }
                });
            });

            // Push WA ke Supir Click Handler
            $(document).on('click', '.btn-push-wa', function() {
                if ($(this).is(':disabled') || String($(this).data('qc') || '').toLowerCase() === 'rejected') {
                    return;
                }
                const id = $(this).data('id');
                const nopol = $(this).data('nopol');
                const driver = $(this).data('driver') || 'Supir';
                const phone = $(this).data('phone') || '-';
                const area = $(this).data('area') || 'WRM';

                Swal.fire({
                    title: 'Panggil Supir via WhatsApp?',
                    html: `Kirim notifikasi panggilan ke <b>Nomor WhatsApp Pribadi Supir</b> untuk truk <strong>${nopol}</strong>?<br><br>
                           <div class="text-start bg-light p-3 rounded border small">
                               <div class="mb-1"><strong>👤 Supir:</strong> ${driver}</div>
                               <div class="mb-1"><strong>📱 No. HP:</strong> ${phone}</div>
                               <div><strong>📍 Tujuan Dock:</strong> Area ${area}</div>
                           </div>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#25D366',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="ri-whatsapp-line me-1"></i> Ya, Kirim Notifikasi!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Mengirim notifikasi...',
                            text: 'Mohon tunggu sebentar',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        $.ajax({
                            url: `{{ url('vehicle-monitoring/wrm/notify-driver') }}/${id}`,
                            type: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                area: area
                            },
                            success: function(res) {
                                if (res.success) {
                                    Swal.fire({
                                        title: 'Terkirim!',
                                        text: res.message,
                                        icon: 'success',
                                        timer: 3500,
                                        showConfirmButton: true
                                    });
                                } else {
                                    Swal.fire('Gagal', res.message ||
                                        'Gagal mengirim pesan WhatsApp.', 'error');
                                }
                            },
                            error: function(xhr) {
                                const isCooldown = xhr.status === 429 || xhr
                                    .responseJSON?.is_cooldown;
                                const title = isCooldown ? 'Perhatian (Anti-Spam)' :
                                    'Error';
                                const icon = isCooldown ? 'warning' : 'error';
                                const msg = xhr.responseJSON?.message ||
                                    'Terjadi kesalahan sistem saat mengirim WhatsApp.';
                                Swal.fire(title, msg, icon);
                            }
                        });
                    }
                });
            });

            // Follow Up Timbangan Click Handler (Untuk Truk Belum Terdaftar)
            $('#btnFollowUpTimbangan').on('click', function() {
                const vendorOptions = (@json($vendors ?? [])).map(v =>
                    `<option value="${v.name}">${v.name}</option>`).join('');
                const itemOptions = (@json($items ?? [])).map(i =>
                    `<option value="${i.id}">${i.name}</option>`).join('');

                Swal.fire({
                    title: '<span class="text-warning fw-bold"><i class="ri-alarm-warning-line me-1"></i> Follow Up ke Timbangan</span>',
                    html: `
                        <div class="text-start">
                            <p class="text-muted small mb-3">Lapor ke Timbangan jika ada truk yang <strong>sudah tiba di WRM</strong> namun belum terdaftar di sistem.</p>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">No. Polisi <span class="text-danger">*</span></label>
                                <input type="text" id="fu_nopol" class="form-control text-uppercase" placeholder="Contoh: B1234XYZ" required autocomplete="off">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Item / Barang <span class="text-danger">*</span></label>
                                <select id="fu_item_id" class="form-select" required>
                                    <option value="" selected disabled>Pilih Item</option>
                                    ${itemOptions}
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Jenis Aktivitas <span class="text-danger">*</span></label>
                                <select id="fu_jenis" class="form-select">
                                    <option value="bongkaran">Bongkaran</option>
                                    <option value="retur">Retur</option>
                                </select>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-bold small">No. SPB (Opsional)</label>
                                    <input type="text" id="fu_no_spb" class="form-control text-uppercase" placeholder="Contoh: SPB-001" autocomplete="off">
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-bold small">Qty SPB (Opsional)</label>
                                    <input type="number" id="fu_qty_spb" step="any" min="0" class="form-control" placeholder="Contoh: 1000">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Nama Vendor</label>
                                <input type="text" id="fu_vendor" class="form-control" list="fu_vendor_list" placeholder="Pilih atau ketik vendor..." autocomplete="off">
                                <datalist id="fu_vendor_list">
                                    ${vendorOptions}
                                </datalist>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-bold small">Catatan / Keterangan (Opsional)</label>
                                <textarea id="fu_notes" class="form-control" rows="2" placeholder="Contoh: Truk sudah standby di area WRM, mohon segera input timbangan."></textarea>
                            </div>
                        </div>
                    `,
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonColor: '#ffbb44',
                    confirmButtonText: '<i class="ri-send-plane-fill me-1"></i> Kirim Follow Up',
                    cancelButtonColor: '#d33',
                    cancelButtonText: 'Batal',
                    preConfirm: () => {
                        const nopol = $('#fu_nopol').val().trim().toUpperCase().replace(/\s+/g,
                            '');
                        const itemId = $('#fu_item_id').val();
                        const jenis = $('#fu_jenis').val();
                        const noSpb = $('#fu_no_spb').val().trim().toUpperCase();
                        const qtySpb = $('#fu_qty_spb').val();
                        const vendor = $('#fu_vendor').val().trim();
                        const notes = $('#fu_notes').val().trim();

                        if (!nopol) {
                            Swal.showValidationMessage('No. Polisi wajib diisi!');
                            return false;
                        }
                        if (!itemId) {
                            Swal.showValidationMessage('Pilih item / barang!');
                            return false;
                        }
                        if (!jenis) {
                            Swal.showValidationMessage('Pilih jenis aktivitas!');
                            return false;
                        }

                        return {
                            no_pol: nopol,
                            item_id: itemId,
                            jenis: jenis,
                            no_spb: noSpb,
                            qty_spb: qtySpb,
                            vendor: vendor,
                            area: 'WRM',
                            notes: notes
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const postData = result.value;
                        $.ajax({
                            url: "{{ route('vehicle.monitoring.follow_up_timbangan') }}",
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                no_pol: postData.no_pol,
                                item_id: postData.item_id,
                                jenis: postData.jenis,
                                no_spb: postData.no_spb,
                                qty_spb: postData.qty_spb,
                                vendor: postData.vendor,
                                area: postData.area,
                                notes: postData.notes
                            },
                            success: function(response) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil Terkirim!',
                                    text: response.message,
                                    timer: 3000,
                                    showConfirmButton: false
                                });
                            },
                            error: function(xhr) {
                                Swal.fire('Gagal!', xhr.responseJSON?.message ||
                                    'Terjadi kesalahan saat mengirim follow up.',
                                    'error');
                            }
                        });
                    }
                });
            });

            // Handler Modal Detail Kendaraan saat No. Polisi diklik (berlaku untuk Pengawas & Admin)
            $(document).on('click', '.btn-detail-truck', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const tx = allWrmData.find(item => item.id == id);
                if (!tx) return;

                $('#dtNopol').text(tx.no_pol);
                $('#dtVendor').text(tx.vendor || '-');
                $('#dtDriver').text(`${tx.nama_driver || '-'} (${tx.no_hp_driver || '-'})`);
                const isBongkar = (tx.jenis || '').toLowerCase() === 'bongkaran';
                const actionLabel = isBongkar ? 'Bongkar' : 'Muat';
                $('#dtJenis').html(
                    `<span class="badge bg-soft-${isBongkar ? 'primary' : 'success'} text-${isBongkar ? 'primary' : 'success'} text-capitalize">${actionLabel} (${tx.jenis || 'Raw Material'})</span> <span class="badge bg-soft-info text-info">Area WRM</span>`
                    );
                $('#dtItem').text(tx.item_name || '-');
                $('#dtNoSpb').text(tx.no_spb || '-');
                $('#dtQtySpb').text(tx.qty_spb || '-');

                // Status Aktivitas
                const isProcess = tx.unloading_status === 'process';
                if (!isProcess) {
                    $('#dtStatusBadge').html(
                        `<span class="badge bg-soft-warning text-warning fs-13 px-2 py-1"><i class="ri-time-line me-1"></i>Menunggu ${actionLabel}</span>`
                        );
                } else {
                    $('#dtStatusBadge').html(
                        `<span class="badge bg-soft-info text-info fs-13 px-2 py-1"><i class="ri-loader-4-line ri-spin me-1"></i>Proses ${actionLabel}</span>`
                        );
                }

                // QC Status
                if (tx.qc_status) {
                    let qcColor = (tx.qc_status === 'released' || tx.qc_status === 'passed') ? 'success' : (
                        tx.qc_status === 'rejected' ? 'danger' : 'warning');
                    $('#dtQcBadge').html(
                        `<span class="badge bg-soft-${qcColor} text-${qcColor} fs-13 px-2 py-1 text-uppercase">${tx.qc_status}</span>`
                        );
                } else {
                    $('#dtQcBadge').html(
                        `<span class="badge bg-soft-secondary text-secondary fs-13 px-2 py-1">N/A</span>`
                        );
                }

                // Target SLoc
                $('#dtSlocBadge').html(
                    `<span class="badge bg-soft-info text-info">${tx.sloc || tx.target_sloc || 'B006 (WRM)'}</span>`
                    );

                // Timelines
                $('#dtTimeArrival').text(tx.arrival_time || '-');
                $('#dtTimeStart').text(tx.start_loading_time || '-');
                $('#dtTimeFinish').text(tx.finish_loading_time || '-');

                // Durasi Live
                const nowTs = Math.floor(Date.now() / 1000);
                if (!isProcess) {
                    const diff = Math.max(0, nowTs - (tx.arrival_timestamp || nowTs));
                    $('#dtLiveDuration').html(
                        `<span class="badge bg-soft-secondary text-secondary fs-13 px-2 py-1">${formatDuration(diff)}</span> <span class="text-muted">(Tunggu ${actionLabel})</span>`
                        );
                    $('#dtDurationBreakdown').text('');
                } else {
                    const startTs = tx.start_loading_timestamp || tx.arrival_timestamp || nowTs;
                    const diff = Math.max(0, nowTs - startTs);
                    const waitSec = (tx.start_loading_timestamp && tx.arrival_timestamp) ? Math.max(0, tx
                        .start_loading_timestamp - tx.arrival_timestamp) : 0;
                    $('#dtLiveDuration').html(
                        `<span class="badge bg-soft-info text-info fs-13 px-2 py-1">${formatDuration(diff)}</span> <span class="text-info fw-medium">(Durasi ${actionLabel})</span>`
                        );
                    $('#dtDurationBreakdown').text(waitSec > 0 ?
                        `Durasi Tunggu sebelumnya: ${formatDuration(waitSec)}` : '');
                }

                const modal = new bootstrap.Modal(document.getElementById('modalDetailTruck'));
                modal.show();
            });

            // Sync Antrian Manual (Admin / VMS Admin)
            $('#btnSyncAntrian').on('click', function() {
                const $btn = $(this);
                Swal.fire({
                    title: 'Sync Antrian WRM?',
                    html: 'Urutan nomor antrian kendaraan aktif di <strong>WRM Area</strong> akan diurutkan ulang secara <strong>ASC mulai dari #01</strong>.<br><small class="text-muted">Kendaraan yang belum memiliki nomor antrian tidak akan diubah.</small>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#299cdb',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="ri-refresh-line me-1"></i>Ya, Sync Antrian',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    const originalHtml = $btn.html();
                    $btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin me-1 align-middle"></i> Syncing...');

                    $.ajax({
                        url: "{{ route('vehicle.monitoring.sync_queue') }}",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            area: 'wrm'
                        },
                        success: function(response) {
                            Swal.fire('Berhasil!', response.message || 'Antrian berhasil disinkronkan.', 'success');
                            loadWrmData();
                        },
                        error: function(xhr) {
                            Swal.fire('Error!', xhr.responseJSON?.message || 'Gagal melakukan sync antrian.', 'error');
                        },
                        complete: function() {
                            $btn.prop('disabled', false).html(originalHtml);
                        }
                    });
                });
            });
        });
    </script>
    @include('vehicle.monitoring.partials.modal_edit_transaction')
@endsection
