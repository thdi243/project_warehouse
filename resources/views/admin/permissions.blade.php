@extends('layouts.app')

@section('styles')
    <style>
        .select2-container--default .select2-selection--single {
            min-height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Breadcrumb & Header -->
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0 font-size-18">Manajemen Permission</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">Admin</li>
                                <li class="breadcrumb-item active">Manajemen Permission</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Tabel Daftar -->
            <div class="card shadow-sm border-0">
                <div
                    class="card-header bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="card-title mb-0 fw-semibold">Daftar Permission</h5>
                        <span class="badge badge-soft-primary text-primary rounded-pill" id="total-badge">0</span>
                        <div id="table-loading" class="spinner-border spinner-border-sm text-primary d-none ms-1"
                            role="status">
                            <span class="visually-hidden">Memuat...</span>
                        </div>
                    </div>
                    <button id="btn-add-new" class="btn btn-primary px-3">
                        <i class="ri-add-line align-bottom me-1"></i> Add Permission
                    </button>
                </div>

                <!-- Filter & Search Bar -->
                <div class="card-body border-bottom bg-light-subtle py-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5 col-sm-12">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted">
                                    <i class="ri-search-line"></i>
                                </span>
                                <input type="text" id="search-input" class="form-control border-start-0"
                                    placeholder="Cari nama permission, section, atau deskripsi...">
                            </div>
                        </div>
                        <div class="col-md-4 col-sm-7">
                            <select id="filter-section" class="form-select">
                                <option value="">Semua Section</option>
                                @foreach ($sections ?? [] as $sec)
                                    <option value="{{ $sec }}">
                                        {{ str_contains($sec, '_') ? Str::title(str_replace('_', ' ', $sec)) : $sec }}
                                    </option>
                                @endforeach
                                <option value="__empty__">(Tanpa Section)</option>
                            </select>
                        </div>
                        <div class="col-md-2 col-sm-3">
                            <select id="per-page" class="form-select">
                                <option value="15" selected>15 / hal</option>
                                <option value="25">25 / hal</option>
                                <option value="50">50 / hal</option>
                                <option value="100">100 / hal</option>
                            </select>
                        </div>
                        <div class="col-md-1 col-sm-2">
                            <button type="button" id="btn-reset-filter" class="btn btn-outline-secondary w-100"
                                title="Reset Filter">
                                <i class="ri-refresh-line"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle" id="permission-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">No</th>
                                    <th>Nama Permission</th>
                                    <th>Section</th>
                                    <th>Deskripsi</th>
                                    <th style="width: 180px;">Dibuat</th>
                                    <th style="width: 140px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="permission-tbody">
                                <!-- Data dimuat via AJAX -->
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Memuat data...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pagination di luar table, lebih aman & responsive -->
                <div class="card-footer bg-white border-top-0 pt-3">
                    <nav aria-label="User pagination" id="pagination-container">
                        <!-- Pagination dimuat via AJAX -->
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit Permission -->
    <div class="modal fade" id="permissionModal" tabindex="-1" aria-labelledby="permissionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="permissionModalLabel">Tambah Permission Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="permission-form">
                        @csrf
                        <input type="hidden" name="id" id="permission_id">
                        <input type="hidden" name="_method" id="form_method" value="POST">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Permission <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" required
                                    autofocus>
                                <div class="invalid-feedback" id="name-error"></div>
                                <small class="text-muted d-block">(unik, lowercase-with-dash)</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Section</label>
                                <select name="section" id="section" class="form-select">
                                    <option value=""></option>
                                    @foreach ($sections ?? [] as $sec)
                                        <option value="{{ $sec }}">
                                            {{ str_contains($sec, '_') ? Str::title(str_replace('_', ' ', $sec)) : $sec }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block">Pilih section yang ada atau ketik nama baru lalu tekan
                                    Enter</small>
                                <div class="invalid-feedback" id="section-error"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Deskripsi</label>
                                <input type="text" name="description" id="description" class="form-control">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="permission-form" class="btn btn-success" id="btn-submit">
                        Simpan
                    </button>
                    <div class="spinner-border text-primary ms-2 d-none" id="loading" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let currentPage = 1;

            if ($.fn.select2) {
                $('#section').select2({
                    dropdownParent: $('#permissionModal'),
                    placeholder: 'Pilih atau ketik section baru...',
                    allowClear: true,
                    tags: true,
                    width: '100%'
                });
            }

            loadTable();

            let searchTimeout = null;
            $('#search-input').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    loadTable(1);
                }, 300);
            });

            $('#filter-section, #per-page').on('change', function() {
                loadTable(1);
            });

            $('#btn-reset-filter').on('click', function() {
                $('#search-input').val('');
                $('#filter-section').val('');
                $('#per-page').val('15');
                loadTable(1);
            });

            function loadTable(page = 1) {
                currentPage = page;
                $('#table-loading').removeClass('d-none');

                let params = $.param({
                    page: page,
                    search: $('#search-input').val() || '',
                    section: $('#filter-section').val() || '',
                    per_page: $('#per-page').val() || 15
                });
                let url = "{{ route('admin.permissions.data') }}?" + params;

                $.get(url, function(response) {
                    let tbody = $('#permission-tbody');
                    tbody.empty();
                    $('#total-badge').text(response.total ?? 0);

                    if (response.data && Array.isArray(response.data) && response.data.length > 0) {
                        response.data.forEach(function(item, index) {
                            let globalIndex = index + 1 + (response.current_page - 1) * response
                                .per_page;
                            let sectionBadge = item.section ?
                                `<span class="badge bg-info-subtle text-info">${item.section}</span>` :
                                '<span class="text-muted">-</span>';

                            let row = `
                                <tr data-id="${item.id}">
                                    <td class="text-center">${globalIndex}</td>
                                    <td><code>${item.name}</code></td>
                                    <td>${sectionBadge}</td>
                                    <td>${item.description || '-'}</td>
                                    <td>${new Date(item.created_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })}</td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-info btn-edit">Edit</button>
                                        <button class="btn btn-sm btn-danger btn-delete">Hapus</button>
                                    </td>
                                </tr>
                            `;
                            tbody.append(row);
                        });
                    } else {
                        tbody.html(
                            '<tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data permission.</td></tr>'
                        );
                    }

                    // Render pagination HTML dari response.links
                    $('#pagination-container').html(response.links ||
                        '<p class="text-center text-muted">Tidak ada halaman lain.</p>');

                    $('#table-loading').addClass('d-none');
                }).fail(function(xhr, status, error) {
                    console.log(xhr.responseText); // debug kalau error
                    $('#permission-tbody').html(
                        '<tr><td colspan="6" class="text-center py-4 text-danger">Gagal memuat data.</td></tr>'
                    );
                    $('#table-loading').addClass('d-none');
                    Swal.fire('Error', 'Gagal memuat data tabel', 'error');
                });
            }

            // Intercept klik pagination (karena links Laravel pakai <a href>)
            $(document).on('click', '#pagination-container a', function(e) {
                e.preventDefault();
                let url = $(this).attr('href');
                if (url) {
                    let page = new URLSearchParams(url.split('?')[1]).get('page') || 1;
                    loadTable(page);
                }
            });

            // Reset form ke mode create
            function resetForm() {
                $('#permission-form')[0].reset();
                $('#permission_id, #form_method').val('');
                $('#section').val('').trigger('change');
                $('#permissionModalLabel').text('Tambah Permission Baru');
                $('#btn-submit').text('Simpan');
                $('.invalid-feedback').text('').removeClass('d-block');
            }

            // Buka modal tambah baru
            $('#btn-add-new').click(function() {
                resetForm();
                $('#permissionModal').modal('show');
            });

            // Submit form via AJAX
            $('#permission-form').submit(function(e) {
                e.preventDefault();
                $('.invalid-feedback').text('').removeClass('d-block');

                $('#loading').removeClass('d-none');
                $('#btn-submit').prop('disabled', true);

                let id = $('#permission_id').val();
                let url = id ?
                    "{{ route('admin.permissions.update', ':id') }}".replace(':id', id) :
                    "{{ route('admin.permissions.store') }}";

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(res) {
                        Swal.fire({
                            title: 'Sukses!',
                            text: res.message || 'Permission berhasil disimpan!',
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false
                        });
                        $('#permissionModal').modal('hide');
                        loadTable(id ? currentPage :
                            1); // Stay on page if update, go to 1 if new
                    },
                    error: function(xhr) {
                        let errors = xhr.responseJSON?.errors || {};
                        $('.invalid-feedback').text('').removeClass('d-block');
                        $.each(errors, function(key, val) {
                            $('#' + key + '-error').text(val[0]).addClass('d-block');
                        });
                        Swal.fire('Gagal', 'Periksa input anda', 'error');
                    },
                    complete: function() {
                        $('#loading').addClass('d-none');
                        $('#btn-submit').prop('disabled', false);
                    }
                });
            });

            // Edit: load data ke modal
            $(document).on('click', '.btn-edit', function() {
                let id = $(this).closest('tr').data('id');

                $.get("{{ route('admin.permissions.edit', ':id') }}".replace(':id', id), function(data) {
                    $('#permission_id').val(data.id);
                    $('#form_method').val('PUT');
                    $('#name').val(data.name);
                    if (data.section && $('#section option[value="' + data.section.replace(/"/g,
                            '\\"') + '"]').length === 0) {
                        $('#section').append(new Option(data.section, data.section, true, true));
                    }
                    $('#section').val(data.section || '').trigger('change');
                    $('#description').val(data.description);
                    $('#permissionModalLabel').text('Edit Permission: ' + data.name);
                    $('#btn-submit').text('Update');
                    $('#permissionModal').modal('show');
                }).fail(function() {
                    Swal.fire('Error', 'Gagal memuat data permission', 'error');
                });
            });

            // Hapus tetap sama (dengan reload tabel setelah sukses)
            $(document).on('click', '.btn-delete', function() {
                let id = $(this).closest('tr').data('id');

                Swal.fire({
                    title: 'Yakin hapus?',
                    text: "Permission ini akan dihapus permanen!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ route('admin.permissions.destroy', ':id') }}".replace(
                                ':id', id),
                            method: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                _method: 'DELETE'
                            },
                            success: function() {
                                Swal.fire('Terhapus!', 'Permission dihapus.',
                                    'success');
                                loadTable(currentPage);
                            },
                            error: function() {
                                Swal.fire('Gagal', 'Terjadi kesalahan', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endsection
