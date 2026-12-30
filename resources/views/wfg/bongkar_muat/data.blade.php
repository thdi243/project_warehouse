@extends('layouts.app')

@section('title', '| Data Bongkar Muat')

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">Data Bongkar Muat</h4>
                        <div class="page-title-right d-flex gap-2">
                            <a href="{{ route('wfg.bongkar_muat.download_blank_template') }}" target="_blank"
                                class="btn btn-outline-danger">
                                <i class="ri-file-pdf-line me-1"></i> Template Form Kosong
                            </a>
                            <a href="{{ route('wfg.bongkar_muat.form') }}" class="btn btn-primary">
                                <i class="ri-add-line me-1"></i> Form Muat
                            </a>
                            <a href="{{ route('wfg.bongkar_muat.form_bongkar') }}"
                                class="btn btn-warning text-dark fw-semibold">
                                <i class="ri-add-line me-1"></i> Form Bongkar
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-2">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Search</label>
                                    <div class="search-box">
                                        <input type="text" id="searchInput" class="form-control"
                                            placeholder="Search Document, Wavepick, Shipment...">
                                        <i class="ri-search-line search-icon"></i>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Start Date</label>
                                    <input type="date" id="startDate" class="form-control">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label text-muted small fw-bold text-uppercase">End Date</label>
                                    <input type="date" id="endDate" class="form-control">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Tipe</label>
                                    <select id="tipeFilter" class="form-select">
                                        <option value="">Semua Tipe</option>
                                        <option value="muat">Muat</option>
                                        <option value="bongkar">Bongkar</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Status</label>
                                    <select id="statusFilter" class="form-select">
                                        <option value="">All Status</option>
                                        <option value="draft">Draft</option>
                                        <option value="submitted">Submitted</option>
                                        <option value="approved">Approved</option>
                                        <option value="finished">Finished</option>
                                        <option value="verified">Verified</option>
                                        <option value="rejected">Rejected</option>
                                    </select>
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label text-muted small fw-bold text-uppercase">Flags</label>
                                    <select id="flagsFilter" class="form-select">
                                        <option value="" selected>All</option>
                                        <option value="double_po">2 PO</option>
                                        <option value="cancel_to">Cancel TO</option>
                                        <option value="manual_picking">Manual Picking</option>
                                    </select>
                                </div>
                                <div class="col-md-1 mt-md-4 d-flex gap-2">
                                    <button type="button" class="btn btn-soft-danger flex-fill" id="btnReset">
                                        <i class="ri-refresh-line"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-nowrap" id="bongkarMuatTable">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 50px;">No</th>
                                    <th style="width: 100px;">Tipe</th>
                                    <th>No. Dokumen</th>
                                    <th>No. Mobil</th>
                                    <th>Jam Mulai/Selesai</th>
                                    <th>Status</th>
                                    <th>Verified By</th>
                                    <th>Flags</th>
                                    <th class="text-center" style="width: 150px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Data populated via AJAX -->
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center mt-4" id="paginationContainer"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Add Item Modal --}}
    <div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ri-add-circle-line me-1 text-primary"></i> Tambah Item Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="form-add-item">
                    @csrf
                    <input type="hidden" id="add-item-order-id" name="order_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Material <span class="text-danger">*</span></label>
                            <select name="material_id" id="add-item-material" class="form-select" required></select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Batch Number</label>
                                <input type="text" name="batch_number" id="add-item-batch" class="form-control"
                                    placeholder="Batch...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis <span class="text-danger">*</span></label>
                                <select name="jenis" id="add-item-jenis" class="form-select">
                                    <option value="P">Full Pallet (P)</option>
                                    <option value="R">Receh (R)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="qty" id="add-item-qty" class="form-control"
                                    step="any" min="0.01" required>
                                <small class="text-muted" id="add-item-qty-hint">Pilih material terlebih dahulu</small>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">TO Dummy</label>
                                <input type="text" name="to_dummy" id="add-item-to-dummy" class="form-control"
                                    placeholder="...">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">TO SAP</label>
                                <input type="text" name="to_sap" id="add-item-to-sap" class="form-control"
                                    placeholder="...">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-4">
                                <div class="form-check form-switch form-switch-warning">
                                    <input class="form-check-input" type="checkbox" name="double_po"
                                        id="add-item-double-po" value="1">
                                    <label class="form-check-label" for="add-item-double-po">Double PO</label>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-check form-switch form-switch-danger">
                                    <input class="form-check-input" type="checkbox" name="cancel_to"
                                        id="add-item-cancel-to" value="1">
                                    <label class="form-check-label" for="add-item-cancel-to">Cancel TO</label>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-check form-switch form-switch-success">
                                    <input class="form-check-input" type="checkbox" name="manual_picking"
                                        id="add-item-manual-picking" value="1">
                                    <label class="form-check-label" for="add-item-manual-picking">Manual</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="btn-save-add-item">Save Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Item Modal --}}
    <div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Item Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="form-edit-item">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit-item-id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Material</label>
                            <input type="text" class="form-control bg-light" id="edit-item-material" readonly>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Batch Number</label>
                                <input type="text" name="batch_number" id="edit-item-batch" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jenis</label>
                                <select name="jenis" id="edit-item-jenis" class="form-select">
                                    <option value="P">Full Pallet (P)</option>
                                    <option value="R">Receh (R)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Quantity</label>
                                <input type="number" name="qty" id="edit-item-qty" class="form-control"
                                    step="any">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">TO Dummy</label>
                                <input type="text" name="to_dummy" id="edit-item-to-dummy" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">TO SAP</label>
                                <input type="text" name="to_sap" id="edit-item-to-sap" class="form-control">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-4">
                                <div class="form-check form-switch form-switch-warning">
                                    <input class="form-check-input" type="checkbox" name="double_po"
                                        id="edit-item-double-po" value="1">
                                    <label class="form-check-label" for="edit-item-double-po">Double PO</label>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-check form-switch form-switch-danger">
                                    <input class="form-check-input" type="checkbox" name="cancel_to"
                                        id="edit-item-cancel-to" value="1">
                                    <label class="form-check-label" for="edit-item-cancel-to">Cancel TO</label>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="form-check form-switch form-switch-success">
                                    <input class="form-check-input" type="checkbox" name="manual_picking"
                                        id="edit-item-manual-picking" value="1">
                                    <label class="form-check-label" for="edit-item-manual-picking">Manual</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Header Modal --}}
    <div class="modal fade" id="editHeaderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Bongkar Muat Header</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="form-edit-header">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit-header-id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="tanggal" id="edit-header-tanggal" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Wavepick SMU</label>
                                <input type="text" name="wavepick_smu" id="edit-header-wavepick_smu"
                                    class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Shipment SMU</label>
                                <input type="text" name="shipment_smu" id="edit-header-shipment_smu"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Wavepick BAS</label>
                                <input type="text" name="wavepick_bas" id="edit-header-wavepick_bas"
                                    class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Shipment BAS</label>
                                <input type="text" name="shipment_bas" id="edit-header-shipment_bas"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. Mobil</label>
                                <input type="text" name="no_mobil" id="edit-header-no_mobil" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. Kontainer</label>
                                <input type="text" name="no_kontainer" id="edit-header-no_kontainer"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. Segel BAS</label>
                                <input type="text" name="no_segel_bas" id="edit-header-no_segel_bas"
                                    class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. Segel Vendor</label>
                                <input type="text" name="no_segel_vendor" id="edit-header-no_segel_vendor"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Slipsheet</label>
                                <input type="number" name="jumlah_slipsheet" id="edit-header-slipsheet"
                                    class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">No. ECP</label>
                                <input type="text" name="no_ecp" id="edit-header-no_ecp" class="form-control">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Jumlah TKBM</label>
                                <input type="number" name="jumlah_tkbm" id="edit-header-jumlah_tkbm"
                                    class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Detail Modal --}}
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title"><i class="ri-file-list-3-line me-1 text-primary"></i> Bongkar Muat Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded">
                        <div>
                            <span class="text-muted small">Tipe:</span> <span id="detail-tipe-badge"></span>
                            <span class="ms-3 text-muted small">Status:</span> <span id="detail-status"
                                class="badge bg-primary"></span>
                        </div>
                        <a id="detail-full-page-btn" href="#" target="_blank"
                            class="btn btn-sm btn-outline-primary">
                            <i class="ri-external-link-line me-1"></i> Buka Halaman Penuh
                        </a>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td width="130" class="text-muted">No Dok</td>
                                    <td class="fw-bold">: <span id="detail-no-dok"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">Wavepick SMU</td>
                                    <td class="fw-bold">: <span id="detail-wavepick_smu"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">Shipment SMU</td>
                                    <td class="fw-bold">: <span id="detail-shipment_smu"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">Wavepick BAS</td>
                                    <td class="fw-bold">: <span id="detail-wavepick_bas"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">Shipment BAS</td>
                                    <td class="fw-bold">: <span id="detail-shipment_bas"></span></td>
                                </tr>
                                <tr class="detail-bongkar-only">
                                    <td class="text-muted">No. SPKB</td>
                                    <td class="fw-bold">: <span id="detail-no_spkb"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">No. ECP</td>
                                    <td class="fw-bold">: <span id="detail-no_ecp"></span></td>
                                </tr>
                                <tr class="detail-bongkar-only">
                                    <td class="text-muted">Supplier / Vendor</td>
                                    <td class="fw-bold">: <span id="detail-supplier_vendor"></span></td>
                                </tr>
                                <tr class="detail-bongkar-only">
                                    <td class="text-muted">Tujuan Bongkar</td>
                                    <td class="fw-bold">: <span id="detail-tujuan_bongkar"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Forklift Driver</td>
                                    <td class="fw-bold">: <span id="detail-forklift-driver"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Checker</td>
                                    <td class="fw-bold">: <span id="detail-checker"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Verified By</td>
                                    <td class="fw-bold">: <span id="detail-verificator"></span></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td width="130" class="text-muted">Driver</td>
                                    <td class="fw-bold">: <span id="detail-driver"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">Tujuan / Destinasi</td>
                                    <td class="fw-bold">: <span id="detail-destinasi"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">No. Mobil</td>
                                    <td class="fw-bold">: <span id="detail-no_mobil"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Jam Mulai</td>
                                    <td class="fw-bold">: <span id="detail-jam_muat"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Jam Selesai</td>
                                    <td class="fw-bold">: <span id="detail-jam_selesai"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">No. Kontainer</td>
                                    <td class="fw-bold">: <span id="detail-no_kontainer"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">No. Segel BAS</td>
                                    <td class="fw-bold">: <span id="detail-no_segel_bas"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">No. Segel Vendor</td>
                                    <td class="fw-bold">: <span id="detail-no_segel_vendor"></span></td>
                                </tr>
                                <tr class="detail-muat-only">
                                    <td class="text-muted">Slipsheet</td>
                                    <td class="fw-bold">: <span id="detail-jumlah_slipsheet"></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Jumlah TKBM</td>
                                    <td class="fw-bold">: <span id="detail-jumlah_tkbm"></span></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                        <h6 class="mb-0 fw-bold">Item Details</h6>
                        @if (auth()->user()->hasAnyPermission(['bongkar-muat-plus', 'approval-bongkar-muat', 'data-bongkar-muat-plus']) ||
                                auth()->user()->hasRole('super-admin') ||
                                auth()->user()->hasPermission('super-admin'))
                            <button type="button" class="btn btn-sm btn-primary" id="btn-add-item">
                                <i class="ri-add-line me-1"></i> Tambah Item
                            </button>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm" id="detail-items">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Material</th>
                                    <th>Batch</th>
                                    <th>Jenis</th>
                                    <th>Qty</th>
                                    <th>TO Dummy</th>
                                    <th>TO SAP</th>
                                    <th>Flags</th>
                                    <th>No TO</th>
                                    <th>Qty TO</th>
                                    @if (auth()->user()->hasAnyPermission(['bongkar-muat-plus', 'approval-bongkar-muat', 'data-bongkar-muat-plus']) ||
                                            auth()->user()->hasRole('super-admin') ||
                                            auth()->user()->hasPermission('super-admin'))
                                        <th class="text-center">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: '{{ session('success') }}',
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: '{{ session('error') }}',
                });
            @endif

            function debounce(func, delay) {
                let timeout;
                return function() {
                    const context = this;
                    const args = arguments;
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(context, args), delay);
                };
            }

            window.loadData = function(page = 1) {
                const search = $('#searchInput').val();
                const startDate = $('#startDate').val();
                const endDate = $('#endDate').val();
                const status = $('#statusFilter').val();
                const flags = $('#flagsFilter').val();
                const tipe = $('#tipeFilter').val();
                const tbody = $('#bongkarMuatTable tbody');

                tbody.html(
                    '<tr><td colspan="10" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary" role="status"></div> Loading...</td></tr>'
                );
                $('#paginationContainer').empty();

                $.ajax({
                    url: "{{ route('wfg.bongkar_muat.data') }}",
                    type: "GET",
                    data: {
                        page: page,
                        search: search,
                        start_date: startDate,
                        end_date: endDate,
                        status: status,
                        flags: flags,
                        tipe: tipe
                    },
                    success: function(res) {
                        const paginatedData = res.data;
                        const items = paginatedData.data;

                        tbody.empty();

                        if (res.status && items.length > 0) {
                            $.each(items, function(index, order) {
                                const noUrut = ((paginatedData.current_page - 1) *
                                    paginatedData.per_page) + (index + 1);

                                let statusClass = 'bg-secondary';
                                let statusText = order.status ? order.status.toUpperCase() :
                                    'UNKNOWN';
                                switch (order.status) {
                                    case 'draft':
                                        statusClass = 'bg-soft-secondary text-secondary';
                                        break;
                                    case 'submitted':
                                        statusClass = 'bg-soft-info text-info';
                                        break;
                                    case 'approved':
                                        statusClass = 'bg-soft-primary text-primary';
                                        break;
                                    case 'loading':
                                        statusClass = 'bg-soft-warning text-warning';
                                        break;
                                    case 'finished':
                                        statusClass = 'bg-soft-success text-success';
                                        break;
                                    case 'verified':
                                        statusClass = 'bg-success';
                                        break;
                                    case 'rejected':
                                        statusClass = 'bg-danger';
                                        break;
                                }

                                const verificatorName = order.verificator ? order
                                    .verificator.username : '-';

                                // Store order data for modal
                                const orderJson = encodeURIComponent(JSON.stringify(order));
                                const isBongkar = order.tipe === 'bongkar';
                                const editUrl = (isBongkar ?
                                        "{{ route('wfg.bongkar_muat.form_bongkar') }}" :
                                        "{{ route('wfg.bongkar_muat.form') }}") +
                                    "?draft_id=" + order.id;
                                const tipeBadge = isBongkar ?
                                    '<span class="badge bg-warning text-dark"><i class="ri-download-2-line me-1"></i>BONGKAR</span>' :
                                    '<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="ri-upload-2-line me-1"></i>MUAT</span>';

                                const showUrl = "{{ url('wfg/bongkar-muat/show') }}/" +
                                    order.id;

                                const docNum = order.no_dokumen || (isBongkar ? (order
                                    .no_spkb ||
                                    '<span class="text-muted fst-italic">Draft #' +
                                    order.id + '</span>') : (order.shipment_bas ||
                                    order.shipment_smu ||
                                    '<span class="text-muted fst-italic">Draft #' +
                                    order.id + '</span>'));
                                const tanggalStr = order.tanggal ? order.tanggal.substring(
                                    0, 10) : '-';

                                const mobilBadge = order.no_mobil ?
                                    `<span class="badge bg-soft-dark text-dark fw-bold">${order.no_mobil}</span>` :
                                    '<span class="text-muted">-</span>';
                                const driverSmall = order.driver_name ?
                                    `<small class="text-muted d-block">${order.driver_name}</small>` :
                                    '';

                                const jamMulai = order.jam_muat ? order.jam_muat.substring(
                                    0, 5) : '-';
                                const jamSelesai = order.jam_selesai ? order.jam_selesai
                                    .substring(0, 5) : '-';

                                let flagBadges = [];
                                if (order.details && order.details.length > 0) {
                                    if (order.details.some(d => d.double_po)) flagBadges
                                        .push(
                                            '<span class="badge bg-warning text-dark me-1">2 PO</span>'
                                        );
                                    if (order.details.some(d => d.cancel_to)) flagBadges
                                        .push(
                                            '<span class="badge bg-danger me-1">Cancel TO</span>'
                                        );
                                    if (order.details.some(d => d.manual_picking))
                                        flagBadges.push(
                                            '<span class="badge bg-info">Manual</span>');
                                }
                                const flagsHtml = flagBadges.length > 0 ? flagBadges.join(
                                    '') : '<span class="text-muted">-</span>';

                                let actions = `
                                    <button type="button" class="btn btn-soft-info btn-sm btn-detail" data-order="${orderJson}" title="Quick View Items">
                                        <i class="ri-eye-line"></i>
                                    </button>
                                    @can('permission', 'data-bongkar-muat-plus')
                                        ${order.status === 'draft' ? 
                                            `<a href="${editUrl}" class="btn btn-soft-primary btn-sm" title="Resume Draft"><i class="ri-edit-line"></i></a>` : 
                                            `<button type="button" class="btn btn-soft-primary btn-sm btn-edit" data-order="${orderJson}" title="Edit Items"><i class="ri-edit-line"></i></button>`
                                        }
                                        <button type="button" class="btn btn-soft-danger btn-sm btn-delete" data-id="${order.id}" title="Delete">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                        <button type="button" class="btn btn-soft-warning btn-sm btn-follow-up-checker" data-id="${order.id}" title="Follow Up Checker" ${(order.status === 'submitted' || order.status === 'draft' || order.status === 'approved') && order.checker_id ? '' : 'disabled'}>
                                            <i class="ri-notification-3-line"></i>
                                        </button>
                                    @endcan
                                    <button type="button" class="btn btn-soft-success btn-sm btn-download" data-id="${order.id}" title="Download">
                                        <i class="ri-download-line"></i>
                                    </button>
                                `;

                                const rowHtml = `
                                    <tr>
                                        <td class="text-center fw-medium">${noUrut}</td>
                                        <td>${tipeBadge}</td>
                                        <td>
                                            <div class="fw-bold">${docNum}</div>
                                            <small class="text-muted">${tanggalStr}</small>
                                        </td>
                                        <td>
                                            ${mobilBadge}
                                            ${driverSmall}
                                        </td>
                                        <td>
                                            <span class="badge bg-soft-info text-dark fw-bold">${jamMulai} WIB</span><br>
                                            <span class="badge bg-soft-info text-dark fw-bold">${jamSelesai} WIB</span>
                                        </td>
                                        <td><span class="badge ${statusClass}">${statusText}</span></td>
                                        <td>${verificatorName}</td>
                                        <td>${flagsHtml}</td>
                                        <td class="text-center">
                                            <div class="d-flex gap-1 justify-content-center">
                                                ${actions}
                                            </div>
                                        </td>
                                    </tr>
                                `;
                                tbody.append(rowHtml);
                            });
                            renderPagination(paginatedData);
                        } else {
                            tbody.append(
                                '<tr><td colspan="10" class="text-center py-4">No bongkar muat records found.</td></tr>'
                            );
                        }
                    },
                    error: function(xhr) {
                        console.error("Error loading data", xhr);
                        tbody.append(
                            '<tr><td colspan="10" class="text-center py-4 text-danger">Failed to load data.</td></tr>'
                        );
                    }
                });
            }

            function renderPagination(data) {
                const container = $("#paginationContainer");
                container.empty();

                if (!data || data.last_page <= 1) return;

                let current = data.current_page;
                let last = data.last_page;

                let paginationHtml =
                    '<nav aria-label="Page navigation"><ul class="pagination pagination-separated justify-content-center mb-0">';

                const prevDisabled = current === 1 ? 'disabled' : '';
                paginationHtml +=
                    `<li class="page-item ${prevDisabled}"><a class="page-link" href="#" data-page="${current - 1}">Previous</a></li>`;

                let start = Math.max(1, current - 2);
                let end = Math.min(last, current + 2);

                if (start > 1) {
                    paginationHtml +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`;
                    if (start > 2) {
                        paginationHtml += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                }

                for (let i = start; i <= end; i++) {
                    const activeClass = current === i ? 'active' : '';
                    paginationHtml +=
                        `<li class="page-item ${activeClass}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                }

                if (end < last) {
                    if (end < last - 1) {
                        paginationHtml += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                    paginationHtml +=
                        `<li class="page-item"><a class="page-link" href="#" data-page="${last}">${last}</a></li>`;
                }

                const nextDisabled = current === last ? 'disabled' : '';
                paginationHtml +=
                    `<li class="page-item ${nextDisabled}"><a class="page-link" href="#" data-page="${current + 1}">Next</a></li>`;

                paginationHtml += '</ul></nav>';
                container.append(paginationHtml);

                $('#paginationContainer .page-link').on('click', function(e) {
                    e.preventDefault();
                    const page = $(this).data('page');
                    if (!page || $(this).closest('.page-item').hasClass('disabled')) return;
                    loadData(page);
                });
            }

            loadData();

            $('#searchInput').keyup(debounce(function() {
                loadData(1);
            }, 500));

            $('#btnFilter').click(function() {
                loadData(1);
            });

            $('#btnReset').click(function() {
                $('#searchInput').val('');
                $('#startDate').val('');
                $('#endDate').val('');
                $('#statusFilter').val('');
                $('#flagsFilter').val('');
                $('#tipeFilter').val('');
                loadData(1);
            });

            $('#startDate, #endDate, #statusFilter, #flagsFilter, #tipeFilter').change(function() {
                loadData(1);
            });

            const canManageItems =
                {{ auth()->user()->hasAnyPermission(['bongkar-muat-plus', 'approval-bongkar-muat', 'data-bongkar-muat-plus']) ||auth()->user()->hasRole('super-admin') ||auth()->user()->hasPermission('super-admin')? 'true': 'false' }};

            function renderDetailItems(details) {
                let detailsHtml = '';
                if (details && details.length > 0) {
                    details.forEach((detail, index) => {
                        const materialName = detail.material ? detail.material.nama_barang : '-';
                        const materialCode = detail.material ? detail.material.mid_barang : '-';
                        const actionButtons = canManageItems ? `
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-soft-info btn-edit-item" 
                                    data-item='${encodeURIComponent(JSON.stringify(detail))}'>
                                    <i class="ri-edit-2-line"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-soft-danger btn-delete-item" 
                                    data-id="${detail.id}">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            </td>
                        ` : '';

                        detailsHtml += `
                            <tr>
                                <td class="text-center">${index + 1}</td>
                                <td>${materialCode}<br><small class="text-muted">${materialName}</small></td>
                                <td>${detail.batch_number || '-'}</td>
                                <td class="text-center">${detail.jenis === 'P' ? '<span class="badge badge-soft-success">P</span>' : (detail.jenis === 'R' ? '<span class="badge badge-soft-danger">R</span>' : (detail.jenis || '-'))}</td>
                                <td class="text-center">${detail.qty || 0}</td>
                                <td class="text-center small">${detail.to_dummy || '-'}</td>
                                <td class="text-center small">${detail.to_sap || '-'}</td>
                                <td class="text-center">
                                    ${detail.double_po ? '<span class="badge bg-soft-warning text-warning">2 PO</span>' : ''}
                                    ${detail.cancel_to ? '<span class="badge bg-soft-danger text-danger">Cancel TO</span>' : ''}
                                    ${detail.manual_picking ? '<span class="badge bg-soft-success text-success">Manual Picking</span>' : ''}
                                </td>
                                <td class="text-center">${detail.no_to || '-'}</td>
                                <td class="text-center">${detail.qty_to || '-'}</td>
                                ${actionButtons}
                            </tr>
                        `;
                    });
                } else {
                    const colspan = canManageItems ? 10 : 9;
                    detailsHtml =
                        `<tr><td colspan="${colspan}" class="text-center py-3 text-muted">No items found</td></tr>`;
                }
                $('#detail-items tbody').html(detailsHtml);
            }

            function reloadOrderDetail(orderId, showDetailModal = true) {
                $.ajax({
                    url: "{{ url('wfg/bongkar-muat/show') }}/" + orderId,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (res.status && res.order) {
                            window.currentOrder = res.order;
                            renderDetailItems(res.order.details);
                            if (showDetailModal) {
                                $('#detailModal').modal('show');
                            }
                        }
                    },
                    error: function(xhr) {
                        console.error("Gagal memuat detail data terbaru", xhr);
                        if (showDetailModal) {
                            $('#detailModal').modal('show');
                        }
                    }
                });
            }

            $(document).on('click', '.btn-detail', function() {
                const order = JSON.parse(decodeURIComponent($(this).data('order')));

                // Store order in window for header edit
                window.currentOrder = order;

                const isBongkar = order.tipe === 'bongkar';
                const showUrl = "{{ url('wfg/bongkar-muat/show') }}/" + order.id;
                $('#detail-full-page-btn').attr('href', showUrl);

                if (isBongkar) {
                    $('#detail-tipe-badge').html(
                        '<span class="badge bg-warning text-dark"><i class="ri-download-2-line me-1"></i>BONGKAR</span>'
                    );
                    $('.detail-bongkar-only').show();
                    $('.detail-muat-only').hide();
                } else {
                    $('#detail-tipe-badge').html(
                        '<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="ri-upload-2-line me-1"></i>MUAT</span>'
                    );
                    $('.detail-bongkar-only').hide();
                    $('.detail-muat-only').show();
                }

                $('#detail-no-dok').text(order.no_dokumen || '-');
                $('#detail-wavepick_smu').text(order.wavepick_smu || '-');
                $('#detail-shipment_smu').text(order.shipment_smu || '-');
                $('#detail-wavepick_bas').text(order.wavepick_bas || '-');
                $('#detail-shipment_bas').text(order.shipment_bas || '-');
                $('#detail-no_spkb').text(order.no_spkb || '-');
                $('#detail-no_ecp').text(order.no_ecp || '-');
                $('#detail-supplier_vendor').text(order.supplier_vendor || '-');
                $('#detail-tujuan_bongkar').text(order.tujuan_bongkar || '-');
                $('#detail-status').text(order.status ? order.status.toUpperCase() : '-');
                $('#detail-forklift-driver').text(order.forklift_driver ? order.forklift_driver.username :
                    '-');
                $('#detail-driver').text(order.driver_name ? order.driver_name : '-');
                $('#detail-checker').text(order.checker ? order.checker.username : '-');
                $('#detail-verificator').text(order.verificator ? order.verificator.username : '-');
                $('#detail-destinasi').text(order.destinasi ? order.destinasi.destinasi : '-');
                $('#detail-no_mobil').text(order.no_mobil || '-');
                $('#detail-jam_muat').text(order.jam_muat || '-');
                $('#detail-jam_selesai').text(order.jam_selesai || '-');
                $('#detail-no_kontainer').text(order.no_kontainer || '-');
                $('#detail-no_segel_bas').text(order.no_segel_bas || '-');
                $('#detail-no_segel_vendor').text(order.no_segel_vendor || '-');
                $('#detail-jumlah_slipsheet').text(order.jumlah_slipsheet || '0');
                $('#detail-jumlah_tkbm').text(order.jumlah_tkbm ? (order.jumlah_tkbm + ' Orang') : '-');

                renderDetailItems(order.details);

                $('#detailModal').modal('show');
            });

            $(document).on('click', '.btn-delete', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Apakah anda yakin?',
                    text: "Data Bongkar Muat ini akan dihapus!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('wfg/bongkar-muat') }}/" + id,
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                Swal.fire('Deleted!', response.message, 'success');
                                loadData();
                            },
                            error: function(xhr) {
                                Swal.fire('Error!', xhr.responseJSON ? xhr.responseJSON
                                    .message : 'Gagal menghapus data', 'error');
                            }
                        });
                    }
                });
            });

            $(document).on('click', '.btn-download', function() {
                const id = $(this).data('id');

                window.open("{{ url('wfg/bongkar-muat/download') }}/" + id);
            });

            $(document).on('click', '.btn-follow-up-checker', function() {
                const id = $(this).data('id');
                const button = $(this);

                Swal.fire({
                    title: 'Kirim follow up?',
                    text: 'Checker akan menerima notifikasi approval Bongkar Muat.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Kirim',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    button.prop('disabled', true);

                    $.ajax({
                        url: "{{ url('wfg/bongkar-muat/follow-up-checker') }}/" + id,
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            Swal.fire('Berhasil', response.message, 'success');
                        },
                        error: function(xhr) {
                            Swal.fire('Gagal', xhr.responseJSON?.message ||
                                'Follow up gagal dikirim.', 'error');
                        },
                        complete: function() {
                            button.prop('disabled', false);
                        }
                    });
                });
            });

            // Add Item Logic
            let isModalTransitioning = false;

            $('#add-item-material').select2({
                dropdownParent: $('#addItemModal'),
                placeholder: 'Cari Material (MID / Nama)...',
                width: '100%',
                minimumInputLength: 2,
                ajax: {
                    url: "{{ route('wfg.bongkar_muat.search_materials') }}",
                    dataType: 'json',
                    data: params => ({
                        q: params.term
                    }),
                    processResults: data => ({
                        results: data
                    })
                }
            }).on('select2:select', function(e) {
                const data = e.params.data;
                const jenis = $('#add-item-jenis').val();
                if (jenis === 'P' && data.qty_box) {
                    $('#add-item-qty').val(data.qty_box).prop('readonly', true);
                    $('#add-item-qty-hint').text('Ambil dari Qty Box Master (' + data.qty_box + ')');
                } else if (jenis === 'R') {
                    $('#add-item-qty').prop('readonly', false);
                    $('#add-item-qty-hint').text(data.qty_box ? 'Maksimal ' + data.qty_box :
                        'Kuantitas receh');
                }
            });

            $('#add-item-jenis').on('change', function() {
                const jenis = $(this).val();
                const selectData = $('#add-item-material').select2('data');
                const materialData = selectData && selectData.length > 0 ? selectData[0] : null;

                if (jenis === 'P') {
                    if (materialData && materialData.qty_box) {
                        $('#add-item-qty').val(materialData.qty_box);
                        $('#add-item-qty-hint').text('Ambil dari Qty Box Master (' + materialData.qty_box +
                            ')');
                    } else {
                        $('#add-item-qty-hint').text('Ambil dari Qty Box Master');
                    }
                    $('#add-item-qty').prop('readonly', true);
                } else {
                    $('#add-item-qty').prop('readonly', false);
                    $('#add-item-qty-hint').text(materialData && materialData.qty_box ? 'Maksimal ' +
                        materialData.qty_box : 'Kuantitas receh');
                }
            });

            // Mutual exclusivity for Add Item Modal
            $('#add-item-cancel-to').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#add-item-double-po').prop('checked', false);
                    $('#add-item-manual-picking').prop('checked', false);
                }
            });

            $('#add-item-double-po').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#add-item-cancel-to').prop('checked', false);
                }
            });

            $('#add-item-manual-picking').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#add-item-cancel-to').prop('checked', false);
                }
            });

            // Open Add Item Modal
            $(document).on('click', '#btn-add-item', function() {
                if (!window.currentOrder) return;

                $('#form-add-item')[0].reset();
                $('#add-item-order-id').val(window.currentOrder.id);
                $('#add-item-material').val(null).trigger('change');
                $('#add-item-jenis').val('P');
                $('#add-item-qty').val('').prop('readonly', false);
                $('#add-item-qty-hint').text('Pilih material terlebih dahulu');
                $('#add-item-double-po').prop('checked', false);
                $('#add-item-cancel-to').prop('checked', false);
                $('#add-item-manual-picking').prop('checked', false);

                isModalTransitioning = true;
                $('#detailModal').modal('hide');
                $('#addItemModal').modal('show');
            });

            $('#addItemModal').on('hidden.bs.modal', function() {
                if (isModalTransitioning && window.currentOrder) {
                    isModalTransitioning = false;
                    $('#detailModal').modal('show');
                }
            });

            // Submit Add Item
            $('#form-add-item').on('submit', function(e) {
                e.preventDefault();
                const orderId = $('#add-item-order-id').val();
                if (!orderId) return;

                const materialId = $('#add-item-material').val();
                if (!materialId) {
                    Swal.fire('Perhatian', 'Pilih material terlebih dahulu.', 'warning');
                    return;
                }

                const qty = parseFloat($('#add-item-qty').val());
                if (!qty || qty <= 0) {
                    Swal.fire('Perhatian', 'Kuantitas harus lebih dari 0.', 'warning');
                    return;
                }

                const selectData = $('#add-item-material').select2('data');
                const materialData = selectData && selectData.length > 0 ? selectData[0] : null;
                const jenis = $('#add-item-jenis').val();

                if (jenis === 'R' && materialData && materialData.qty_box && qty > materialData.qty_box) {
                    Swal.fire('Perhatian',
                        `Kuantitas untuk Receh (R) tidak boleh melebihi Qty Box Master (${materialData.qty_box}).`,
                        'warning');
                    return;
                }

                const formData = $(this).serialize();
                const btn = $('#btn-save-add-item');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm" role="status"></span> Menyimpan...');

                $.ajax({
                    url: "{{ url('wfg/bongkar-muat/store-item') }}/" + orderId,
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        btn.prop('disabled', false).text('Save Item');
                        if (response.status) {
                            isModalTransitioning = false;
                            $('#addItemModal').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            reloadOrderDetail(orderId, true);
                            loadData();
                        }
                    },
                    error: function(xhr) {
                        btn.prop('disabled', false).text('Save Item');
                        Swal.fire('Error', xhr.responseJSON?.message ||
                            'Gagal menambahkan item', 'error');
                    }
                });
            });

            // Edit Item Logic
            $(document).on('click', '.btn-edit-item', function() {
                const detail = JSON.parse(decodeURIComponent($(this).data('item')));

                $('#edit-item-id').val(detail.id);
                $('#edit-item-material').val(
                    detail.material ? `[${detail.material.mid_barang}] ${detail.material.nama_barang}` :
                    '-');
                $('#edit-item-batch').val(detail.batch_number);
                $('#edit-item-jenis').val(detail.jenis);
                $('#edit-item-qty').val(detail.qty);
                $('#edit-item-to-dummy').val(detail.to_dummy);
                $('#edit-item-to-sap').val(detail.to_sap);
                $('#edit-item-double-po').prop('checked', detail.double_po == 1);
                $('#edit-item-cancel-to').prop('checked', detail.cancel_to == 1);
                $('#edit-item-manual-picking').prop('checked', detail.manual_picking == 1);

                isModalTransitioning = true;
                $('#detailModal').modal('hide');
                $('#editItemModal').modal('show');
            });

            // Optional: Restore detail modal when edit modal is closed
            $('#editItemModal').on('hidden.bs.modal', function() {
                if (isModalTransitioning && window.currentOrder) {
                    isModalTransitioning = false;
                    $('#detailModal').modal('show');
                }
            });

            // Mutual exclusivity for Edit Item Modal
            $('#edit-item-cancel-to').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#edit-item-double-po').prop('checked', false);
                    $('#edit-item-manual-picking').prop('checked', false);
                }
            });

            $('#edit-item-double-po').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#edit-item-cancel-to').prop('checked', false);
                }
            });

            $('#edit-item-manual-picking').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#edit-item-cancel-to').prop('checked', false);
                }
            });

            $('#form-edit-item').on('submit', function(e) {
                e.preventDefault();
                const id = $('#edit-item-id').val();
                const formData = $(this).serialize();

                $.ajax({
                    url: "{{ url('wfg/bongkar-muat/update-item') }}/" + id,
                    type: 'PUT',
                    data: formData,
                    success: function(response) {
                        if (response.status) {
                            isModalTransitioning = false;
                            $('#editItemModal').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            });
                            if (window.currentOrder) {
                                reloadOrderDetail(window.currentOrder.id, true);
                            }
                            loadData(); // Refresh main list
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON.message :
                            'Failed to update item', 'error');
                    }
                });
            });

            // Delete Item Logic
            $(document).on('click', '.btn-delete-item', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus Item?',
                    text: "Item ini akan dihapus dari Bongkar Muat!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('wfg/bongkar-muat/delete-item') }}/" + id,
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                if (response.status) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Deleted!',
                                        text: response.message,
                                        timer: 1500,
                                        showConfirmButton: false
                                    });
                                    if (window.currentOrder) {
                                        reloadOrderDetail(window.currentOrder.id, true);
                                    }
                                    loadData();
                                }
                            },
                            error: function(xhr) {
                                Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON
                                    .message : 'Failed to delete item', 'error');
                            }
                        });
                    }
                });
            });

            // Edit Header Logic
            $(document).on('click', '.btn-edit', function() {
                const order = JSON.parse(decodeURIComponent($(this).data('order')));
                if (!order) return;

                $('#edit-header-id').val(order.id);
                $('#edit-header-tanggal').val(order.tanggal);
                $('#edit-header-wavepick_smu').val(order.wavepick_smu);
                $('#edit-header-shipment_smu').val(order.shipment_smu);
                $('#edit-header-wavepick_bas').val(order.wavepick_bas);
                $('#edit-header-shipment_bas').val(order.shipment_bas);
                $('#edit-header-no_mobil').val(order.no_mobil);
                $('#edit-header-no_kontainer').val(order.no_kontainer);
                $('#edit-header-no_segel_bas').val(order.no_segel_bas);
                $('#edit-header-no_segel_vendor').val(order.no_segel_vendor);
                $('#edit-header-slipsheet').val(order.jumlah_slipsheet);
                $('#edit-header-no_ecp').val(order.no_ecp || '');
                $('#edit-header-jumlah_tkbm').val(order.jumlah_tkbm || '');

                $('#editHeaderModal').modal('show');
            });

            $('#editHeaderModal').on('hidden.bs.modal', function() {
                // No need to restore detail modal anymore as we open from main table
            });

            $('#form-edit-header').on('submit', function(e) {
                e.preventDefault();
                const id = $('#edit-header-id').val();
                const formData = $(this).serialize();

                $.ajax({
                    url: "{{ url('wfg/bongkar-muat/update') }}/" + id,
                    type: 'PUT',
                    data: formData,
                    success: function(response) {
                        if (response.status) {
                            $('#editHeaderModal').modal('hide');
                            Swal.fire('Success', response.message, 'success');
                            loadData(); // Refresh list
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON ? xhr.responseJSON.message :
                            'Failed to update header', 'error');
                    }
                });
            });
        });
    </script>
@endsection
