@extends('layouts.app')

@section('title', 'Kelola Plan Vs Actual & Lembur - Weekly Report')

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
            white-space: nowrap;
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
                            <h4 class="mb-sm-0">Kelola Plan Vs Actual &amp; Jam Lembur (Slide 4-7)</h4>
                            <small class="text-muted">Input data harian <strong>Plan Vs Actual (BAS &amp; SMU)</strong>,
                                serta <strong>Jam Lembur
                                    Harian</strong> untuk rekap bulanan.</small>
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
                            <a class="nav-link active fw-semibold" data-bs-toggle="tab" href="#tabPlanActual"
                                role="tab">
                                <i class="ri-table-line me-1"></i> 1. Plan Vs Actual Daily (Slide 4)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabOvertime" role="tab">
                                <i class="ri-time-line me-1"></i> 2. Jam Lembur Daily &amp; Rekap Bulanan
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: PLAN VS ACTUAL DAILY -->
                        <div class="tab-pane fade show active" id="tabPlanActual" role="tabpanel">
                            <div class="wr-panel mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <button type="button" class="btn btn-primary btn-sm fw-semibold"
                                            data-bs-toggle="modal" data-bs-target="#modalAddPlanActual">
                                            <i class="ri-add-line me-1"></i> Input Manual
                                        </button>
                                        <a href="{{ route('weekly-report.plan_actual.template') }}"
                                            class="btn btn-outline-success btn-sm fw-semibold">
                                            <i class="ri-download-2-line me-1"></i> Template Excel
                                        </a>
                                    </div>
                                    <form id="formPlanActualUpload" enctype="multipart/form-data" class="flex-grow-1"
                                        style="max-width: 440px;">
                                        @csrf
                                        <div class="input-group input-group-sm">
                                            <input type="file" name="file_plan_actual" id="filePlanActual"
                                                class="form-control" accept=".xlsx,.xls,.csv" required>
                                            <button type="submit" class="btn btn-success fw-semibold"
                                                id="btnUploadPlanActual">
                                                <i class="ri-upload-2-line me-1"></i> Upload Excel
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <div class="fs-11 text-muted mt-2">
                                    * Kolom Excel: <strong>A</strong> (Date), <strong>B</strong> (SCM Plan),
                                    <strong>C</strong> (BAS Box), <strong>D</strong> (BAS Pal), <strong>E</strong> (SMU
                                    Box), <strong>F</strong> (SMU Pal), <strong>G</strong> (Qty Mobil opsional — kosongkan
                                    untuk Auto WFG <code>curah</code> &amp; <code>slipsheet</code>).
                                </div>
                            </div>

                            <!-- Filter Tab 1 -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="dropdown" id="paYearDropdown">
                                        <button
                                            class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1"
                                            type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            <i class="ri-calendar-line"></i>
                                            <span id="paYearLabel">{{ $defaultYear }}</span>
                                        </button>
                                        <div class="dropdown-menu p-2 shadow-sm" style="min-width: 180px;">
                                            <div
                                                class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                                <span class="fs-11 fw-semibold text-muted text-uppercase">Pilih Tahun</span>
                                                <button type="button"
                                                    class="btn btn-link btn-sm p-0 fs-11 text-decoration-none"
                                                    id="btnToggleAllPaYears">Pilih Semua</button>
                                            </div>
                                            <div id="paYearCheckboxes" style="max-height: 200px; overflow-y: auto;">
                                                @foreach ($years as $y)
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input pa-year-cb" type="checkbox"
                                                            value="{{ $y }}" id="paYCb{{ $y }}"
                                                            {{ $y == $defaultYear ? 'checked' : '' }}>
                                                        <label class="form-check-label fs-12 w-100" style="cursor: pointer;"
                                                            for="paYCb{{ $y }}">{{ $y }}</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div class="dropdown" id="paMonthDropdown">
                                        <button
                                            class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1"
                                            type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            <i class="ri-calendar-2-line"></i>
                                            <span id="paMonthLabel">Semua Bulan</span>
                                        </button>
                                        <div class="dropdown-menu p-2 shadow-sm" style="min-width: 190px;">
                                            <div
                                                class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                                <span class="fs-11 fw-semibold text-muted text-uppercase">Pilih
                                                    Bulan</span>
                                                <button type="button"
                                                    class="btn btn-link btn-sm p-0 fs-11 text-decoration-none"
                                                    id="btnToggleAllPaMonths">Pilih Semua</button>
                                            </div>
                                            <div id="paMonthCheckboxes" style="max-height: 220px; overflow-y: auto;">
                                                @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input pa-month-cb" type="checkbox"
                                                            value="{{ $mNum }}" id="paMCb{{ $mNum }}">
                                                        <label class="form-check-label fs-12 w-100"
                                                            style="cursor: pointer;"
                                                            for="paMCb{{ $mNum }}">{{ $mName }}</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    <div class="input-group input-group-sm" style="width: auto;">
                                        <span class="input-group-text bg-light text-muted">Dari</span>
                                        <input type="date" id="filterPaStart" class="form-control"
                                            style="width: 135px;">
                                        <span class="input-group-text bg-light text-muted">s/d</span>
                                        <input type="date" id="filterPaEnd" class="form-control"
                                            style="width: 135px;">
                                    </div>
                                    <button type="button" id="btnResetPaFilter" class="btn btn-sm btn-soft-secondary">
                                        <i class="ri-close-line"></i> Reset
                                    </button>
                                </div>
                                <div class="text-muted fs-12" id="paPaginationInfo">-</div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 45px;">No</th>
                                            <th class="wr-sortable pa-sort" data-sort="tanggal">Tanggal<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable pa-sort" data-sort="scm_plan_box">SCM Plan
                                                (Box)<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable pa-sort" data-sort="outbound_bas_box">BAS
                                                Box<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable pa-sort" data-sort="outbound_bas_pallet">BAS
                                                Pal<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable pa-sort" data-sort="outbound_smu_box">SMU
                                                Box<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable pa-sort" data-sort="outbound_smu_pallet">SMU
                                                Pal<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable pa-sort" data-sort="outbound_total_box">Total
                                                Box<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end wr-sortable pa-sort" data-sort="outbound_total_pallet">
                                                Total Pal<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-end">% Act vs Plan</th>
                                            <th class="text-end">% Gap</th>
                                            <th class="text-center wr-sortable pa-sort" data-sort="qty_mobil">Qty Mobil<i
                                                    class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                            </th>
                                            <th class="text-center" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyPlanActual"></tbody>
                                </table>
                            </div>
                            <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesPlanActual"></ul>
                        </div>

                        <!-- TAB 2: JAM LEMBUR DAILY & REKAP BULANAN -->
                        <div class="tab-pane fade" id="tabOvertime" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-lg-7">
                                    <div class="wr-panel mb-3">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <button type="button"
                                                    class="btn btn-warning btn-sm fw-semibold text-dark"
                                                    data-bs-toggle="modal" data-bs-target="#modalAddOvertime">
                                                    <i class="ri-add-line me-1"></i> Input Manual
                                                </button>
                                                <a href="{{ route('weekly-report.overtime.template') }}"
                                                    class="btn btn-outline-success btn-sm fw-semibold">
                                                    <i class="ri-download-2-line me-1"></i> Template Excel
                                                </a>
                                            </div>
                                            <form id="formOvertimeUpload" enctype="multipart/form-data"
                                                class="flex-grow-1" style="max-width: 340px;">
                                                @csrf
                                                <div class="input-group input-group-sm">
                                                    <input type="file" name="file_overtime" id="fileOvertime"
                                                        class="form-control" accept=".xlsx,.xls,.csv" required>
                                                    <button type="submit" class="btn btn-success fw-semibold"
                                                        id="btnUploadOvertime">
                                                        <i class="ri-upload-2-line me-1"></i> Upload
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                        <div class="fs-11 text-muted mt-2">
                                            * Kolom Excel: <strong>A</strong> (Date), <strong>B</strong> (Total Man Power),
                                            <strong>C</strong> (Total Jam), opsional <strong>D</strong> (Total Index —
                                            kosongkan untuk auto 2x Jam).
                                        </div>
                                    </div>

                                    <!-- Filter Tab 3 -->
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <div class="dropdown" id="otYearDropdown">
                                                <button
                                                    class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1"
                                                    type="button" data-bs-toggle="dropdown"
                                                    data-bs-auto-close="outside">
                                                    <i class="ri-calendar-line"></i>
                                                    <span id="otYearLabel">{{ $defaultYear }}</span>
                                                </button>
                                                <div class="dropdown-menu p-2 shadow-sm" style="min-width: 180px;">
                                                    <div
                                                        class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                                        <span class="fs-11 fw-semibold text-muted text-uppercase">Pilih
                                                            Tahun</span>
                                                        <button type="button"
                                                            class="btn btn-link btn-sm p-0 fs-11 text-decoration-none"
                                                            id="btnToggleAllOtYears">Pilih Semua</button>
                                                    </div>
                                                    <div id="otYearCheckboxes"
                                                        style="max-height: 200px; overflow-y: auto;">
                                                        @foreach ($years as $y)
                                                            <div class="form-check mb-1">
                                                                <input class="form-check-input ot-year-cb" type="checkbox"
                                                                    value="{{ $y }}"
                                                                    id="otYCb{{ $y }}"
                                                                    {{ $y == $defaultYear ? 'checked' : '' }}>
                                                                <label class="form-check-label fs-12 w-100"
                                                                    style="cursor: pointer;"
                                                                    for="otYCb{{ $y }}">{{ $y }}</label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="dropdown" id="otMonthDropdown">
                                                <button
                                                    class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1"
                                                    type="button" data-bs-toggle="dropdown"
                                                    data-bs-auto-close="outside">
                                                    <i class="ri-calendar-2-line"></i>
                                                    <span id="otMonthLabel">Semua Bulan</span>
                                                </button>
                                                <div class="dropdown-menu p-2 shadow-sm" style="min-width: 190px;">
                                                    <div
                                                        class="d-flex justify-content-between align-items-center pb-1 mb-1 border-bottom">
                                                        <span class="fs-11 fw-semibold text-muted text-uppercase">Pilih
                                                            Bulan</span>
                                                        <button type="button"
                                                            class="btn btn-link btn-sm p-0 fs-11 text-decoration-none"
                                                            id="btnToggleAllOtMonths">Pilih Semua</button>
                                                    </div>
                                                    <div id="otMonthCheckboxes"
                                                        style="max-height: 220px; overflow-y: auto;">
                                                        @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                                                            <div class="form-check mb-1">
                                                                <input class="form-check-input ot-month-cb"
                                                                    type="checkbox" value="{{ $mNum }}"
                                                                    id="otMCb{{ $mNum }}">
                                                                <label class="form-check-label fs-12 w-100"
                                                                    style="cursor: pointer;"
                                                                    for="otMCb{{ $mNum }}">{{ $mName }}</label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="input-group input-group-sm" style="width: auto;">
                                                <span class="input-group-text bg-light text-muted">Dari</span>
                                                <input type="date" id="filterOtStart" class="form-control"
                                                    style="width: 130px;">
                                                <span class="input-group-text bg-light text-muted">s/d</span>
                                                <input type="date" id="filterOtEnd" class="form-control"
                                                    style="width: 130px;">
                                            </div>
                                            <button type="button" id="btnResetOtFilter"
                                                class="btn btn-sm btn-soft-secondary">
                                                <i class="ri-close-line"></i> Reset
                                            </button>
                                        </div>
                                        <div class="text-muted fs-12" id="otPaginationInfo">-</div>
                                    </div>

                                    <div class="table-responsive">
                                        <table
                                            class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="text-center" style="width: 50px;">No</th>
                                                    <th class="wr-sortable ot-sort" data-sort="tanggal">Tanggal<i
                                                            class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                                    </th>
                                                    <th class="text-end wr-sortable ot-sort" data-sort="total_man_power">
                                                        Total Man Power<i
                                                            class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                                    </th>
                                                    <th class="text-end wr-sortable ot-sort" data-sort="total_jam">Total
                                                        Jam<i
                                                            class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                                    </th>
                                                    <th class="text-end">Total Index</th>
                                                    <th class="text-center" style="width: 90px;">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbodyOvertime"></tbody>
                                        </table>
                                    </div>
                                    <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesOvertime">
                                    </ul>
                                </div>

                                <div class="col-lg-5">
                                    <div class="wr-panel h-100">
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                            <h6 class="fw-bold mb-0">
                                                <i class="ri-bar-chart-2-line text-danger me-1"></i> Rekap Jam Lembur
                                                Bulanan
                                            </h6>
                                            <select id="filterOtMonthlyYear" class="form-select form-select-sm"
                                                style="width: 100px;">
                                                @foreach ($years as $y)
                                                    <option value="{{ $y }}"
                                                        {{ $y == $defaultYear ? 'selected' : '' }}>{{ $y }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="row g-2 align-items-end mb-2 pb-2 border-bottom">
                                            <div class="col-4">
                                                <label class="form-label fs-11 fw-semibold mb-1">Kuota Awal</label>
                                                <input type="number" step="0.01" min="0" id="otKuotaAwal"
                                                    class="form-control form-control-sm" value="2243">
                                            </div>
                                            <div class="col-4">
                                                <label class="form-label fs-11 fw-semibold mb-1">Jam Kerja Normal</label>
                                                <input type="number" step="0.01" min="1" id="otJamKerja"
                                                    class="form-control form-control-sm" value="4480">
                                            </div>
                                            <div class="col-4">
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger w-100 fw-semibold"
                                                    id="btnSaveOtQuota">
                                                    <i class="ri-save-line me-1"></i> Simpan Kuota
                                                </button>
                                            </div>
                                        </div>
                                        <div class="table-responsive">
                                            <table
                                                class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Month</th>
                                                        <th class="text-end">Total Jam</th>
                                                        <th class="text-end">Total Index</th>
                                                        <th class="text-end">Sisa Kuota</th>
                                                        <th class="text-end">% Overtime</th>
                                                        <th class="text-center" style="width: 68px;">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbodyOtMonthly"></tbody>
                                                <tfoot class="table-light fw-bold" id="tfootOtMonthly"></tfoot>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Plan Vs Actual -->
    <div class="modal fade" id="modalEditPlanActual" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ri-pencil-line text-primary me-1"></i> Edit Data Plan Vs Actual
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditPlanActual">
                    @csrf
                    <input type="hidden" id="editPaId">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editPaTanggal"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">SCM Plan (Box) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="scm_plan_box"
                                    id="editPaScmPlan" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound BAS Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_bas_box"
                                    id="editPaBasBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound BAS Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_bas_pallet"
                                    id="editPaBasPal" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound SMU Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_smu_box"
                                    id="editPaSmuBox" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound SMU Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_smu_pallet"
                                    id="editPaSmuPal" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Qty Mobil (Opsional - kosongkan untuk Auto
                                    WFG)</label>
                                <input type="number" min="0" name="qty_mobil" id="editPaQtyMobil"
                                    class="form-control form-control-sm" placeholder="Auto WFG">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="btnUpdatePlanActual">
                            <i class="ri-save-line me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Jam Lembur -->
    <div class="modal fade" id="modalEditOvertime" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ri-pencil-line text-warning me-1"></i> Edit Jam Lembur Harian
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditOvertime">
                    @csrf
                    <input type="hidden" id="editOtId">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="editOtTanggal"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Man Power <span
                                        class="text-danger">*</span></label>
                                <input type="number" min="0" name="total_man_power" id="editOtManPower"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Jam <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="total_jam"
                                    id="editOtTotalJam" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Index (Opt)</label>
                                <input type="number" step="0.01" min="0" name="total_index"
                                    id="editOtTotalIndex" class="form-control form-control-sm" placeholder="Auto 2x">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark"
                            id="btnUpdateOvertime">
                            <i class="ri-save-line me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Plan Vs Actual -->
    <div class="modal fade" id="modalAddPlanActual" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ri-add-box-line text-primary me-1"></i> Input Data Plan Vs Actual Harian
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formPlanActual">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tanggal <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="paTanggal" class="form-control form-control-sm"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">SCM Plan (Box) <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="scm_plan_box" id="paScmPlan"
                                    class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound BAS Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_bas_box"
                                    id="paBasBox" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound BAS Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_bas_pallet"
                                    id="paBasPal" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound SMU Box <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_smu_box"
                                    id="paSmuBox" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Outbound SMU Pallet <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="outbound_smu_pallet"
                                    id="paSmuPal" class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">
                                    Qty Mobil (Opsional)
                                    <span class="badge bg-info-subtle text-info ms-1" id="paAutoTruckHint">Auto WFG:
                                        0</span>
                                </label>
                                <input type="number" min="0" name="qty_mobil" id="paQtyMobil"
                                    class="form-control form-control-sm"
                                    placeholder="Kosongkan untuk Auto WFG (curah & slipsheet)">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="btnSavePlanActual">
                            <i class="ri-save-line me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Jam Lembur -->
    <div class="modal fade" id="modalAddOvertime" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ri-time-line text-warning me-1"></i> Input Jam Lembur Harian
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formOvertime">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="otTanggal" class="form-control form-control-sm"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Man Power <span
                                        class="text-danger">*</span></label>
                                <input type="number" min="0" name="total_man_power" id="otManPower"
                                    class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Jam <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="total_jam" id="otTotalJam"
                                    class="form-control form-control-sm" placeholder="0" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Index (Opt)</label>
                                <input type="number" step="0.01" min="0" name="total_index"
                                    id="otTotalIndex" class="form-control form-control-sm" placeholder="Auto 2x">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark" id="btnSaveOvertime">
                            <i class="ri-save-line me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Override Rekap Overtime Bulanan -->
    <div class="modal fade" id="modalEditOtMonthly" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ri-pencil-line text-danger me-1"></i> Override Rekap Overtime Bulanan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditOtMonthly">
                    @csrf
                    <input type="hidden" name="year" id="editOtMoYear">
                    <input type="hidden" name="month" id="editOtMoMonth">
                    <div class="modal-body">
                        <div class="mb-2 fw-bold text-primary" id="editOtMoLabel">-</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Jam (Opt)</label>
                                <input type="number" step="0.01" min="0" name="total_jam" id="editOtMoJam"
                                    class="form-control form-control-sm" placeholder="Auto dari %">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Total Index (Opt)</label>
                                <input type="number" step="0.01" min="0" name="total_index"
                                    id="editOtMoIndex" class="form-control form-control-sm" placeholder="Auto 2x Jam">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">% Overtime (Opt)</label>
                                <input type="number" step="0.01" min="0" name="pct_overtime"
                                    id="editOtMoPct" class="form-control form-control-sm" placeholder="Auto dari Jam">
                            </div>
                        </div>
                        <div class="fs-11 text-muted mt-2" id="editOtMoHint">
                            * Cukup isi <strong>% Overtime</strong> saja jika hanya punya data persentase (Total Jam, Total
                            Index &amp; Sisa Kuota dihitung otomatis dari Jam Kerja Normal).
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-semibold" id="btnSaveOtMonthly">
                            <i class="ri-save-line me-1"></i> Simpan Override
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
            const monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Aug', 'Spt', 'Okt', 'Nov',
                'Des'
            ];
            let paPage = 1,
                otPage = 1;
            let paSort = {
                by: 'tanggal',
                dir: 'desc'
            };
            let otSort = {
                by: 'tanggal',
                dir: 'desc'
            };
            let paRowMap = {},
                otRowMap = {};

            function esc(str) {
                return $('<div>').text(str ?? '').html();
            }

            function fmt(val) {
                return Math.round(Number(val || 0)).toLocaleString('id-ID');
            }

            function fmtDec(val) {
                return Number(val || 0).toLocaleString('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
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
                const cur = Number(pg.current_page),
                    last = Number(pg.last_page);
                const pages = [];
                for (let p = 1; p <= last; p++) {
                    if (p === 1 || p === last || (p >= cur - 1 && p <= cur + 1) || (cur <= 2 && p <= 3) || (cur >=
                            last - 1 && p >= last - 2)) {
                        pages.push(p);
                    }
                }
                let html =
                    `<li class="page-item ${cur <= 1 ? 'disabled' : ''}"><a class="page-link ${btnClass}" href="javascript:void(0);" data-page="1">First</a></li>`;
                html +=
                    `<li class="page-item ${cur <= 1 ? 'disabled' : ''}"><a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${cur - 1}">Prev</a></li>`;
                let prev = 0;
                pages.forEach(p => {
                    if (prev && p - prev > 1) html +=
                        '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    html +=
                        `<li class="page-item ${p === cur ? 'active' : ''}"><a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${p}">${p}</a></li>`;
                    prev = p;
                });
                html +=
                    `<li class="page-item ${cur >= last ? 'disabled' : ''}"><a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${cur + 1}">Next</a></li>`;
                html +=
                    `<li class="page-item ${cur >= last ? 'disabled' : ''}"><a class="page-link ${btnClass}" href="javascript:void(0);" data-page="${last}">Last</a></li>`;
                $el.html(html);
            }

            function updateSortIcons(selector, state) {
                $(selector).each(function() {
                    const col = $(this).data('sort');
                    const $icon = $(this).find('.sort-icon');
                    $icon.removeClass(
                        'ri-arrow-up-down-line ri-arrow-up-s-fill ri-arrow-down-s-fill text-muted text-primary opacity-50'
                    );
                    if (col === state.by) {
                        $icon.addClass(state.dir === 'asc' ? 'ri-arrow-up-s-fill text-primary' :
                            'ri-arrow-down-s-fill text-primary');
                    } else {
                        $icon.addClass('ri-arrow-up-down-line text-muted opacity-50');
                    }
                });
            }

            function getCheckedValues(cbSelector) {
                return $(`${cbSelector}:checked`).map(function() {
                    return $(this).val();
                }).get();
            }

            function updateDropdownLabel(cbSelector, labelSelector, toggleBtnSelector, emptyText, isMonth = false) {
                const selected = getCheckedValues(cbSelector);
                const total = $(cbSelector).length;
                if (selected.length === 0) {
                    $(labelSelector).text(emptyText);
                } else if (isMonth) {
                    $(labelSelector).text(selected.length <= 2 ? selected.map(m => monthNames[Number(m)] || m).join(
                        ', ') : `${selected.length} Bulan Dipilih`);
                } else {
                    $(labelSelector).text(selected.length <= 3 ? selected.join(', ') :
                        `${selected.length} Tahun Dipilih`);
                }
                $(toggleBtnSelector).text(total > 0 && selected.length === total ? 'Hapus Semua' : 'Pilih Semua');
            }

            function fetchAutoTruckHint(dateStr, cb) {
                if (!dateStr) return;
                $.get("{{ route('weekly-report.plan_actual.auto_trucks') }}", {
                    date: dateStr
                }).done(res => {
                    if (res.status && typeof cb === 'function') cb(res.auto_trucks);
                });
            }

            // === TAB 1: PLAN VS ACTUAL ===
            function loadPlanActual(page = 1) {
                paPage = page;
                $.get("{{ route('weekly-report.plan_actual.list') }}", {
                    page: page,
                    years: getCheckedValues('.pa-year-cb'),
                    months: getCheckedValues('.pa-month-cb'),
                    date_from: $('#filterPaStart').val(),
                    date_to: $('#filterPaEnd').val(),
                    sort_by: paSort.by,
                    sort_dir: paSort.dir
                }).done(function(res) {
                    if (!res.status) return;
                    const tbody = $('#tbodyPlanActual');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="13" class="text-center py-4 text-muted">Belum ada data Plan Vs Actual.</td></tr>'
                        );
                        $('#paPaginationInfo').text('0 data');
                        $('#pagesPlanActual').empty();
                        return;
                    }
                    const pg = res.pagination;
                    const offset = (Number(pg.current_page) - 1) * Number(pg.per_page);
                    let html = '';
                    paRowMap = {};
                    res.data.forEach((r, idx) => {
                        paRowMap[r.id] = r;
                        const plan = Number(r.scm_plan_box || 0);
                        const act = Number(r.outbound_total_box || 0);
                        const pctAct = plan > 0 ? (act / plan) * 100 : 0;
                        const pctGap = act > 0 ? ((act - plan) / act) * 100 : 0;
                        const pctBadge = pctAct >= 100 ?
                            `<span class="badge bg-success-subtle text-success">${fmtDec(pctAct)}%</span>` :
                            `<span class="badge bg-danger-subtle text-danger">${fmtDec(pctAct)}%</span>`;
                        const mobilText = r.qty_mobil !== null && r.qty_mobil !== undefined ?
                            `<span class="badge bg-primary-subtle text-primary">${r.qty_mobil} (Manual)</span>` :
                            `<span class="badge bg-info-subtle text-info">${r.auto_qty_mobil ?? 0} (Auto)</span>`;
                        html += `
                            <tr>
                                <td class="text-center text-muted">${offset + idx + 1}</td>
                                <td class="fw-semibold font-monospace">${fmtDate(r.tanggal)}</td>
                                <td class="text-end">${fmt(r.scm_plan_box)}</td>
                                <td class="text-end">${fmt(r.outbound_bas_box)}</td>
                                <td class="text-end">${fmt(r.outbound_bas_pallet)}</td>
                                <td class="text-end">${fmt(r.outbound_smu_box)}</td>
                                <td class="text-end">${fmt(r.outbound_smu_pallet)}</td>
                                <td class="text-end fw-semibold">${fmt(r.outbound_total_box)}</td>
                                <td class="text-end fw-semibold">${fmt(r.outbound_total_pallet)}</td>
                                <td class="text-end">${pctBadge}</td>
                                <td class="text-end ${pctGap < 0 ? 'text-danger' : 'text-success'}">${fmtDec(pctGap)}%</td>
                                <td class="text-center">${mobilText}</td>
                                <td class="d-flex gap-2 justify-content-center text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-pa" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-pa" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                    $('#paPaginationInfo').text(
                        `Menampilkan ${pg.from ?? 1}–${pg.to ?? res.data.length} dari ${pg.total} hari (Hal ${pg.current_page}/${pg.last_page})`
                    );
                    renderPagination($('#pagesPlanActual'), pg, 'pa-page-btn');
                });
            }

            $('#paTanggal').on('change', function() {
                fetchAutoTruckHint($(this).val(), cnt => $('#paAutoTruckHint').text(`Auto WFG: ${cnt}`));
            });

            $('#formPlanActual').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSavePlanActual').prop('disabled', true);
                $.post("{{ route('weekly-report.plan_actual.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalAddPlanActual')).hide();
                        $('#paScmPlan, #paBasBox, #paBasPal, #paSmuBox, #paSmuPal, #paQtyMobil').val(
                            '');
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        loadPlanActual(1);
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan.',
                        'error'))
                    .always(() => btn.prop('disabled', false));
            });

            $(document).on('click', '.btn-edit-pa', function() {
                const r = paRowMap[$(this).data('id')];
                if (!r) return;
                $('#editPaId').val(r.id);
                $('#editPaTanggal').val((r.tanggal || '').substring(0, 10));
                $('#editPaScmPlan').val(r.scm_plan_box);
                $('#editPaBasBox').val(r.outbound_bas_box);
                $('#editPaBasPal').val(r.outbound_bas_pallet);
                $('#editPaSmuBox').val(r.outbound_smu_box);
                $('#editPaSmuPal').val(r.outbound_smu_pallet);
                $('#editPaQtyMobil').val(r.qty_mobil ?? '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditPlanActual')).show();
            });

            $('#formEditPlanActual').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editPaId').val();
                const btn = $('#btnUpdatePlanActual').prop('disabled', true);
                $.ajax({
                    url: "{{ url('weekly-report/plan-actual/update') }}/" + id,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditPlanActual')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Diperbarui',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        loadPlanActual(paPage);
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal memperbarui.', 'error'),
                    complete: () => btn.prop('disabled', false)
                });
            });

            $(document).on('click', '.btn-del-pa', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data Plan Vs Actual?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Hapus'
                }).then(r => {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: "{{ url('weekly-report/plan-actual/delete') }}/" + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        success: () => loadPlanActual(paPage)
                    });
                });
            });

            // === TAB 2: JAM LEMBUR ===
            function loadOvertime(page = 1) {
                otPage = page;
                $.get("{{ route('weekly-report.overtime.list') }}", {
                    page: page,
                    years: getCheckedValues('.ot-year-cb'),
                    months: getCheckedValues('.ot-month-cb'),
                    date_from: $('#filterOtStart').val(),
                    date_to: $('#filterOtEnd').val(),
                    sort_by: otSort.by,
                    sort_dir: otSort.dir
                }).done(function(res) {
                    if (!res.status) return;
                    const tbody = $('#tbodyOvertime');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data Jam Lembur.</td></tr>'
                        );
                        $('#otPaginationInfo').text('0 data');
                        $('#pagesOvertime').empty();
                        return;
                    }
                    const pg = res.pagination;
                    const offset = (Number(pg.current_page) - 1) * Number(pg.per_page);
                    let html = '';
                    otRowMap = {};
                    res.data.forEach((r, idx) => {
                        otRowMap[r.id] = r;
                        const idxVal = Number(r.total_index || 0) > 0 ? Number(r.total_index) : (
                            Number(r.total_jam || 0) * 2);
                        html += `
                            <tr>
                                <td class="text-center text-muted">${offset + idx + 1}</td>
                                <td class="fw-semibold font-monospace">${fmtDate(r.tanggal)}</td>
                                <td class="text-end">${fmt(r.total_man_power)}</td>
                                <td class="text-end fw-semibold">${Number(r.total_jam || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 })} Jam</td>
                                <td class="text-end text-primary fw-semibold">${idxVal.toLocaleString('id-ID', { maximumFractionDigits: 2 })}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-edit-ot me-1" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-ot" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                    $('#otPaginationInfo').text(
                        `Menampilkan ${pg.from ?? 1}–${pg.to ?? res.data.length} dari ${pg.total} hari (Hal ${pg.current_page}/${pg.last_page})`
                    );
                    renderPagination($('#pagesOvertime'), pg, 'ot-page-btn');
                });
            }

            let otMonthlyMap = {};

            function loadOvertimeMonthly() {
                $.get("{{ route('weekly-report.overtime.monthly') }}", {
                    year: $('#filterOtMonthlyYear').val()
                }).done(function(res) {
                    if (!res.status) return;
                    $('#otKuotaAwal').val(res.kuota_awal ?? 2243);
                    $('#otJamKerja').val(res.jam_kerja ?? 4480);
                    let html = '';
                    let sumJam = 0,
                        sumIdx = 0;
                    otMonthlyMap = {};
                    res.data.forEach(m => {
                        otMonthlyMap[m.month] = m;
                        sumJam += Number(m.total_jam || 0);
                        sumIdx += Number(m.total_index || 0);
                        const ovBadge = m.is_manual_override ?
                            ' <span class="badge bg-warning-subtle text-warning fs-10">Ov</span>' :
                            '';
                        const syncBtn = m.is_manual_override ?
                            `<button type="button" class="btn btn-sm btn-outline-primary btn-sync-ot-monthly" data-year="${res.year}" data-month="${m.month}" title="Reset Auto Daily"><i class="ri-refresh-line"></i></button>` :
                            '';
                        html += `
                            <tr>
                                <td class="fw-semibold">${esc(m.month_name)}${ovBadge}</td>
                                <td class="text-end">${fmt(m.total_jam)}</td>
                                <td class="text-end text-primary fw-semibold">${fmt(m.total_index)}</td>
                                <td class="text-end fw-semibold ${Number(m.sisa_kuota) < 0 ? 'text-danger' : 'text-success'}">${fmt(m.sisa_kuota)}</td>
                                <td class="text-end fw-semibold">${Number(m.pct_overtime || 0).toFixed(2).replace('.', ',')}%</td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-edit-ot-monthly" data-year="${res.year}" data-month="${m.month}" title="Override"><i class="ri-pencil-line"></i></button>
                                    ${syncBtn}
                                </td>
                            </tr>
                        `;
                    });
                    $('#tbodyOtMonthly').html(html);
                    $('#tfootOtMonthly').html(`
                        <tr>
                            <td>MTD ${esc(res.year)}</td>
                            <td class="text-end">${fmt(sumJam)}</td>
                            <td class="text-end">${fmt(sumIdx)}</td>
                            <td class="text-end text-muted">Kuota: ${fmt(res.kuota_awal)}</td>
                            <td class="text-end text-danger">${Number(res.mtd_pct || 0).toFixed(2).replace('.', ',')}%</td>
                            <td></td>
                        </tr>
                    `);
                });
            }

            $('#btnSaveOtQuota').on('click', function() {
                const btn = $(this).prop('disabled', true);
                $.post("{{ route('weekly-report.overtime.quota') }}", {
                        _token: "{{ csrf_token() }}",
                        year: $('#filterOtMonthlyYear').val(),
                        overtime_kuota_awal: $('#otKuotaAwal').val(),
                        overtime_jam_kerja: $('#otJamKerja').val()
                    }).done(res => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1400,
                            showConfirmButton: false
                        });
                        loadOvertimeMonthly();
                    }).fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan kuota.',
                        'error'))
                    .always(() => btn.prop('disabled', false));
            });

            $(document).on('click', '.btn-edit-ot-monthly', function() {
                const mo = $(this).data('month');
                const yr = $(this).data('year');
                const m = otMonthlyMap[mo];
                if (!m) return;
                $('#editOtMoYear').val(yr);
                $('#editOtMoMonth').val(mo);
                $('#editOtMoLabel').text(`${m.month_name} ${yr}`);
                const hasData = m.is_manual_override || Number(m.total_jam || 0) > 0;
                $('#editOtMoJam').val(hasData ? m.total_jam : '');
                $('#editOtMoIndex').val(hasData ? m.total_index : '');
                $('#editOtMoPct').val(m.is_manual_override ? m.pct_overtime : '');
                $('#editOtMoHint').html(
                    '* Cukup isi <strong>% Overtime</strong> saja jika hanya punya data persentase (Total Jam, Total Index &amp; Sisa Kuota dihitung otomatis dari Jam Kerja Normal).'
                );
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditOtMonthly')).show();
            });

            $('#editOtMoPct').on('input', function() {
                const pctVal = parseFloat($(this).val());
                const jamKerja = parseFloat($('#otJamKerja').val()) || 4480;
                if (!isNaN(pctVal) && pctVal >= 0 && !$('#editOtMoJam').val()) {
                    const estJam = Math.round(((pctVal / 100) * jamKerja) * 100) / 100;
                    const estIdx = Math.round((estJam * 2) * 100) / 100;
                    $('#editOtMoHint').html(
                        `Estimasi otomatis: <strong>${estJam.toLocaleString('id-ID')} Jam</strong> &amp; <strong>${estIdx.toLocaleString('id-ID')} Index</strong> (dari Jam Kerja ${jamKerja.toLocaleString('id-ID')}).`
                    );
                }
            });

            $('#formEditOtMonthly').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSaveOtMonthly').prop('disabled', true);
                $.post("{{ route('weekly-report.overtime.monthly.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditOtMonthly')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1400,
                            showConfirmButton: false
                        });
                        loadOvertimeMonthly();
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal menyimpan override.', 'error'))
                    .always(() => btn.prop('disabled', false));
            });

            $(document).on('click', '.btn-sync-ot-monthly', function() {
                $.post("{{ route('weekly-report.overtime.monthly.sync') }}", {
                    _token: "{{ csrf_token() }}",
                    year: $(this).data('year'),
                    month: $(this).data('month')
                }).done(res => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Direset',
                        text: res.message,
                        timer: 1300,
                        showConfirmButton: false
                    });
                    loadOvertimeMonthly();
                });
            });

            $('#formOvertime').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSaveOvertime').prop('disabled', true);
                $.post("{{ route('weekly-report.overtime.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddOvertime'))
                            .hide();
                        $('#otManPower, #otTotalJam, #otTotalIndex').val('');
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        loadOvertime(1);
                        loadOvertimeMonthly();
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan.',
                        'error'))
                    .always(() => btn.prop('disabled', false));
            });

            $(document).on('click', '.btn-edit-ot', function() {
                const r = otRowMap[$(this).data('id')];
                if (!r) return;
                $('#editOtId').val(r.id);
                $('#editOtTanggal').val((r.tanggal || '').substring(0, 10));
                $('#editOtManPower').val(r.total_man_power);
                $('#editOtTotalJam').val(r.total_jam);
                $('#editOtTotalIndex').val(r.total_index ?? '');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditOvertime')).show();
            });

            $('#formEditOvertime').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editOtId').val();
                const btn = $('#btnUpdateOvertime').prop('disabled', true);
                $.ajax({
                    url: "{{ url('weekly-report/overtime/update') }}/" + id,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditOvertime')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Diperbarui',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        loadOvertime(otPage);
                        loadOvertimeMonthly();
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal memperbarui.', 'error'),
                    complete: () => btn.prop('disabled', false)
                });
            });

            $(document).on('click', '.btn-del-ot', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data Jam Lembur?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Hapus'
                }).then(r => {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: "{{ url('weekly-report/overtime/delete') }}/" + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        success: () => {
                            loadOvertime(otPage);
                            loadOvertimeMonthly();
                        }
                    });
                });
            });

            // Shared bindings for pagination, filters, and sorting across all 3 tabs
            function bindTabControls(cfg) {
                $(document).on('click', `.${cfg.pageBtnClass}`, function() {
                    const $li = $(this).closest('.page-item');
                    if ($li.hasClass('disabled') || $li.hasClass('active')) return;
                    cfg.loadFn(Number($(this).data('page')));
                });
                $(cfg.startSel).on('change', function() {
                    $(cfg.endSel).attr('min', $(this).val() || '');
                    cfg.loadFn(1);
                });
                $(cfg.endSel).on('change', function() {
                    $(cfg.startSel).attr('max', $(this).val() || '');
                    cfg.loadFn(1);
                });
                $(document).on('change', cfg.yearCbSel, function() {
                    $(cfg.startSel).val('').attr('max', '');
                    $(cfg.endSel).val('').attr('min', '');
                    updateDropdownLabel(cfg.yearCbSel, cfg.yearLabelSel, cfg.yearToggleSel, 'Semua Tahun',
                        false);
                    cfg.loadFn(1);
                });
                $(document).on('change', cfg.monthCbSel, function() {
                    $(cfg.startSel).val('').attr('max', '');
                    $(cfg.endSel).val('').attr('min', '');
                    updateDropdownLabel(cfg.monthCbSel, cfg.monthLabelSel, cfg.monthToggleSel,
                        'Semua Bulan', true);
                    cfg.loadFn(1);
                });
                $(cfg.yearToggleSel).on('click', function() {
                    const total = $(cfg.yearCbSel).length;
                    const checked = $(`${cfg.yearCbSel}:checked`).length;
                    $(cfg.yearCbSel).prop('checked', checked < total);
                    $(cfg.startSel).val('').attr('max', '');
                    $(cfg.endSel).val('').attr('min', '');
                    updateDropdownLabel(cfg.yearCbSel, cfg.yearLabelSel, cfg.yearToggleSel, 'Semua Tahun',
                        false);
                    cfg.loadFn(1);
                });
                $(cfg.monthToggleSel).on('click', function() {
                    const total = $(cfg.monthCbSel).length;
                    const checked = $(`${cfg.monthCbSel}:checked`).length;
                    $(cfg.monthCbSel).prop('checked', checked < total);
                    $(cfg.startSel).val('').attr('max', '');
                    $(cfg.endSel).val('').attr('min', '');
                    updateDropdownLabel(cfg.monthCbSel, cfg.monthLabelSel, cfg.monthToggleSel,
                        'Semua Bulan', true);
                    cfg.loadFn(1);
                });
                $(cfg.resetSel).on('click', function() {
                    $(cfg.startSel).val('').attr('max', '');
                    $(cfg.endSel).val('').attr('min', '');
                    $(cfg.monthCbSel).prop('checked', false);
                    $(cfg.yearCbSel).prop('checked', false);
                    $(`${cfg.yearCbPrefix}{{ $defaultYear }}`).prop('checked', true);
                    updateDropdownLabel(cfg.yearCbSel, cfg.yearLabelSel, cfg.yearToggleSel, 'Semua Tahun',
                        false);
                    updateDropdownLabel(cfg.monthCbSel, cfg.monthLabelSel, cfg.monthToggleSel,
                        'Semua Bulan', true);
                    cfg.loadFn(1);
                });
                $(document).on('click', `.${cfg.sortClass}`, function() {
                    const col = $(this).data('sort');
                    if (cfg.sortState.by === col) {
                        cfg.sortState.dir = cfg.sortState.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        cfg.sortState.by = col;
                        cfg.sortState.dir = 'desc';
                    }
                    updateSortIcons(`.${cfg.sortClass}`, cfg.sortState);
                    cfg.loadFn(1);
                });
                updateDropdownLabel(cfg.yearCbSel, cfg.yearLabelSel, cfg.yearToggleSel, 'Semua Tahun', false);
                updateDropdownLabel(cfg.monthCbSel, cfg.monthLabelSel, cfg.monthToggleSel, 'Semua Bulan', true);
                updateSortIcons(`.${cfg.sortClass}`, cfg.sortState);
            }

            bindTabControls({
                pageBtnClass: 'pa-page-btn',
                startSel: '#filterPaStart',
                endSel: '#filterPaEnd',
                yearCbSel: '.pa-year-cb',
                monthCbSel: '.pa-month-cb',
                yearLabelSel: '#paYearLabel',
                monthLabelSel: '#paMonthLabel',
                yearToggleSel: '#btnToggleAllPaYears',
                monthToggleSel: '#btnToggleAllPaMonths',
                resetSel: '#btnResetPaFilter',
                yearCbPrefix: '#paYCb',
                sortClass: 'pa-sort',
                sortState: paSort,
                loadFn: loadPlanActual
            });

            bindTabControls({
                pageBtnClass: 'ot-page-btn',
                startSel: '#filterOtStart',
                endSel: '#filterOtEnd',
                yearCbSel: '.ot-year-cb',
                monthCbSel: '.ot-month-cb',
                yearLabelSel: '#otYearLabel',
                monthLabelSel: '#otMonthLabel',
                yearToggleSel: '#btnToggleAllOtYears',
                monthToggleSel: '#btnToggleAllOtMonths',
                resetSel: '#btnResetOtFilter',
                yearCbPrefix: '#otYCb',
                sortClass: 'ot-sort',
                sortState: otSort,
                loadFn: loadOvertime
            });

            $('#filterOtMonthlyYear').on('change', loadOvertimeMonthly);

            $('#formPlanActualUpload').on('submit', function(e) {
                e.preventDefault();
                const fd = new FormData(this);
                const btn = $('#btnUploadPlanActual').prop('disabled', true).text('Mengimpor...');
                $.ajax({
                    url: "{{ route('weekly-report.plan_actual.import') }}",
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: res => {
                        Swal.fire('Berhasil', res.message, 'success');
                        $('#filePlanActual').val('');
                        loadPlanActual(1);
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal impor Excel.', 'error'),
                    complete: () => btn.prop('disabled', false).html(
                        '<i class="ri-upload-2-line me-1"></i> Upload')
                });
            });

            $('#formOvertimeUpload').on('submit', function(e) {
                e.preventDefault();
                const fd = new FormData(this);
                const btn = $('#btnUploadOvertime').prop('disabled', true).text('Mengimpor...');
                $.ajax({
                    url: "{{ route('weekly-report.overtime.import') }}",
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: res => {
                        Swal.fire('Berhasil', res.message, 'success');
                        $('#fileOvertime').val('');
                        loadOvertime(1);
                        loadOvertimeMonthly();
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal impor Excel.', 'error'),
                    complete: () => btn.prop('disabled', false).html(
                        '<i class="ri-upload-2-line me-1"></i> Upload')
                });
            });

            fetchAutoTruckHint($('#paTanggal').val(), cnt => $('#paAutoTruckHint').text(`Auto WFG: ${cnt}`));
            loadPlanActual(1);
            loadOvertime(1);
            loadOvertimeMonthly();
        });
    </script>
@endsection
