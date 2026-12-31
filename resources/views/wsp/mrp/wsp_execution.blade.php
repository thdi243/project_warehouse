@extends('layouts.app')

@section('title', '| Eksekusi SAP & Master Updater (Admin WSP)')

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0 font-size-18">Eksekusi SAP & Master MRP (Admin WSP)</h4>
                        <div class="page-title-right">
                            <span class="badge bg-primary fs-6 px-3 py-2">
                                <i class="mdi mdi-shield-check me-1"></i> Area Khusus Admin WSP
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info Guide -->
            <div class="alert alert-info border-0 shadow-sm d-flex align-items-center gap-3 mb-4">
                <i class="mdi mdi-information-outline fs-1 text-primary"></i>
                <div class="small">
                    <strong>Alur Kerja Eksekusi SAP (MM01 / MM02):</strong>
                    <ol class="mb-0 ps-3">
                        <li>Item bertipe <b>ADD</b> menggunakan T-Code <b>MM01</b> (Create View MRP 1-3), sedangkan <b>REVISE / DELETE</b> menggunakan T-Code <b>MM02</b> (Change Material).</li>
                        <li>Rumus otomatis SAP: <b>Safety Stock (MRP 2)</b> = <code>Total Stock &times; 3</code>, dan <b>Maximum Stock Level (MRP 1)</b> = <code>Safety Stock &times; 2</code>.</li>
                        <li>Gunakan dropdown <b>Copy SAP</b> (MRP 1 / MRP 2 / MRP 3) atau buka <b>Kelola Item</b> untuk copy 1-klik per field, lalu klik <b>Selesai per MID</b> / <b>Konfirmasi Selesai Semua</b> agar Master MRP terupdate otomatis.</li>
                    </ol>
                </div>
            </div>

            <!-- Approved Documents Table -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="card-title text-dark mb-0"><i class="mdi mdi-check-all text-success me-1"></i>
                                Dokumen MRP Eksekusi SAP</h5>
                            <span class="badge bg-primary" id="badgeTotalApproved">0 dokumen</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <select id="filterStatusExecution" class="form-select form-select-sm" style="width: 220px;">
                                <option value="approved" selected>Menunggu Eksekusi (Approved)</option>
                                <option value="finished">Riwayat Selesai (Finished)</option>
                                <option value="all">Semua Status</option>
                            </select>
                            <button class="btn btn-sm btn-outline-secondary" id="btnRefreshDocs">
                                <i class="mdi mdi-refresh me-1"></i> Refresh
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-stripped align-middle mb-0">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th width="4%">No</th>
                                    <th class="text-start">No Dokumen</th>
                                    <th>Tanggal</th>
                                    <th class="text-start">Pemohon</th>
                                    <th>Departemen</th>
                                    <th>Total Item</th>
                                    <th>Status SAP</th>
                                    <th width="24%">Aksi Eksekusi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyApprovedRequests">
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Memuat data dokumen approved...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Execution Items per Document -->
    <div class="modal fade" id="modalExecuteDoc" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fs-6 fw-bold">
                        <i class="mdi mdi-database-sync text-primary me-1"></i> Eksekusi Item ke SAP: <span
                            id="execDocTitle" class="fw-bold text-primary font-monospace"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div
                        class="d-flex flex-wrap justify-content-between align-items-center mb-3 p-3 bg-body-tertiary rounded border gap-2">
                        <div class="small">
                            <span class="text-muted">Departemen:</span> <b id="execDept"></b>
                            <span class="text-muted mx-2">|</span>
                            <span class="text-muted">Pemohon:</span> <b id="execUser"></b>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                    <i class="mdi mdi-content-copy me-1"></i> Copy SAP
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li>
                                        <button type="button" class="dropdown-item btnModalCopyMode" data-mode="mrp1">
                                            <i class="mdi mdi-numeric-1-box-outline text-primary me-2"></i> Copy MRP 1 (Max Stock)
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item btnModalCopyMode" data-mode="mrp2">
                                            <i class="mdi mdi-numeric-2-box-outline text-info me-2"></i> Copy MRP 2 (Safety Stock)
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item btnModalCopyMode" data-mode="mrp3">
                                            <i class="mdi mdi-numeric-3-box-outline text-secondary me-2"></i> Copy MRP 3 (Planning)
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <button type="button" class="dropdown-item btnModalCopyMode" data-mode="all">
                                            <i class="mdi mdi-table-multiple text-success me-2"></i> Copy Ringkasan Semua
                                        </button>
                                    </li>
                                </ul>
                            </div>
                            <button type="button" class="btn btn-sm btn-success" id="btnModalConfirmAllSap">
                                <i class="mdi mdi-check-all me-1"></i> Konfirmasi Selesai Semua
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th class="text-start">MID &amp; Deskripsi</th>
                                    <th>Aksi &amp; T-Code</th>
                                    <th>Total Stock</th>
                                    <th>Safety Stock (MRP 2)</th>
                                    <th>Max Stock (MRP 1)</th>
                                    <th>Status SAP</th>
                                    <th width="22%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="execItemsBody" class="small"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let currentDocData = null;
            let currentSapPayload = null;

            function esc(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function fmtNum(val) {
                const n = parseFloat(val || 0);
                return Number.isInteger(n) ? n.toLocaleString('id-ID') : n.toLocaleString('id-ID', {
                    maximumFractionDigits: 3
                });
            }

            function copyTextToClipboard(text, onDone) {
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(() => {
                        if (onDone) onDone();
                    }).catch(() => fallbackCopy(text, onDone));
                } else {
                    fallbackCopy(text, onDone);
                }
            }

            function fallbackCopy(text, onDone) {
                const $temp = $('<textarea>');
                $('body').append($temp);
                $temp.val(text).select();
                document.execCommand('copy');
                $temp.remove();
                if (onDone) onDone();
            }

            function handleCopySapResponse(res, mode, docNo) {
                const map = {
                    mrp1: { text: res.tsv_mrp1, label: 'MRP 1 (Lot Size & Max Stock Level)' },
                    mrp2: { text: res.tsv_mrp2, label: 'MRP 2 (Procurement & Safety Stock)' },
                    mrp3: { text: res.tsv_mrp3, label: 'MRP 3 (Forecast & Planning)' },
                    all: { text: res.raw_tsv, label: 'Ringkasan Semua (MM01/MM02)' },
                };
                const selected = map[mode] || map.all;
                if (!selected.text) return;

                copyTextToClipboard(selected.text, () => {
                    Swal.fire({
                        icon: 'success',
                        title: `${selected.label} Tersalin!`,
                        html: `Data dokumen <b>${esc(docNo)}</b> (${res.total_items} item) berhasil disalin ke clipboard.`,
                        timer: 2600,
                        timerProgressBar: true
                    });
                });
            }

            function loadApprovedRequests() {
                const statusVal = $('#filterStatusExecution').val();
                $('#tbodyApprovedRequests').html(
                    '<tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat dokumen MRP...</td></tr>'
                );

                $.get("{{ route('stock.mrp.request.data') }}", {
                    status: statusVal
                }, function(res) {
                    if (!res.success || !res.data.data || res.data.data.length === 0) {
                        $('#tbodyApprovedRequests').html(
                            '<tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada dokumen MRP yang sesuai filter.</td></tr>'
                        );
                        $('#badgeTotalApproved').text('0 dokumen');
                        return;
                    }

                    $('#badgeTotalApproved').text(`${res.data.data.length} dokumen`);

                    let rows = '';
                    res.data.data.forEach((doc, idx) => {
                        const userName = doc.user ? (doc.user.nama_lengkap || doc.user.username) : '-';
                        const totalItem = doc.items ? doc.items.length : 0;

                        let badgeSap = '<span class="badge bg-secondary">Pending</span>';
                        if (doc.status === 'finished' || doc.status_sap === 'completed') {
                            badgeSap =
                                '<span class="badge bg-success"><i class="mdi mdi-check-all me-1"></i>Completed (Finished)</span>';
                        } else if (doc.status_sap === 'partial') {
                            badgeSap = '<span class="badge bg-info">Partial</span>';
                        }

                        rows += `
                        <tr>
                            <td class="text-center">${idx + 1}</td>
                            <td class="fw-bold text-primary font-monospace">${esc(doc.no_doc)}</td>
                            <td class="text-center">${esc(doc.request_date)}</td>
                            <td>${esc(userName)}</td>
                            <td class="text-center text-uppercase small">${esc(doc.departemen)}</td>
                            <td class="text-center fw-bold">${totalItem} item</td>
                            <td class="text-center">${badgeSap}</td>
                            <td class="text-center text-nowrap">
                                <div class="btn-group btn-group-sm me-1">
                                    <button type="button" class="btn btn-outline-primary dropdown-toggle btnCopySapDropdown" data-bs-toggle="dropdown"
                                        aria-expanded="false" title="Copy format per tab SAP">
                                        <i class="mdi mdi-content-copy"></i> Copy SAP
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li><button type="button" class="dropdown-item btnCopySapMode" data-id="${doc.id}" data-doc="${esc(doc.no_doc)}" data-mode="mrp1">Copy MRP 1</button></li>
                                        <li><button type="button" class="dropdown-item btnCopySapMode" data-id="${doc.id}" data-doc="${esc(doc.no_doc)}" data-mode="mrp2">Copy MRP 2</button></li>
                                        <li><button type="button" class="dropdown-item btnCopySapMode" data-id="${doc.id}" data-doc="${esc(doc.no_doc)}" data-mode="mrp3">Copy MRP 3</button></li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><button type="button" class="dropdown-item btnCopySapMode" data-id="${doc.id}" data-doc="${esc(doc.no_doc)}" data-mode="all">Copy Ringkasan Semua</button></li>
                                    </ul>
                                </div>
                                <button class="btn btn-sm btn-success btnOpenExec" data-data="${encodeURIComponent(JSON.stringify(doc))}" title="Kelola per MID">
                                    <i class="mdi mdi-playlist-check"></i> Kelola Item
                                </button>
                            </td>
                        </tr>
                    `;
                    });

                    $('#tbodyApprovedRequests').html(rows);

                    document.querySelectorAll('#tbodyApprovedRequests .btnCopySapDropdown').forEach(el => {
                        new bootstrap.Dropdown(el, {
                            popperConfig(defaultBsPopperConfig) {
                                return { ...defaultBsPopperConfig, strategy: 'fixed' };
                            }
                        });
                    });
                });
            }

            $('#filterStatusExecution').on('change', function() {
                loadApprovedRequests();
            });

            $('#btnRefreshDocs').on('click', function() {
                loadApprovedRequests();
            });

            // Copy SAP Dropdown di tabel utama
            $(document).on('click', '.btnCopySapMode', function() {
                const id = $(this).data('id');
                const docNo = $(this).data('doc');
                const mode = $(this).data('mode');

                $.get(`{{ url('mrp/wsp-execution/copy-sap') }}/${id}`, function(res) {
                    if (res.success) {
                        handleCopySapResponse(res, mode, docNo);
                    }
                });
            });

            // Copy SAP Dropdown di dalam modal
            $(document).on('click', '.btnModalCopyMode', function() {
                if (!currentDocData) return;
                const mode = $(this).data('mode');
                if (currentSapPayload) {
                    handleCopySapResponse(currentSapPayload, mode, currentDocData.no_doc);
                } else {
                    $.get(`{{ url('mrp/wsp-execution/copy-sap') }}/${currentDocData.id}`, function(res) {
                        if (res.success) {
                            currentSapPayload = res;
                            handleCopySapResponse(res, mode, currentDocData.no_doc);
                        }
                    });
                }
            });

            // Open Modal Execution per MID
            $(document).on('click', '.btnOpenExec', function() {
                currentDocData = JSON.parse(decodeURIComponent($(this).data('data')));
                currentSapPayload = null;
                $('#execDocTitle').text(currentDocData.no_doc);
                $('#execDept').text(currentDocData.departemen.toUpperCase());
                $('#execUser').text(currentDocData.user ? (currentDocData.user.nama_lengkap ||
                    currentDocData.user.username) : '-');

                $('#execItemsBody').html(
                    '<tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Menghitung parameter SAP (MM01/MM02)...</td></tr>'
                );
                $('#modalExecuteDoc').modal('show');

                $.get(`{{ url('mrp/wsp-execution/copy-sap') }}/${currentDocData.id}`, function(res) {
                    if (res.success) {
                        currentSapPayload = res;
                        renderExecItems();
                    }
                });
            });

            function fieldCopyRow(label, val, highlight = false) {
                const rawVal = val === null || val === undefined ? '' : String(val);
                return `
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                        <span class="text-muted">${esc(label)}</span>
                        <div class="d-flex align-items-center gap-2">
                            <span class="font-monospace ${highlight ? 'fw-bold text-primary' : 'fw-semibold'}">${esc(rawVal)}</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1 btnCopyFieldVal" data-val="${esc(rawVal)}" title="Copy ${esc(label)}">
                                <i class="mdi mdi-content-copy" style="font-size: 11px;"></i>
                            </button>
                        </div>
                    </div>
                `;
            }

            function renderExecItems() {
                const items = currentSapPayload?.items || [];
                if (items.length === 0) {
                    $('#execItemsBody').html('<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada item aktif.</td></tr>');
                    return;
                }

                let rows = '';
                items.forEach(it => {
                    const isUpdated = it.status_sap === 'updated';
                    const actionBadge = it.tipe_aksi === 'add'
                        ? '<span class="badge bg-success-subtle text-success">ADD</span>'
                        : (it.tipe_aksi === 'delete'
                            ? '<span class="badge bg-danger-subtle text-danger">DELETE</span>'
                            : '<span class="badge bg-warning-subtle text-warning">REVISE</span>');

                    const tcodeBadge = it.tcode === 'MM01'
                        ? '<span class="badge bg-primary ms-1 font-monospace">MM01</span>'
                        : '<span class="badge bg-info text-dark ms-1 font-monospace">MM02</span>';

                    const statusBadge = isUpdated
                        ? '<span class="badge bg-success"><i class="mdi mdi-check"></i> Selesai ke SAP</span>'
                        : '<span class="badge bg-secondary">Belum Diupdate</span>';

                    const isUpdatedBtn = isUpdated
                        ? ''
                        : `<button class="btn btn-sm btn-primary btnMarkItemCompleted" data-item-id="${it.id}" data-mid="${esc(it.mid)}"><i class="mdi mdi-check me-1"></i> Selesai</button>`;

                    rows += `
                        <tr id="exec_row_${it.id}" class="${isUpdated ? 'table-success bg-opacity-25' : ''}">
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="fw-bold font-monospace text-primary">${esc(it.mid)}</span>
                                    <button type="button" class="btn btn-sm p-0 border-0 text-muted btnCopyFieldVal" data-val="${esc(it.mid)}" title="Copy MID">
                                        <i class="mdi mdi-content-copy" style="font-size: 13px;"></i>
                                    </button>
                                </div>
                                <div class="text-muted small">${esc(it.deskripsi)} (${esc(it.uom)})</div>
                            </td>
                            <td class="text-center text-nowrap">${actionBadge}${tcodeBadge}</td>
                            <td class="text-center">
                                <span class="fw-bold">${fmtNum(it.total_stock)}</span>
                                <div class="text-muted" style="font-size: 11px;">Lain: ${fmtNum(it.other_dept_qty)} + Req: ${fmtNum(it.qty_requirement)}</div>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold text-info">${fmtNum(it.safety_stock)}</span>
                                <button type="button" class="btn btn-sm p-0 border-0 text-muted ms-1 btnCopyFieldVal" data-val="${esc(it.safety_stock)}" title="Copy Safety Stock">
                                    <i class="mdi mdi-content-copy" style="font-size: 13px;"></i>
                                </button>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold text-primary fs-6">${fmtNum(it.max_stock_level)}</span>
                                <button type="button" class="btn btn-sm p-0 border-0 text-muted ms-1 btnCopyFieldVal" data-val="${esc(it.max_stock_level)}" title="Copy Max Stock Level">
                                    <i class="mdi mdi-content-copy" style="font-size: 13px;"></i>
                                </button>
                            </td>
                            <td class="text-center" id="sap_status_col_${it.id}">${statusBadge}</td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary btnToggleSapDetail me-1" data-target="#sap_detail_row_${it.id}" title="Lihat &amp; Copy per Tab MRP 1-3">
                                    <i class="mdi mdi-tab"></i> MRP 1-3
                                </button>
                                ${isUpdatedBtn}
                            </td>
                        </tr>
                        <tr id="sap_detail_row_${it.id}" class="d-none bg-body-tertiary">
                            <td colspan="7" class="p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <ul class="nav nav-pills nav-sm gap-1" role="tablist">
                                        <li class="nav-item"><button type="button" class="nav-link active py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#tab_mrp1_${it.id}">MRP 1</button></li>
                                        <li class="nav-item"><button type="button" class="nav-link py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#tab_mrp2_${it.id}">MRP 2</button></li>
                                        <li class="nav-item"><button type="button" class="nav-link py-1 px-2 small" data-bs-toggle="pill" data-bs-target="#tab_mrp3_${it.id}">MRP 3</button></li>
                                    </ul>
                                    <span class="small text-muted">T-Code SAP: <b class="text-primary font-monospace">${esc(it.tcode)}</b> &bull; Plant: <b class="font-monospace">1006</b></span>
                                </div>
                                <div class="tab-content border rounded p-2 bg-body">
                                    <div class="tab-pane fade show active" id="tab_mrp1_${it.id}">
                                        <div class="row g-3 small">
                                            <div class="col-md-6">
                                                ${fieldCopyRow('Material (MID)', it.mrp1.material, true)}
                                                ${fieldCopyRow('Plant', it.mrp1.plant)}
                                                ${fieldCopyRow('MRP Group', it.mrp1.mrp_group)}
                                                ${fieldCopyRow('MRP Type', it.mrp1.mrp_type)}
                                            </div>
                                            <div class="col-md-6">
                                                ${fieldCopyRow('MRP Controller', it.mrp1.mrp_controller)}
                                                ${fieldCopyRow('Lot Size', it.mrp1.lot_size)}
                                                ${fieldCopyRow('Maximum Stock Level (×6)', it.mrp1.max_stock_level, true)}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="tab_mrp2_${it.id}">
                                        <div class="row g-3 small">
                                            <div class="col-md-6">
                                                ${fieldCopyRow('Procurement Type', it.mrp2.procurement_type)}
                                                ${fieldCopyRow('Storage Loc. for EP', it.mrp2.storage_loc_ep)}
                                            </div>
                                            <div class="col-md-6">
                                                ${fieldCopyRow('SchedMargin Key', it.mrp2.sched_margin_key)}
                                                ${fieldCopyRow('Safety Stock (Total × 3)', it.mrp2.safety_stock, true)}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="tab_mrp3_${it.id}">
                                        <div class="row g-3 small">
                                            <div class="col-md-4">${fieldCopyRow('Period Indicator', it.mrp3.period_indicator)}</div>
                                            <div class="col-md-4">${fieldCopyRow('Strategy Group', it.mrp3.strategy_group)}</div>
                                            <div class="col-md-4">${fieldCopyRow('Availability Check', it.mrp3.availability_check)}</div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    `;
                });

                $('#execItemsBody').html(rows);
            }

            $(document).on('click', '.btnToggleSapDetail', function() {
                const target = $(this).data('target');
                $(target).toggleClass('d-none');
            });

            $(document).on('click', '.btnCopyFieldVal', function() {
                const $btn = $(this);
                const val = $btn.data('val');
                copyTextToClipboard(String(val), () => {
                    const $icon = $btn.find('i');
                    $icon.removeClass('mdi-content-copy').addClass('mdi-check text-success');
                    setTimeout(() => {
                        $icon.removeClass('mdi-check text-success').addClass('mdi-content-copy');
                    }, 1200);
                });
            });

            // Mark Completed per MID
            $(document).on('click', '.btnMarkItemCompleted', function() {
                const itemId = $(this).data('item-id');
                const mid = $(this).data('mid');
                const $btn = $(this);

                Swal.fire({
                    title: 'Konfirmasi Update SAP',
                    text: `Apakah MID ${mid} sudah diinput ke SAP? Sistem akan otomatis mengupdate Data Master MRP.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    confirmButtonText: 'Ya, Tandai Selesai',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        $btn.prop('disabled', true).html(
                            '<span class="spinner-border spinner-border-sm me-1"></span>Proses...'
                        );

                        $.ajax({
                            url: `{{ url('mrp/wsp-execution/mark-completed') }}/${itemId}`,
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(resp) {
                                if (resp.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Berhasil!',
                                        text: resp.message,
                                        timer: 2000,
                                        showConfirmButton: false
                                    });

                                    const it = currentSapPayload?.items?.find(x => x.id == itemId);
                                    if (it) it.status_sap = 'updated';
                                    renderExecItems();
                                    loadApprovedRequests();
                                } else {
                                    Swal.fire('Gagal', resp.message, 'error');
                                    $btn.prop('disabled', false).html(
                                        '<i class="mdi mdi-check me-1"></i> Selesai'
                                    );
                                }
                            },
                            error: function(xhr) {
                                const msg = xhr.responseJSON?.message || 'Gagal memproses.';
                                Swal.fire('Error', msg, 'error');
                                $btn.prop('disabled', false).html(
                                    '<i class="mdi mdi-check me-1"></i> Selesai'
                                );
                            }
                        });
                    }
                });
            });

            // Konfirmasi Selesai Semua (All MID)
            $('#btnModalConfirmAllSap').on('click', function() {
                if (!currentDocData) return;

                Swal.fire({
                    title: 'Konfirmasi Selesai Semua Item?',
                    html: `Seluruh item yang disetujui pada dokumen <b>${esc(currentDocData.no_doc)}</b> akan ditandai selesai ke SAP &amp; Data Master MRP otomatis terupdate.<br><br>Status dokumen akan menjadi <b>Finished</b>.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    confirmButtonText: '<i class="mdi mdi-check-all me-1"></i> Ya, Selesai Semua',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        Swal.fire({
                            title: 'Memproses Eksekusi SAP...',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });

                        $.ajax({
                            url: `{{ url('mrp/wsp-execution/mark-all-completed') }}/${currentDocData.id}`,
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(resp) {
                                Swal.close();
                                if (resp.success) {
                                    Swal.fire('Berhasil!', resp.message, 'success')
                                        .then(() => {
                                            $('#modalExecuteDoc').modal('hide');
                                            loadApprovedRequests();
                                        });
                                } else {
                                    Swal.fire('Gagal', resp.message, 'error');
                                }
                            },
                            error: function(xhr) {
                                Swal.close();
                                const msg = xhr.responseJSON?.message || 'Gagal memproses.';
                                Swal.fire('Error', msg, 'error');
                            }
                        });
                    }
                });
            });

            // Initial Load
            loadApprovedRequests();
        });
    </script>
@endsection
