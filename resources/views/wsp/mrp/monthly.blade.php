@extends('layouts.app')

@section('title', '| PR MRP & Evaluasi Reservasi 3 Bulan')

@section('styles')
    <style>
        #modalSendEmail .select2-container--bootstrap-5 .select2-selection {
            border-color: var(--vz-border-color, #ced4da) !important;
            box-shadow: none !important;
            min-height: 31px;
            padding: 0.25rem 0.5rem;
            font-size: 0.8125rem;
        }

        #modalSendEmail .select2-container--bootstrap-5.select2-container--focus .select2-selection,
        #modalSendEmail .select2-container--bootstrap-5.select2-container--open .select2-selection,
        #modalSendEmail .select2-container--bootstrap-5 .select2-dropdown,
        #modalSendEmail .select2-container--bootstrap-5 .select2-search__field,
        #modalSendEmail .select2-container--bootstrap-5 .select2-search__field:focus {
            border-color: var(--vz-border-color, #ced4da) !important;
            box-shadow: none !important;
            outline: none !important;
        }

        #modalSendEmail .select2-container--bootstrap-5 .select2-dropdown .select2-results__option {
            font-size: 0.8125rem;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="mb-sm-0 font-size-18 fw-bold">PR MRP & Evaluasi Reservasi 3 Bulan</h4>
                            <small class="text-muted">Import Data Reservasi SAP GI & Data Purchasing Requisition
                                (Gambar 3)</small>
                        </div>
                        <div class="page-title-right d-flex gap-2">
                            <button class="btn btn-outline-danger btn-sm" id="btnOpenEmailModal">
                                <i class="mdi mdi-email-alert-outline me-1"></i> Email ke User (Need Review)
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Tabs -->
            <ul class="nav nav-tabs nav-tabs-custom nav-success mb-3" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active fw-semibold" data-bs-toggle="tab" href="#tabReservasi" role="tab"
                        id="navTabReservasi">
                        <i class="mdi mdi-calendar-clock me-1"></i> Reservasi 3 Bulan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabPrMrp" role="tab" id="navTabPrMrp">
                        <i class="mdi mdi-file-document-edit-outline me-1"></i> Data PR MRP
                    </a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content">
                <!-- ========================================== -->
                <!-- TAB 1: RESERVASI 3 BULAN (GAMBAR 2)       -->
                <!-- ========================================== -->
                <div class="tab-pane active" id="tabReservasi" role="tabpanel">
                    <!-- Actions & Filter Bar Reservasi -->
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body py-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-semibold">Pencarian Material / Mat Doc / Cost Ctr</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i class="mdi mdi-magnify"></i></span>
                                        <input type="text" id="filterResSearch" class="form-control"
                                            placeholder="Cari Material / Mat. Doc / Cost Ctr...">
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-semibold">MvT</label>
                                    <select id="filterResMvt" class="form-select form-select-sm">
                                        <option value="">Semua MvT</option>
                                        <option value="201">201 (GI Cost Center)</option>
                                        <option value="261">261 (GI Order / WO)</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-semibold">Mode Data</label>
                                    <select id="filterResPeriodMode" class="form-select form-select-sm">
                                        <option value="rolling_3m" selected>3 Bulan Terakhir (Aktif)</option>
                                        <option value="all">Semua Histori</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-semibold">Dari Tanggal</label>
                                    <input type="date" id="filterResDateFrom" class="form-control form-control-sm">
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-semibold">Sampai Tanggal</label>
                                    <input type="date" id="filterResDateTo" class="form-control form-control-sm">
                                </div>
                                <div class="col-lg-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top mt-2">
                                    <div class="small text-muted" id="resWindowInfo">
                                        <i class="mdi mdi-calendar-range me-1 text-success"></i>Memuat periode evaluasi 3 bulan...
                                    </div>
                                    <div class="dropdown">
                                        <button type="button"
                                            class="btn btn-success btn-sm fw-semibold rounded-3 px-3 d-inline-flex align-items-center gap-1"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="mdi mdi-dots-vertical"></i> Actions <i class="mdi mdi-chevron-down"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 py-2"
                                            style="min-width: 220px;">
                                            <li>
                                                <button type="button"
                                                    class="dropdown-item d-flex align-items-center gap-2 py-2 fw-medium"
                                                    id="btnOpenUploadResModal">
                                                    <i class="mdi mdi-cloud-upload text-success fs-16"></i> Upload Reservasi 3 Bulan
                                                </button>
                                            </li>
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2 py-2"
                                                    href="{{ route('stock.mrp.reservation.template') }}">
                                                    <i class="mdi mdi-download text-secondary fs-16"></i> Template Reservasi
                                                </a>
                                            </li>
                                            <li>
                                                <hr class="dropdown-divider my-1">
                                            </li>
                                            <li>
                                                <button type="button"
                                                    class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger fw-medium"
                                                    id="btnClearReservations">
                                                    <i class="mdi mdi-trash-can-outline fs-16"></i> Kosongkan Data
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Table Data Reservasi -->
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0 text-center"
                                    style="font-size: 0.85rem;" id="tableReservasi">
                                    <thead class="table-light">
                                        <tr class="text-nowrap fw-bold" style="border-bottom: 2px solid #ced4da;">
                                            <th style="width: 45px;">No</th>
                                            <th style="width: 110px;">Material</th>
                                            <th style="width: 60px;">MvT</th>
                                            <th style="width: 80px;">Time</th>
                                            <th style="width: 95px;">Entry Date</th>
                                            <th style="width: 95px;">Pstng Date</th>
                                            <th style="width: 85px;">Quantity</th>
                                            <th style="width: 60px;">EUn</th>
                                            <th style="width: 110px;">Mat. Doc.</th>
                                            <th class="text-start" style="min-width: 220px;">Material Description</th>
                                            <th class="text-start" style="width: 150px;">Movement Type Text</th>
                                            <th style="width: 110px;">Order</th>
                                            <th style="width: 90px;">Cost Ctr</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyReservasi">
                                        <tr>
                                            <td colspan="13" class="text-center py-4 text-muted">
                                                <div class="spinner-border spinner-border-sm text-success me-2"
                                                    role="status"></div>
                                                Memuat data reservasi 3 bulan...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center p-3 border-top"
                                id="paginationWrapperRes">
                                <div class="small text-muted" id="paginationInfoRes">Menampilkan 0 data</div>
                                <ul class="pagination pagination-sm mb-0" id="paginationLinksRes"></ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- TAB 2: DATA PR MRP             -->
                <!-- ========================================== -->
                <div class="tab-pane" id="tabPrMrp" role="tabpanel">
                    <!-- Actions & Filter Bar PR -->
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body py-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-4 col-md-6">
                                    <label class="form-label small fw-semibold">Pencarian Purch.Req. / Material / Short
                                        Text / PGr</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i class="mdi mdi-magnify"></i></span>
                                        <input type="text" id="filterPrSearch" class="form-control"
                                            placeholder="Cari No PR / Material / Deskripsi...">
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-semibold">Release Dari</label>
                                    <input type="date" id="filterPrDateFrom" class="form-control form-control-sm">
                                </div>
                                <div class="col-lg-2 col-md-3">
                                    <label class="form-label small fw-semibold">Sampai</label>
                                    <input type="date" id="filterPrDateTo" class="form-control form-control-sm">
                                </div>
                                <div class="col-lg-4 text-end d-flex justify-content-end">
                                    <div class="dropdown">
                                        <button type="button"
                                            class="btn btn-primary btn-sm fw-semibold rounded-3 px-3 d-inline-flex align-items-center gap-1"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="mdi mdi-dots-vertical"></i> Actions <i class="mdi mdi-chevron-down"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 py-2"
                                            style="min-width: 215px;">
                                            <li>
                                                <button type="button"
                                                    class="dropdown-item d-flex align-items-center gap-2 py-2 fw-medium"
                                                    id="btnOpenUploadPrModal">
                                                    <i class="mdi mdi-cloud-upload text-primary fs-16"></i> Upload Data PR MRP
                                                </button>
                                            </li>
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2 py-2"
                                                    href="{{ route('stock.mrp.pr.template') }}">
                                                    <i class="mdi mdi-download text-secondary fs-16"></i> Template PR MRP
                                                </a>
                                            </li>
                                            <li>
                                                <hr class="dropdown-divider my-1">
                                            </li>
                                            <li>
                                                <button type="button"
                                                    class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger fw-medium"
                                                    id="btnClearPrs">
                                                    <i class="mdi mdi-trash-can-outline fs-16"></i> Kosongkan Data
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Table Data PR MRP (Persis Format Gambar 3) -->
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0 text-center"
                                    style="font-size: 0.85rem;" id="tablePrMrp">
                                    <thead class="table-light">
                                        <tr class="text-nowrap fw-bold" style="border-bottom: 2px solid #ced4da;">
                                            <th style="width: 45px;">No</th>
                                            <th style="width: 100px;">Req. Date</th>
                                            <th style="width: 100px;">Release Dt</th>
                                            <th style="width: 130px;">Purch.Req.</th>
                                            <th style="width: 110px;">Material</th>
                                            <th class="text-start" style="min-width: 250px;">Short Text</th>
                                            <th style="width: 95px;">Quantity</th>
                                            <th style="width: 60px;">Un</th>
                                            <th style="width: 75px;">PGr</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyPrMrp">
                                        <tr>
                                            <td colspan="9" class="text-center py-4 text-muted">
                                                <div class="spinner-border spinner-border-sm text-primary me-2"
                                                    role="status"></div>
                                                Memuat data PR MRP...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center p-3 border-top"
                                id="paginationWrapperPr">
                                <div class="small text-muted" id="paginationInfoPr">Menampilkan 0 data</div>
                                <ul class="pagination pagination-sm mb-0" id="paginationLinksPr"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Upload Reservasi 3 Bulan (Gambar 2) -->
    <div class="modal fade" id="modalUploadRes" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fs-6"><i class="mdi mdi-calendar-clock me-1"></i> Upload Reservasi 3 Bulan
                        (Format Gambar 2)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <form id="formUploadRes" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="alert alert-success-subtle border border-success py-2 small mb-3">
                            <i class="mdi mdi-information me-1"></i>
                            Kolom file: <b>Material</b>, <b>MvT</b>, <b>Time</b>, <b>Entry Date</b>, <b>Pstng Date</b>,
                            <b>Quantity</b>, <b>EUn</b>, <b>Mat. Doc.</b>, <b>Material Description</b>, <b>Movement Type
                                Text</b>, <b>Order</b>, <b>Cost Ctr</b>.
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih File Excel / CSV <span
                                    class="text-danger">*</span></label>
                            <input type="file" name="file" class="form-control form-control-sm"
                                accept=".xlsx,.xls,.csv" required>
                            <div class="form-text small text-muted">Mendukung format .xlsx, .xls, .csv dari export SAP MB51
                                / GI.</div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <a href="{{ route('stock.mrp.reservation.template') }}"
                                class="btn btn-link btn-sm text-decoration-none p-0 text-success">
                                <i class="mdi mdi-download me-1"></i> Download Template Reservasi (Gambar 2)
                            </a>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success" id="btnSubmitUploadRes">
                            <i class="mdi mdi-cloud-upload me-1"></i> Upload & Perbarui Usage
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Upload Data PR MRP (Gambar 3) -->
    <div class="modal fade" id="modalUploadPr" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fs-6"><i class="mdi mdi-file-document-edit-outline me-1"></i> Upload Data PR
                        MRP (Format Gambar 3)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <form id="formUploadPr" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="alert alert-info py-2 small mb-3">
                            <i class="mdi mdi-information me-1"></i>
                            Kolom file: <b>Req. Date</b>, <b>Release Dt</b>, <b>Purch.Req.</b>, <b>Material</b>, <b>Short
                                Text</b>, <b>Quantity</b>, <b>Un</b>, <b>PGr</b>.
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih File Excel / CSV <span
                                    class="text-danger">*</span></label>
                            <input type="file" name="file" class="form-control form-control-sm"
                                accept=".xlsx,.xls,.csv" required>
                            <div class="form-text small text-muted">Mendukung file SAP ME5A / Purchase Requisition (.xlsx,
                                .xls, .csv).</div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <a href="{{ route('stock.mrp.pr.template') }}"
                                class="btn btn-link btn-sm text-decoration-none p-0">
                                <i class="mdi mdi-download me-1"></i> Download Template PR MRP (Gambar 3)
                            </a>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary" id="btnSubmitUploadPr">
                            <i class="mdi mdi-cloud-upload me-1"></i> Upload Data PR
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Kirim Email ke User (Need Review) -->
    <div class="modal fade" id="modalSendEmail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <form id="formSendEmail" class="modal-content border-0 shadow-lg">
                @csrf
                <div class="modal-header border-bottom py-3 bg-danger-subtle">
                    <div class="d-flex align-items-center gap-3 w-100 pe-2">
                        <div class="avatar-sm flex-shrink-0">
                            <span class="avatar-title bg-danger text-white rounded-3 fs-4">
                                <i class="mdi mdi-email-alert-outline"></i>
                            </span>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <h5 class="modal-title fs-6 fw-bold mb-0 text-danger">
                                Kirim Email Evaluasi MRP (Need Review)
                            </h5>
                            <p class="text-muted small mb-0">
                                Bandingkan Master MRP terhadap Data Reservasi 3 Bulan (Usage = 0) &amp; kirim notifikasi ke user terkait
                            </p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                        <!-- Status / Period Banner -->
                        <div id="emailResStatusBanner" class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                            <i class="mdi mdi-information-outline fs-5"></i>
                            <span>Memuat ringkasan data Master MRP &amp; Reservasi 3 Bulan...</span>
                        </div>

                        <!-- Step 1: Filter & Penerima Email -->
                        <div class="row g-3 mb-3">
                            <div class="col-lg-5">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="fw-bold small text-uppercase text-muted mb-2">
                                        1. Filter Item Need Review
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Departemen Pemilik MRP</label>
                                        <select id="emailFilterDept" class="form-select form-select-sm">
                                            <option value="">Semua Departemen</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label small fw-semibold mb-1">Cari MID / Deskripsi</label>
                                        <input type="text" id="emailFilterSearch" class="form-control form-control-sm"
                                            placeholder="Ketik MID atau nama material...">
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-7">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="fw-bold small text-uppercase text-muted mb-2">
                                        2. Penerima Email (User / Custom) <span class="text-danger">*</span>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-7">
                                            <select id="emailUserSelect" class="form-select form-select-sm" style="width: 100%;">
                                                <option value="">-- Cari Nama / Jabatan / Email User --</option>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="input-group input-group-sm">
                                                <input type="email" id="emailManualInput" class="form-control"
                                                    placeholder="Atau ketik email manual...">
                                                <button type="button" class="btn btn-outline-secondary" id="btnAddManualEmail">
                                                    <i class="mdi mdi-plus"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="small text-muted mb-1">Daftar Penerima Terpilih:</div>
                                    <div id="selectedEmailChips" class="d-flex flex-wrap gap-1 align-items-center p-2 border rounded bg-body-tertiary" style="min-height: 40px;">
                                        <span class="text-muted small fst-italic">Belum ada penerima email dipilih.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Pilih Item MRP Need Review -->
                        <div class="border rounded-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom bg-body-tertiary">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="checkAllNeedReview">
                                        <label class="form-check-label small fw-bold" for="checkAllNeedReview">
                                            Pilih Semua Item Tampil
                                        </label>
                                    </div>
                                    <span id="emailSelectedCount" class="badge bg-primary-subtle text-primary">0 Dipilih</span>
                                </div>
                                <span id="emailTotalNeedReviewBadge" class="badge bg-danger-subtle text-danger">Total Need Review: 0</span>
                            </div>
                            <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
                                    <thead class="table-light sticky-top">
                                        <tr class="text-nowrap">
                                            <th class="text-center" style="width: 40px;">#</th>
                                            <th style="width: 105px;">MID</th>
                                            <th>Material Description</th>
                                            <th style="width: 140px;">Dept / Bagian</th>
                                            <th class="text-end" style="width: 90px;">MRP / Bln</th>
                                            <th class="text-end" style="width: 95px;">MRP / 3 Bln</th>
                                            <th class="text-center" style="width: 105px;">Usage 3 Bln</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyNeedReviewItems">
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                Memuat daftar item Need Review...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Step 3: Catatan Opsional -->
                        <div>
                            <label class="form-label small fw-semibold mb-1">Catatan Tambahan untuk User (Opsional)</label>
                            <textarea id="emailCatatan" class="form-control form-control-sm" rows="2"
                                placeholder="Contoh: Mohon review item di atas sebelum cut-off PR bulan ini, apakah masih dibutuhkan atau dapat diajukan hapus/revisi MRP."></textarea>
                        </div>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold" id="btnSubmitSendEmail">
                        <i class="mdi mdi-send me-1"></i> Kirim Email Evaluasi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            function formatQty(val) {
                if (val === null || val === undefined || isNaN(val)) return '0';
                const num = parseFloat(val);
                return num % 1 === 0 ? num.toLocaleString('id-ID') : num.toLocaleString('id-ID', {
                    minimumFractionDigits: 1,
                    maximumFractionDigits: 3
                });
            }

            function formatDate(str) {
                if (!str) return '-';
                // Jika format YYYY-MM-DD
                if (str.length >= 10 && str.indexOf('-') === 4) {
                    const parts = str.substring(0, 10).split('-');
                    return `${parts[2]}.${parts[1]}.${parts[0]}`;
                }
                return str;
            }

            // ==========================================
            // 1. DATA RESERVASI 3 BULAN (GAMBAR 2)
            // ==========================================
            let currentResPage = 1;

            function loadReservationData(page = 1) {
                currentResPage = page;
                const search = $('#filterResSearch').val();
                const mvt = $('#filterResMvt').val();
                const periodMode = $('#filterResPeriodMode').val() || 'rolling_3m';
                const dateFrom = $('#filterResDateFrom').val();
                const dateTo = $('#filterResDateTo').val();

                $('#tbodyReservasi').html(
                    '<tr><td colspan="13" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat data reservasi...</td></tr>'
                );

                $.ajax({
                    url: "{{ route('stock.mrp.reservation.data') }}",
                    type: 'GET',
                    data: {
                        page: page,
                        search: search,
                        mvt: mvt,
                        period_mode: periodMode,
                        date_from: dateFrom,
                        date_to: dateTo
                    },
                    success: function(res) {
                        if (res.window) {
                            if (res.window.has_data) {
                                $('#resWindowInfo').html(
                                    `<i class="mdi mdi-calendar-check me-1 text-success"></i>Evaluasi 3 Bln Aktif: <b>${res.window.periode_label}</b> (${Number(res.window.window_rows).toLocaleString('id-ID')} baris) &bull; Total Histori: <b>${Number(res.window.total_rows).toLocaleString('id-ID')} baris</b>`
                                );
                            } else {
                                $('#resWindowInfo').html(
                                    '<i class="mdi mdi-calendar-alert me-1 text-warning"></i>Belum ada data reservasi tersimpan.'
                                );
                            }
                        }

                        if (!res.success || !res.data.data || res.data.data.length === 0) {
                            $('#tbodyReservasi').html(
                                '<tr><td colspan="13" class="text-center py-4 text-muted">Belum ada data reservasi yang diunggah. Silakan klik tombol <b>Upload Reservasi 3 Bulan</b> di atas.</td></tr>'
                            );
                            $('#paginationInfoRes').text('Menampilkan 0 data');
                            $('#paginationLinksRes').empty();
                            return;
                        }

                        let rows = '';
                        res.data.data.forEach((item, index) => {
                            const no = (res.data.current_page - 1) * res.data.per_page + (
                                index + 1);

                            rows += `
                                <tr>
                                    <td class="text-center text-muted fw-semibold">${no}</td>
                                    <td class="fw-bold font-monospace text-primary text-center">${item.material}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border font-monospace">${item.mvt || '-'}</span></td>
                                    <td class="text-center text-muted">${item.time || '-'}</td>
                                    <td class="text-center">${formatDate(item.entry_date)}</td>
                                    <td class="text-center">${formatDate(item.pstng_date)}</td>
                                    <td class="text-center fw-bold text-dark">${formatQty(item.quantity)}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">${item.eun || 'PCS'}</span></td>
                                    <td class="text-center font-monospace">${item.mat_doc || '-'}</td>
                                    <td class="text-start">
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 250px;" title="${item.material_description || '-'}">
                                            ${item.material_description || '-'}
                                        </div>
                                    </td>
                                    <td class="text-start small text-muted">${item.movement_type_text || '-'}</td>
                                    <td class="text-center font-monospace">${item.order_no || '-'}</td>
                                    <td class="text-center font-monospace text-muted">${item.cost_ctr || '-'}</td>
                                </tr>
                            `;
                        });

                        $('#tbodyReservasi').html(rows);
                        renderPaginationRes(res.data);
                    },
                    error: function() {
                        $('#tbodyReservasi').html(
                            '<tr><td colspan="13" class="text-center py-4 text-danger">Gagal memuat data reservasi.</td></tr>'
                        );
                    }
                });
            }

            function renderPaginationRes(p) {
                $('#paginationInfoRes').text(
                    `Menampilkan ${p.from || 0} s/d ${p.to || 0} dari total ${p.total || 0} data`);
                let html = '';

                if (p.prev_page_url) {
                    html +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${p.current_page - 1}">&laquo;</a></li>`;
                } else {
                    html += `<li class="page-item disabled"><span class="page-link">&laquo;</span></li>`;
                }

                for (let i = 1; i <= p.last_page; i++) {
                    if (i === p.current_page) {
                        html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                    } else if (i === 1 || i === p.last_page || Math.abs(i - p.current_page) <= 2) {
                        html +=
                            `<li class="page-item"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                    } else if (Math.abs(i - p.current_page) === 3) {
                        html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                }

                if (p.next_page_url) {
                    html +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${p.current_page + 1}">&raquo;</a></li>`;
                } else {
                    html += `<li class="page-item disabled"><span class="page-link">&raquo;</span></li>`;
                }

                $('#paginationLinksRes').html(html);
            }

            $(document).on('click', '#paginationLinksRes a', function(e) {
                e.preventDefault();
                const page = $(this).data('page');
                if (page) loadReservationData(page);
            });

            let lastResSearch = $('#filterResSearch').val() || '';
            $('#filterResSearch').on('input', function() {
                const currentVal = $(this).val() || '';
                if (currentVal === lastResSearch) return;
                lastResSearch = currentVal;
                clearTimeout(window.resSearchTimer);
                window.resSearchTimer = setTimeout(() => loadReservationData(1), 350);
            });

            $('#filterResMvt, #filterResPeriodMode, #filterResDateFrom, #filterResDateTo').on('change', function() {
                loadReservationData(1);
            });

            $('#btnOpenUploadResModal').on('click', function() {
                $('#formUploadRes')[0].reset();
                $('#modalUploadRes').modal('show');
            });

            $('#formUploadRes').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSubmitUploadRes');
                const formData = new FormData(this);

                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Mengunggah...');

                $.ajax({
                    url: "{{ route('stock.mrp.reservation.upload') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-cloud-upload me-1"></i> Upload & Perbarui Usage'
                        );
                        if (res.success) {
                            $('#modalUploadRes').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message,
                                confirmButtonColor: '#28a745'
                            });
                            loadReservationData(1);
                        } else {
                            Swal.fire('Perhatian', res.message, 'warning');
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-cloud-upload me-1"></i> Upload & Perbarui Usage'
                        );
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Gagal mengupload reservasi.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            });

            $('#btnClearReservations').on('click', function() {
                Swal.fire({
                    title: 'Kosongkan Data Reservasi?',
                    text: 'Seluruh riwayat reservasi yang diupload akan dihapus dan nilai Usage 3 Month pada Master MRP akan di-reset.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Kosongkan!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('stock.mrp.reservation.clear') }}",
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(res) {
                                Swal.fire('Berhasil', res.message, 'success');
                                loadReservationData(1);
                            },
                            error: function() {
                                Swal.fire('Gagal',
                                    'Terjadi kesalahan saat mengosongkan data.',
                                    'error');
                            }
                        });
                    }
                });
            });

            // ==========================================
            // 2. DATA PR MRP (GAMBAR 3)
            // ==========================================
            let currentPrPage = 1;

            function loadPrData(page = 1) {
                currentPrPage = page;
                const search = $('#filterPrSearch').val();
                const dateFrom = $('#filterPrDateFrom').val();
                const dateTo = $('#filterPrDateTo').val();

                $('#tbodyPrMrp').html(
                    '<tr><td colspan="9" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat data PR MRP...</td></tr>'
                );

                $.ajax({
                    url: "{{ route('stock.mrp.pr.data') }}",
                    type: 'GET',
                    data: {
                        page: page,
                        search: search,
                        date_from: dateFrom,
                        date_to: dateTo
                    },
                    success: function(res) {
                        if (!res.success || !res.data.data || res.data.data.length === 0) {
                            $('#tbodyPrMrp').html(
                                '<tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data PR MRP yang diunggah. Silakan klik tombol <b>Upload Data PR MRP</b> di atas.</td></tr>'
                            );
                            $('#paginationInfoPr').text('Menampilkan 0 data');
                            $('#paginationLinksPr').empty();
                            return;
                        }

                        let rows = '';
                        res.data.data.forEach((item, index) => {
                            const no = (res.data.current_page - 1) * res.data.per_page + (
                                index + 1);

                            rows += `
                                <tr>
                                    <td class="text-center text-muted fw-semibold">${no}</td>
                                    <td class="text-center">${formatDate(item.req_date)}</td>
                                    <td class="text-center">${formatDate(item.release_date)}</td>
                                    <td class="text-center fw-bold font-monospace text-primary">${item.purch_req}</td>
                                    <td class="text-center font-monospace">${item.material}</td>
                                    <td class="text-start">
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 280px;" title="${item.short_text || '-'}">
                                            ${item.short_text || '-'}
                                        </div>
                                    </td>
                                    <td class="text-center fw-bold text-dark fs-6">${formatQty(item.quantity)}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border">${item.un || 'PCS'}</span></td>
                                    <td class="text-center"><span class="badge bg-secondary-subtle text-secondary border font-monospace">${item.pgr || '-'}</span></td>
                                </tr>
                            `;
                        });

                        $('#tbodyPrMrp').html(rows);
                        renderPaginationPr(res.data);
                    },
                    error: function() {
                        $('#tbodyPrMrp').html(
                            '<tr><td colspan="9" class="text-center py-4 text-danger">Gagal memuat data PR MRP.</td></tr>'
                        );
                    }
                });
            }

            function renderPaginationPr(p) {
                $('#paginationInfoPr').text(
                    `Menampilkan ${p.from || 0} s/d ${p.to || 0} dari total ${p.total || 0} data`);
                let html = '';

                if (p.prev_page_url) {
                    html +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${p.current_page - 1}">&laquo;</a></li>`;
                } else {
                    html += `<li class="page-item disabled"><span class="page-link">&laquo;</span></li>`;
                }

                for (let i = 1; i <= p.last_page; i++) {
                    if (i === p.current_page) {
                        html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                    } else if (i === 1 || i === p.last_page || Math.abs(i - p.current_page) <= 2) {
                        html +=
                            `<li class="page-item"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                    } else if (Math.abs(i - p.current_page) === 3) {
                        html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                }

                if (p.next_page_url) {
                    html +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${p.current_page + 1}">&raquo;</a></li>`;
                } else {
                    html += `<li class="page-item disabled"><span class="page-link">&raquo;</span></li>`;
                }

                $('#paginationLinksPr').html(html);
            }

            $(document).on('click', '#paginationLinksPr a', function(e) {
                e.preventDefault();
                const page = $(this).data('page');
                if (page) loadPrData(page);
            });

            let lastPrSearch = $('#filterPrSearch').val() || '';
            $('#filterPrSearch').on('input', function() {
                const currentVal = $(this).val() || '';
                if (currentVal === lastPrSearch) return;
                lastPrSearch = currentVal;
                clearTimeout(window.prSearchTimer);
                window.prSearchTimer = setTimeout(() => loadPrData(1), 350);
            });

            $('#filterPrDateFrom, #filterPrDateTo').on('change', function() {
                loadPrData(1);
            });

            $('#btnOpenUploadPrModal').on('click', function() {
                $('#formUploadPr')[0].reset();
                $('#modalUploadPr').modal('show');
            });

            $('#formUploadPr').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSubmitUploadPr');
                const formData = new FormData(this);

                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Mengunggah...');

                $.ajax({
                    url: "{{ route('stock.mrp.pr.upload') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-cloud-upload me-1"></i> Upload Data PR');
                        if (res.success) {
                            $('#modalUploadPr').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message,
                                confirmButtonColor: '#3085d6'
                            });
                            loadPrData(1);
                        } else {
                            Swal.fire('Perhatian', res.message, 'warning');
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html(
                            '<i class="mdi mdi-cloud-upload me-1"></i> Upload Data PR');
                        const msg = xhr.responseJSON ? xhr.responseJSON.message :
                            'Gagal mengupload file PR.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            });

            $('#btnClearPrs').on('click', function() {
                Swal.fire({
                    title: 'Kosongkan Data PR MRP?',
                    text: 'Seluruh riwayat PR MRP yang diupload akan dihapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Kosongkan!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('stock.mrp.pr.clear') }}",
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(res) {
                                Swal.fire('Berhasil', res.message, 'success');
                                loadPrData(1);
                            },
                            error: function() {
                                Swal.fire('Gagal',
                                    'Terjadi kesalahan saat mengosongkan data PR.',
                                    'error');
                            }
                        });
                    }
                });
            });

            // Lazy load tab PR saat tab diklik pertama kali
            let prTabLoaded = false;
            $('#navTabPrMrp').on('shown.bs.tab', function() {
                if (!prTabLoaded) {
                    loadPrData(1);
                    prTabLoaded = true;
                }
            });

            // ==========================================
            // 3. EMAIL NEED REVIEW MODAL (MASTER vs RESERVASI)
            // ==========================================
            let nrAllItems = [];
            let nrAllUsers = [];
            let nrSelectedEmails = [];
            let nrSelectedIds = new Set();

            function esc(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function renderEmailChips() {
                const container = $('#selectedEmailChips');
                if (nrSelectedEmails.length === 0) {
                    container.html('<span class="text-muted small fst-italic">Belum ada penerima email dipilih.</span>');
                    return;
                }

                let html = '';
                nrSelectedEmails.forEach(email => {
                    html += `
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                            <span>${esc(email)}</span>
                            <button type="button" class="btn-close btn-close-sm ms-1 btnRemoveEmailChip" data-email="${esc(email)}" style="font-size: 0.6rem;" aria-label="Hapus"></button>
                        </span>
                    `;
                });
                container.html(html);
            }

            function addRecipientEmail(rawEmail) {
                const email = (rawEmail || '').trim().toLowerCase();
                if (!email) return;
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    Swal.fire('Format Email Salah', 'Masukkan alamat email yang valid.', 'warning');
                    return;
                }
                if (!nrSelectedEmails.includes(email)) {
                    nrSelectedEmails.push(email);
                    renderEmailChips();
                }
            }

            function matchUserDept(userDept, selectedDept) {
                if (!selectedDept) return true;
                const u = (userDept || '').toUpperCase().trim();
                const s = selectedDept.toUpperCase().trim();
                if (!u) return false;
                if (u === s || u.includes(s) || s.includes(u)) return true;

                const groups = [
                    ['WAREHOUSE', 'WRH', 'WSP', 'WFG', 'WRM', 'WCP'],
                    ['ENGINEERING', 'EPR', 'EUT'],
                    ['QUALITY', 'QC', 'QUALITY_CONTROL'],
                    ['PRODUKSI', 'PRD'],
                    ['HR', 'GA', 'HRG', 'HRD'],
                ];
                return groups.some(g => g.some(k => u.includes(k)) && g.some(k => s.includes(k)));
            }

            function initUserSelect2() {
                const $el = $('#emailUserSelect');
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                $el.select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalSendEmail'),
                    width: '100%',
                    placeholder: 'Cari nama, jabatan, atau email user...',
                    allowClear: true
                });
            }

            function renderUserDropdown() {
                const selectedDept = ($('#emailFilterDept').val() || '').toUpperCase();
                const filteredUsers = nrAllUsers
                    .filter(u => (u.jabatan || '').toLowerCase().trim() !== 'operator')
                    .filter(u => matchUserDept(u.departemen, selectedDept))
                    .sort((a, b) => (a.nama_lengkap || a.username || '').localeCompare(b.nama_lengkap || b.username || ''));

                let options = '<option value="">-- Cari Nama / Jabatan / Email User --</option>';
                filteredUsers.forEach(u => {
                    const name = u.nama_lengkap || u.username;
                    const jab = u.jabatan ? u.jabatan.replace(/_/g, ' ').toUpperCase() : '-';
                    const dept = u.departemen ? u.departemen.toUpperCase() : '-';
                    options += `<option value="${esc(u.email)}">${esc(name)} [${esc(jab)}] (${esc(dept)}) — ${esc(u.email)}</option>`;
                });
                $('#emailUserSelect').html(options);
                initUserSelect2();
                $('#emailUserSelect').val(null).trigger('change.select2');
            }

            function getFilteredNeedReviewItems() {
                const dept = ($('#emailFilterDept').val() || '').toUpperCase();
                const search = ($('#emailFilterSearch').val() || '').toLowerCase().trim();

                return nrAllItems.filter(item => {
                    if (dept && (item.departemen || '').toUpperCase() !== dept) return false;
                    if (search) {
                        const hay = `${item.mid || ''} ${item.deskripsi || ''}`.toLowerCase();
                        if (!hay.includes(search)) return false;
                    }
                    return true;
                });
            }

            function updateNeedReviewSelectionBadges(filteredItems) {
                const visibleIds = filteredItems.map(i => i.id);
                const visibleSelectedCount = visibleIds.filter(id => nrSelectedIds.has(id)).length;
                $('#emailSelectedCount').text(`${visibleSelectedCount} Dipilih`);
                $('#emailTotalNeedReviewBadge').text(`Total Need Review: ${filteredItems.length}`);

                const allVisibleChecked = visibleIds.length > 0 && visibleIds.every(id => nrSelectedIds.has(id));
                $('#checkAllNeedReview').prop('checked', allVisibleChecked);
            }

            function renderNeedReviewTable() {
                const filtered = getFilteredNeedReviewItems();
                const tbody = $('#tbodyNeedReviewItems');

                if (filtered.length === 0) {
                    tbody.html(`
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="mdi mdi-check-circle-outline text-success fs-3 d-block mb-1"></i>
                                Tidak ada item MRP berstatus <b>Need Review</b> untuk filter saat ini.
                            </td>
                        </tr>
                    `);
                    updateNeedReviewSelectionBadges(filtered);
                    return;
                }

                let rows = '';
                filtered.forEach(item => {
                    const checked = nrSelectedIds.has(item.id) ? 'checked' : '';
                    const bagianText = item.bagian
                        ? `<div class="text-muted" style="font-size: 0.72rem;">${esc(item.bagian.replace(/_/g, ' '))}</div>`
                        : '';
                    rows += `
                        <tr>
                            <td class="text-center">
                                <input class="form-check-input chkNeedReviewItem" type="checkbox" value="${item.id}" ${checked}>
                            </td>
                            <td class="font-monospace fw-bold text-primary">${esc(item.mid)}</td>
                            <td>
                                <div class="fw-semibold">${esc(item.deskripsi || '-')}</div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-body border">${esc(item.departemen || '-')}</span>
                                ${bagianText}
                            </td>
                            <td class="text-end fw-semibold">${formatQty(item.qty_mrp)} <small class="text-muted">${esc(item.uom)}</small></td>
                            <td class="text-end fw-semibold">${formatQty(item.qty_mrp_3m)} <small class="text-muted">${esc(item.uom)}</small></td>
                            <td class="text-center">
                                <span class="badge bg-danger-subtle text-danger fw-bold">${formatQty(item.usage_3m)} ${esc(item.uom)}</span>
                            </td>
                        </tr>
                    `;
                });

                tbody.html(rows);
                updateNeedReviewSelectionBadges(filtered);
            }

            function loadNeedReviewModalData() {
                $('#tbodyNeedReviewItems').html(
                    '<tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat data Master MRP &amp; Reservasi...</td></tr>'
                );

                $.ajax({
                    url: "{{ route('stock.mrp.monthly.need-review-items') }}",
                    type: 'GET',
                    success: function(res) {
                        if (!res.success) return;

                        nrAllItems = res.items || [];
                        nrAllUsers = res.users || [];
                        nrSelectedIds = new Set(nrAllItems.map(i => i.id));

                        // Status banner
                        const banner = $('#emailResStatusBanner');
                        if (res.has_reservation_data) {
                            banner.removeClass('alert-warning alert-danger').addClass('alert-info').html(`
                                <i class="mdi mdi-calendar-check fs-5"></i>
                                <div>
                                    Data Reservasi SAP aktif: <b>${esc(res.periode_label)}</b> (${res.reservation_rows} baris transaksi).
                                    Item di bawah memiliki <b>0 pemakaian reservasi</b> dan perlu direview oleh user.
                                </div>
                            `);
                        } else {
                            banner.removeClass('alert-info alert-danger').addClass('alert-warning').html(`
                                <i class="mdi mdi-alert-outline fs-5"></i>
                                <div>
                                    <b>Belum ada data Reservasi 3 Bulan diunggah.</b> Menampilkan item Master MRP yang saat ini memiliki <b>Usage 3 Bln = 0</b>.
                                    Disarankan upload data Reservasi 3 Bulan terlebih dahulu agar hasil evaluasi akurat.
                                </div>
                            `);
                        }

                        // Populate Departemen dropdown
                        let deptOptions = '<option value="">Semua Departemen</option>';
                        (res.departments || []).forEach(d => {
                            deptOptions += `<option value="${esc(d)}">${esc(d)}</option>`;
                        });
                        $('#emailFilterDept').html(deptOptions);

                        renderUserDropdown();
                        renderEmailChips();
                        renderNeedReviewTable();
                    },
                    error: function() {
                        $('#tbodyNeedReviewItems').html(
                            '<tr><td colspan="7" class="text-center py-4 text-danger">Gagal memuat data Need Review.</td></tr>'
                        );
                    }
                });
            }

            $('#btnOpenEmailModal').on('click', function() {
                $('#modalSendEmail').modal('show');
                loadNeedReviewModalData();
            });

            $('#emailFilterDept').on('change', function() {
                nrSelectedIds = new Set(getFilteredNeedReviewItems().map(i => i.id));
                renderUserDropdown();
                renderNeedReviewTable();
            });

            $('#emailFilterSearch').on('input', function() {
                renderNeedReviewTable();
            });

            $('#emailUserSelect').on('select2:select change', function() {
                const val = $(this).val();
                if (val) {
                    addRecipientEmail(val);
                    $(this).val(null).trigger('change.select2');
                }
            });

            $('#btnAddManualEmail').on('click', function() {
                const input = $('#emailManualInput');
                addRecipientEmail(input.val());
                input.val('');
            });

            $('#emailManualInput').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    addRecipientEmail($(this).val());
                    $(this).val('');
                }
            });

            $(document).on('click', '.btnRemoveEmailChip', function() {
                const emailToRemove = $(this).data('email');
                nrSelectedEmails = nrSelectedEmails.filter(e => e !== emailToRemove);
                renderEmailChips();
            });

            $(document).on('change', '.chkNeedReviewItem', function() {
                const id = parseInt($(this).val(), 10);
                if ($(this).is(':checked')) {
                    nrSelectedIds.add(id);
                } else {
                    nrSelectedIds.delete(id);
                }
                updateNeedReviewSelectionBadges(getFilteredNeedReviewItems());
            });

            $('#checkAllNeedReview').on('change', function() {
                const checked = $(this).is(':checked');
                const filtered = getFilteredNeedReviewItems();
                filtered.forEach(item => {
                    if (checked) nrSelectedIds.add(item.id);
                    else nrSelectedIds.delete(item.id);
                });
                renderNeedReviewTable();
            });

            $('#formSendEmail').on('submit', function(e) {
                e.preventDefault();

                const selectedVisibleIds = getFilteredNeedReviewItems()
                    .filter(i => nrSelectedIds.has(i.id))
                    .map(i => i.id);

                if (nrSelectedEmails.length === 0) {
                    Swal.fire('Penerima Kosong', 'Pilih atau masukkan minimal 1 alamat email penerima.', 'warning');
                    return;
                }
                if (selectedVisibleIds.length === 0) {
                    Swal.fire('Item Kosong', 'Pilih minimal 1 item MRP Need Review untuk dikirim.', 'warning');
                    return;
                }

                const btn = $('#btnSubmitSendEmail');
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengirim Email...');

                $.ajax({
                    url: "{{ route('stock.mrp.monthly.send-email') }}",
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        emails: nrSelectedEmails,
                        master_ids: selectedVisibleIds,
                        departemen: $('#emailFilterDept').val(),
                        catatan: $('#emailCatatan').val()
                    },
                    success: function(res) {
                        btn.prop('disabled', false).html('<i class="mdi mdi-send me-1"></i> Kirim Email Evaluasi');
                        if (res.success) {
                            $('#modalSendEmail').modal('hide');
                            Swal.fire('Terkirim!', res.message, 'success');
                        } else {
                            Swal.fire('Perhatian', res.message || 'Gagal mengirim email.', 'warning');
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).html('<i class="mdi mdi-send me-1"></i> Kirim Email Evaluasi');
                        const msg = xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : 'Terjadi kesalahan saat mengirim email.';
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            });

            // Auto-open modal jika diarahkan dari Master MRP (?open_email=1)
            if (new URLSearchParams(window.location.search).get('open_email') === '1') {
                $('#modalSendEmail').modal('show');
                loadNeedReviewModalData();
            }

            // Inisialisasi Reservasi Tab awal
            loadReservationData(1);
        });
    </script>
@endsection
