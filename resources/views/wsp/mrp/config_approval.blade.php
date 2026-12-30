@extends('layouts.app')

@section('title', '| Konfigurasi Matrix Approval MRP (Departemen & Bagian)')

@section('styles')
    <style>
        /* Select2 Bootstrap 5 Styling di dalam Modal */
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
            padding: 4px 10px;
            font-size: 13.5px;
            border-color: var(--vz-border-color, #ced4da) !important;
            border-radius: 6px;
            box-shadow: none !important;
        }

        .select2-container--bootstrap-5.select2-container--focus .select2-selection,
        .select2-container--bootstrap-5.select2-container--open .select2-selection,
        .select2-container--bootstrap-5 .select2-dropdown,
        .select2-container--bootstrap-5 .select2-search__field,
        .select2-container--bootstrap-5 .select2-search__field:focus {
            border-color: var(--vz-border-color, #ced4da) !important;
            box-shadow: none !important;
            outline: none !important;
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            color: #212529;
            line-height: 28px;
        }

        .select2-dropdown {
            z-index: 1065 !important;
            font-size: 13px;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-search__field {
            font-size: 13px !important;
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
                        <h4 class="mb-sm-0 font-size-18">Konfigurasi Matrix Approval MRP (Departemen & Bagian)</h4>
                        <div class="page-title-right">
                            <button class="btn btn-primary" id="btnOpenAddRule">
                                <i class="mdi mdi-plus-circle me-1"></i> Tambah Rule Approval
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Workflow 5 Level Banner Card -->
            <div class="card shadow-sm border-0 mb-4 bg-light">
                <div class="card-body py-3">
                    <h6 class="fw-bold mb-3 text-dark">
                        <i class="mdi mdi-sitemap text-primary me-1"></i> Standar Alur Approval Workflow MRP (5 Level):
                    </h6>
                    <div class="row g-2 text-center small">
                        <div class="col-md">
                            <div class="p-2 border rounded shadow-sm h-100 border-secondary">
                                <span class="badge bg-secondary mb-1">Level 1</span>
                                <div class="fw-bold text-dark">User Pengaju</div>
                                <div class="text-muted" style="font-size: 11px;">Otomatis Disetujui Pemohon Saat Submit
                                </div>
                            </div>
                        </div>
                        <div class="col-md-auto d-none d-md-flex align-items-center text-muted">
                            <i class="mdi mdi-arrow-right fs-4"></i>
                        </div>
                        <div class="col-md">
                            <div class="p-2 border rounded shadow-sm h-100 border-info">
                                <span class="badge bg-info mb-1">Level 2</span>
                                <div class="fw-bold text-dark">SPV Bagian / User</div>
                                <div class="text-muted" style="font-size: 11px;">Supervisor Bagian & Departemen Pemohon
                                </div>
                            </div>
                        </div>
                        <div class="col-md-auto d-none d-md-flex align-items-center text-muted">
                            <i class="mdi mdi-arrow-right fs-4"></i>
                        </div>
                        <div class="col-md">
                            <div class="p-2 border rounded shadow-sm h-100 border-primary">
                                <span class="badge bg-primary mb-1">Level 3</span>
                                <div class="fw-bold text-dark">Dept Head User</div>
                                <div class="text-muted" style="font-size: 11px;">Kepala Departemen Pemohon</div>
                            </div>
                        </div>
                        <div class="col-md-auto d-none d-md-flex align-items-center text-muted">
                            <i class="mdi mdi-arrow-right fs-4"></i>
                        </div>
                        <div class="col-md">
                            <div class="p-2 border rounded shadow-sm h-100 border-success">
                                <span class="badge bg-success mb-1">Level 4</span>
                                <div class="fw-bold text-dark">Dept Head Warehouse</div>
                                <div class="text-success fw-semibold" style="font-size: 11px;"><i
                                        class="mdi mdi-check-circle"></i> Auto Approve System</div>
                            </div>
                        </div>
                        <div class="col-md-auto d-none d-md-flex align-items-center text-muted">
                            <i class="mdi mdi-arrow-right fs-4"></i>
                        </div>
                        <div class="col-md">
                            <div class="p-2 border rounded shadow-sm h-100 border-dark">
                                <span class="badge bg-dark mb-1">Level 5</span>
                                <div class="fw-bold text-dark">Admin WSP</div>
                                <div class="text-muted" style="font-size: 11px;">Persetujuan Akhir & Eksekusi SAP</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Matrix Rules -->
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="row mb-3 align-items-center g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Filter Departemen</label>
                            <select id="filterDeptConfig" class="form-select">
                                <option value="">Semua Departemen</option>
                                @foreach ($departemens as $d)
                                    <option value="{{ $d }}">{{ strtoupper(str_replace('_', ' ', $d)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Filter Bagian</label>
                            <select id="filterBagianConfig" class="form-select">
                                <option value="">Semua Bagian</option>
                                <option value="ALL">Khusus General (Tanpa Bagian)</option>
                                @foreach ($bagians as $b)
                                    @php
                                        $val = $b->bagian ?? $b->nama;
                                        $label = $b->nama ?? strtoupper(str_replace('_', ' ', $b->bagian));
                                        $deptLabel = $b->departemen ?? '';
                                    @endphp
                                    <option value="{{ $val }}" data-dept="{{ $deptLabel }}">
                                        {{ strtoupper($label) }} {{ $deptLabel ? '(' . strtoupper($deptLabel) . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 text-md-end mt-3 mt-md-0 d-flex align-items-end justify-content-md-end">
                            <button class="btn btn-outline-secondary" id="btnRefreshConfigs">
                                <i class="mdi mdi-refresh me-1"></i> Refresh Matrix
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="text-center" width="4%">No</th>
                                    <th>Departemen</th>
                                    <th>Bagian Pemohon</th>
                                    <th>Level</th>
                                    <th>Role</th>
                                    <th>Approver</th>
                                    <th>Jabatan</th>
                                    <th class="text-center" width="12%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyConfigList">
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Memuat matrix approval...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Form Add/Edit Rule -->
    <div class="modal fade" id="modalConfigRule" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title" id="modalConfigTitle">
                        <i class="mdi mdi-playlist-plus text-primary me-1"></i> Atur Rule Approval Matrix
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formConfigRule">
                    @csrf
                    <input type="hidden" name="rule_id" id="cfgRuleId" value="">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Departemen Pemohon <span
                                    class="text-danger">*</span></label>
                            <select name="departemen" id="cfgDepartemen" class="form-select" required>
                                <option value="">Pilih Departemen...</option>
                                @foreach ($departemens as $d)
                                    <option value="{{ $d }}">{{ strtoupper(str_replace('_', ' ', $d)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Bagian Pemohon <span class="text-muted">(Pilih
                                    untuk aturan spesifik bagian)</span></label>
                            <select name="bagian" id="cfgBagian" class="form-select">
                                <option value="">-- Semua Bagian (General Departemen) --</option>
                                @foreach ($bagians as $b)
                                    @php
                                        $val = $b->bagian ?? $b->nama;
                                        $label = $b->nama ?? strtoupper(str_replace('_', ' ', $b->bagian));
                                        $deptLabel = $b->departemen ?? '';
                                    @endphp
                                    <option value="{{ $val }}" data-dept="{{ $deptLabel }}">
                                        {{ strtoupper($label) }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">
                                *Pilih bagian jika SPV spesifik untuk bagian ini. Kosongkan jika berlaku untuk seluruh
                                departemen (misal: Dept Head).
                            </small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tingkatan / Level Approval <span
                                    class="text-danger">*</span></label>
                            <select name="level" id="cfgLevel" class="form-select" required>
                                <option value="2">Level 2 - SPV User</option>
                                <option value="3">Level 3 - Dept Head User</option>
                                <option value="4">Level 4 - Dept Head Warehouse</option>
                                <option value="5">Level 5 - Admin WSP</option>
                                <option value="1">Level 1 - User Pengaju</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Peran / Role Label <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="role_name" id="cfgRoleName" class="form-control"
                                placeholder="Contoh: SPV Mechanical Engineering" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">
                                <i class="mdi mdi-account-search text-primary me-1"></i> Pilih User Approver <span
                                    class="text-danger">*</span>
                            </label>
                            <select name="approver_id" id="cfgApproverId" class="form-select" required>
                                <option value="">-- Ketik untuk mencari user / approver --</option>
                                @foreach ($users->sortBy(fn($u) => strtolower($u->nama_lengkap ?: $u->username)) as $u)
                                    <option value="{{ $u->id }}" data-dept="{{ $u->departemen }}"
                                        data-bagian="{{ $u->bagian }}">
                                        {{ $u->nama_lengkap ?: $u->username }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 11px;">
                                *Gunakan kotak pencarian di atas untuk mencari nama, jabatan, atau bagian user dengan cepat.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="mdi mdi-content-save me-1"></i> Simpan Rule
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
            const allBagians = @json($bagians);
            let currentConfigsList = [];

            // Fungsi inisialisasi Select2 dengan Search Box & Theme Bootstrap 5
            function initApproverSelect2() {
                if ($('#cfgApproverId').hasClass('select2-hidden-accessible')) {
                    $('#cfgApproverId').select2('destroy');
                }
                $('#cfgApproverId').select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalConfigRule'),
                    width: '100%',
                    placeholder: '-- Ketik nama --',
                    allowClear: true
                });
            }

            initApproverSelect2();

            $('#modalConfigRule').on('shown.bs.modal', function() {
                initApproverSelect2();
            });

            function filterBagianDropdown(targetSelectId, selectedDept, currentVal = '') {
                const $select = $(targetSelectId);
                $select.empty();

                if (targetSelectId === '#filterBagianConfig') {
                    $select.append('<option value="">Semua Bagian</option>');
                    $select.append('<option value="ALL">Khusus General (Tanpa Bagian)</option>');
                } else {
                    $select.append('<option value="">-- Semua Bagian (General Departemen) --</option>');
                }

                const cleanSelected = (selectedDept || '').toLowerCase().replace(/[\s_]+/g, '');

                const filtered = cleanSelected ?
                    allBagians.filter(b => {
                        const bDept = (b.departemen || '').toLowerCase().replace(/[\s_]+/g, '');
                        const bCode = (b.dept_code || '').toLowerCase();
                        return bDept === cleanSelected || bCode === cleanSelected;
                    }) :
                    allBagians;

                filtered.forEach(b => {
                    const val = b.bagian || b.nama;
                    const label = b.nama ? b.nama.toUpperCase() : (b.bagian || '').replace(/_/g, ' ')
                        .toUpperCase();
                    const isSelected = (currentVal && (currentVal.toLowerCase() === (val || '')
                            .toLowerCase() || currentVal.toLowerCase() === (b.nama || '').toLowerCase()
                        )) ?
                        'selected' : '';
                    $select.append(`<option value="${val}" ${isSelected}>${label}</option>`);
                });
            }

            function loadConfigs() {
                const dept = $('#filterDeptConfig').val();
                const bagian = $('#filterBagianConfig').val();
                $('#tbodyConfigList').html(
                    '<tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat matrix...</td></tr>'
                );

                $.get("{{ route('stock.mrp.config.data') }}", {
                    departemen: dept,
                    bagian: bagian
                }, function(res) {
                    if (!res.success || !res.data || res.data.length === 0) {
                        currentConfigsList = [];
                        $('#tbodyConfigList').html(
                            '<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada aturan approval untuk kombinasi filter ini.</td></tr>'
                        );
                        return;
                    }

                    currentConfigsList = res.data;
                    let rows = '';
                    res.data.forEach((cfg, idx) => {
                        const approver = cfg.approver;
                        const approverName = approver ? (approver.nama_lengkap || approver
                            .username) : '-';
                        const approverDept = approver ? (approver.departemen ? approver.departemen
                            .toUpperCase() : '-') : '-';
                        const approverBagian = approver && approver.bagian ?
                            ` (${approver.bagian.toUpperCase()})` : '';
                        const approverRole = approver && approver.jabatan ?
                            `${approver.jabatan.toUpperCase()} - ` : '';

                        let badgeLevel =
                            `<span class="badge badge-soft-secondary">Level ${cfg.level}</span>`;
                        if (cfg.level === 1) badgeLevel =
                            `<span class="badge badge-soft-secondary">Level 1 - User Pengaju</span>`;
                        else if (cfg.level === 2) badgeLevel =
                            `<span class="badge badge-soft-info">Level 2 - SPV User</span>`;
                        else if (cfg.level === 3) badgeLevel =
                            `<span class="badge badge-soft-primary">Level 3 - Dept Head</span>`;
                        else if (cfg.level === 4) badgeLevel =
                            `<span class="badge badge-soft-success">Level 4 - Dept Head WH (Auto)</span>`;
                        else if (cfg.level === 5) badgeLevel =
                            `<span class="badge badge-soft-dark">Level 5 - Admin WSP</span>`;

                        const bagianLabel = cfg.bagian ?
                            `<span class="badge badge-soft-primary border border-primary px-2 py-1 font-monospace">${cfg.bagian.toUpperCase()}</span>` :
                            `<span class="badge bg-light text-muted border px-2 py-1">Semua Bagian</span>`;

                        rows += `
                        <tr>
                            <td class="text-center">${idx + 1}</td>
                            <td class="fw-bold text-uppercase">${cfg.departemen}</td>
                            <td>${bagianLabel}</td>
                            <td>${badgeLevel}</td>
                            <td><b>${cfg.role_name}</b></td>
                            <td class="fw-semibold text-dark">${approverName}</td>
                            <td class="small text-muted">${approverRole}${approverDept}${approverBagian}</td>
                            <td class="text-center text-nowrap">
                                <button class="btn btn-sm btn-outline-warning btnEditRule me-1" data-id="${cfg.id}" title="Edit Rule">
                                    <i class="mdi mdi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger btnDeleteRule" data-id="${cfg.id}" title="Hapus Rule">
                                    <i class="mdi mdi-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    });
                    $('#tbodyConfigList').html(rows);
                });
            }

            $('#filterDeptConfig').on('change', function() {
                const dept = $(this).val();
                filterBagianDropdown('#filterBagianConfig', dept);
                loadConfigs();
            });

            $('#filterBagianConfig').on('change', loadConfigs);
            $('#btnRefreshConfigs').on('click', loadConfigs);

            // Buka Modal Tambah
            $('#btnOpenAddRule').on('click', function() {
                $('#formConfigRule')[0].reset();
                $('#cfgRuleId').val('');
                $('#cfgApproverId').val('').trigger('change');
                $('#modalConfigTitle').html(
                    '<i class="mdi mdi-plus-circle text-primary me-1"></i> Tambah Rule Approval Matrix');

                const currentDept = $('#filterDeptConfig').val();
                if (currentDept) {
                    $('#cfgDepartemen').val(currentDept);
                    filterBagianDropdown('#cfgBagian', currentDept);
                } else {
                    filterBagianDropdown('#cfgBagian', '');
                }
                $('#modalConfigRule').modal('show');
                updateDefaultRoleName();
            });

            // Buka Modal Edit
            $(document).on('click', '.btnEditRule', function() {
                const id = $(this).data('id');
                const cfg = currentConfigsList.find(c => c.id == id);
                if (!cfg) return;

                $('#formConfigRule')[0].reset();
                $('#cfgRuleId').val(cfg.id);
                $('#modalConfigTitle').html(
                    '<i class="mdi mdi-pencil text-warning me-1"></i> Edit Rule Approval Matrix');

                $('#cfgDepartemen').val(cfg.departemen);
                filterBagianDropdown('#cfgBagian', cfg.departemen, cfg.bagian || '');
                if (cfg.bagian) {
                    $('#cfgBagian').val(cfg.bagian);
                }
                $('#cfgLevel').val(cfg.level);
                $('#cfgRoleName').val(cfg.role_name);
                $('#cfgApproverId').val(cfg.approver_id).trigger('change');

                $('#modalConfigRule').modal('show');
            });

            $('#cfgDepartemen').on('change', function() {
                const dept = $(this).val();
                filterBagianDropdown('#cfgBagian', dept);
                updateDefaultRoleName();
            });

            // Otomatis deteksi bagian dari user approver jika bagian belum dipilih
            $('#cfgApproverId').on('change', function() {
                const selectedOpt = $(this).find('option:selected');
                const approverBagian = selectedOpt.data('bagian');
                const currentBagian = $('#cfgBagian').val();

                if (!currentBagian && approverBagian) {
                    $('#cfgBagian').val(approverBagian);
                    updateDefaultRoleName();
                }
            });

            // Rekomendasi nama peran otomatis berdasarkan departemen, bagian, dan level
            function updateDefaultRoleName() {
                const dept = ($('#cfgDepartemen').val() || '').toUpperCase();
                const bagian = ($('#cfgBagian').val() || '').replace(/_/g, ' ').toUpperCase();
                const level = parseInt($('#cfgLevel').val());

                if (level === 1) {
                    $('#cfgRoleName').val('User Pengaju');
                } else if (level === 2) {
                    if (bagian) {
                        $('#cfgRoleName').val(`SPV ${bagian}`);
                    } else {
                        $('#cfgRoleName').val(dept ? `SPV ${dept}` : 'SPV User');
                    }
                } else if (level === 3) {
                    $('#cfgRoleName').val(dept ? `Dept Head ${dept}` : 'Dept Head User');
                } else if (level === 4) {
                    $('#cfgRoleName').val('Dept Head Warehouse (Auto Approve)');
                } else if (level === 5) {
                    $('#cfgRoleName').val('Admin WSP');
                }
            }

            $('#cfgBagian, #cfgLevel').on('change', updateDefaultRoleName);

            $('#formConfigRule').on('submit', function(e) {
                e.preventDefault();

                $.ajax({
                    url: "{{ route('stock.mrp.config.store') }}",
                    type: 'POST',
                    data: $(this).serialize(),
                    success: function(res) {
                        if (res.success) {
                            Swal.fire('Berhasil', res.message, 'success');
                            $('#modalConfigRule').modal('hide');
                            loadConfigs();
                        } else {
                            Swal.fire('Gagal', res.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || 'Gagal menyimpan aturan.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            });

            $(document).on('click', '.btnDeleteRule', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus Rule?',
                    text: 'Aturan approval ini akan dihapus dari matrix.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        $.ajax({
                            url: `{{ url('mrp/config/delete') }}/${id}`,
                            type: 'DELETE',
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(r) {
                                Swal.fire('Terhapus', r.message, 'success');
                                loadConfigs();
                            }
                        });
                    }
                });
            });

            loadConfigs();
        });
    </script>
@endsection
