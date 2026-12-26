@extends('layouts.app')

@section('title', '| PR Approval')

@section('styles')
    <style>
        .signature-canvas {
            width: 100%;
            height: 200px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background-color: #f8f9fa;
        }

        .badge-soft-warning {
            background-color: #fff3cd;
            color: #856404;
        }

        .badge-soft-success {
            background-color: #d4edda;
            color: #155724;
        }

        .badge-soft-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .badge-soft-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        /* Checkbox Checklist Styling (Enlarged & Prominent Border) */
        .check-item,
        .check-sub-item,
        #checkAllItems,
        #checkAllTable {
            width: 1.35rem !important;
            height: 1.35rem !important;
            border: 2px solid #495057 !important;
            border-radius: 4px !important;
            cursor: pointer !important;
            margin: 0 !important;
            float: none !important;
            transition: all 0.15s ease-in-out !important;
            vertical-align: middle !important;
        }

        .check-item:hover,
        .check-sub-item:hover,
        #checkAllItems:hover,
        #checkAllTable:hover {
            border-color: #0d6efd !important;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.18) !important;
        }

        .check-item:focus,
        .check-sub-item:focus,
        #checkAllItems:focus,
        #checkAllTable:focus {
            border-color: #0d6efd !important;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.25) !important;
        }

        .check-item:checked,
        .check-sub-item:checked,
        #checkAllItems:checked,
        #checkAllTable:checked {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
        }

        [data-layout-mode="dark"] .check-item,
        [data-layout-mode="dark"] .check-sub-item,
        [data-layout-mode="dark"] #checkAllItems,
        [data-layout-mode="dark"] #checkAllTable {
            border-color: #878a99 !important;
            background-color: #212529 !important;
        }

        [data-layout-mode="dark"] .check-item:checked,
        [data-layout-mode="dark"] .check-sub-item:checked,
        [data-layout-mode="dark"] #checkAllItems:checked,
        [data-layout-mode="dark"] #checkAllTable:checked {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
        }

        /* Center checkboxes in tables */
        .table .form-check {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: auto;
            padding-left: 0;
            margin-bottom: 0;
        }

        .item-check-col {
            text-align: center;
            vertical-align: middle;
            width: 48px;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="page-header mb-3" data-aos="fade-down">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h3 class="fw-bold fs-3">Purchase Requisition Approval</h3>
                        <p class="fw-normal fs-6 text-muted">Halaman persetujuan PR secara masal</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <button class="btn btn-outline-primary" id="btnRefresh">
                            <i class="mdi mdi-refresh me-1"></i> Refresh
                        </button>
                    </div>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="card mb-3 shadow-sm border-0" data-aos="fade-up">
                <div class="card-body py-3">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <div class="flex-grow-1">
                            <div class="input-group" style="max-width: 300px;">
                                <span class="input-group-text bg-transparent border-end-0">
                                    <i class="mdi mdi-magnify"></i>
                                </span>
                                <input type="text" class="form-control border-start-0" id="searchInput"
                                    placeholder="Cari User / No Doc / Jenis / No IO...">
                            </div>
                        </div>
                        <div class="bulk-actions-wrapper d-flex align-items-center gap-2">
                            <button class="btn btn-outline-secondary" id="btnSelectAll">
                                <i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i> Pilih Semua
                            </button>
                            <div class="bulk-actions d-none">
                                <span class="mx-2 text-muted small selected-count">0 terpilih</span>
                                <button class="btn btn-success" id="btnBulkApprove">
                                    <i class="mdi mdi-check-all me-1"></i> Approve Masal
                                </button>
                                <button class="btn btn-danger" id="btnBulkReject">
                                    <i class="mdi mdi-close-circle me-1"></i> Reject Masal
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            @php
                $user = Auth::user();
                $isSupervisor = $user->jabatan === 'supervisor';
                $isDeptHead = $user->jabatan === 'dept_head';
                $isWarehouseHead = $isDeptHead && $user->departemen === 'warehouse';
                $isForeman =
                    ($user->jabatan === 'foreman' && $user->bagian === 'warehouse_sparepart') ||
                    $user->hasRole('level_5_pr');
                $firstTab = true;
            @endphp
            @if ($isSupervisor || $isDeptHead || $isWarehouseHead || $isForeman)
                <ul class="nav nav-pills nav-justified mb-3 shadow-sm rounded bg-white p-1" id="approvalTabs" role="tablist"
                    data-aos="fade-up">

                    @if ($isSupervisor)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $firstTab ? 'active' : '' }} py-2" id="tab-level-2" data-level="2"
                                data-bs-toggle="pill" type="button" role="tab">
                                <i class="mdi mdi-account-star me-1"></i> Supervisor User (Level 2)
                                <span class="badge bg-danger ms-2 count-level-2">0</span>
                            </button>
                        </li>
                        @php $firstTab = false; @endphp
                    @endif

                    @if ($isDeptHead)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $firstTab ? 'active' : '' }} py-2" id="tab-level-3" data-level="3"
                                data-bs-toggle="pill" type="button" role="tab">
                                <i class="mdi mdi-account-tie me-1"></i> Manager User (Level 3)
                                <span class="badge bg-danger ms-2 count-level-3">0</span>
                            </button>
                        </li>
                        @php $firstTab = false; @endphp
                    @endif

                    @if ($isWarehouseHead)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $firstTab ? 'active' : '' }} py-2" id="tab-level-4" data-level="4"
                                data-bs-toggle="pill" type="button" role="tab">
                                <i class="mdi mdi-warehouse me-1"></i> Manager Warehouse (Level 4)
                                <span class="badge bg-danger ms-2 count-level-4">0</span>
                            </button>
                        </li>
                        @php $firstTab = false; @endphp
                    @endif

                    @if ($isForeman)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ $firstTab ? 'active' : '' }} py-2" id="tab-level-5" data-level="5"
                                data-bs-toggle="pill" type="button" role="tab">
                                <i class="mdi mdi-account-hard-hat me-1"></i> Foreman WSP (Level 5)
                                <span class="badge bg-danger ms-2 count-level-5">0</span>
                            </button>
                        </li>
                        @php $firstTab = false; @endphp
                    @endif
                </ul>
            @endif

            <!-- Table Card -->
            <div class="card shadow-sm border-0" data-aos="fade-up">
                <div class="card-body">
                    <div class="alert alert-info py-2 px-3 w-100" role="alert">
                        <small>
                            <i class="ri-information-line me-1"></i>
                            Klik <b> detail</b> untuk cheklist item yang ingin di-approve/reject. Jika tidak ada item yang
                            dipilih,
                            maka semua item akan diproses sesuai pilihan approve/reject.
                        </small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="approvalTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 48px;" class="text-center" id="colHeaderCheck">
                                        <span id="headerColNo">NO</span>
                                        <div class="form-check d-none" id="headerColCheckWrapper">
                                            <input class="form-check-input" type="checkbox" id="checkAllTable"
                                                title="Pilih Semua">
                                        </div>
                                    </th>
                                    <th>PR Date</th>
                                    <th>No Doc</th>
                                    <th>Requested By</th>
                                    <th>Department</th>
                                    <th>Jenis PR</th>
                                    <th>Role Approval</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody">
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <p class="mt-2 mb-0 text-muted">Memuat data persetujuan...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail -->
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Detail Purchase Requisition</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="detailContent">
                        <!-- Dynamic Content -->
                    </div>

                    <div class="alert alert-info d-none mt-3" id="level5AlertInfo">
                        <i class="mdi mdi-information-outline me-2"></i>
                        Pilih item PR yang akan dinaikkan untuk No PR saat ini. Item yang <b>tidak dicentang akan tetap
                            berstatus Outstanding</b> dan dapat dilanjutkan pada proses konfirmasi berikutnya.
                    </div>

                    <div class="mt-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold mb-0"><i class="mdi mdi-format-list-bulleted me-2"></i>Daftar Item</h6>
                                <span class="badge bg-secondary font-size-12" id="detailTotalItemBadge">0 Item</span>
                            </div>
                            <div id="batchControlButtons" class="d-flex flex-wrap align-items-center gap-2"></div>
                        </div>
                        <div id="detailItemsContainer">
                            <!-- Container chunk per 10 item (bisa di-collapse & bisa dicentang satu-satu) -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <div id="detailActionButtons">
                        <button type="button" class="btn btn-danger btn-reject-single">Reject</button>
                        <button type="button" class="btn btn-success btn-approve-single">Approve</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Action (Signature & Comment) -->
    <div class="modal fade" id="modalAction" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="actionModalTitle">Persetujuan PR</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="actionSummaryInfo" class="alert alert-info py-2 px-3 mb-3 d-none"></div>
                    <form id="formAction">
                        <div class="mb-3 d-none" id="noPrWrapper">
                            <label class="form-label fw-bold">No PR <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="actionNoPr" placeholder="Masukkan No PR...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Catatan / Alasan</label>
                            <textarea class="form-control" id="actionComment" rows="3" placeholder="Alasan..."></textarea>
                        </div>
                        <div class="mb-0" id="signatureWrapper">
                            <label class="form-label fw-bold d-block mb-2">Tanda Tangan Digital</label>
                            @if ($signature)
                                @php
                                    $sigPath = $signature->signature;
                                    if (
                                        !Str::startsWith($sigPath, 'storage/') &&
                                        !Str::startsWith($sigPath, 'http') &&
                                        !Str::startsWith($sigPath, '/storage/')
                                    ) {
                                        $sigPath = 'storage/' . $sigPath;
                                    }
                                @endphp
                                <div class="d-flex gap-3 mb-3 pb-2 border-bottom">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="signature_option"
                                            id="sigOptionStored" value="stored" checked>
                                        <label class="form-check-label fw-semibold" for="sigOptionStored"
                                            style="cursor: pointer;">
                                            Gunakan Tanda Tangan Terdaftar
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="signature_option"
                                            id="sigOptionNew" value="new">
                                        <label class="form-check-label fw-semibold" for="sigOptionNew"
                                            style="cursor: pointer;">
                                            Buat Tanda Tangan Baru
                                        </label>
                                    </div>
                                </div>

                                <div id="storedSignatureContainer" class="border rounded p-3 text-center bg-light mb-2">
                                    <p class="small text-muted mb-2">Tanda tangan terdaftar yang akan digunakan:</p>
                                    <img src="{{ asset($sigPath) }}" alt="Signature"
                                        style="max-height: 150px; width: auto;">
                                </div>

                                <div id="newSignatureContainer" class="d-none">
                                    <canvas id="signaturePad" class="signature-canvas"></canvas>
                                    <div class="mt-2 d-flex justify-content-between align-items-center">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="updateSignatureCheckbox"
                                                value="1" checked>
                                            <label class="form-check-label small text-muted" for="updateSignatureCheckbox"
                                                style="cursor: pointer;">
                                                Update tanda tangan terdaftar saya
                                            </label>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger" id="clearSignature">
                                            <i class="mdi mdi-eraser me-1"></i> Bersihkan
                                        </button>
                                    </div>
                                </div>
                                <input type="hidden" id="useStoredSignature" value="1">
                            @else
                                <canvas id="signaturePad" class="signature-canvas"></canvas>
                                <div class="mt-2 d-flex justify-content-between align-items-center">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="updateSignatureCheckbox"
                                            value="1" checked>
                                        <label class="form-check-label small text-muted" for="updateSignatureCheckbox"
                                            style="cursor: pointer;">
                                            Simpan sebagai tanda tangan default
                                        </label>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" id="clearSignature">
                                        <i class="mdi mdi-eraser me-1"></i> Bersihkan
                                    </button>
                                </div>
                                <input type="hidden" id="useStoredSignature" value="0">
                            @endif
                        </div>
                    </form>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="btnSubmitAction">Proses</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
        $(document).ready(function() {
            let allPending = [];
            let selectedIds = [];
            let currentAction = ''; // 'approved' or 'rejected'
            let signaturePad;
            const hasStoredSignature = {{ $signature ? 'true' : 'false' }};
            const isLevel5Role = {{ $isForeman ? 'true' : 'false' }};

            // Initialize Signature Pad
            const canvas = document.getElementById('signaturePad');
            if (canvas) {
                signaturePad = new SignaturePad(canvas);

                function resizeCanvas() {
                    const ratio = Math.max(window.devicePixelRatio || 1, 1);
                    canvas.width = canvas.offsetWidth * ratio;
                    canvas.height = canvas.offsetHeight * ratio;
                    canvas.getContext("2d").scale(ratio, ratio);
                    signaturePad.clear();
                }

                window.onresize = resizeCanvas;

                $('#modalAction').on('shown.bs.modal', function() {
                    if (currentAction === 'approved') {
                        if (!hasStoredSignature || $('input[name="signature_option"]:checked').val() ===
                            'new') {
                            resizeCanvas();
                        }
                    }
                });
            }

            // Handle active tab from query parameter 'level'
            const urlParams = new URLSearchParams(window.location.search);
            const targetLevel = urlParams.get('level');
            if (targetLevel) {
                const targetTab = $(`#approvalTabs button[data-level="${targetLevel}"]`);
                if (targetTab.length > 0) {
                    $('#approvalTabs button').removeClass('active');
                    targetTab.addClass('active');
                    try {
                        const tabTrigger = new bootstrap.Tab(targetTab[0]);
                        tabTrigger.show();
                    } catch (e) {
                        console.error('Bootstrap tab trigger failed:', e);
                    }
                }
            }

            let currentFilterLevel = $('#approvalTabs button.active').data('level') || 2;

            $('#approvalTabs button').on('shown.bs.tab', function(e) {
                currentFilterLevel = $(e.target).data('level');
                const val = $('#searchInput').val().toLowerCase();
                filterAndRender(val);
            });

            loadData();

            function loadData() {
                $.ajax({
                    url: "{{ url('api/purchase-requesition/pending-approvals') }}",
                    type: "GET",
                    success: function(res) {
                        if (res.success) {
                            allPending = res.data;
                            updateTabCounts(allPending);
                            filterAndRender($('#searchInput').val().toLowerCase());
                        }
                    },
                    error: function() {
                        $('#tableBody').html(
                            '<tr><td colspan="8" class="text-center text-danger">Gagal memuat data.</td></tr>'
                        );
                    }
                });
            }

            function updateTabCounts(data) {
                const userId = {{ Auth::id() }};

                const count2 = data.filter(pr => {
                    const myApp = pr.approval.find(a => a.approver_id == userId && a.status === 'pending');
                    return myApp && myApp.level == 2;
                }).length;

                const count3 = data.filter(pr => {
                    const myApp = pr.approval.find(a => a.approver_id == userId && a.status === 'pending');
                    return myApp && myApp.level == 3;
                }).length;

                const count4 = data.filter(pr => {
                    const myApp = pr.approval.find(a => a.approver_id == userId && a.status === 'pending');
                    return myApp && myApp.level == 4;
                }).length;

                const count5 = data.filter(pr => {
                    const myApp = pr.approval.find(a => (a.approver_id == userId || (isLevel5Role && a
                        .level == 5)) && a.status === 'pending');
                    return myApp && myApp.level == 5;
                }).length;

                $('.count-level-2').text(count2);
                $('.count-level-3').text(count3);
                $('.count-level-4').text(count4);
                $('.count-level-5').text(count5);
            }

            function filterAndRender(searchTerm) {
                const filtered = allPending.filter(pr =>
                    ((pr.no_doc && pr.no_doc.toLowerCase().includes(searchTerm)) ||
                        (pr.requested_by && pr.requested_by.toLowerCase().includes(searchTerm)) ||
                        (pr.department && pr.department.toLowerCase().includes(searchTerm)) ||
                        (pr.jenis && pr.jenis.toLowerCase().includes(searchTerm)) ||
                        (pr.detail_jenis && pr.detail_jenis.toLowerCase().includes(searchTerm)) ||
                        (pr.no_io && pr.no_io.toLowerCase().includes(searchTerm)) ||
                        (pr.hal && pr.hal.toLowerCase().includes(searchTerm)))
                );
                renderTable(filtered);
            }

            function renderTable(data) {
                const tbody = $('#tableBody');
                tbody.empty();
                selectedIds = [];
                updateBulkUI();

                const userId = {{ Auth::id() }};
                const filteredByLevel = data.filter(pr => {
                    const myApp = pr.approval.find(a => (a.approver_id == userId || (isLevel5Role && a
                        .level == 5)) && a.status === 'pending');
                    return myApp && myApp.level == currentFilterLevel;
                });

                // Prioritaskan dokumen berstatus 'partial' agar selalu muncul di paling atas
                filteredByLevel.sort((a, b) => {
                    const aIsPartial = a.status === 'partial' ? 1 : 0;
                    const bIsPartial = b.status === 'partial' ? 1 : 0;
                    if (aIsPartial !== bIsPartial) {
                        return bIsPartial - aIsPartial;
                    }
                    return (b.id || 0) - (a.id || 0);
                });

                if (filteredByLevel.length === 0) {
                    tbody.html(
                        `<tr><td colspan="8" class="text-center py-5 text-muted">Tidak ada PR yang menunggu persetujuan Anda di Level ${currentFilterLevel}.</td></tr>`
                    );
                    return;
                }

                filteredByLevel.forEach((pr, idx) => {
                    const myApproval = pr.approval.find(a => (a.approver_id == userId || (isLevel5Role && a
                        .level == 5)) && a.status === 'pending');
                    const roleName = myApproval ? myApproval.role : '-';
                    const isLevel5 = currentFilterLevel == 5;
                    const isPartial = pr.status === 'partial';
                    const approveText = isLevel5 ? 'Confirm' : 'Approve';
                    const jenisBadge = pr.jenis === 'Jasa' ?
                        '<span class="badge badge-soft-warning">Jasa</span>' :
                        '<span class="badge badge-soft-primary">Barang</span>';

                    let checkboxOrIndex = `
                        <div class="form-check">
                            <input class="form-check-input check-item" type="checkbox" value="${pr.id}">
                        </div>
                    `;
                    if (isLevel5) {
                        checkboxOrIndex = idx + 1;
                    }

                    let partialBadge = '';
                    if (isLevel5 && pr.items && pr.items.length > 0) {
                        const prItems = pr.items.filter(i => i.jenis === 'pr');
                        const doneCount = prItems.filter(i => i.status === true || i.status === 1).length;
                        const pendingCount = prItems.filter(i => i.status === null || i.status ===
                            undefined).length;
                        if (pr.status === 'partial' || doneCount > 0) {
                            partialBadge = `
                                <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                    <span class="badge badge-soft-warning font-size-11">
                                        <i class="mdi mdi-progress-clock me-1"></i>Partial
                                    </span>
                                    <span class="badge badge-soft-success font-size-11">${doneCount} Naik PR</span>
                                    <span class="badge badge-soft-danger font-size-11">${pendingCount} Outstanding</span>
                                </div>
                            `;
                        }
                    }

                    const rejectBtn = !isLevel5 ? `
                            <button class="btn btn-sm btn-danger btn-action-row" data-id="${pr.id}" data-action="rejected">
                                <i class="mdi mdi-close me-1"></i> Reject
                            </button>
                        ` : '';

                    const actionsWspBtn = isLevel5 ? `
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false">
                                    <i class="mdi mdi-content-copy me-1"></i> Actions WSP
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="javascript:void(0)" onclick="copyFormatted(${pr.id})">
                                            <i class="mdi mdi-content-copy text-primary me-1"></i> Copy Data (SAP)
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="javascript:void(0)" onclick="copyKeteranganPR(${pr.id})">
                                            <i class="mdi mdi-content-copy text-success me-1"></i> Copy Keterangan
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        ` : '';

                    const rowBgStyle = isPartial ? 'style="background-color: rgba(255, 193, 7, 0.06);"' : '';

                    tbody.append(`
                        <tr ${rowBgStyle}>
                            <td class="text-center">${checkboxOrIndex}</td>
                            <td>${pr.pr_date}</td>
                            <td>
                                <span class="fw-bold text-primary">${pr.no_doc}</span>
                                ${partialBadge}
                            </td>
                            <td>${pr.requested_by}</td>
                            <td><span class="badge badge-soft-info">${(pr.department ?? '').replace(/_/g, ' ').toUpperCase()}</span></td>
                            <td>${jenisBadge}</td>
                            <td><span class="badge badge-soft-warning">${roleName}</span></td>
                            <td class="text-center">
                            <div class="d-flex gap-1 justify-content-center">
                                <button class="btn btn-sm btn-outline-primary btn-detail-row" data-id="${pr.id}">
                                    <i class="mdi mdi-eye me-1"></i> Detail
                                </button>
                                <button class="btn btn-sm btn-success btn-action-row" data-id="${pr.id}" data-action="approved">
                                    <i class="mdi mdi-check me-1"></i> ${approveText}
                                </button>
                                ${actionsWspBtn}
                                ${rejectBtn}
                            </div>
                        </td>
                    </tr>   
                `);
                });
            }

            // Checkbox Logic
            $('#btnSelectAll').on('click', function() {
                const totalCheckboxes = $('.check-item').length;
                if (totalCheckboxes === 0) return;

                const anyUnchecked = $('.check-item:not(:checked)').length > 0;
                $('.check-item').prop('checked', anyUnchecked);
                updateSelectedIds();
            });

            $(document).on('change', '#checkAllTable', function() {
                const isChecked = $(this).is(':checked');
                $('.check-item').prop('checked', isChecked);
                updateSelectedIds();
            });

            $(document).on('change', '.check-item', function() {
                updateSelectedIds();
            });

            function updateSelectedIds() {
                selectedIds = [];
                $('.check-item:checked').each(function() {
                    selectedIds.push($(this).val());
                });
                updateBulkUI();
            }

            function updateBulkUI() {
                if (currentFilterLevel == 5) {
                    $('.bulk-actions-wrapper').addClass('d-none');
                    $('#headerColNo').removeClass('d-none');
                    $('#headerColCheckWrapper').addClass('d-none');
                    return;
                } else {
                    $('.bulk-actions-wrapper').removeClass('d-none');
                    $('#headerColNo').addClass('d-none');
                    $('#headerColCheckWrapper').removeClass('d-none');
                }

                const totalCheckboxes = $('.check-item').length;
                const checkedCount = $('.check-item:checked').length;
                const isAllChecked = totalCheckboxes > 0 && checkedCount === totalCheckboxes;

                // Sinkronisasi teks tombol Pilih Semua / Batal Pilih & Header Checkbox
                if (isAllChecked) {
                    $('#btnSelectAll')
                        .html('<i class="mdi mdi-checkbox-multiple-blank-outline me-1"></i> Batal Pilih')
                        .removeClass('btn-outline-secondary')
                        .addClass('btn-outline-danger');
                    $('#checkAllTable').prop('checked', true);
                } else {
                    $('#btnSelectAll')
                        .html('<i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i> Pilih Semua')
                        .removeClass('btn-outline-danger')
                        .addClass('btn-outline-secondary');
                    $('#checkAllTable').prop('checked', false);
                }

                $('#checkAllTable').prop('disabled', totalCheckboxes === 0);

                if (selectedIds.length > 0) {
                    $('.bulk-actions').removeClass('d-none');
                    $('.selected-count').text(`${selectedIds.length} terpilih`);
                } else {
                    $('.bulk-actions').addClass('d-none');
                }
            }

            // Search Logic
            $('#searchInput').on('input', function() {
                const val = $(this).val().toLowerCase();
                filterAndRender(val);
            });

            // Helper Salin Format SAP
            function copyFormattedRowsToClipboard(items, deptCode, pr) {
                let rows = [];
                items.forEach(item => {
                    const mid = item.barang?.mid_barang ?? '';
                    const qty = item.qty ?? '';
                    const sLoc = item.barang?.rak?.s_loc ?? item.barang?.active_stock_location?.rak
                        ?.s_loc ?? 'G001';
                    const plant = item.barang?.rak?.plant ?? item.barang?.active_stock_location?.rak
                        ?.plant ?? '1006';
                    const noIo = pr.no_io ?? '';

                    const isJasa = pr.jenis == 'Jasa' || pr.jenis?.toLowerCase() === 'jasa';
                    let colA = isJasa ? (noIo ? 'F' : 'K') : '';
                    let colB = isJasa ? 'D' : '';
                    let colD = isJasa ? (item.desc || '') : '';
                    let colL = isJasa ? 113 : '';

                    const row = [
                        colA,
                        colB,
                        mid,
                        colD,
                        qty,
                        '',
                        '',
                        '',
                        '',
                        plant,
                        sLoc,
                        colL,
                        deptCode,
                        '',
                        noIo,
                    ].join('\t');

                    rows.push(row);
                });

                const textToCopy = rows.join('\n');

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(textToCopy)
                        .then(() => {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: `${items.length} item berhasil disalin ke format SAP`,
                                showConfirmButton: false,
                                timer: 1500
                            });
                        })
                        .catch(err => {
                            console.error(err);
                            fallbackCopyText(textToCopy);
                        });
                } else {
                    fallbackCopyText(textToCopy);
                }
            }

            // Handle Detail Button Click
            $(document).on('click', '.btn-detail-row', function() {
                const id = $(this).data('id');
                const pr = allPending.find(p => p.id == id);
                if (!pr) return;
                openDetailModal(pr, null);
            });

            // Handle Action (Approve / Reject) Button Click
            $(document).on('click', '.btn-action-row', function() {
                const id = $(this).data('id');
                const action = $(this).data('action');
                const pr = allPending.find(p => p.id == id);
                if (!pr) return;
                openDetailModal(pr, action);
            });

            function openDetailModal(pr, action) {
                currentAction = action || 'approved';

                const userId = {{ Auth::id() }};
                const myApproval = pr.approval.find(a => (a.approver_id == userId || (isLevel5Role && a.level ==
                    5)) && a.status === 'pending');
                const isLevel3Or5 = myApproval && (
                    myApproval.level == 3 ||
                    myApproval.level == 5 ||
                    myApproval.role === 'Manager User' ||
                    myApproval.role === 'Foreman Wsp'
                );
                const isLevel5 = myApproval && (myApproval.level == 5 || myApproval.role === 'Foreman Wsp');
                const isLevel4 = myApproval && (myApproval.level == 4 || myApproval.role ===
                    'Manager Warehouse');
                const isLevel2Or3 = myApproval && (
                    myApproval.level == 2 ||
                    myApproval.level == 3 ||
                    myApproval.role === 'Supervisor User' ||
                    myApproval.role === 'Manager User'
                );

                const jenisBadge = pr.jenis === 'Jasa' ?
                    '<span class="badge badge-soft-warning">Jasa</span>' :
                    '<span class="badge badge-soft-primary">Barang</span>';

                let partialBanner = '';
                if (isLevel5 && pr.items && pr.items.length > 0) {
                    const prItems = pr.items.filter(i => i.jenis === 'pr');
                    const doneCount = prItems.filter(i => i.status === true || i.status === 1).length;
                    const pendingCount = prItems.filter(i => i.status === null || i.status === undefined).length;
                    if (pr.status === 'partial' || doneCount > 0) {
                        partialBanner = `
                            <div class="alert alert-warning py-2 px-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <i class="mdi mdi-alert-circle-outline me-2 fs-5"></i>
                                    <b>Status Dokumen: Parsial</b> &mdash; Sebanyak <b>${doneCount}</b> item sudah naik No PR, <b>${pendingCount}</b> item masih <b>Outstanding</b>.
                                </div>
                                <span class="badge bg-warning text-dark font-size-12">${pendingCount} Item Belum Naik PR</span>
                            </div>
                        `;
                    }
                }

                $('#detailContent').html(`
                    ${partialBanner}
                    <div class="row g-3">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tbody>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1" style="width: 140px;">NO DOC</th>
                                        <td class="py-1"><span class="fw-bold text-primary">${pr.no_doc || '-'}</span></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1">REQUESTED BY</th>
                                        <td class="py-1"><span class="fw-semibold text-dark">${pr.requested_by || '-'}</span></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1">DEPARTMENT</th>
                                        <td class="py-1"><span class="badge badge-soft-info">${(pr.department ?? '').replace(/_/g, ' ').toUpperCase()}</span></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1">HAL</th>
                                        <td class="py-1 text-dark">${pr.hal || '-'}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tbody>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1" style="width: 140px;">PR DATE</th>
                                        <td class="py-1"><span class="fw-semibold text-dark">${pr.pr_date || '-'}</span></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1">JENIS PR</th>
                                        <td class="py-1">${jenisBadge}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1">DETAIL JENIS</th>
                                        <td class="py-1"><span class="fw-semibold text-dark">${pr.detail_jenis || '-'}</span></td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted small ps-0 py-1">NO IO</th>
                                        <td class="py-1"><span class="fw-semibold text-dark">${pr.no_io || '-'}</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                `);

                const deptMap = {
                    engineering: 'BAS-ENG',
                    warehouse: 'BAS-WRH',
                    ite: 'BAS-ENG',
                    it: 'BAS-ENG',
                    produksi: 'BAS-PRD',
                    quality_control: 'BAS-QC',
                    hrga: 'BAS-HRGA',
                    expedisi: 'BAS-EXP',
                    timbangan: 'BAS-EXP',
                    hse: 'BAS-HSE'
                };
                let deptCode = deptMap[pr.department] ?? 'BAS-Dept User';

                // Khusus departemen engineering jika bagiannya engineering production diarahkan ke BAS-PRD
                const dept = (pr.department || '').toLowerCase().trim();
                const userBagian = (pr.user?.bagian || pr.bagian || '').toLowerCase().replace(/[\s_-]+/g, '');
                if (dept === 'engineering' && (userBagian === 'engineeringproduction' || userBagian.includes('production') || userBagian.includes('produksi'))) {
                    deptCode = 'BAS-PRD';
                }

                // Render Item Chunks per 10 items (Accordion / Collapsible)
                const chunkSize = 10;
                const totalItems = pr.items ? pr.items.length : 0;
                $('#detailTotalItemBadge').text(`${totalItems} Item`);

                const container = $('#detailItemsContainer');
                container.empty();

                const controlButtons = $('#batchControlButtons');
                controlButtons.empty();

                if (totalItems === 0) {
                    container.html(
                        '<div class="alert alert-secondary text-center py-4">Tidak ada item pada PR ini.</div>');
                    $('#detailActionButtons').html(
                        '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>'
                        );
                    $('#modalDetail').modal('show');
                    return;
                }

                const chunks = [];
                for (let i = 0; i < totalItems; i += chunkSize) {
                    chunks.push({
                        start: i,
                        end: Math.min(i + chunkSize, totalItems),
                        items: pr.items.slice(i, i + chunkSize),
                        batchIdx: Math.floor(i / chunkSize)
                    });
                }

                // Top batch control buttons
                if (chunks.length > 1) {
                    controlButtons.html(`
                        <span class="badge bg-soft-primary text-primary px-2 py-1 font-size-12 me-1" id="counterSelectedItems">0 item dipilih</span>
                        ${isLevel3Or5 ? `
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAllBatches">
                                    <i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i>Pilih Semua
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnUnselectAllBatches">
                                    <i class="mdi mdi-checkbox-blank-outline me-1"></i>Batal Pilih
                                </button>
                            ` : ''}
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnExpandAllBatches" title="Buka semua batch">
                            <i class="mdi mdi-unfold-more-horizontal me-1"></i>Buka Semua
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCollapseAllBatches" title="Tutup semua batch">
                            <i class="mdi mdi-unfold-less-horizontal me-1"></i>Tutup Semua
                        </button>
                    `);
                } else if (isLevel3Or5) {
                    controlButtons.html(`
                        <span class="badge bg-soft-primary text-primary px-2 py-1 font-size-12 me-1" id="counterSelectedItems">0 item dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAllBatches">
                            <i class="mdi mdi-checkbox-multiple-marked-outline me-1"></i>Pilih Semua
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnUnselectAllBatches">
                            <i class="mdi mdi-checkbox-blank-outline me-1"></i>Batal Pilih
                        </button>
                    `);
                }

                let accordionHtml = '<div class="accordion" id="accordionPrBatches">';

                chunks.forEach((chunk, bIdx) => {
                    const batchItems = chunk.items;
                    const chunkPrItems = batchItems.filter(i => i.jenis === 'pr');
                    const doneCount = chunkPrItems.filter(i => i.status === true || i.status === 1).length;
                    const pendingCount = chunkPrItems.filter(i => i.status === null || i.status ===
                        undefined).length;
                    const reservasiCount = batchItems.filter(i => i.jenis === 'blocked').length;

                    let batchBadgeHtml = '';
                    if (isLevel5) {
                        if (doneCount > 0) {
                            batchBadgeHtml +=
                                `<span class="badge badge-soft-success font-size-11 me-1">${doneCount} Naik PR</span>`;
                        }
                        if (pendingCount > 0) {
                            batchBadgeHtml +=
                                `<span class="badge badge-soft-warning font-size-11 me-1">${pendingCount} Outstanding</span>`;
                        }
                        if (reservasiCount > 0) {
                            batchBadgeHtml +=
                                `<span class="badge badge-soft-primary font-size-11">${reservasiCount} Reservasi</span>`;
                        }
                    }

                    // Batch yang masih punya item outstanding default show; batch yang 100% selesai default collapse jika lebih dari 1 batch
                    const isAllDone = isLevel5 && chunkPrItems.length > 0 && pendingCount === 0;
                    const collapseClass = (chunks.length > 1 && isAllDone) ? 'collapse' : 'collapse show';

                    let rowsHtml = '';
                    batchItems.forEach((item, itemIdx) => {
                        const globalIndex = chunk.start + itemIdx + 1;
                        let checkHtml = '';
                        let statusHtml = '';

                        if (isLevel3Or5) {
                            if (item.jenis === 'pr') {
                                if (isLevel5) {
                                    if (item.status === true || item.status === 1) {
                                        checkHtml = `
                                            <td class="item-check-col text-center" style="width: 48px;">
                                                <i class="mdi mdi-check-circle text-success fs-5" title="Sudah dinaikkan"></i>
                                            </td>
                                        `;
                                        statusHtml =
                                            `<span class="badge badge-soft-success fw-bold d-block mb-1"><i class="mdi mdi-check me-1"></i>Naik PR: ${item.pr_number || pr.pr_number || '-'}</span>`;
                                    } else if (item.status === false || item.status === 0) {
                                        checkHtml = `
                                            <td class="item-check-col text-center" style="width: 48px;">
                                                <i class="mdi mdi-close-circle text-danger fs-5" title="Ditolak"></i>
                                            </td>
                                        `;
                                        statusHtml =
                                            `<span class="badge badge-soft-danger fw-bold d-block mb-1">Ditolak</span>`;
                                    } else {
                                        checkHtml = `
                                            <td class="item-check-col text-center" style="width: 48px;">
                                                <div class="form-check d-flex justify-content-center">
                                                    <input class="form-check-input check-sub-item check-sub-item-batch-${bIdx}" type="checkbox" value="${item.id}" data-batch="${bIdx}" checked>
                                                </div>
                                            </td>
                                        `;
                                        statusHtml =
                                            `<span class="badge badge-soft-warning fw-bold d-block mb-1">Outstanding</span>`;
                                    }
                                } else {
                                    checkHtml = `
                                        <td class="item-check-col text-center" style="width: 48px;">
                                            <div class="form-check d-flex justify-content-center">
                                                <input class="form-check-input check-sub-item check-sub-item-batch-${bIdx}" type="checkbox" value="${item.id}" data-batch="${bIdx}" checked>
                                            </div>
                                        </td>
                                    `;
                                }
                            } else {
                                checkHtml = `
                                    <td class="item-check-col text-center" style="width: 48px;">
                                        <span class="text-muted"><i class="mdi mdi-lock-outline" title="Reservasi"></i></span>
                                    </td>
                                `;
                                if (isLevel5) {
                                    statusHtml =
                                        `<span class="badge badge-soft-primary fw-bold d-block mb-1">Reservasi</span>`;
                                }
                            }
                        }

                        if (!isLevel5 && item.approval && item.approval.length > 0) {
                            item.approval.forEach(app => {
                                const badge = app.status === 'approved' ? 'success' : (app
                                    .status === 'rejected' ? 'danger' : 'warning');
                                statusHtml +=
                                    `<span class="badge badge-soft-${badge} d-block mb-1">${app.status}</span>`;
                            });
                        }

                        let editBtnHtml = '';
                        if (isLevel2Or3) {
                            editBtnHtml = `
                                <td class="edit-item-col text-center" style="width: 100px;">
                                    <button class="btn btn-sm btn-soft-primary btn-edit-item" data-item-id="${item.id}" data-pr-id="${pr.id}">
                                        <i class="mdi mdi-pencil"></i> Edit
                                    </button>
                                </td>
                            `;
                        } else {
                            editBtnHtml = `<td class="edit-item-col d-none"></td>`;
                        }

                        const isJasa = pr.jenis === 'Jasa';
                        const itemDesc = isJasa ? (item.desc || '-') : (item.barang?.nama_barang ||
                            item.desc || '-');
                        const midBarang = item.barang?.mid_barang || '-';
                        const uom = item.barang?.uom || '-';

                        rowsHtml += `
                            <tr data-item-id="${item.id}">
                                ${checkHtml}
                                <td class="text-muted small text-center" style="width: 38px;">${globalIndex}</td>
                                <td>${midBarang}</td>
                                <td>${itemDesc}</td>
                                <td class="col-qty" data-val="${item.qty}">${item.qty}</td>
                                <td>${uom}</td>
                                <td class="col-keterangan" data-val="${escapeHtmlAttribute(item.keterangan || '')}">
                                    ${item.keterangan ? `
                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                <span class="text-keterangan">${item.keterangan}</span>
                                                <button class="btn btn-sm btn-link p-0 text-secondary border-0 btn-copy-keterangan" 
                                                        style="flex-shrink: 0;"
                                                        data-text="${escapeHtmlAttribute(item.keterangan)}"
                                                        title="Copy Keterangan">
                                                    <i class="mdi mdi-content-copy"></i>
                                                </button>
                                            </div>
                                        ` : '-'}
                                </td>
                                <td>${statusHtml || '<span class="badge badge-soft-warning">pending</span>'}</td>
                                <td class="level5-only-col">${item.jenis == 'blocked' ? '<span class="badge badge-soft-primary">Reservasi</span>' : '<span class="badge badge-soft-success">PR</span>'}</td>
                                <td class="level5-only-col">${item.alasan || '-'}</td>
                                ${editBtnHtml}
                            </tr>
                        `;
                    });

                    accordionHtml += `
                        <div class="card border shadow-sm mb-3 overflow-hidden">
                            <div class="card-header bg-light d-flex flex-wrap align-items-center justify-content-between py-2 px-3 gap-2" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#collapseBatch${bIdx}">
                                <div class="d-flex align-items-center gap-2">
                                    ${isLevel3Or5 ? `
                                            <div class="form-check m-0" onclick="event.stopPropagation();">
                                                <input class="form-check-input check-batch" type="checkbox" data-batch="${bIdx}" id="checkBatch${bIdx}" checked title="Centang/Batal semua item dalam batch ini">
                                            </div>
                                        ` : ''}
                                    <div class="fw-bold text-dark d-flex align-items-center gap-2">
                                        <i class="mdi mdi-chevron-down fs-5" id="iconBatch${bIdx}"></i>
                                        <span>Batch ${bIdx + 1} <span class="fw-normal text-muted">(Item ${chunk.start + 1} - ${chunk.end})</span></span>
                                        <span class="badge bg-secondary font-size-11">${batchItems.length} item</span>
                                    </div>
                                    <div class="ms-2">
                                        ${batchBadgeHtml}
                                    </div>
                                </div>
                            </div>
                            <div id="collapseBatch${bIdx}" class="${collapseClass}">
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    ${isLevel3Or5 ? `
                                                            <th class="item-check-col text-center" style="width: 48px;">
                                                                <span class="text-muted small">Pilih</span>
                                                            </th>
                                                        ` : ''}
                                                    <th class="text-center" style="width: 38px;">#</th>
                                                    <th>MID</th>
                                                    <th>Nama Barang / Deskripsi</th>
                                                    <th style="width: 70px;">Qty</th>
                                                    <th style="width: 70px;">UoM</th>
                                                    <th>Keterangan</th>
                                                    <th style="width: 140px;">Status</th>
                                                    <th class="level5-only-col" style="width: 90px;">Jenis</th>
                                                    <th class="level5-only-col">Alasan</th>
                                                    <th class="edit-item-col" style="width: 100px;">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${rowsHtml}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                accordionHtml += '</div>';
                container.html(accordionHtml);

                if (isLevel5) {
                    $('.level5-only-col').show();
                } else {
                    $('.level5-only-col').hide();
                }

                if (isLevel2Or3) {
                    $('.edit-item-col').show();
                } else {
                    $('.edit-item-col').hide();
                }

                // Update status check/counter
                function updateSelectionCounter() {
                    const totalSelected = $('.check-sub-item:checked').length;
                    $('#counterSelectedItems').text(`${totalSelected} item dipilih`);

                    chunks.forEach((chunk, bIdx) => {
                        const totalInBatch = $(`.check-sub-item-batch-${bIdx}`).length;
                        const checkedInBatch = $(`.check-sub-item-batch-${bIdx}:checked`).length;
                        const allChecked = totalInBatch > 0 && totalInBatch === checkedInBatch;
                        $(`.check-batch[data-batch="${bIdx}"]`).prop('checked', allChecked);
                    });
                }

                updateSelectionCounter();

                // Event listener individual item checkbox (bisa dicentang satu per satu)
                $(document).off('change', '.check-sub-item').on('change', '.check-sub-item', function() {
                    updateSelectionCounter();
                });

                // Event listener batch checkbox (centang semua item dalam 1 batch 10 item)
                $(document).off('change', '.check-batch').on('change', '.check-batch', function() {
                    const bIdx = $(this).data('batch');
                    const isChecked = $(this).is(':checked');
                    $(`.check-sub-item-batch-${bIdx}`).prop('checked', isChecked);
                    updateSelectionCounter();
                });

                // Tombol Buka / Tutup Semua Batch
                $('#btnExpandAllBatches').off('click').on('click', function() {
                    $('#accordionPrBatches .collapse').collapse('show');
                });
                $('#btnCollapseAllBatches').off('click').on('click', function() {
                    $('#accordionPrBatches .collapse').collapse('hide');
                });

                // Tombol Pilih / Batal Semua Batch
                $('#btnSelectAllBatches').off('click').on('click', function() {
                    $('.check-sub-item').prop('checked', true);
                    $('.check-batch').prop('checked', true);
                    updateSelectionCounter();
                });
                $('#btnUnselectAllBatches').off('click').on('click', function() {
                    $('.check-sub-item').prop('checked', false);
                    $('.check-batch').prop('checked', false);
                    updateSelectionCounter();
                });

                // Tombol Salin SAP per Batch
                $(document).off('click', '.btn-copy-sap-batch').on('click', '.btn-copy-sap-batch', function(e) {
                    e.stopPropagation();
                    const bIdx = parseInt($(this).data('batch'));
                    const chunk = chunks[bIdx];
                    if (!chunk) return;
                    const prItems = chunk.items.filter(i => i.jenis === 'pr');
                    if (prItems.length === 0) {
                        Swal.fire('Info', 'Tidak ada item jenis PR pada batch ini.', 'info');
                        return;
                    }
                    copyFormattedRowsToClipboard(prItems, deptCode, pr);
                });

                const totalActiveCheckboxes = $('.check-sub-item').length;
                const approveText = isLevel4 ? 'Confirm' : (isLevel5 ? 'Confirm' : 'Approve');

                if (isLevel5 && totalActiveCheckboxes === 0) {
                    $('#detailActionButtons').html(`
                        <span class="text-success fw-bold me-2"><i class="mdi mdi-check-all me-1"></i>Seluruh item PR telah dinaikkan</span>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    `);
                } else if (action) {
                    const actionLabel = action === 'approved' ? approveText : 'Reject';
                    $('#detailActionButtons').html(`
                        <button type="button" class="btn btn-${action === 'approved' ? 'success' : 'danger'} btn-lanjut-action" data-action="${action}">Lanjut ${actionLabel}</button>
                    `);
                } else {
                    $('#detailActionButtons').html(`
                        ${!isLevel5 ? `<button type="button" class="btn btn-danger btn-lanjut-action" data-action="rejected"><i class="mdi mdi-close me-1"></i> Reject</button>` : ''}
                        <button type="button" class="btn btn-success btn-lanjut-action" data-action="approved"><i class="mdi mdi-check me-1"></i> ${approveText}</button>
                    `);
                }

                $('.btn-lanjut-action').off('click').on('click', function() {
                    const chosenAction = $(this).data('action');
                    currentAction = chosenAction;
                    selectedIds = [pr.id];

                    if (isLevel3Or5) {
                        const selectedItems = [];
                        $('.check-sub-item:checked').each(function() {
                            selectedItems.push($(this).val());
                        });

                        if (chosenAction === 'approved' && selectedItems.length === 0) {
                            Swal.fire('Peringatan',
                                'Harap pilih minimal satu item outstanding untuk dinaikkan.',
                                'warning');
                            return;
                        }
                        window.currentSelectedItems = selectedItems;
                    } else {
                        window.currentSelectedItems = [];
                    }

                    openActionModal(currentAction);
                    $('#modalDetail').modal('hide');
                });

                $('#modalDetail').modal('show');
            }

            // Bulk Action Logic
            $('#btnBulkApprove').on('click', function() {
                window.currentSelectedItems = [];
                openActionModal('approved');
            });

            $('#btnBulkReject').on('click', function() {
                window.currentSelectedItems = [];
                openActionModal('rejected');
            });

            // Signature Option Toggle
            $(document).on('change', 'input[name="signature_option"]', function() {
                if ($(this).val() === 'stored') {
                    $('#storedSignatureContainer').removeClass('d-none');
                    $('#newSignatureContainer').addClass('d-none');
                    $('#useStoredSignature').val('1');
                } else {
                    $('#storedSignatureContainer').addClass('d-none');
                    $('#newSignatureContainer').removeClass('d-none');
                    $('#useStoredSignature').val('0');

                    // Resize canvas when it becomes visible to avoid drawing issues
                    const canvas = document.getElementById('signaturePad');
                    if (canvas && signaturePad) {
                        const ratio = Math.max(window.devicePixelRatio || 1, 1);
                        canvas.width = canvas.offsetWidth * ratio;
                        canvas.height = canvas.offsetHeight * ratio;
                        canvas.getContext("2d").scale(ratio, ratio);
                        signaturePad.clear();
                    }
                }
            });

            function openActionModal(status) {
                currentAction = status;
                const isLevel5 = currentFilterLevel == 5;
                const isApproved = status === 'approved';

                $('#actionModalTitle').text(isLevel5 ? (isApproved ? 'Konfirmasi PR (Confirm)' :
                    'Konfirmasi Penolakan') : (isApproved ? 'Konfirmasi Approval' :
                    'Konfirmasi Penolakan'));
                $('#btnSubmitAction').removeClass('btn-primary btn-success btn-danger')
                    .addClass(isApproved ? 'btn-success' : 'btn-danger')
                    .text(isLevel5 ? (isApproved ? 'Confirm Sekarang' : 'Reject Sekarang') : (isApproved ?
                        'Approve Sekarang' : 'Reject Sekarang'));

                if (status === 'rejected') {
                    $('#signatureWrapper').addClass('d-none');
                } else {
                    $('#signatureWrapper').removeClass('d-none');
                }

                if (isLevel5 && isApproved) {
                    $('#noPrWrapper').removeClass('d-none');
                    $('#actionNoPr').val('');
                } else {
                    $('#noPrWrapper').addClass('d-none');
                }

                // Summary Info di dalam Modal Action
                const countDocs = selectedIds.length;
                const selectedPRs = allPending.filter(p => selectedIds.includes(p.id) || selectedIds.includes(
                    String(p.id)));
                const docNumbers = selectedPRs.map(p => p.no_doc).filter(Boolean);
                const actionLabel = isApproved ? (isLevel5 ? 'Confirm' : 'Approve') : 'Reject';

                let summaryHtml = '';
                if (countDocs > 1) {
                    summaryHtml = `
                        <div class="d-flex align-items-start gap-2">
                            <i class="mdi ${isApproved ? 'mdi-check-circle' : 'mdi-alert-circle'} fs-5 ${isApproved ? 'text-success' : 'text-danger'}"></i>
                            <div>
                                <div class="fw-bold">Total ${countDocs} Dokumen PR akan di-${actionLabel} masal:</div>
                                <div class="small mt-1 text-muted text-break">${docNumbers.join(', ')}</div>
                            </div>
                        </div>
                    `;
                } else if (countDocs === 1) {
                    const pr = selectedPRs[0];
                    const noDoc = pr ? pr.no_doc : (docNumbers[0] || '-');
                    let itemsDetail = '';
                    if (window.currentSelectedItems && window.currentSelectedItems.length > 0) {
                        itemsDetail =
                            `<span class="badge bg-primary ms-1">${window.currentSelectedItems.length} item dipilih</span>`;
                    } else if (pr && pr.items && pr.items.length > 0) {
                        itemsDetail =
                            `<span class="badge bg-secondary ms-1">Semua (${pr.items.length}) item</span>`;
                    }
                    summaryHtml = `
                        <div class="d-flex align-items-center gap-2">
                            <i class="mdi ${isApproved ? 'mdi-check-circle' : 'mdi-alert-circle'} fs-5 ${isApproved ? 'text-success' : 'text-danger'}"></i>
                            <div>
                                <span>Akan di-<b>${actionLabel}</b> untuk PR:</span> <b class="text-primary">${noDoc}</b> ${itemsDetail}
                            </div>
                        </div>
                    `;
                }

                if (summaryHtml) {
                    $('#actionSummaryInfo')
                        .removeClass('alert-info alert-success alert-danger d-none')
                        .addClass(isApproved ? 'alert-success' : 'alert-danger')
                        .html(summaryHtml);
                } else {
                    $('#actionSummaryInfo').addClass('d-none');
                }

                // Reset signature option to stored if available
                if (hasStoredSignature) {
                    $('#sigOptionStored').prop('checked', true).trigger('change');
                }

                signaturePad?.clear();
                $('#actionComment').val('');
                $('#modalAction').modal('show');
            }

            $('#clearSignature').on('click', function() {
                signaturePad?.clear();
            });

            $('#btnSubmitAction').on('click', function() {
                if (!selectedIds || selectedIds.length === 0) {
                    Swal.fire('Peringatan', 'Tidak ada data PR yang dipilih.', 'warning');
                    return;
                }

                const useStored = $('#useStoredSignature').val() == '1';
                const isLevel5 = currentFilterLevel == 5;
                const noPr = $('#actionNoPr').val().trim();
                const comment = $('#actionComment').val().trim();

                if (currentAction === 'approved' && !useStored && signaturePad.isEmpty()) {
                    Swal.fire('Error', 'Tanda tangan wajib diisi untuk approval.', 'error');
                    return;
                }

                if (isLevel5 && currentAction === 'approved' && !noPr) {
                    Swal.fire('Error', 'No PR wajib diisi.', 'error');
                    return;
                }

                if (currentAction === 'rejected' && !comment) {
                    Swal.fire('Error', 'Catatan wajib diisi untuk penolakan (Reject).', 'error');
                    return;
                }

                const data = {
                    ids: selectedIds,
                    status: currentAction,
                    comment: $('#actionComment').val(),
                    items: window.currentSelectedItems || [],
                    no_pr: isLevel5 && currentAction === 'approved' ? noPr : null,
                    ttd: (currentAction === 'approved' && !useStored) ? signaturePad
                        .toDataURL() : null,
                    use_stored_signature: (currentAction === 'approved' && useStored) ? 1 : 0,
                    update_signature: $('#updateSignatureCheckbox').is(':checked') ? 1 : 0
                };

                const countDocs = selectedIds.length;
                const selectedPRs = allPending.filter(p => selectedIds.includes(p.id) || selectedIds
                    .includes(String(p.id)));
                const docNumbers = selectedPRs.map(p => p.no_doc).filter(Boolean);
                const isApprove = currentAction === 'approved';
                const actionVerb = isApprove ? (isLevel5 ? 'konfirmasi (confirm)' : 'menyetujui') :
                    'menolak';
                const actionTitle = isApprove ? (isLevel5 ? 'Konfirmasi PR (Confirm)' :
                    'Konfirmasi Approval PR') : 'Konfirmasi Penolakan PR';

                let confirmHtml = '';
                if (countDocs > 1) {
                    confirmHtml = `
                        <div class="text-start">
                            <p class="mb-2">Anda akan <b>${actionVerb}</b> sebanyak <b>${countDocs} dokumen PR</b>:</p>
                            <div class="p-2 bg-light rounded border mb-3 small text-muted text-break" style="max-height: 120px; overflow-y: auto;">
                                ${docNumbers.join(', ')}
                            </div>
                            <p class="mb-0 fw-semibold text-dark">Apakah Anda yakin ingin memproses data ini?</p>
                        </div>
                    `;
                } else {
                    const pr = selectedPRs[0];
                    const noDoc = pr ? pr.no_doc : (docNumbers[0] || '-');
                    let itemInfoHtml = '';
                    if (window.currentSelectedItems && window.currentSelectedItems.length > 0) {
                        itemInfoHtml =
                            `<div class="mt-2 small text-muted"><i class="mdi mdi-checkbox-marked-circle-outline text-success me-1"></i>Jumlah item terpilih: <b class="text-dark">${window.currentSelectedItems.length} item</b></div>`;
                    } else if (pr && pr.items && pr.items.length > 0) {
                        itemInfoHtml =
                            `<div class="mt-2 small text-muted"><i class="mdi mdi-format-list-bulleted me-1"></i>Total item: <b class="text-dark">${pr.items.length} item</b></div>`;
                    }

                    confirmHtml = `
                        <div class="text-start">
                            <p class="mb-2">Anda akan <b>${actionVerb}</b> dokumen PR:</p>
                            <div class="p-3 bg-light rounded border mb-2">
                                <div class="fw-bold text-primary fs-6">${noDoc}</div>
                                ${pr ? `<div class="small text-muted mt-1">Requested by: <b>${pr.requested_by || '-'}</b> (${(pr.department ?? '').replace(/_/g, ' ').toUpperCase()})</div>` : ''}
                                ${isLevel5 && noPr ? `<div class="small text-success mt-1">No PR: <b>${noPr}</b></div>` : ''}
                                ${itemInfoHtml}
                            </div>
                            <p class="mb-0 fw-semibold text-dark mt-2">Apakah Anda yakin ingin memproses data ini?</p>
                        </div>
                    `;
                }

                Swal.fire({
                    title: actionTitle,
                    html: confirmHtml,
                    icon: isApprove ? 'question' : 'warning',
                    showCancelButton: true,
                    confirmButtonText: isApprove ?
                        `<i class="mdi mdi-check me-1"></i> Ya, ${isLevel5 ? 'Confirm' : 'Approve'}` :
                        `<i class="mdi mdi-close me-1"></i> Ya, Tolak`,
                    cancelButtonText: 'Batal',
                    confirmButtonColor: isApprove ? '#198754' : '#dc3545',
                    cancelButtonColor: '#6c757d',
                    reverseButtons: true,
                    focusCancel: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        sendBulkActionAjax(data);
                    }
                });
            });

            function sendBulkActionAjax(data) {
                Swal.fire({
                    title: 'Memproses...',
                    text: 'Harap tunggu sebentar',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: "{{ url('api/purchase-requesition/bulk-action') }}",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: Object.assign({}, data, {
                        _token: "{{ csrf_token() }}"
                    }),
                    success: function(res) {
                        Swal.close();
                        if (res.success) {
                            if (res.errors && res.errors.length > 0) {
                                const errorListHtml = res.errors.map(err => `<li>${window.escapeHtmlAttribute(err)}</li>`).join('');
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Selesai Sebagian',
                                    html: `
                                        <p class="mb-2 fw-semibold">${res.message}</p>
                                        <div class="text-start alert alert-warning small mb-0" style="max-height: 200px; overflow-y: auto;">
                                            <ul class="mb-0 ps-3">${errorListHtml}</ul>
                                        </div>
                                    `
                                }).then(() => {
                                    loadData();
                                    $('#modalAction').modal('hide');
                                });
                            } else {
                                Swal.fire('Berhasil!', res.message, 'success').then(() => {
                                    loadData();
                                    $('#modalAction').modal('hide');
                                });
                            }
                        } else {
                            let errorListHtml = '';
                            if (res.errors && res.errors.length > 0) {
                                errorListHtml = `
                                    <div class="text-start alert alert-danger small mt-2 mb-0" style="max-height: 200px; overflow-y: auto;">
                                        <ul class="mb-0 ps-3">
                                            ${res.errors.map(err => `<li>${window.escapeHtmlAttribute(err)}</li>`).join('')}
                                        </ul>
                                    </div>
                                `;
                            }
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Memproses',
                                html: `<p class="mb-1">${res.message || 'Terjadi kesalahan saat memproses data.'}</p>${errorListHtml}`
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        let errorMsg = 'Gagal memproses permintaan.';
                        let detailedErrors = '';

                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            if (xhr.responseJSON.errors) {
                                if (Array.isArray(xhr.responseJSON.errors)) {
                                    detailedErrors = xhr.responseJSON.errors.map(e => `<li>${window.escapeHtmlAttribute(e)}</li>`).join('');
                                } else if (typeof xhr.responseJSON.errors === 'object') {
                                    detailedErrors = Object.values(xhr.responseJSON.errors).flat().map(e => `<li>${window.escapeHtmlAttribute(e)}</li>`).join('');
                                }
                            } else if (xhr.responseJSON.error) {
                                detailedErrors = `<li>${window.escapeHtmlAttribute(xhr.responseJSON.error)}</li>`;
                            }
                        } else if (xhr.responseText) {
                            try {
                                const parsed = JSON.parse(xhr.responseText);
                                if (parsed.message) errorMsg = parsed.message;
                            } catch (e) {
                                errorMsg = `Terjadi kesalahan server (${xhr.status}: ${xhr.statusText || 'Server Error'}). Silakan cek log aplikasi.`;
                            }
                        }

                        let htmlContent = `<p class="mb-2 fw-semibold">${errorMsg}</p>`;
                        if (detailedErrors) {
                            htmlContent += `
                                <div class="text-start alert alert-danger small mb-0" style="max-height: 200px; overflow-y: auto;">
                                    <ul class="mb-0 ps-3">${detailedErrors}</ul>
                                </div>
                            `;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: `Error (${xhr.status || 'Gagal'})`,
                            html: htmlContent
                        });
                    }
                });
            }

            window.escapeHtmlAttribute = function(str) {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
            };

            window.copyToClipboard = function(text) {
                if (!text) return;

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(() => {
                        showCopySuccessToast();
                    }).catch(err => {
                        console.error('Failed to copy: ', err);
                        fallbackCopyText(text);
                    });
                } else {
                    fallbackCopyText(text);
                }
            };

            function fallbackCopyText(text) {
                const textarea = document.createElement("textarea");
                textarea.value = text;
                textarea.style.position = "absolute";
                textarea.style.left = "-9999px";
                textarea.style.width = "2em";
                textarea.style.height = "2em";
                textarea.style.opacity = "0";

                // Append inside active modal to bypass Bootstrap modal focus trap
                const activeModal = document.querySelector('.modal.show');
                if (activeModal) {
                    activeModal.appendChild(textarea);
                } else {
                    document.body.appendChild(textarea);
                }

                textarea.focus();
                textarea.select();
                try {
                    document.execCommand("copy");
                    showCopySuccessToast();
                } catch (err) {
                    console.error('Fallback copy failed', err);
                }

                if (activeModal) {
                    activeModal.removeChild(textarea);
                } else {
                    document.body.removeChild(textarea);
                }
            }

            function showCopySuccessToast() {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Keterangan berhasil disalin',
                    showConfirmButton: false,
                    timer: 1500
                });
            }

            // Delegated handler for copy button
            $(document).on('click', '.btn-copy-keterangan', function(e) {
                e.preventDefault();
                const text = $(this).attr('data-text');
                copyToClipboard(text);
            });

            // Edit Item Events (Level 2 & 3 Approvers)
            $(document).on('click', '.btn-edit-item', function() {
                const btn = $(this);
                const tr = btn.closest('tr');
                const itemId = btn.data('item-id');
                const prId = btn.data('pr-id');

                const qtyCell = tr.find('.col-qty');
                const ketCell = tr.find('.col-keterangan');

                const currentQty = qtyCell.data('val');
                const currentKet = ketCell.data('val');

                // Change Qty to Input
                qtyCell.html(
                    `<input type="number" min="1" class="form-control form-control-sm edit-qty-input" value="${currentQty}" style="width: 80px;">`
                );

                // Change Keterangan to Input
                ketCell.html(
                    `<input type="text" class="form-control form-control-sm edit-ket-input" value="${escapeHtmlAttribute(currentKet || '')}">`
                );

                // Replace Action cell buttons
                tr.find('.edit-item-col').html(`
                    <div class="d-flex gap-1 justify-content-center">
                        <button class="btn btn-sm btn-success btn-save-item" data-item-id="${itemId}" data-pr-id="${prId}">
                            <i class="mdi mdi-check"></i>
                        </button>
                        <button class="btn btn-sm btn-danger btn-cancel-edit" data-item-id="${itemId}" data-pr-id="${prId}">
                            <i class="mdi mdi-close"></i>
                        </button>
                    </div>
                `);
            });

            $(document).on('click', '.btn-cancel-edit', function() {
                const btn = $(this);
                const tr = btn.closest('tr');
                const itemId = btn.data('item-id');
                const prId = btn.data('pr-id');

                const qtyCell = tr.find('.col-qty');
                const ketCell = tr.find('.col-keterangan');

                const originalQty = qtyCell.data('val');
                const originalKet = ketCell.data('val');

                qtyCell.text(originalQty);

                if (originalKet) {
                    ketCell.html(`
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="text-keterangan">${originalKet}</span>
                            <button class="btn btn-sm btn-link p-0 text-secondary border-0 btn-copy-keterangan" 
                                    style="flex-shrink: 0;"
                                    data-text="${escapeHtmlAttribute(originalKet)}"
                                    title="Copy Keterangan">
                                <i class="mdi mdi-content-copy"></i>
                            </button>
                        </div>
                    `);
                } else {
                    ketCell.text('-');
                }

                tr.find('.edit-item-col').html(`
                    <button class="btn btn-sm btn-soft-primary btn-edit-item" data-item-id="${itemId}" data-pr-id="${prId}">
                        <i class="mdi mdi-pencil"></i> Edit
                    </button>
                `);
            });

            $(document).on('click', '.btn-save-item', function() {
                const btn = $(this);
                const tr = btn.closest('tr');
                const itemId = btn.data('item-id');
                const prId = btn.data('pr-id');

                const newQty = tr.find('.edit-qty-input').val();
                const newKet = tr.find('.edit-ket-input').val().trim();

                if (!newQty || parseFloat(newQty) <= 0) {
                    Swal.fire('Error', 'Jumlah (Qty) harus minimal 1.', 'error');
                    return;
                }

                Swal.fire({
                    title: 'Menyimpan...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: `{{ url('api/purchase-requesition/update-item') }}/${itemId}`,
                    type: "PUT",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        qty: newQty,
                        keterangan: newKet
                    },
                    success: function(res) {
                        Swal.close();
                        if (res.success) {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Item berhasil diperbarui',
                                showConfirmButton: false,
                                timer: 1500
                            });

                            // Update local allPending data
                            const pr = allPending.find(p => p.id == prId);
                            if (pr) {
                                const item = pr.items.find(i => i.id == itemId);
                                if (item) {
                                    item.qty = newQty;
                                    item.keterangan = newKet;
                                }
                            }

                            // Update data attributes
                            const qtyCell = tr.find('.col-qty');
                            const ketCell = tr.find('.col-keterangan');
                            qtyCell.data('val', newQty);
                            ketCell.data('val', newKet);

                            // Restore to display mode
                            qtyCell.text(newQty);
                            if (newKet) {
                                ketCell.html(`
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <span class="text-keterangan">${newKet}</span>
                                        <button class="btn btn-sm btn-link p-0 text-secondary border-0 btn-copy-keterangan" 
                                                style="flex-shrink: 0;"
                                                data-text="${escapeHtmlAttribute(newKet)}"
                                                title="Copy Keterangan">
                                            <i class="mdi mdi-content-copy"></i>
                                        </button>
                                    </div>
                                `);
                            } else {
                                ketCell.text('-');
                            }

                            tr.find('.edit-item-col').html(`
                                <button class="btn btn-sm btn-soft-primary btn-edit-item" data-item-id="${itemId}" data-pr-id="${prId}">
                                    <i class="mdi mdi-pencil"></i> Edit
                                </button>
                            `);

                            loadData();
                        } else {
                            Swal.fire('Error', res.message || 'Gagal menyimpan data.', 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        const msg = xhr.responseJSON?.message || 'Gagal memperbarui item.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            });

            function copyFormattedRowsToClipboard(items, deptCode, pr) {
                let rows = [];
                items.forEach(item => {
                    const mid = item.barang?.mid_barang ?? '';
                    const qty = item.qty ?? '';
                    const sLoc = item.barang?.rak?.s_loc ?? 'G001';
                    const plant = item.barang?.rak?.plant ?? '1006';
                    const noIo = pr.no_io ?? '';

                    const isJasa = pr.jenis == 'Jasa' || pr.jenis?.toLowerCase() === 'jasa';
                    let colA = isJasa ? (noIo ? 'F' : 'K') : '';
                    let colB = isJasa ? 'D' : '';
                    let colD = isJasa ? (item.desc || '') : '';
                    let colL = isJasa ? 113 : '';

                    const row = [
                        colA,
                        colB,
                        mid,
                        colD,
                        qty,
                        '',
                        '',
                        '',
                        '',
                        plant,
                        sLoc,
                        colL,
                        deptCode,
                        '',
                        noIo,
                    ].join('\t');

                    rows.push(row);
                });

                const textToCopy = rows.join('\n');

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(textToCopy)
                        .then(() => {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Format SAP berhasil disalin',
                                showConfirmButton: false,
                                timer: 1500
                            });
                        })
                        .catch(err => {
                            console.error(err);
                        });
                } else {
                    const textarea = document.createElement("textarea");
                    textarea.value = textToCopy;
                    document.body.appendChild(textarea);
                    textarea.select();
                    document.execCommand("copy");
                    document.body.removeChild(textarea);

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Format SAP berhasil disalin',
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            }

            window.copyFormatted = function(prId) {
                const pr = allPending.find(p => p.id == prId);
                if (!pr) return;

                const deptMap = {
                    engineering: 'BAS-ENG',
                    warehouse: 'BAS-WRH',
                    ite: 'BAS-ENG',
                    produksi: 'BAS-PRD',
                    quality_control: 'BAS-QC',
                    hrga: 'BAS-HRG',
                    expedisi: 'BAS-EXP',
                    timbangan: 'BAS-EXP',
                    hse: 'BAS-HSE'
                };

                let deptCode = deptMap[pr.department] ?? 'BAS-Dept User';

                const dept = (pr.department || '').toLowerCase().trim();
                const userBagian = (pr.user?.bagian || pr.bagian || '').toLowerCase().replace(/[\s_-]+/g, '');
                if (dept === 'engineering' && (userBagian === 'engineering_production' || userBagian.includes(
                        'production') || userBagian.includes('produksi'))) {
                    deptCode = 'BAS-PRD';
                }

                const approvedItems = (pr.items || []).filter(item => item.jenis === 'pr');

                if (approvedItems.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tidak Ada Item Naik PR',
                        text: 'Tidak ada item yang naik PR untuk dicopy ke SAP'
                    });
                    return;
                }

                const totalItems = approvedItems.length;

                if (totalItems > 10) {
                    let chunkOptionsHtml = '';
                    for (let i = 0; i < totalItems; i += 10) {
                        const start = i;
                        const end = Math.min(i + 10, totalItems);
                        chunkOptionsHtml += `
                            <button class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-2.5 copy-chunk-btn" data-start="${start}" data-end="${end}">
                                <span class="text-dark fw-medium">Item ${start + 1} - ${end}</span>
                                <i class="mdi mdi-chevron-right text-muted"></i>
                            </button>
                        `;
                    }

                    Swal.fire({
                        title: '',
                        html: `
                            <div class="text-start px-2">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle p-2 me-3" style="background-color: rgba(59, 130, 246, 0.1);">
                                        <i class="mdi mdi-content-copy text-primary fs-3"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-0 fw-semibold text-dark">Opsi Salin Format SAP</h5>
                                        <small class="text-muted">Terdeteksi <strong>${totalItems}</strong> item untuk PR ini.</small>
                                    </div>
                                </div>
                                <div class="list-group">
                                    <button class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-3 border-primary copy-chunk-btn" data-start="0" data-end="${totalItems}" style="background-color: rgba(59, 130, 246, 0.05); color: #2563eb;">
                                        <div class="d-flex align-items-center">
                                            <i class="mdi mdi-checkbox-multiple-marked-circle-outline fs-5 me-2"></i>
                                            <span class="fw-bold">Salin Semua Item</span>
                                        </div>
                                        <span class="badge bg-primary rounded-pill">${totalItems} item</span>
                                    </button>
                                    <div class="text-muted small my-2 fw-semibold">Atau salin per 10 item:</div>
                                    ${chunkOptionsHtml}
                                </div>
                            </div>
                        `,
                        showConfirmButton: false,
                        showCancelButton: true,
                        cancelButtonText: 'Batal',
                        cancelButtonColor: '#6c757d',
                        didOpen: () => {
                            $('.copy-chunk-btn').off('click').on('click', function() {
                                const start = parseInt($(this).data('start'));
                                const end = parseInt($(this).data('end'));
                                const chunkItems = approvedItems.slice(start, end);
                                copyFormattedRowsToClipboard(chunkItems, deptCode, pr);
                                Swal.close();
                            });
                        }
                    });
                } else {
                    copyFormattedRowsToClipboard(approvedItems, deptCode, pr);
                }
            }

            window.copyKeteranganPR = function(prId) {
                const pr = allPending.find(p => p.id == prId);
                if (!pr) return;

                const prItems = (pr.items || []).filter(item =>
                    item.jenis === 'pr' && item.keterangan && item.keterangan.trim() !== ''
                );

                if (prItems.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tidak Ada Keterangan',
                        text: 'Tidak ada item jenis PR yang memiliki keterangan',
                        confirmButtonColor: '#3085d6'
                    });
                    return;
                }

                const totalItems = prItems.length;

                if (totalItems > 10) {
                    let chunkOptionsHtml = '';
                    for (let i = 0; i < totalItems; i += 10) {
                        const start = i;
                        const end = Math.min(i + 10, totalItems);
                        chunkOptionsHtml += `
                            <button class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-2.5 copy-chunk-ket-btn" data-start="${start}" data-end="${end}">
                                <span class="text-dark fw-medium">Keterangan Item ${start + 1} - ${end}</span>
                                <i class="mdi mdi-chevron-right text-muted"></i>
                            </button>
                        `;
                    }

                    Swal.fire({
                        title: '',
                        html: `
                            <div class="text-start px-2">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle p-2 me-3" style="background-color: rgba(16, 185, 129, 0.1);">
                                        <i class="mdi mdi-content-copy text-success fs-3"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-0 fw-semibold text-dark">Opsi Salin Keterangan PR</h5>
                                        <small class="text-muted">Terdeteksi <strong>${totalItems}</strong> item dengan keterangan.</small>
                                    </div>
                                </div>
                                <div class="list-group">
                                    <button class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-3 border-success copy-chunk-ket-btn" data-start="0" data-end="${totalItems}" style="background-color: rgba(16, 185, 129, 0.05); color: #059669;">
                                        <div class="d-flex align-items-center">
                                            <i class="mdi mdi-checkbox-multiple-marked-circle-outline fs-5 me-2"></i>
                                            <span class="fw-bold">Salin Semua Keterangan</span>
                                        </div>
                                        <span class="badge bg-success rounded-pill">${totalItems} item</span>
                                    </button>
                                    <div class="text-muted small my-2 fw-semibold">Atau salin per 10 item:</div>
                                    ${chunkOptionsHtml}
                                </div>
                            </div>
                        `,
                        showConfirmButton: false,
                        showCancelButton: true,
                        cancelButtonText: 'Batal',
                        cancelButtonColor: '#6c757d',
                        didOpen: () => {
                            $('.copy-chunk-ket-btn').off('click').on('click', function() {
                                const start = parseInt($(this).data('start'));
                                const end = parseInt($(this).data('end'));
                                const chunkItems = prItems.slice(start, end);
                                const textToCopy = chunkItems.map(item => item.keterangan.trim()).join('\n');
                                window.copyToClipboard(textToCopy);
                                Swal.close();
                            });
                        }
                    });
                } else {
                    const textToCopy = prItems.map(item => item.keterangan.trim()).join('\n');
                    window.copyToClipboard(textToCopy);
                }
            }

            $('#btnRefresh').on('click', loadData);
        });
    </script>
@endsection
