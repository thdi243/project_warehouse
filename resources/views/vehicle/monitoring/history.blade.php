@extends('layouts.app')

@section('title', '| Laporan History Kendaraan')

@section('content')
    <!-- Fullscreen Export Loading Overlay -->
    <div id="exportLoadingOverlay" class="d-none"
        style="position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px);">
        <div class="d-flex align-items-center justify-content-center h-100 px-3">
            <div class="card border-0 shadow-lg text-center p-4" style="max-width: 360px; width: 100%; border-radius: 14px;">
                <div class="mb-3">
                    <div class="spinner-border text-success" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                <h6 class="fw-bold mb-1">Menyiapkan File Excel...</h6>
                <p class="text-muted small mb-0">Sedang mengolah data histori &amp; durasi kendaraan, mohon tunggu...</p>
            </div>
        </div>
    </div>

    <div class="page-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="mb-sm-0 text-dark fw-bold">Laporan History Kendaraan</h4>
                            <p class="text-muted mb-0 small">Histori lengkap perpindahan lokasi, aktivitas, dan rincian
                                durasi (tunggu, antri, aksi, total).</p>
                        </div>
                        <div class="page-title-right">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="javascript: void(0);">Vehicle Monitoring</a></li>
                                <li class="breadcrumb-item active">Laporan History</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body">
                            <div class="row align-items-end g-3">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Cari Kendaraan /
                                        Dokumen</label>
                                    <div class="search-box">
                                        <input type="text" id="reportSearch" class="form-control"
                                            placeholder="Plat No, SPB, Transaksi, Driver, Vendor...">
                                        <i class="ri-search-line search-icon"></i>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Lokasi Tujuan</label>
                                    <select id="reportLocation" class="form-select">
                                        <option value="">Semua Lokasi</option>
                                        @foreach ($locations as $loc)
                                            <option value="{{ $loc->id }}">{{ $loc->s_loc }} - {{ $loc->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Jenis
                                        Aktivitas</label>
                                    <select id="reportJenis" class="form-select">
                                        <option value="">Semua Jenis</option>
                                        <option value="bongkaran">Bongkaran</option>
                                        <option value="slipsheet">Slipsheet</option>
                                        <option value="curah">Curah</option>
                                        <option value="retur">Retur</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-4">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Mulai Tanggal</label>
                                    <input type="date" id="reportStartDate" class="form-control">
                                </div>
                                <div class="col-lg-2 col-md-4">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Sampai Tanggal</label>
                                    <input type="date" id="reportEndDate" class="form-control">
                                </div>
                                <div class="col-lg-1 col-md-4">
                                    <button type="button" class="btn btn-soft-danger w-100" id="btnReportReset"
                                        title="Reset Filter">
                                        <i class="ri-refresh-line"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Table Card -->
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-transparent border-0 pt-3 pb-0">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-muted small fw-bold text-uppercase">Tampilkan:</span>
                                    <select id="reportPerPage" class="form-select form-select-sm" style="width: 85px;">
                                        <option value="10" selected>10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                        <option value="all">Semua</option>
                                    </select>
                                    <span class="text-muted small">data per halaman</span>
                                </div>
                                <div class="d-flex align-items-center gap-2" id="reportTotalBadge">
                                    <button type="button" class="btn btn-success btn-sm" id="btnExportHistoryExcel">
                                        <i class="ri-file-excel-2-line me-1"></i> Export Excel
                                    </button>
                                    <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill fs-12 fw-medium">
                                        Total: <span id="reportTotalCount" class="fw-bold">0</span> Riwayat
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle text-nowrap mb-0" id="reportTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Kendaraan & Vendor</th>
                                            <th>Jenis & Item</th>
                                            <th>No. SPB / Qty</th>
                                            <th>Tujuan</th>
                                            <th>Check-In & Out</th>
                                            <th class="text-center">Durasi Tunggu</th>
                                            <th class="text-center">Durasi Antri</th>
                                            <th class="text-center">Durasi Aksi</th>
                                            <th class="text-center">Total Durasi</th>
                                            <th>Rute Perpindahan</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Data populated via AJAX -->
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination Footer -->
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-3 pt-3 border-top gap-2" id="reportPaginationWrapper">
                                <div class="text-muted small" id="reportPaginationInfo">
                                    Menampilkan 0 - 0 dari 0 riwayat kendaraan
                                </div>
                                <nav aria-label="Navigasi Halaman Riwayat">
                                    <ul class="pagination pagination-sm mb-0 justify-content-center justify-content-md-end" id="reportPagination">
                                        <!-- Pagination links -->
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail History Modal -->
    <div class="modal fade" id="detailHistoryModal" tabindex="-1" aria-labelledby="detailHistoryModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light border-0 py-3">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="detailHistoryModalLabel">
                            <i class="ri-route-line text-primary me-2"></i>Detail Histori & Perpindahan Lokasi
                        </h5>
                        <small class="text-muted" id="modalSubtitle">Memuat data transaksi...</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- QC Rejected Warning Alert Banner -->
                    <div class="alert alert-danger border-0 shadow-sm d-flex align-items-start mb-4 py-2 px-3" id="modalQcRejectedAlert" style="display: none;">
                        <div class="avatar-xs me-3 mt-1">
                            <span class="avatar-title bg-danger text-white rounded-circle fs-16">
                                <i class="ri-error-warning-line"></i>
                            </span>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="alert-heading fw-bold mb-1 text-danger">KENDARAAN DITOLAK QC (REJECTED)</h6>
                            <p class="mb-0 fs-12 text-dark">Hasil pengujian sampling QC ditolak. Silakan periksa catatan QC dan riwayat aktivitas.</p>
                            <div class="mt-2 p-2 bg-white rounded border border-danger-subtle fs-12 text-danger fw-semibold" id="modalQcRejectedNoteBox" style="display: none;">
                                <i class="ri-chat-quote-line me-1"></i> Catatan QC: <span id="modalQcRejectedNoteText">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI Duration Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-3">
                            <div class="card border-0 shadow-sm bg-soft-secondary mb-0 h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="ri-time-line text-secondary fs-18 me-2"></i>
                                        <span class="text-uppercase fs-11 fw-bold text-muted">Durasi Tunggu</span>
                                    </div>
                                    <h4 class="mb-0 fw-bold text-secondary" id="modalKpiTunggu">-</h4>
                                    <small class="text-muted fs-11">Check-in s/d Ambil Antrian</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card border-0 shadow-sm bg-soft-warning mb-0 h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="ri-hourglass-2-line text-warning fs-18 me-2"></i>
                                        <span class="text-uppercase fs-11 fw-bold text-warning">Durasi Antri</span>
                                    </div>
                                    <h4 class="mb-0 fw-bold text-warning" id="modalKpiAntri">-</h4>
                                    <small class="text-muted fs-11">Ambil Antrian s/d Mulai Aksi</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card border-0 shadow-sm bg-soft-info mb-0 h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="ri-truck-line text-info fs-18 me-2"></i>
                                        <span class="text-uppercase fs-11 fw-bold text-info">Durasi Aksi</span>
                                    </div>
                                    <h4 class="mb-0 fw-bold text-info" id="modalKpiAksi">-</h4>
                                    <small class="text-muted fs-11">Sampling QC + Bongkar/Muat</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card border-0 shadow-sm bg-soft-success mb-0 h-100">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <i class="ri-timer-line text-success fs-18 me-2"></i>
                                        <span class="text-uppercase fs-11 fw-bold text-success">Total Durasi</span>
                                    </div>
                                    <h4 class="mb-0 fw-bold text-success" id="modalKpiTotal">-</h4>
                                    <small class="text-muted fs-11">Check-in s/d Check-out</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Left: Info & Timestamps -->
                        <div class="col-lg-5">
                            <!-- Info Card -->
                            <div class="card border mb-3">
                                <div class="card-header bg-light py-2 px-3">
                                    <h6 class="card-title mb-0 fs-13 fw-bold text-dark">
                                        <i class="ri-information-line me-1 text-primary"></i> Informasi Kendaraan & Dokumen
                                    </h6>
                                </div>
                                <div class="card-body p-3 fs-13">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr>
                                            <td class="text-muted" style="width: 40%;">No. Polisi:</td>
                                            <td><span class="badge bg-soft-primary text-primary fs-12 fw-bold"
                                                    id="modalPlat">-</span></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Vendor:</td>
                                            <td class="fw-bold" id="modalVendor">-</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Driver / HP:</td>
                                            <td id="modalDriver">-</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Jenis Aktivitas:</td>
                                            <td id="modalJenis">-</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Item Barang:</td>
                                            <td class="fw-bold" id="modalItem">-</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">No. SPB / Qty:</td>
                                            <td id="modalSpb">-</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Lokasi Tujuan:</td>
                                            <td id="modalTujuan">-</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Check-In Pos 1:</td>
                                            <td id="modalCheckinPos1">-</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Status QC:</td>
                                            <td id="modalQcStatus"><span class="badge bg-soft-secondary text-secondary">-</span></td>
                                        </tr>
                                        <tr id="modalQcNotesRow" style="display: none;">
                                            <td class="text-muted align-top">Catatan QC:</td>
                                            <td>
                                                <div class="p-2 bg-light rounded border fs-12" id="modalQcNotes" style="white-space: pre-wrap;">-</div>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <!-- Timestamps Card -->
                            <div class="card border mb-3">
                                <div class="card-header bg-light py-2 px-3">
                                    <h6 class="card-title mb-0 fs-13 fw-bold text-dark">
                                        <i class="ri-time-line me-1 text-info"></i> Catatan Waktu Aktivitas (Timestamps)
                                    </h6>
                                </div>
                                <div class="card-body p-3 fs-13">
                                    <div class="d-flex flex-column gap-2" id="modalTimestampsContainer">
                                        <!-- Timestamps populated via JS -->
                                    </div>
                                </div>
                            </div>

                            <!-- Action Breakdown Card -->
                            <div class="card border mb-0" id="modalActionCard">
                                <div class="card-header bg-light py-2 px-3">
                                    <h6 class="card-title mb-0 fs-13 fw-bold text-dark">
                                        <i class="ri-flashlight-line me-1 text-warning"></i> Rincian Aksi
                                    </h6>
                                </div>
                                <div class="card-body p-3 fs-13" id="modalActionBreakdown">
                                    <!-- Action breakdown populated via JS -->
                                </div>
                            </div>
                        </div>

                        <!-- Right: Movement Checkpoint Logs -->
                        <div class="col-lg-7">
                            <div class="card border h-100">
                                <div
                                    class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0 fs-13 fw-bold text-dark">
                                        <i class="ri-road-map-line me-1 text-success"></i> Riwayat Perpindahan Lokasi
                                        (Tracking Steps)
                                    </h6>
                                    <span class="badge bg-soft-primary text-primary" id="modalStepCount">0
                                        Checkpoints</span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="timeline-wrapper" id="modalTrackingSteps">
                                        <!-- Steps populated via JS -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light py-2">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let transactionsData = [];
            let currentPage = 1;
            let currentPerPage = 10;
            let totalRecords = 0;
            let totalPages = 1;

            function jenisBadge(jenis) {
                switch (jenis) {
                    case 'bongkaran':
                        return 'soft-warning text-warning';
                    case 'slipsheet':
                        return 'soft-success text-success';
                    case 'curah':
                        return 'soft-primary text-primary';
                    case 'retur':
                        return 'soft-danger text-danger';
                    default:
                        return 'soft-secondary text-secondary';
                }
            }

            // Smart pagination generator
            function getPaginationPages(curPage, maxPage) {
                if (maxPage <= 7) {
                    let pages = [];
                    for (let i = 1; i <= maxPage; i++) pages.push(i);
                    return pages;
                }

                if (curPage <= 4) {
                    return [1, 2, 3, 4, 5, '...', maxPage];
                } else if (curPage >= maxPage - 3) {
                    return [1, '...', maxPage - 4, maxPage - 3, maxPage - 2, maxPage - 1, maxPage];
                } else {
                    return [1, '...', curPage - 1, curPage, curPage + 1, '...', maxPage];
                }
            }

            // Render Pagination Buttons
            function renderPagination(containerId, curPage, maxPage) {
                if (maxPage <= 1) {
                    $(containerId).html('');
                    return;
                }

                let paginationHtml = '';

                // First & Prev buttons
                const isPrevDisabled = curPage <= 1;
                paginationHtml += `<li class="page-item ${isPrevDisabled ? 'disabled' : ''}">
                    <a class="page-link" href="javascript:void(0);" data-page="1" title="Halaman Pertama" ${isPrevDisabled ? 'tabindex="-1" aria-disabled="true"' : ''}>
                        <i class="ri-arrow-left-double-line"></i>
                    </a>
                </li>`;
                paginationHtml += `<li class="page-item ${isPrevDisabled ? 'disabled' : ''}">
                    <a class="page-link" href="javascript:void(0);" data-page="${curPage - 1}" title="Sebelumnya" ${isPrevDisabled ? 'tabindex="-1" aria-disabled="true"' : ''}>
                        <i class="ri-arrow-left-s-line me-1 align-middle"></i>Prev
                    </a>
                </li>`;

                // Page numbers
                const pages = getPaginationPages(curPage, maxPage);
                pages.forEach(p => {
                    if (p === '...') {
                        paginationHtml += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    } else {
                        const isActive = p === curPage;
                        paginationHtml += `<li class="page-item ${isActive ? 'active' : ''}">
                            <a class="page-link" href="javascript:void(0);" data-page="${p}">${p}</a>
                        </li>`;
                    }
                });

                // Next & Last buttons
                const isNextDisabled = curPage >= maxPage;
                paginationHtml += `<li class="page-item ${isNextDisabled ? 'disabled' : ''}">
                    <a class="page-link" href="javascript:void(0);" data-page="${curPage + 1}" title="Berikutnya" ${isNextDisabled ? 'tabindex="-1" aria-disabled="true"' : ''}>
                        Next<i class="ri-arrow-right-s-line ms-1 align-middle"></i>
                    </a>
                </li>`;
                paginationHtml += `<li class="page-item ${isNextDisabled ? 'disabled' : ''}">
                    <a class="page-link" href="javascript:void(0);" data-page="${maxPage}" title="Halaman Terakhir" ${isNextDisabled ? 'tabindex="-1" aria-disabled="true"' : ''}>
                        <i class="ri-arrow-right-double-line"></i>
                    </a>
                </li>`;

                $(containerId).html(paginationHtml);
            }

            function loadReports(page = 1) {
                currentPage = page;
                currentPerPage = $('#reportPerPage').val() || 10;
                const search = $('#reportSearch').val();
                const targetLocationId = $('#reportLocation').val();
                const jenis = $('#reportJenis').val();
                const startDate = $('#reportStartDate').val();
                const endDate = $('#reportEndDate').val();
                const tbody = $('#reportTable tbody');

                tbody.html(
                    '<tr><td colspan="12" class="text-center py-5"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div><span class="text-muted">Memuat data histori kendaraan...</span></td></tr>'
                );

                $.ajax({
                    url: "{{ route('vehicle.monitoring.history.data') }}",
                    type: "GET",
                    data: {
                        page: currentPage,
                        per_page: currentPerPage,
                        search: search,
                        target_location_id: targetLocationId,
                        jenis: jenis,
                        start_date: startDate,
                        end_date: endDate
                    },
                    success: function(response) {
                        let fromRecord = 0;
                        let toRecord = 0;

                        if (response && response.data !== undefined) {
                            transactionsData = response.data || [];
                            totalRecords = response.total !== undefined ? response.total : transactionsData.length;
                            totalPages = response.last_page !== undefined ? response.last_page : 1;
                            currentPage = response.current_page !== undefined ? response.current_page : 1;
                            fromRecord = response.from !== undefined ? response.from : (totalRecords > 0 ? 1 : 0);
                            toRecord = response.to !== undefined ? response.to : transactionsData.length;
                        } else if (Array.isArray(response)) {
                            transactionsData = response || [];
                            totalRecords = transactionsData.length;
                            totalPages = 1;
                            currentPage = 1;
                            fromRecord = totalRecords > 0 ? 1 : 0;
                            toRecord = totalRecords;
                        } else {
                            transactionsData = [];
                            totalRecords = 0;
                            totalPages = 1;
                            currentPage = 1;
                            fromRecord = 0;
                            toRecord = 0;
                        }

                        tbody.empty();
                        $('#reportTotalCount').text(totalRecords);

                        if (transactionsData.length === 0) {
                            tbody.html(
                                '<tr><td colspan="12" class="text-center py-5 text-muted"><i class="ri-inbox-line fs-24 d-block mb-2 text-secondary"></i>Tidak ada riwayat kendaraan yang sesuai dengan filter.</td></tr>'
                            );
                            $('#reportPaginationInfo').text('Menampilkan 0 dari 0 riwayat kendaraan');
                            $('#reportPagination').empty();
                            return;
                        }

                        // Update pagination info
                        const fromDisp = fromRecord || 1;
                        const toDisp = toRecord || transactionsData.length;
                        $('#reportPaginationInfo').html(`Menampilkan <span class="fw-bold text-dark">${fromDisp}</span> s/d <span class="fw-bold text-dark">${toDisp}</span> dari <span class="fw-bold text-dark">${totalRecords}</span> riwayat kendaraan`);
                        renderPagination('#reportPagination', currentPage, totalPages);

                        transactionsData.forEach((tx, idx) => {
                            const rowNumber = (fromRecord ? fromRecord : 1) + idx;
                            // Format route chips
                            let routeChips = '-';
                            if (tx.tracking_steps && tx.tracking_steps.length > 0) {
                                routeChips = tx.tracking_steps.map((st, sIdx) => {
                                    return `<span class="badge bg-light text-dark border me-1 mb-1">${st.location_code} <small class="text-muted">(${st.duration_label})</small></span>`;
                                }).join(
                                    '<i class="ri-arrow-right-s-line text-muted me-1"></i>');
                            }

                            const row = `
                                <tr>
                                    <td><span class="fw-bold text-dark font-monospace">${rowNumber}</span></td>
                                    <td>
                                        <span class="badge bg-soft-primary text-primary fs-12 fw-bold">${tx.no_pol}</span><br>
                                        <span class="fw-semibold text-dark">${tx.vendor}</span><br>
                                        <small class="text-muted"><i class="ri-user-line me-1"></i>${tx.nama_driver || '-'} (${tx.no_hp_driver || '-'})</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-${jenisBadge(tx.jenis)} text-uppercase">${tx.jenis}</span><br>
                                        <small class="text-muted fw-semibold">${tx.item_name}</small>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">${tx.no_spb ?? '-'}</span><br>
                                        <small class="text-muted">${tx.qty_spb ? tx.qty_spb + ' Qty' : '-'}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-info text-info fs-11">${tx.target_code} - ${tx.target_name}</span>
                                        ${tx.qc_status === 'rejected' ? '<br><span class="badge bg-danger text-white fs-10 mt-1"><i class="ri-close-circle-line me-1"></i>QC REJECTED</span>' : (tx.qc_status === 'released' ? '<br><span class="badge bg-soft-success text-success fs-10 mt-1"><i class="ri-checkbox-circle-line me-1"></i>QC Released</span>' : '')}
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1 fs-12">
                                            ${tx.checkin_pos1 && tx.checkin_pos1 !== '-' ? `<span class="text-primary" title="Check-In Pos 1"><i class="ri-shield-check-line me-1"></i>${tx.checkin_pos1}</span>` : ''}
                                            <span class="text-success" title="Check-In (Timbangan)"><i class="ri-login-box-line me-1"></i>${tx.check_in}</span>
                                            <span class="text-danger" title="Check-Out"><i class="ri-logout-box-line me-1"></i>${tx.check_out}</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-soft-secondary text-secondary fs-12 px-2 py-1" title="Waktu tunggu sebelum antri/aksi">
                                            <i class="ri-time-line me-1"></i>${tx.durasi_tunggu_label}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-soft-warning text-warning fs-12 px-2 py-1" title="Waktu antri">
                                            <i class="ri-hourglass-2-line me-1"></i>${tx.durasi_antri_label}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-soft-info text-info fs-12 px-2 py-1" title="Waktu aksi (Sampling / Bongkar / Muat)">
                                            <i class="ri-truck-line me-1"></i>${tx.durasi_aksi_label}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-soft-success text-success fs-12 fw-bold px-2 py-1" title="Total Durasi Siklus (Check-In sd Check-Out)">
                                            <i class="ri-timer-line me-1"></i>${tx.total_durasi_label}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="max-width: 250px; white-space: normal;">
                                            ${routeChips}
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-soft-primary btn-detail-history" data-index="${idx}">
                                            <i class="ri-road-map-line me-1"></i>Detail
                                        </button>
                                    </td>
                                </tr>
                            `;
                            tbody.append(row);
                        });
                    },
                    error: function(xhr) {
                        tbody.html(
                            '<tr><td colspan="12" class="text-center py-4 text-danger"><i class="ri-error-warning-line me-1"></i>Gagal memuat histori data. Silakan refresh halaman.</td></tr>'
                        );
                        $('#reportPagination').empty();
                    }
                });
            }

            // Pagination Click Handler
            $(document).on('click', '#reportPagination .page-link', function(e) {
                e.preventDefault();
                const targetPage = parseInt($(this).data('page'));
                if (targetPage && targetPage >= 1 && targetPage <= totalPages && targetPage !== currentPage) {
                    loadReports(targetPage);
                }
            });

            // Per page dropdown change handler
            $('#reportPerPage').on('change', function() {
                loadReports(1);
            });

            // Click Handler for Detail Modal
            $(document).on('click', '.btn-detail-history', function() {
                const idx = $(this).data('index');
                const tx = transactionsData[idx];
                if (!tx) return;

                // Reset QC elements
                $('#modalQcRejectedAlert').hide();
                $('#modalQcRejectedNoteBox').hide();
                $('#modalQcNotesRow').hide();

                // Title & Subtitle
                $('#modalSubtitle').html(
                    `<strong>${tx.no_transaction}</strong> | Plat: <span class="badge bg-soft-primary text-primary">${tx.no_pol}</span> | Driver: <strong>${tx.nama_driver || '-'}</strong>`
                    );

                // KPI Durations
                $('#modalKpiTunggu').text(tx.durasi_tunggu_label);
                $('#modalKpiAntri').text(tx.durasi_antri_label);
                $('#modalKpiAksi').text(tx.durasi_aksi_label);
                $('#modalKpiTotal').text(tx.total_durasi_label);

                // Vehicle & SPB Info
                $('#modalPlat').text(tx.no_pol);
                $('#modalVendor').text(tx.vendor);
                $('#modalDriver').text(`${tx.nama_driver || '-'} (${tx.no_hp_driver || '-'})`);
                $('#modalJenis').html(
                    `<span class="badge bg-${jenisBadge(tx.jenis)} text-uppercase">${tx.jenis}</span>`);
                $('#modalItem').text(tx.item_name);
                $('#modalSpb').text(`${tx.no_spb ?? '-'} / ${tx.qty_spb ?? '-'} Qty`);
                $('#modalTujuan').html(
                    `<span class="badge bg-soft-info text-info">${tx.target_code} - ${tx.target_name}</span>`
                    );
                $('#modalCheckinPos1').html(
                    (tx.checkin_pos1 && tx.checkin_pos1 !== '-')
                        ? `<span class="badge bg-soft-primary text-primary font-monospace fs-12">${tx.checkin_pos1}</span>`
                        : '<span class="text-muted">-</span>'
                );

                // QC Status & Notes
                const qcStatus = (tx.qc_status || '').toLowerCase();
                if (qcStatus === 'rejected') {
                    $('#modalQcStatus').html('<span class="badge bg-danger text-white fs-12"><i class="ri-close-circle-line me-1"></i>REJECTED</span>');
                    $('#modalQcRejectedAlert').show();
                    if (tx.qc_notes) {
                        $('#modalQcRejectedNoteBox').show();
                        $('#modalQcRejectedNoteText').text(tx.qc_notes);
                    } else {
                        $('#modalQcRejectedNoteBox').hide();
                    }
                } else if (qcStatus === 'released') {
                    $('#modalQcStatus').html('<span class="badge bg-success text-white fs-12"><i class="ri-checkbox-circle-line me-1"></i>RELEASED</span>');
                    $('#modalQcRejectedAlert').hide();
                    $('#modalQcRejectedNoteBox').hide();
                } else if (qcStatus === 'on_check') {
                    $('#modalQcStatus').html('<span class="badge bg-soft-info text-info fs-12"><i class="ri-loader-4-line ri-spin me-1"></i>Sedang Sampling</span>');
                    $('#modalQcRejectedAlert').hide();
                    $('#modalQcRejectedNoteBox').hide();
                } else if (qcStatus === 'waiting_sampling') {
                    $('#modalQcStatus').html('<span class="badge bg-soft-warning text-warning fs-12"><i class="ri-time-line me-1"></i>Antri Sampling</span>');
                    $('#modalQcRejectedAlert').hide();
                    $('#modalQcRejectedNoteBox').hide();
                } else {
                    $('#modalQcStatus').html(`<span class="badge bg-soft-secondary text-secondary fs-12">${tx.qc_status_label || '-'}</span>`);
                    $('#modalQcRejectedAlert').hide();
                    $('#modalQcRejectedNoteBox').hide();
                }

                if (tx.qc_notes) {
                    $('#modalQcNotes').text(tx.qc_notes);
                    $('#modalQcNotesRow').show();
                } else {
                    $('#modalQcNotesRow').hide();
                }

                // Timestamps Container
                const ts = tx.timestamps || {};
                let tsHtml = '';

                // 1. Check-In Pos 1 (Security Gate)
                tsHtml += `
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <span class="text-muted"><i class="ri-shield-check-line text-primary me-1"></i> Check-In Pos 1 (Security)</span>
                            <small class="text-muted d-block ms-3"><i class="ri-shield-user-line me-1"></i>Pos 1 Security Gate</small>
                        </div>
                        <span class="fw-bold text-dark font-monospace">${(ts.checkin_pos1 && ts.checkin_pos1 !== '-') ? ts.checkin_pos1 : '-'}</span>
                    </div>
                `;

                // 2. Check-In (Timbangan Masuk)
                tsHtml += `
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <span class="text-muted"><i class="ri-login-box-line text-success me-1"></i> Check-In (Timbangan Masuk)</span>
                            ${ts.check_in_by && ts.check_in_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.check_in_by}</span></small>` : ''}
                        </div>
                        <span class="fw-bold text-dark font-monospace">${ts.check_in || '-'}</span>
                    </div>
                `;

                if (ts.queue_taken && ts.queue_taken !== '-') {
                    tsHtml += `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <span class="text-muted"><i class="ri-coupon-3-line text-warning me-1"></i> Ambil Nomor Antrian ${tx.no_antrian ? `(#${tx.no_antrian})` : ''}</span>
                                ${ts.queue_taken_by && ts.queue_taken_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.queue_taken_by}</span></small>` : ''}
                            </div>
                            <span class="fw-bold text-dark font-monospace">${ts.queue_taken}</span>
                        </div>
                    `;
                }

                if (ts.start_sampling && ts.start_sampling !== '-') {
                    tsHtml += `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <span class="text-muted"><i class="ri-flask-line text-primary me-1"></i> Mulai Sampling QC</span>
                                ${ts.start_sampling_by && ts.start_sampling_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.start_sampling_by}</span></small>` : ''}
                            </div>
                            <span class="fw-bold text-dark font-monospace">${ts.start_sampling}</span>
                        </div>
                    `;
                }

                if (ts.finish_sampling && ts.finish_sampling !== '-') {
                    let qcStatusBadge = '';
                    if (qcStatus === 'rejected') {
                        qcStatusBadge = '<span class="badge bg-danger text-white ms-1"><i class="ri-close-circle-line me-1"></i>REJECTED</span>';
                    } else if (qcStatus === 'released') {
                        qcStatusBadge = '<span class="badge bg-success text-white ms-1"><i class="ri-checkbox-circle-line me-1"></i>RELEASED</span>';
                    } else if (tx.qc_status_label) {
                        qcStatusBadge = `<span class="badge bg-soft-info text-info ms-1">${tx.qc_status_label}</span>`;
                    }

                    let qcNoteHtml = '';
                    if (tx.qc_notes) {
                        qcNoteHtml = `<div class="mt-1 p-2 bg-light rounded border text-muted fs-11"><i class="ri-chat-quote-line text-primary me-1"></i><strong>Catatan QC:</strong> ${tx.qc_notes}</div>`;
                    }

                    tsHtml += `
                        <div class="py-2 border-bottom">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted"><i class="ri-checkbox-circle-line text-info me-1"></i> Selesai Sampling QC ${qcStatusBadge}</span>
                                    ${ts.finish_sampling_by && ts.finish_sampling_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.finish_sampling_by}</span></small>` : ''}
                                </div>
                                <span class="fw-bold text-dark font-monospace">${ts.finish_sampling}</span>
                            </div>
                            ${qcNoteHtml}
                        </div>
                    `;
                }

                if (ts.start_loading && ts.start_loading !== '-') {
                    const actionLabel = tx.jenis === 'bongkaran' ? 'Bongkar' : 'Muat';
                    tsHtml += `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <span class="text-muted"><i class="ri-play-circle-line text-info me-1"></i> Mulai ${actionLabel}</span>
                                ${ts.start_loading_by && ts.start_loading_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.start_loading_by}</span></small>` : ''}
                            </div>
                            <span class="fw-bold text-dark font-monospace">${ts.start_loading}</span>
                        </div>
                    `;
                }

                if (ts.finish_loading && ts.finish_loading !== '-') {
                    const actionLabel = tx.jenis === 'bongkaran' ? 'Bongkar' : 'Muat';
                    tsHtml += `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <span class="text-muted"><i class="ri-stop-circle-line text-success me-1"></i> Selesai ${actionLabel}</span>
                                ${ts.finish_loading_by && ts.finish_loading_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.finish_loading_by}</span></small>` : ''}
                            </div>
                            <span class="fw-bold text-dark font-monospace">${ts.finish_loading}</span>
                        </div>
                    `;
                }

                if (ts.timbangan_out && ts.timbangan_out !== '-') {
                    tsHtml += `
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <span class="text-muted"><i class="ri-scales-3-line text-warning me-1"></i> Tiba di Timbangan Out (Antre)</span>
                                ${ts.timbangan_out_by && ts.timbangan_out_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.timbangan_out_by}</span></small>` : ''}
                            </div>
                            <span class="fw-bold text-dark font-monospace">${ts.timbangan_out}</span>
                        </div>
                    `;
                }

                tsHtml += `
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <div>
                            <span class="text-muted"><i class="ri-logout-box-line text-danger me-1"></i> Check-Out (Selesai Timbang Keluar)</span>
                            ${ts.check_out_by && ts.check_out_by !== '-' ? `<small class="text-muted d-block ms-3"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${ts.check_out_by}</span></small>` : ''}
                        </div>
                        <span class="fw-bold text-dark font-monospace">${ts.check_out || '-'}</span>
                    </div>
                `;
                $('#modalTimestampsContainer').html(tsHtml);

                // Action Breakdown
                if (tx.action_details && tx.action_details.length > 0) {
                    let actHtml = tx.action_details.map(act => `
                        <div class="py-2 border-bottom">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-dark">${act.label}</strong>
                                    <small class="text-muted d-block">${act.start} s/d ${act.finish}</small>
                                    ${act.action_by && act.action_by !== '-' ? `<small class="text-muted d-block"><i class="ri-user-line me-1"></i>Action by: <span class="fw-semibold text-dark">${act.action_by}</span></small>` : ''}
                                </div>
                                <span class="badge bg-soft-primary text-primary fs-12">${act.duration_label}</span>
                            </div>
                            ${act.qc_notes ? `<div class="mt-1 p-2 bg-light rounded border text-muted fs-11"><i class="ri-chat-quote-line text-primary me-1"></i><strong>Catatan:</strong> ${act.qc_notes}</div>` : ''}
                        </div>
                    `).join('');

                    if (tx.durasi_timbangan_out_label && tx.durasi_timbangan_out_label !== '-') {
                        actHtml += `
                            <div class="d-flex justify-content-between align-items-center py-2">
                                <div>
                                    <strong class="text-dark">Tunggu Timbangan Out</strong>
                                    <small class="text-muted d-block">Antre s/d Check-Out</small>
                                </div>
                                <span class="badge bg-soft-warning text-warning fs-12">${tx.durasi_timbangan_out_label}</span>
                            </div>
                        `;
                    }

                    $('#modalActionBreakdown').html(actHtml);
                    $('#modalActionCard').show();
                } else {
                    $('#modalActionBreakdown').html(
                        '<span class="text-muted fst-italic">Tidak ada catatan durasi aksi terpisah.</span>'
                        );
                }

                // Tracking Steps (Perpindahan Lokasi)
                const steps = tx.tracking_steps || [];
                $('#modalStepCount').text(`${steps.length} Checkpoints`);

                if (steps.length === 0) {
                    $('#modalTrackingSteps').html(
                        '<div class="text-center text-muted py-4">Belum ada riwayat perpindahan checkpoint.</div>'
                        );
                } else {
                    let stepsHtml = `
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="fs-12 text-muted">
                                        <th style="width: 40px;">#</th>
                                        <th>Lokasi Checkpoint</th>
                                        <th>Waktu Masuk</th>
                                        <th>Waktu Keluar</th>
                                        <th class="text-center">Durasi</th>
                                        <th>Catatan Status / Aktivitas</th>
                                        <th>Action By</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;

                    steps.forEach((st, sIdx) => {
                        let locBadge = 'bg-soft-primary text-primary';
                        if (st.location_code === 'TMB') locBadge =
                            'bg-soft-secondary text-secondary';
                        else if (st.location_code === 'POS 1' || st.location_code === 'POS1') locBadge =
                            'bg-soft-primary text-primary';
                        else if (st.location_code === 'QC') locBadge =
                            'bg-soft-warning text-warning';
                        else if (st.location_code === 'B006') locBadge = 'bg-soft-info text-info';
                        else if (st.location_code === 'A001') locBadge =
                            'bg-soft-success text-success';

                        stepsHtml += `
                            <tr>
                                <td><span class="badge rounded-pill bg-light text-dark border">${sIdx + 1}</span></td>
                                <td>
                                    <span class="badge ${locBadge} fw-bold me-1">${st.location_code}</span>
                                    <span class="fw-semibold text-dark fs-12">${st.location_name}</span>
                                </td>
                                <td><span class="fs-12 text-dark font-monospace">${st.arrival_full}</span></td>
                                <td><span class="fs-12 text-dark font-monospace">${st.departure_full}</span></td>
                                <td class="text-center">
                                    <span class="badge bg-soft-info text-info fs-11 fw-bold">${st.duration_label}</span>
                                </td>
                                <td>
                                    <small class="text-muted" style="white-space: normal;">${st.status_notes || '-'}</small>
                                </td>
                                <td>
                                    ${st.action_by && st.action_by !== '-' ? `<span class="badge bg-soft-secondary text-secondary fs-11"><i class="ri-user-line me-1"></i>${st.action_by}</span>` : '<span class="text-muted">-</span>'}
                                </td>
                            </tr>
                        `;
                    });

                    stepsHtml += `
                                </tbody>
                            </table>
                        </div>
                    `;
                    $('#modalTrackingSteps').html(stepsHtml);
                }

                // Show Modal
                const modal = new bootstrap.Modal(document.getElementById('detailHistoryModal'));
                modal.show();
            });

            // Filter Handlers
            let reportSearchTimer;
            let lastReportSearch = $('#reportSearch').val() || '';
            $('#reportSearch').on('input', function() {
                const currentVal = $(this).val() || '';
                if (currentVal === lastReportSearch) return;
                lastReportSearch = currentVal;
                clearTimeout(reportSearchTimer);
                reportSearchTimer = setTimeout(function() {
                    loadReports(1);
                }, 400);
            });

            $('#reportLocation, #reportJenis, #reportStartDate, #reportEndDate').on('change', function() {
                loadReports(1);
            });

            $('#btnReportReset').on('click', function() {
                $('#reportSearch').val('');
                lastReportSearch = '';
                $('#reportLocation').val('');
                $('#reportJenis').val('');
                $('#reportStartDate').val('');
                $('#reportEndDate').val('');
                $('#reportPerPage').val('10');
                loadReports(1);
            });

            $('#btnExportHistoryExcel').on('click', async function() {
                const $btn = $(this);
                const $overlay = $('#exportLoadingOverlay');
                const params = new URLSearchParams();
                const search = ($('#reportSearch').val() || '').trim();
                const location = $('#reportLocation').val() || '';
                const jenis = $('#reportJenis').val() || '';
                const startDate = $('#reportStartDate').val() || '';
                const endDate = $('#reportEndDate').val() || '';

                if (search) params.append('search', search);
                if (location) params.append('target_location_id', location);
                if (jenis) params.append('jenis', jenis);
                if (startDate) params.append('start_date', startDate);
                if (endDate) params.append('end_date', endDate);

                const qs = params.toString();
                const exportUrl = "{{ route('vehicle.monitoring.history.export') }}" + (qs ? '?' + qs : '');

                $btn.prop('disabled', true);
                $overlay.removeClass('d-none');

                try {
                    const response = await fetch(exportUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }

                    const disposition = response.headers.get('Content-Disposition') || '';
                    const match = disposition.match(/filename\*?=(?:UTF-8'')?["']?([^"';\n]+)["']?/i);
                    const fileName = match ? decodeURIComponent(match[1]) : 'Report_Vehicle_Duration.xlsx';

                    const blob = await response.blob();
                    const blobUrl = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = fileName;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    window.URL.revokeObjectURL(blobUrl);
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Export Excel',
                        text: 'Terjadi kesalahan saat menyiapkan file Excel. Silakan coba lagi.',
                    });
                } finally {
                    $overlay.addClass('d-none');
                    $btn.prop('disabled', false);
                }
            });

            // Initial load
            loadReports(1);
        });
    </script>
@endsection
