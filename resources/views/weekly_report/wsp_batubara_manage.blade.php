@extends('layouts.app')

@section('title', 'Kelola WSP Batubara, Solar & PO Import (Slides 16–18) - Weekly Report')

@section('styles')
    <style>
        .wr-panel {
            border: 1px solid var(--vz-border-color, rgba(148, 163, 184, 0.25));
            border-radius: 10px;
            padding: 16px;
            background-color: rgba(var(--vz-light-rgb, 243, 246, 249), 0.35);
        }

        [data-bs-theme="dark"] .wr-panel {
            background-color: rgba(255, 255, 255, 0.03);
        }

        .wr-tabs .nav-link {
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 13px;
            color: var(--vz-body-color);
            border: 1px solid transparent;
        }

        .wr-tabs .nav-link:hover {
            background-color: rgba(var(--vz-primary-rgb, 64, 81, 137), 0.1);
        }

        .wr-tabs .nav-link.active {
            background-color: var(--vz-primary, #405189);
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(64, 81, 137, 0.25);
        }

        .wr-table th,
        .wr-table td {
            padding: 7px 10px;
            vertical-align: middle;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h4 class="fw-bold mb-1">
                        <i class="ri-fire-line text-danger me-1"></i> Kelola WSP Batubara, Solar &amp; PO Import (Slides 16–18)
                        <span class="badge bg-danger-subtle text-danger fs-11 align-middle ms-1">Weekly Report</span>
                    </h4>
                    <p class="text-muted mb-0 fs-13">
                        Input data harian <strong>Stock Batubara (Ton)</strong>, <strong>Stock Solar (Liter / Unit MHE)</strong>, dan <strong>Outstanding PO Import</strong>.
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('weekly-report.slideshow') }}" class="btn btn-danger fw-semibold">
                        <i class="ri-play-circle-line me-1"></i> Slideshow
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <ul class="nav nav-pills wr-tabs gap-2" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active fw-semibold" data-bs-toggle="tab" href="#tabWspBatubara" role="tab">
                                <i class="ri-fire-line me-1"></i> 1. Stock Batubara (Slide 16)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabWspSolar" role="tab">
                                <i class="ri-gas-station-line me-1"></i> 2. Stock Solar (Slide 17)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabWspPoImport" role="tab">
                                <i class="ri-ship-line me-1"></i> 3. Outstanding PO Import (Slide 18)
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: BATUBARA -->
                        <div class="tab-pane fade show active" id="tabWspBatubara" role="tabpanel">
                            <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 fs-12">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="ri-database-2-line fs-16"></i>
                                    <div>
                                        <strong>Live SOH WSP (MID 80000013 - BATU BARA):</strong>
                                        <span class="badge bg-warning text-dark fs-12 ms-1">{{ number_format($wspSoh['qty_soh'] ?? 0, 0, ',', '.') }} Ton</span>
                                        @if (!empty($wspSoh['last_update']))
                                            <span class="text-muted ms-1">(Update WSP: {{ \Carbon\Carbon::parse($wspSoh['last_update'])->format('d-m-Y H:i') }})</span>
                                        @endif
                                    </div>
                                </div>
                                <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnSyncBatubaraSoh">
                                    <i class="ri-refresh-line me-1"></i> Record SOH Hari Ini
                                </button>
                            </div>

                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal"
                                        data-bs-target="#modalAddBatubara">
                                        <i class="ri-add-line me-1"></i> Input Data Harian
                                    </button>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <input type="date" id="filterBbFrom" class="form-control form-control-sm" style="width:140px">
                                        <span class="fs-12 text-muted">s/d</span>
                                        <input type="date" id="filterBbTo" class="form-control form-control-sm" style="width:140px">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnFilterBb">Filter</button>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-bordered align-middle wr-table mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>Tanggal</th>
                                            <th class="text-end">Qty (Ton)</th>
                                            <th class="text-end">Cancel Qty (Ton)</th>
                                            <th class="text-end">Total Reservasi (Ton)</th>
                                            <th class="text-end">Stock On Hand (Ton)</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyBatubara"></tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                                <div class="text-muted fs-12" id="bbPaginationInfo">-</div>
                                <ul class="pagination pagination-sm mb-0" id="pagesBatubara"></ul>
                            </div>
                        </div>

                        <!-- TAB 2: SOLAR -->
                        <div class="tab-pane fade" id="tabWspSolar" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal"
                                        data-bs-target="#modalAddSolar">
                                        <i class="ri-add-line me-1"></i> Input Pemakaian Solar
                                    </button>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <input type="date" id="filterSolFrom" class="form-control form-control-sm" style="width:140px">
                                        <span class="fs-12 text-muted">s/d</span>
                                        <input type="date" id="filterSolTo" class="form-control form-control-sm" style="width:140px">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnFilterSol">Filter</button>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-bordered align-middle wr-table mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>Tanggal</th>
                                            <th>Unit / MHE</th>
                                            <th class="text-end">Qty (Liter)</th>
                                            <th class="text-end">SOH Solar (Liter)</th>
                                            <th>Catatan</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodySolar"></tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                                <div class="text-muted fs-12" id="solPaginationInfo">-</div>
                                <ul class="pagination pagination-sm mb-0" id="pagesSolar"></ul>
                            </div>
                        </div>

                        <!-- TAB 3: OUTSTANDING PO IMPORT -->
                        <div class="tab-pane fade" id="tabWspPoImport" role="tabpanel">
                            <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 fs-12">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="ri-information-line fs-16"></i>
                                    <span>Hanya data dengan status <strong>Open</strong> yang ditampilkan pada <strong>Slide 18 (WSP) - Outstanding PO Import</strong>. Upload screenshot SAP / dokumentasi per point.</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnOpenAddPoImport">
                                    <i class="ri-add-line me-1"></i> Input PO Import
                                </button>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <label class="fs-12 fw-semibold mb-0">Filter Status:</label>
                                    <select id="filterPoStatus" class="form-select form-select-sm" style="width:150px">
                                        <option value="open" selected>Open (Tampil)</option>
                                        <option value="closed">Closed</option>
                                        <option value="all">Semua</option>
                                    </select>
                                    <button type="button" class="btn btn-light btn-sm border" id="btnRefreshPoImport">
                                        <i class="ri-refresh-line"></i> Refresh
                                    </button>
                                </div>
                                <div class="text-muted fs-12" id="poImportCountInfo">0 data</div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>No PO</th>
                                            <th>MID</th>
                                            <th>Deskripsi</th>
                                            <th class="text-end">Qty</th>
                                            <th class="text-center">UoM</th>
                                            <th>No PR</th>
                                            <th class="text-center">PR Date</th>
                                            <th style="min-width:180px">Penjelasan</th>
                                            <th class="text-center" style="width:90px">Dokumentasi</th>
                                            <th class="text-center" style="width:80px">Status</th>
                                            <th class="text-center" style="width:60px">Urutan</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyPoImport"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <datalist id="solarUnitList">
        <option value="LOADER"></option>
        <option value="FORKLIFT"></option>
        <option value="GENSET"></option>
        <option value="REACH TRUCK"></option>
    </datalist>

    <!-- Modal Add Batubara -->
    <div class="modal fade" id="modalAddBatubara" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input Data Harian Batubara (Ton)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddBatubara">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="addBbDate" class="form-control form-control-sm"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Qty (Ton) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty" id="addBbQty"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Cancel Qty (Ton) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="cancel_qty" id="addBbCancel"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Reservasi (Ton)</label>
                                <input type="number" step="0.01" min="0" name="total_reservasi" id="addBbTotal"
                                    class="form-control form-control-sm" value="0">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Stock On Hand (Ton) <span class="text-muted fw-normal">(Opsional — kosongkan untuk auto SOH hari ini)</span></label>
                                <input type="number" step="0.01" min="0" name="stock_on_hand" id="addBbSoh"
                                    class="form-control form-control-sm" placeholder="Auto dari WSP jika tanggal hari ini">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Batubara -->
    <div class="modal fade" id="modalEditBatubara" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Data Harian Batubara (Ton)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditBatubara">
                    @csrf
                    <input type="hidden" id="editBbId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editBbDate" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Qty (Ton) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty" id="editBbQty"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Cancel Qty (Ton) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="cancel_qty" id="editBbCancel"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Reservasi (Ton)</label>
                                <input type="number" step="0.01" min="0" name="total_reservasi" id="editBbTotal"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Stock On Hand (Ton)</label>
                                <input type="number" step="0.01" min="0" name="stock_on_hand" id="editBbSoh"
                                    class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Solar -->
    <div class="modal fade" id="modalAddSolar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input Pemakaian Solar (Liter)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddSolar">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control form-control-sm"
                                    value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Unit / MHE <span class="text-danger">*</span></label>
                                <input type="text" name="unit_name" list="solarUnitList" class="form-control form-control-sm"
                                    value="LOADER" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty (Liter) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_liter"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">SOH Solar (Liter) <span class="text-muted fw-normal">(Opsional)</span></label>
                                <input type="number" step="0.01" min="0" name="stock_on_hand"
                                    class="form-control form-control-sm" placeholder="Contoh: 677">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Catatan (Opsional)</label>
                                <input type="text" name="catatan" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Solar -->
    <div class="modal fade" id="modalEditSolar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Pemakaian Solar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditSolar">
                    @csrf
                    <input type="hidden" id="editSolId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editSolDate" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Unit / MHE <span class="text-danger">*</span></label>
                                <input type="text" name="unit_name" id="editSolUnit" list="solarUnitList"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty (Liter) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_liter" id="editSolQty"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">SOH Solar (Liter)</label>
                                <input type="number" step="0.01" min="0" name="stock_on_hand" id="editSolSoh"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Catatan</label>
                                <input type="text" name="catatan" id="editSolNote" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let bbMap = {}, solMap = {};
            let currentPage = 1, solPage = 1;
            const fmt = n => Math.round(Number(n || 0)).toLocaleString('id-ID');
            const esc = s => $('<div>').text(s || '').html();
            const fmtDate = d => {
                if (!d) return '-';
                const p = String(d).substring(0, 10).split('-');
                return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : d;
            };

            function bindAutoTotal(qtyId, cancelId, totalId) {
                $(`${qtyId}, ${cancelId}`).on('input', function() {
                    const q = parseFloat($(qtyId).val()) || 0;
                    const c = parseFloat($(cancelId).val()) || 0;
                    $(totalId).val(Math.max(0, q - c));
                });
            }
            bindAutoTotal('#addBbQty', '#addBbCancel', '#addBbTotal');
            bindAutoTotal('#editBbQty', '#editBbCancel', '#editBbTotal');

            function loadBatubara(page = 1) {
                currentPage = page;
                $.get("{{ route('weekly-report.wsp_batubara.list') }}", {
                    page: page,
                    date_from: $('#filterBbFrom').val(),
                    date_to: $('#filterBbTo').val()
                }, res => {
                    const tbody = $('#tbodyBatubara');
                    if (!res.data || !res.data.length) {
                        tbody.html('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data Stock Batubara.</td></tr>');
                        $('#bbPaginationInfo').text('0 data');
                        $('#pagesBatubara').empty();
                        return;
                    }
                    bbMap = {};
                    const pg = res.pagination || { current_page: 1, last_page: 1, per_page: res.data.length, total: res.data.length };
                    const offset = (pg.current_page - 1) * pg.per_page;
                    let h = '';
                    res.data.forEach((r, i) => {
                        bbMap[r.id] = r;
                        h += `<tr>
                            <td class="text-center text-muted">${offset + i + 1}</td>
                            <td class="fw-semibold font-monospace">${fmtDate(r.tanggal)}</td>
                            <td class="text-end">${fmt(r.qty)}</td>
                            <td class="text-end">${fmt(r.cancel_qty)}</td>
                            <td class="text-end fw-bold text-primary">${fmt(r.total_reservasi)}</td>
                            <td class="text-end fw-semibold">${r.stock_on_hand !== null ? fmt(r.stock_on_hand) : '-'}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-bb" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-bb" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                    $('#bbPaginationInfo').text(`Menampilkan ${pg.from ?? 1}–${pg.to ?? res.data.length} dari ${pg.total} hari`);

                    let pgHtml = '';
                    for (let p = 1; p <= pg.last_page; p++) {
                        pgHtml += `<li class="page-item ${p === pg.current_page ? 'active' : ''}">
                            <a class="page-link bb-page" href="javascript:void(0)" data-page="${p}">${p}</a>
                        </li>`;
                    }
                    $('#pagesBatubara').html(pgHtml);
                });
            }

            $(document).on('click', '.bb-page', function() { loadBatubara(Number($(this).data('page'))); });
            $('#btnFilterBb').on('click', () => loadBatubara(1));

            $('#btnSyncBatubaraSoh').on('click', function() {
                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Recording...');
                $.post("{{ route('weekly-report.wsp_batubara.sync_soh') }}", { _token: "{{ csrf_token() }}" })
                    .done(res => { Swal.fire('Berhasil', res.message, 'success'); loadBatubara(currentPage); })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal merekam SOH.', 'error'))
                    .always(() => btn.prop('disabled', false).html('<i class="ri-refresh-line me-1"></i> Record SOH Hari Ini'));
            });

            $('#formAddBatubara').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wsp_batubara.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddBatubara')).hide();
                        Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1400, showConfirmButton: false });
                        loadBatubara(1);
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan data.', 'error'));
            });

            $(document).on('click', '.btn-edit-bb', function() {
                const r = bbMap[$(this).data('id')];
                if (!r) return;
                $('#editBbId').val(r.id);
                $('#editBbDate').val(String(r.tanggal).substring(0, 10));
                $('#editBbQty').val(r.qty);
                $('#editBbCancel').val(r.cancel_qty);
                $('#editBbTotal').val(r.total_reservasi);
                $('#editBbSoh').val(r.stock_on_hand !== null ? r.stock_on_hand : '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditBatubara')).show();
            });

            $('#formEditBatubara').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wsp-batubara') }}/" + $('#editBbId').val(),
                    method: 'PUT',
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                    data: $(this).serialize(),
                    success: res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditBatubara')).hide();
                        Swal.fire({ icon: 'success', title: 'Diperbarui', text: res.message, timer: 1400, showConfirmButton: false });
                        loadBatubara(currentPage);
                    }
                });
            });

            $(document).on('click', '.btn-del-bb', function() {
                const id = $(this).data('id');
                Swal.fire({ title: 'Hapus data Batubara ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/wsp-batubara') }}/" + id,
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                            success: () => loadBatubara(currentPage)
                        });
                    });
            });

            // --- TAB 2: SOLAR ---
            function loadSolar(page = 1) {
                solPage = page;
                $.get("{{ route('weekly-report.wsp_solar.list') }}", {
                    page: page,
                    date_from: $('#filterSolFrom').val(),
                    date_to: $('#filterSolTo').val()
                }, res => {
                    const tbody = $('#tbodySolar');
                    if (!res.data || !res.data.length) {
                        tbody.html('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data pemakaian Solar.</td></tr>');
                        $('#solPaginationInfo').text('0 data');
                        $('#pagesSolar').empty();
                        return;
                    }
                    solMap = {};
                    const pg = res.pagination || { current_page: 1, last_page: 1, per_page: res.data.length, total: res.data.length };
                    const offset = (pg.current_page - 1) * pg.per_page;
                    let h = '';
                    res.data.forEach((r, i) => {
                        solMap[r.id] = r;
                        h += `<tr>
                            <td class="text-center text-muted">${offset + i + 1}</td>
                            <td class="fw-semibold font-monospace">${fmtDate(r.tanggal)}</td>
                            <td><span class="badge bg-primary-subtle text-primary">${esc(r.unit_name)}</span></td>
                            <td class="text-end fw-bold">${fmt(r.qty_liter)}</td>
                            <td class="text-end fw-semibold">${r.stock_on_hand !== null ? fmt(r.stock_on_hand) : '-'}</td>
                            <td class="fs-12">${esc(r.catatan || '-')}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-sol" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-sol" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                    $('#solPaginationInfo').text(`Menampilkan ${pg.from ?? 1}–${pg.to ?? res.data.length} dari ${pg.total} transaksi`);

                    let pgHtml = '';
                    for (let p = 1; p <= pg.last_page; p++) {
                        pgHtml += `<li class="page-item ${p === pg.current_page ? 'active' : ''}">
                            <a class="page-link sol-page" href="javascript:void(0)" data-page="${p}">${p}</a>
                        </li>`;
                    }
                    $('#pagesSolar').html(pgHtml);
                });
            }

            $(document).on('click', '.sol-page', function() { loadSolar(Number($(this).data('page'))); });
            $('#btnFilterSol').on('click', () => loadSolar(1));

            $('#formAddSolar').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wsp_solar.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddSolar')).hide();
                        Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1400, showConfirmButton: false });
                        loadSolar(1);
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan data.', 'error'));
            });

            $(document).on('click', '.btn-edit-sol', function() {
                const r = solMap[$(this).data('id')];
                if (!r) return;
                $('#editSolId').val(r.id);
                $('#editSolDate').val(String(r.tanggal).substring(0, 10));
                $('#editSolUnit').val(r.unit_name);
                $('#editSolQty').val(r.qty_liter);
                $('#editSolSoh').val(r.stock_on_hand !== null ? r.stock_on_hand : '');
                $('#editSolNote').val(r.catatan || '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSolar')).show();
            });

            $('#formEditSolar').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wsp-solar') }}/" + $('#editSolId').val(),
                    method: 'PUT',
                    headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                    data: $(this).serialize(),
                    success: res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSolar')).hide();
                        Swal.fire({ icon: 'success', title: 'Diperbarui', text: res.message, timer: 1400, showConfirmButton: false });
                        loadSolar(solPage);
                    }
                });
            });

            $(document).on('click', '.btn-del-sol', function() {
                const id = $(this).data('id');
                Swal.fire({ title: 'Hapus data pemakaian Solar ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/wsp-solar') }}/" + id,
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                            success: () => loadSolar(solPage)
                        });
                    });
            });

            // ========== TAB 3: OUTSTANDING PO IMPORT ==========
            let poImportMap = {};

            function escHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function loadPoImport() {
                const status = $('#filterPoStatus').val() || 'open';
                $.get("{{ route('weekly-report.wsp_po_import.list') }}", { status }, res => {
                    const tbody = $('#tbodyPoImport');
                    if (!res.data || !res.data.length) {
                        tbody.html('<tr><td colspan="13" class="text-center text-muted py-4">Belum ada data Outstanding PO Import.</td></tr>');
                        $('#poImportCountInfo').text('0 data');
                        poImportMap = {};
                        return;
                    }
                    poImportMap = {};
                    let h = '';
                    res.data.forEach((r, i) => {
                        poImportMap[r.id] = r;
                        const statusBadge = r.status === 'open'
                            ? '<span class="badge bg-warning-subtle text-warning border border-warning-subtle">Open</span>'
                            : '<span class="badge bg-success-subtle text-success border border-success-subtle">Closed</span>';
                        const imgCell = r.image_url
                            ? `<a href="${escHtml(r.image_url)}" target="_blank" title="Lihat gambar"><img src="${escHtml(r.image_url)}" alt="SAP" style="height:36px;max-width:72px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;"></a>`
                            : '<span class="text-muted fs-11">-</span>';
                        const noteShort = (r.penjelasan || '').length > 90
                            ? escHtml(r.penjelasan.slice(0, 90)) + '...'
                            : escHtml(r.penjelasan || '-');

                        h += `<tr>
                            <td class="text-center text-muted">${i + 1}</td>
                            <td class="fw-semibold font-monospace">${escHtml(r.no_po)}</td>
                            <td class="font-monospace">${escHtml(r.mid)}</td>
                            <td>${escHtml(r.deskripsi)}</td>
                            <td class="text-end fw-semibold">${fmt(r.qty)}</td>
                            <td class="text-center">${escHtml(r.uom)}</td>
                            <td class="font-monospace">${escHtml(r.no_pr || '-')}</td>
                            <td class="text-center font-monospace">${escHtml(r.pr_date_formatted)}</td>
                            <td class="fs-11" style="white-space:pre-line">${noteShort}</td>
                            <td class="text-center">${imgCell}</td>
                            <td class="text-center">${statusBadge}</td>
                            <td class="text-center">${r.sort_order}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-po" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-po" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                    $('#poImportCountInfo').text(`${res.data.length} data`);
                });
            }

            $('#filterPoStatus').on('change', loadPoImport);
            $('#btnRefreshPoImport').on('click', loadPoImport);

            $('#btnOpenAddPoImport').on('click', function() {
                $('#formPoImport')[0].reset();
                $('#poImportId').val('');
                $('#modalPoImportTitle').text('Input Outstanding PO Import (Slide 18)');
                $('#poUom').val('PCS');
                $('#poStatus').val('open');
                $('#poSortOrder').val('0');
                $('#poRemoveImageWrap').addClass('d-none');
                $('#poRemoveImage').prop('checked', false);
                $('#poImagePreviewWrap').addClass('d-none');
                $('#poImagePreview').attr('src', '');
                setPoMidState('idle');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalWspPoImport')).show();
            });

            let poLookupTimer = null;
            function setPoMidState(state, message = '') {
                const hint = $('#poMidLookupHint');
                if (state === 'found') {
                    $('#poDeskripsi, #poUom').prop('readonly', true).addClass('bg-light');
                    hint.removeClass('text-muted text-warning').addClass('text-success').html('<i class="ri-checkbox-circle-line me-1"></i>' + message);
                } else if (state === 'not_found') {
                    $('#poDeskripsi, #poUom').prop('readonly', false).removeClass('bg-light');
                    hint.removeClass('text-muted text-success').addClass('text-warning').html('<i class="ri-alert-line me-1"></i>' + message);
                } else if (state === 'loading') {
                    hint.removeClass('text-success text-warning').addClass('text-muted').text('Mencari MID di Master WSP...');
                } else {
                    $('#poDeskripsi, #poUom').prop('readonly', false).removeClass('bg-light');
                    hint.removeClass('text-success text-warning').addClass('text-muted').text('Masukkan MID untuk auto-isi Deskripsi & UoM dari Master WSP.');
                }
            }

            async function lookupPoMid(mid) {
                const clean = String(mid || '').trim();
                if (!clean) {
                    setPoMidState('idle');
                    return;
                }
                setPoMidState('loading');
                try {
                    const res = await $.get("{{ route('weekly-report.wsp_po_import.lookup_mid') }}", { mid: clean });
                    if (res && res.found && res.data) {
                        $('#poDeskripsi').val(res.data.nama_barang || '');
                        $('#poUom').val(res.data.uom || 'PCS');
                        setPoMidState('found', 'Master WSP ditemukan — Deskripsi & UoM otomatis diisi.');
                    } else {
                        setPoMidState('not_found', 'MID tidak ditemukan di Master WSP — silakan isi Deskripsi & UoM manual.');
                    }
                } catch (err) {
                    setPoMidState('not_found', 'Gagal mengecek Master WSP — silakan isi Deskripsi & UoM manual.');
                }
            }

            $('#poMid').on('input', function() {
                clearTimeout(poLookupTimer);
                const val = $(this).val();
                poLookupTimer = setTimeout(() => lookupPoMid(val), 300);
            });
            $('#poMid').on('blur change', function() {
                clearTimeout(poLookupTimer);
                lookupPoMid($(this).val());
            });

            $(document).on('click', '.btn-edit-po', function() {
                const r = poImportMap[$(this).data('id')];
                if (!r) return;
                $('#formPoImport')[0].reset();
                $('#poImportId').val(r.id);
                $('#modalPoImportTitle').text('Edit Outstanding PO Import');
                $('#poNoPo').val(r.no_po);
                $('#poMid').val(r.mid);
                $('#poDeskripsi').val(r.deskripsi);
                $('#poQty').val(r.qty);
                $('#poUom').val(r.uom || 'PCS');
                $('#poNoPr').val(r.no_pr || '');
                $('#poPrDate').val(r.pr_date_ymd || '');
                $('#poStatus').val(r.status || 'open');
                $('#poSortOrder').val(r.sort_order ?? 0);
                $('#poPenjelasan').val(r.penjelasan || '');
                $('#poRemoveImage').prop('checked', false);

                if (r.image_url) {
                    $('#poRemoveImageWrap').removeClass('d-none');
                    $('#poImagePreviewWrap').removeClass('d-none');
                    $('#poImagePreview').attr('src', r.image_url);
                } else {
                    $('#poRemoveImageWrap').addClass('d-none');
                    $('#poImagePreviewWrap').addClass('d-none');
                    $('#poImagePreview').attr('src', '');
                }
                lookupPoMid(r.mid);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalWspPoImport')).show();
            });

            $('#poImageInput').on('change', function() {
                const file = this.files && this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = ev => {
                        $('#poImagePreview').attr('src', ev.target.result);
                        $('#poImagePreviewWrap').removeClass('d-none');
                    };
                    reader.readAsDataURL(file);
                }
            });

            $('#formPoImport').on('submit', async function(e) {
                e.preventDefault();
                const id = $('#poImportId').val();
                const url = id
                    ? "{{ url('weekly-report/wsp-po-import/update') }}/" + id
                    : "{{ route('weekly-report.wsp_po_import.store') }}";
                const fd = new FormData(this);
                if ($('#poRemoveImage').is(':checked')) {
                    fd.set('remove_image', '1');
                }
                try {
                    const resp = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}",
                            'Accept': 'application/json'
                        },
                        body: fd
                    });
                    const res = await resp.json();
                    if (!resp.ok || !res.status) {
                        throw new Error(res.message || 'Gagal menyimpan data.');
                    }
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalWspPoImport')).hide();
                    Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1400, showConfirmButton: false });
                    loadPoImport();
                } catch (err) {
                    Swal.fire('Gagal', err.message || 'Gagal menyimpan data.', 'error');
                }
            });

            $(document).on('click', '.btn-del-po', function() {
                const id = $(this).data('id');
                Swal.fire({ title: 'Hapus data PO Import ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/wsp-po-import') }}/" + id,
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                            success: () => loadPoImport()
                        });
                    });
            });

            loadBatubara(1);
            loadSolar(1);
            loadPoImport();
        });
    </script>

    <!-- Modal Add/Edit PO Import -->
    <div class="modal fade" id="modalWspPoImport" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalPoImportTitle">Input Outstanding PO Import (Slide 18)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formPoImport" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="poImportId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">No PO <span class="text-danger">*</span></label>
                                <input type="text" name="no_po" id="poNoPo" class="form-control form-control-sm" placeholder="1540000861" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">MID <span class="text-danger">*</span></label>
                                <input type="text" name="mid" id="poMid" class="form-control form-control-sm" placeholder="60027467" required>
                                <div id="poMidLookupHint" class="form-text fs-11 mt-1">Masukkan MID untuk auto-isi Deskripsi &amp; UoM dari Master WSP.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">No PR</label>
                                <input type="text" name="no_pr" id="poNoPr" class="form-control form-control-sm" placeholder="5000026546">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold">Deskripsi <span class="text-muted fw-normal">(Otomatis dari Master WSP)</span></label>
                                <input type="text" name="deskripsi" id="poDeskripsi" class="form-control form-control-sm" placeholder="Terisi otomatis jika MID ada di Master WSP">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold">Qty <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty" id="poQty" class="form-control form-control-sm" value="1" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold">UoM <span class="text-muted fw-normal">(Auto)</span></label>
                                <input type="text" name="uom" id="poUom" class="form-control form-control-sm" value="PCS">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">PR Date</label>
                                <input type="date" name="pr_date" id="poPrDate" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Status</label>
                                <select name="status" id="poStatus" class="form-select form-select-sm">
                                    <option value="open">Open (Tampil di Slide)</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Urutan Tampil</label>
                                <input type="number" min="0" name="sort_order" id="poSortOrder" class="form-control form-control-sm" value="0">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Penjelasan Point</label>
                                <textarea name="penjelasan" id="poPenjelasan" rows="4" class="form-control form-control-sm"
                                    placeholder="Fisik belum diterima WSP.&#10;Material lain pada PO tsb sudah di GR pada : ...&#10;PR User -> ..."></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Screenshot SAP / Dokumentasi (JPG/PNG/WEBP, max 5MB)</label>
                                <input type="file" name="image" id="poImageInput" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                <div class="form-check mt-1 d-none" id="poRemoveImageWrap">
                                    <input class="form-check-input" type="checkbox" id="poRemoveImage">
                                    <label class="form-check-label fs-11 text-danger" for="poRemoveImage">Hapus gambar dokumentasi saat ini</label>
                                </div>
                                <div class="mt-2 d-none" id="poImagePreviewWrap">
                                    <img id="poImagePreview" src="" alt="Preview" style="max-height:140px;border:1px solid #cbd5e1;border-radius:6px;padding:2px;background:#fff;">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
