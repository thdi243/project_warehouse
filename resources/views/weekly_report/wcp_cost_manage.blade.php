@extends('layouts.app')

@section('title', 'Kelola WCP, Cost Ratio & Improvement (Slides 19–21) - Weekly Report')

@section('styles')
    <style>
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
            padding: 7px 10px;
            vertical-align: middle;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h4 class="fw-bold mb-1">
                        <i class="ri-bar-chart-box-line text-danger me-1"></i> Kelola WCP, Cost Ratio &amp; Improvement (Slides 19–21)
                        <span class="badge bg-danger-subtle text-danger fs-11 align-middle ms-1">Weekly Report</span>
                    </h4>
                    <p class="text-muted mb-0 fs-13">
                        Input data <strong>(WCP) Before-After</strong> (Slide 19), <strong>Cost Ratio Warehouse</strong> (Slide 20), dan <strong>Improvement</strong> (Slide 21).
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('weekly-report.slideshow') }}" class="btn btn-danger fw-semibold">
                        <i class="ri-play-circle-line me-1"></i> Slideshow
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header border-bottom py-3">
                    <ul class="nav nav-pills wr-tabs gap-2" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active fw-semibold" data-bs-toggle="tab" href="#tabWcp" role="tab">
                                <i class="ri-recycle-line me-1"></i> 1. (WCP) Before-After (Slide 19)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabCostRatio" role="tab">
                                <i class="ri-money-dollar-circle-line me-1"></i> 2. Cost Ratio Warehouse (Slide 20)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" data-bs-toggle="tab" href="#tabImprovement" role="tab">
                                <i class="ri-lightbulb-flash-line me-1"></i> 3. Improvement (Slide 21)
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content">
                        <!-- TAB 1: WCP BEFORE-AFTER (SLIDE 19) -->
                        <div class="tab-pane fade show active" id="tabWcp" role="tabpanel">
                            <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 fs-12">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="ri-information-line fs-16"></i>
                                    <span>Data berstatus <strong>Aktif</strong> akan tampil pada <strong>Slide 19 (WCP) - Warehouse Co-Product</strong>.</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold btn-add-imp" data-category="wcp">
                                    <i class="ri-add-line me-1"></i> Input WCP Before-After
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>Judul</th>
                                            <th class="text-center" style="width:100px">Foto Before</th>
                                            <th class="text-center" style="width:100px">Foto After</th>
                                            <th style="min-width:220px">Hasil / Poin Keterangan</th>
                                            <th class="text-center" style="width:85px">Status</th>
                                            <th class="text-center" style="width:65px">Urutan</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyWcp"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: COST RATIO WAREHOUSE (SLIDE 20) -->
                        <div class="tab-pane fade" id="tabCostRatio" role="tabpanel">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <label class="fs-12 fw-semibold mb-0">Tahun:</label>
                                    <select id="crYear" class="form-select form-select-sm" style="width:110px">
                                        @for ($y = (int) date('Y') - 2; $y <= (int) date('Y') + 2; $y++)
                                            <option value="{{ $y }}" {{ $y === (int) date('Y') ? 'selected' : '' }}>{{ $y }}</option>
                                        @endfor
                                    </select>
                                    <button type="button" class="btn btn-light btn-sm border" id="btnReloadCr">
                                        <i class="ri-refresh-line"></i> Muat Data
                                    </button>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnSaveCr">
                                    <i class="ri-save-line me-1"></i> Simpan Cost Ratio
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:70px">Per</th>
                                            <th class="text-center" style="width:70px">Bulan</th>
                                            <th class="text-end" style="width:160px">Total Cost</th>
                                            <th class="text-end" style="width:160px">Cost Pareto</th>
                                            <th class="text-end" style="width:140px">Value Cost <span class="text-danger fw-bold">EXC pareto</span></th>
                                            <th class="text-end" style="width:120px">% Pareto Vs Total</th>
                                            <th class="text-end" style="width:190px">PGI Value</th>
                                            <th class="text-end" style="width:110px">% Cost ratio</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyCostRatio"></tbody>
                                    <tfoot class="table-light fw-bold">
                                        <tr>
                                            <td colspan="2">Total</td>
                                            <td class="text-end" id="crTotalCostSum">0</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td class="text-end" id="crTotalPgiSum">0</td>
                                            <td class="text-end text-danger border border-danger border-2" id="crTotalRatio">0.00%</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 3: IMPROVEMENT (SLIDE 21) -->
                        <div class="tab-pane fade" id="tabImprovement" role="tabpanel">
                            <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 fs-12">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="ri-information-line fs-16"></i>
                                    <span>Data berstatus <strong>Aktif</strong> akan tampil pada <strong>Slide 21 - Improvement</strong> (Sebelum vs Sesudah).</span>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold btn-add-imp" data-category="general">
                                    <i class="ri-add-line me-1"></i> Input Improvement
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm wr-table align-middle mb-0 fs-12">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width:45px">No</th>
                                            <th>Judul Improvement</th>
                                            <th class="text-center" style="width:100px">Foto Sebelum</th>
                                            <th class="text-center" style="width:100px">Foto Sesudah</th>
                                            <th style="min-width:170px">Kondisi Sebelum</th>
                                            <th style="min-width:170px">Kondisi Sesudah</th>
                                            <th class="text-center" style="width:85px">Status</th>
                                            <th class="text-center" style="width:65px">Urutan</th>
                                            <th class="text-center" style="width:95px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyGeneralImp"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add/Edit Improvement (WCP & General) -->
    <div class="modal fade" id="modalImprovement" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalImpTitle">Input Improvement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formImprovement" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="impId">
                    <input type="hidden" name="category" id="impCategory" value="wcp">
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold">Judul <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="impTitle" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold">Status</label>
                                <select name="is_active" id="impActive" class="form-select form-select-sm">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold">Urutan</label>
                                <input type="number" min="0" name="sort_order" id="impSort" class="form-control form-control-sm" value="0">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Foto Before / Sebelum</label>
                                <input type="file" name="before_image" id="impBeforeImg" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                <div class="form-check mt-1 d-none" id="impRemBeforeWrap">
                                    <input class="form-check-input" type="checkbox" id="impRemBefore">
                                    <label class="form-check-label fs-11 text-danger" for="impRemBefore">Hapus foto before saat ini</label>
                                </div>
                                <div class="mt-2 d-none" id="impBeforePreviewWrap">
                                    <img id="impBeforePreview" src="" alt="Before" style="max-height:110px;border:1px solid #cbd5e1;border-radius:4px;">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Foto After / Sesudah</label>
                                <input type="file" name="after_image" id="impAfterImg" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                <div class="form-check mt-1 d-none" id="impRemAfterWrap">
                                    <input class="form-check-input" type="checkbox" id="impRemAfter">
                                    <label class="form-check-label fs-11 text-danger" for="impRemAfter">Hapus foto after saat ini</label>
                                </div>
                                <div class="mt-2 d-none" id="impAfterPreviewWrap">
                                    <img id="impAfterPreview" src="" alt="After" style="max-height:110px;border:1px solid #cbd5e1;border-radius:4px;">
                                </div>
                            </div>

                            <div class="col-12" id="impBeforeTextGroup">
                                <label class="form-label fs-12 fw-semibold">Kondisi Sebelum</label>
                                <textarea name="before_text" id="impBeforeText" rows="4" class="form-control form-control-sm"
                                    placeholder="Uraikan kondisi sebelum improvement..."></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold" id="impAfterTextLabel">Hasil / Keterangan</label>
                                <textarea name="after_text" id="impAfterText" rows="5" class="form-control form-control-sm"
                                    placeholder="Uraikan hasil trial atau kondisi sesudah improvement..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(function() {
            const csrf = "{{ csrf_token() }}";
            let impMap = {};

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function fmtNum(val) {
                return Number(val || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
            }

            function loadImprovements(category) {
                $.get("{{ route('weekly-report.improvements.list') }}", { category }, res => {
                    const tbody = category === 'wcp' ? $('#tbodyWcp') : $('#tbodyGeneralImp');
                    const cols = category === 'wcp' ? 8 : 9;
                    if (!res.data || !res.data.length) {
                        tbody.html(`<tr><td colspan="${cols}" class="text-center text-muted py-4">Belum ada data.</td></tr>`);
                        return;
                    }
                    let h = '';
                    res.data.forEach((r, idx) => {
                        impMap[r.id] = r;
                        const bImg = r.before_image_url
                            ? `<a href="${esc(r.before_image_url)}" target="_blank"><img src="${esc(r.before_image_url)}" style="height:40px;max-width:80px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;"></a>`
                            : '<span class="text-muted fs-11">-</span>';
                        const aImg = r.after_image_url
                            ? `<a href="${esc(r.after_image_url)}" target="_blank"><img src="${esc(r.after_image_url)}" style="height:40px;max-width:80px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;"></a>`
                            : '<span class="text-muted fs-11">-</span>';
                        const badge = r.is_active
                            ? '<span class="badge bg-success-subtle text-success">Aktif</span>'
                            : '<span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>';

                        if (category === 'wcp') {
                            h += `<tr>
                                <td class="text-center text-muted">${idx + 1}</td>
                                <td class="fw-semibold">${esc(r.title)}</td>
                                <td class="text-center">${bImg}</td>
                                <td class="text-center">${aImg}</td>
                                <td class="fs-11" style="white-space:pre-line">${esc((r.after_text || '').slice(0, 140))}${(r.after_text || '').length > 140 ? '...' : ''}</td>
                                <td class="text-center">${badge}</td>
                                <td class="text-center">${r.sort_order}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-edit-imp" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-imp" data-id="${r.id}" data-cat="wcp"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>`;
                        } else {
                            h += `<tr>
                                <td class="text-center text-muted">${idx + 1}</td>
                                <td class="fw-semibold">${esc(r.title)}</td>
                                <td class="text-center">${bImg}</td>
                                <td class="text-center">${aImg}</td>
                                <td class="fs-11" style="white-space:pre-line">${esc((r.before_text || '').slice(0, 110))}${(r.before_text || '').length > 110 ? '...' : ''}</td>
                                <td class="fs-11" style="white-space:pre-line">${esc((r.after_text || '').slice(0, 110))}${(r.after_text || '').length > 110 ? '...' : ''}</td>
                                <td class="text-center">${badge}</td>
                                <td class="text-center">${r.sort_order}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-edit-imp" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-imp" data-id="${r.id}" data-cat="general"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>`;
                        }
                    });
                    tbody.html(h);
                });
            }

            function configureModalCategory(category) {
                $('#impCategory').val(category);
                if (category === 'wcp') {
                    $('#impBeforeTextGroup').addClass('d-none');
                    $('#impAfterTextLabel').text('Hasil Trial / Poin Keterangan (Slide 19)');
                } else {
                    $('#impBeforeTextGroup').removeClass('d-none');
                    $('#impAfterTextLabel').text('Kondisi Sesudah (Slide 21)');
                }
            }

            $('.btn-add-imp').on('click', function() {
                const cat = $(this).data('category');
                $('#formImprovement')[0].reset();
                $('#impId').val('');
                configureModalCategory(cat);
                $('#modalImpTitle').text(cat === 'wcp' ? 'Input (WCP) Before-After (Slide 19)' : 'Input Improvement (Slide 21)');
                $('#impActive').val('1');
                $('#impSort').val('0');
                $('#impRemBeforeWrap, #impRemAfterWrap, #impBeforePreviewWrap, #impAfterPreviewWrap').addClass('d-none');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalImprovement')).show();
            });

            $(document).on('click', '.btn-edit-imp', function() {
                const r = impMap[$(this).data('id')];
                if (!r) return;
                $('#formImprovement')[0].reset();
                $('#impId').val(r.id);
                configureModalCategory(r.category);
                $('#modalImpTitle').text(r.category === 'wcp' ? 'Edit (WCP) Before-After' : 'Edit Improvement');
                $('#impTitle').val(r.title);
                $('#impActive').val(r.is_active ? '1' : '0');
                $('#impSort').val(r.sort_order ?? 0);
                $('#impBeforeText').val(r.before_text || '');
                $('#impAfterText').val(r.after_text || '');
                $('#impRemBefore, #impRemAfter').prop('checked', false);

                if (r.before_image_url) {
                    $('#impRemBeforeWrap, #impBeforePreviewWrap').removeClass('d-none');
                    $('#impBeforePreview').attr('src', r.before_image_url);
                } else {
                    $('#impRemBeforeWrap, #impBeforePreviewWrap').addClass('d-none');
                }
                if (r.after_image_url) {
                    $('#impRemAfterWrap, #impAfterPreviewWrap').removeClass('d-none');
                    $('#impAfterPreview').attr('src', r.after_image_url);
                } else {
                    $('#impRemAfterWrap, #impAfterPreviewWrap').addClass('d-none');
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalImprovement')).show();
            });

            function bindPreview(inputSel, wrapSel, imgSel) {
                $(inputSel).on('change', function() {
                    const f = this.files && this.files[0];
                    if (f) {
                        const rd = new FileReader();
                        rd.onload = ev => {
                            $(imgSel).attr('src', ev.target.result);
                            $(wrapSel).removeClass('d-none');
                        };
                        rd.readAsDataURL(f);
                    }
                });
            }
            bindPreview('#impBeforeImg', '#impBeforePreviewWrap', '#impBeforePreview');
            bindPreview('#impAfterImg', '#impAfterPreviewWrap', '#impAfterPreview');

            $('#formImprovement').on('submit', async function(e) {
                e.preventDefault();
                const id = $('#impId').val();
                const cat = $('#impCategory').val();
                const url = id
                    ? "{{ url('weekly-report/improvements/update') }}/" + id
                    : "{{ route('weekly-report.improvements.store') }}";
                const fd = new FormData(this);
                if ($('#impRemBefore').is(':checked')) fd.set('remove_before_image', '1');
                if ($('#impRemAfter').is(':checked')) fd.set('remove_after_image', '1');

                try {
                    const resp = await fetch(url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: fd
                    });
                    const res = await resp.json();
                    if (!resp.ok || !res.status) throw new Error(res.message || 'Gagal menyimpan data.');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalImprovement')).hide();
                    Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1400, showConfirmButton: false });
                    loadImprovements(cat);
                } catch (err) {
                    Swal.fire('Gagal', err.message || 'Gagal menyimpan data.', 'error');
                }
            });

            $(document).on('click', '.btn-del-imp', function() {
                const id = $(this).data('id');
                const cat = $(this).data('cat');
                Swal.fire({ title: 'Hapus data ini?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33' })
                    .then(r => {
                        if (r.isConfirmed) $.ajax({
                            url: "{{ url('weekly-report/improvements') }}/" + id,
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': csrf },
                            success: () => loadImprovements(cat)
                        });
                    });
            });

            // ========== TAB 2: COST RATIO WAREHOUSE ==========
            function recalcCostRatioTotals() {
                let sumCost = 0, sumPgi = 0;
                $('#tbodyCostRatio tr').each(function() {
                    const tr = $(this);
                    const totalCost = parseFloat(tr.find('.cr-total-cost').val()) || 0;
                    const pareto = parseFloat(tr.find('.cr-pareto').val()) || 0;
                    const pgi = parseFloat(tr.find('.cr-pgi').val()) || 0;
                    const exc = Math.max(0, totalCost - pareto);
                    const pctPareto = (totalCost > 0 && pareto > 0) ? ((pareto / totalCost) * 100).toFixed(2) + '%' : '';
                    const pctRatio = pgi > 0 ? ((totalCost / pgi) * 100).toFixed(2) + '%' : '0.00%';

                    tr.find('.cr-exc-cell').text(exc > 0 ? fmtNum(exc) : '');
                    tr.find('.cr-pct-pareto-cell').text(pctPareto);
                    tr.find('.cr-pct-ratio-cell').text(pgi > 0 ? pctRatio : '');

                    sumCost += totalCost;
                    sumPgi += pgi;
                });
                $('#crTotalCostSum').text(fmtNum(sumCost));
                $('#crTotalPgiSum').text(fmtNum(sumPgi));
                $('#crTotalRatio').text((sumPgi > 0 ? ((sumCost / sumPgi) * 100).toFixed(2) : '0.00') + '%');
            }

            function loadCostRatio() {
                const year = $('#crYear').val();
                $.get("{{ route('weekly-report.cost_ratio.list') }}", { year }, res => {
                    const rows = res?.data?.rows || [];
                    const h = rows.map(r => `
                        <tr data-month="${r.month}">
                            <td class="text-center font-monospace fw-semibold">${esc(r.default_code)}</td>
                            <td class="text-center">${esc(r.month_name)}</td>
                            <td><input type="number" step="1" min="0" class="form-control form-control-sm text-end cr-input cr-total-cost" value="${r.total_cost || 0}"></td>
                            <td><input type="number" step="1" min="0" class="form-control form-control-sm text-end cr-input cr-pareto" value="${r.cost_pareto || 0}"></td>
                            <td class="text-end cr-exc-cell"></td>
                            <td class="text-end cr-pct-pareto-cell"></td>
                            <td><input type="number" step="1" min="0" class="form-control form-control-sm text-end cr-input cr-pgi" value="${r.pgi_value || 0}"></td>
                            <td class="text-end fw-semibold cr-pct-ratio-cell"></td>
                        </tr>
                    `).join('');
                    $('#tbodyCostRatio').html(h);
                    recalcCostRatioTotals();
                });
            }

            $(document).on('input', '.cr-input', recalcCostRatioTotals);
            $('#crYear').on('change', loadCostRatio);
            $('#btnReloadCr').on('click', loadCostRatio);

            $('#btnSaveCr').on('click', function() {
                const year = Number($('#crYear').val());
                const rows = [];
                $('#tbodyCostRatio tr').each(function() {
                    const tr = $(this);
                    rows.push({
                        month: Number(tr.data('month')),
                        total_cost: parseFloat(tr.find('.cr-total-cost').val()) || 0,
                        cost_pareto: parseFloat(tr.find('.cr-pareto').val()) || 0,
                        pgi_value: parseFloat(tr.find('.cr-pgi').val()) || 0
                    });
                });
                $.post("{{ route('weekly-report.cost_ratio.save') }}", { _token: csrf, year, rows })
                    .done(res => Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1400, showConfirmButton: false }))
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan data.', 'error'));
            });

            loadImprovements('wcp');
            loadImprovements('general');
            loadCostRatio();
        });
    </script>
@endsection
