@extends('layouts.app')

@section('title', 'Kelola WFG Throughput - Weekly Report')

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
            padding: 8px 10px;
            vertical-align: middle;
        }

        .wr-sortable {
            cursor: pointer;
            user-select: none;
            /* white-space: nowrap; */
        }

        .wr-sortable:hover {
            background-color: rgba(var(--vz-primary-rgb, 64, 81, 137), 0.08);
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="mb-sm-0">Kelola Data WFG Throughput (Slide 2-3)</h4>
                            <small class="text-muted">Halaman khusus pengelolaan data <strong>WFG Throughput</strong> untuk
                                Weekly Report.</small>
                        </div>
                        <div class="page-title-right d-flex gap-2">
                            <a href="{{ route('weekly-report.slideshow') }}" class="btn btn-danger fw-semibold">
                                <i class="ri-play-circle-line me-1"></i> Slideshow
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <ul class="nav nav-pills wr-tabs gap-2" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active fw-semibold" data-bs-toggle="tab" href="#tabDaily" role="tab">
                                <i class="ri-calendar-check-line me-1"></i> 1. Data Daily (Manual &amp; Upload Excel)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabMonthly" role="tab">
                                <i class="ri-bar-chart-box-line me-1"></i> 2. Data Monthly &amp; Override (Slide 2)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabTarget" role="tab">
                                <i class="ri-focus-3-line me-1"></i> 3. Target Tahunan &amp; Cover (Slide 1–2)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabMb51Smu" role="tab">
                                <i class="ri-file-excel-2-line me-1"></i> 4. MB51 SMU (Upload SAP)
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: DAILY THROUGHPUT -->
                        <div class="tab-pane fade show active" id="tabDaily" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                            data-bs-toggle="modal" data-bs-target="#modalAddDaily">
                                            <i class="ri-add-line me-1"></i> Input Manual
                                        </button>
                                        <a href="{{ route('weekly-report.daily.template') }}"
                                            class="btn btn-outline-success btn-sm fw-semibold">
                                            <i class="ri-download-2-line me-1"></i> Template Excel
                                        </a>
                                    </div>
                                    <form id="formDailyUpload" enctype="multipart/form-data" class="flex-grow-1"
                                        style="max-width: 440px;">
                                        @csrf
                                        <div class="input-group input-group-sm">
                                            <input type="file" name="file_daily" id="fileDaily" class="form-control"
                                                accept=".xlsx,.xls,.csv" required>
                                            <button type="submit" class="btn btn-success fw-semibold" id="btnUploadDaily">
                                                <i class="ri-upload-2-line me-1"></i> Upload Excel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="fs-11 text-muted mt-2">
                                    * Kolom Excel: <strong>A</strong> (Date), <strong>B</strong> (Outbound Box),
                                    <strong>C</strong> (Outbound Pallet), <strong>D</strong> (Inbound Box),
                                    <strong>E</strong> (Inbound Pallet),
                                    opsional <strong>H</strong> (MP BAS), <strong>I</strong> (MP SMU). Data SMU
                                    diupload &amp; dirangkum otomatis lewat <strong>Tab 4: MB51 SMU</strong>. Data
                                    bulanan otomatis tersinkron selama tidak berstatus <em>Manual Override</em>.
                                </div>
                            </div>

                            <!-- Filter & Tabel Daily -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="dropdown" id="dailyYearDropdown">
                                        <button
                                            class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1"
                                            type="button" id="btnDailyYearDropdown" data-bs-toggle="dropdown"
                                            data-bs-auto-close="outside" aria-expanded="false">
                                            <i class="ri-calendar-line"></i>
                                            <span id="dailyYearLabel">{{ $defaultYear }}</span>
                                        </button>
                                        <div class="dropdown-menu p-2 shadow-sm" style="min-width: 180px;">
                                            <div
                                                class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                                <span class="fs-11 fw-semibold text-muted text-uppercase">Pilih
                                                    Tahun</span>
                                                <button type="button"
                                                    class="btn btn-link btn-sm p-0 fs-11 text-decoration-none"
                                                    id="btnToggleAllDailyYears">Pilih Semua</button>
                                            </div>
                                            <div id="dailyYearCheckboxes" style="max-height: 200px; overflow-y: auto;">
                                                @foreach ($years as $y)
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input daily-year-cb" type="checkbox"
                                                            value="{{ $y }}" id="dyCb{{ $y }}"
                                                            {{ $y == $defaultYear ? 'checked' : '' }}>
                                                        <label class="form-check-label fs-12 w-100" style="cursor: pointer;"
                                                            for="dyCb{{ $y }}">
                                                            {{ $y }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div class="dropdown" id="dailyMonthDropdown">
                                        <button
                                            class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1"
                                            type="button" id="btnDailyMonthDropdown" data-bs-toggle="dropdown"
                                            data-bs-auto-close="outside" aria-expanded="false">
                                            <i class="ri-calendar-2-line"></i>
                                            <span id="dailyMonthLabel">Semua Bulan</span>
                                        </button>
                                        <div class="dropdown-menu p-2 shadow-sm" style="min-width: 190px;">
                                            <div
                                                class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                                <span class="fs-11 fw-semibold text-muted text-uppercase">Pilih
                                                    Bulan</span>
                                                <button type="button"
                                                    class="btn btn-link btn-sm p-0 fs-11 text-decoration-none"
                                                    id="btnToggleAllDailyMonths">Pilih Semua</button>
                                            </div>
                                            <div id="dailyMonthCheckboxes" style="max-height: 220px; overflow-y: auto;">
                                                @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input daily-month-cb" type="checkbox"
                                                            value="{{ $mNum }}" id="dmCb{{ $mNum }}"
                                                            data-label="{{ $mName }}">
                                                        <label class="form-check-label fs-12 w-100"
                                                            style="cursor: pointer;" for="dmCb{{ $mNum }}">
                                                            {{ $mName }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div class="input-group input-group-sm" style="width: auto;">
                                        <span class="input-group-text bg-light text-muted">Dari</span>
                                        <input type="date" id="filterDailyStart" class="form-control"
                                            style="width: 135px;" title="Tanggal mulai">
                                        <span class="input-group-text bg-light text-muted">s/d</span>
                                        <input type="date" id="filterDailyEnd" class="form-control"
                                            style="width: 135px;" title="Tanggal akhir">
                                    </div>
                                    <button type="button" id="btnResetDailyFilter" class="btn btn-sm btn-soft-secondary"
                                        title="Reset filter tanggal">
                                        <i class="ri-close-line"></i> Reset
                                    </button>
                                </div>
                                <div class="text-muted fs-12" id="dailyPaginationInfo">-</div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th class="wr-sortable daily-sort" data-sort="tanggal">Tanggal<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="qty_outbound_box">Qty
                                                Out Box<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="qty_outbound_pallet">
                                                Qty
                                                Out Pallet<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="qty_inbound_box">Qty
                                                In Box<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="qty_inbound_pallet">Qty
                                                In Pallet<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="total_throughput_box">
                                                Total
                                                Throughput (Box)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort"
                                                data-sort="total_throughput_pallet">Total
                                                Throughput (Pallet)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="outbound_smu_box">
                                                Out SMU (Box)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="inbound_smu_box">
                                                In SMU (Box)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-center wr-sortable daily-sort" data-sort="jml_mp">
                                                MP (BAS/SMU)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable daily-sort" data-sort="box_per_mp_all">
                                                Box/MP (All)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-center" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyDaily"></tbody>
                                </table>
                            </div>
                            <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesDaily"></ul>
                        </div>

                        <!-- TAB 2: MONTHLY & OVERRIDE -->
                        <div class="tab-pane fade" id="tabMonthly" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <button type="button" class="btn btn-warning btn-sm fw-semibold text-dark"
                                            data-bs-toggle="modal" data-bs-target="#modalAddMonthly">
                                            <i class="ri-add-line me-1"></i> Input / Override Manual
                                        </button>
                                        <a href="{{ route('weekly-report.monthly.template') }}"
                                            class="btn btn-outline-success btn-sm fw-semibold">
                                            <i class="ri-download-2-line me-1"></i> Template Excel
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold"
                                            id="btnSyncAllMonthly">
                                            <i class="ri-refresh-line me-1"></i> Sync Tahun Ini dari Daily
                                        </button>
                                    </div>
                                    <form id="formMonthlyUpload" enctype="multipart/form-data" class="flex-grow-1"
                                        style="max-width: 440px;">
                                        @csrf
                                        <div class="input-group input-group-sm">
                                            <input type="file" name="file_monthly" id="fileMonthly"
                                                class="form-control" accept=".xlsx,.xls,.csv" required>
                                            <button type="submit" class="btn btn-success fw-semibold"
                                                id="btnUploadMonthly">
                                                <i class="ri-upload-2-line me-1"></i> Upload Excel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="fs-11 text-muted mt-2">
                                    * Format kolom: <strong>A</strong> (Period <code>YYYYMM</code>, mis.
                                    <code>202612</code>),
                                    <strong>B</strong> (Out Box), <strong>C</strong> (Out Pallet), <strong>D</strong> (In
                                    Box),
                                    <strong>E</strong> (In Pallet), opsional <strong>H</strong> (Outbound SMU Box),
                                    <strong>I</strong> (Inbound SMU Box), <strong>J</strong> (Box/MP All),
                                    <strong>K</strong> (Box/MP BAS). Mendukung juga copy-paste tabel Slide 2 (Period di
                                    Kolom
                                    B).
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <label class="fs-12 fw-semibold mb-0">Tampilkan Tahun:</label>
                                <div class="dropdown" id="monthlyYearDropdown">
                                    <button
                                        class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1"
                                        type="button" id="btnMonthlyYearDropdown" data-bs-toggle="dropdown"
                                        data-bs-auto-close="outside" aria-expanded="false">
                                        <i class="ri-calendar-line"></i>
                                        <span id="monthlyYearLabel">{{ $defaultYear }}</span>
                                    </button>
                                    <div class="dropdown-menu p-2 shadow-sm" style="min-width: 180px;">
                                        <div
                                            class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                            <span class="fs-11 fw-semibold text-muted text-uppercase">Pilih Tahun</span>
                                            <button type="button"
                                                class="btn btn-link btn-sm p-0 fs-11 text-decoration-none"
                                                id="btnToggleAllMonthlyYears">Pilih Semua</button>
                                        </div>
                                        <div id="monthlyYearCheckboxes" style="max-height: 200px; overflow-y: auto;">
                                            @foreach ($years as $y)
                                                <div class="form-check mb-1">
                                                    <input class="form-check-input monthly-year-cb" type="checkbox"
                                                        value="{{ $y }}" id="myCb{{ $y }}"
                                                        {{ $y == $defaultYear ? 'checked' : '' }}>
                                                    <label class="form-check-label fs-12 w-100" style="cursor: pointer;"
                                                        for="myCb{{ $y }}">
                                                        {{ $y }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-soft-primary"
                                    id="btnLoadMonthly">Muat</button>
                                <span class="fs-12 text-muted ms-1">Tips: Isi juga tahun sebelumnya (mis.
                                    <strong>{{ $defaultYear - 1 }}</strong>) agar kartu <em>Actual YTD
                                        {{ $defaultYear - 1 }}</em> dan <em>Versus YoY (%)</em> di Slide 2 otomatis
                                    terisi.</span>
                                <div class="text-muted fs-12 ms-auto" id="monthlyPaginationInfo">-</div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th class="wr-sortable monthly-sort" data-sort="period_code">Periode<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th>Sumber</th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="qty_outbound_box">Qty
                                                Outbound Box<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="qty_outbound_pallet">
                                                Qty
                                                Outbound Pallet<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="qty_inbound_box">Qty
                                                Inbound Box<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="qty_inbound_pallet">
                                                Qty
                                                Inbound Pallet<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort"
                                                data-sort="total_throughput_box">Total
                                                Throughput (Box)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort"
                                                data-sort="total_throughput_pallet">Total
                                                Throughput (Pallet)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="outbound_smu_box">
                                                Out SMU (Box)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="inbound_smu_box">
                                                In SMU (Box)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="box_per_mp_all">
                                                Box/MP (All)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable monthly-sort" data-sort="box_per_mp_bas">
                                                Box/MP (BAS)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-center" style="width: 140px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyMonthly"></tbody>
                                </table>
                            </div>
                            <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesMonthly"></ul>
                        </div>

                        <!-- TAB 3: TARGET TAHUNAN & COVER -->
                        <div class="tab-pane fade" id="tabTarget" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="fs-13 fw-semibold">
                                        <i class="ri-focus-3-line text-danger me-1"></i> Pengaturan Target YTD, Cover,
                                        &amp; Default MP per Tahun
                                    </div>
                                    <button type="button" class="btn btn-danger btn-sm fw-semibold"
                                        data-bs-toggle="modal" data-bs-target="#modalAddTarget">
                                        <i class="ri-add-line me-1"></i> Tambah / Update Target &amp; Cover
                                    </button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">No</th>
                                            <th>Tahun</th>
                                            <th class="text-end">Target YTD (Box)</th>
                                            <th class="text-end">Actual YTD Thn Lalu (Box)</th>
                                            <th>Catatan Target</th>
                                            <th>Cover Title</th>
                                            <th class="text-center" style="width: 75px;">Edit</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyTargets"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 4: MB51 SMU (UPLOAD SAP) -->
                        <div class="tab-pane fade" id="tabMb51Smu" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <form id="formMb51Upload" enctype="multipart/form-data">
                                    @csrf
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 fw-semibold mb-1">File Export MB51 SAP (.xlsx / .xls / .csv)</label>
                                            <input type="file" name="file_mb51" id="fileMb51" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label fs-12 fw-semibold mb-1">Arah Transaksi (Outbound / Inbound)</label>
                                            <select name="direction_mode" id="mb51DirMode" class="form-select form-select-sm">
                                                <option value="auto" selected>Auto dari Movement Type (6xx=Out, 1xx/5xx=In)</option>
                                                <option value="outbound">Semua Outbound SMU</option>
                                                <option value="inbound">Semua Inbound SMU</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-check mb-1">
                                                <input class="form-check-input" type="checkbox" id="mb51ReplaceExisting" checked>
                                                <label class="form-check-label fs-11" for="mb51ReplaceExisting">
                                                    Timpa tanggal &amp; arah sama
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-3 d-flex flex-wrap gap-1">
                                            <a href="{{ route('weekly-report.mb51_smu.template') }}" class="btn btn-outline-success btn-sm fw-semibold"
                                                title="Download Template Excel MB51 SMU">
                                                <i class="ri-download-2-line me-1"></i> Template
                                            </a>
                                            <button type="submit" class="btn btn-success btn-sm fw-semibold flex-fill" id="btnUploadMb51">
                                                <i class="ri-upload-2-line me-1"></i> Upload
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="btnSyncMb51"
                                                title="Hitung ulang Qty Pallet dari Master WFG &amp; sinkronkan ke WFG Throughput">
                                                <i class="ri-refresh-line"></i> Sync
                                            </button>
                                        </div>
                                    </div>
                                </form>
                                <div class="fs-11 text-muted mt-2">
                                    * Kolom SAP: <strong>Material</strong> (MID), <strong>Material Description</strong>, <strong>Qty</strong>,
                                    <strong>Unit of Entry</strong> (UoM — <strong>hanya UoM BOX yang dihitung</strong>), <strong>Posting Date</strong>, <strong>Movement Type</strong>.
                                    Qty Pallet otomatis dihitung: <code>ceil(Qty / Master Qty Box)</code> (full/receh tetap terhitung 1 pallet) dan langsung disum per tanggal ke <strong>WFG Throughput SMU</strong>.
                                </div>
                            </div>

                            <!-- Ringkasan Harian Tersinkron -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="fs-12 fw-bold text-dark"><i class="ri-calendar-todo-line text-primary me-1"></i> Ringkasan Harian MB51 SMU (Tersinkron ke WFG Throughput)</span>
                                </div>
                                <div class="table-responsive" style="max-height: 210px; overflow-y: auto;">
                                    <table class="table table-bordered table-sm wr-table align-middle mb-0 fs-12">
                                        <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                                            <tr>
                                                <th>Posting Date</th>
                                                <th class="text-end">Outbound SMU (Box)</th>
                                                <th class="text-end">Outbound SMU (Pallet)</th>
                                                <th class="text-end">Inbound SMU (Box)</th>
                                                <th class="text-end">Inbound SMU (Pallet)</th>
                                                <th class="text-center">Jml Baris</th>
                                                <th class="text-center" style="width: 90px;">Hapus Tgl</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyMb51Summary"></tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Filter & Detail Data MB51 -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <input type="date" id="mb51FilterFrom" class="form-control form-control-sm" style="width: 140px;" title="Dari Tanggal">
                                    <span class="fs-12 text-muted">s/d</span>
                                    <input type="date" id="mb51FilterTo" class="form-control form-control-sm" style="width: 140px;" title="Sampai Tanggal">
                                    <select id="mb51FilterDir" class="form-select form-select-sm" style="width: 130px;">
                                        <option value="">Semua Arah</option>
                                        <option value="outbound">Outbound</option>
                                        <option value="inbound">Inbound</option>
                                    </select>
                                    <input type="text" id="mb51Search" class="form-control form-control-sm" style="width: 200px;" placeholder="Cari MID / Deskripsi / Mvt...">
                                    <button type="button" class="btn btn-sm btn-primary" id="btnFilterMb51">
                                        <i class="ri-search-line"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnResetMb51">Reset</button>
                                </div>
                                <div class="text-muted fs-12" id="mb51InfoText">Menampilkan 0 data</div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 45px;">No</th>
                                            <th>Posting Date</th>
                                            <th>MID</th>
                                            <th>Material Description</th>
                                            <th class="text-center">Mvt Type</th>
                                            <th class="text-center">Arah</th>
                                            <th class="text-end">Qty</th>
                                            <th class="text-center">UoM</th>
                                            <th class="text-end">Master Box/Plt</th>
                                            <th class="text-end">Qty Pallet</th>
                                            <th class="text-center" style="width: 70px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyMb51"></tbody>
                                </table>
                            </div>
                            <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesMb51"></ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Input Manual Daily -->
    <div class="modal fade" id="modalAddDaily" tabindex="-1" aria-labelledby="modalAddDailyLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalAddDailyLabel">
                        <i class="ri-add-box-line text-primary me-1"></i> Input / Update Data Daily Throughput
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formDailyManual">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="dTanggal" class="form-control form-control-sm"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Qty Outbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_box"
                                    id="dOutBox" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Qty Outbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_pallet"
                                    id="dOutPal" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Qty Inbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_box"
                                    id="dInBox" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Qty Inbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_pallet"
                                    id="dInPal" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Jml MP BAS</label>
                                <input type="number" step="1" min="0" name="jml_mp_bas" id="dMpBas"
                                    class="form-control form-control-sm" placeholder="19" value="19">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Jml MP SMU</label>
                                <input type="number" step="1" min="0" name="jml_mp_smu" id="dMpSmu"
                                    class="form-control form-control-sm" placeholder="8" value="8">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="btnSaveDaily">
                            <i class="ri-save-line me-1"></i> Simpan Harian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Input / Override Monthly -->
    <div class="modal fade" id="modalAddMonthly" tabindex="-1" aria-labelledby="modalAddMonthlyLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalAddMonthlyLabel">
                        <i class="ri-edit-box-line text-warning me-1"></i> Input / Override Data Bulanan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formMonthlyOverride">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" id="mYear" class="form-control form-control-sm"
                                    value="{{ $defaultYear }}" min="2020" max="2100" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fs-12 fw-semibold">Bulan <span
                                        class="text-danger">*</span></label>
                                <select name="month" id="mMonth" class="form-select form-select-sm" required>
                                    @foreach ([1 => 'Januari (01)', 2 => 'Februari (02)', 3 => 'Maret (03)', 4 => 'April (04)', 5 => 'Mei (05)', 6 => 'Juni (06)', 7 => 'Juli (07)', 8 => 'Agustus (08)', 9 => 'September (09)', 10 => 'Oktober (10)', 11 => 'November (11)', 12 => 'Desember (12)'] as $mNum => $mName)
                                        <option value="{{ $mNum }}">{{ $mName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_box"
                                    id="mOutBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_pallet"
                                    id="mOutPal" class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Inbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_box"
                                    id="mInBox" class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Inbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_pallet"
                                    id="mInPal" class="form-control form-control-sm" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound SMU (Box)</label>
                                <input type="number" step="0.01" min="0" name="outbound_smu_box"
                                    id="mOutSmuBox" class="form-control form-control-sm" value="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Inbound SMU (Box)</label>
                                <input type="number" step="0.01" min="0" name="inbound_smu_box"
                                    id="mInSmuBox" class="form-control form-control-sm" value="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Box/MP All (Opsional)</label>
                                <input type="number" step="0.01" min="0" name="box_per_mp_all"
                                    id="mBoxPerMpAll" class="form-control form-control-sm" placeholder="Auto">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Box/MP BAS (Opsional)</label>
                                <input type="number" step="0.01" min="0" name="box_per_mp_bas"
                                    id="mBoxPerMpBas" class="form-control form-control-sm" placeholder="Auto">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark" id="btnSaveMonthly">
                            <i class="ri-save-line me-1"></i> Simpan Bulanan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Input Target & Cover -->
    <div class="modal fade" id="modalAddTarget" tabindex="-1" aria-labelledby="modalAddTargetLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalAddTargetLabel">
                        <i class="ri-focus-3-line text-danger me-1"></i> Pengaturan Target YTD &amp; Cover per Tahun
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formTarget">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" id="tYear" class="form-control form-control-sm"
                                    value="{{ $defaultYear }}" min="2020" max="2100" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold">Target YTD Outbound (Box) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="target_outbound_box"
                                    id="tTargetBox" class="form-control form-control-sm" value="10800000" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Actual YTD Tahun Lalu (Box) <span
                                        class="text-muted fw-normal">(Opsional — Override langsung tanpa input daily tahun lalu)</span></label>
                                <input type="number" step="0.01" min="0" name="actual_ytd_prev_box"
                                    id="tActualYtdPrev" class="form-control form-control-sm"
                                    placeholder="Kosongkan jika ingin auto-hitung dari data tahun lalu">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Catatan Target (Slide 2)</label>
                                <input type="text" name="target_note" id="tTargetNote"
                                    class="form-control form-control-sm"
                                    placeholder="Contoh: Target in Box masih menggunakan target 2025**">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Judul Cover (Slide 1) <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cover_title" id="tCoverTitle"
                                    class="form-control form-control-sm" value="WAREHOUSE DEPT" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Presented By (Slide 1) <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cover_presenter" id="tCoverPresenter"
                                    class="form-control form-control-sm" value="Warehouse Dept." required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Sub-Judul Cover (Slide 1) <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cover_subtitle" id="tCoverSubtitle"
                                    class="form-control form-control-sm" value="WFG, WRM, WPM, WCP, WSP & BATU BARA"
                                    required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Target Box/MP BAS</label>
                                <input type="number" step="1" min="0" name="target_box_per_mp_bas"
                                    id="tTargetBoxPerMpBas" class="form-control form-control-sm" value="3600">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Default MP BAS</label>
                                <input type="number" step="1" min="1" name="mp_bas" id="tMpBas"
                                    class="form-control form-control-sm" value="19">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Default MP SMU</label>
                                <input type="number" step="1" min="0" name="mp_smu" id="tMpSmu"
                                    class="form-control form-control-sm" value="8">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Detail MP BAS (Slide 6)</label>
                                <input type="text" name="mp_bas_detail" id="tMpBasDetail"
                                    class="form-control form-control-sm"
                                    value="Checker = 6 | Admin = 2 | OP FL = 4 | Op PM = 6 | SC = 1">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-semibold" id="btnSaveTarget">
                            <i class="ri-save-line me-1"></i> Simpan Target &amp; Cover
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Daily -->
    <div class="modal fade" id="modalEditDaily" tabindex="-1" aria-labelledby="modalEditDailyLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalEditDailyLabel">
                        <i class="ri-pencil-line text-primary me-1"></i> Edit Data Daily Throughput
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditDaily">
                    @csrf
                    <input type="hidden" id="editDailyId">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editDTanggal"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Outbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_box"
                                    id="editDOutBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Outbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_pallet"
                                    id="editDOutPal" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Inbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_box"
                                    id="editDInBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Qty Inbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_pallet"
                                    id="editDInPal" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Jml MP BAS</label>
                                <input type="number" step="1" min="0" name="jml_mp_bas" id="editDMpBas"
                                    class="form-control form-control-sm" value="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Jml MP SMU</label>
                                <input type="number" step="1" min="0" name="jml_mp_smu" id="editDMpSmu"
                                    class="form-control form-control-sm" value="0">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="btnUpdateDaily">
                            <i class="ri-save-line me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Monthly -->
    <div class="modal fade" id="modalEditMonthly" tabindex="-1" aria-labelledby="modalEditMonthlyLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalEditMonthlyLabel">
                        <i class="ri-pencil-line text-warning me-1"></i> Edit Data Monthly Throughput
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditMonthly">
                    @csrf
                    <input type="hidden" id="editMonthlyId">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" id="editMYear" class="form-control form-control-sm"
                                    min="2020" max="2100" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fs-12 fw-semibold">Bulan <span
                                        class="text-danger">*</span></label>
                                <select name="month" id="editMMonth" class="form-select form-select-sm" required>
                                    @foreach ([1 => 'Januari (01)', 2 => 'Februari (02)', 3 => 'Maret (03)', 4 => 'April (04)', 5 => 'Mei (05)', 6 => 'Juni (06)', 7 => 'Juli (07)', 8 => 'Agustus (08)', 9 => 'September (09)', 10 => 'Oktober (10)', 11 => 'November (11)', 12 => 'Desember (12)'] as $mNum => $mName)
                                        <option value="{{ $mNum }}">{{ $mName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_box"
                                    id="editMOutBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_outbound_pallet"
                                    id="editMOutPal" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Inbound Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_box"
                                    id="editMInBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Inbound Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="qty_inbound_pallet"
                                    id="editMInPal" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound SMU (Box)</label>
                                <input type="number" step="0.01" min="0" name="outbound_smu_box"
                                    id="editMOutSmuBox" class="form-control form-control-sm" value="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Inbound SMU (Box)</label>
                                <input type="number" step="0.01" min="0" name="inbound_smu_box"
                                    id="editMInSmuBox" class="form-control form-control-sm" value="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Box/MP All (Opsional)</label>
                                <input type="number" step="0.01" min="0" name="box_per_mp_all"
                                    id="editMBoxPerMpAll" class="form-control form-control-sm" placeholder="Auto">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Box/MP BAS (Opsional)</label>
                                <input type="number" step="0.01" min="0" name="box_per_mp_bas"
                                    id="editMBoxPerMpBas" class="form-control form-control-sm" placeholder="Auto">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark"
                            id="btnUpdateMonthly">
                            <i class="ri-save-line me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Target -->
    <div class="modal fade" id="modalEditTarget" tabindex="-1" aria-labelledby="modalEditTargetLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalEditTargetLabel">
                        <i class="ri-pencil-line text-danger me-1"></i> Edit Target Tahunan &amp; Cover
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditTarget">
                    @csrf
                    <input type="hidden" id="editTargetId">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Tahun <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="year" id="editTYear" class="form-control form-control-sm"
                                    min="2020" max="2100" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold">Target YTD Outbound (Box) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="target_outbound_box"
                                    id="editTTargetBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Actual YTD Tahun Lalu (Box) <span
                                        class="text-muted fw-normal">(Opsional — Override langsung tanpa input daily tahun lalu)</span></label>
                                <input type="number" step="0.01" min="0" name="actual_ytd_prev_box"
                                    id="editTActualYtdPrev" class="form-control form-control-sm"
                                    placeholder="Kosongkan jika ingin auto-hitung dari data tahun lalu">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Catatan Target (Slide 2)</label>
                                <input type="text" name="target_note" id="editTTargetNote"
                                    class="form-control form-control-sm"
                                    placeholder="Contoh: Target in Box masih menggunakan target 2025**">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Judul Cover (Slide 1) <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cover_title" id="editTCoverTitle"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Presented By (Slide 1) <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cover_presenter" id="editTCoverPresenter"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Sub-Judul Cover (Slide 1) <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cover_subtitle" id="editTCoverSubtitle"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Target Box/MP BAS</label>
                                <input type="number" step="1" min="0" name="target_box_per_mp_bas"
                                    id="editTTargetBoxPerMpBas" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Default MP BAS</label>
                                <input type="number" step="1" min="1" name="mp_bas" id="editTMpBas"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Default MP SMU</label>
                                <input type="number" step="1" min="0" name="mp_smu" id="editTMpSmu"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Detail MP BAS (Slide 6)</label>
                                <input type="text" name="mp_bas_detail" id="editTMpBasDetail"
                                    class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-semibold" id="btnUpdateTarget">
                            <i class="ri-save-line me-1"></i> Simpan Perubahan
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
            let dailyPage = 1;
            let monthlyPage = 1;
            let dailySort = {
                by: 'tanggal',
                dir: 'desc'
            };
            let monthlySort = {
                by: 'period_code',
                dir: 'desc'
            };
            let dailyRowMap = {};
            let monthlyRowMap = {};
            let targetRowMap = {};
            const monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Aug', 'Spt', 'Okt', 'Nov',
                'Des'
            ];

            function esc(str) {
                return $('<div>').text(str ?? '').html();
            }

            function fmt(val) {
                return Math.round(Number(val || 0)).toLocaleString('id-ID');
            }

            function fmtDate(isoDate) {
                if (!isoDate) return '-';
                const parts = isoDate.substring(0, 10).split('-');
                return parts.length === 3 ? `${parts[2]}-${parts[1]}-${parts[0]}` : isoDate;
            }

            function renderPagination($el, pg, btnClass) {
                if (!pg || pg.last_page <= 1) {
                    $el.empty();
                    return;
                }

                const cur = Number(pg.current_page);
                const last = Number(pg.last_page);
                const pages = [];

                for (let p = 1; p <= last; p++) {
                    if (
                        p === 1 ||
                        p === last ||
                        (p >= cur - 1 && p <= cur + 1) ||
                        (cur <= 2 && p <= 3) ||
                        (cur >= last - 1 && p >= last - 2)
                    ) {
                        pages.push(p);
                    }
                }

                let html = '';
                html += `<li class="page-item ${cur <= 1 ? 'disabled' : ''}">
                    <a class="page-link ${btnClass}" href="javascript:void(0);" data-page="1">First</a>
                </li>`;
                html += `<li class="page-item ${cur <= 1 ? 'disabled' : ''}">
                    <a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${cur - 1}">Prev</a>
                </li>`;

                let prev = 0;
                pages.forEach(p => {
                    if (prev && p - prev > 1) {
                        html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                    html += `<li class="page-item ${p === cur ? 'active' : ''}">
                        <a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${p}">${p}</a>
                    </li>`;
                    prev = p;
                });

                html += `<li class="page-item ${cur >= last ? 'disabled' : ''}">
                    <a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${cur + 1}">Next</a>
                </li>`;
                html += `<li class="page-item ${cur >= last ? 'disabled' : ''}">
                    <a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${last}">Last</a>
                </li>`;

                $el.html(html);
            }

            function getSelectedMonthlyYears() {
                return $('.monthly-year-cb:checked').map(function() {
                    return $(this).val();
                }).get();
            }

            function updateMonthlyYearLabel() {
                const selected = getSelectedMonthlyYears();
                const total = $('.monthly-year-cb').length;
                if (selected.length === 0) {
                    $('#monthlyYearLabel').text('Semua Tahun');
                } else if (selected.length <= 3) {
                    $('#monthlyYearLabel').text(selected.join(', '));
                } else {
                    $('#monthlyYearLabel').text(`${selected.length} Tahun Dipilih`);
                }
                $('#btnToggleAllMonthlyYears').text(
                    total > 0 && selected.length === total ? 'Hapus Semua' : 'Pilih Semua'
                );
            }

            function ensureMonthlyYearSelected(yr) {
                const yrStr = String(yr);
                const $cb = $(`#myCb${yrStr}`);
                if ($cb.length === 0) {
                    $('#monthlyYearCheckboxes').prepend(`
                        <div class="form-check mb-1">
                            <input class="form-check-input monthly-year-cb" type="checkbox"
                                value="${esc(yrStr)}" id="myCb${esc(yrStr)}" checked>
                            <label class="form-check-label fs-12 w-100" style="cursor: pointer;"
                                for="myCb${esc(yrStr)}">${esc(yrStr)}</label>
                        </div>
                    `);
                } else {
                    $cb.prop('checked', true);
                }
                updateMonthlyYearLabel();
            }

            function getSelectedDailyYears() {
                return $('.daily-year-cb:checked').map(function() {
                    return $(this).val();
                }).get();
            }

            function updateDailyYearLabel() {
                const selected = getSelectedDailyYears();
                const total = $('.daily-year-cb').length;
                if (selected.length === 0) {
                    $('#dailyYearLabel').text('Semua Tahun');
                } else if (selected.length <= 3) {
                    $('#dailyYearLabel').text(selected.join(', '));
                } else {
                    $('#dailyYearLabel').text(`${selected.length} Tahun Dipilih`);
                }
                $('#btnToggleAllDailyYears').text(
                    total > 0 && selected.length === total ? 'Hapus Semua' : 'Pilih Semua'
                );
            }

            function getSelectedDailyMonths() {
                return $('.daily-month-cb:checked').map(function() {
                    return $(this).val();
                }).get();
            }

            function updateDailyMonthLabel() {
                const selected = getSelectedDailyMonths();
                const total = $('.daily-month-cb').length;
                if (selected.length === 0) {
                    $('#dailyMonthLabel').text('Semua Bulan');
                } else if (selected.length <= 2) {
                    const labels = selected.map(m => monthNames[Number(m)] || m);
                    $('#dailyMonthLabel').text(labels.join(', '));
                } else {
                    $('#dailyMonthLabel').text(`${selected.length} Bulan Dipilih`);
                }
                $('#btnToggleAllDailyMonths').text(
                    total > 0 && selected.length === total ? 'Hapus Semua' : 'Pilih Semua'
                );
            }

            function updateSortIcons(selector, state) {
                $(selector).each(function() {
                    const col = $(this).data('sort');
                    const $icon = $(this).find('.sort-icon');
                    $icon.removeClass(
                        'ri-arrow-up-down-line ri-arrow-up-s-fill ri-arrow-down-s-fill text-muted text-primary opacity-50'
                    );
                    if (col === state.by) {
                        $icon.addClass(
                            state.dir === 'asc' ?
                            'ri-arrow-up-s-fill text-primary' :
                            'ri-arrow-down-s-fill text-primary'
                        );
                    } else {
                        $icon.addClass('ri-arrow-up-down-line text-muted opacity-50');
                    }
                });
            }

            // === TAB 1: DAILY ===
            function loadDaily(page = 1) {
                dailyPage = page;
                $.get("{{ route('weekly-report.daily.list') }}", {
                    page: page,
                    years: getSelectedDailyYears(),
                    months: getSelectedDailyMonths(),
                    date_from: $('#filterDailyStart').val(),
                    date_to: $('#filterDailyEnd').val(),
                    sort_by: dailySort.by,
                    sort_dir: dailySort.dir
                }).done(function(res) {
                    if (!res.status) return;
                    const tbody = $('#tbodyDaily');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="13" class="text-center py-4 text-muted">Belum ada data harian.</td></tr>'
                        );
                        $('#dailyPaginationInfo').text('0 data');
                        $('#pagesDaily').empty();
                        return;
                    }
                    const pg = res.pagination || {
                        current_page: 1,
                        last_page: 1,
                        per_page: res.data.length,
                        total: res.data.length,
                        from: 1,
                        to: res.data.length
                    };
                    const offset = (Number(pg.current_page) - 1) * Number(pg.per_page);
                    let html = '';
                    dailyRowMap = {};
                    res.data.forEach((r, idx) => {
                        dailyRowMap[r.id] = r;
                        const dt = fmtDate(r.tanggal || '');
                        const totAll = Number(r.total_throughput_box || 0) + Number(r
                            .outbound_smu_box || 0) + Number(r.inbound_smu_box || 0);
                        const mpBas = Number(r.effective_mp_bas ?? r.jml_mp_bas ?? 0);
                        const mpSmu = Number(r.effective_mp_smu ?? r.jml_mp_smu ?? 0);
                        const mpTot = Number(r.effective_mp_all ?? 0) || (mpBas + mpSmu);
                        const boxPerMp = mpTot > 0 ? Math.round(totAll / mpTot) : 0;
                        html += `
                            <tr>
                                <td class="text-center text-muted">${offset + idx + 1}</td>
                                <td class="fw-semibold font-monospace">${dt}</td>
                                <td class="text-end">${fmt(r.qty_outbound_box)}</td>
                                <td class="text-end">${fmt(r.qty_outbound_pallet)}</td>
                                <td class="text-end">${fmt(r.qty_inbound_box)}</td>
                                <td class="text-end">${fmt(r.qty_inbound_pallet)}</td>
                                <td class="text-end fw-semibold">${fmt(r.total_throughput_box)}</td>
                                <td class="text-end fw-semibold">${fmt(r.total_throughput_pallet)}</td>
                                <td class="text-end">${fmt(r.outbound_smu_box || 0)}</td>
                                <td class="text-end">${fmt(r.inbound_smu_box || 0)}</td>
                                <td class="text-center font-monospace">${mpBas}/${mpSmu}</td>
                                <td class="text-end fw-semibold text-success">${totAll > 0 && mpTot > 0 ? fmt(boxPerMp) : '-'}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-daily me-1"
                                        data-id="${r.id}" title="Edit"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-daily"
                                        data-id="${r.id}" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                    $('#dailyPaginationInfo').text(
                        `Menampilkan ${pg.from ?? 1}–${pg.to ?? res.data.length} dari ${pg.total} hari (Hal ${pg.current_page}/${pg.last_page})`
                    );
                    renderPagination($('#pagesDaily'), pg, 'daily-page-btn');
                });
            }

            $(document).on('click', '.daily-page-btn', function() {
                const $li = $(this).closest('.page-item');
                if ($li.hasClass('disabled') || $li.hasClass('active')) return;
                loadDaily(Number($(this).data('page')));
            });

            function clearDailyDateRange() {
                $('#filterDailyStart').val('').attr('max', '');
                $('#filterDailyEnd').val('').attr('min', '');
            }

            $('#filterDailyStart').on('change', function() {
                $('#filterDailyEnd').attr('min', $(this).val() || '');
                loadDaily(1);
            });
            $('#filterDailyEnd').on('change', function() {
                $('#filterDailyStart').attr('max', $(this).val() || '');
                loadDaily(1);
            });
            $(document).on('change', '.daily-year-cb', function() {
                clearDailyDateRange();
                $(document).on('click', '.daily-sort', function() {
                    const col = $(this).data('sort');
                    if (dailySort.by === col) {
                        dailySort.dir = dailySort.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        dailySort.by = col;
                        dailySort.dir = 'desc';
                    }
                    updateSortIcons('.daily-sort', dailySort);
                    loadDaily(1);
                });

                $(document).on('click', '.monthly-sort', function() {
                    const col = $(this).data('sort');
                    if (monthlySort.by === col) {
                        monthlySort.dir = monthlySort.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        monthlySort.by = col;
                        monthlySort.dir = 'desc';
                    }
                    updateSortIcons('.monthly-sort', monthlySort);
                    loadMonthly(1);
                });

                updateSortIcons('.daily-sort', dailySort);
                updateSortIcons('.monthly-sort', monthlySort);
                updateDailyYearLabel();
                loadDaily(1);
            });
            $(document).on('change', '.daily-month-cb', function() {
                clearDailyDateRange();
                updateDailyMonthLabel();
                loadDaily(1);
            });
            $('#btnToggleAllDailyYears').on('click', function() {
                const total = $('.daily-year-cb').length;
                const checked = $('.daily-year-cb:checked').length;
                $('.daily-year-cb').prop('checked', checked < total);
                clearDailyDateRange();
                $(document).on('click', '.daily-sort', function() {
                    const col = $(this).data('sort');
                    if (dailySort.by === col) {
                        dailySort.dir = dailySort.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        dailySort.by = col;
                        dailySort.dir = 'desc';
                    }
                    updateSortIcons('.daily-sort', dailySort);
                    loadDaily(1);
                });

                $(document).on('click', '.monthly-sort', function() {
                    const col = $(this).data('sort');
                    if (monthlySort.by === col) {
                        monthlySort.dir = monthlySort.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        monthlySort.by = col;
                        monthlySort.dir = 'desc';
                    }
                    updateSortIcons('.monthly-sort', monthlySort);
                    loadMonthly(1);
                });

                updateSortIcons('.daily-sort', dailySort);
                updateSortIcons('.monthly-sort', monthlySort);
                updateDailyYearLabel();
                loadDaily(1);
            });
            $('#btnToggleAllDailyMonths').on('click', function() {
                const total = $('.daily-month-cb').length;
                const checked = $('.daily-month-cb:checked').length;
                $('.daily-month-cb').prop('checked', checked < total);
                clearDailyDateRange();
                updateDailyMonthLabel();
                loadDaily(1);
            });
            $('#btnResetDailyFilter').on('click', function() {
                clearDailyDateRange();
                $('.daily-month-cb').prop('checked', false);
                $('.daily-year-cb').prop('checked', false);
                $('#dyCb{{ $defaultYear }}').prop('checked', true);
                $(document).on('click', '.daily-sort', function() {
                    const col = $(this).data('sort');
                    if (dailySort.by === col) {
                        dailySort.dir = dailySort.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        dailySort.by = col;
                        dailySort.dir = 'desc';
                    }
                    updateSortIcons('.daily-sort', dailySort);
                    loadDaily(1);
                });

                $(document).on('click', '.monthly-sort', function() {
                    const col = $(this).data('sort');
                    if (monthlySort.by === col) {
                        monthlySort.dir = monthlySort.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        monthlySort.by = col;
                        monthlySort.dir = 'desc';
                    }
                    updateSortIcons('.monthly-sort', monthlySort);
                    loadMonthly(1);
                });

                updateSortIcons('.daily-sort', dailySort);
                updateSortIcons('.monthly-sort', monthlySort);
                updateDailyYearLabel();
                updateDailyMonthLabel();
                loadDaily(1);
            });

            $(document).on('click', '.btn-edit-daily', function() {
                const r = dailyRowMap[$(this).data('id')];
                if (!r) return;
                $('#editDailyId').val(r.id);
                $('#editDTanggal').val((r.tanggal || '').substring(0, 10));
                $('#editDOutBox').val(r.qty_outbound_box);
                $('#editDOutPal').val(r.qty_outbound_pallet);
                $('#editDInBox').val(r.qty_inbound_box);
                $('#editDInPal').val(r.qty_inbound_pallet);
                $('#editDMpBas').val(Number(r.jml_mp_bas || 0) || Number(r.effective_mp_bas || 0));
                $('#editDMpSmu').val(Number(r.jml_mp_smu || 0) || Number(r.effective_mp_smu || 0));
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditDaily')).show();
            });

            $('#formEditDaily').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editDailyId').val();
                const btn = $('#btnUpdateDaily');
                btn.prop('disabled', true);
                $.ajax({
                    url: "{{ url('weekly-report/daily/update') }}/" + id,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditDaily')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Diperbarui',
                            text: res.message,
                            timer: 1600,
                            showConfirmButton: false
                        });
                        loadDaily(dailyPage);
                        loadMonthly();
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal memperbarui.',
                        'error'),
                    complete: () => btn.prop('disabled', false)
                });
            });

            $('#formDailyManual').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSaveDaily');
                btn.prop('disabled', true);
                $.post("{{ route('weekly-report.daily.store') }}", $(this).serialize())
                    .done(function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddDaily'))
                            .hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1600,
                            showConfirmButton: false
                        });
                        loadDaily(dailyPage);
                        loadMonthly();
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan.',
                        'error'))
                    .always(() => btn.prop('disabled', false));
            });

            $('#formDailyUpload').on('submit', function(e) {
                e.preventDefault();
                const fd = new FormData(this);
                const btn = $('#btnUploadDaily');
                btn.prop('disabled', true).text('Mengimpor...');
                $.ajax({
                    url: "{{ route('weekly-report.daily.import') }}",
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        Swal.fire('Berhasil', res.message, 'success');
                        $('#fileDaily').val('');
                        loadDaily(1);
                        loadMonthly();
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal impor Excel.', 'error'),
                    complete: () => btn.prop('disabled', false).html(
                        '<i class="ri-upload-2-line me-1"></i> Upload')
                });
            });

            $(document).on('click', '.btn-del-daily', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data harian?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Hapus'
                }).then(r => {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: "{{ url('weekly-report/daily/delete') }}/" + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        success: () => {
                            loadDaily(dailyPage);
                            loadMonthly();
                        }
                    });
                });
            });

            // === TAB 2: MONTHLY ===
            function loadMonthly(page = 1) {
                monthlyPage = page;
                const yrs = getSelectedMonthlyYears();
                $.get("{{ route('weekly-report.monthly.list') }}", {
                    page: page,
                    years: yrs,
                    sort_by: monthlySort.by,
                    sort_dir: monthlySort.dir
                }).done(function(res) {
                    const tbody = $('#tbodyMonthly');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="14" class="text-center py-4 text-muted">Belum ada data bulanan untuk tahun yang dipilih.</td></tr>'
                        );
                        $('#monthlyPaginationInfo').text('0 data');
                        $('#pagesMonthly').empty();
                        return;
                    }
                    const pg = res.pagination || {
                        current_page: 1,
                        last_page: 1,
                        per_page: res.data.length,
                        total: res.data.length,
                        from: 1,
                        to: res.data.length
                    };
                    const offset = (Number(pg.current_page) - 1) * Number(pg.per_page);
                    let html = '';
                    monthlyRowMap = {};
                    res.data.forEach((r, idx) => {
                        monthlyRowMap[r.id] = r;
                        const badge = r.is_manual_override ?
                            '<span class="badge bg-warning-subtle text-warning">Manual Override</span>' :
                            '<span class="badge bg-success-subtle text-success">Auto Sync Daily</span>';
                        html += `
                            <tr>
                                <td class="text-center text-muted">${offset + idx + 1}</td>
                                <td class="fw-bold">${monthNames[r.month] || r.month} ${r.year} <span class="text-muted font-monospace fs-11">(${r.period_code})</span></td>
                                <td>${badge}</td>
                                <td class="text-end">${fmt(r.qty_outbound_box)}</td>
                                <td class="text-end">${fmt(r.qty_outbound_pallet)}</td>
                                <td class="text-end">${fmt(r.qty_inbound_box)}</td>
                                <td class="text-end">${fmt(r.qty_inbound_pallet)}</td>
                                <td class="text-end fw-semibold">${fmt(r.total_throughput_box)}</td>
                                <td class="text-end fw-semibold">${fmt(r.total_throughput_pallet)}</td>
                                <td class="text-end">${fmt(r.outbound_smu_box || 0)}</td>
                                <td class="text-end">${fmt(r.inbound_smu_box || 0)}</td>
                                <td class="text-end text-success fw-semibold">${r.box_per_mp_all != null ? fmt(r.box_per_mp_all) : '-'}</td>
                                <td class="text-end text-success fw-semibold">${r.box_per_mp_bas != null ? fmt(r.box_per_mp_bas) : '-'}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-edit-monthly me-1"
                                        data-id="${r.id}" title="Edit Override"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-sync-one me-1"
                                        data-year="${r.year}" data-month="${r.month}" title="Sync Ulang dari Daily"><i class="ri-refresh-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-monthly"
                                        data-id="${r.id}" title="Hapus"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                    $('#monthlyPaginationInfo').text(
                        `Menampilkan ${pg.from ?? 1}–${pg.to ?? res.data.length} dari ${pg.total} bulan (Hal ${pg.current_page}/${pg.last_page})`
                    );
                    renderPagination($('#pagesMonthly'), pg, 'monthly-page-btn');
                });
            }

            $(document).on('click', '.monthly-page-btn', function() {
                const $li = $(this).closest('.page-item');
                if ($li.hasClass('disabled') || $li.hasClass('active')) return;
                loadMonthly(Number($(this).data('page')));
            });

            $(document).on('change', '.monthly-year-cb', function() {
                updateMonthlyYearLabel();
                loadMonthly(1);
            });
            $('#btnToggleAllMonthlyYears').on('click', function() {
                const total = $('.monthly-year-cb').length;
                const checked = $('.monthly-year-cb:checked').length;
                $('.monthly-year-cb').prop('checked', checked < total);
                updateMonthlyYearLabel();
                loadMonthly(1);
            });
            $('#btnLoadMonthly').on('click', () => loadMonthly(1));

            $(document).on('click', '.btn-edit-monthly', function() {
                const r = monthlyRowMap[$(this).data('id')];
                if (!r) return;
                $('#editMonthlyId').val(r.id);
                $('#editMYear').val(r.year);
                $('#editMMonth').val(r.month);
                $('#editMOutBox').val(r.qty_outbound_box);
                $('#editMOutPal').val(r.qty_outbound_pallet);
                $('#editMInBox').val(r.qty_inbound_box);
                $('#editMInPal').val(r.qty_inbound_pallet);
                $('#editMOutSmuBox').val(r.outbound_smu_box ?? 0);
                $('#editMInSmuBox').val(r.inbound_smu_box ?? 0);
                $('#editMBoxPerMpAll').val(r.box_per_mp_all ?? '');
                $('#editMBoxPerMpBas').val(r.box_per_mp_bas ?? '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditMonthly')).show();
            });

            $('#formEditMonthly').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editMonthlyId').val();
                const btn = $('#btnUpdateMonthly');
                btn.prop('disabled', true);
                $.ajax({
                    url: "{{ url('weekly-report/monthly/update') }}/" + id,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditMonthly')).hide();
                        ensureMonthlyYearSelected($('#editMYear').val());
                        Swal.fire({
                            icon: 'success',
                            title: 'Diperbarui',
                            text: res.message,
                            timer: 1600,
                            showConfirmButton: false
                        });
                        loadMonthly(monthlyPage);
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal memperbarui.',
                        'error'),
                    complete: () => btn.prop('disabled', false)
                });
            });

            $('#formMonthlyOverride').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.monthly.store') }}", $(this).serialize())
                    .done(function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddMonthly'))
                            .hide();
                        ensureMonthlyYearSelected($('#mYear').val());
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1600,
                            showConfirmButton: false
                        });
                        loadMonthly(1);
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan.',
                        'error'));
            });

            $('#formMonthlyUpload').on('submit', function(e) {
                e.preventDefault();
                const fd = new FormData(this);
                const btn = $('#btnUploadMonthly');
                btn.prop('disabled', true).text('Mengimpor...');
                $.ajax({
                    url: "{{ route('weekly-report.monthly.import') }}",
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        Swal.fire('Berhasil', res.message, 'success');
                        $('#fileMonthly').val('');
                        loadMonthly(1);
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal impor Excel Monthly.', 'error'),
                    complete: () => btn.prop('disabled', false).html(
                        '<i class="ri-upload-2-line me-1"></i> Upload')
                });
            });

            $(document).on('click', '.btn-sync-one', function() {
                const yr = $(this).data('year');
                const mo = $(this).data('month');
                $.post("{{ route('weekly-report.monthly.sync') }}", {
                    _token: "{{ csrf_token() }}",
                    year: yr,
                    month: mo
                }).done(function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Disinkronkan',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    loadMonthly(monthlyPage);
                });
            });

            $('#btnSyncAllMonthly').on('click', function() {
                const selectedYears = getSelectedMonthlyYears();
                const yearsToSync = selectedYears.length > 0 ? selectedYears : ["{{ $defaultYear }}"];
                $.post("{{ route('weekly-report.monthly.sync') }}", {
                    _token: "{{ csrf_token() }}",
                    years: yearsToSync
                }).done(function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Disinkronkan',
                        text: res.message,
                        timer: 1600,
                        showConfirmButton: false
                    });
                    loadMonthly(1);
                }).fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal sinkronisasi.',
                    'error'));
            });

            $(document).on('click', '.btn-del-monthly', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data bulanan?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Hapus'
                }).then(r => {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: "{{ url('weekly-report/monthly/delete') }}/" + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        success: () => loadMonthly(monthlyPage)
                    });
                });
            });

            // === TAB 3: TARGET ===
            function loadTargets() {
                $.get("{{ route('weekly-report.target.list') }}").done(function(res) {
                    const tbody = $('#tbodyTargets');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="6" class="text-center py-3 text-muted">Belum ada target.</td></tr>'
                        );
                        return;
                    }
                    let html = '';
                    targetRowMap = {};
                    res.data.forEach((t, idx) => {
                        targetRowMap[t.id] = t;
                        html += `
                            <tr>
                                <td class="text-center text-muted">${idx + 1}</td>
                                <td class="fw-bold">${t.year}</td>
                                <td class="text-end fw-semibold">${fmt(t.target_outbound_box)} Box</td>
                                <td class="text-end">${t.actual_ytd_prev_box !== null && t.actual_ytd_prev_box !== undefined ? fmt(t.actual_ytd_prev_box) + ' Box' : '<span class="text-muted">Auto</span>'}</td>
                                <td>${esc(t.target_note || '-')}</td>
                                <td>${esc(t.cover_title)}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-target"
                                        data-id="${t.id}" title="Edit Target"><i class="ri-pencil-line"></i></button>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                });
            }

            $(document).on('click', '.btn-edit-target', function() {
                const t = targetRowMap[$(this).data('id')];
                if (!t) return;
                $('#editTargetId').val(t.id);
                $('#editTYear').val(t.year);
                $('#editTTargetBox').val(t.target_outbound_box);
                $('#editTActualYtdPrev').val(t.actual_ytd_prev_box !== null && t.actual_ytd_prev_box !== undefined ? t.actual_ytd_prev_box : '');
                $('#editTTargetNote').val(t.target_note || '');
                $('#editTCoverTitle').val(t.cover_title || 'WAREHOUSE DEPT');
                $('#editTCoverSubtitle').val(t.cover_subtitle || '');
                $('#editTCoverPresenter').val(t.cover_presenter || 'Warehouse Dept.');
                $('#editTTargetBoxPerMpBas').val(t.target_box_per_mp_bas ?? 3600);
                $('#editTMpBas').val(t.mp_bas ?? 19);
                $('#editTMpSmu').val(t.mp_smu ?? 8);
                $('#editTMpBasDetail').val(t.mp_bas_detail ||
                    'Checker = 6 | Admin = 2 | OP FL = 4 | Op PM = 6 | SC = 1');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditTarget')).show();
            });

            $('#formEditTarget').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editTargetId').val();
                const btn = $('#btnUpdateTarget');
                btn.prop('disabled', true);
                $.ajax({
                    url: "{{ url('weekly-report/target/update') }}/" + id,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditTarget')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Diperbarui',
                            text: res.message,
                            timer: 1600,
                            showConfirmButton: false
                        });
                        loadTargets();
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal memperbarui target.',
                        'error'),
                    complete: () => btn.prop('disabled', false)
                });
            });

            $('#formTarget').on('submit', function(e) {
                e.preventDefault();
                $.post("{{ route('weekly-report.target.store') }}", $(this).serialize())
                    .done(function(res) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddTarget'))
                            .hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1600,
                            showConfirmButton: false
                        });
                        loadTargets();
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan target.',
                        'error'));
            });

            $(document).on('click', '.daily-sort', function() {
                const col = $(this).data('sort');
                if (dailySort.by === col) {
                    dailySort.dir = dailySort.dir === 'asc' ? 'desc' : 'asc';
                } else {
                    dailySort.by = col;
                    dailySort.dir = 'desc';
                }
                updateSortIcons('.daily-sort', dailySort);
                loadDaily(1);
            });

            $(document).on('click', '.monthly-sort', function() {
                const col = $(this).data('sort');
                if (monthlySort.by === col) {
                    monthlySort.dir = monthlySort.dir === 'asc' ? 'desc' : 'asc';
                } else {
                    monthlySort.by = col;
                    monthlySort.dir = 'desc';
                }
                updateSortIcons('.monthly-sort', monthlySort);
                loadMonthly(1);
            });

            // ================= TAB 4: MB51 SMU =================
            const csrf = "{{ csrf_token() }}";
            let mb51Page = 1;

            function loadMb51Smu(page = 1) {
                mb51Page = page;
                $.get("{{ route('weekly-report.mb51_smu.list') }}", {
                    page: page,
                    date_from: $('#mb51FilterFrom').val(),
                    date_to: $('#mb51FilterTo').val(),
                    direction: $('#mb51FilterDir').val(),
                    search: $('#mb51Search').val()
                }, res => {
                    // Summary harian
                    const sumRows = res.daily_summary || [];
                    const sumBody = $('#tbodyMb51Summary');
                    if (!sumRows.length) {
                        sumBody.html('<tr><td colspan="7" class="text-center text-muted py-3">Belum ada data MB51 SMU.</td></tr>');
                    } else {
                        sumBody.html(sumRows.map(s => `
                            <tr>
                                <td class="fw-semibold font-monospace">${fmtDate(s.posting_date)}</td>
                                <td class="text-end fw-semibold text-primary">${fmt(s.outbound_box)}</td>
                                <td class="text-end">${fmt(s.outbound_pallet)}</td>
                                <td class="text-end fw-semibold text-success">${fmt(s.inbound_box)}</td>
                                <td class="text-end">${fmt(s.inbound_pallet)}</td>
                                <td class="text-center">${s.row_count}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-mb51-date" data-date="${esc(s.posting_date)}" title="Hapus tanggal ini">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        `).join(''));
                    }

                    // Detail rows
                    const tbody = $('#tbodyMb51');
                    const rows = res.data || [];
                    const pg = res.pagination || { current_page: 1, last_page: 1, per_page: 25, total: 0 };
                    if (!rows.length) {
                        tbody.html('<tr><td colspan="11" class="text-center text-muted py-4">Belum ada data MB51 SMU.</td></tr>');
                        $('#mb51InfoText').text('Menampilkan 0 data');
                        $('#pagesMb51').empty();
                        return;
                    }
                    const offset = (pg.current_page - 1) * pg.per_page;
                    tbody.html(rows.map((r, i) => {
                        const dirBadge = r.direction === 'inbound'
                            ? '<span class="badge bg-success-subtle text-success">Inbound</span>'
                            : '<span class="badge bg-primary-subtle text-primary">Outbound</span>';
                        const masterCell = r.qty_per_pallet > 0
                            ? fmt(r.qty_per_pallet)
                            : '<span class="text-danger fs-11" title="MID belum punya qty_box di Master WFG">0</span>';
                        return `
                            <tr>
                                <td class="text-center text-muted">${offset + i + 1}</td>
                                <td class="font-monospace">${fmtDate(r.posting_date)}</td>
                                <td class="fw-semibold font-monospace">${esc(r.mid)}</td>
                                <td>${esc(r.material_desc)}</td>
                                <td class="text-center font-monospace">${esc(r.movement_type)}</td>
                                <td class="text-center">${dirBadge}</td>
                                <td class="text-end fw-semibold">${fmt(r.qty)}</td>
                                <td class="text-center">${esc(r.uom)}</td>
                                <td class="text-end">${masterCell}</td>
                                <td class="text-end fw-bold text-dark">${fmt(r.qty_pallet)}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-mb51" data-id="${r.id}">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    }).join(''));
                    $('#mb51InfoText').text(`Menampilkan ${pg.from ?? 1}–${pg.to ?? rows.length} dari ${pg.total} baris`);
                    renderPagination($('#pagesMb51'), pg, 'mb51-page');
                });
            }

            $(document).on('click', '.mb51-page', function() {
                const p = Number($(this).data('page'));
                if (p > 0) loadMb51Smu(p);
            });
            $('#btnFilterMb51').on('click', () => loadMb51Smu(1));
            $('#mb51FilterDir').on('change', () => loadMb51Smu(1));
            $('#btnResetMb51').on('click', () => {
                $('#mb51FilterFrom, #mb51FilterTo, #mb51Search').val('');
                $('#mb51FilterDir').val('');
                loadMb51Smu(1);
            });

            $('#formMb51Upload').on('submit', async function(e) {
                e.preventDefault();
                const btn = $('#btnUploadMb51');
                const orig = btn.html();
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengupload...');
                const fd = new FormData(this);
                fd.set('replace_existing_dates', $('#mb51ReplaceExisting').is(':checked') ? '1' : '0');
                try {
                    const resp = await fetch("{{ route('weekly-report.mb51_smu.import') }}", {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: fd
                    });
                    const res = await resp.json();
                    if (!resp.ok || !res.status) throw new Error(res.message || 'Gagal mengimpor MB51.');
                    $('#fileMb51').val('');
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 2000, showConfirmButton: false });
                    loadMb51Smu(1);
                    loadDaily(1);
                    loadMonthly();
                } catch (err) {
                    Swal.fire('Gagal', err.message || 'Gagal mengimpor MB51.', 'error');
                } finally {
                    btn.prop('disabled', false).html(orig);
                }
            });

            $('#btnSyncMb51').on('click', function() {
                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Sync...');
                $.post("{{ route('weekly-report.mb51_smu.sync') }}", { _token: csrf })
                    .done(res => {
                        Swal.fire({ icon: 'success', title: 'Tersinkron', text: res.message, timer: 1800, showConfirmButton: false });
                        loadMb51Smu(mb51Page);
                        loadDaily(dailyPage);
                        loadMonthly();
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal sinkronisasi.', 'error'))
                    .always(() => btn.prop('disabled', false).html('<i class="ri-refresh-line me-1"></i> Sync'));
            });

            $(document).on('click', '.btn-del-mb51', function() {
                const id = $(this).data('id');
                Swal.fire({ title: 'Hapus baris MB51 SMU ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/mb51-smu') }}/" + id,
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': csrf },
                            success: () => { loadMb51Smu(mb51Page); loadDaily(dailyPage); loadMonthly(); }
                        });
                    });
            });

            $(document).on('click', '.btn-del-mb51-date', function() {
                const postingDate = $(this).data('date');
                Swal.fire({ title: `Hapus semua MB51 SMU tanggal ${postingDate}?`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' })
                    .then(r => {
                        if (r.isConfirmed) $.post("{{ route('weekly-report.mb51_smu.delete_by_date') }}", {
                            _token: csrf,
                            posting_date: postingDate
                        }).done(() => { loadMb51Smu(1); loadDaily(dailyPage); loadMonthly(); });
                    });
            });

            updateSortIcons('.daily-sort', dailySort);
            updateSortIcons('.monthly-sort', monthlySort);
            updateDailyYearLabel();
            updateDailyMonthLabel();
            updateMonthlyYearLabel();
            loadDaily(1);
            loadMonthly();
            loadTargets();
            loadMb51Smu(1);
        });
    </script>
@endsection
