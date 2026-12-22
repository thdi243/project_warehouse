@extends('layouts.app')

@section('title', 'Kelola WLQ Report (Slide 15) - Weekly Report')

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
                        <i class="ri-drop-line text-danger me-1"></i> Kelola WLQ Report (Slide 15)
                        <span class="badge bg-danger-subtle text-danger fs-11 align-middle ms-1">Weekly Report</span>
                    </h4>
                    <p class="text-muted mb-0 fs-13">
                        Input data mingguan <strong>Stock Tanki Glukosa (B008) &amp; Fruktosa/HFCS (B009)</strong> serta data
                        harian <strong>Transfer ke Produksi &amp; Incoming WLQ (Kg)</strong>.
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
                            <a class="nav-link active fw-semibold" data-bs-toggle="tab" href="#tabWlqStock" role="tab">
                                <i class="ri-database-line me-1"></i> 1. Stock Tanki Mingguan &amp; Note
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabWlqDaily" role="tab">
                                <i class="ri-exchange-line me-1"></i> 2. Transfer &amp; Incoming Harian (Kg)
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: STOCK TANKI MINGGUAN -->
                        <div class="tab-pane fade show active" id="tabWlqStock" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal"
                                    data-bs-target="#modalAddWlqStock">
                                    <i class="ri-add-line me-1"></i> Input Stock Tanki Mingguan
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-bordered align-middle wr-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>Week (Senin)</th>
                                            <th class="text-end">Glukosa Aktual (Kg)</th>
                                            <th class="text-end">Glukosa SAP (Kg)</th>
                                            <th class="text-end">Fruktosa Aktual (Kg)</th>
                                            <th class="text-end">Fruktosa SAP (Kg)</th>
                                            <th>Note</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyWlqStock"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: TRANSFER & INCOMING HARIAN -->
                        <div class="tab-pane fade" id="tabWlqDaily" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#modalAddWlqDaily">
                                        <i class="ri-add-line me-1"></i> Input Data Harian WLQ
                                    </button>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="date" id="filterWlqFrom" class="form-control form-control-sm">
                                        <span class="fs-12 text-muted">s/d</span>
                                        <input type="date" id="filterWlqTo" class="form-control form-control-sm">
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                            id="btnFilterWlqDaily">Filter</button>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-bordered align-middle wr-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>Tanggal</th>
                                            <th class="text-end">Transfer Glukosa (Kg)</th>
                                            <th class="text-end">Transfer HFCS (Kg)</th>
                                            <th class="text-end">Incoming Glukosa (Kg)</th>
                                            <th class="text-end">Incoming HFCS (Kg)</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyWlqDaily"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add Stock Tanki -->
    <div class="modal fade" id="modalAddWlqStock" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input Stock Tanki WLQ Mingguan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddWlqStock">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Week (Senin) <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="week_start" class="form-control form-control-sm"
                                    value="{{ $defaultWeek }}" required>
                            </div>
                            <div class="col-12 mt-2">
                                <h6 class="fw-bold text-primary mb-1 fs-13">Tanki 400 — B008 GLUKOSA</h6>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Max Cap (Ton)</label>
                                <input type="number" step="0.1" min="1" name="glukosa_max_ton"
                                    class="form-control form-control-sm" value="540" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Aktual Stock (Kg)</label>
                                <input type="number" step="0.01" min="0" name="glukosa_aktual_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock SAP (Kg)</label>
                                <input type="number" step="0.01" min="0" name="glukosa_sap_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock HMI (Kg)</label>
                                <input type="number" step="0.01" min="0" name="glukosa_hmi_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-12 mt-2">
                                <h6 class="fw-bold text-warning mb-1 fs-13">Tanki 960 — B009 FRUKTOSA (HFCS)</h6>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Max Cap (Ton)</label>
                                <input type="number" step="0.1" min="1" name="fruktosa_max_ton"
                                    class="form-control form-control-sm" value="1200" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Aktual Stock (Kg)</label>
                                <input type="number" step="0.01" min="0" name="fruktosa_aktual_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock SAP (Kg)</label>
                                <input type="number" step="0.01" min="0" name="fruktosa_sap_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock HMI (Kg)</label>
                                <input type="number" step="0.01" min="0" name="fruktosa_hmi_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-12 mt-2">
                                <label class="form-label fs-12 fw-semibold">Note (1 poin per baris)</label>
                                <textarea name="note" rows="3" class="form-control form-control-sm"
                                    placeholder="Glukosa hasil draine = 2.680 kg&#10;Fruktosa hasil draine = 3.783 kg&#10;Fruktosa reject = 1.434 kg"></textarea>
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

    <!-- Modal Edit Stock Tanki -->
    <div class="modal fade" id="modalEditWlqStock" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Stock Tanki WLQ Mingguan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditWlqStock">
                    @csrf
                    <input type="hidden" id="editWlqStockId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Week (Senin) <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="week_start" id="editWlqWeek"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 mt-2">
                                <h6 class="fw-bold text-primary mb-1 fs-13">Tanki 400 — B008 GLUKOSA</h6>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Max Cap (Ton)</label>
                                <input type="number" step="0.1" min="1" name="glukosa_max_ton"
                                    id="editGlukMax" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Aktual Stock (Kg)</label>
                                <input type="number" step="0.01" min="0" name="glukosa_aktual_kg"
                                    id="editGlukAkt" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock SAP (Kg)</label>
                                <input type="number" step="0.01" min="0" name="glukosa_sap_kg"
                                    id="editGlukSap" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock HMI (Kg)</label>
                                <input type="number" step="0.01" min="0" name="glukosa_hmi_kg"
                                    id="editGlukHmi" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 mt-2">
                                <h6 class="fw-bold text-warning mb-1 fs-13">Tanki 960 — B009 FRUKTOSA (HFCS)</h6>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Max Cap (Ton)</label>
                                <input type="number" step="0.1" min="1" name="fruktosa_max_ton"
                                    id="editFrukMax" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Aktual Stock (Kg)</label>
                                <input type="number" step="0.01" min="0" name="fruktosa_aktual_kg"
                                    id="editFrukAkt" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock SAP (Kg)</label>
                                <input type="number" step="0.01" min="0" name="fruktosa_sap_kg"
                                    id="editFrukSap" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">Stock HMI (Kg)</label>
                                <input type="number" step="0.01" min="0" name="fruktosa_hmi_kg"
                                    id="editFrukHmi" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 mt-2">
                                <label class="form-label fs-12 fw-semibold">Note</label>
                                <textarea name="note" id="editWlqNote" rows="3" class="form-control form-control-sm"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark">Simpan
                            Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Daily WLQ -->
    <div class="modal fade" id="modalAddWlqDaily" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input Transfer &amp; Incoming Harian WLQ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddWlqDaily">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Transfer Glukosa (Kg)</label>
                                <input type="number" step="0.01" min="0" name="transfer_glukosa_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Transfer HFCS (Kg)</label>
                                <input type="number" step="0.01" min="0" name="transfer_hfcs_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Incoming Glukosa (Kg)</label>
                                <input type="number" step="0.01" min="0" name="incoming_glukosa_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Incoming HFCS (Kg)</label>
                                <input type="number" step="0.01" min="0" name="incoming_hfcs_kg"
                                    class="form-control form-control-sm" value="0" required>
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

    <!-- Modal Edit Daily WLQ -->
    <div class="modal fade" id="modalEditWlqDaily" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Transfer &amp; Incoming Harian WLQ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditWlqDaily">
                    @csrf
                    <input type="hidden" id="editWlqDailyId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editWlqDailyDate"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Transfer Glukosa (Kg)</label>
                                <input type="number" step="0.01" min="0" name="transfer_glukosa_kg"
                                    id="editWlqTrGluk" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Transfer HFCS (Kg)</label>
                                <input type="number" step="0.01" min="0" name="transfer_hfcs_kg"
                                    id="editWlqTrHfcs" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Incoming Glukosa (Kg)</label>
                                <input type="number" step="0.01" min="0" name="incoming_glukosa_kg"
                                    id="editWlqInGluk" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Incoming HFCS (Kg)</label>
                                <input type="number" step="0.01" min="0" name="incoming_hfcs_kg"
                                    id="editWlqInHfcs" class="form-control form-control-sm" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark">Simpan
                            Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let stockMap = {},
                dailyMap = {};
            const fmt = n => Math.round(Number(n || 0)).toLocaleString('id-ID');
            const esc = s => $('<div>').text(s || '').html();
            const fmtDate = d => {
                if (!d) return '-';
                const p = String(d).substring(0, 10).split('-');
                return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : d;
            };

            function loadStock() {
                $.get("{{ route('weekly-report.wlq.stock.list') }}", res => {
                    const tbody = $('#tbodyWlqStock');
                    if (!res.data || !res.data.length) {
                        tbody.html(
                            '<tr><td colspan="8" class="text-center text-muted py-4">Belum ada data Stock Tanki WLQ.</td></tr>'
                        );
                        return;
                    }
                    stockMap = {};
                    let h = '';
                    res.data.forEach((r, i) => {
                        stockMap[r.id] = r;
                        h += `<tr>
                            <td class="text-center text-muted">${i+1}</td>
                            <td class="fw-semibold">${fmtDate(r.week_start)}</td>
                            <td class="text-end">${fmt(r.glukosa_aktual_kg)}</td>
                            <td class="text-end">${fmt(r.glukosa_sap_kg)}</td>
                            <td class="text-end">${fmt(r.fruktosa_aktual_kg)}</td>
                            <td class="text-end">${fmt(r.fruktosa_sap_kg)}</td>
                            <td class="fs-12">${esc(r.note)}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-stock" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-stock" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                });
            }

            $('#formAddWlqStock').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wlq.stock.store') }}", $(this).serialize()).done(() => {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddWlqStock'))
                        .hide();
                    loadStock();
                });
            });

            $(document).on('click', '.btn-edit-stock', function() {
                const r = stockMap[$(this).data('id')];
                if (!r) return;
                $('#editWlqStockId').val(r.id);
                $('#editWlqWeek').val(String(r.week_start).substring(0, 10));
                $('#editGlukMax').val(r.glukosa_max_ton);
                $('#editGlukAkt').val(r.glukosa_aktual_kg);
                $('#editGlukSap').val(r.glukosa_sap_kg);
                $('#editGlukHmi').val(r.glukosa_hmi_kg);
                $('#editFrukMax').val(r.fruktosa_max_ton);
                $('#editFrukAkt').val(r.fruktosa_aktual_kg);
                $('#editFrukSap').val(r.fruktosa_sap_kg);
                $('#editFrukHmi').val(r.fruktosa_hmi_kg);
                $('#editWlqNote').val(r.note || '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditWlqStock')).show();
            });

            $('#formEditWlqStock').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wlq/stock') }}/" + $('#editWlqStockId').val(),
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: () => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditWlqStock')).hide();
                        loadStock();
                    }
                });
            });

            $(document).on('click', '.btn-del-stock', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data stock tanki ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33'
                }).then(r => {
                    if (r.isConfirmed) $.ajax({
                        url: "{{ url('weekly-report/wlq/stock') }}/" + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        success: () => loadStock()
                    });
                });
            });

            function loadDaily() {
                $.get("{{ route('weekly-report.wlq.daily.list') }}", {
                    date_from: $('#filterWlqFrom').val(),
                    date_to: $('#filterWlqTo').val()
                }, res => {
                    const tbody = $('#tbodyWlqDaily');
                    if (!res.data || !res.data.length) {
                        tbody.html(
                            '<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data harian WLQ.</td></tr>'
                        );
                        return;
                    }
                    dailyMap = {};
                    let h = '';
                    res.data.forEach((r, i) => {
                        dailyMap[r.id] = r;
                        h += `<tr>
                            <td class="text-center text-muted">${i+1}</td>
                            <td class="fw-semibold">${fmtDate(r.tanggal)}</td>
                            <td class="text-end">${fmt(r.transfer_glukosa_kg)}</td>
                            <td class="text-end">${fmt(r.transfer_hfcs_kg)}</td>
                            <td class="text-end">${fmt(r.incoming_glukosa_kg)}</td>
                            <td class="text-end">${fmt(r.incoming_hfcs_kg)}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-daily" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-daily" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                });
            }

            $('#btnFilterWlqDaily').on('click', loadDaily);
            $('#formAddWlqDaily').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wlq.daily.store') }}", $(this).serialize()).done(() => {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddWlqDaily'))
                        .hide();
                    loadDaily();
                });
            });

            $(document).on('click', '.btn-edit-daily', function() {
                const r = dailyMap[$(this).data('id')];
                if (!r) return;
                $('#editWlqDailyId').val(r.id);
                $('#editWlqDailyDate').val(String(r.tanggal).substring(0, 10));
                $('#editWlqTrGluk').val(r.transfer_glukosa_kg);
                $('#editWlqTrHfcs').val(r.transfer_hfcs_kg);
                $('#editWlqInGluk').val(r.incoming_glukosa_kg);
                $('#editWlqInHfcs').val(r.incoming_hfcs_kg);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditWlqDaily')).show();
            });

            $('#formEditWlqDaily').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wlq/daily') }}/" + $('#editWlqDailyId').val(),
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: () => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditWlqDaily')).hide();
                        loadDaily();
                    }
                });
            });

            $(document).on('click', '.btn-del-daily', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data harian ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33'
                }).then(r => {
                    if (r.isConfirmed) $.ajax({
                        url: "{{ url('weekly-report/wlq/daily') }}/" + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        success: () => loadDaily()
                    });
                });
            });

            loadStock();
            loadDaily();
        });
    </script>
@endsection
