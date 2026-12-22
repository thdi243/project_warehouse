@extends('layouts.app')

@section('title', 'Report Upah Bongkar SMU')

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h4 class="fw-bold mb-1">Report &amp; Riwayat Upah Bongkar SMU</h4>
                    <p class="text-muted mb-0 fs-13">
                        Daftar transaksi Upah Bongkar SMU tersimpan beserta snapshot Master Tarif saat transaksi dibuat.
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('tkbm.upah-smu.index') }}" class="btn btn-primary btn-sm fw-semibold">
                        <i class="ri-add-circle-line me-1"></i> Olah Data Baru (Upload ECP &amp; SAP)
                    </a>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted fs-12 fw-semibold">TOTAL DOKUMEN</div>
                            <h4 class="fw-bold mb-0 mt-1 text-primary" id="cardTotalBatch">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted fs-12 fw-semibold">TOTAL TRUK / BARIS</div>
                            <h4 class="fw-bold mb-0 mt-1 text-info" id="cardTotalRows">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted fs-12 fw-semibold">TOTAL NET WEIGHT</div>
                            <h4 class="fw-bold mb-0 mt-1 text-dark" id="cardTotalWeight">0 Kg</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted fs-12 fw-semibold">AKUMULASI GRAND TOTAL</div>
                            <h4 class="fw-bold mb-0 mt-1 text-success" id="cardGrandTotal">Rp 0</h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter & Tabel -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row g-2 mb-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fs-12 fw-semibold">Pencarian (No Dok / Grup / Periode)</label>
                            <input type="text" id="filterSearch" class="form-control form-control-sm"
                                placeholder="Cari No Dok, Grup, Periode...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fs-12 fw-semibold">Dari Tanggal</label>
                            <input type="date" id="filterStartDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fs-12 fw-semibold">Sampai Tanggal</label>
                            <input type="date" id="filterEndDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fs-12 fw-semibold">Tampil</label>
                            <select id="filterPerPage" class="form-select form-select-sm">
                                <option value="10">10 / hal</option>
                                <option value="15" selected>15 / hal</option>
                                <option value="25">25 / hal</option>
                                <option value="50">50 / hal</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="button" id="btnExportPdfFilter" class="btn btn-sm btn-danger fw-semibold flex-fill">
                                <i class="ri-file-pdf-line me-1"></i> Export PDF (Filter)
                            </button>
                            <button type="button" id="btnReset" class="btn btn-sm btn-light border">
                                <i class="ri-refresh-line me-1"></i> Reset
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle table-bordered mb-0 fs-13">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 45px;">No</th>
                                    <th>No Dok &amp; Tanggal</th>
                                    <th>Periode &amp; Grup</th>
                                    <th>Snapshot Master Tarif</th>
                                    <th class="text-end">Net Weight (Kg)</th>
                                    <th class="text-end">Total Upah</th>
                                    <th class="text-end">Fee / PPN / PPH</th>
                                    <th class="text-end">Grand Total</th>
                                    <th class="text-center" style="width: 170px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyReport">
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">Memuat data...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="text-muted fs-12" id="infoPagination">-</div>
                        <ul class="pagination pagination-sm mb-0" id="pagesReport"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Summary Batch -->
    <div class="modal fade" id="modalDetailBatch" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <div>
                        <h5 class="modal-title text-white fw-bold mb-0" id="detailModalTitle">Detail Upah Bongkar SMU</h5>
                        <div class="fs-12 text-white-50" id="detailModalSub">-</div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3 fs-12" id="detailMetaBox"></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 fs-12">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">No</th>
                                    <th>Tanggal</th>
                                    <th>No Truk</th>
                                    <th>No PO</th>
                                    <th>No Ref</th>
                                    <th>No Matdoc</th>
                                    <th class="text-center">TKBM</th>
                                    <th class="text-end">Net Weight</th>
                                    <th class="text-end">Rp / Kg</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end" id="detailThFee">Fee</th>
                                </tr>
                            </thead>
                            <tbody id="detailTbody"></tbody>
                            <tfoot id="detailTfoot"></tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="#" target="_blank" id="btnDetailPdf" class="btn btn-danger btn-sm fw-semibold">
                        <i class="ri-file-pdf-line me-1"></i> Export PDF
                    </a>
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let currentPage = 1;
            let searchTimer = null;

            function esc(str) {
                return $('<div>').text(str ?? '').html();
            }

            function fmtNum(val) {
                return Math.round(Number(val || 0)).toLocaleString('en-US');
            }

            function fmtPct(val) {
                return Number(val || 0).toString().replace('.', ',');
            }

            function fmtDateShort(dateStr) {
                if (!dateStr) return '-';
                const d = new Date(dateStr.substring(0, 10) + 'T00:00:00');
                if (isNaN(d.getTime())) return dateStr;
                return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
            }

            function loadReport(page = 1) {
                currentPage = page;
                const tbody = $('#tbodyReport');
                if (tbody.find('tr').length === 0) {
                    tbody.html('<tr><td colspan="9" class="text-center py-4 text-muted">Memuat data...</td></tr>');
                } else {
                    tbody.css('opacity', '0.55');
                }

                $.get("{{ route('tkbm.upah-smu.report.data') }}", {
                    page: page,
                    per_page: $('#filterPerPage').val(),
                    search: $('#filterSearch').val(),
                    start_date: $('#filterStartDate').val(),
                    end_date: $('#filterEndDate').val()
                }).done(function(res) {
                    if (!res.status) return;

                    $('#cardTotalBatch').text(fmtNum(res.summary.total_batches));
                    $('#cardTotalRows').text(fmtNum(res.summary.total_rows));
                    $('#cardTotalWeight').text(fmtNum(res.summary.total_net_weight) + ' Kg');
                    $('#cardGrandTotal').text('Rp ' + fmtNum(res.summary.grand_total));

                    if (!res.data || res.data.length === 0) {
                        tbody.html('<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada transaksi Upah Bongkar SMU.</td></tr>');
                        $('#infoPagination').text('Menampilkan 0 data');
                        $('#pagesReport').empty();
                        return;
                    }

                    const startIdx = ((res.pagination.current_page - 1) * res.pagination.per_page) + 1;
                    let html = '';
                    res.data.forEach((b, i) => {
                        const pdfUrl = "{{ url('tkbm/upah-smu/export-pdf') }}/" + b.id;
                        html += `
                            <tr>
                                <td class="text-center text-muted">${startIdx + i}</td>
                                <td>
                                    <div class="fw-bold">${esc(b.no_dok || ('Batch #' + b.id))} <span class="badge bg-light text-dark border">Rev ${esc(b.rev || '0')}</span></div>
                                    <div class="fs-11 text-muted">${fmtDateShort(b.tanggal_dokumen)} • ${b.total_rows} truk</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">${esc(b.grup || '-')}</div>
                                    <div class="fs-11 text-muted">${esc(b.periode_label || '-')}</div>
                                </td>
                                <td class="fs-11">
                                    <span class="badge bg-primary-subtle text-primary">Rp ${fmtNum(b.rp_per_kg)}/Kg</span>
                                    <span class="badge bg-info-subtle text-info">Fee ${fmtPct(b.fee_percent)}%</span><br>
                                    <span class="badge bg-success-subtle text-success mt-1">PPN ${fmtPct(b.ppn_percent)}%</span>
                                    <span class="badge bg-danger-subtle text-danger mt-1">PPH -${fmtPct(b.pph_percent)}%</span>
                                </td>
                                <td class="text-end fw-semibold">${fmtNum(b.total_net_weight)}</td>
                                <td class="text-end">Rp ${fmtNum(b.total_upah)}</td>
                                <td class="text-end fs-11">
                                    <div>Fee: <strong>Rp ${fmtNum(b.total_fee)}</strong></div>
                                    <div class="text-success">PPN: Rp ${fmtNum(b.ppn_amount)}</div>
                                    <div class="text-danger">PPH: Rp (${fmtNum(Math.abs(b.pph_amount))})</div>
                                </td>
                                <td class="text-end fw-bold text-primary">Rp ${fmtNum(b.grand_total)}</td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary btn-detail" data-id="${b.id}" title="Lihat Detail">
                                            <i class="ri-eye-line"></i>
                                        </button>
                                        <a href="${pdfUrl}" target="_blank" class="btn btn-outline-danger" title="Export PDF">
                                            <i class="ri-file-pdf-line"></i> PDF
                                        </a>
                                        <button type="button" class="btn btn-outline-secondary btn-delete" data-id="${b.id}" title="Hapus">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                    renderPagination(res.pagination);
                }).always(function() {
                    tbody.css('opacity', '1');
                });
            }

            function renderPagination(pg) {
                const from = ((pg.current_page - 1) * pg.per_page) + 1;
                const to = Math.min(pg.current_page * pg.per_page, pg.total);
                $('#infoPagination').text(`Menampilkan ${from} - ${to} dari ${pg.total} data`);

                let html = '';
                for (let p = 1; p <= pg.last_page; p++) {
                    html += `<li class="page-item ${p === pg.current_page ? 'active' : ''}">
                        <a class="page-link page-nav" href="javascript:void(0);" data-page="${p}">${p}</a>
                    </li>`;
                }
                $('#pagesReport').html(html);
            }

            $(document).on('click', '.page-nav', function() {
                loadReport(Number($(this).data('page')));
            });

            $('#filterSearch').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => loadReport(1), 350);
            });

            $('#filterStartDate, #filterEndDate, #filterPerPage').on('change', function() {
                $('#btnExportPdfFilter').on('click', function() {
                const params = new URLSearchParams();
                const start = $('#filterStartDate').val();
                const end = $('#filterEndDate').val();
                const search = $('#filterSearch').val().trim();
                if (start) params.set('start_date', start);
                if (end) params.set('end_date', end);
                if (search) params.set('search', search);
                const url = "{{ route('tkbm.upah-smu.export-pdf-range') }}" + (params.toString() ? '?' + params.toString() : '');
                window.open(url, '_blank');
            });

            loadReport(1);
            });

            $('#btnReset').on('click', function() {
                $('#filterSearch').val('');
                $('#filterStartDate').val('');
                $('#filterEndDate').val('');
                $('#filterPerPage').val('15');
                $('#btnExportPdfFilter').on('click', function() {
                const params = new URLSearchParams();
                const start = $('#filterStartDate').val();
                const end = $('#filterEndDate').val();
                const search = $('#filterSearch').val().trim();
                if (start) params.set('start_date', start);
                if (end) params.set('end_date', end);
                if (search) params.set('search', search);
                const url = "{{ route('tkbm.upah-smu.export-pdf-range') }}" + (params.toString() ? '?' + params.toString() : '');
                window.open(url, '_blank');
            });

            loadReport(1);
            });

            // Detail Modal
            $(document).on('click', '.btn-detail', function() {
                const id = $(this).data('id');
                $.get("{{ url('tkbm/upah-smu/show') }}/" + id).done(function(res) {
                    if (!res.status) return;
                    const b = res.data;
                    $('#detailModalTitle').text(`Detail Upah Bongkar SMU — ${b.no_dok || ('Batch #' + b.id)}`);
                    $('#detailModalSub').text(`Grup: ${b.grup} | Periode: ${b.periode_label || '-'} | Tanggal: ${fmtDateShort(b.tanggal_dokumen)}`);
                    $('#btnDetailPdf').attr('href', "{{ url('tkbm/upah-smu/export-pdf') }}/" + b.id);
                    $('#detailThFee').text(`Fee (${fmtPct(b.fee_percent)}%)`);

                    $('#detailMetaBox').html(`
                        <div class="col-md-3"><div class="p-2 bg-light rounded"><strong>No Dok / Rev:</strong><br>${esc(b.no_dok || '-')} (Rev ${esc(b.rev || '0')})</div></div>
                        <div class="col-md-3"><div class="p-2 bg-light rounded"><strong>Grup / Periode:</strong><br>${esc(b.grup)} / ${esc(b.periode_label || '-')}</div></div>
                        <div class="col-md-3"><div class="p-2 bg-light rounded"><strong>Snapshot Tarif:</strong><br>Rp ${fmtNum(b.rp_per_kg)}/Kg | Fee ${fmtPct(b.fee_percent)}% | PPN ${fmtPct(b.ppn_percent)}% | PPH -${fmtPct(b.pph_percent)}%</div></div>
                        <div class="col-md-3"><div class="p-2 bg-light rounded"><strong>File Sumber:</strong><br>ECP: ${esc(b.ecp_filename || '-')}<br>SAP: ${esc(b.sap_filename || '-')}</div></div>
                    `);

                    let rowsHtml = '';
                    (b.items || []).forEach((it, idx) => {
                        rowsHtml += `
                            <tr>
                                <td class="text-center">${idx + 1}</td>
                                <td>${fmtDateShort(it.tanggal)}</td>
                                <td class="fw-semibold">${esc(it.no_truk || '-')}</td>
                                <td class="font-monospace">${esc(it.no_po || '')}</td>
                                <td class="font-monospace">${esc(it.no_ref || '')}</td>
                                <td class="font-monospace">${esc(it.no_matdoc || '')}</td>
                                <td class="text-center">${it.jumlah_tkbm}</td>
                                <td class="text-end">${fmtNum(it.net_weight)}</td>
                                <td class="text-end">Rp ${fmtNum(it.rp_per_kg)}</td>
                                <td class="text-end">Rp ${fmtNum(it.total)}</td>
                                <td class="text-end">Rp ${fmtNum(it.fee)}</td>
                            </tr>
                        `;
                    });
                    $('#detailTbody').html(rowsHtml);

                    $('#detailTfoot').html(`
                        <tr class="table-light fw-bold">
                            <td colspan="7" class="text-end">Total</td>
                            <td class="text-end">${fmtNum(b.total_net_weight)}</td>
                            <td></td>
                            <td class="text-end">Rp ${fmtNum(b.total_upah)}</td>
                            <td class="text-end">Rp ${fmtNum(b.total_fee)}</td>
                        </tr>
                        <tr class="table-light fw-bold">
                            <td colspan="9" class="text-end">PPN ${fmtPct(b.ppn_percent)}%</td>
                            <td colspan="2" class="text-end">Rp ${fmtNum(b.ppn_amount)}</td>
                        </tr>
                        <tr class="table-light fw-bold">
                            <td colspan="9" class="text-end">PPH ${fmtPct(b.pph_percent)}%</td>
                            <td colspan="2" class="text-end text-danger">Rp (${fmtNum(Math.abs(b.pph_amount))})</td>
                        </tr>
                        <tr class="table-primary fw-bold fs-13">
                            <td colspan="9" class="text-end">Grand Total</td>
                            <td colspan="2" class="text-end">Rp ${fmtNum(b.grand_total)}</td>
                        </tr>
                    `);

                    new bootstrap.Modal(document.getElementById('modalDetailBatch')).show();
                });
            });

            // Delete Batch
            $(document).on('click', '.btn-delete', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus Transaksi?',
                    text: 'Data transaksi Upah Bongkar SMU ini akan dihapus permanen.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then(r => {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: "{{ url('tkbm/upah-smu/delete') }}/" + id,
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                        success: function(res) {
                            Swal.fire('Terhapus', res.message, 'success');
                            loadReport(currentPage);
                        },
                        error: function() {
                            Swal.fire('Gagal', 'Tidak dapat menghapus data.', 'error');
                        }
                    });
                });
            });

            $('#btnExportPdfFilter').on('click', function() {
                const params = new URLSearchParams();
                const start = $('#filterStartDate').val();
                const end = $('#filterEndDate').val();
                const search = $('#filterSearch').val().trim();
                if (start) params.set('start_date', start);
                if (end) params.set('end_date', end);
                if (search) params.set('search', search);
                const url = "{{ route('tkbm.upah-smu.export-pdf-range') }}" + (params.toString() ? '?' + params.toString() : '');
                window.open(url, '_blank');
            });

            loadReport(1);
        });
    </script>
@endsection
