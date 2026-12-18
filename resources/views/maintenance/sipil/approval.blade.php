@extends('layouts.app')

@section('title', 'Approval Inspeksi Sipil (' . ($deptLabel ?? 'Warehouse') . ')')

@section('styles')
    <style>
        .card-soft {
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 12px;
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
                        <h4 class="mb-sm-0 font-size-18">Approval Inspeksi Sipil</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">Mtc Sipil</li>
                                <li class="breadcrumb-item active">Approval Inspeksi Sipil</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card card-soft shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">Approval Inspeksi Sipil ({{ $deptLabel ?? 'Warehouse' }})</h4>
                        <p class="text-muted small mb-0">Daftar laporan inspeksi sipil area {{ $deptLabel ?? 'Warehouse' }} yang menunggu
                            persetujuan Anda</p>
                    </div>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-primary status-tab active" data-status="pending">
                            Pending Approval
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary status-tab" data-status="approved">
                            Approved
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary status-tab" data-status="rejected">
                            Rejected
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2" id="toolbarPending">
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="btnSelectAll">
                            <i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i> Pilih Semua
                        </button>

                        <div class="d-flex gap-2 d-none" id="massActionArea">
                            <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" id="btnMassReject">
                                <i class="mdi mdi-close-circle-outline me-1"></i> Reject Terpilih (<span
                                    id="checkedCount">0</span>)
                            </button>
                            <button type="button" class="btn btn-success btn-sm rounded-pill px-3" id="btnMassApprove">
                                <i class="mdi mdi-check-decagram me-1"></i> Approve Terpilih (<span
                                    id="checkedCountApprove">0</span>)
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th width="40"><input type="checkbox" id="checkAll" class="form-check-input"></th>
                                    <th width="50">No</th>
                                    <th>Tipe</th>
                                    <th>Tanggal &amp; Waktu</th>
                                    <th>Area &amp; Lokasi</th>
                                    <th>Pelapor</th>
                                    <th>Level / Role</th>
                                    <th>Temuan (NG)</th>
                                    <th>Status</th>
                                    <th width="220" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyApproval">
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">Memuat data approval...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL REVIEW DETAIL --}}
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Detail Inspeksi Sipil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const ROUTES = {
                list: "{{ route('mtc.sipil.approval.list') }}",
                detailBase: "{{ url('/maintenance/sipil/approval/detail') }}",
                approveBase: "{{ url('/maintenance/sipil/approval/approve') }}",
                rejectBase: "{{ url('/maintenance/sipil/approval/reject') }}",
                massApprove: "{{ route('mtc.sipil.approval.mass-approve') }}",
                massReject: "{{ route('mtc.sipil.approval.mass-reject') }}",
            };

            let activeStatus = 'pending';

            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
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

            function statusBadge(status) {
                switch ((status || '').toLowerCase()) {
                    case 'approved':
                        return '<span class="badge bg-success">Approved</span>';
                    case 'rejected':
                        return '<span class="badge bg-danger">Rejected</span>';
                    default:
                        return '<span class="badge bg-warning text-dark">Pending</span>';
                }
            }

            function updateMassSelectionUI() {
                const count = $('.row-checkbox:checked').length;
                $('#checkedCount, #checkedCountApprove').text(count);
                if (count > 0 && activeStatus === 'pending') {
                    $('#massActionArea').removeClass('d-none');
                } else {
                    $('#massActionArea').addClass('d-none');
                }
            }

            function loadApprovals() {
                $('#checkAll').prop('checked', false);
                updateMassSelectionUI();
                $('#toolbarPending').toggleClass('d-none', activeStatus !== 'pending');
                $('#tbodyApproval').html(
                    '<tr><td colspan="10" class="text-center text-muted py-4">Memuat data approval...</td></tr>'
                );

                $.get(ROUTES.list, {
                    status: activeStatus
                }, function(res) {
                    const list = res?.data || [];
                    if (!list.length) {
                        $('#tbodyApproval').html(`
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">
                                    <i class="mdi mdi-check-circle-outline fs-3 d-block mb-1"></i>
                                    <strong>Tidak ada data ${escapeHtml(activeStatus)}</strong>
                                </td>
                            </tr>
                        `);
                        return;
                    }

                    let html = '';
                    list.forEach((ap, idx) => {
                        const main = ap.main || {};
                        const isTeknisi = main.jenis_mtc === 'Sipil';
                        const tipeBadge = isTeknisi ?
                            '<span class="badge bg-primary-subtle text-primary">Sipil Teknisi</span>' :
                            '<span class="badge bg-info-subtle text-info">Sipil User</span>';
                        const results = main.checklist_results || main.checklistResults || [];
                        let ngCount = results.filter(r => r.status === 'ng').length;
                        if (!results.length && main.sipil) {
                            const legacyKeys = ['plumbing', 'plafon', 'lantai', 'dinding',
                                'jendela', 'pintu', 'rooling_fast_door'
                            ];
                            ngCount = legacyKeys.filter(k => main.sipil[k] === false || main.sipil[
                                k] === 0).length;
                        }
                        const pelapor = main.submitted_by_name || main.created_by?.username || '-';
                        const waktu = main.waktu_selesai ?
                            `${(main.waktu_mulai || '').slice(0, 5)} - ${(main.waktu_selesai || '').slice(0, 5)}` :
                            ((main.waktu_mulai || '').slice(0, 5) || '-');

                        html += `
                            <tr>
                                <td>
                                    ${activeStatus === 'pending' ? `<input type="checkbox" class="form-check-input row-checkbox" value="${ap.id}">` : ''}
                                </td>
                                <td>${idx + 1}</td>
                                <td>${tipeBadge}</td>
                                <td>
                                    <div class="fw-semibold">${formatDate(main.tanggal)}</div>
                                    <small class="text-muted">${escapeHtml(waktu)}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold">${escapeHtml(main.area || '-')}</div>
                                    <small class="text-muted">${escapeHtml(main.lokasi || '-')}</small>
                                </td>
                                <td>${escapeHtml(pelapor)}</td>
                                <td><span class="badge bg-info-subtle text-info text-uppercase">Lvl ${ap.level} (${escapeHtml(ap.role)})</span></td>
                                <td>
                                    ${ngCount > 0
                                        ? `<span class="badge bg-danger">${ngCount} Temuan</span>`
                                        : '<span class="badge bg-success-subtle text-success">0 Temuan</span>'}
                                </td>
                                <td>
                                    ${statusBadge(ap.status)}
                                    ${ap.external_action_by_name ? `<div class="small text-muted mt-1">Oleh: ${escapeHtml(ap.external_action_by_name)}</div>` : ''}
                                </td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-info btn-detail" data-main-id="${ap.mtc_main_id}">
                                        <i class="mdi mdi-eye"></i> Review
                                    </button>
                                    ${activeStatus === 'pending' ? `
                                                        <button type="button" class="btn btn-sm btn-success btn-approve" data-id="${ap.id}">
                                                            <i class="mdi mdi-check"></i> Approve
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger btn-reject" data-id="${ap.id}">
                                                            <i class="mdi mdi-close"></i> Reject
                                                        </button>
                                                    ` : ''}
                                </td>
                            </tr>
                        `;
                    });
                    $('#tbodyApproval').html(html);
                }).fail(function(xhr) {
                    const msg = xhr.responseJSON?.message ||
                        'Gagal memuat data approval dari server Engineering.';
                    $('#tbodyApproval').html(
                        `<tr><td colspan="10" class="text-center text-danger py-4">${escapeHtml(msg)}</td></tr>`
                    );
                });
            }

            $('.status-tab').on('click', function() {
                $('.status-tab').removeClass('btn-primary active').addClass('btn-outline-primary');
                $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
                activeStatus = $(this).data('status');
                loadApprovals();
            });

            $('#checkAll').on('change', function() {
                $('.row-checkbox').prop('checked', $(this).prop('checked'));
                updateMassSelectionUI();
            });

            $('#btnSelectAll').on('click', function() {
                const allChecked = $('.row-checkbox').length > 0 && $('.row-checkbox:checked').length === $(
                    '.row-checkbox').length;
                $('.row-checkbox').prop('checked', !allChecked);
                $('#checkAll').prop('checked', !allChecked);
                updateMassSelectionUI();
            });

            $(document).on('change', '.row-checkbox', updateMassSelectionUI);

            // REVIEW DETAIL
            $(document).on('click', '.btn-detail', function() {
                const mainId = $(this).data('main-id');
                $('#detailContent').html(
                    '<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>'
                );
                $('#modalDetail').modal('show');

                $.get(`${ROUTES.detailBase}/${mainId}`, function(res) {
                    const d = res.data;
                    if (!d) return;

                    const isTeknisi = d.jenis_mtc === 'Sipil';
                    const results = d.checklist_results || d.checklistResults || [];
                    let checklistHtml = '';

                    if (results.length) {
                        const grouped = {};
                        results.forEach(r => {
                            const grp = r.checklist?.group?.nama_group || 'Checklist';
                            if (!grouped[grp]) grouped[grp] = [];
                            grouped[grp].push(r);
                        });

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
                    } else if (d.sipil) {
                        const legacyFields = [
                            ['plumbing', 'Plumbing'],
                            ['plafon', 'Plafon'],
                            ['lantai', 'Lantai'],
                            ['dinding', 'Dinding'],
                            ['jendela', 'Jendela'],
                            ['pintu', 'Pintu'],
                            ['rooling_fast_door', 'Rooling / Fast Door'],
                        ];
                        checklistHtml +=
                            `<h6 class="fw-bold text-primary mt-3 mb-2">Checklist Sipil</h6>
                        <table class="table table-sm table-bordered mb-2">
                            <thead class="table-light"><tr><th>Item</th><th width="100" class="text-center">Status</th></tr></thead><tbody>`;
                        legacyFields.forEach(([key, label]) => {
                            const val = d.sipil[key];
                            const badge = val === null || val === undefined ?
                                '<span class="badge bg-secondary">No Check</span>' :
                                (val ? '<span class="badge bg-success">OK</span>' :
                                    '<span class="badge bg-danger">NG</span>');
                            checklistHtml +=
                                `<tr><td class="fw-semibold">${label}</td><td class="text-center">${badge}</td></tr>`;
                        });
                        checklistHtml += '</tbody></table>';
                    }

                    let materialHtml = '';
                    if (isTeknisi) {
                        const keb = d.kebutuhan_material || d.kebutuhanMaterial || [];
                        const peng = d.penggantian_material || d.penggantianMaterial || [];
                        materialHtml +=
                            `<h6 class="fw-bold text-primary mt-3 mb-2">Kebutuhan Material</h6>`;
                        if (keb.length) {
                            materialHtml +=
                                `<table class="table table-sm table-bordered mb-2"><thead class="table-light"><tr><th>MID</th><th>Deskripsi</th><th width="90" class="text-center">Qty</th></tr></thead><tbody>`;
                            keb.forEach(m => {
                                materialHtml +=
                                    `<tr><td>${escapeHtml(m.mid || '-')}</td><td>${escapeHtml(m.deskripsi || '-')}</td><td class="text-center">${escapeHtml(m.qty)} ${escapeHtml(m.uom || '')}</td></tr>`;
                            });
                            materialHtml += `</tbody></table>`;
                        } else {
                            materialHtml +=
                                `<div class="text-muted small fst-italic mb-2">Tidak ada kebutuhan material</div>`;
                        }

                        materialHtml +=
                            `<h6 class="fw-bold text-primary mt-3 mb-2">Penggantian Material</h6>`;
                        if (peng.length) {
                            materialHtml +=
                                `<table class="table table-sm table-bordered mb-2"><thead class="table-light"><tr><th>MID</th><th>Deskripsi</th><th width="90" class="text-center">Qty</th></tr></thead><tbody>`;
                            peng.forEach(m => {
                                materialHtml +=
                                    `<tr><td>${escapeHtml(m.mid || '-')}</td><td>${escapeHtml(m.deskripsi || '-')}</td><td class="text-center">${escapeHtml(m.qty)} ${escapeHtml(m.uom || '')}</td></tr>`;
                            });
                            materialHtml += `</tbody></table>`;
                        } else {
                            materialHtml +=
                                `<div class="text-muted small fst-italic mb-2">Tidak ada penggantian material</div>`;
                        }
                    }

                    const extraRows = isTeknisi ? `
                        <tr><th>Korektif</th><td>: ${escapeHtml(d.korektif || '-')}</td></tr>
                        <tr><th>Rekomendasi</th><td>: ${escapeHtml(d.rekomendasi || '-')}</td></tr>
                        <tr><th>Keterangan NOK</th><td>: ${escapeHtml(d.keterangan || '-')}</td></tr>
                    ` : `
                        <tr><th>Catatan</th><td>: ${escapeHtml(d.catatan || '-')}</td></tr>
                    `;

                    $('#detailContent').html(`
                        <table class="table table-sm table-borderless mb-3">
                            <tr><th width="160">Tipe Laporan</th><td>: ${isTeknisi ? '<span class="badge bg-primary-subtle text-primary">Sipil Teknisi</span>' : '<span class="badge bg-info-subtle text-info">Sipil User</span>'}</td></tr>
                            <tr><th>Pelapor</th><td>: ${escapeHtml(d.submitted_by_name || d.created_by?.username || '-')}</td></tr>
                            <tr><th>Tanggal &amp; Waktu</th><td>: ${formatDate(d.tanggal)} (${escapeHtml(d.waktu_mulai || '-')} - ${escapeHtml(d.waktu_selesai || '-')})</td></tr>
                            <tr><th>Area / Lokasi</th><td>: ${escapeHtml(d.area || '-')} / ${escapeHtml(d.lokasi || '-')}</td></tr>
                            ${extraRows}
                        </table>
                        ${checklistHtml}
                        ${materialHtml}
                    `);
                }).fail(function() {
                    $('#detailContent').html(
                        '<div class="alert alert-danger">Gagal memuat detail.</div>');
                });
            });

            // APPROVE SINGLE
            $(document).on('click', '.btn-approve', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Approve Laporan?',
                    text: 'Pastikan Anda sudah me-review kondisi inspeksi.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    confirmButtonText: 'Ya, Approve',
                    cancelButtonText: 'Batal'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: `${ROUTES.approveBase}/${id}`,
                        type: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Approved!',
                                text: res.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                            loadApprovals();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message ||
                                'Gagal approve laporan.', 'error');
                        }
                    });
                });
            });

            // REJECT SINGLE
            $(document).on('click', '.btn-reject', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Reject Laporan',
                    input: 'textarea',
                    inputLabel: 'Catatan penolakan',
                    inputPlaceholder: 'Masukkan alasan reject...',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Reject',
                    cancelButtonText: 'Batal',
                    preConfirm: (val) => {
                        if (!val || !val.trim()) Swal.showValidationMessage(
                            'Catatan penolakan wajib diisi');
                        return val;
                    }
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: `${ROUTES.rejectBase}/${id}`,
                        type: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        },
                        data: {
                            catatan: result.value
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Rejected!',
                                text: res.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                            loadApprovals();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message ||
                                'Gagal reject laporan.', 'error');
                        }
                    });
                });
            });

            // MASS APPROVE
            $('#btnMassApprove').on('click', function() {
                const ids = $('.row-checkbox:checked').map((_, el) => $(el).val()).get();
                if (!ids.length) return;

                Swal.fire({
                    title: `Approve ${ids.length} laporan terpilih?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    confirmButtonText: 'Ya, Approve Semua',
                    cancelButtonText: 'Batal'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: ROUTES.massApprove,
                        type: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        },
                        data: {
                            ids: ids
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: res.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                            loadApprovals();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message ||
                                'Gagal mass approve.', 'error');
                        }
                    });
                });
            });

            // MASS REJECT
            $('#btnMassReject').on('click', function() {
                const ids = $('.row-checkbox:checked').map((_, el) => $(el).val()).get();
                if (!ids.length) return;

                Swal.fire({
                    title: `Reject ${ids.length} laporan terpilih`,
                    input: 'textarea',
                    inputLabel: 'Catatan penolakan',
                    inputPlaceholder: 'Masukkan alasan reject...',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Reject Semua',
                    cancelButtonText: 'Batal',
                    preConfirm: (val) => {
                        if (!val || !val.trim()) Swal.showValidationMessage(
                            'Catatan penolakan wajib diisi');
                        return val;
                    }
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: ROUTES.massReject,
                        type: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        },
                        data: {
                            ids: ids,
                            catatan: result.value
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: res.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                            loadApprovals();
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message ||
                                'Gagal mass reject.', 'error');
                        }
                    });
                });
            });

            loadApprovals();
        });
    </script>
@endsection
