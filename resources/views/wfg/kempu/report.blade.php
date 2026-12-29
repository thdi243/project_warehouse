@extends('layouts.app')

@section('title', '| Report Scan Kempu WFG')

@section('styles')
    <style>
        .progress-reused {
            height: 7px;
            border-radius: 4px;
            background-color: #e2e8f0;
            overflow: hidden;
        }

        .nav-custom-pills .nav-link {
            color: #475569;
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease-in-out;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .nav-custom-pills .nav-link:hover {
            background-color: #e2e8f0;
            color: #0f172a;
        }

        .nav-custom-pills .nav-link.active {
            background-color: #0d9488 !important;
            color: #ffffff !important;
            border-color: #0d9488 !important;
            box-shadow: 0 4px 6px -1px rgba(13, 148, 136, 0.25);
        }

        .nav-custom-pills .nav-link .badge-counter {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 9999px;
            background-color: #ccfbf1;
            color: #0f766e;
            font-weight: 700;
        }

        .nav-custom-pills .nav-link.active .badge-counter {
            background-color: rgba(255, 255, 255, 0.25) !important;
            color: #ffffff !important;
        }

        .date-chip {
            cursor: pointer;
            font-size: 11px;
            font-weight: 500;
            padding: 4px 12px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            transition: all 0.15s ease-in-out;
            user-select: none;
        }

        .date-chip.active {
            background-color: #0d9488 !important;
            color: #ffffff !important;
            border-color: #0d9488 !important;
            font-weight: 600;
        }

        .sortable-th {
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
        }

        .sortable-th:hover {
            color: #0d9488 !important;
            background-color: rgba(13, 148, 136, 0.05);
        }

        .sortable-th i.sort-icon {
            font-size: 13px;
            vertical-align: middle;
            margin-left: 4px;
            opacity: 0.35;
        }

        .sortable-th.active-sort {
            color: #0d9488 !important;
            font-weight: 700;
        }

        .sortable-th.active-sort i.sort-icon {
            opacity: 1;
            color: #0d9488;
        }

        .location-badge-WFG {
            background-color: #ccfbf1;
            color: #115e59;
        }

        .location-badge-PRODUKSI {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .location-badge-WAREHOUSE_PAS {
            background-color: #f3e8ff;
            color: #6b21a8;
        }

        .location-badge-IN_TRANSIT {
            background-color: #e0f2fe;
            color: #0369a1;
        }

        .location-badge-WPM {
            background-color: #e0e7ff;
            color: #3730a3;
        }

        .timeline-container {
            position: relative;
            padding-left: 28px;
        }

        .timeline-container::before {
            content: '';
            position: absolute;
            top: 5px;
            bottom: 5px;
            left: 10px;
            width: 2px;
            background: #cbd5e1;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 16px;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
        }

        .timeline-dot {
            position: absolute;
            left: -24px;
            top: 4px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #0d9488;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 2px #99f6e4;
        }

        .timeline-dot.transfer-out {
            background: #7c3aed;
            box-shadow: 0 0 0 2px #ddd6fe;
        }

        .timeline-dot.danger {
            background: #ef4444;
            box-shadow: 0 0 0 2px #fca5a5;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="mb-sm-0 fw-bold">Report Traceability Kempu WFG</h4>
                            <span class="text-muted fs-12">Monitoring alur Transfer In, Transfer Out &amp; Retur kempu WFG
                                (ringan tanpa foto, summary dinamis mengikuti filter)</span>
                        </div>
                        <div class="page-title-right d-flex align-items-center gap-2 mt-2 mt-sm-0">
                            <a href="{{ route('wfg.kempu.index') }}" class="btn btn-outline-teal btn-sm">
                                <i class="ri-qr-scan-2-line me-1"></i> Buka Scanner WFG
                            </a>
                            <button type="button" class="btn btn-success btn-sm" id="btnExportCsv">
                                <i class="ri-file-excel-2-line me-1"></i> Export CSV / Excel
                            </button>
                            <button type="button" class="btn btn-light btn-sm" onclick="window.print()">
                                <i class="ri-printer-line me-1"></i> Cetak
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dynamic KPI Summary Cards (Mengikuti Filter Aktif) -->
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge bg-info-subtle text-info fs-11">
                    <i class="ri-filter-3-line me-1"></i>Summary Dinamis (Mengikuti Filter Aktif): <strong
                        id="summaryFilterTag">Semua Riwayat</strong>
                </span>
                <span class="text-muted fs-11">Stok WFG saat ini: <strong>{{ $totalCurrentWfg }}</strong> Unit</span>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-3">
                <div class="col">
                    <div class="card card-animate border-start border-3 h-100 shadow-sm"
                        style="border-color: #0d9488 !important;">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-uppercase fw-semibold text-muted mb-1 fs-11" id="kpiLabel1">Total Scan
                                        (Filter)</p>
                                    <h4 class="fs-22 fw-bold mb-0" style="color: #0d9488;" id="kpiVal1">0</h4>
                                    <span class="text-muted fs-11" id="kpiSub1">0 Kempu Unik</span>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title rounded fs-3" style="background: #ccfbf1; color: #0f766e;">
                                        <i class="ri-database-2-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card card-animate border-start border-success border-3 h-100 shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-uppercase fw-semibold text-muted mb-1 fs-11" id="kpiLabel2">Transfer In
                                        (Produksi)</p>
                                    <h4 class="fs-22 fw-bold mb-0 text-success" id="kpiVal2">0</h4>
                                    <span class="text-muted fs-11" id="kpiSub2">Hasil filter aktif</span>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title rounded fs-3" style="background: #dcfce7; color: #16a34a;">
                                        <i class="ri-inbox-archive-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card card-animate border-start border-primary border-3 h-100 shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-uppercase fw-semibold text-muted mb-1 fs-11" id="kpiLabel3">Transfer Out
                                        (Ke PAS)</p>
                                    <h4 class="fs-22 fw-bold mb-0 text-primary" id="kpiVal3">0</h4>
                                    <span class="text-muted fs-11" id="kpiSub3">Retur PAS: 0</span>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title rounded fs-3" style="background: #dbeafe; color: #1d4ed8;">
                                        <i class="ri-truck-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card card-animate border-start border-warning border-3 h-100 shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-uppercase fw-semibold text-muted mb-1 fs-11" id="kpiLabel4">Reused
                                        Warning (&ge;18x)</p>
                                    <h4 class="fs-22 fw-bold mb-0 text-warning" id="kpiVal4">0</h4>
                                    <span class="text-muted fs-11" id="kpiSub4">Mendekati batas 21x</span>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title rounded fs-3" style="background: #fef3c7; color: #b45309;">
                                        <i class="ri-alarm-warning-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card card-animate border-start border-info border-3 h-100 shadow-sm"
                        style="cursor: pointer;" id="cardPoSummaryTrigger"
                        title="Klik untuk melihat rincian count kempu per PO">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-uppercase fw-semibold text-muted mb-1 fs-11">Summary PO (Filter)</p>
                                    <h4 class="fs-22 fw-bold mb-0 text-info" id="kpiValPo">0</h4>
                                    <span class="text-muted fs-11" id="kpiSubPo">0 Kempu Unik</span>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title rounded fs-3" style="background: #e0f2fe; color: #0284c7;">
                                        <i class="ri-shopping-bag-3-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs & Filter Bar -->
            <div class="card shadow-sm border-0">
                <div class="card-header border-bottom py-3 px-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <ul class="nav nav-pills nav-custom-pills" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="tabHistoryLink" data-bs-toggle="pill" href="#tabHistory"
                                    role="tab">
                                    <i class="ri-history-line fs-15"></i>
                                    <span>Log Riwayat Scan WFG</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tabCurrentLink" data-bs-toggle="pill" href="#tabCurrent"
                                    role="tab">
                                    <i class="mdi mdi-warehouse fs-15"></i>
                                    <span>Stok Kempu di WFG Saat Ini</span>
                                    <span class="badge-counter">{{ $totalCurrentWfg }}</span>
                                </a>
                            </li>
                        </ul>
                        <div class="d-none d-md-flex align-items-center gap-2 text-muted fs-12">
                            <i class="ri-information-line" style="color: #0d9488;"></i>
                            <span>Klik ID Kempu atau Detail untuk melihat riwayat alur</span>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <!-- Filter Bar (Style Traceability) -->
                    <div class="bg-light-subtle border rounded-3 p-3 mb-3">
                        <div class="d-flex flex-wrap align-items-end gap-2">
                            <div style="min-width: 240px; flex: 1 1 240px;">
                                <label class="form-label fs-11 fw-bold text-uppercase text-muted mb-1">Pencarian (ID / RFID
                                    / No. PO / Catatan)</label>
                                <div class="position-relative">
                                    <input type="text" id="filterSearch" class="form-control form-control-sm ps-4"
                                        placeholder="Cari ID Kempu, RFID, No. PO, Petugas...">
                                    <i
                                        class="ri-search-line position-absolute top-50 start-0 translate-middle-y ms-2 text-muted fs-14"></i>
                                </div>
                            </div>

                            <div id="wrapperFilterAction" style="min-width: 200px;">
                                <label class="form-label fs-11 fw-bold text-uppercase text-muted mb-1">Tipe Aksi /
                                    Flow</label>
                                <select id="filterAction" class="form-select form-select-sm">
                                    <option value="all">Semua Aksi WFG</option>
                                    @foreach ($cards as $c)
                                        <option value="{{ $c['title'] }}">{{ $c['title'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div id="wrapperFilterReused" class="d-none" style="min-width: 190px;">
                                <label class="form-label fs-11 fw-bold text-uppercase text-muted mb-1">Siklus
                                    Reused</label>
                                <select id="filterReusedStatus" class="form-select form-select-sm">
                                    <option value="">Semua Siklus Reused</option>
                                    <option value="normal">Normal (&lt; 18x)</option>
                                    <option value="warning">Mendekati Batas (18 - 20x)</option>
                                    <option value="max">Maksimal (&ge; 21x)</option>
                                </select>
                            </div>

                            <div id="wrapperFilterDate" style="min-width: 260px;">
                                <label class="form-label fs-11 fw-bold text-uppercase text-muted mb-1">Rentang
                                    Tanggal</label>
                                <div class="input-group input-group-sm">
                                    <input type="date" id="filterStartDate" class="form-control">
                                    <span class="input-group-text px-2 text-muted">s/d</span>
                                    <input type="date" id="filterEndDate" class="form-control">
                                </div>
                            </div>

                            <div style="min-width: 115px;">
                                <label class="form-label fs-11 fw-bold text-uppercase text-muted mb-1">Per Halaman</label>
                                <select id="filterPerPage" class="form-select form-select-sm">
                                    <option value="10">10 baris</option>
                                    <option value="20" selected>20 baris</option>
                                    <option value="50">50 baris</option>
                                    <option value="100">100 baris</option>
                                </select>
                            </div>

                            <div>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="btnResetFilter">
                                    <i class="ri-refresh-line me-1"></i>Reset
                                </button>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2 pt-2 border-top" id="wrapperQuickDate">
                            <span class="fs-11 text-muted fw-semibold me-1"><i
                                    class="ri-calendar-event-line me-1"></i>Preset:</span>
                            <span class="date-chip" data-preset="today">Hari Ini</span>
                            <span class="date-chip" data-preset="yesterday">Kemarin</span>
                            <span class="date-chip" data-preset="last7">7 Hari Terakhir</span>
                            <span class="date-chip" data-preset="month">Bulan Ini</span>
                            <span class="date-chip active" data-preset="all">Semua Riwayat</span>
                        </div>
                    </div>

                    <div class="tab-content">
                        <!-- TAB 1: LOG RIWAYAT SCAN WFG (Traceability Style) -->
                        <div class="tab-pane fade show active" id="tabHistory" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle table-nowrap mb-0" id="tableHistory">
                                    <thead class="table-light text-muted fs-12">
                                        <tr>
                                            <th style="width: 48px;">No</th>
                                            <th class="sortable-th" data-table="history" data-sort="created_at">
                                                Waktu Scan <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="history" data-sort="id_kempu">
                                                ID / Barcode Kempu <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="history" data-sort="no_po">
                                                No. PO / SPB <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="history" data-sort="action">
                                                Aksi / Status Flow <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th>Rute Lokasi</th>
                                            <th class="sortable-th" data-table="history" data-sort="reused_count"
                                                style="min-width: 145px;">
                                                Siklus Reused (Max 21x) <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="history" data-sort="condition">
                                                Kondisi &amp; Fisik <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th>Petugas &amp; Catatan</th>
                                            <th class="text-center" style="width: 100px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyHistory">
                                        <tr>
                                            <td colspan="10" class="text-center py-4 text-muted">
                                                <div class="spinner-border spinner-border-sm text-teal me-2"
                                                    role="status"></div>Memuat data...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div
                                class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                                <div class="text-muted fs-12" id="infoPaginationHistory">-</div>
                                <ul class="pagination pagination-sm mb-0" id="pagesHistory"></ul>
                            </div>
                        </div>

                        <!-- TAB 2: STOK KEMPU DI WFG SAAT INI (Traceability Style) -->
                        <div class="tab-pane fade" id="tabCurrent" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle table-nowrap mb-0" id="tableCurrent">
                                    <thead class="table-light text-muted fs-12">
                                        <tr>
                                            <th style="width: 48px;">No</th>
                                            <th class="sortable-th" data-table="current" data-sort="id_kempu">
                                                ID / Barcode Kempu <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="current" data-sort="no_po">
                                                No. PO / SPB <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="current" data-sort="current_location">
                                                Lokasi Sekarang <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="current" data-sort="current_status">
                                                Status Saat Ini <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="current" data-sort="reused_count"
                                                style="min-width: 150px;">
                                                Siklus Reused (Max 21x) <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="current" data-sort="condition">
                                                Kondisi &amp; Fisik <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="sortable-th" data-table="current" data-sort="last_scanned_at">
                                                Terakhir Diproses <i class="ri-arrow-up-down-line sort-icon"></i>
                                            </th>
                                            <th class="text-center" style="width: 100px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyCurrent">
                                        <tr>
                                            <td colspan="9" class="text-center py-4 text-muted">
                                                <div class="spinner-border spinner-border-sm text-teal me-2"
                                                    role="status"></div>Memuat stok kempu WFG...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div
                                class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                                <div class="text-muted fs-12" id="infoPaginationCurrent">-</div>
                                <ul class="pagination pagination-sm mb-0" id="pagesCurrent"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Modal Rincian Summary PO -->
    <div class="modal fade" id="modalPoSummary" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-info text-white py-2 px-3">
                    <h6 class="modal-title fw-bold text-white mb-0">
                        <i class="ri-shopping-bag-3-line me-1"></i>Rincian Summary PO (Count Kempu Unik)
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light fs-11 text-uppercase text-muted">
                            <tr>
                                <th class="ps-3" style="width: 45px;">No</th>
                                <th>No. PO / SPB</th>
                                <th class="text-end pe-3" style="width: 150px;">Count Kempu Unik</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyPoSummary"></tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="ps-3 fs-12">Grand Total</td>
                                <td class="text-end pe-3 fs-12 text-primary" id="poSummaryGrandTotal">0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="modal-footer py-2">
                    <span class="text-muted fs-11 me-auto">Klik baris PO untuk filter tabel</span>
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    @include('kempu.partials.traceability_detail_modal')
@endsection

@section('scripts')
    <script>
        const CAN_EDIT_KEMPU_DATA = @can('permission', 'kempu-edit-data') true @else false @endcan;
        $(document).ready(function() {
            let activeTab = 'history';
            let historyPage = 1;
            let currentPage = 1;
            let searchTimeout = null;
            let historySortBy = 'created_at';
            let historySortOrder = 'desc';
            let currentSortBy = 'last_scanned_at';
            let currentSortOrder = 'desc';

            function getPerPage() {
                return parseInt($('#filterPerPage').val(), 10) || 20;
            }

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function formatDateTime(dStr) {
                if (!dStr) return '-';
                const d = new Date(dStr);
                if (isNaN(d.getTime())) return dStr;
                const day = String(d.getDate()).padStart(2, '0');
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const year = d.getFullYear();
                const hours = String(d.getHours()).padStart(2, '0');
                const mins = String(d.getMinutes()).padStart(2, '0');
                return `${day}/${month}/${year} ${hours}:${mins}`;
            }

            function renderReusedBar(reusedVal) {
                const val = Number(reusedVal || 0);
                const pct = Math.min(100, Math.round((val / 21) * 100));
                let barCls = 'bg-success';
                let textCls = 'text-dark';
                if (val >= 21) {
                    barCls = 'bg-danger';
                    textCls = 'text-danger';
                } else if (val >= 18) {
                    barCls = 'bg-warning';
                    textCls = 'text-warning';
                }
                return `
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="fs-11 fw-bold ${textCls}">${val} / 21x</span>
                        <span class="fs-10 text-muted">${pct}%</span>
                    </div>
                    <div class="progress-reused">
                        <div class="progress-bar ${barCls}" role="progressbar" style="width: ${pct}%"></div>
                    </div>
                `;
            }

            function renderPhysicalBadges(cond, hasBc, hasRf, hasNti) {
                const condCls = (cond === 'NOT_OK') ? 'bg-danger' : 'bg-success-subtle text-success';
                let badges = `<span class="badge ${condCls} fs-11">${esc(cond || 'OK')}</span>`;
                if (hasBc) badges += `<span class="badge bg-light text-muted border fs-10">BC</span>`;
                if (hasRf) badges += `<span class="badge bg-light text-muted border fs-10">RF</span>`;
                if (hasNti) badges += `<span class="badge bg-light text-muted border fs-10">NTI</span>`;
                return `<div class="d-flex flex-wrap align-items-center gap-1">${badges}</div>`;
            }

            function updateDynamicSummary(mode, summary) {
                const s = summary || {};
                const start = $('#filterStartDate').val();
                const end = $('#filterEndDate').val();
                const search = ($('#filterSearch').val() || '').trim();
                const act = $('#filterAction').val();

                const tags = [];
                if (mode === 'history') {
                    if (start && end) tags.push(`${start} s/d ${end}`);
                    else if (start) tags.push(`Dari ${start}`);
                    else if (end) tags.push(`s/d ${end}`);
                    else tags.push('Semua Tanggal');
                    if (act && act !== 'all') tags.push(act);
                } else {
                    const rs = $('#filterReusedStatus').val();
                    tags.push('Stok Saat Ini');
                    if (rs) tags.push(`Reused: ${rs}`);
                }
                if (search) tags.push(`Cari: "${search}"`);
                $('#summaryFilterTag').text(tags.join(' • '));

                if (mode === 'history') {
                    $('#kpiLabel1').text('Total Scan (Filter)');
                    $('#kpiVal1').text((s.total_filtered ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub1').text(`${(s.unique_kempu ?? 0).toLocaleString('id-ID')} Kempu Unik`);

                    $('#kpiLabel2').text('Transfer In (Produksi)');
                    $('#kpiVal2').text((s.transfer_in ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub2').text('Scan masuk ke WFG (terfilter)');

                    $('#kpiLabel3').text('Transfer Out (Ke PAS)');
                    $('#kpiVal3').text((s.transfer_out ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub3').text(`Retur dari PAS: ${(s.retur_pas ?? 0).toLocaleString('id-ID')}`);

                    $('#kpiLabel4').text('Reused Warning (>=18x)');
                    $('#kpiVal4').text((s.reused_warning ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub4').text('Pada hasil filter aktif');
                } else {
                    $('#kpiLabel1').text('Stok WFG (Filter)');
                    $('#kpiVal1').text((s.total_filtered ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub1').text(`Memiliki No. PO: ${(s.has_po_count ?? 0).toLocaleString('id-ID')}`);

                    $('#kpiLabel2').text('Siklus Normal (<18x)');
                    $('#kpiVal2').text((s.normal_count ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub2').text('Kondisi siklus aman');

                    $('#kpiLabel3').text('Mendekati Batas (18-20x)');
                    $('#kpiVal3').text((s.warning_count ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub3').text('Perlu perhatian sebelum 21x');

                    $('#kpiLabel4').text('Maksimal (>=21x)');
                    $('#kpiVal4').text((s.max_count ?? 0).toLocaleString('id-ID'));
                    $('#kpiSub4').text('Batas siklus reused tercapai');
                }

                renderPoSummary(s.po_summary || {
                    rows: [],
                    total_po: 0,
                    grand_total: 0
                });
            }

            function renderPoSummary(poSum) {
                const rows = poSum.rows || [];
                const totalPo = poSum.total_po ?? 0;
                const grandTotal = poSum.grand_total ?? 0;
                $('#kpiValPo').text(`${Number(totalPo).toLocaleString('id-ID')} PO`);
                $('#kpiSubPo').text(`${Number(grandTotal).toLocaleString('id-ID')} Kempu Unik (klik rincian)`);
                $('#poSummaryGrandTotal').text(Number(grandTotal).toLocaleString('id-ID'));

                const tbody = $('#tbodyPoSummary');
                if (!rows.length) {
                    tbody.html(
                        '<tr><td colspan="3" class="text-center py-3 text-muted fs-12">Tidak ada data PO pada filter aktif.</td></tr>'
                    );
                    return;
                }

                let html = '';
                rows.forEach((r, idx) => {
                    const poText = r.po_number || 'Tanpa PO';
                    const isEmptyPo = (poText === 'Tanpa PO');
                    html += `
                        <tr class="${isEmptyPo ? '' : 'po-summary-row'}" data-po="${esc(poText)}" style="${isEmptyPo ? '' : 'cursor:pointer;'}">
                            <td class="ps-3 text-muted fs-12">${idx + 1}</td>
                            <td class="fs-12 fw-semibold ${isEmptyPo ? 'text-muted fst-italic' : 'font-monospace text-primary'}">${esc(poText)}</td>
                            <td class="text-end pe-3 fw-bold fs-12">${Number(r.kempu_count || 0).toLocaleString('id-ID')}</td>
                        </tr>
                    `;
                });
                tbody.html(html);
            }

            $('#cardPoSummaryTrigger').on('click', function() {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPoSummary')).show();
            });

            $(document).on('click', '.po-summary-row', function() {
                const po = $(this).data('po');
                if (!po || po === 'Tanpa PO') return;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPoSummary')).hide();
                $('#filterSearch').val(po);
                if (activeTab === 'history') loadHistory(1);
                else loadCurrent(1);
            });

            function updateSortIcons(tableType, sortBy, sortOrder) {
                $(`.sortable-th[data-table="${tableType}"]`).each(function() {
                    const col = $(this).data('sort');
                    const icon = $(this).find('i.sort-icon');
                    if (col === sortBy) {
                        $(this).addClass('active-sort');
                        icon.removeClass('ri-arrow-up-down-line ri-arrow-up-s-fill ri-arrow-down-s-fill ri-sort-asc ri-sort-desc')
                            .addClass(sortOrder === 'asc' ? 'ri-arrow-up-s-fill' : 'ri-arrow-down-s-fill');
                    } else {
                        $(this).removeClass('active-sort');
                        icon.removeClass('ri-arrow-up-s-fill ri-arrow-down-s-fill ri-sort-asc ri-sort-desc')
                            .addClass('ri-arrow-up-down-line');
                    }
                });
            }

            $(document).on('click', '.sortable-th', function() {
                const tableType = $(this).data('table');
                const field = $(this).data('sort');
                const descDefaultCols = ['created_at', 'reused_count', 'last_scanned_at'];

                if (tableType === 'history') {
                    if (historySortBy === field) {
                        historySortOrder = (historySortOrder === 'asc') ? 'desc' : 'asc';
                    } else {
                        historySortBy = field;
                        historySortOrder = descDefaultCols.includes(field) ? 'desc' : 'asc';
                    }
                    updateSortIcons('history', historySortBy, historySortOrder);
                    loadHistory(1);
                } else {
                    if (currentSortBy === field) {
                        currentSortOrder = (currentSortOrder === 'asc') ? 'desc' : 'asc';
                    } else {
                        currentSortBy = field;
                        currentSortOrder = descDefaultCols.includes(field) ? 'desc' : 'asc';
                    }
                    updateSortIcons('current', currentSortBy, currentSortOrder);
                    loadCurrent(1);
                }
            });

            $('a[data-bs-toggle="pill"]').on('shown.bs.tab', function(e) {
                const target = $(e.target).attr('href');
                if (target === '#tabHistory') {
                    activeTab = 'history';
                    $('#wrapperFilterAction, #wrapperFilterDate, #wrapperQuickDate').removeClass('d-none');
                    $('#wrapperFilterReused').addClass('d-none');
                    loadHistory(historyPage);
                } else {
                    activeTab = 'current';
                    $('#wrapperFilterAction, #wrapperFilterDate, #wrapperQuickDate').addClass('d-none');
                    $('#wrapperFilterReused').removeClass('d-none');
                    loadCurrent(currentPage);
                }
            });

            $('.date-chip').on('click', function() {
                $('.date-chip').removeClass('active');
                $(this).addClass('active');
                const preset = $(this).data('preset');
                const now = new Date();
                const todayStr = now.toISOString().split('T')[0];

                if (preset === 'today') {
                    $('#filterStartDate').val(todayStr);
                    $('#filterEndDate').val(todayStr);
                } else if (preset === 'yesterday') {
                    const y = new Date(now);
                    y.setDate(y.getDate() - 1);
                    const yStr = y.toISOString().split('T')[0];
                    $('#filterStartDate').val(yStr);
                    $('#filterEndDate').val(yStr);
                } else if (preset === 'last7') {
                    const p7 = new Date(now);
                    p7.setDate(p7.getDate() - 6);
                    $('#filterStartDate').val(p7.toISOString().split('T')[0]);
                    $('#filterEndDate').val(todayStr);
                } else if (preset === 'month') {
                    const first = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[
                        0];
                    $('#filterStartDate').val(first);
                    $('#filterEndDate').val(todayStr);
                } else {
                    $('#filterStartDate').val('');
                    $('#filterEndDate').val('');
                }
                if (activeTab === 'history') loadHistory(1);
            });

            $('#filterSearch').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    if (activeTab === 'history') loadHistory(1);
                    else loadCurrent(1);
                }, 400);
            });

            $('#filterAction, #filterStartDate, #filterEndDate').on('change', function() {
                if (activeTab === 'history') loadHistory(1);
            });

            $('#filterReusedStatus').on('change', function() {
                if (activeTab === 'current') loadCurrent(1);
            });

            $('#filterPerPage').on('change', function() {
                if (activeTab === 'history') loadHistory(1);
                else loadCurrent(1);
            });

            $('#btnResetFilter').on('click', function() {
                $('#filterSearch').val('');
                $('#filterAction').val('all');
                $('#filterStartDate').val('');
                $('#filterEndDate').val('');
                $('#filterReusedStatus').val('');
                $('.date-chip').removeClass('active');
                $('.date-chip[data-preset="all"]').addClass('active');
                historySortBy = 'created_at';
                historySortOrder = 'desc';
                currentSortBy = 'last_scanned_at';
                currentSortOrder = 'desc';
                updateSortIcons('history', historySortBy, historySortOrder);
                updateSortIcons('current', currentSortBy, currentSortOrder);
                if (activeTab === 'history') loadHistory(1);
                else loadCurrent(1);
            });

            $('#btnExportCsv').on('click', function() {
                const params = new URLSearchParams({
                    start_date: $('#filterStartDate').val() || '',
                    end_date: $('#filterEndDate').val() || '',
                    action: $('#filterAction').val() || 'all',
                    search: $('#filterSearch').val() || '',
                    sort_by: historySortBy,
                    sort_order: historySortOrder
                });
                window.location.href = "{{ route('wfg.kempu.report_export') }}?" + params.toString();
            });

            window.reloadKempuReportTable = function() {
                if (activeTab === 'history') loadHistory(historyPage);
                else loadCurrent(currentPage);
            };

            function loadHistory(page = 1) {
                historyPage = page;
                const tbody = $('#tbodyHistory');
                if (tbody.find('tr').length === 0) {
                    tbody.html(
                        '<tr><td colspan="10" class="text-center py-4"><div class="spinner-border spinner-border-sm text-teal"></div> <span class="ms-2 text-muted">Memuat data...</span></td></tr>'
                    );
                } else {
                    tbody.css('opacity', '0.55');
                }

                $.get("{{ route('wfg.kempu.report_data') }}", {
                    view_mode: 'history',
                    page: page,
                    per_page: getPerPage(),
                    start_date: $('#filterStartDate').val(),
                    end_date: $('#filterEndDate').val(),
                    action: $('#filterAction').val(),
                    search: $('#filterSearch').val(),
                    sort_by: historySortBy,
                    sort_order: historySortOrder
                }).done(function(res) {
                    updateDynamicSummary('history', res.summary);
                    if (!res.status || !res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada data scan sesuai filter.</td></tr>'
                        );
                        $('#infoPaginationHistory').text('Menampilkan 0 data');
                        $('#pagesHistory').empty();
                        return;
                    }

                    let html = '';
                    const startIdx = ((res.pagination.current_page - 1) * res.pagination.per_page) + 1;
                    res.data.forEach((row, idx) => {
                        const meta = row.metadata || {};
                        const isIn = (row.action || '').toLowerCase().includes('in');
                        const badgeStyle = isIn ? 'background:#dcfce7; color:#15803d;' :
                            'background:#ede9fe; color:#6d28d9;';
                        const fmtTag = row.is_old_kempu ?
                            '<span class="badge bg-warning-subtle text-warning fs-10 ms-1">LAMA</span>' :
                            '<span class="badge bg-info-subtle text-info fs-10 ms-1">BARU</span>';
                        const opName = row.created_by ? (row.created_by.nama_lengkap || row
                            .created_by.username) : '-';

                        html += `
                            <tr>
                                <td class="text-muted fs-12">${startIdx + idx}</td>
                                <td class="fs-12 fw-semibold">${formatDateTime(row.created_at)}</td>
                                <td>
                                    <a href="javascript:void(0);" class="fw-bold font-monospace btn-view-history" data-id="${esc(row.id_kempu)}" style="color:#0d9488;">
                                        ${esc(row.id_kempu)}
                                    </a>${fmtTag}
                                    <div class="fs-11 text-muted font-monospace">RFID: ${esc(row.master_kempu?.rfid || '-')}</div>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary font-monospace fs-11">${esc(row.resolved_po || '-')}</span></td>
                                <td><span class="badge px-2 py-1 fs-11" style="${badgeStyle}">${esc(normalizeKempuStatus(row.action || '-'))}</span></td>
                                <td>
                                    <div class="d-flex align-items-center gap-1 fs-11">
                                        <span class="badge bg-light text-dark border">${esc(row.from_location || '-')}</span>
                                        <i class="ri-arrow-right-line text-muted"></i>
                                        <span class="badge bg-light text-dark border">${esc(row.to_location || '-')}</span>
                                    </div>
                                </td>
                                <td style="min-width: 145px;">${renderReusedBar(row.reused_count)}</td>
                                <td>${renderPhysicalBadges(row.condition, meta.has_barcode, meta.has_rfid, meta.has_nti)}</td>
                                <td>
                                    <div class="fs-12 fw-semibold text-dark">${esc(opName)}</div>
                                    <div class="fs-11 text-muted text-truncate" style="max-width: 170px;" title="${esc(row.notes || '-')}">${esc(row.notes || '-')}</div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-teal btn-view-history" data-id="${esc(row.id_kempu)}">
                                        <i class="ri-history-line me-1"></i>Detail
                                    </button>
                                    ${CAN_EDIT_KEMPU_DATA ? `<button type="button" class="btn btn-sm btn-warning ms-1" onclick="openKempuEditScanModal(${row.id}, window.reloadKempuReportTable)" title="Edit Transaksi Scan"><i class="ri-edit-line"></i> Edit</button>` : ''}
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                    renderPagination(res.pagination, 'History');
                }).fail(function() {
                    tbody.html(
                        '<tr><td colspan="10" class="text-center py-4 text-danger">Gagal memuat data log history.</td></tr>'
                    );
                }).always(function() {
                    tbody.css('opacity', '1');
                });
            }

            function loadCurrent(page = 1) {
                currentPage = page;
                const tbody = $('#tbodyCurrent');
                if (tbody.find('tr').length === 0) {
                    tbody.html(
                        '<tr><td colspan="9" class="text-center py-4"><div class="spinner-border spinner-border-sm text-teal"></div> <span class="ms-2 text-muted">Memuat stok...</span></td></tr>'
                    );
                } else {
                    tbody.css('opacity', '0.55');
                }

                $.get("{{ route('wfg.kempu.report_data') }}", {
                    view_mode: 'current',
                    page: page,
                    per_page: getPerPage(),
                    reused_status: $('#filterReusedStatus').val(),
                    search: $('#filterSearch').val(),
                    sort_by: currentSortBy,
                    sort_order: currentSortOrder
                }).done(function(res) {
                    updateDynamicSummary('current', res.summary);
                    if (!res.status || !res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada kempu di lokasi WFG sesuai filter.</td></tr>'
                        );
                        $('#infoPaginationCurrent').text('Menampilkan 0 data');
                        $('#pagesCurrent').empty();
                        return;
                    }

                    let html = '';
                    const startIdx = ((res.pagination.current_page - 1) * res.pagination.per_page) + 1;
                    res.data.forEach((row, idx) => {
                        const main = row.main || {};
                        const loc = main.current_location || 'WFG';
                        const fmtTag = row.is_old_kempu ?
                            '<span class="badge bg-warning-subtle text-warning fs-10 ms-1">LAMA</span>' :
                            '<span class="badge bg-info-subtle text-info fs-10 ms-1">BARU</span>';

                        html += `
                            <tr>
                                <td class="text-muted fs-12">${startIdx + idx}</td>
                                <td>
                                    <a href="javascript:void(0);" class="fw-bold font-monospace btn-view-history" data-id="${esc(row.id_kempu)}" style="color:#0d9488;">
                                        ${esc(row.id_kempu)}
                                    </a>${fmtTag}
                                    <div class="fs-11 text-muted font-monospace">RFID: ${esc(row.rfid || '-')}</div>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary font-monospace fs-11">${esc(row.resolved_po || '-')}</span></td>
                                <td><span class="badge location-badge-${esc(loc)} px-2 py-1 fs-11">${esc(loc)}</span></td>
                                <td>
                                    <span class="badge px-2 py-1 fs-11" style="background:#ccfbf1; color:#0f766e;">
                                        ${esc(row.status_label || normalizeKempuStatus(main.current_status || 'WFG_TRANSFER_IN_FROM_PROD'))}
                                    </span>
                                </td>
                                <td style="min-width: 150px;">${renderReusedBar(main.reused_count)}</td>
                                <td>${renderPhysicalBadges(main.condition, main.has_barcode, main.has_rfid, main.has_nti)}</td>
                                <td>
                                    <div class="fs-12 fw-semibold">${formatDateTime(main.last_scanned_at || row.updated_at)}</div>
                                    <div class="fs-11 text-muted text-truncate" style="max-width: 160px;" title="${esc(main.last_action || '-')}">${esc(main.last_action || '-')}</div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-teal btn-view-history" data-id="${esc(row.id_kempu)}">
                                        <i class="ri-history-line me-1"></i>Detail
                                    </button>
                                    ${CAN_EDIT_KEMPU_DATA ? `<button type="button" class="btn btn-sm btn-warning ms-1" onclick="openKempuEditModal('${esc(row.id_kempu)}', window.reloadKempuReportTable)" title="Edit Data Kempu"><i class="ri-edit-box-line"></i> Edit</button>` : ''}
                                </td>
                            </tr>
                        `;
                    });
                    tbody.html(html);
                    renderPagination(res.pagination, 'Current');
                }).fail(function() {
                    tbody.html(
                        '<tr><td colspan="9" class="text-center py-4 text-danger">Gagal memuat data stok kempu.</td></tr>'
                    );
                }).always(function() {
                    tbody.css('opacity', '1');
                });
            }

            function renderPagination(pg, type) {
                const infoEl = $(`#infoPagination${type}`);
                const pagesEl = $(`#pages${type}`);
                const from = ((pg.current_page - 1) * pg.per_page) + 1;
                const to = Math.min(pg.current_page * pg.per_page, pg.total);
                infoEl.text(`Menampilkan ${from} - ${to} dari total ${pg.total} data`);
                pagesEl.empty();
                if (pg.last_page <= 1) return;

                pagesEl.append(
                    `<li class="page-item ${pg.current_page === 1 ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0);" data-page="${pg.current_page - 1}">&laquo;</a></li>`
                );
                let startPage = Math.max(1, pg.current_page - 2);
                let endPage = Math.min(pg.last_page, startPage + 4);
                if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);
                for (let p = startPage; p <= endPage; p++) {
                    pagesEl.append(
                        `<li class="page-item ${p === pg.current_page ? 'active' : ''}"><a class="page-link" href="javascript:void(0);" data-page="${p}">${p}</a></li>`
                    );
                }
                pagesEl.append(
                    `<li class="page-item ${pg.current_page === pg.last_page ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0);" data-page="${pg.current_page + 1}">&raquo;</a></li>`
                );

                pagesEl.find('a').on('click', function() {
                    const p = parseInt($(this).data('page'), 10);
                    if (p && p >= 1 && p <= pg.last_page && p !== pg.current_page) {
                        if (type === 'History') loadHistory(p);
                        else loadCurrent(p);
                    }
                });
            }

            updateSortIcons('history', historySortBy, historySortOrder);
            updateSortIcons('current', currentSortBy, currentSortOrder);
            loadHistory(1);
        });
    </script>
@endsection
