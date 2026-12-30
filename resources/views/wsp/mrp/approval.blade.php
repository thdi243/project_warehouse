@extends('layouts.app')

@section('title', '| Approval MRP Sparepart')

@section('styles')
    <style>
        .signature-pad-wrapper {
            border: 2px dashed #ced4da;
            border-radius: 6px;
            background-color: #fafafa;
            position: relative;
        }

        #signaturePadCanvas {
            width: 100%;
            height: 180px;
            display: block;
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
                        <h4 class="mb-sm-0 font-size-18">Approval Dokumen MRP Sparepart</h4>
                        <div class="page-title-right">
                            <button class="btn btn-outline-primary btn-sm" id="btnRefreshApprovals">
                                <i class="mdi mdi-refresh me-1"></i> Refresh
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Pending Approvals -->
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h5 class="card-title mb-0 text-dark">
                            <i class="mdi mdi-clock-alert-outline text-warning me-1"></i> Dokumen Menunggu Persetujuan Anda
                        </h5>
                        <div class="d-flex align-items-center gap-2" id="massActionToolbar">
                            <span id="selectedCountBadge" class="badge bg-secondary d-none">0 dokumen dipilih</span>
                            <button class="btn btn-sm btn-outline-secondary" id="btnSelectAllToggle" type="button">
                                <i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i> Pilih Semua
                            </button>
                            <button class="btn btn-sm btn-success d-none" id="btnMassApprove">
                                <i class="mdi mdi-check-all me-1"></i> Approve Terpilih
                            </button>
                            <button class="btn btn-sm btn-danger d-none" id="btnMassReject">
                                <i class="mdi mdi-close-circle me-1"></i> Reject Terpilih
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-stripped align-middle mb-0">
                            <thead class="table-light text-center">
                                <tr>
                                    <th width="3%">
                                        <input type="checkbox" id="checkAllApprovals" class="form-check-input"
                                            title="Pilih Semua">
                                    </th>
                                    <th width="4%">No</th>
                                    <th class="text-start">No Dokumen</th>
                                    <th>Tanggal Pengajuan</th>
                                    <th class="text-start">Pemohon</th>
                                    <th>Departemen</th>
                                    <th>Level Approval</th>
                                    <th>Jumlah Item</th>
                                    <th width="14%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyApprovalList">
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">Memuat antrean approval...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Review & Action Approval -->
    <div class="modal fade" id="modalActionApproval" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title"><i class="mdi mdi-check-decagram text-primary me-1"></i> Review & Persetujuan
                        Dokumen: <span id="approvalNoDoc" class="fw-bold text-primary"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Doc Summary -->
                    <div class="p-3 bg-light rounded border mb-3" id="approvalDocSummary"></div>

                    <!-- Items Table Header & Action Controls -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="mdi mdi-format-list-checks me-1"></i> Item Sparepart yang Diajukan:
                            </h6>
                            <span class="badge bg-secondary font-size-12" id="detailTotalItemBadge">0 Item</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success border border-success px-2 py-1"
                                id="counterApprovedItems">0 disetujui</span>
                            <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1 d-none"
                                id="counterRejectedItems">0 ditolak</span>
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2"
                                id="btnSelectAllItemsModal">
                                <i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i>Pilih Semua
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2"
                                id="btnUnselectAllItemsModal">
                                <i class="mdi mdi-checkbox-blank-outline me-1"></i>Batal Pilih
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive mb-4">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th style="width: 45px;">
                                        <input type="checkbox" class="form-check-input" id="checkAllModalItems" checked
                                            title="Pilih Semua / Batal Pilih">
                                    </th>
                                    <th>MID</th>
                                    <th>Deskripsi</th>
                                    <th>UoM</th>
                                    <th>Aksi</th>
                                    <th>Quantity As Is (Saat Ini)</th>
                                    <th>Quantity Requirement (Diusulkan)</th>
                                    <th>Selisih (+/-)</th>
                                    <th style="width: 140px;">Keputusan Item</th>
                                </tr>
                            </thead>
                            <tbody id="approvalItemsBody" class="small"></tbody>
                        </table>
                    </div>

                    <!-- Catatan & Tanda Tangan -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Catatan Review <span id="labelCommentNote"
                                    class="text-muted">(Wajib jika menolak)</span></label>
                            <textarea id="actionComment" class="form-control" rows="4"
                                placeholder="Tuliskan catatan persetujuan atau alasan jika menolak..."></textarea>
                        </div>
                        <div class="col-md-6" id="signatureSection">
                            <label class="form-label fw-semibold small d-flex justify-content-between align-items-center">
                                <span>Tanda Tangan Digital (Khusus Approve)</span>
                                <span
                                    class="badge bg-success-subtle text-success border border-success {{ $savedSignatureUrl ? '' : 'd-none' }}"
                                    id="badgeSigStatus">
                                    <i class="mdi mdi-check-circle me-1"></i> TTD Tersimpan Digunakan
                                </span>
                            </label>

                            <!-- Mode 1: TTD Tersimpan Digunakan -->
                            <div id="savedSignatureWrapper"
                                class="border rounded p-3 text-center bg-white {{ $savedSignatureUrl ? '' : 'd-none' }}"
                                style="min-height: 180px; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                                <img id="imgSavedSignature" src="{{ $savedSignatureUrl ?: '' }}"
                                    alt="Tanda Tangan Tersimpan"
                                    style="max-height: 120px; max-width: 90%; object-fit: contain;">
                                <div class="small text-muted mt-2">Tanda tangan dari profil Anda siap digunakan</div>
                            </div>

                            <!-- Mode 2: Signature Canvas Pad (Buat Baru) -->
                            <div id="canvasSignatureWrapper" class="{{ $savedSignatureUrl ? 'd-none' : '' }}">
                                <div class="signature-pad-wrapper">
                                    <canvas id="signaturePadCanvas"></canvas>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="saveSignatureToProfile"
                                            value="1" checked>
                                        <label class="form-check-label small text-muted" for="saveSignatureToProfile"
                                            style="cursor: pointer;">
                                            Simpan sebagai tanda tangan profil saya
                                        </label>
                                    </div>
                                    <div class="small text-muted">Gunakan mouse/touchscreen</div>
                                </div>
                            </div>

                            <!-- Controls Bawah -->
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-danger {{ $savedSignatureUrl ? '' : 'd-none' }}"
                                        id="btnChangeSignature">
                                        <i class="mdi mdi-draw me-1"></i> Hapus & Tanda Tangan Baru
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary d-none"
                                        id="btnRestoreSavedSignature">
                                        <i class="mdi mdi-undo me-1"></i> Gunakan TTD Tersimpan
                                    </button>
                                </div>
                                <button type="button"
                                    class="btn btn-sm btn-link text-danger p-0 {{ $savedSignatureUrl ? 'd-none' : '' }}"
                                    id="btnClearSignature">
                                    <i class="mdi mdi-eraser"></i> Bersihkan Canvas
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <div>
                        <button type="button" class="btn btn-danger me-2" id="btnRejectAction">
                            <i class="mdi mdi-close-circle me-1"></i> Tolak Dokumen (Reject)
                        </button>
                        <button type="button" class="btn btn-success" id="btnApproveAction">
                            <i class="mdi mdi-check-circle me-1"></i> Setujui Dokumen (Approve)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
        $(document).ready(function() {
            let signaturePad = null;
            let currentApprovalId = null;
            let hasSavedSignature = {{ $savedSignatureUrl ? 'true' : 'false' }};
            let isUsingSavedSignature = hasSavedSignature;

            const canvas = document.getElementById('signaturePadCanvas');
            if (canvas) {
                signaturePad = new SignaturePad(canvas, {
                    backgroundColor: 'rgba(255, 255, 255, 0)',
                    penColor: 'rgb(0, 0, 0)'
                });
            }

            function resizeCanvas() {
                if (!canvas || !signaturePad) return;
                const ratio = Math.max(window.devicePixelRatio || 1, 1);
                canvas.width = canvas.offsetWidth * ratio;
                canvas.height = canvas.offsetHeight * ratio;
                canvas.getContext("2d").scale(ratio, ratio);
                signaturePad.clear();
            }

            function setSignatureMode(useSaved) {
                if (!hasSavedSignature) {
                    isUsingSavedSignature = false;
                    $('#savedSignatureWrapper').addClass('d-none');
                    $('#canvasSignatureWrapper').removeClass('d-none');
                    $('#btnChangeSignature').addClass('d-none');
                    $('#btnRestoreSavedSignature').addClass('d-none');
                    $('#btnClearSignature').removeClass('d-none');
                    $('#badgeSigStatus').addClass('d-none');
                    return;
                }

                if (useSaved) {
                    isUsingSavedSignature = true;
                    $('#savedSignatureWrapper').removeClass('d-none');
                    $('#canvasSignatureWrapper').addClass('d-none');
                    $('#btnChangeSignature').removeClass('d-none');
                    $('#btnRestoreSavedSignature').addClass('d-none');
                    $('#btnClearSignature').addClass('d-none');
                    $('#badgeSigStatus')
                        .removeClass('d-none bg-warning-subtle text-warning border-warning')
                        .addClass('bg-success-subtle text-success border-success')
                        .html('<i class="mdi mdi-check-circle me-1"></i> TTD Tersimpan Digunakan');
                    signaturePad?.clear();
                } else {
                    isUsingSavedSignature = false;
                    $('#savedSignatureWrapper').addClass('d-none');
                    $('#canvasSignatureWrapper').removeClass('d-none');
                    $('#btnChangeSignature').addClass('d-none');
                    $('#btnRestoreSavedSignature').removeClass('d-none');
                    $('#btnClearSignature').removeClass('d-none');
                    $('#badgeSigStatus')
                        .removeClass('d-none bg-success-subtle text-success border-success')
                        .addClass('bg-warning-subtle text-warning border-warning')
                        .html('<i class="mdi mdi-draw me-1"></i> Mode Gambar TTD Baru');
                    setTimeout(() => resizeCanvas(), 100);
                }
            }

            $('#btnChangeSignature').on('click', function() {
                setSignatureMode(false);
            });

            $('#btnRestoreSavedSignature').on('click', function() {
                setSignatureMode(true);
            });

            $('#btnClearSignature').on('click', function() {
                signaturePad?.clear();
            });

            function updateMassActionUI() {
                const total = $('.check-approval-item').length;
                const totalChecked = $('.check-approval-item:checked').length;

                if (total === 0) {
                    $('#btnSelectAllToggle').prop('disabled', true).html(
                        '<i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i> Pilih Semua');
                    $('#checkAllApprovals').prop('disabled', true).prop('checked', false);
                } else {
                    $('#btnSelectAllToggle').prop('disabled', false);
                    $('#checkAllApprovals').prop('disabled', false);

                    if (totalChecked === total && total > 0) {
                        $('#btnSelectAllToggle').html(
                            '<i class="mdi mdi-checkbox-multiple-blank-outline me-1"></i> Batal Pilih Semua');
                        $('#checkAllApprovals').prop('checked', true);
                    } else {
                        $('#btnSelectAllToggle').html(
                            '<i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i> Pilih Semua');
                        $('#checkAllApprovals').prop('checked', false);
                    }
                }

                if (totalChecked > 0) {
                    $('#selectedCountBadge').removeClass('d-none').text(`${totalChecked} dokumen dipilih`);
                    $('#btnMassApprove').removeClass('d-none');
                    $('#btnMassReject').removeClass('d-none');
                } else {
                    $('#selectedCountBadge').addClass('d-none');
                    $('#btnMassApprove').addClass('d-none');
                    $('#btnMassReject').addClass('d-none');
                }
            }

            function loadPendingApprovals() {
                $('#checkAllApprovals').prop('checked', false);

                $('#tbodyApprovalList').html(
                    '<tr><td colspan="9" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat antrean approval...</td></tr>'
                );
                updateMassActionUI();

                $.get("{{ route('stock.mrp.approval.data') }}", function(res) {
                    if (!res.success || !res.data || res.data.length === 0) {
                        $('#tbodyApprovalList').html(
                            '<tr><td colspan="9" class="text-center py-4 text-success"><i class="mdi mdi-check-circle-outline fs-4 me-1"></i> Tidak ada dokumen yang menunggu persetujuan Anda saat ini.</td></tr>'
                        );
                        updateMassActionUI();
                        return;
                    }

                    let rows = '';
                    res.data.forEach((ap, idx) => {
                        const req = ap.request;
                        const userName = req.user ? (req.user.nama_lengkap || req.user.username) :
                            '-';
                        const totalItems = req.items ? req.items.length : 0;

                        rows += `
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input check-approval-item" value="${ap.id}" data-doc="${req.no_doc}">
                            </td>
                            <td class="text-center">${idx + 1}</td>
                            <td class="fw-bold text-primary font-monospace">${req.no_doc}</td>
                            <td class="text-center">${req.request_date}</td>
                            <td>${userName}</td>
                            <td class="text-center text-uppercase small">${req.departemen}</td>
                            <td class="text-center"><span class="badge bg-primary">Level ${ap.level} (${ap.role_name})</span></td>
                            <td class="text-center fw-bold">${totalItems} item</td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-success btnReview" data-approval-id="${ap.id}" data-data="${encodeURIComponent(JSON.stringify(ap))}">
                                    <i class="mdi mdi-clipboard-check me-1"></i> Review & Aksi
                                </button>
                            </td>
                        </tr>
                    `;
                    });

                    $('#tbodyApprovalList').html(rows);
                    updateMassActionUI();
                });
            }

            // Button "Pilih Semua / Batal Pilih Semua" Click
            $(document).on('click', '#btnSelectAllToggle', function() {
                const total = $('.check-approval-item').length;
                if (total === 0) return;

                const totalChecked = $('.check-approval-item:checked').length;
                const shouldCheckAll = totalChecked < total;

                $('.check-approval-item').prop('checked', shouldCheckAll);
                $('#checkAllApprovals').prop('checked', shouldCheckAll);
                updateMassActionUI();
            });

            // Check All Checkbox Handler
            $(document).on('change', '#checkAllApprovals', function() {
                const isChecked = $(this).is(':checked');
                $('.check-approval-item').prop('checked', isChecked);
                updateMassActionUI();
            });

            // Single Checkbox Handler
            $(document).on('change', '.check-approval-item', function() {
                const total = $('.check-approval-item').length;
                const totalChecked = $('.check-approval-item:checked').length;
                $('#checkAllApprovals').prop('checked', total === totalChecked && total > 0);
                updateMassActionUI();
            });

            // Action Mass Approve
            $('#btnMassApprove').on('click', function() {
                const selected = [];
                $('.check-approval-item:checked').each(function() {
                    selected.push($(this).val());
                });

                if (selected.length === 0) return;

                Swal.fire({
                    title: 'Setujui Dokumen Terpilih?',
                    html: `Anda akan <b>menyetujui ${selected.length} dokumen</b> pengajuan MRP secara massal.<br><br>
                           <textarea id="massApproveComment" class="form-control text-start small" rows="2" placeholder="Catatan persetujuan massal (opsional)..."></textarea>`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    confirmButtonText: '<i class="mdi mdi-check-all me-1"></i> Ya, Setujui Semua',
                    cancelButtonText: 'Batal',
                    preConfirm: () => {
                        return $('#massApproveComment').val();
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const comment = result.value || '';
                        Swal.fire({
                            title: 'Memproses Approval Massal...',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });

                        $.ajax({
                            url: "{{ route('stock.mrp.approval.mass-action') }}",
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                approval_ids: selected,
                                status: 'approved',
                                comment: comment,
                                use_stored_signature: 1
                            },
                            success: function(resp) {
                                Swal.close();
                                if (resp.success) {
                                    Swal.fire('Berhasil!', resp.message, 'success')
                                        .then(() => {
                                            loadPendingApprovals();
                                        });
                                } else {
                                    Swal.fire('Gagal', resp.message, 'error');
                                }
                            },
                            error: function(xhr) {
                                Swal.close();
                                let msg = 'Gagal memproses approval massal.';
                                if (xhr.responseJSON) {
                                    if (xhr.responseJSON.errors) {
                                        msg = Object.values(xhr.responseJSON.errors)
                                            .flat().join('<br>');
                                    } else if (xhr.responseJSON.message) {
                                        msg = xhr.responseJSON.message;
                                    }
                                }
                                Swal.fire('Gagal', msg, 'error');
                            }
                        });
                    }
                });
            });

            // Action Mass Reject
            $('#btnMassReject').on('click', function() {
                const selected = [];
                $('.check-approval-item:checked').each(function() {
                    selected.push($(this).val());
                });

                if (selected.length === 0) return;

                Swal.fire({
                    title: 'Tolak Dokumen Terpilih?',
                    html: `Anda akan <b>menolak ${selected.length} dokumen</b> pengajuan MRP secara massal.<br><br>
                           <textarea id="massRejectComment" class="form-control text-start small" rows="3" placeholder="Alasan penolakan massal (wajib diisi)..." required></textarea>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: '<i class="mdi mdi-close-circle me-1"></i> Ya, Tolak Semua',
                    cancelButtonText: 'Batal',
                    preConfirm: () => {
                        const comment = $('#massRejectComment').val().trim();
                        if (!comment) {
                            Swal.showValidationMessage('Alasan penolakan wajib diisi!');
                            return false;
                        }
                        return comment;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const comment = result.value;
                        Swal.fire({
                            title: 'Memproses Penolakan Massal...',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });

                        $.ajax({
                            url: "{{ route('stock.mrp.approval.mass-action') }}",
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                approval_ids: selected,
                                status: 'rejected',
                                comment: comment
                            },
                            success: function(resp) {
                                Swal.close();
                                if (resp.success) {
                                    Swal.fire('Berhasil!', resp.message, 'success')
                                        .then(() => {
                                            loadPendingApprovals();
                                        });
                                } else {
                                    Swal.fire('Gagal', resp.message, 'error');
                                }
                            },
                            error: function(xhr) {
                                Swal.close();
                                let msg = 'Gagal memproses penolakan massal.';
                                if (xhr.responseJSON) {
                                    if (xhr.responseJSON.errors) {
                                        msg = Object.values(xhr.responseJSON.errors)
                                            .flat().join('<br>');
                                    } else if (xhr.responseJSON.message) {
                                        msg = xhr.responseJSON.message;
                                    }
                                }
                                Swal.fire('Gagal', msg, 'error');
                            }
                        });
                    }
                });
            });

            $('#btnRefreshApprovals').on('click', function() {
                loadPendingApprovals();
            });

            $(document).on('click', '.btnReview', function() {
                const ap = JSON.parse(decodeURIComponent($(this).data('data')));
                const req = ap.request;
                currentApprovalId = ap.id;

                $('#approvalNoDoc').text(req.no_doc);
                const userName = req.user ? (req.user.nama_lengkap || req.user.username) : '-';

                $('#approvalDocSummary').html(`
                    <div class="row align-items-center g-2">
                        <div class="col-md-4 text-start">
                            <span class="text-muted">Tanggal:</span> <b class="text-dark">${req.request_date}</b>
                        </div>
                        <div class="col-md-4 text-center">
                            <span class="text-muted">Pemohon:</span> <b class="text-dark">${userName}</b> <span class="text-muted">(${req.departemen.toUpperCase()})</span>
                        </div>
                        <div class="col-md-4 text-end">
                            <span class="text-muted">Tahap Anda:</span> <b class="text-primary">Level ${ap.level} (${ap.role_name})</b>
                        </div>
                        ${req.catatan ? `<div class="col-12 mt-2 pt-2 border-top small text-muted text-start"><i class="mdi mdi-comment-text-outline me-1"></i>Catatan Pemohon: <span class="text-dark fst-italic">${req.catatan}</span></div>` : ''}
                    </div>
                `);

                const totalItems = req.items ? req.items.length : 0;
                $('#detailTotalItemBadge').text(`${totalItems} Item`);

                let itemsHtml = '';
                if (req.items && req.items.length > 0) {
                    req.items.forEach(it => {
                        const actionBadge = it.tipe_aksi === 'add' ?
                            '<span class="badge bg-success">ADD</span>' :
                            (it.tipe_aksi === 'delete' ?
                                '<span class="badge bg-danger">DELETE</span>' :
                                '<span class="badge bg-warning text-dark">REVISE</span>');

                        const diff = parseFloat(it.qty_requirement) - parseFloat(it.qty_as_is);
                        const diffText = diff > 0 ? `+${diff}` : `${diff}`;
                        const diffClass = diff > 0 ? 'text-success' : (diff < 0 ? 'text-danger' :
                            'text-muted');

                        const isAlreadyRejected = it.status === 'rejected';
                        const isChecked = !isAlreadyRejected;

                        itemsHtml += `
                        <tr data-item-id="${it.id}" class="${isAlreadyRejected ? 'table-danger' : ''}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input check-detail-item" value="${it.id}" ${isChecked ? 'checked' : ''} ${isAlreadyRejected ? 'disabled' : ''}>
                            </td>
                            <td class="fw-bold font-monospace">${it.mid}</td>
                            <td>${it.deskripsi}</td>
                            <td class="text-center">${it.uom}</td>
                            <td class="text-center">${actionBadge}</td>
                            <td class="text-end">${parseFloat(it.qty_as_is).toLocaleString('id-ID')}</td>
                            <td class="text-end fw-bold">${parseFloat(it.qty_requirement).toLocaleString('id-ID')}</td>
                            <td class="text-end fw-semibold ${diffClass}">${diffText}</td>
                            <td class="text-center">
                                <span class="badge ${isChecked ? 'bg-success-subtle text-success border border-success' : 'bg-danger-subtle text-danger border border-danger'} item-status-badge-${it.id}">
                                    <i class="mdi ${isChecked ? 'mdi-check-circle' : 'mdi-close-circle'} me-1"></i>${isChecked ? 'Disetujui' : 'Ditolak'}
                                </span>
                            </td>
                        </tr>
                    `;
                    });
                } else {
                    itemsHtml =
                        `<tr><td colspan="9" class="text-center text-muted py-3">Tidak ada item pengajuan</td></tr>`;
                }
                $('#approvalItemsBody').html(itemsHtml);
                updateModalItemsSelection();

                $('#actionComment').val('');
                setSignatureMode(hasSavedSignature);
                $('#modalActionApproval').modal('show');

                if (!hasSavedSignature) {
                    setTimeout(() => resizeCanvas(), 300);
                }
            });

            function updateModalItemsSelection() {
                const total = $('.check-detail-item:not(:disabled)').length;
                const totalChecked = $('.check-detail-item:checked').length;
                const totalRejected = total - totalChecked;

                $('#counterApprovedItems').text(`${totalChecked} disetujui`);
                if (totalRejected > 0) {
                    $('#counterRejectedItems').removeClass('d-none').text(`${totalRejected} ditolak`);
                } else {
                    $('#counterRejectedItems').addClass('d-none');
                }

                $('#checkAllModalItems').prop('checked', total > 0 && totalChecked === total);
            }

            // Event listener checkbox item individual dalam modal
            $(document).on('change', '.check-detail-item', function() {
                const itemId = $(this).val();
                const isChecked = $(this).is(':checked');
                const badge = $(`.item-status-badge-${itemId}`);
                const row = $(this).closest('tr');

                if (isChecked) {
                    badge.removeClass('bg-danger-subtle text-danger border-danger')
                        .addClass('bg-success-subtle text-success border-success')
                        .html('<i class="mdi mdi-check-circle me-1"></i>Disetujui');
                    row.removeClass('table-danger');
                } else {
                    badge.removeClass('bg-success-subtle text-success border-success')
                        .addClass('bg-danger-subtle text-danger border-danger')
                        .html('<i class="mdi mdi-close-circle me-1"></i>Ditolak');
                    row.addClass('table-danger');
                }

                updateModalItemsSelection();
            });

            // Master Checkbox Header dalam modal
            $(document).on('change', '#checkAllModalItems', function() {
                const isChecked = $(this).is(':checked');
                $('.check-detail-item:not(:disabled)').prop('checked', isChecked).trigger('change');
            });

            // Tombol "Pilih Semua" dalam modal
            $(document).on('click', '#btnSelectAllItemsModal', function() {
                $('.check-detail-item:not(:disabled)').prop('checked', true).trigger('change');
            });

            // Tombol "Batal Pilih" dalam modal
            $(document).on('click', '#btnUnselectAllItemsModal', function() {
                $('.check-detail-item:not(:disabled)').prop('checked', false).trigger('change');
            });

            function sendApprovalAction(status) {
                const comment = $('#actionComment').val().trim();

                const approvedItemIds = [];
                const rejectedItemIds = [];

                $('.check-detail-item').each(function() {
                    const id = parseInt($(this).val());
                    if ($(this).is(':checked')) {
                        approvedItemIds.push(id);
                    } else {
                        rejectedItemIds.push(id);
                    }
                });

                if (status === 'approved' && approvedItemIds.length === 0) {
                    Swal.fire('Peringatan',
                        'Tidak ada item yang dipilih untuk disetujui. Silakan centang minimal 1 item atau gunakan tombol "Tolak Dokumen" jika ingin menolak pengajuan.',
                        'warning');
                    return;
                }

                if (status === 'rejected' && !comment) {
                    Swal.fire('Peringatan', 'Catatan alasan penolakan wajib diisi!', 'warning');
                    $('#actionComment').focus();
                    return;
                }

                let ttdData = null;
                let useStoredSig = false;

                if (status === 'approved') {
                    if (isUsingSavedSignature) {
                        useStoredSig = true;
                    } else {
                        if (signaturePad && !signaturePad.isEmpty()) {
                            ttdData = signaturePad.toDataURL();
                        } else if (hasSavedSignature) {
                            Swal.fire('Peringatan',
                                'Anda memilih tanda tangan baru. Silakan gambar tanda tangan pada canvas terlebih dahulu, atau klik "Gunakan TTD Tersimpan".',
                                'warning');
                            return;
                        }
                    }
                }

                let confirmTitle = '';
                let confirmHtml = '';

                if (status === 'approved') {
                    confirmTitle = 'Konfirmasi Persetujuan';
                    if (rejectedItemIds.length > 0) {
                        confirmHtml =
                            `Anda akan <b>menyetujui ${approvedItemIds.length} item</b> dan <b>menolak ${rejectedItemIds.length} item</b> pada dokumen ini.<br><br>Lanjutkan proses approval?`;
                    } else {
                        confirmHtml =
                            `Anda akan menyetujui seluruh <b>${approvedItemIds.length} item</b> pada dokumen ini.<br><br>Lanjutkan proses approval?`;
                    }
                } else {
                    confirmTitle = 'Konfirmasi Penolakan';
                    confirmHtml =
                        `Anda akan <b>menolak seluruh dokumen</b> pengajuan MRP ini.<br><br>Apakah Anda yakin?`;
                }

                Swal.fire({
                    title: confirmTitle,
                    html: confirmHtml,
                    icon: status === 'approved' ? 'question' : 'warning',
                    showCancelButton: true,
                    confirmButtonColor: status === 'approved' ? '#198754' : '#dc3545',
                    confirmButtonText: status === 'approved' ?
                        '<i class="mdi mdi-check me-1"></i> Ya, Setujui' :
                        '<i class="mdi mdi-close me-1"></i> Ya, Tolak',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        Swal.fire({
                            title: 'Memproses...',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });

                        $.ajax({
                            url: `{{ url('mrp/approval/action') }}/${currentApprovalId}`,
                            type: 'POST',
                            data: {
                                _token: "{{ csrf_token() }}",
                                status: status,
                                comment: comment,
                                ttd: ttdData,
                                use_stored_signature: useStoredSig ? 1 : 0,
                                save_to_profile: $('#saveSignatureToProfile').is(':checked') ? 1 :
                                    0,
                                approved_item_ids: approvedItemIds,
                                rejected_item_ids: rejectedItemIds
                            },
                            success: function(resp) {
                                Swal.close();
                                if (resp.success) {
                                    if (resp.saved_signature_url) {
                                        hasSavedSignature = true;
                                        $('#imgSavedSignature').attr('src', resp
                                            .saved_signature_url);
                                    }
                                    Swal.fire('Berhasil!', resp.message, 'success').then(() => {
                                        $('#modalActionApproval').modal('hide');
                                        loadPendingApprovals();
                                    });
                                } else {
                                    Swal.fire('Gagal', resp.message, 'error');
                                }
                            },
                            error: function(xhr) {
                                Swal.close();
                                let msg = 'Gagal memproses approval.';
                                if (xhr.responseJSON) {
                                    if (xhr.responseJSON.errors) {
                                        msg = Object.values(xhr.responseJSON.errors).flat()
                                            .join('<br>');
                                    } else if (xhr.responseJSON.message) {
                                        msg = xhr.responseJSON.message;
                                    }
                                }
                                Swal.fire('Gagal', msg, 'error');
                            }
                        });
                    }
                });
            }

            $('#btnApproveAction').on('click', function() {
                sendApprovalAction('approved');
            });

            $('#btnRejectAction').on('click', function() {
                sendApprovalAction('rejected');
            });

            // Initial Load
            loadPendingApprovals();
        });
    </script>
@endsection
