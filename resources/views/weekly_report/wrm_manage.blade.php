@extends('layouts.app')

@section('title', 'Kelola WRM Report (Slide 10–14) - Weekly Report')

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
                        <i class="ri-database-2-line text-danger me-1"></i> Kelola WRM Report (Slides 10–14)
                        <span class="badge bg-danger-subtle text-danger fs-11 align-middle ms-1">Weekly Report</span>
                    </h4>
                    <p class="text-muted mb-0 fs-13">
                        Data <strong>Slides 10–14</strong> otomatis terhubung ke <strong>Inventory WRM</strong> (Stock On
                        Hand, Inbound, Transfer Produksi, &amp; Susut).
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('weekly-report.slideshow') }}" class="btn btn-danger fw-semibold">
                        <i class="ri-play-circle-line me-1"></i> Slideshow
                    </a>
                </div>
            </div>

            <div class="alert alert-info d-flex align-items-center gap-2 py-2 px-3 mb-3 fs-12">
                <i class="ri-links-line fs-16"></i>
                <div>
                    <strong>Auto-Sync Inventory WRM Aktif:</strong>
                    Slide 10 mengambil data dari <code>wrm_stock_by_date</code> (<code>qty_pallet</code>, atau hitung otomatis <code>qty ÷ master qty_kg</code> jika <code>qty_pallet</code> kosong) yang didistribusikan ke gudang <code>WRM 3</code>/<code>5</code>/<code>6</code>,
                    Slide 11 mengambil Incoming (<code>Kg</code>), Slide 12 mengambil Transfer Produksi
                    (<code>Pallet</code>),
                    Slide 13 mengambil Transfer Gula Kelapa 26 minggu terakhir, dan Slide 14 mengambil Data Susut Gula
                    dari <code>qty_susut_simpan</code> Transfer WRM.
                    Gunakan form di bawah untuk melengkapi <code>WHU MAX PPIC</code>, baris non-SOH (<em>Kapasitas Tidak
                        Dapat Diisi</em>, <em>WPM</em>, <em>MSG PAS</em>, <em>Un Use Location</em>), <code>SUSUT WCP</code>,
                    atau data historis/override.
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <ul class="nav nav-pills wr-tabs gap-2" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active fw-semibold" data-bs-toggle="tab" href="#tabWrmCap" role="tab">
                                <i class="ri-building-2-line me-1"></i> 1. Total Capacity (Slide 10)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabWrmInc" role="tab">
                                <i class="ri-download-line me-1"></i> 2. Incoming Updates (Slide 11)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabWrmTrf" role="tab">
                                <i class="ri-truck-line me-1"></i> 3. Reservasi Produksi (Slide 12)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabWrmGk" role="tab">
                                <i class="ri-line-chart-line me-1"></i> 4. History Gula Kelapa (Slide 13)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabWrmSusut" role="tab">
                                <i class="ri-percent-line me-1"></i> 5. Data Susut Gula (Slide 14)
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: WRM CAPACITY (SLIDE 10) -->
                        <div class="tab-pane fade show active" id="tabWrmCap" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                            data-bs-toggle="modal" data-bs-target="#modalAddCap">
                                            <i class="ri-add-line me-1"></i> Input Baris Manual
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm fw-semibold"
                                            id="btnSyncCapSbd">
                                            <i class="ri-refresh-line me-1"></i> Sync dari Stock By Date
                                        </button>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <select id="filterCapYear" class="form-select form-select-sm" style="width: 100px;">
                                            @foreach ($years as $y)
                                                <option value="{{ $y }}"
                                                    {{ $y == $defaultYear ? 'selected' : '' }}>
                                                    {{ $y }}</option>
                                            @endforeach
                                        </select>
                                        <select id="filterCapWeek" class="form-select form-select-sm"
                                            style="width: 240px;"></select>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 45px;">No</th>
                                            <th>MID</th>
                                            <th>Description</th>
                                            <th>Tipe</th>
                                            <th class="text-end">WRM3</th>
                                            <th class="text-end">WRM5</th>
                                            <th class="text-end">WRM6</th>
                                            <th class="text-end">Aktual WHU</th>
                                            <th class="text-end">WHU Max PPIC</th>
                                            <th class="text-center" style="width: 85px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyCap"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: WRM INCOMING (SLIDE 11) -->
                        <div class="tab-pane fade" id="tabWrmInc" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal"
                                        data-bs-target="#modalAddInc">
                                        <i class="ri-add-line me-1"></i> Input Incoming Manual
                                    </button>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <input type="date" id="filterIncStart" class="form-control form-control-sm"
                                            style="width: 140px;">
                                        <span class="fs-12 text-muted">s/d</span>
                                        <input type="date" id="filterIncEnd" class="form-control form-control-sm"
                                            style="width: 140px;">
                                        <button type="button" id="btnResetInc"
                                            class="btn btn-sm btn-soft-secondary">Reset</button>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th>Tanggal</th>
                                            <th>Item Name</th>
                                            <th class="text-end">Qty (Kg)</th>
                                            <th class="text-center" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyInc"></tbody>
                                </table>
                            </div>
                            <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesInc"></ul>
                        </div>

                        <!-- TAB 3: WRM TRANSFER / RESERVASI PRODUKSI (SLIDE 12) -->
                        <div class="tab-pane fade" id="tabWrmTrf" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#modalAddTrf">
                                        <i class="ri-add-line me-1"></i> Input Transfer Manual
                                    </button>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <input type="date" id="filterTrfStart" class="form-control form-control-sm"
                                            style="width: 140px;">
                                        <span class="fs-12 text-muted">s/d</span>
                                        <input type="date" id="filterTrfEnd" class="form-control form-control-sm"
                                            style="width: 140px;">
                                        <button type="button" id="btnResetTrf"
                                            class="btn btn-sm btn-soft-secondary">Reset</button>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th>Tanggal Transfer</th>
                                            <th>Material / Item</th>
                                            <th class="text-end">Qty (Pallet)</th>
                                            <th class="text-center" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyTrf"></tbody>
                                </table>
                            </div>
                            <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesTrf"></ul>
                        </div>

                        <!-- TAB 4: WRM GULA KELAPA (SLIDE 13) -->
                        <div class="tab-pane fade" id="tabWrmGk" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#modalAddGk">
                                        <i class="ri-add-line me-1"></i> Input History Week
                                    </button>
                                    <select id="filterGkYear" class="form-select form-select-sm" style="width: 110px;">
                                        <option value="0">Semua Tahun</option>
                                        @foreach ($years as $y)
                                            <option value="{{ $y }}" {{ $y == $defaultYear ? 'selected' : '' }}>
                                                {{ $y }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th>Tahun</th>
                                            <th>Week</th>
                                            <th class="text-end">Gula Kelapa B (Kg)</th>
                                            <th class="text-end">Gula Kelapa (Kg)</th>
                                            <th class="text-end">Total Transfer (Kg)</th>
                                            <th class="text-end">Hari Kerja</th>
                                            <th class="text-end">Rata2 / Hari (Kg)</th>
                                            <th class="text-center" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyGk"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 5: WRM DATA SUSUT GULA (SLIDE 14) -->
                        <div class="tab-pane fade" id="tabWrmSusut" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#modalAddSusut">
                                        <i class="ri-add-line me-1"></i> Input / Override Susut
                                    </button>
                                    <div class="d-flex align-items-center gap-2">
                                        <label class="form-label mb-0 fs-12 fw-semibold">Tahun:</label>
                                        <select id="filterSusutYear" class="form-select form-select-sm"
                                            style="width: 110px;">
                                            <option value="0">Semua</option>
                                            @for ($y = $defaultYear + 1; $y >= 2023; $y--)
                                                <option value="{{ $y }}" @selected($y === $defaultYear)>
                                                    {{ $y }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-bordered align-middle wr-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>Periode</th>
                                            <th>Material</th>
                                            <th class="text-end">Qty Susut (Kg)</th>
                                            <th class="text-end">Qty Transfer (Kg)</th>
                                            <th class="text-end">% Susut</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodySusut"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add/Edit Capacity -->
    <div class="modal fade" id="modalAddCap" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input Baris WRM Total Capacity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddCap">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Week (Senin) <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="week_start" id="addCapWeek"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">MID</label>
                                <input type="text" name="mid" class="form-control form-control-sm"
                                    placeholder="20000156">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Tipe Baris</label>
                                <select name="row_type" class="form-select form-select-sm">
                                    <option value="item">Item Material</option>
                                    <option value="unusable">Kapasitas Tidak Dapat Diisi</option>
                                    <option value="wpm">Packaging Material (WPM)</option>
                                    <option value="pas">MSG (PAS)</option>
                                    <option value="unused">Un Use Location</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold">Description <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="description" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Urutan</label>
                                <input type="number" name="sort_order" class="form-control form-control-sm"
                                    value="1">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WRM3</label>
                                <input type="number" min="0" name="wrm3" class="form-control form-control-sm"
                                    value="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WRM5</label>
                                <input type="number" min="0" name="wrm5" class="form-control form-control-sm"
                                    value="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WRM6</label>
                                <input type="number" min="0" name="wrm6" class="form-control form-control-sm"
                                    value="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WHU Max PPIC (Opt)</label>
                                <input type="number" min="0" name="whu_max_ppic"
                                    class="form-control form-control-sm" placeholder="Kosong = -">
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

    <div class="modal fade" id="modalEditCap" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Baris WRM Total Capacity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditCap">
                    @csrf
                    <input type="hidden" id="editCapId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Week (Senin) <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="week_start" id="editCapWeek"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">MID</label>
                                <input type="text" name="mid" id="editCapMid"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Tipe Baris</label>
                                <select name="row_type" id="editCapType" class="form-select form-select-sm">
                                    <option value="item">Item Material</option>
                                    <option value="unusable">Kapasitas Tidak Dapat Diisi</option>
                                    <option value="wpm">Packaging Material (WPM)</option>
                                    <option value="pas">MSG (PAS)</option>
                                    <option value="unused">Un Use Location</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold">Description <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="description" id="editCapDesc"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Urutan</label>
                                <input type="number" name="sort_order" id="editCapSort"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WRM3</label>
                                <input type="number" min="0" name="wrm3" id="editCapWrm3"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WRM5</label>
                                <input type="number" min="0" name="wrm5" id="editCapWrm5"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WRM6</label>
                                <input type="number" min="0" name="wrm6" id="editCapWrm6"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold">WHU Max PPIC (Opt)</label>
                                <input type="number" min="0" name="whu_max_ppic" id="editCapPpic"
                                    class="form-control form-control-sm">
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

    <!-- Modal Add/Edit Incoming -->
    <div class="modal fade" id="modalAddInc" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input WRM Incoming Updates</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddInc">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control form-control-sm"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Nama Item <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="item_name" class="form-control form-control-sm"
                                    placeholder="Contoh: GULA PASIR / GULA TEBU / LI 07020" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Qty (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_kg"
                                    class="form-control form-control-sm" required>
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

    <div class="modal fade" id="modalEditInc" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit WRM Incoming</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditInc">
                    @csrf
                    <input type="hidden" id="editIncId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editIncTanggal"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Nama Item <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="item_name" id="editIncItem"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Qty (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_kg" id="editIncQty"
                                    class="form-control form-control-sm" required>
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

    <!-- Modal Add/Edit Transfer -->
    <div class="modal fade" id="modalAddTrf" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input Transfer WRM ke Produksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddTrf">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal Transfer <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control form-control-sm"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Material / Item <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="item_name" class="form-control form-control-sm"
                                    placeholder="Contoh: GULA PASIR / GULA TEBU / GARAM HALUS" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Qty (Pallet) <span
                                        class="text-danger">*</span></label>
                                <input type="number" min="0" name="qty_pallet"
                                    class="form-control form-control-sm" required>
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

    <div class="modal fade" id="modalEditTrf" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Transfer WRM ke Produksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditTrf">
                    @csrf
                    <input type="hidden" id="editTrfId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal Transfer <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editTrfTanggal"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Material / Item <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="item_name" id="editTrfItem"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Qty (Pallet) <span
                                        class="text-danger">*</span></label>
                                <input type="number" min="0" name="qty_pallet" id="editTrfQty"
                                    class="form-control form-control-sm" required>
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

    <!-- Modal Add/Edit Gula Kelapa -->
    <div class="modal fade" id="modalAddGk" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input History Transfer Gula Kelapa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddGk">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" class="form-control form-control-sm"
                                    value="{{ $defaultYear }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Week Ke- <span
                                        class="text-danger">*</span></label>
                                <input type="number" min="1" max="53" name="week_number"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Gula Kelapa B (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="gula_kelapa_b_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Gula Kelapa (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="gula_kelapa_kg"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Hari Kerja</label>
                                <input type="number" min="1" max="7" name="working_days"
                                    class="form-control form-control-sm" value="6">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Rata2 / Hari (Opt)</label>
                                <input type="number" step="0.01" min="0" name="avg_per_day_kg"
                                    class="form-control form-control-sm" placeholder="Auto Total / Hari">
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

    <div class="modal fade" id="modalEditGk" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit History Transfer Gula Kelapa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditGk">
                    @csrf
                    <input type="hidden" id="editGkId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" id="editGkYear"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Week Ke- <span
                                        class="text-danger">*</span></label>
                                <input type="number" min="1" max="53" name="week_number" id="editGkWeek"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Gula Kelapa B (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="gula_kelapa_b_kg"
                                    id="editGkB" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Gula Kelapa (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="gula_kelapa_kg"
                                    id="editGkReg" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Hari Kerja</label>
                                <input type="number" min="1" max="7" name="working_days" id="editGkDays"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Rata2 / Hari (Opt)</label>
                                <input type="number" step="0.01" min="0" name="avg_per_day_kg"
                                    id="editGkAvg" class="form-control form-control-sm" placeholder="Auto Total / Hari">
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

    <!-- Modal Add/Edit Susut -->
    <div class="modal fade" id="modalAddSusut" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Input / Override Data Susut Gula</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAddSusut">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" class="form-control form-control-sm"
                                    value="{{ $defaultYear }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Bulan <span
                                        class="text-danger">*</span></label>
                                <select name="month" class="form-select form-select-sm" required>
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" @selected($m === (int) date('n'))>
                                            {{ str_pad($m, 2, '0', STR_PAD_LEFT) }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Material <span
                                        class="text-danger">*</span></label>
                                <select name="material_name" class="form-select form-select-sm" required>
                                    <option value="GULA KELAPA">GULA KELAPA</option>
                                    <option value="GULA KELAPA GRADE B">GULA KELAPA GRADE B</option>
                                    <option value="GULA TEBU">GULA TEBU</option>
                                    <option value="GULA TEBU MALANG">GULA TEBU MALANG</option>
                                    <option value="GLUKOSA">GLUKOSA</option>
                                    <option value="FRUKTOSA">FRUKTOSA</option>
                                    <option value="SUSUT WCP">SUSUT WCP</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Susut (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_susut"
                                    class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Transfer (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_transfer"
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

    <div class="modal fade" id="modalEditSusut" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Data Susut Gula</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditSusut">
                    @csrf
                    <input type="hidden" id="editSusutId">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" id="editSusutYear"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Bulan <span
                                        class="text-danger">*</span></label>
                                <select name="month" id="editSusutMonth" class="form-select form-select-sm"
                                    required>
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}">{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Material <span
                                        class="text-danger">*</span></label>
                                <select name="material_name" id="editSusutMat" class="form-select form-select-sm"
                                    required>
                                    <option value="GULA KELAPA">GULA KELAPA</option>
                                    <option value="GULA KELAPA GRADE B">GULA KELAPA GRADE B</option>
                                    <option value="GULA TEBU">GULA TEBU</option>
                                    <option value="GULA TEBU MALANG">GULA TEBU MALANG</option>
                                    <option value="GLUKOSA">GLUKOSA</option>
                                    <option value="FRUKTOSA">FRUKTOSA</option>
                                    <option value="SUSUT WCP">SUSUT WCP</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Susut (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_susut"
                                    id="editSusutQty" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Transfer (Kg) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_transfer"
                                    id="editSusutTrf" class="form-control form-control-sm" required>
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
            const monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            let capMap = {},
                incMap = {},
                trfMap = {},
                gkMap = {},
                susutMap = {};
            let incPage = 1,
                trfPage = 1;

            const fmt = n => Number(n || 0).toLocaleString('id-ID');
            const esc = s => $('<div>').text(s || '').html();
            const fmtDate = d => {
                if (!d) return '-';
                const p = String(d).substring(0, 10).split('-');
                return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : d;
            };

            function populateCapWeeks(year) {
                const y = Number(year) || new Date().getFullYear();
                let d = new Date(y, 0, 1);
                const day = d.getDay();
                d.setDate(d.getDate() + (day === 0 ? -6 : 1 - day));
                const opts = [];
                const end = new Date(y, 11, 31);
                while (d <= end) {
                    const mon = new Date(d);
                    const sat = new Date(d);
                    sat.setDate(sat.getDate() + 5);
                    if (sat.getFullYear() === y) {
                        const iso =
                            `${mon.getFullYear()}-${String(mon.getMonth()+1).padStart(2,'0')}-${String(mon.getDate()).padStart(2,'0')}`;
                        const wom = Math.ceil(sat.getDate() / 7);
                        opts.push({
                            value: iso,
                            label: `W${wom} ${monthNames[sat.getMonth()+1]} (${fmtDate(iso)})`
                        });
                    }
                    d.setDate(d.getDate() + 7);
                }
                const $sel = $('#filterCapWeek').empty();
                opts.reverse().forEach(o => $sel.append(`<option value="${o.value}">${o.label}</option>`));
                $('#addCapWeek').val($('#filterCapWeek').val());
            }

            function loadCap() {
                $.get("{{ route('weekly-report.wrm.capacity.list') }}", {
                    week_start: $('#filterCapWeek').val()
                }).done(res => {
                    const tbody = $('#tbodyCap');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada data week ini. Klik <strong>Muat Template 16 Baris</strong> atau <strong>Input Baris Manual</strong>.</td></tr>'
                        );
                        return;
                    }
                    capMap = {};
                    let h = '';
                    res.data.forEach((r, i) => {
                        capMap[r.id] = r;
                        const akt = Number(r.wrm3 || 0) + Number(r.wrm5 || 0) + Number(r.wrm6 || 0);
                        h += `<tr>
                            <td class="text-center text-muted">${i + 1}</td>
                            <td class="font-monospace">${esc(r.mid || '-')}</td>
                            <td class="fw-semibold">${esc(r.description)}</td>
                            <td><span class="badge bg-light text-dark">${esc(r.row_type)}</span></td>
                            <td class="text-end">${fmt(r.wrm3)}</td>
                            <td class="text-end">${fmt(r.wrm5)}</td>
                            <td class="text-end">${fmt(r.wrm6)}</td>
                            <td class="text-end fw-bold">${fmt(akt)}</td>
                            <td class="text-end">${r.whu_max_ppic !== null ? fmt(r.whu_max_ppic) : '-'}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-cap me-1" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-cap" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                });
            }

            $('#filterCapYear').on('change', function() {
                populateCapWeeks($(this).val());
                loadCap();
            });
            $('#filterCapWeek').on('change', function() {
                $('#addCapWeek').val($(this).val());
                loadCap();
            });

            $('#btnSyncCapSbd').on('click', function() {
                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Syncing...');
                $.post("{{ route('weekly-report.wrm.capacity.sync') }}", {
                    _token: "{{ csrf_token() }}",
                    week_start: $('#filterCapWeek').val()
                }).done(res => {
                    Swal.fire('Berhasil', res.message, 'success');
                    loadCap();
                }).fail(xhr => Swal.fire('Info', xhr.responseJSON?.message || 'Gagal sync dari Stock By Date.', 'warning'))
                .always(() => {
                    btn.prop('disabled', false).html('<i class="ri-refresh-line me-1"></i> Sync dari Stock By Date');
                });
            });

            $('#formAddCap').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wrm.capacity.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddCap'))
                            .hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1400,
                            showConfirmButton: false
                        });
                        loadCap();
                    }).fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan.',
                        'error'));
            });

            $(document).on('click', '.btn-edit-cap', function() {
                const r = capMap[$(this).data('id')];
                if (!r) return;
                $('#editCapId').val(r.id);
                $('#editCapWeek').val(String(r.week_start || '').substring(0, 10));
                $('#editCapMid').val(r.mid || '');
                $('#editCapType').val(r.row_type);
                $('#editCapDesc').val(r.description);
                $('#editCapSort').val(r.sort_order);
                $('#editCapWrm3').val(r.wrm3);
                $('#editCapWrm5').val(r.wrm5);
                $('#editCapWrm6').val(r.wrm6);
                $('#editCapPpic').val(r.whu_max_ppic ?? '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditCap')).show();
            });

            $('#formEditCap').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editCapId').val();
                $.ajax({
                    url: "{{ url('weekly-report/wrm/capacity/update') }}/" + id,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditCap')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Diperbarui',
                            text: res.message,
                            timer: 1400,
                            showConfirmButton: false
                        });
                        loadCap();
                    }
                });
            });

            $(document).on('click', '.btn-del-cap', function() {
                const id = $(this).data('id');
                Swal.fire({
                        title: 'Hapus baris ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33'
                    })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        $.ajax({
                            url: "{{ url('weekly-report/wrm/capacity/delete') }}/" + id,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            },
                            success: () => loadCap()
                        });
                    });
            });

            function loadInc(page = 1) {
                incPage = page;
                $.get("{{ route('weekly-report.wrm.incoming.list') }}", {
                    page,
                    date_from: $('#filterIncStart').val(),
                    date_to: $('#filterIncEnd').val()
                }).done(res => {
                    const tbody = $('#tbodyInc');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="5" class="text-center py-4 text-muted">Belum ada data Incoming WRM.</td></tr>'
                        );
                        return;
                    }
                    incMap = {};
                    const offset = (Number(res.pagination.current_page) - 1) * Number(res.pagination
                        .per_page);
                    let h = '';
                    res.data.forEach((r, i) => {
                        incMap[r.id] = r;
                        h += `<tr>
                            <td class="text-center text-muted">${offset + i + 1}</td>
                            <td class="font-monospace">${fmtDate(r.tanggal)}</td>
                            <td class="fw-semibold">${esc(r.item_name)}</td>
                            <td class="text-end fw-bold">${fmt(r.qty_kg)} Kg</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-inc me-1" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-inc" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                });
            }

            $('#filterIncStart, #filterIncEnd').on('change', () => loadInc(1));
            $('#btnResetInc').on('click', () => {
                $('#filterIncStart, #filterIncEnd').val('');
                loadInc(1);
            });
            $('#formAddInc').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wrm.incoming.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddInc'))
                            .hide();
                        loadInc(1);
                    });
            });
            $(document).on('click', '.btn-edit-inc', function() {
                const r = incMap[$(this).data('id')];
                if (!r) return;
                $('#editIncId').val(r.id);
                $('#editIncTanggal').val(String(r.tanggal || '').substring(0, 10));
                $('#editIncItem').val(r.item_name);
                $('#editIncQty').val(r.qty_kg);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditInc')).show();
            });
            $('#formEditInc').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wrm/incoming/update') }}/" + $('#editIncId').val(),
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: () => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditInc')).hide();
                        loadInc(incPage);
                    }
                });
            });
            $(document).on('click', '.btn-del-inc', function() {
                const id = $(this).data('id');
                Swal.fire({
                        title: 'Hapus data ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33'
                    })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/wrm/incoming/delete') }}/" + id,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            },
                            success: () => loadInc(incPage)
                        });
                    });
            });

            function loadTrf(page = 1) {
                trfPage = page;
                $.get("{{ route('weekly-report.wrm.transfer.list') }}", {
                    page,
                    date_from: $('#filterTrfStart').val(),
                    date_to: $('#filterTrfEnd').val()
                }).done(res => {
                    const tbody = $('#tbodyTrf');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="5" class="text-center py-4 text-muted">Belum ada data Transfer WRM.</td></tr>'
                        );
                        return;
                    }
                    trfMap = {};
                    const offset = (Number(res.pagination.current_page) - 1) * Number(res.pagination
                        .per_page);
                    let h = '';
                    res.data.forEach((r, i) => {
                        trfMap[r.id] = r;
                        h += `<tr>
                            <td class="text-center text-muted">${offset + i + 1}</td>
                            <td class="font-monospace">${fmtDate(r.tanggal)}</td>
                            <td class="fw-semibold">${esc(r.item_name)}</td>
                            <td class="text-end fw-bold">${fmt(r.qty_pallet)} Pal</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-trf me-1" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-trf" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                });
            }

            $('#filterTrfStart, #filterTrfEnd').on('change', () => loadTrf(1));
            $('#btnResetTrf').on('click', () => {
                $('#filterTrfStart, #filterTrfEnd').val('');
                loadTrf(1);
            });
            $('#formAddTrf').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wrm.transfer.store') }}", $(this).serialize())
                    .done(() => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddTrf'))
                            .hide();
                        loadTrf(1);
                    });
            });
            $(document).on('click', '.btn-edit-trf', function() {
                const r = trfMap[$(this).data('id')];
                if (!r) return;
                $('#editTrfId').val(r.id);
                $('#editTrfTanggal').val(String(r.tanggal || '').substring(0, 10));
                $('#editTrfItem').val(r.item_name);
                $('#editTrfQty').val(r.qty_pallet);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditTrf')).show();
            });
            $('#formEditTrf').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wrm/transfer/update') }}/" + $('#editTrfId').val(),
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: () => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditTrf')).hide();
                        loadTrf(trfPage);
                    }
                });
            });
            $(document).on('click', '.btn-del-trf', function() {
                const id = $(this).data('id');
                Swal.fire({
                        title: 'Hapus data ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33'
                    })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/wrm/transfer/delete') }}/" + id,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            },
                            success: () => loadTrf(trfPage)
                        });
                    });
            });

            function loadGk() {
                $.get("{{ route('weekly-report.wrm.gula_kelapa.list') }}", {
                    year: $('#filterGkYear').val()
                }).done(res => {
                    const tbody = $('#tbodyGk');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data History Gula Kelapa.</td></tr>'
                        );
                        return;
                    }
                    gkMap = {};
                    let h = '';
                    res.data.forEach((r, i) => {
                        gkMap[r.id] = r;
                        h += `<tr>
                            <td class="text-center text-muted">${i + 1}</td>
                            <td class="fw-bold">${r.year}</td>
                            <td class="fw-bold">Week ${r.week_number}</td>
                            <td class="text-end">${fmt(r.gula_kelapa_b_kg)}</td>
                            <td class="text-end">${fmt(r.gula_kelapa_kg)}</td>
                            <td class="text-end fw-bold text-primary">${fmt(r.total_transfer_kg)}</td>
                            <td class="text-end">${r.working_days}</td>
                            <td class="text-end fw-semibold text-success">${fmt(r.avg_per_day_kg)}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-gk me-1" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-gk" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                });
            }

            $('#filterGkYear').on('change', loadGk);
            $('#formAddGk').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wrm.gula_kelapa.store') }}", $(this).serialize())
                    .done(() => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddGk'))
                            .hide();
                        loadGk();
                    });
            });
            $(document).on('click', '.btn-edit-gk', function() {
                const r = gkMap[$(this).data('id')];
                if (!r) return;
                $('#editGkId').val(r.id);
                $('#editGkYear').val(r.year);
                $('#editGkWeek').val(r.week_number);
                $('#editGkB').val(r.gula_kelapa_b_kg);
                $('#editGkReg').val(r.gula_kelapa_kg);
                $('#editGkDays').val(r.working_days);
                $('#editGkAvg').val(r.avg_per_day_kg);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditGk')).show();
            });
            $('#formEditGk').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wrm/gula-kelapa/update') }}/" + $('#editGkId')
                        .val(),
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: () => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditGk')).hide();
                        loadGk();
                    }
                });
            });
            $(document).on('click', '.btn-del-gk', function() {
                const id = $(this).data('id');
                Swal.fire({
                        title: 'Hapus data ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33'
                    })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/wrm/gula-kelapa/delete') }}/" + id,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            },
                            success: () => loadGk()
                        });
                    });
            });

            function loadSusut() {
                $.get("{{ route('weekly-report.wrm.susut.list') }}", {
                    year: $('#filterSusutYear').val()
                }, res => {
                    const tbody = $('#tbodySusut');
                    if (!res.data || !res.data.length) {
                        tbody.html(
                            '<tr><td colspan="7" class="text-center text-muted py-4">Belum ada override manual Susut Gula (data otomatis ditarik dari Transfer WRM).</td></tr>'
                        );
                        return;
                    }
                    susutMap = {};
                    let h = '';
                    res.data.forEach((r, i) => {
                        susutMap[r.id] = r;
                        const pct = Number(r.qty_transfer) > 0 ?
                            ((Number(r.qty_susut) / Number(r.qty_transfer)) * 100).toFixed(3).replace('.', ',') + '%' :
                            '0,000%';
                        h += `<tr>
                            <td class="text-center text-muted">${i+1}</td>
                            <td class="fw-semibold">${monthNames[r.month] || r.month} ${r.year}</td>
                            <td class="fw-semibold">${esc(r.material_name)}</td>
                            <td class="text-end">${fmt(r.qty_susut)}</td>
                            <td class="text-end">${fmt(r.qty_transfer)}</td>
                            <td class="text-end fw-semibold">${pct}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-susut" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-del-susut" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                            </td>
                        </tr>`;
                    });
                    tbody.html(h);
                });
            }

            $('#filterSusutYear').on('change', loadSusut);
            $('#formAddSusut').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.wrm.susut.store') }}", $(this).serialize())
                    .done(() => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddSusut'))
                            .hide();
                        loadSusut();
                    });
            });
            $(document).on('click', '.btn-edit-susut', function() {
                const r = susutMap[$(this).data('id')];
                if (!r) return;
                $('#editSusutId').val(r.id);
                $('#editSusutYear').val(r.year);
                $('#editSusutMonth').val(r.month);
                $('#editSusutMat').val(r.material_name);
                $('#editSusutQty').val(r.qty_susut);
                $('#editSusutTrf').val(r.qty_transfer);
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSusut')).show();
            });
            $('#formEditSusut').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ url('weekly-report/wrm/susut') }}/" + $('#editSusutId').val(),
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: () => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditSusut')).hide();
                        loadSusut();
                    }
                });
            });
            $(document).on('click', '.btn-del-susut', function() {
                const id = $(this).data('id');
                Swal.fire({
                        title: 'Hapus data susut ini?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33'
                    })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/wrm/susut') }}/" + id,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            },
                            success: () => loadSusut()
                        });
                    });
            });

            populateCapWeeks($('#filterCapYear').val());
            loadCap();
            loadInc(1);
            loadTrf(1);
            loadGk();
            loadSusut();
        });
    </script>
@endsection
