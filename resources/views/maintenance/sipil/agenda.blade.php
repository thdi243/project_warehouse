@extends('layouts.app')

@section('title', 'Agenda Inspeksi Sipil (' . ($deptLabel ?? 'Warehouse') . ')')

@section('styles')
    <style>
        .ag-card {
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 12px;
        }

        .ag-kpi {
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.2);
            padding: 16px 18px;
            height: 100%;
        }

        .ag-matrix-wrap {
            overflow-x: auto;
        }

        .ag-matrix-table {
            border-collapse: separate;
            border-spacing: 0;
        }

        .ag-matrix-table th,
        .ag-matrix-table td {
            vertical-align: middle;
            font-size: 0.85rem;
        }

        .ag-matrix-table .ag-sticky-col {
            position: sticky;
            left: 0;
            z-index: 4;
            background-color: #ffffff !important;
            min-width: 210px;
            border-right: 1px solid rgba(148, 163, 184, 0.35);
            box-shadow: 2px 0 6px rgba(15, 23, 42, 0.06);
        }

        .ag-matrix-table tbody tr:hover .ag-sticky-col {
            background-color: #f8fafc !important;
        }

        .ag-matrix-table thead .ag-sticky-col {
            z-index: 5;
            background-color: #f3f6f9 !important;
        }

        [data-layout-mode="dark"] .ag-matrix-table .ag-sticky-col {
            background-color: #212529 !important;
        }

        [data-layout-mode="dark"] .ag-matrix-table tbody tr:hover .ag-sticky-col {
            background-color: #2a2f34 !important;
        }

        [data-layout-mode="dark"] .ag-matrix-table thead .ag-sticky-col {
            background-color: #282c31 !important;
        }

        .ag-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            margin: 2px 0;
            border: 1px solid transparent;
            transition: transform 0.12s ease, box-shadow 0.12s ease;
        }

        .ag-pill:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        }

        .ag-pill-done {
            background: rgba(16, 185, 129, 0.14);
            color: #047857;
            border-color: rgba(16, 185, 129, 0.35);
        }

        .ag-pill-today {
            background: rgba(245, 158, 11, 0.16);
            color: #b45309;
            border-color: rgba(245, 158, 11, 0.4);
        }

        .ag-pill-overdue {
            background: rgba(239, 68, 68, 0.14);
            color: #b91c1c;
            border-color: rgba(239, 68, 68, 0.35);
        }

        .ag-pill-pending {
            background: rgba(100, 116, 139, 0.12);
            color: #475569;
            border-color: rgba(100, 116, 139, 0.28);
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">

            {{-- Breadcrumb & Header --}}
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0 font-size-18">Agenda Inspeksi Sipil ({{ $deptLabel ?? 'Warehouse' }})</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">Maintenance Sipil</li>
                                <li class="breadcrumb-item active">Agenda Sipil</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KPI Summary --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="card ag-kpi shadow-sm mb-0">
                        <div class="text-muted small fw-semibold">Total Jadwal</div>
                        <div class="fs-3 fw-bold mt-1" id="kpiTotal">0</div>
                        <div class="small text-muted">Rencana inspeksi area {{ $deptLabel ?? 'Warehouse' }}</div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card ag-kpi shadow-sm mb-0">
                        <div class="text-muted small fw-semibold">Selesai (Done)</div>
                        <div class="d-flex align-items-baseline gap-2 mt-1">
                            <span class="fs-3 fw-bold text-success" id="kpiDone">0</span>
                            <span class="badge bg-success-subtle text-success" id="kpiCompliance">0%</span>
                        </div>
                        <div class="small text-muted">Realisasi terhadap jadwal</div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card ag-kpi shadow-sm mb-0">
                        <div class="text-muted small fw-semibold">Jatuh Tempo Minggu Ini</div>
                        <div class="fs-3 fw-bold text-warning mt-1" id="kpiToday">0</div>
                        <div class="small text-muted">Perlu segera dilakukan inspeksi</div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card ag-kpi shadow-sm mb-0">
                        <div class="text-muted small fw-semibold">Terlambat (Overdue)</div>
                        <div class="fs-3 fw-bold text-danger mt-1" id="kpiOverdue">0</div>
                        <div class="small text-muted">Melewati minggu/tanggal rencana</div>
                    </div>
                </div>
            </div>

            {{-- Main Card --}}
            <div class="card ag-card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-0">Jadwal &amp; Realisasi Agenda Sipil</h5>
                        <small class="text-muted">Sinkronisasi real-time dari Master Agenda Engineering</small>
                    </div>
                    <div class="d-flex gap-2">
                        @can('permission', 'mtc-sipil-form')
                            <a href="{{ route('mtc.sipil.form.index') }}" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-plus-circle-outline me-1"></i> Input Inspeksi
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="card-body">
                    {{-- Filter Bar --}}
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-2 col-sm-6">
                            <label class="form-label small fw-semibold">Tahun</label>
                            <select class="form-select form-select-sm" id="filterTahun">
                                @for ($y = now()->year - 1; $y <= now()->year + 1; $y++)
                                    <option value="{{ $y }}" {{ $y == now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-semibold">Bulan</label>
                            <select class="form-select form-select-sm" id="filterBulan">
                                <option value="all">Semua Bulan (Jan - Des)</option>
                                @php
                                    $bulanNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
                                @endphp
                                @foreach ($bulanNames as $num => $label)
                                    <option value="{{ $num }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 col-sm-8">
                            <label class="form-label small fw-semibold">Cari Area / Lokasi</label>
                            <input type="text" class="form-control form-control-sm" id="filterSearch"
                                placeholder="Ketik nama area atau lokasi...">
                        </div>
                        <div class="col-md-3 col-sm-4 d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnReset">
                                <i class="mdi mdi-refresh me-1"></i> Reset
                            </button>
                            <div class="spinner-border spinner-border-sm text-primary align-self-center d-none" id="agendaSpinner"></div>
                        </div>
                    </div>

                    {{-- Legend & Tabs --}}
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <ul class="nav nav-pills nav-sm" id="agendaTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="tab-matrix-btn" data-bs-toggle="pill"
                                    data-bs-target="#tab-matrix" type="button" role="tab">
                                    <i class="mdi mdi-grid me-1"></i> Matriks Jadwal
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-list-btn" data-bs-toggle="pill"
                                    data-bs-target="#tab-list" type="button" role="tab">
                                    <i class="mdi mdi-format-list-bulleted me-1"></i> Daftar Jadwal
                                </button>
                            </li>
                        </ul>

                        <div class="d-flex flex-wrap gap-2 small">
                            <span class="ag-pill ag-pill-done"><i class="mdi mdi-check-circle"></i> Done</span>
                            <span class="ag-pill ag-pill-today"><i class="mdi mdi-clock-alert"></i> Minggu Ini</span>
                            <span class="ag-pill ag-pill-overdue"><i class="mdi mdi-alert-circle"></i> Overdue</span>
                            <span class="ag-pill ag-pill-pending"><i class="mdi mdi-calendar-blank"></i> Pending</span>
                        </div>
                    </div>

                    <div class="tab-content">
                        {{-- TAB 1: MATRIX --}}
                        <div class="tab-pane fade show active" id="tab-matrix" role="tabpanel">
                            <div class="ag-matrix-wrap border rounded">
                                <table class="table table-bordered table-hover mb-0 ag-matrix-table">
                                    <thead class="table-light" id="matrixHead"></thead>
                                    <tbody id="matrixBody">
                                        <tr>
                                            <td colspan="14" class="text-center text-muted py-4">Memuat agenda...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- TAB 2: LIST --}}
                        <div class="tab-pane fade" id="tab-list" role="tabpanel">
                            <div class="mb-2 d-flex gap-1 flex-wrap">
                                <button type="button" class="btn btn-xs btn-sm btn-primary list-status-btn active" data-status="all">Semua</button>
                                <button type="button" class="btn btn-xs btn-sm btn-outline-danger list-status-btn" data-status="overdue">Overdue</button>
                                <button type="button" class="btn btn-xs btn-sm btn-outline-warning list-status-btn" data-status="today">Minggu Ini</button>
                                <button type="button" class="btn btn-xs btn-sm btn-outline-secondary list-status-btn" data-status="pending">Pending</button>
                                <button type="button" class="btn btn-xs btn-sm btn-outline-success list-status-btn" data-status="done">Selesai</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="50">No</th>
                                            <th>Area / Gedung</th>
                                            <th>Lokasi</th>
                                            <th>Periode</th>
                                            <th>Paket</th>
                                            <th>Status</th>
                                            <th>Realisasi</th>
                                            <th width="120" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="listBody">
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">Memuat agenda...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL DETAIL ITEM AGENDA --}}
    <div class="modal fade" id="modalAgendaDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Detail Jadwal Inspeksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="agendaDetailBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                    @can('permission', 'mtc-sipil-form')
                        <a href="{{ route('mtc.sipil.form.index') }}" class="btn btn-primary" id="btnGoToForm">
                            <i class="mdi mdi-clipboard-edit-outline me-1"></i> Buka Form Inspeksi
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const ROUTES = {
                data: "{{ route('mtc.sipil.agenda.data') }}",
                form: "{{ route('mtc.sipil.form.index') }}",
            };

            const MONTHS_SHORT = {
                1: 'Jan', 2: 'Feb', 3: 'Mar', 4: 'Apr', 5: 'Mei', 6: 'Jun',
                7: 'Jul', 8: 'Agu', 9: 'Sep', 10: 'Okt', 11: 'Nov', 12: 'Des'
            };

            let allItems = [];
            let activeListStatus = 'all';
            let searchTimer = null;

            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function statusBadge(status) {
                switch (status) {
                    case 'done': return '<span class="badge bg-success">Done</span>';
                    case 'today': return '<span class="badge bg-warning text-dark">Minggu Ini</span>';
                    case 'overdue': return '<span class="badge bg-danger">Overdue</span>';
                    default: return '<span class="badge bg-secondary">Pending</span>';
                }
            }

            function pillClass(status) {
                switch (status) {
                    case 'done': return 'ag-pill-done';
                    case 'today': return 'ag-pill-today';
                    case 'overdue': return 'ag-pill-overdue';
                    default: return 'ag-pill-pending';
                }
            }

            function loadAgenda() {
                $('#agendaSpinner').removeClass('d-none');

                $.get(ROUTES.data, {
                    tahun: $('#filterTahun').val(),
                    bulan: $('#filterBulan').val(),
                    search: $('#filterSearch').val(),
                }, function(res) {
                    const data = res?.data;
                    if (!res?.status || !data) {
                        $('#matrixBody').html('<tr><td colspan="14" class="text-center text-danger py-4">Gagal memuat data agenda.</td></tr>');
                        return;
                    }

                    const s = data.summary || {};
                    $('#kpiTotal').text(s.total_planned ?? 0);
                    $('#kpiDone').text(s.total_done ?? 0);
                    $('#kpiCompliance').text((s.compliance_pct ?? 0) + '%');
                    $('#kpiToday').text(s.total_today ?? 0);
                    $('#kpiOverdue').text(s.total_overdue ?? 0);

                    allItems = data.items || [];
                    renderMatrix(data.areas || [], data.bulan);
                    renderList();
                }).fail(function(xhr) {
                    const msg = xhr.responseJSON?.message || 'Tidak dapat terhubung ke server API Engineering.';
                    $('#matrixBody').html(`<tr><td colspan="14" class="text-center text-danger py-4">${escapeHtml(msg)}</td></tr>`);
                    $('#listBody').html(`<tr><td colspan="8" class="text-center text-danger py-4">${escapeHtml(msg)}</td></tr>`);
                }).always(function() {
                    $('#agendaSpinner').addClass('d-none');
                });
            }

            function renderMatrix(areas, bulanFilter) {
                const months = (bulanFilter && bulanFilter !== 'all')
                    ? [parseInt(bulanFilter, 10)]
                    : [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

                let headHtml = '<tr><th class="ag-sticky-col">Area / Lokasi</th>';
                months.forEach(m => {
                    headHtml += `<th class="text-center" style="min-width: 82px;">${MONTHS_SHORT[m]}</th>`;
                });
                headHtml += '<th class="text-center" style="min-width: 85px;">Progress</th></tr>';
                $('#matrixHead').html(headHtml);

                if (!areas.length) {
                    $('#matrixBody').html(`<tr><td colspan="${months.length + 2}" class="text-center text-muted py-4">Belum ada area Sipil untuk departemen ini.</td></tr>`);
                    return;
                }

                let bodyHtml = '';
                areas.forEach(area => {
                    bodyHtml += `<tr>
                        <td class="ag-sticky-col">
                            <div class="fw-bold">${escapeHtml(area.nama_mesin)}</div>
                            <small class="text-muted">${escapeHtml(area.lokasi || '-')}</small>
                        </td>`;

                    months.forEach(m => {
                        const mItems = (area.months && area.months[m]) ? area.months[m] : [];
                        bodyHtml += '<td class="text-center">';
                        if (!mItems.length) {
                            bodyHtml += '<span class="text-muted small">-</span>';
                        } else {
                            mItems.forEach(item => {
                                const payload = escapeHtml(JSON.stringify(item));
                                const label = `W${item.minggu_ke}${item.paket ? ' · ' + item.paket : ''}`;
                                bodyHtml += `<div><span class="ag-pill ${pillClass(item.status)} btn-agenda-item" data-item="${payload}" title="${escapeHtml(item.status.toUpperCase())}">${escapeHtml(label)}</span></div>`;
                            });
                        }
                        bodyHtml += '</td>';
                    });

                    const pct = area.total_planned > 0 ? Math.round((area.total_done / area.total_planned) * 100) : 0;
                    bodyHtml += `<td class="text-center fw-semibold">${area.total_done}/${area.total_planned}<div class="small text-muted">${pct}%</div></td></tr>`;
                });

                $('#matrixBody').html(bodyHtml);
            }

            function renderList() {
                const filtered = activeListStatus === 'all'
                    ? allItems
                    : allItems.filter(i => i.status === activeListStatus);

                if (!filtered.length) {
                    $('#listBody').html('<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada jadwal pada filter ini.</td></tr>');
                    return;
                }

                let html = '';
                filtered.forEach((item, idx) => {
                    const periode = `${MONTHS_SHORT[item.bulan] || item.bulan} - Minggu ${item.minggu_ke}` + (item.plan_tanggal ? ` (${item.plan_tanggal})` : '');
                    const realisasi = item.done_date
                        ? `<div class="fw-semibold text-success">${escapeHtml(item.done_date)}</div><small class="text-muted">${escapeHtml(item.done_jenis_mtc || '')}</small>`
                        : '<span class="text-muted">-</span>';

                    html += `
                        <tr>
                            <td>${idx + 1}</td>
                            <td class="fw-semibold">${escapeHtml(item.nama_area)}</td>
                            <td class="small text-muted">${escapeHtml(item.lokasi || '-')}</td>
                            <td>${escapeHtml(periode)}</td>
                            <td><span class="badge bg-light text-dark border">${escapeHtml(item.paket || '-')}</span></td>
                            <td>${statusBadge(item.status)}</td>
                            <td>${realisasi}</td>
                            <td class="text-center">
                                ${item.status !== 'done'
                                    ? `<a href="${ROUTES.form}" class="btn btn-sm btn-outline-primary" title="Isi Form Inspeksi"><i class="mdi mdi-clipboard-edit-outline"></i></a>`
                                    : '<span class="text-success small"><i class="mdi mdi-check-all"></i></span>'}
                            </td>
                        </tr>
                    `;
                });

                $('#listBody').html(html);
            }

            $(document).on('click', '.btn-agenda-item', function() {
                const item = $(this).data('item');
                if (!item) return;

                const periode = `${MONTHS_SHORT[item.bulan] || item.bulan} - Minggu ${item.minggu_ke}` + (item.plan_tanggal ? ` (${item.plan_tanggal})` : '');
                $('#agendaDetailBody').html(`
                    <table class="table table-sm table-borderless mb-0">
                        <tr><th width="140">Area / Gedung</th><td>: ${escapeHtml(item.nama_area)}</td></tr>
                        <tr><th>Lokasi</th><td>: ${escapeHtml(item.lokasi || '-')}</td></tr>
                        <tr><th>Periode</th><td>: ${escapeHtml(periode)}</td></tr>
                        <tr><th>Paket</th><td>: ${escapeHtml(item.paket || '-')}</td></tr>
                        <tr><th>Status</th><td>: ${statusBadge(item.status)}</td></tr>
                        <tr><th>Tgl Realisasi</th><td>: ${escapeHtml(item.done_date || '-')}</td></tr>
                        <tr><th>Tipe Form</th><td>: ${escapeHtml(item.done_jenis_mtc || '-')}</td></tr>
                    </table>
                `);

                $('#btnGoToForm').toggleClass('d-none', item.status === 'done');
                $('#modalAgendaDetail').modal('show');
            });

            $('.list-status-btn').on('click', function() {
                $('.list-status-btn').removeClass('active btn-primary').addClass('btn-outline-secondary');
                $(this).removeClass('btn-outline-secondary btn-outline-danger btn-outline-warning btn-outline-success').addClass('active btn-primary');
                activeListStatus = $(this).data('status');
                renderList();
            });

            $('#filterTahun, #filterBulan').on('change', loadAgenda);
            $('#filterSearch').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(loadAgenda, 350);
            });

            $('#btnReset').on('click', function() {
                $('#filterTahun').val('{{ now()->year }}');
                $('#filterBulan').val('all');
                $('#filterSearch').val('');
                loadAgenda();
            });

            loadAgenda();
        });
    </script>
@endsection
