@extends('layouts.app')

@section('title', '| Master & Monitoring MRP Sparepart')

@section('styles')
    <style>
        .mrp-kpi-card {
            border: 1px solid var(--vz-border-color, rgba(148, 163, 184, 0.25));
            border-left-width: 4px !important;
            border-radius: 10px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .mrp-kpi-card.is-clickable {
            cursor: pointer;
        }

        .mrp-kpi-card.is-clickable:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08) !important;
        }

        .mrp-kpi-card.active-filter {
            box-shadow: 0 0 0 2px rgba(var(--vz-primary-rgb, 64, 81, 137), 0.35) !important;
        }

        .mrp-dept-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .mrp-dept-prd {
            background: rgba(59, 130, 246, 0.12);
            color: #2563eb;
            border-color: rgba(59, 130, 246, 0.25);
        }

        .mrp-dept-qc {
            background: rgba(16, 185, 129, 0.12);
            color: #059669;
            border-color: rgba(16, 185, 129, 0.25);
        }

        .mrp-dept-epr {
            background: rgba(245, 158, 11, 0.14);
            color: #b45309;
            border-color: rgba(245, 158, 11, 0.28);
        }

        .mrp-dept-eut {
            background: rgba(139, 92, 246, 0.12);
            color: #6d28d9;
            border-color: rgba(139, 92, 246, 0.25);
        }

        .mrp-dept-wrh {
            background: rgba(14, 165, 233, 0.12);
            color: #0284c7;
            border-color: rgba(14, 165, 233, 0.25);
        }

        .mrp-dept-hrg {
            background: rgba(236, 72, 153, 0.12);
            color: #be185d;
            border-color: rgba(236, 72, 153, 0.25);
        }

        [data-bs-theme="dark"] .mrp-dept-prd {
            color: #93c5fd;
        }

        [data-bs-theme="dark"] .mrp-dept-qc {
            color: #6ee7b7;
        }

        [data-bs-theme="dark"] .mrp-dept-epr {
            color: #fcd34d;
        }

        [data-bs-theme="dark"] .mrp-dept-eut {
            color: #c4b5fd;
        }

        [data-bs-theme="dark"] .mrp-dept-wrh {
            color: #7dd3fc;
        }

        [data-bs-theme="dark"] .mrp-dept-hrg {
            color: #f9a8d4;
        }

        .mrp-progress {
            height: 5px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
            overflow: hidden;
            width: 110px;
        }

        .mrp-progress-bar {
            height: 100%;
            border-radius: 999px;
            transition: width 0.25s ease;
        }

        .mrp-table th {
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: var(--vz-secondary-color, #64748b);
            border-bottom-width: 1px;
            padding: 10px 10px;
        }

        .mrp-table td {
            padding: 10px 10px;
            vertical-align: middle;
        }

        .mrp-mid-link {
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }

        .mrp-mid-link:hover {
            opacity: 0.8;
            text-decoration: underline;
        }

        .mrp-matrix-sticky-1 {
            position: sticky;
            left: 0;
            z-index: 2;
            background: var(--vz-card-bg, #ffffff) !important;
        }

        .mrp-matrix-sticky-2 {
            position: sticky;
            left: 48px;
            z-index: 2;
            background: var(--vz-card-bg, #ffffff) !important;
            box-shadow: 2px 0 6px rgba(15, 23, 42, 0.05);
        }

        .mrp-view-toggle .btn.active {
            background-color: var(--vz-primary, #405189);
            border-color: var(--vz-primary, #405189);
            color: #ffffff;
        }

        /* Audit Log Timeline Modal */
        .mrp-timeline {
            position: relative;
            padding-left: 1.75rem;
        }

        .mrp-timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 8px;
            bottom: 8px;
            width: 2px;
            background: var(--vz-border-color, #e9ebec);
        }

        .mrp-tl-item {
            position: relative;
            margin-bottom: 1rem;
        }

        .mrp-tl-item:last-child {
            margin-bottom: 0;
        }

        .mrp-tl-dot {
            position: absolute;
            left: -1.75rem;
            top: 14px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            border: 2px solid var(--vz-card-bg, #ffffff);
            box-shadow: 0 0 0 1px var(--vz-border-color, #e9ebec);
            z-index: 1;
        }

        .mrp-tl-dot.dot-add {
            background: rgba(10, 179, 156, 0.16);
            color: #0ab39c;
        }

        .mrp-tl-dot.dot-revise {
            background: rgba(41, 156, 219, 0.16);
            color: #299cdb;
        }

        .mrp-tl-dot.dot-delete {
            background: rgba(240, 101, 72, 0.16);
            color: #f06548;
        }

        .mrp-tl-dot.dot-default {
            background: rgba(64, 81, 137, 0.16);
            color: #405189;
        }

        .mrp-tl-card {
            /* background: var(--vz-card-bg, #ffffff); */
            border: 1px solid var(--vz-border-color, #e9ebec);
            border-radius: 0.6rem;
            padding: 0.85rem 1rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .mrp-tl-card:hover {
            border-color: rgba(64, 81, 137, 0.35);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
        }

        .mrp-qty-flow {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            background: rgba(135, 138, 153, 0.08);
            border: 1px solid var(--vz-border-color, #e9ebec);
            border-radius: 0.45rem;
            padding: 0.45rem 0.75rem;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div>
                    <h4 class="mb-1 fw-bold">
                        <i class="mdi mdi-cube-scan text-primary me-1"></i> Master &amp; Monitoring MRP Sparepart
                    </h4>
                    <p class="text-muted mb-0 fs-13">
                        Matriks Kuota MRP per Departemen &amp; Evaluasi Pemakaian Reservasi 3 Bulan
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="dropdown">
                        <button type="button"
                            class="btn btn-primary btn-sm fw-semibold rounded-3 px-3 d-inline-flex align-items-center gap-1"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="mdi mdi-dots-vertical"></i> Actions <i class="mdi mdi-chevron-down"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 py-2"
                            style="min-width: 230px;">
                            <li>
                                <button type="button"
                                    class="dropdown-item d-flex align-items-center gap-2 py-2 fw-medium"
                                    id="btnOpenUploadMasterModal">
                                    <i class="mdi mdi-file-upload-outline text-primary fs-16"></i> Upload Master MRP
                                </button>
                            </li>
                            <li>
                                <button type="button"
                                    class="dropdown-item d-flex align-items-center gap-2 py-2 fw-medium"
                                    id="btnOpenUploadReservationModal">
                                    <i class="mdi mdi-clock-check-outline text-info fs-16"></i> Upload Reservasi 3 Bln
                                </button>
                            </li>
                            <li>
                                <hr class="dropdown-divider my-1">
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2 fw-medium text-danger"
                                    href="{{ route('stock.mrp.monthly', ['open_email' => 1]) }}">
                                    <i class="mdi mdi-email-alert-outline fs-16"></i> Email Need Review
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider my-1">
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2"
                                    href="{{ route('stock.mrp.master.export') }}">
                                    <i class="mdi mdi-file-excel text-success fs-16"></i> Export Data Master (.xlsx)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2"
                                    href="{{ route('stock.mrp.master.template') }}">
                                    <i class="mdi mdi-download text-primary fs-16"></i> Template Master MRP
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2"
                                    href="{{ route('stock.mrp.reservation.template') }}">
                                    <i class="mdi mdi-download text-info fs-16"></i> Template Reservasi SAP
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 4-Card KPI Strip -->
            <div class="row g-3 mb-3">
                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm mrp-kpi-card is-clickable h-100" data-kpi-health=""
                        style="border-left-color: #405189;">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted fs-11 fw-bold text-uppercase">Total Material MRP</div>
                                    <h4 class="fw-bold mb-0 mt-1" id="kpiTotalItems">0</h4>
                                    <small class="text-muted fs-11">Klik untuk tampilkan semua</small>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-primary-subtle rounded-circle fs-20">
                                        <i class="mdi mdi-package-variant-closed"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm mrp-kpi-card h-100" style="border-left-color: #0ea5e9;">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted fs-11 fw-bold text-uppercase">Total Kuota MRP</div>
                                    <h4 class="fw-bold mb-0 mt-1" id="kpiTotalMonth">0</h4>
                                    <small class="text-muted fs-11">3 Bulan: <strong id="kpiTotal3Month">0</strong></small>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-info-subtle text-info rounded-circle fs-20">
                                        <i class="mdi mdi-chart-bar"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm mrp-kpi-card is-clickable h-100" data-kpi-health="healthy"
                        style="border-left-color: #10b981;">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted fs-11 fw-bold text-uppercase">Healthy (Ada Pemakaian)</div>
                                    <h4 class="fw-bold text-success mb-0 mt-1" id="kpiHealthy">0</h4>
                                    <small class="text-muted fs-11">Klik untuk filter Healthy</small>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-success-subtle text-success rounded-circle fs-20">
                                        <i class="mdi mdi-check-decagram"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm mrp-kpi-card is-clickable h-100" data-kpi-health="need_review"
                        style="border-left-color: #ef4444;">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted fs-11 fw-bold text-uppercase">Need Review (0 Usage)</div>
                                    <h4 class="fw-bold text-danger mb-0 mt-1" id="kpiNeedReview">0</h4>
                                    <small class="text-muted fs-11">Klik untuk filter Need Review</small>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-danger-subtle text-danger rounded-circle fs-20">
                                        <i class="mdi mdi-alert-circle-outline"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Card: Filter + Dual-View Table -->
            <div class="card shadow-sm border-0">
                <div class="card-header border-bottom py-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-lg-4 col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="mdi mdi-magnify"></i></span>
                                <input type="text" id="filterSearch" class="form-control"
                                    placeholder="Cari MID atau nama material sparepart...">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-3">
                            <select id="filterDepartemen" class="form-select form-select-sm">
                                <option value="">Semua Departemen</option>
                                <option value="produksi">PRODUKSI</option>
                                <option value="qc">QC (Quality Control)</option>
                                <option value="epr">EPR (Eng. Prod)</option>
                                <option value="eut">EUT (Eng. Non-EPR)</option>
                                <option value="wrh">WRH (Warehouse)</option>
                                <option value="hrg">HRG (HRGA / HRD)</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3">
                            <select id="filterHealth" class="form-select form-select-sm">
                                <option value="">Semua Status</option>
                                <option value="healthy">Healthy</option>
                                <option value="need_review">Need Review</option>
                            </select>
                        </div>
                        <div class="col-lg-4 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                            <button class="btn btn-sm btn-light border" id="btnResetFilter" title="Reset Filter">
                                <i class="mdi mdi-refresh me-1"></i> Reset
                            </button>
                            <div class="btn-group btn-group-sm mrp-view-toggle" role="group"
                                aria-label="Mode Tampilan">
                                <button type="button" class="btn btn-outline-primary active" id="btnViewCompact"
                                    title="Tampilan ringkas tanpa scroll ke samping">
                                    <i class="mdi mdi-view-agenda-outline me-1"></i> Ringkas
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btnViewMatrix"
                                    title="Tampilan matriks lengkap 6 departemen">
                                    <i class="mdi mdi-table me-1"></i> Matriks Dept
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 mrp-table" id="tableMasterMrp">
                            <thead class="table-light" id="theadMasterMrp"></thead>
                            <tbody id="tbodyMasterMrp">
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status">
                                        </div>
                                        Memuat data master MRP...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center p-3 border-top"
                        id="paginationWrapper">
                        <div class="small text-muted" id="paginationInfo">Menampilkan 0 data</div>
                        <ul class="pagination pagination-sm mb-0" id="paginationLinks"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Upload Master MRP-->
    <div class="modal fade" id="modalUploadMaster" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fs-6"><i class="mdi mdi-file-excel me-1"></i> Upload Master MRP</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formUploadMaster" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="alert alert-info py-2 small mb-3">
                            <i class="mdi mdi-information-outline me-1"></i>
                            File Excel harus memiliki kolom: <b>MID</b>, <b>Material Description</b>, <b>Uom</b>,
                            <b>produksi</b>, <b>qc</b>, <b>epr</b>, <b>eut</b>, <b>wrh</b>, <b>hrg</b>, <b>Notes</b>.
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih File Excel / CSV <span
                                    class="text-danger">*</span></label>
                            <input type="file" name="file" id="fileMaster" class="form-control form-control-sm"
                                accept=".xlsx,.xls,.csv" required>
                            <div class="form-text small text-muted">Format yang didukung: .xlsx, .xls, .csv (Maksimal 10MB)
                            </div>
                        </div>

                        <div class="d-flex justify-content-start">
                            <a href="{{ route('stock.mrp.master.template') }}" class="btn btn-sm btn-outline-primary">
                                <i class="mdi mdi-download me-1"></i> Template Excel Master
                            </a>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary" id="btnSubmitUploadMaster">
                            <i class="mdi mdi-upload me-1"></i> Mulai Impor Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Upload Reservasi 3 Bulan -->
    <div class="modal fade" id="modalUploadReservation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fs-6"><i class="mdi mdi-calendar-clock me-1"></i> Upload Reservasi 3 Bulan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formUploadReservation" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="alert alert-success-subtle border border-success py-2 small mb-3">
                            <i class="mdi mdi-check-circle me-1"></i>
                            File reservasi SAP GI (MvT 201/261) akan otomatis dijumlahkan per <b>Material</b> dan
                            memperbarui kolom <b>Usage 3 month</b> pada Master MRP.
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih File Excel / CSV <span
                                    class="text-danger">*</span></label>
                            <input type="file" name="file" id="fileReservation"
                                class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                            <div class="form-text small text-muted">Kolom: Material, MvT, Time, Entry Date, Pstng Date,
                                Quantity, EUn, Mat. Doc., Order, Cost Ctr</div>
                        </div>
                        <div class="d-flex justify-content-start">
                            <a href="{{ route('stock.mrp.reservation.template') }}"
                                class="btn btn-sm btn-outline-success">
                                <i class="mdi mdi-download me-1"></i> Template Reservasi SAP
                            </a>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success" id="btnSubmitUploadReservation">
                            <i class="mdi mdi-cloud-upload me-1"></i> Upload &amp; Hitung Usage
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail Kepemilikan MID -->
    <div class="modal fade" id="modalMidDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fs-6">
                        <i class="mdi mdi-cube-outline me-1 text-primary"></i> Detail Kepemilikan Kuota MID:
                        <span id="detailMidTitle" class="text-primary fw-bold font-monospace"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="p-3 rounded mb-3 border bg-body-tertiary">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <small class="text-muted d-block">Material Description</small>
                                <span class="fw-bold" id="detailDeskripsi">-</span>
                            </div>
                            <div class="col-md-2 text-md-center">
                                <small class="text-muted d-block">Satuan (UoM)</small>
                                <span class="badge bg-secondary-subtle text-body border px-2 py-1" id="detailUom">-</span>
                            </div>
                            <div class="col-md-2 text-md-center">
                                <small class="text-muted d-block">Total MRP/Month</small>
                                <span class="fw-bold fs-6" id="detailTotalMonth">0</span>
                            </div>
                            <div class="col-md-3 text-md-end">
                                <small class="text-muted d-block">Usage 3 Month</small>
                                <span class="fw-bold fs-6 text-primary" id="detailUsage3m">-</span>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-2"><i class="mdi mdi-account-group-outline me-1"></i> Rincian
                        Kepemilikan per Departemen:</h6>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0 text-center">
                            <thead class="table-light small text-nowrap">
                                <tr>
                                    <th width="5%">No</th>
                                    <th class="text-start">Departemen</th>
                                    <th>Qty Kuota (MRP)</th>
                                    <th>Status Health</th>
                                    <th>Terakhir Update</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyMidDepartments" class="small">
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">Memuat rincian kepemilikan...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer py-2 d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-info" id="btnDetailOpenLog">
                        <i class="mdi mdi-history me-1"></i> Lihat Log Riwayat Perubahan
                    </button>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Audit Log -->
    <div class="modal fade" id="modalAuditLog" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom py-3">
                    <div class="d-flex align-items-center gap-3 w-100 pe-2">
                        <div class="avatar-sm flex-shrink-0">
                            <span class="avatar-title bg-primary-subtle rounded-3 fs-4">
                                <i class="mdi mdi-history"></i>
                            </span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <h5 class="modal-title fs-6 fw-bold mb-0">Riwayat Perubahan MRP</h5>
                                <span id="logMidTitle"
                                    class="badge badge-soft-primary font-monospace fs-12 px-2 py-1"></span>
                                <span id="logCountBadge" class="badge badge-soft-secondary fs-11">0 Riwayat</span>
                            </div>
                            <p id="logMidDesc" class="text-muted small mb-0 text-truncate mt-1">Memuat detail material...
                            </p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div id="auditLogTimeline">
                        <div class="text-center py-4 text-muted">
                            <span class="spinner-border spinner-border-sm me-1"></span> Memuat riwayat log...
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const VIEW_STORAGE_KEY = 'wsp_mrp_master_view_mode_v1';
            let viewMode = localStorage.getItem(VIEW_STORAGE_KEY) || 'compact';
            let currentPage = 1;
            let lastResponse = null;
            let currentActiveMid = null;

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function formatQty(val) {
                if (val === null || val === undefined || isNaN(val)) return '0';
                const num = parseFloat(val);
                return num % 1 === 0 ? num.toLocaleString('id-ID') : num.toLocaleString('id-ID', {
                    minimumFractionDigits: 1,
                    maximumFractionDigits: 3
                });
            }

            function syncViewModeButtons() {
                $('#btnViewCompact').toggleClass('active', viewMode === 'compact');
                $('#btnViewMatrix').toggleClass('active', viewMode === 'matrix');
            }

            function renderTableHead() {
                if (viewMode === 'matrix') {
                    $('#theadMasterMrp').html(`
                        <tr class="text-nowrap fw-bold align-middle text-center">
                            <th class="mrp-matrix-sticky-1" style="width: 48px;">No</th>
                            <th class="mrp-matrix-sticky-2" style="width: 110px;">MID</th>
                            <th class="text-start" style="min-width: 240px;">Material Description</th>
                            <th style="width: 65px;">UoM</th>
                            <th style="width: 72px;">PRD</th>
                            <th style="width: 68px;">QC</th>
                            <th style="width: 68px;">EPR</th>
                            <th style="width: 68px;">EUT</th>
                            <th style="width: 68px;">WRH</th>
                            <th style="width: 68px;">HRG</th>
                            <th style="width: 105px;">MRP / Bln</th>
                            <th style="width: 110px;">MRP / 3 Bln</th>
                            <th style="width: 130px;">Usage 3 Bln</th>
                            <th class="text-start" style="min-width: 140px;">Notes</th>
                            <th style="width: 95px;">Aksi</th>
                        </tr>
                    `);
                } else {
                    $('#theadMasterMrp').html(`
                        <tr class="text-nowrap fw-bold align-middle">
                            <th class="text-center" style="width: 48px;">No</th>
                            <th style="min-width: 280px;">Material (MID &amp; Deskripsi)</th>
                            <th style="min-width: 210px;">Alokasi Departemen</th>
                            <th class="text-end" style="width: 135px;">Kuota MRP</th>
                            <th style="width: 185px;">Usage 3 Bln &amp; Health</th>
                            <th class="text-center" style="width: 100px;">Aksi</th>
                        </tr>
                    `);
                }
            }

            function renderSummaryKpis(summary) {
                const s = summary || {};
                $('#kpiTotalItems').text(formatQty(s.total_items || 0));
                $('#kpiTotalMonth').text(formatQty(s.sum_mrp_month || 0));
                $('#kpiTotal3Month').text(formatQty(s.sum_mrp_3month || 0));
                $('#kpiHealthy').text(formatQty(s.healthy_count || 0));
                $('#kpiNeedReview').text(formatQty(s.need_review_count || 0));

                const activeH = $('#filterHealth').val() || '';
                $('.mrp-kpi-card.is-clickable').removeClass('active-filter');
                $(`.mrp-kpi-card.is-clickable[data-kpi-health="${activeH}"]`).addClass('active-filter');
            }

            function renderRows() {
                renderTableHead();
                if (!lastResponse || !lastResponse.data || !lastResponse.data.data || !lastResponse.data.data
                    .length) {
                    const cols = viewMode === 'matrix' ? 15 : 6;
                    $('#tbodyMasterMrp').html(
                        `<tr><td colspan="${cols}" class="text-center py-5 text-muted">Tidak ada data Master MRP ditemukan. Silakan upload file Master MRP atau sesuaikan filter pencarian.</td></tr>`
                    );
                    return;
                }

                const pageData = lastResponse.data;
                let rows = '';

                pageData.data.forEach((item, index) => {
                    const no = (pageData.current_page - 1) * pageData.per_page + (index + 1);
                    const qProd = parseFloat(item.qty_produksi || 0);
                    const qQc = parseFloat(item.qty_qc || 0);
                    const qEpr = parseFloat(item.qty_epr || 0);
                    const qEut = parseFloat(item.qty_eut || 0);
                    const qWrh = parseFloat(item.qty_wrh || 0);
                    const qHrg = parseFloat(item.qty_hrg || 0);
                    const qMonth = parseFloat(item.total_mrp_month || 0);
                    const q3Month = parseFloat(item.total_mrp_3month || 0);

                    const hasUsage = item.usage_3month !== null && item.usage_3month !== undefined;
                    const uVal = hasUsage ? parseFloat(item.usage_3month) : 0;
                    const pct = q3Month > 0 ? Math.min(100, Math.round((uVal / q3Month) * 100)) : 0;

                    let usageBadge =
                        '<span class="badge bg-secondary-subtle text-secondary">Belum Upload</span>';
                    let barColor = 'bg-secondary';
                    if (hasUsage) {
                        if (uVal > 0) {
                            usageBadge =
                                `<span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold">${formatQty(uVal)} (${pct}%)</span>`;
                            barColor = 'bg-success';
                        } else {
                            usageBadge =
                                '<span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold">0 · Need Review</span>';
                            barColor = 'bg-danger';
                        }
                    }

                    const hasNote = item.notes && item.notes.trim() !== '' && item.notes !== '#N/A';

                    const actionBtns = `
                        <div class="d-inline-flex gap-1">
                            <button class="btn btn-sm btn-soft-primary px-2 py-1 btnViewDetail" data-mid="${esc(item.mid)}" title="Detail Kepemilikan Departemen">
                                <i class="mdi mdi-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-soft-info px-2 py-1 btnViewLog" data-mid="${esc(item.mid)}" title="Riwayat Log">
                                <i class="mdi mdi-history"></i>
                            </button>
                        </div>
                    `;

                    if (viewMode === 'matrix') {
                        const cellVal = (v) => v > 0 ?
                            `<span class="fw-bold">${formatQty(v)}</span>` :
                            '<span class="text-muted opacity-50">&middot;</span>';

                        rows += `
                            <tr class="text-center">
                                <td class="mrp-matrix-sticky-1 text-muted fw-semibold">${no}</td>
                                <td class="mrp-matrix-sticky-2 fw-bold font-monospace">
                                    <a class="text-primary mrp-mid-link btnViewDetail" data-mid="${esc(item.mid)}">${esc(item.mid)}</a>
                                </td>
                                <td class="text-start">
                                    <div class="fw-semibold text-truncate" style="max-width: 260px;" title="${esc(item.deskripsi || '-')}">${esc(item.deskripsi || '-')}</div>
                                </td>
                                <td><span class="badge bg-secondary-subtle text-body border">${esc(item.uom || 'PCS')}</span></td>
                                <td>${cellVal(qProd)}</td>
                                <td>${cellVal(qQc)}</td>
                                <td>${cellVal(qEpr)}</td>
                                <td>${cellVal(qEut)}</td>
                                <td>${cellVal(qWrh)}</td>
                                <td>${cellVal(qHrg)}</td>
                                <td class="fw-bold text-primary">${formatQty(qMonth)}</td>
                                <td class="fw-bold">${formatQty(q3Month)}</td>
                                <td>${usageBadge}</td>
                                <td class="text-start small text-muted">${hasNote ? esc(item.notes) : '<span class="opacity-50">-</span>'}</td>
                                <td>${actionBtns}</td>
                            </tr>
                        `;
                    } else {
                        const deptMeta = [{
                                key: 'PRD',
                                val: qProd,
                                cls: 'mrp-dept-prd'
                            },
                            {
                                key: 'QC',
                                val: qQc,
                                cls: 'mrp-dept-qc'
                            },
                            {
                                key: 'EPR',
                                val: qEpr,
                                cls: 'mrp-dept-epr'
                            },
                            {
                                key: 'EUT',
                                val: qEut,
                                cls: 'mrp-dept-eut'
                            },
                            {
                                key: 'WRH',
                                val: qWrh,
                                cls: 'mrp-dept-wrh'
                            },
                            {
                                key: 'HRG',
                                val: qHrg,
                                cls: 'mrp-dept-hrg'
                            },
                        ];
                        const deptPills = deptMeta
                            .filter(d => d.val > 0)
                            .map(d =>
                                `<span class="mrp-dept-pill ${d.cls}">${d.key}: <strong>${formatQty(d.val)}</strong></span>`
                            )
                            .join(' ');

                        rows += `
                            <tr>
                                <td class="text-center text-muted fw-semibold">${no}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <a class="fw-bold text-primary font-monospace fs-13 mrp-mid-link btnViewDetail" data-mid="${esc(item.mid)}">${esc(item.mid)}</a>
                                        <span class="badge bg-secondary-subtle text-body border fs-11">${esc(item.uom || 'PCS')}</span>
                                    </div>
                                    <div class="fw-semibold text-truncate" style="max-width: 340px;" title="${esc(item.deskripsi || '-')}">${esc(item.deskripsi || '-')}</div>
                                    ${hasNote ? `<div class="text-muted fs-11 mt-1 text-truncate" style="max-width: 340px;" title="${esc(item.notes)}"><i class="mdi mdi-note-text-outline me-1"></i>${esc(item.notes)}</div>` : ''}
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        ${deptPills || '<span class="text-muted fs-12">-</span>'}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="fw-bold text-primary fs-14">${formatQty(qMonth)} <span class="text-muted fs-11 fw-normal">/ bln</span></div>
                                    <div class="text-muted fs-11">${formatQty(q3Month)} / 3 bln</div>
                                </td>
                                <td>
                                    <div class="mb-1">${usageBadge}</div>
                                    <div class="mrp-progress">
                                        <div class="mrp-progress-bar ${barColor}" style="width: ${hasUsage ? pct : 0}%;"></div>
                                    </div>
                                </td>
                                <td class="text-center">${actionBtns}</td>
                            </tr>
                        `;
                    }
                });

                $('#tbodyMasterMrp').html(rows);
            }

            function loadMasterData(page = 1) {
                currentPage = page;
                const search = $('#filterSearch').val();
                const departemen = $('#filterDepartemen').val();
                const statusHealth = $('#filterHealth').val();
                const cols = viewMode === 'matrix' ? 15 : 6;

                renderTableHead();
                $('#tbodyMasterMrp').html(
                    `<tr><td colspan="${cols}" class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat data master MRP...</td></tr>`
                );

                $.ajax({
                    url: "{{ route('stock.mrp.master.data') }}",
                    type: 'GET',
                    data: {
                        page: page,
                        search: search,
                        departemen: departemen,
                        status_health: statusHealth
                    },
                    success: function(res) {
                        lastResponse = res;
                        renderSummaryKpis(res.summary || {});

                        if (!res.success || !res.data.data || res.data.data.length === 0) {
                            renderRows();
                            $('#paginationInfo').text('Menampilkan 0 data');
                            $('#paginationLinks').empty();
                            return;
                        }

                        renderRows();
                        renderPagination(res.data);
                    },
                    error: function() {
                        $('#tbodyMasterMrp').html(
                            `<tr><td colspan="${cols}" class="text-center py-5 text-danger">Gagal memuat data Master MRP.</td></tr>`
                        );
                    }
                });
            }

            function renderPagination(p) {
                $('#paginationInfo').text(
                    `Menampilkan ${p.from || 0} s/d ${p.to || 0} dari total ${p.total || 0} data`);
                let paginationHtml = '';

                if (p.prev_page_url) {
                    paginationHtml +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${p.current_page - 1}">&laquo;</a></li>`;
                } else {
                    paginationHtml += `<li class="page-item disabled"><span class="page-link">&laquo;</span></li>`;
                }

                for (let i = 1; i <= p.last_page; i++) {
                    if (i === p.current_page) {
                        paginationHtml += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                    } else if (i === 1 || i === p.last_page || Math.abs(i - p.current_page) <= 2) {
                        paginationHtml +=
                            `<li class="page-item"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                    } else if (Math.abs(i - p.current_page) === 3) {
                        paginationHtml += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                }

                if (p.next_page_url) {
                    paginationHtml +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${p.current_page + 1}">&raquo;</a></li>`;
                } else {
                    paginationHtml += `<li class="page-item disabled"><span class="page-link">&raquo;</span></li>`;
                }

                $('#paginationLinks').html(paginationHtml);
            }

            $(document).on('click', '#paginationLinks a', function(e) {
                e.preventDefault();
                const page = $(this).data('page');
                if (page) loadMasterData(page);
            });

            let lastMasterSearch = $('#filterSearch').val() || '';
            $('#filterSearch').on('input', function() {
                const currentVal = $(this).val() || '';
                if (currentVal === lastMasterSearch) return;
                lastMasterSearch = currentVal;
                clearTimeout(window.searchTimer);
                window.searchTimer = setTimeout(() => loadMasterData(1), 350);
            });

            $('#filterDepartemen, #filterHealth').on('change', function() {
                loadMasterData(1);
            });

            $('#btnResetFilter').on('click', function() {
                $('#filterSearch').val('');
                $('#filterDepartemen').val('');
                $('#filterHealth').val('');
                loadMasterData(1);
            });

            $(document).on('click', '.mrp-kpi-card.is-clickable', function() {
                const h = $(this).data('kpi-health');
                $('#filterHealth').val(h);
                loadMasterData(1);
            });

            $('#btnViewCompact').on('click', function() {
                viewMode = 'compact';
                localStorage.setItem(VIEW_STORAGE_KEY, viewMode);
                syncViewModeButtons();
                renderRows();
            });

            $('#btnViewMatrix').on('click', function() {
                viewMode = 'matrix';
                localStorage.setItem(VIEW_STORAGE_KEY, viewMode);
                syncViewModeButtons();
                renderRows();
            });

            // Modal Upload Master MRP
            $('#btnOpenUploadMasterModal').on('click', function() {
                $('#formUploadMaster')[0].reset();
                $('#modalUploadMaster').modal('show');
            });

            $('#formUploadMaster').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSubmitUploadMaster');
                const formData = new FormData(this);

                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Mengimpor...');

                $.ajax({
                    url: "{{ route('stock.mrp.master.upload') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-upload me-1"></i> Mulai Impor Data');
                        if (res.success) {
                            $('#modalUploadMaster').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Impor Berhasil!',
                                text: res.message,
                                confirmButtonColor: '#3085d6'
                            });
                            loadMasterData(1);
                        } else {
                            Swal.fire('Perhatian', res.message, 'warning');
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-upload me-1"></i> Mulai Impor Data');
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Terjadi kesalahan sistem saat upload.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            });

            // Modal Upload Reservasi 3 Bulan Quick
            $('#btnOpenUploadReservationModal').on('click', function() {
                $('#formUploadReservation')[0].reset();
                $('#modalUploadReservation').modal('show');
            });

            $('#formUploadReservation').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSubmitUploadReservation');
                const formData = new FormData(this);

                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Mengolah Reservasi...');

                $.ajax({
                    url: "{{ route('stock.mrp.reservation.upload') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-cloud-upload me-1"></i> Upload &amp; Hitung Usage'
                        );
                        if (res.success) {
                            $('#modalUploadReservation').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Reservasi 3 Bulan Berhasil Diperbarui!',
                                text: res.message,
                                confirmButtonColor: '#28a745'
                            });
                            loadMasterData(1);
                        } else {
                            Swal.fire('Perhatian', res.message, 'warning');
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-cloud-upload me-1"></i> Upload &amp; Hitung Usage'
                        );
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Gagal mengupload file reservasi.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            });

            // Modal Detail Kepemilikan Kuota MID
            $(document).on('click', '.btnViewDetail', function() {
                const mid = $(this).data('mid');
                currentActiveMid = mid;

                $('#detailMidTitle').text(mid);
                $('#detailDeskripsi').text('Memuat...');
                $('#detailUom').text('-');
                $('#detailTotalMonth').text('0');
                $('#detailUsage3m').text('-');
                $('#tbodyMidDepartments').html(
                    '<tr><td colspan="5" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Memuat rincian...</td></tr>'
                );

                $('#modalMidDetail').modal('show');

                $.ajax({
                    url: "{{ route('stock.mrp.master.detail') }}",
                    type: 'GET',
                    data: {
                        mid: mid
                    },
                    success: function(res) {
                        if (!res.success || !res.data || res.data.length === 0) {
                            $('#tbodyMidDepartments').html(
                                '<tr><td colspan="5" class="text-center py-3 text-muted">Data rincian tidak ditemukan.</td></tr>'
                            );
                            return;
                        }

                        const first = res.data[0];
                        $('#detailDeskripsi').text(first.deskripsi || '-');
                        $('#detailUom').text(first.uom || 'PCS');

                        let totalMonth = 0;
                        let rows = '';

                        res.data.forEach((row, idx) => {
                            const qty = parseFloat(row.qty_mrp || 0);
                            totalMonth += qty;

                            const isHealthy = row.status_health === 'healthy';
                            const badge = isHealthy ?
                                '<span class="badge bg-success-subtle text-success border border-success">Healthy</span>' :
                                '<span class="badge bg-danger-subtle text-danger border border-danger">Need Review</span>';

                            const updateAt = row.updated_at ? row.updated_at.substring(
                                0, 16).replace('T', ' ') : '-';
                            const deptUpper = (row.departemen || '-').toUpperCase();
                            const bagianText = row.bagian ?
                                ` <span class="text-muted fw-normal text-capitalize">(${row.bagian.replace(/_/g, ' ').toLowerCase().replace(/\b\w/g, l => l.toUpperCase())})</span>` :
                                '';

                            rows += `
                                <tr>
                                    <td>${idx + 1}</td>
                                    <td class="fw-bold text-start">${deptUpper}${bagianText}</td>
                                    <td class="fw-bold text-primary">${formatQty(qty)} <small class="text-muted">${esc(row.uom)}</small></td>
                                    <td>${badge}</td>
                                    <td class="text-muted small">${updateAt}</td>
                                </tr>
                            `;
                        });

                        $('#detailTotalMonth').text(formatQty(totalMonth) + ' ' + (first.uom ||
                            'PCS'));
                        $('#detailUsage3m').text(first.usage_3m !== null && first.usage_3m !==
                            undefined ?
                            formatQty(first.usage_3m) + ' ' + (first.uom || 'PCS') :
                            '#N/A');
                        $('#tbodyMidDepartments').html(rows);
                    },
                    error: function() {
                        $('#tbodyMidDepartments').html(
                            '<tr><td colspan="5" class="text-center py-3 text-danger">Gagal memuat rincian kepemilikan.</td></tr>'
                        );
                    }
                });
            });

            // Modal Audit Log
            $(document).on('click', '.btnViewLog', function() {
                loadAuditLogs($(this).data('mid'));
            });

            $('#btnDetailOpenLog').on('click', function() {
                if (currentActiveMid) {
                    $('#modalMidDetail').modal('hide');
                    loadAuditLogs(currentActiveMid);
                }
            });

            function loadAuditLogs(mid) {
                const itemInfo = lastResponse?.data?.data?.find(r => String(r.mid) === String(mid));
                const descText = itemInfo ?
                    `${itemInfo.deskripsi || '-'}${itemInfo.uom ? ' • UoM: ' + itemInfo.uom : ''}` :
                    'Detail material sparepart';

                $('#logMidTitle').text(mid);
                $('#logMidDesc').text(descText);
                $('#logCountBadge').text('Memuat...');
                $('#auditLogTimeline').html(`
                    <div class="text-center py-4 text-muted">
                        <span class="spinner-border spinner-border-sm me-2"></span>Memuat riwayat perubahan...
                    </div>
                `);
                $('#modalAuditLog').modal('show');

                $.ajax({
                    url: "{{ route('stock.mrp.master.logs') }}",
                    type: 'GET',
                    data: {
                        mid: mid,
                        per_page: 50
                    },
                    success: function(res) {
                        const logs = res?.data?.data || [];
                        if (!res.success || logs.length === 0) {
                            $('#logCountBadge').text('0 Riwayat');
                            $('#auditLogTimeline').html(`
                                <div class="text-center py-4 text-muted">
                                    <i class="mdi mdi-history fs-2 d-block mb-1 opacity-50"></i>
                                    <div class="fw-semibold">Belum ada riwayat perubahan</div>
                                    <div class="small">Belum ditemukan catatan audit MRP untuk MID ini.</div>
                                </div>
                            `);
                            return;
                        }

                        $('#logCountBadge').text(`${logs.length} Riwayat`);
                        let itemsHtml = '<div class="mrp-timeline">';

                        logs.forEach(log => {
                            const action = (log.tipe_aksi || 'UPDATE').toString().toUpperCase();
                            let actionBadgeClass = 'bg-primary-subtle text-primary';
                            let dotClass = 'dot-default';
                            let dotIcon = 'mdi-pencil-outline';

                            if (action === 'ADD') {
                                actionBadgeClass = 'bg-success-subtle text-success';
                                dotClass = 'dot-add';
                                dotIcon = 'mdi-plus';
                            } else if (action === 'REVISE') {
                                actionBadgeClass = 'bg-info-subtle text-info';
                                dotClass = 'dot-revise';
                                dotIcon = 'mdi-swap-horizontal';
                            } else if (action === 'DELETE') {
                                actionBadgeClass = 'bg-danger-subtle text-danger';
                                dotClass = 'dot-delete';
                                dotIcon = 'mdi-trash-can-outline';
                            }

                            const diff = parseFloat(log.qty_after) - parseFloat(log.qty_before);
                            let diffHtml =
                                '<span class="badge bg-secondary-subtle text-muted">0</span>';
                            if (diff > 0) {
                                diffHtml =
                                    `<span class="badge bg-success-subtle text-success fw-semibold">+${formatQty(diff)}</span>`;
                            } else if (diff < 0) {
                                diffHtml =
                                    `<span class="badge bg-danger-subtle text-danger fw-semibold">${formatQty(diff)}</span>`;
                            }

                            const time = log.created_at ? log.created_at.substring(0, 16)
                                .replace('T', ' ') : '-';
                            const doc = log.request ? log.request.no_doc : '-';

                            let pengajuLabel = '-';
                            if (log.request && log.request.user) {
                                const pengajuName = log.request.user.nama_lengkap || log.request
                                    .user.username;
                                const deptName = log.request.departemen ? log.request.departemen
                                    .toUpperCase() : '';
                                const bagianName = log.request.bagian ?
                                    ` (${log.request.bagian.replace(/_/g, ' ').toLowerCase().replace(/\b\w/g, l => l.toUpperCase())})` :
                                    '';
                                pengajuLabel =
                                    `${esc(pengajuName)}${deptName ? ` <span class="text-muted">• ${esc(deptName)}${esc(bagianName)}</span>` : ''}`;
                            } else if (log.request && log.request.departemen) {
                                pengajuLabel = esc(log.request.departemen.toUpperCase());
                            }

                            const adminName = log.user ? (log.user.nama_lengkap || log.user
                                .username) : '-';
                            const ket = log.keterangan ? esc(log.keterangan) :
                                '<span class="text-muted fst-italic">Tidak ada keterangan tambahan</span>';

                            itemsHtml += `
                                <div class="mrp-tl-item">
                                    <div class="mrp-tl-dot ${dotClass}">
                                        <i class="mdi ${dotIcon}"></i>
                                    </div>
                                    <div class="mrp-tl-card">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                            <div class="d-flex align-items-center flex-wrap gap-2">
                                                <span class="badge ${actionBadgeClass} text-uppercase fw-bold px-2 py-1">${esc(action)}</span>
                                                <span class="badge bg-secondary-subtle text-body font-monospace border px-2 py-1">
                                                    <i class="mdi mdi-file-document-outline me-1 text-muted"></i>${esc(doc)}
                                                </span>
                                            </div>
                                            <span class="text-muted small font-monospace">
                                                <i class="mdi mdi-clock-outline me-1"></i>${time}
                                            </span>
                                        </div>

                                        <div class="mrp-qty-flow mb-2">
                                            <div class="small text-muted">Kuota:</div>
                                            <span class="fw-semibold font-monospace">${formatQty(log.qty_before)}</span>
                                            <i class="mdi mdi-arrow-right text-muted"></i>
                                            <span class="fw-bold text-primary font-monospace fs-6">${formatQty(log.qty_after)}</span>
                                            <div class="ms-auto">${diffHtml}</div>
                                        </div>

                                        <div class="small text-body mb-2">
                                            <i class="mdi mdi-text-box-outline text-muted me-1"></i>${ket}
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top fs-12">
                                            <div>
                                                <span class="text-muted"><i class="mdi mdi-account-outline me-1"></i>Pengaju:</span>
                                                <span class="fw-semibold">${pengajuLabel}</span>
                                            </div>
                                            <div>
                                                <span class="text-muted"><i class="mdi mdi-shield-account-outline me-1"></i>Admin WSP:</span>
                                                <span class="badge bg-secondary-subtle text-body border">${esc(adminName)}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });

                        itemsHtml += '</div>';
                        $('#auditLogTimeline').html(itemsHtml);
                    },
                    error: function() {
                        $('#logCountBadge').text('Error');
                        $('#auditLogTimeline').html(`
                            <div class="text-center py-4 text-danger">
                                <i class="mdi mdi-alert-circle-outline fs-2 d-block mb-1"></i>
                                Gagal memuat log audit. Silakan coba lagi.
                            </div>
                        `);
                    }
                });
            }

            syncViewModeButtons();
            loadMasterData(1);
        });
    </script>
@endsection
