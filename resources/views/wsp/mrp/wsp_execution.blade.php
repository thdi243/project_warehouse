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
                    <strong>Alur Kerja Admin WSP:</strong>
                    <ol class="mb-0 ps-3">
                        <li>Pilih dokumen MRP yang sudah berstatus <b>Approved</b>.</li>
                        <li>Klik <b>"Copy Format SAP"</b> untuk menyalin data item (MID, Qty Requirement, UoM) langsung ke
                            clipboard. Paste ke SAP GUI.</li>
                        <li>Setelah data berhasil dimasukkan ke SAP, klik <b>"Selesai per MID"</b>. Sistem akan <b>otomatis
                                mengupdate Data Master MRP</b> dan mencatat log perubahan!</li>
                    </ol>
                </div>
            </div>

            <!-- Approved Documents Table -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="card-title text-dark mb-0"><i class="mdi mdi-check-all text-success me-1"></i>
                                Dokumen
                                MRP Eksekusi SAP</h5>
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
                                    <th width="22%">Aksi Eksekusi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyApprovedRequests">
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Memuat data dokumen approved...
                                    </td>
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
                <div class="modal-header bg-light">
                    <h5 class="modal-title">
                        <i class="mdi mdi-database-sync text-primary me-1"></i> Eksekusi Item ke SAP: <span
                            id="execDocTitle" class="fw-bold text-primary"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div
                        class="d-flex flex-wrap justify-content-between align-items-center mb-3 p-3 bg-light rounded border gap-2">
                        <div>
                            <span class="small text-muted">Departemen:</span> <b id="execDept" class="text-dark"></b> |
                            <span class="small text-muted ms-2">Pemohon:</span> <b id="execUser" class="text-dark"></b>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary" id="btnModalCopySap">
                                <i class="mdi mdi-content-copy me-1"></i> Copy Semua Format ke SAP
                            </button>
                            <button type="button" class="btn btn-sm btn-success" id="btnModalConfirmAllSap">
                                <i class="mdi mdi-check-all me-1"></i> Konfirmasi Selesai Semua
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-stripped align-middle mb-0">
                            <thead class="table-light text-center small">
                                <tr>
                                    <th>MID</th>
                                    <th class="text-start">Deskripsi Barang</th>
                                    <th>UoM</th>
                                    <th>Aksi</th>
                                    <th>Qty As Is</th>
                                    <th>Qty Requirement (Target SAP)</th>
                                    <th>Status SAP</th>
                                    <th width="18%">Tandai Selesai</th>
                                </tr>
                            </thead>
                            <tbody id="execItemsBody" class="small"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let currentDocData = null;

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
                        const userName = doc.user ? (doc.user.nama_lengkap || doc.user.username) :
                            '-';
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
                            <td class="fw-bold text-primary font-monospace">${doc.no_doc}</td>
                            <td class="text-center">${doc.request_date}</td>
                            <td>${userName}</td>
                            <td class="text-center text-uppercase small">${doc.departemen}</td>
                            <td class="text-center fw-bold">${totalItem} item</td>
                            <td class="text-center">${badgeSap}</td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-primary btnCopySap me-1" data-id="${doc.id}" data-doc="${doc.no_doc}" title="Copy format untuk SAP">
                                    <i class="mdi mdi-content-copy"></i> Copy SAP
                                </button>
                                <button class="btn btn-sm btn-success btnOpenExec" data-data="${encodeURIComponent(JSON.stringify(doc))}" title="Kelola per MID">
                                    <i class="mdi mdi-playlist-check"></i> Kelola Item
                                </button>
                            </td>
                        </tr>
                    `;
                    });

                    $('#tbodyApprovedRequests').html(rows);
                });
            }

            $('#filterStatusExecution').on('change', function() {
                loadApprovedRequests();
            });

            $('#btnRefreshDocs').on('click', function() {
                loadApprovedRequests();
            });

            // Copy to SAP Action
            $(document).on('click', '.btnCopySap', function() {
                const id = $(this).data('id');
                const docNo = $(this).data('doc');

                $.get(`{{ url('mrp/wsp-execution/copy-sap') }}/${id}`, function(res) {
                    if (res.success && res.raw_tsv) {
                        navigator.clipboard.writeText(res.raw_tsv).then(() => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Format SAP Tersalin!',
                                html: `Data untuk dokumen <b>${docNo}</b> (${res.total_items} item) telah disalin ke clipboard.<br><small class="text-muted">Silakan langsung Ctrl+V (paste) pada SAP.</small>`,
                                timer: 3500,
                                timerProgressBar: true
                            });
                        }).catch(() => {
                            // Fallback copy textarea
                            const $temp = $('<textarea>');
                            $('body').append($temp);
                            $temp.val(res.raw_tsv).select();
                            document.execCommand('copy');
                            $temp.remove();
                            Swal.fire('Berhasil!',
                                'Data SAP berhasil disalin ke clipboard.', 'success');
                        });
                    }
                });
            });

            $('#btnModalCopySap').on('click', function() {
                if (currentDocData) {
                    $(`.btnCopySap[data-id="${currentDocData.id}"]`).trigger('click');
                }
            });

            // Open Modal Execution per MID
            $(document).on('click', '.btnOpenExec', function() {
                currentDocData = JSON.parse(decodeURIComponent($(this).data('data')));
                $('#execDocTitle').text(currentDocData.no_doc);
                $('#execDept').text(currentDocData.departemen.toUpperCase());
                $('#execUser').text(currentDocData.user ? (currentDocData.user.nama_lengkap ||
                    currentDocData.user.username) : '-');

                renderExecItems();
                $('#modalExecuteDoc').modal('show');
            });

            function renderExecItems() {
                let rows = '';
                if (currentDocData.items) {
                    currentDocData.items.forEach(it => {
                        const isUpdated = it.status_sap === 'updated';
                        const actionBadge = it.tipe_aksi === 'add' ?
                            '<span class="badge bg-success">ADD</span>' :
                            (it.tipe_aksi === 'delete' ? '<span class="badge bg-danger">DELETE</span>' :
                                '<span class="badge bg-warning text-dark">REVISE</span>');

                        const statusBadge = isUpdated ?
                            '<span class="badge bg-success"><i class="mdi mdi-check"></i> Selesai ke SAP</span>' :
                            '<span class="badge bg-secondary">Belum Diupdate</span>';

                        const isUpdatedBtn = isUpdated ?
                            '' :
                            `<button class="btn btn-sm btn-primary btnMarkItemCompleted" data-item-id="${it.id}" data-mid="${it.mid}"> <i class="mdi mdi-check me-1"></i> Selesai per MID </button>`;

                        rows += `
                        <tr id="exec_row_${it.id}" class="${isUpdated ? 'table-success bg-opacity-25' : ''}">
                            <td class="fw-bold font-monospace">${it.mid}</td>
                            <td>${it.deskripsi}</td>
                            <td class="text-center">${it.uom}</td>
                            <td class="text-center">${actionBadge}</td>
                            <td class="text-center">${parseFloat(it.qty_as_is).toLocaleString('id-ID')}</td>
                            <td class="text-center fw-bold text-primary">${parseFloat(it.qty_requirement).toLocaleString('id-ID')}</td>
                            <td class="text-center" id="sap_status_col_${it.id}">${statusBadge}</td>
                            <td class="text-center">
                                ${isUpdatedBtn}
                            </td>
                        </tr>
                    `;
                    });
                }
                $('#execItemsBody').html(rows);
            }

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

                                    // Update local data item
                                    const it = currentDocData.items.find(x => x.id ==
                                        itemId);
                                    if (it) it.status_sap = 'updated';
                                    renderExecItems();
                                    loadApprovedRequests();
                                } else {
                                    Swal.fire('Gagal', resp.message, 'error');
                                    $btn.prop('disabled', false).html(
                                        '<i class="mdi mdi-check me-1"></i> Selesai per MID'
                                    );
                                }
                            },
                            error: function(xhr) {
                                const msg = xhr.responseJSON?.message ||
                                    'Gagal memproses.';
                                Swal.fire('Error', msg, 'error');
                                $btn.prop('disabled', false).html(
                                    '<i class="mdi mdi-check me-1"></i> Selesai per MID'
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
                    html: `Seluruh item yang disetujui pada dokumen <b>${currentDocData.no_doc}</b> akan ditandai selesai ke SAP & Data Master MRP otomatis terupdate.<br><br>Status dokumen akan menjadi <b>Finished</b>.`,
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
                                const msg = xhr.responseJSON?.message ||
                                    'Gagal memproses.';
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
