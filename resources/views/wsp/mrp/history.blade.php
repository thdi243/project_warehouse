@extends('layouts.app')

@section('title', '| Riwayat Pengajuan MRP Sparepart')

@section('styles')
    <style>
        .badge-status {
            font-size: 11px;
            padding: 5px 10px;
            font-weight: 600;
            border-radius: 4px;
        }

        /* Menghilangkan seluruh garis vertikal timeline bawaan template pada modal */
        #modalTrackingApproval .modal-body::before,
        #modalTrackingApproval .modal-body::after,
        #modalTrackingApproval #trackingTimelineContent::before,
        #modalTrackingApproval #trackingTimelineContent::after,
        #modalTrackingApproval .tracking-approval-list::before,
        #modalTrackingApproval .tracking-approval-list::after,
        .tracking-approval-list::before,
        .tracking-approval-list::after,
        .timeline::before,
        .timeline::after {
            display: none !important;
            content: none !important;
            width: 0 !important;
            height: 0 !important;
            border: none !important;
            background: none !important;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0 font-size-18">Riwayat Pengajuan MRP Sparepart</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="javascript: void(0);">WSP</a></li>
                                <li class="breadcrumb-item">MRP</li>
                                <li class="breadcrumb-item active">Riwayat Pengajuan</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Pengajuan Baru & Quick Stats -->
            <div class="row mb-3">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <p class="text-muted mb-0 small">
                        Daftar seluruh dokumen pengajuan kuota MRP sparepart (Add, Revise, Delete) yang telah diajukan.
                    </p>
                    <a href="{{ route('stock.mrp.request') }}" class="btn btn-primary btn-sm">
                        <i class="mdi mdi-plus-circle me-1"></i> Buat Pengajuan Baru
                    </a>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pencarian Dokumen / MID</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="mdi mdi-magnify"></i></span>
                                <input type="text" id="filterSearch" class="form-control"
                                    placeholder="Cari No Dokumen / MID...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Status Dokumen</label>
                            <select id="filterStatus" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="pending">Pending Approval</option>
                                <option value="approved">Approved</option>
                                <option value="finished">Finished (Selesai SAP)</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Departemen</label>
                            <select id="filterDepartemen" class="form-select">
                                <option value="">Semua Departemen</option>
                                @foreach ($departemens as $dept)
                                    <option value="{{ $dept }}"
                                        {{ $currentUser->departemen == $dept ? 'selected' : '' }}>
                                        {{ strtoupper(str_replace('_', ' ', $dept)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 text-end">
                            <button class="btn btn-outline-secondary w-100" id="btnResetFilter">
                                <i class="mdi mdi-refresh me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Table Card -->
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0" id="tableMrpRequests">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th width="5%">No</th>
                                    <th class="text-start">No Dokumen</th>
                                    <th class="text-start">Tanggal</th>
                                    <th class="text-start">Pemohon</th>
                                    <th>Departemen</th>
                                    <th>Total Item</th>
                                    <th title="Klik status level untuk melihat tracking approval">Status Approval <i
                                            class="mdi mdi-information-outline text-primary"></i></th>
                                    <th>Status SAP</th>
                                    <th width="12%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyMrpRequests">
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">Memuat data riwayat MRP...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="small text-muted" id="paginationInfo">Menampilkan 0 data</div>
                        <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Request -->
    <div class="modal fade" id="modalDetailRequest" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">
                        <i class="mdi mdi-information-outline me-1 text-primary"></i> Detail Dokumen: <span id="detailNoDoc"
                            class="text-primary fw-bold font-monospace"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div id="detailHeaderInfo" class="mb-3 small"></div>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm align-middle mb-3">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th>MID</th>
                                    <th>Deskripsi Barang</th>
                                    <th>UoM</th>
                                    <th>Aksi</th>
                                    <th>Qty As Is</th>
                                    <th>Qty Requirement</th>
                                    <th>Status Item</th>
                                    <th>Status SAP</th>
                                </tr>
                            </thead>
                            <tbody id="detailItemsBody"></tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold small mb-2"><i class="mdi mdi-draw me-1"></i> Alur Approval Dokumen:</h6>
                    <div id="detailApprovalsList" class="border rounded p-2 bg-light small"></div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tracking Approval -->
    <div class="modal fade" id="modalTrackingApproval" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title">
                        <i class="mdi mdi-timeline-clock-outline me-1 text-primary"></i> Tracking Approval: <span
                            id="trackingNoDoc" class="text-primary fw-bold font-monospace"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div id="trackingTimelineContent"></div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let currentPage = 1;
            let requestHistoryData = [];

            function loadRequestHistory(page = 1) {
                currentPage = page;
                const search = $('#filterSearch').val();
                const status = $('#filterStatus').val();
                const departemen = $('#filterDepartemen').val();

                $('#tbodyMrpRequests').html(`
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <span class="spinner-border spinner-border-sm me-1"></span> Memuat data pengajuan...
                        </td>
                    </tr>
                `);

                $.ajax({
                    url: "{{ route('stock.mrp.request.data') }}",
                    type: 'GET',
                    data: {
                        page: page,
                        search: search,
                        status: status,
                        departemen: departemen
                    },
                    success: function(res) {
                        if (res.success && res.data.data.length > 0) {
                            requestHistoryData = res.data.data;
                            let html = '';
                            const startNo = (res.data.current_page - 1) * res.data.per_page;

                            res.data.data.forEach((row, idx) => {
                                // Status Approval Badge (Level 1 s.d. Level 5)
                                let badgeStatus = '';
                                if (row.status === 'finished') {
                                    badgeStatus =
                                        `<span class="badge bg-success-subtle text-success border border-success p-2 btnOpenTracking" data-id="${row.id}" style="cursor: pointer;" title="Klik untuk melihat tracking approval"><i class="mdi mdi-check-all me-1"></i>Level 5</span>`;
                                } else if (row.status === 'rejected') {
                                    const rej = (row.approvals || []).find(a => a.status ===
                                        'rejected');
                                    const rejLevel = rej ? rej.level : 2;
                                    badgeStatus =
                                        `<span class="badge bg-danger-subtle text-danger border border-danger p-2 btnOpenTracking" data-id="${row.id}" style="cursor: pointer;" title="Klik untuk melihat tracking approval"><i class="mdi mdi-close-circle me-1"></i>Level ${rejLevel} (Ditolak)</span>`;
                                } else if (row.status === 'approved') {
                                    // Sudah selesai approval hierarki s.d. Level 4, menunggu eksekusi SAP (WSP)
                                    badgeStatus =
                                        `<span class="badge bg-primary-subtle text-primary border border-primary p-2 btnOpenTracking" data-id="${row.id}" style="cursor: pointer;" title="Klik untuk melihat tracking approval"><i class="mdi mdi-check-circle me-1"></i>Level 4</span>`;
                                } else {
                                    const currentPending = (row.approvals || []).slice().sort((
                                        a, b) => a.level - b.level).find(a => a.status ===
                                        'pending');
                                    const levelNum = currentPending ? currentPending.level : 2;
                                    badgeStatus =
                                        `<span class="badge bg-warning-subtle text-warning border border-warning p-2 btnOpenTracking" data-id="${row.id}" style="cursor: pointer;" title="Klik untuk melihat tracking approval"><i class="mdi mdi-clock-outline me-1"></i>Level ${levelNum}</span>`;
                                }

                                // Status SAP Badge
                                let sapStatusBadge = '';
                                if (row.status === 'finished' || row.status_sap ===
                                    'completed') {
                                    sapStatusBadge =
                                        `<span class="badge bg-success-subtle text-success border border-success p-2"><i class="mdi mdi-check-all me-1"></i>Selesai SAP</span>`;
                                } else if (row.status_sap === 'partial') {
                                    sapStatusBadge =
                                        `<span class="badge bg-info-subtle text-info border border-info p-2">Sebagian SAP</span>`;
                                } else {
                                    sapStatusBadge =
                                        `<span class="badge bg-light text-muted border p-2">Belum Selesai</span>`;
                                }

                                const canDelete = (row.status === 'pending' || row.status ===
                                        'draft') &&
                                    (row.user_id == "{{ $currentUser->id }}" ||
                                        "{{ $currentUser->hasRole('admin') }}" == "1");

                                const btnCanDelete = canDelete ? `
                                                    <button class="btn btn-outline-danger btn-sm btnDeleteReq" data-id="${row.id}" data-doc="${row.no_doc}" title="Batalkan Pengajuan">
                                                        <i class="mdi mdi-trash-can"></i>
                                                    </button>
                                                ` : '';

                                const actionBtn = `
                                    <div class="d-flex align-items-center justify-content-center gap-2 text-nowrap">
                                        <button class="btn btn-outline-primary btn-sm btnDetail" data-json='${JSON.stringify(row)}' title="Detail Dokumen">
                                            <i class="mdi mdi-eye"></i> Detail
                                        </button>
                                        ${btnCanDelete}
                                    </div>
                                `;

                                const departemenText = row.departemen ?
                                    `<span class="fw-bold">${row.departemen.replace(/_/g, ' ').toUpperCase()}</span>` :
                                    '';
                                const bagianText = row.bagian ?
                                    `<br><span class="text-muted fs-10 text-capitalize">${row.bagian.replace(/_/g, ' ').toLowerCase().replace(/\b\w/g, l => l.toUpperCase())}</span>` :
                                    '';

                                html += `
                                    <tr>
                                        <td class="text-center">${startNo + idx + 1}</td>
                                        <td><strong class="font-monospace text-primary">${row.no_doc}</strong></td>
                                        <td class="text-start">${row.request_date}</td>
                                        <td>${row.user ? (row.user.nama_lengkap || row.user.username) : '-'}</td>
                                        <td class="text-center">${departemenText} ${bagianText}</td>
                                        <td class="text-center">${row.items ? row.items.length : 0}</td>
                                        <td class="text-center">${badgeStatus}</td>
                                        <td class="text-center">${sapStatusBadge}</td>
                                        <td class="text-center">${actionBtn}</td>
                                    </tr>
                                `;
                            });

                            $('#tbodyMrpRequests').html(html);
                            renderPagination(res.data);
                        } else {
                            $('#tbodyMrpRequests').html(`
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="mdi mdi-file-outline fs-3 d-block mb-1"></i> Tidak ada riwayat pengajuan MRP.
                                </td>
                            </tr>
                        `);
                            $('#paginationInfo').text('Menampilkan 0 data');
                            $('#paginationLinks').empty();
                        }
                    },
                    error: function() {
                        $('#tbodyMrpRequests').html(`
                        <tr>
                            <td colspan="9" class="text-center py-4 text-danger">Gagal memuat data. Silakan coba lagi.</td>
                        </tr>
                    `);
                    }
                });
            }

            function renderPagination(data) {
                $('#paginationInfo').text(
                    `Menampilkan ${data.from || 0} sampai ${data.to || 0} dari total ${data.total} data`);
                let paginationHtml = '';

                if (data.last_page > 1) {
                    paginationHtml += `
                        <li class="page-item ${data.current_page === 1 ? 'disabled' : ''}">
                            <a class="page-link" href="javascript:void(0)" data-page="${data.current_page - 1}">Sebelumnya</a>
                        </li>
                    `;

                    for (let i = 1; i <= data.last_page; i++) {
                        if (i === 1 || i === data.last_page || (i >= data.current_page - 2 && i <= data
                                .current_page + 2)) {
                            paginationHtml += `
                                <li class="page-item ${i === data.current_page ? 'active' : ''}">
                                    <a class="page-link" href="javascript:void(0)" data-page="${i}">${i}</a>
                                </li>
                            `;
                        } else if (i === data.current_page - 3 || i === data.current_page + 3) {
                            paginationHtml +=
                                `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                        }
                    }

                    paginationHtml += `
                        <li class="page-item ${data.current_page === data.last_page ? 'disabled' : ''}">
                            <a class="page-link" href="javascript:void(0)" data-page="${data.current_page + 1}">Berikutnya</a>
                        </li>
                    `;
                }

                $('#paginationLinks').html(paginationHtml);
            }

            $(document).on('click', '#paginationLinks .page-link', function(e) {
                e.preventDefault();
                const page = $(this).data('page');
                if (page) loadRequestHistory(page);
            });

            $('#filterSearch, #filterStatus, #filterDepartemen').on('change keyup', function() {
                clearTimeout(window.filterDelay);
                window.filterDelay = setTimeout(() => {
                    loadRequestHistory(1);
                }, 300);
            });

            $('#btnResetFilter').on('click', function() {
                $('#filterSearch').val('');
                $('#filterStatus').val('');
                $('#filterDepartemen').val("{{ $currentUser->departemen ?? '' }}");
                loadRequestHistory(1);
            });

            // Modal Detail
            $(document).on('click', '.btnDetail', function() {
                const data = $(this).data('json');
                $('#detailNoDoc').text(data.no_doc);

                const bagianDetail = data.bagian ?
                    ` <span class="text-muted fw-normal text-capitalize">(${data.bagian.replace(/_/g, ' ').toLowerCase().replace(/\b\w/g, l => l.toUpperCase())})</span>` :
                    '';

                $('#detailHeaderInfo').html(`
                    <div class="row g-2 p-2 bg-light rounded border mb-2">
                        <div class="col-md-3"><strong>Tanggal:</strong> ${data.request_date}</div>
                        <div class="col-md-3"><strong>Pemohon:</strong> ${data.user ? (data.user.nama_lengkap || data.user.username) : '-'}</div>
                        <div class="col-md-3"><strong>Departemen:</strong> ${data.departemen.toUpperCase()}${bagianDetail}</div>
                        <div class="col-md-3"><strong>Status:</strong> ${data.status.toUpperCase()}</div>
                        <div class="col-12 mt-1"><strong>Catatan:</strong> ${data.catatan || '-'}</div>
                    </div>
                `);

                let itemsHtml = '';
                if (data.items && data.items.length > 0) {
                    data.items.forEach(it => {
                        let actionBadge = '';
                        if (it.tipe_aksi === 'add') actionBadge =
                            '<span class="badge bg-success">Add</span>';
                        else if (it.tipe_aksi === 'delete') actionBadge =
                            '<span class="badge bg-danger">Delete</span>';
                        else actionBadge = '<span class="badge bg-primary">Revise</span>';

                        let sapItemBadge = it.is_sap_completed ?
                            `<span class="badge bg-success"><i class="mdi mdi-check"></i> Selesai SAP</span>` :
                            `<span class="badge bg-light text-muted border">Belum</span>`;

                        let statusItemBadge = '';
                        if (it.status === 'approved') {
                            statusItemBadge =
                                '<span class="badge bg-success"><i class="mdi mdi-check"></i> Disetujui</span>';
                        } else if (it.status === 'rejected') {
                            statusItemBadge =
                                '<span class="badge bg-danger"><i class="mdi mdi-close"></i> Ditolak</span>';
                        } else {
                            statusItemBadge =
                                '<span class="badge bg-warning text-dark"><i class="mdi mdi-clock-outline"></i> Menunggu</span>';
                        }

                        itemsHtml += `
                            <tr class="${it.status === 'rejected' ? 'table-danger' : ''}">
                                <td class="font-monospace fw-bold">${it.mid}</td>
                                <td>${it.deskripsi}</td>
                                <td class="text-center">${it.uom}</td>
                                <td class="text-center">${actionBadge}</td>
                                <td class="text-end">${it.qty_as_is}</td>
                                <td class="text-end fw-bold text-primary">${it.qty_requirement}</td>
                                <td class="text-center">${statusItemBadge}</td>
                                <td class="text-center">${sapItemBadge}</td>
                            </tr>
                        `;
                    });
                } else {
                    itemsHtml =
                        `<tr><td colspan="8" class="text-center text-muted">Tidak ada item</td></tr>`;
                }
                $('#detailItemsBody').html(itemsHtml);

                let appHtml = '';
                if (data.approvals && data.approvals.length > 0) {
                    data.approvals.forEach(ap => {
                        let st =
                            '<span class="badge bg-warning"><i class="mdi mdi-clock-outline"></i> Menunggu</span>';
                        if (ap.status === 'approved') {
                            if (ap.catatan && ap.catatan.includes('Auto Approved')) {
                                st =
                                    '<span class="badge bg-success"><i class="mdi mdi-robot"></i> Auto Approved</span>';
                            } else {
                                st =
                                    '<span class="badge bg-success"><i class="mdi mdi-check"></i> Disetujui</span>';
                            }
                        } else if (ap.status === 'rejected') {
                            st =
                                '<span class="badge bg-danger"><i class="mdi mdi-close"></i> Ditolak</span>';
                        }

                        const approverName = ap.approver ? (ap.approver.nama_lengkap || ap.approver
                            .username) : 'Approver';

                        appHtml += `
                            <div class="py-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong class="text-primary">Level ${ap.level}</strong> &bull; <b class="text-dark">${ap.role_name}</b>
                                        <span class="text-muted ms-1">(${approverName})</span>
                                    </div>
                                    <div>
                                        ${st}
                                        ${ap.action_at ? `<small class="text-muted ms-2">${ap.action_at}</small>` : ''}
                                    </div>
                                </div>
                                ${ap.catatan ? `<div class="small text-muted mt-1 ms-2"><i class="mdi mdi-comment-text-outline"></i> <em>${ap.catatan}</em></div>` : ''}
                            </div>
                        `;
                    });
                } else {
                    appHtml = `<div class="text-muted text-center py-2">Belum ada alur approval</div>`;
                }
                $('#detailApprovalsList').html(appHtml);

                $('#modalDetailRequest').modal('show');
            });

            // Delete Request
            $(document).on('click', '.btnDeleteReq', function() {
                const id = $(this).data('id');
                const doc = $(this).data('doc');

                Swal.fire({
                    title: 'Batalkan Pengajuan?',
                    text: `Apakah Anda yakin ingin membatalkan pengajuan ${doc}? Tindakan ini tidak dapat dikembalikan.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Ya, Batalkan',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('mrp/request/delete') }}/${id}`,
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(res) {
                                if (res.success) {
                                    Swal.fire('Berhasil', res.message, 'success');
                                    loadRequestHistory(currentPage);
                                } else {
                                    Swal.fire('Gagal', res.message, 'error');
                                }
                            },
                            error: function() {
                                Swal.fire('Error',
                                    'Terjadi kesalahan sistem saat membatalkan dokumen.',
                                    'error');
                            }
                        });
                    }
                });
            });

            // Tracking Approval Timeline Modal
            window.openApprovalTracking = function(docId) {
                const doc = requestHistoryData.find(d => d.id === docId);
                if (!doc) return;

                $('#trackingNoDoc').text(doc.no_doc);

                const approvals = (doc.approvals || []).slice().sort((a, b) => a.level - b.level);
                let html = '<div class="tracking-approval-list p-2">';

                approvals.forEach((ap, idx) => {
                    let isDone = ap.status === 'approved';
                    let isRej = ap.status === 'rejected';
                    let isAuto = ap.catatan && ap.catatan.includes('Auto Approved');

                    let iconClass = isDone ? 'mdi-check-circle text-success' : (isRej ?
                        'mdi-close-circle text-danger' : 'mdi-clock-outline text-warning');
                    let badgeClass = isDone ? 'bg-success' : (isRej ? 'bg-danger' :
                        'bg-warning text-dark');
                    let statusLabel = isAuto ? 'Auto Approved' : (isDone ? 'Disetujui' : (isRej ?
                        'Ditolak' : 'Menunggu'));

                    let approverName = ap.approver ? (ap.approver.nama_lengkap || ap.approver
                        .username) : '-';
                    let actionTime = ap.action_at || 'Belum diproses';

                    let ttdHtml = '';
                    if (ap.ttd && isDone && !isAuto) {
                        let ttdUrl = ap.ttd.startsWith('data:image') || ap.ttd.startsWith('http') ? ap
                            .ttd : `{{ asset('storage') }}/${ap.ttd}`;
                        ttdHtml =
                            `<div class="mt-2"><img src="${ttdUrl}" alt="TTD" style="max-height: 45px; max-width: 140px;" class="border rounded p-1 bg-white" onerror="this.onerror=null; this.parentElement.innerHTML='<span class=\\'badge bg-light text-muted border\\'><i class=\\'mdi mdi-draw me-1\\'></i>TTD Terlampir</span>';"></div>`;
                    }

                    html += `
                        <div class="d-flex align-items-start mb-3 pb-3 ${idx < approvals.length - 1 ? 'border-bottom' : ''}">
                            <div class="me-3 mt-1">
                                <i class="mdi ${iconClass} fs-3"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold fs-6 text-dark">Level ${ap.level} - ${ap.role_name}</span>
                                    <span class="badge ${badgeClass}">${statusLabel}</span>
                                </div>
                                <div class="small text-muted mb-1">
                                    <i class="mdi mdi-account me-1"></i><b>${approverName}</b>
                                    <span class="mx-1">•</span>
                                    <i class="mdi mdi-calendar-clock me-1"></i>${actionTime}
                                </div>
                                ${ap.catatan ? `<div class="small bg-light p-2 rounded border mt-1 text-dark"><i>"${ap.catatan}"</i></div>` : ''}
                                ${ttdHtml}
                            </div>
                        </div>
                    `;
                });

                html += '</div>';

                $('#trackingTimelineContent').html(html);
                $('#modalTrackingApproval').modal('show');
            };

            $(document).on('click', '.btnOpenTracking', function() {
                const docId = $(this).data('id');
                openApprovalTracking(docId);
            });

            // Inisialisasi
            loadRequestHistory(1);
        });
    </script>
@endsection
