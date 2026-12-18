@extends('layouts.app')

@section('title', 'Data Inspeksi Sipil (' . ($deptLabel ?? 'Warehouse') . ')')

@section('styles')
    <style>
        .card-soft {
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 12px;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }

        .edit-item-card {
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 10px;
        }

        .edit-item-card.is-ok {
            border-color: rgba(16, 185, 129, 0.5);
            background-color: rgba(16, 185, 129, 0.04);
        }

        .edit-item-card.is-ng {
            border-color: rgba(220, 53, 69, 0.55);
            background-color: rgba(220, 53, 69, 0.05);
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Breadcrumb & Header -->
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0 font-size-18">Data Inspeksi Sipil</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">Maintenance</li>
                                <li class="breadcrumb-item active">Data Inspeksi Sipil</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card card-soft shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">Data Inspeksi Sipil ({{ $deptLabel ?? 'Warehouse' }})</h4>
                        <div class="text-muted small">Daftar laporan inspeksi kondisi bangunan &amp; fasilitas area
                            {{ $deptLabel ?? 'Warehouse' }}</div>
                    </div>
                    <div class="d-flex gap-2">
                        @can('permission', 'mtc-sipil-approval')
                            <a href="{{ route('mtc.sipil.approval.index') }}" class="btn btn-outline-warning btn-sm">
                                <i class="mdi mdi-check-decagram-outline me-1"></i> Halaman Approval
                            </a>
                        @endcan
                        @can('permission', 'mtc-sipil-form')
                            <a href="{{ route('mtc.sipil.form.index') }}" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-plus-circle-outline me-1"></i> Input Inspeksi Baru
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="card-body">
                    {{-- FILTER --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-2">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="filterStartDate">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control" id="filterEndDate">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Area</label>
                            <input type="text" class="form-control" id="filterArea" placeholder="Cari nama area...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status Approval</label>
                            <select class="form-select" id="filterStatus">
                                <option value="">Semua Status</option>
                                <option value="pending">Pending</option>
                                <option value="waiting">Waiting (Proses Approval)</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label d-block">&nbsp;</label>
                            <button type="button" class="btn btn-outline-secondary w-100" id="btnReset">
                                <i class="mdi mdi-restart me-1"></i> Reset
                            </button>
                        </div>
                    </div>

                    {{-- TABLE --}}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" id="tabelSipil">
                            <thead class="table-light">
                                <tr>
                                    <th width="50">No</th>
                                    <th>Tanggal &amp; Waktu</th>
                                    <th>Area &amp; Lokasi</th>
                                    <th>Pelapor</th>
                                    <th>Ringkasan Checklist</th>
                                    <th>Status</th>
                                    <th width="210" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodySipil">
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Memuat data...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                        <div id="paginationInfo" class="small text-muted"></div>
                        <nav>
                            <ul class="pagination pagination-sm mb-0" id="paginationList"></ul>
                        </nav>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL DETAIL --}}
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="detailTitle">Detail Inspeksi Sipil</h5>
                        <small class="text-muted" id="detailSub"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailBody"></div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL TRACKING --}}
    <div class="modal fade" id="modalTracking" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tracking Approval</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="trackingBody"></div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT --}}
    <div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <form id="formEditSipil">
                    <input type="hidden" id="editId">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Edit Inspeksi Sipil</h5>
                            <small class="text-muted" id="editSub"></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="editTanggal" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Waktu Mulai <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="editWaktuMulai" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Waktu Selesai</label>
                                <input type="text" class="form-control" id="editWaktuSelesai">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Area <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="editArea" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Departemen</label>
                                <input type="text" class="form-control" id="editDepartemen" readonly>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Lokasi</label>
                                <input type="text" class="form-control" id="editLokasi">
                            </div>
                        </div>

                        <hr>
                        <h6 class="fw-bold mb-3">Hasil Pemeriksaan Checklist</h6>
                        <div id="editChecklistContainer" class="row g-2"></div>

                        <div class="mt-3">
                            <label class="form-label fw-semibold">Catatan Tambahan</label>
                            <textarea class="form-control" id="editCatatan" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-semibold" id="btnSaveEdit">
                            <i class="mdi mdi-content-save-outline me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const ROUTES = {
                list: "{{ route('mtc.sipil.data.list') }}",
                detailBase: "{{ url('/maintenance/sipil/detail') }}",
                updateBase: "{{ url('/maintenance/sipil/update') }}",
                deleteBase: "{{ url('/maintenance/sipil/delete') }}",
                trackingBase: "{{ url('/maintenance/sipil/tracking') }}",
                downloadBase: "{{ url('/maintenance/sipil/download') }}",
            };

            const PAGE_SIZE = 15;
            let currentPage = 1;
            let filterTimer = null;

            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function statusBadge(status) {
                switch ((status || '').toLowerCase()) {
                    case 'approved':
                        return '<span class="badge bg-success">Approved</span>';
                    case 'waiting':
                        return '<span class="badge bg-info">Waiting</span>';
                    case 'rejected':
                        return '<span class="badge bg-danger">Rejected</span>';
                    default:
                        return '<span class="badge bg-warning text-dark">Pending</span>';
                }
            }

            function formatDate(iso) {
                if (!iso) return '-';
                const d = new Date(iso);
                if (isNaN(d.getTime())) return String(iso).slice(0, 10);
                return d.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            }

            function loadData(page = 1) {
                currentPage = page;
                const start = (page - 1) * PAGE_SIZE;

                $('#tbodySipil').html(
                    '<tr><td colspan="7" class="text-center text-muted py-4">Memuat data...</td></tr>');

                $.ajax({
                    url: ROUTES.list,
                    type: 'GET',
                    data: {
                        start_date: $('#filterStartDate').val(),
                        end_date: $('#filterEndDate').val(),
                        area: $('#filterArea').val(),
                        status: $('#filterStatus').val(),
                        start: start,
                        length: PAGE_SIZE,
                    },
                    success: function(res) {
                        const rows = res?.data || [];
                        const total = res?.recordsTotal || 0;
                        renderTable(rows, start);
                        renderPagination(total, page);
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message ||
                            'Gagal memuat data dari server Engineering.';
                        $('#tbodySipil').html(
                            `<tr><td colspan="7" class="text-center text-danger py-4">${escapeHtml(msg)}</td></tr>`
                        );
                    }
                });
            }

            function renderTable(rows, startIndex) {
                if (!rows.length) {
                    $('#tbodySipil').html(
                        '<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data inspeksi ditemukan.</td></tr>'
                    );
                    return;
                }

                let html = '';
                rows.forEach((row, idx) => {
                    const results = row.checklist_results || row.checklistResults || [];
                    const okCount = results.filter(r => r.status === 'ok').length;
                    const ngCount = results.filter(r => r.status === 'ng').length;
                    const pelapor = row.submitted_by_name || row.created_by?.username || '-';
                    const timeStr = row.waktu_selesai ?
                        `${(row.waktu_mulai || '').slice(0, 5)} - ${(row.waktu_selesai || '').slice(0, 5)}` :
                        ((row.waktu_mulai || '').slice(0, 5) || '-');
                    const isFinalApproved = (row.status || '').toLowerCase() === 'approved';

                    html += `
                        <tr>
                            <td>${startIndex + idx + 1}</td>
                            <td>
                                <div class="fw-semibold">${formatDate(row.tanggal)}</div>
                                <small class="text-muted">${escapeHtml(timeStr)}</small>
                            </td>
                            <td>
                                <div class="fw-semibold">${escapeHtml(row.area || '-')}</div>
                                <small class="text-muted">${escapeHtml(row.lokasi || '-')}</small>
                            </td>
                            <td>${escapeHtml(pelapor)}</td>
                            <td>
                                <span class="badge bg-success-subtle text-success me-1">Ya: ${okCount}</span>
                                <span class="badge bg-danger-subtle text-danger">Tidak: ${ngCount}</span>
                            </td>
                            <td>${statusBadge(row.status)}</td>
                            <td class="text-center text-nowrap">
                                <button type="button" class="btn btn-sm btn-info btn-detail" data-id="${row.id}" title="Detail">
                                    <i class="mdi mdi-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-secondary btn-tracking" data-id="${row.id}" title="Tracking Approval">
                                    <i class="mdi mdi-timeline-check-outline"></i>
                                </button>
                                ${!isFinalApproved ? `
                                            <button type="button" class="btn btn-sm btn-warning btn-edit" data-id="${row.id}" title="Edit">
                                                <i class="mdi mdi-pencil"></i>
                                            </button>
                                        ` : ''}
                                <a href="${ROUTES.downloadBase}/${row.id}" class="btn btn-sm btn-success" title="Download PDF" target="_blank">
                                    <i class="mdi mdi-file-pdf-box"></i>
                                </a>
                                ${!isFinalApproved ? `
                                            <button type="button" class="btn btn-sm btn-danger btn-delete" data-id="${row.id}" title="Hapus">
                                                <i class="mdi mdi-trash-can-outline"></i>
                                            </button>
                                        ` : ''}
                            </td>
                        </tr>
                    `;
                });

                $('#tbodySipil').html(html);
            }

            function renderPagination(total, page) {
                const totalPages = Math.ceil(total / PAGE_SIZE);
                const startItem = total === 0 ? 0 : ((page - 1) * PAGE_SIZE) + 1;
                const endItem = Math.min(page * PAGE_SIZE, total);
                $('#paginationInfo').text(`Menampilkan ${startItem} - ${endItem} dari ${total} data`);

                let html = '';
                if (totalPages > 1) {
                    html += `<li class="page-item ${page <= 1 ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${page - 1}">&laquo;</a>
                    </li>`;
                    for (let p = 1; p <= totalPages; p++) {
                        if (p === 1 || p === totalPages || Math.abs(p - page) <= 2) {
                            html += `<li class="page-item ${p === page ? 'active' : ''}">
                                <a class="page-link" href="#" data-page="${p}">${p}</a>
                            </li>`;
                        }
                    }
                    html += `<li class="page-item ${page >= totalPages ? 'disabled' : ''}">
                        <a class="page-link" href="#" data-page="${page + 1}">&raquo;</a>
                    </li>`;
                }
                $('#paginationList').html(html);
            }

            $(document).on('click', '#paginationList .page-link', function(e) {
                e.preventDefault();
                const page = parseInt($(this).data('page'), 10);
                if (page && page !== currentPage) {
                    loadData(page);
                }
            });

            $('#filterStartDate, #filterEndDate, #filterStatus').on('change', () => loadData(1));
            $('#filterArea').on('input', function() {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(() => loadData(1), 350);
            });

            $('#btnReset').on('click', function() {
                $('#filterStartDate, #filterEndDate, #filterArea, #filterStatus').val('');
                loadData(1);
            });

            // DETAIL
            $(document).on('click', '.btn-detail', function() {
                const id = $(this).data('id');
                $('#detailBody').html(
                    '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>'
                );
                $('#modalDetail').modal('show');

                $.get(`${ROUTES.detailBase}/${id}`, function(res) {
                    const d = res.data;
                    if (!d) return;

                    $('#detailSub').text(`${d.area || '-'} • ${formatDate(d.tanggal)}`);

                    const results = d.checklist_results || d.checklistResults || [];
                    const grouped = {};
                    results.forEach(r => {
                        const grp = r.checklist?.group?.nama_group || 'Checklist';
                        if (!grouped[grp]) grouped[grp] = [];
                        grouped[grp].push(r);
                    });

                    let checklistHtml = '';
                    Object.keys(grouped).forEach(grpName => {
                        checklistHtml += `<h6 class="fw-bold text-primary mt-3 mb-2">${escapeHtml(grpName)}</h6>
                        <table class="table table-sm table-bordered mb-2">
                            <thead class="table-light">
                                <tr><th>Item</th><th>Standar</th><th width="90" class="text-center">Status</th><th>Keterangan</th></tr>
                            </thead><tbody>`;
                        grouped[grpName].forEach(item => {
                            const badge = item.status === 'ok' ?
                                '<span class="badge bg-success">Ya</span>' :
                                '<span class="badge bg-danger">Tidak</span>';
                            checklistHtml += `
                                <tr>
                                    <td class="fw-semibold">${escapeHtml(item.checklist?.label || '-')}</td>
                                    <td class="small text-muted">${escapeHtml(item.checklist?.standar || '-')}</td>
                                    <td class="text-center">${badge}</td>
                                    <td class="small">${escapeHtml(item.keterangan || '-')}</td>
                                </tr>
                            `;
                        });
                        checklistHtml += '</tbody></table>';
                    });

                    $('#detailBody').html(`
                        <table class="table table-sm table-borderless mb-3">
                            <tr><th width="160">Pelapor</th><td>: ${escapeHtml(d.submitted_by_name || d.created_by?.username || '-')}</td></tr>
                            <tr><th>Tanggal</th><td>: ${formatDate(d.tanggal)} (${escapeHtml(d.waktu_mulai || '-')} - ${escapeHtml(d.waktu_selesai || '-')})</td></tr>
                            <tr><th>Area / Lokasi</th><td>: ${escapeHtml(d.area || '-')} / ${escapeHtml(d.lokasi || '-')}</td></tr>
                            <tr><th>Departemen</th><td>: ${escapeHtml(d.departemen || '-')}</td></tr>
                            <tr><th>Status</th><td>: ${statusBadge(d.status)}</td></tr>
                            <tr><th>Catatan</th><td>: ${escapeHtml(d.catatan || '-')}</td></tr>
                        </table>
                        ${checklistHtml || '<div class="text-muted">Tidak ada item checklist.</div>'}
                    `);
                }).fail(function() {
                    $('#detailBody').html(
                        '<div class="alert alert-danger">Gagal memuat detail inspeksi.</div>');
                });
            });

            // TRACKING
            $(document).on('click', '.btn-tracking', function() {
                const id = $(this).data('id');
                $('#trackingBody').html(
                    '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>'
                );
                $('#modalTracking').modal('show');

                $.get(`${ROUTES.trackingBase}/${id}`, function(res) {
                    const list = res.data || [];
                    if (!list.length) {
                        $('#trackingBody').html(
                            '<div class="text-muted text-center py-3">Belum ada data tracking approval.</div>'
                        );
                        return;
                    }

                    let html = '<ul class="list-group">';
                    list.forEach(a => {
                        html += `
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold">Level ${a.level} - ${escapeHtml(a.role)}</div>
                                    <div class="small text-muted">Approver: ${escapeHtml(a.approver || '-')}</div>
                                    ${(a.action_by && (a.status === 'approved' || a.status === 'rejected')) ? `<div class="small text-primary">Diproses oleh: ${escapeHtml(a.action_by)}</div>` : ''}
                                    ${a.catatan ? `<div class="small text-danger mt-1">Catatan: ${escapeHtml(a.catatan)}</div>` : ''}
                                    ${a.action_at ? `<div class="small text-muted">${escapeHtml(a.action_at)}</div>` : ''}
                                </div>
                                ${statusBadge(a.status)}
                            </li>
                        `;
                    });
                    html += '</ul>';
                    $('#trackingBody').html(html);
                }).fail(function() {
                    $('#trackingBody').html(
                        '<div class="alert alert-danger">Gagal memuat tracking approval.</div>');
                });
            });

            // EDIT
            $(document).on('click', '.btn-edit', function() {
                const id = $(this).data('id');
                $('#editChecklistContainer').html(
                    '<div class="col-12 text-center py-3"><div class="spinner-border text-primary"></div></div>'
                );
                $('#modalEdit').modal('show');

                $.get(`${ROUTES.detailBase}/${id}`, function(res) {
                    const d = res.data;
                    if (!d) return;

                    $('#editId').val(d.id);
                    $('#editSub').text(`${d.area || '-'} • ${formatDate(d.tanggal)}`);
                    $('#editTanggal').val((d.tanggal || '').slice(0, 10));
                    $('#editWaktuMulai').val((d.waktu_mulai || '').slice(0, 5));
                    $('#editWaktuSelesai').val((d.waktu_selesai || '').slice(0, 5));
                    $('#editArea').val(d.area || '');
                    $('#editLokasi').val(d.lokasi || '');
                    $('#editDepartemen').val(d.departemen || @json($deptLabel ?? 'Warehouse'));
                    $('#editCatatan').val(d.catatan || '');

                    const results = d.checklist_results || d.checklistResults || [];
                    let html = '';
                    results.forEach(item => {
                        const isOk = item.status === 'ok';
                        const fieldKey = item.checklist?.field_key ||
                            `chk_${item.checklist_id}`;
                        html += `
                            <div class="col-md-6">
                                <div class="edit-item-card ${isOk ? 'is-ok' : 'is-ng'}" data-checklist-id="${item.checklist_id}" data-field-key="${escapeHtml(fieldKey)}" data-label="${escapeHtml(item.checklist?.label || '')}">
                                    <div class="fw-bold mb-1">${escapeHtml(item.checklist?.label || '-')}</div>
                                    <div class="small text-muted mb-2">${escapeHtml(item.checklist?.standar || '')}</div>
                                    <div class="btn-group btn-group-sm w-100 mb-2">
                                        <input type="radio" class="btn-check edit-status-radio" name="edit_chk_${item.checklist_id}" id="edit_ok_${item.checklist_id}" value="ok" ${isOk ? 'checked' : ''}>
                                        <label class="btn btn-outline-success" for="edit_ok_${item.checklist_id}">Ya (Sesuai)</label>
                                        <input type="radio" class="btn-check edit-status-radio" name="edit_chk_${item.checklist_id}" id="edit_ng_${item.checklist_id}" value="ng" ${!isOk ? 'checked' : ''}>
                                        <label class="btn btn-outline-danger" for="edit_ng_${item.checklist_id}">Tidak (Temuan)</label>
                                    </div>
                                    <input type="text" class="form-control form-control-sm edit-ket-input" value="${escapeHtml(item.keterangan || '')}" placeholder="Keterangan...">
                                </div>
                            </div>
                        `;
                    });
                    $('#editChecklistContainer').html(html);
                });
            });

            $(document).on('change', '.edit-status-radio', function() {
                const $card = $(this).closest('.edit-item-card');
                $card.removeClass('is-ok is-ng').addClass($(this).val() === 'ok' ? 'is-ok' : 'is-ng');
            });

            $('#formEditSipil').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editId').val();
                const checklists = [];
                let missingNg = [];

                $('.edit-item-card').each(function() {
                    const $card = $(this);
                    const status = $card.find('.edit-status-radio:checked').val() || 'ok';
                    const ket = ($card.find('.edit-ket-input').val() || '').trim();
                    if (status === 'ng' && ket === '') {
                        missingNg.push($card.data('label'));
                    }
                    checklists.push({
                        checklist_id: $card.data('checklist-id'),
                        field_key: $card.data('field-key'),
                        status: status,
                        keterangan: ket || null,
                    });
                });

                if (missingNg.length) {
                    Swal.fire('Keterangan Wajib',
                        `Isi keterangan untuk item Tidak: ${missingNg.join(', ')}`, 'warning');
                    return;
                }

                $('#btnSaveEdit').prop('disabled', true);
                $.ajax({
                    url: `${ROUTES.updateBase}/${id}`,
                    type: 'POST',
                    contentType: 'application/json',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    },
                    data: JSON.stringify({
                        tanggal: $('#editTanggal').val(),
                        waktu_mulai: $('#editWaktuMulai').val(),
                        waktu_selesai: $('#editWaktuSelesai').val() || null,
                        area: $('#editArea').val(),
                        lokasi: $('#editLokasi').val() || null,
                        departemen: $('#editDepartemen').val(),
                        catatan: $('#editCatatan').val() || null,
                        checklists: checklists,
                    }),
                    success: function(res) {
                        $('#modalEdit').modal('hide');
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: res.message,
                            timer: 1400,
                            showConfirmButton: false
                        });
                        loadData(currentPage);
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message ||
                            'Gagal memperbarui data.', 'error');
                    },
                    complete: function() {
                        $('#btnSaveEdit').prop('disabled', false);
                    }
                });
            });

            // DELETE
            $(document).on('click', '.btn-delete', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data inspeksi?',
                    text: 'Data yang dihapus tidak dapat dikembalikan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: `${ROUTES.deleteBase}/${id}`,
                        type: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Terhapus',
                                text: res.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                            loadData(currentPage);
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message ||
                                'Gagal menghapus data.', 'error');
                        }
                    });
                });
            });

            loadData(1);
        });
    </script>
@endsection
