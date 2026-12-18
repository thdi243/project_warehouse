@extends('layouts.app')

@section('title', 'Kelola WPM Inventory - Weekly Report')

@section('styles')
    <style>
        .wr-panel {
            border: 1px solid var(--vz-border-color, rgba(148, 163, 184, 0.25));
            border-radius: 10px;
            padding: 16px;
            background-color: rgba(var(--vz-light-rgb, 243, 246, 249), 0.35);
        }

        [data-bs-theme="dark"] .wr-panel {
            background-color: rgba(255, 255, 255, 0.03);
        }

        .wr-table th,
        .wr-table td {
            padding: 8px 10px;
            vertical-align: middle;
        }

        .wr-sortable {
            cursor: pointer;
            user-select: none;
            white-space: nowrap;
        }

        .wr-sortable:hover {
            background-color: rgba(var(--vz-primary-rgb, 64, 81, 137), 0.08);
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="mb-sm-0">Data WPM Inventory Weekly (Slide 9)</h4>
                            <small class="text-muted">Input manual kapasitas &amp; actual pallet per zona berdasarkan
                                <strong>cutoff mingguan (Senin –
                                    Sabtu)</small>
                        </div>
                        <div class="page-title-right d-flex gap-2">
                            <a href="{{ route('weekly-report.slideshow') }}" class="btn btn-danger fw-semibold">
                                <i class="ri-play-circle-line me-1"></i> Slideshow
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="wr-panel mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal"
                                    data-bs-target="#modalAddWpm">
                                    <i class="ri-add-line me-1"></i> Input Manual (Per Week)
                                </button>
                                <a href="{{ route('weekly-report.wpm_inventory.template') }}"
                                    class="btn btn-outline-success btn-sm fw-semibold">
                                    <i class="ri-download-2-line me-1"></i> Template Excel
                                </a>
                                <select id="filterWpmYear" class="form-select form-select-sm" style="width: 120px;">
                                    <option value="0">Semua Tahun</option>
                                    @foreach ($years as $y)
                                        <option value="{{ $y }}" {{ $y == $defaultYear ? 'selected' : '' }}>
                                            {{ $y }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <form id="formWpmUpload" enctype="multipart/form-data" class="flex-grow-1"
                                style="max-width: 440px;">
                                @csrf
                                <div class="input-group input-group-sm">
                                    <input type="file" name="file_wpm" id="fileWpm" class="form-control"
                                        accept=".xlsx,.xls,.csv" required>
                                    <button type="submit" class="btn btn-success fw-semibold" id="btnUploadWpm">
                                        <i class="ri-upload-2-line me-1"></i> Upload Excel
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                            <div class="fs-11 text-muted">
                                * Kolom Excel: <strong>A</strong> (Week Date), <strong>B</strong> (Kap. Kardus),
                                <strong>C</strong> (Act. Kardus), <strong>D</strong> (Kap. Pouch), <strong>E</strong> (Act.
                                Pouch),
                                <strong>F</strong> (Kap. Lain-lain), <strong>G</strong> (Act. Lain-lain), <strong>H</strong>
                                (Catatan opsional).
                            </div>
                            <div class="text-muted fs-12" id="wpmPaginationInfo">-</div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-sm wr-table align-middle mb-0 fs-12">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 50px;">No</th>
                                    <th class="wr-sortable wpm-sort" data-sort="week_start">
                                        Week (Cutoff Senin–Sabtu)<i
                                            class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                    </th>
                                    <th class="text-end">Zona Kardus</th>
                                    <th class="text-end">Zona Pouch</th>
                                    <th class="text-end">Zona Lain-lain</th>
                                    <th class="text-end wr-sortable wpm-sort" data-sort="total_kapasitas">
                                        Total Kapasitas<i
                                            class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                    </th>
                                    <th class="text-end wr-sortable wpm-sort" data-sort="total_actual">
                                        Total SOH (Actual)<i
                                            class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                    </th>
                                    <th class="text-end wr-sortable wpm-sort" data-sort="pct_kapasitas">
                                        % Kapasitas<i
                                            class="ri-arrow-up-down-line ms-1 sort-icon text-muted opacity-50"></i>
                                    </th>
                                    <th>Catatan</th>
                                    <th class="text-center" style="width: 90px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyWpm"></tbody>
                        </table>
                    </div>
                    <ul class="pagination pagination-sm mt-2 mb-0 justify-content-end" id="pagesWpm"></ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add WPM Inventory -->
    <div class="modal fade" id="modalAddWpm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ri-add-box-line text-primary me-1"></i> Input WPM Inventory (Per Week)
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formWpmAdd">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold">Tahun Cutoff</label>
                                <select id="addWpmYearSelect" class="form-select form-select-sm">
                                    @foreach ($years as $y)
                                        <option value="{{ $y }}" {{ $y == $defaultYear ? 'selected' : '' }}>
                                            {{ $y }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold">Pilih Week (Senin – Sabtu) <span
                                        class="text-danger">*</span></label>
                                <select name="week_start" id="addWpmWeekSelect" class="form-select form-select-sm"
                                    required></select>
                            </div>

                            <div class="col-12">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm align-middle mb-0 fs-12">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Zona</th>
                                                <th style="width: 170px;">Kapasitas (Pallet)</th>
                                                <th style="width: 170px;">Actual / SOH (Pallet)</th>
                                                <th class="text-end" style="width: 110px;">Diff</th>
                                                <th class="text-end" style="width: 110px;">% Kapasitas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="fw-semibold">Zona Kardus</td>
                                                <td><input type="number" min="0" name="kapasitas_kardus"
                                                        id="addKapKardus"
                                                        class="form-control form-control-sm wpm-calc-add" value="1040"
                                                        required></td>
                                                <td><input type="number" min="0" name="actual_kardus"
                                                        id="addActKardus"
                                                        class="form-control form-control-sm wpm-calc-add" value="0"
                                                        required></td>
                                                <td class="text-end fw-semibold" id="addDiffKardus">1.040</td>
                                                <td class="text-end fw-bold" id="addPctKardus">0%</td>
                                            </tr>
                                            <tr>
                                                <td class="fw-semibold">Zona Pouch</td>
                                                <td><input type="number" min="0" name="kapasitas_pouch"
                                                        id="addKapPouch" class="form-control form-control-sm wpm-calc-add"
                                                        value="200" required></td>
                                                <td><input type="number" min="0" name="actual_pouch"
                                                        id="addActPouch" class="form-control form-control-sm wpm-calc-add"
                                                        value="0" required></td>
                                                <td class="text-end fw-semibold" id="addDiffPouch">200</td>
                                                <td class="text-end fw-bold" id="addPctPouch">0%</td>
                                            </tr>
                                            <tr>
                                                <td class="fw-semibold">Zona Lain-lain</td>
                                                <td><input type="number" min="0" name="kapasitas_lain"
                                                        id="addKapLain" class="form-control form-control-sm wpm-calc-add"
                                                        value="560" required></td>
                                                <td><input type="number" min="0" name="actual_lain"
                                                        id="addActLain" class="form-control form-control-sm wpm-calc-add"
                                                        value="0" required></td>
                                                <td class="text-end fw-semibold" id="addDiffLain">560</td>
                                                <td class="text-end fw-bold" id="addPctLain">0%</td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="table-light fw-bold">
                                            <tr>
                                                <td>TOTAL</td>
                                                <td class="text-end" id="addTotKap">1.800</td>
                                                <td class="text-end" id="addTotAct">0</td>
                                                <td class="text-end" id="addTotDiff">1.800</td>
                                                <td class="text-end text-primary" id="addTotPct">0%</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Catatan Slide 9 (Opsional)</label>
                                <input type="text" name="note" id="addWpmNote"
                                    class="form-control form-control-sm"
                                    placeholder="Kosongkan untuk auto-hitung perbandingan vs minggu lalu">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="btnSaveWpm">
                            <i class="ri-save-line me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit WPM Inventory -->
    <div class="modal fade" id="modalEditWpm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="ri-pencil-line text-warning me-1"></i> Edit WPM Inventory
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formWpmEdit">
                    @csrf
                    <input type="hidden" id="editWpmId">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold">Tanggal Mulai Week (Senin) <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="week_start" id="editWpmWeekStart"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="fs-12 text-muted">Label Week: <strong id="editWpmWeekLabel">-</strong></div>
                            </div>

                            <div class="col-12">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm align-middle mb-0 fs-12">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Zona</th>
                                                <th style="width: 170px;">Kapasitas (Pallet)</th>
                                                <th style="width: 170px;">Actual / SOH (Pallet)</th>
                                                <th class="text-end" style="width: 110px;">Diff</th>
                                                <th class="text-end" style="width: 110px;">% Kapasitas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="fw-semibold">Zona Kardus</td>
                                                <td><input type="number" min="0" name="kapasitas_kardus"
                                                        id="editKapKardus"
                                                        class="form-control form-control-sm wpm-calc-edit" required></td>
                                                <td><input type="number" min="0" name="actual_kardus"
                                                        id="editActKardus"
                                                        class="form-control form-control-sm wpm-calc-edit" required></td>
                                                <td class="text-end fw-semibold" id="editDiffKardus">0</td>
                                                <td class="text-end fw-bold" id="editPctKardus">0%</td>
                                            </tr>
                                            <tr>
                                                <td class="fw-semibold">Zona Pouch</td>
                                                <td><input type="number" min="0" name="kapasitas_pouch"
                                                        id="editKapPouch"
                                                        class="form-control form-control-sm wpm-calc-edit" required></td>
                                                <td><input type="number" min="0" name="actual_pouch"
                                                        id="editActPouch"
                                                        class="form-control form-control-sm wpm-calc-edit" required></td>
                                                <td class="text-end fw-semibold" id="editDiffPouch">0</td>
                                                <td class="text-end fw-bold" id="editPctPouch">0%</td>
                                            </tr>
                                            <tr>
                                                <td class="fw-semibold">Zona Lain-lain</td>
                                                <td><input type="number" min="0" name="kapasitas_lain"
                                                        id="editKapLain"
                                                        class="form-control form-control-sm wpm-calc-edit" required></td>
                                                <td><input type="number" min="0" name="actual_lain"
                                                        id="editActLain"
                                                        class="form-control form-control-sm wpm-calc-edit" required></td>
                                                <td class="text-end fw-semibold" id="editDiffLain">0</td>
                                                <td class="text-end fw-bold" id="editPctLain">0%</td>
                                            </tr>
                                        </tbody>
                                        <tfoot class="table-light fw-bold">
                                            <tr>
                                                <td>TOTAL</td>
                                                <td class="text-end" id="editTotKap">0</td>
                                                <td class="text-end" id="editTotAct">0</td>
                                                <td class="text-end" id="editTotDiff">0</td>
                                                <td class="text-end text-primary" id="editTotPct">0%</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fs-12 fw-semibold">Catatan Slide 9 (Opsional)</label>
                                <input type="text" name="note" id="editWpmNote"
                                    class="form-control form-control-sm"
                                    placeholder="Kosongkan untuk auto-hitung perbandingan vs minggu lalu">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark" id="btnUpdateWpm">
                            <i class="ri-save-line me-1"></i> Simpan Perubahan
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
            let wpmPage = 1;
            let wpmSort = {
                by: 'week_start',
                dir: 'desc'
            };
            let wpmRowMap = {};

            const monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];

            function fmt(n) {
                return Number(n || 0).toLocaleString('id-ID');
            }

            function fmtDate(d) {
                if (!d) return '-';
                const p = String(d).substring(0, 10).split('-');
                return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : d;
            }

            function esc(str) {
                return $('<div>').text(str || '').html();
            }

            function populateWeekOptions(year) {
                const y = Number(year) || new Date().getFullYear();
                let d = new Date(y, 0, 1);
                const day = d.getDay();
                const diffToMon = (day === 0 ? -6 : 1 - day);
                d.setDate(d.getDate() + diffToMon);

                const opts = [];
                const endLimit = new Date(y, 11, 31);
                while (d <= endLimit) {
                    const mon = new Date(d);
                    const sat = new Date(d);
                    sat.setDate(sat.getDate() + 5);
                    if (sat.getFullYear() === y) {
                        const monIso =
                            `${mon.getFullYear()}-${String(mon.getMonth()+1).padStart(2,'0')}-${String(mon.getDate()).padStart(2,'0')}`;
                        const wom = Math.ceil(sat.getDate() / 7);
                        const mName = monthNames[sat.getMonth() + 1] || '';
                        const label =
                            `W${wom} ${mName} (${fmtDate(monIso)} s/d ${String(sat.getDate()).padStart(2,'0')}-${String(sat.getMonth()+1).padStart(2,'0')}-${sat.getFullYear()})`;
                        opts.push({
                            value: monIso,
                            label
                        });
                    }
                    d.setDate(d.getDate() + 7);
                }

                const $sel = $('#addWpmWeekSelect');
                $sel.empty();
                opts.reverse().forEach(o => $sel.append(`<option value="${o.value}">${o.label}</option>`));
            }

            function updateCalcPreview(prefix) {
                const kapK = Number($(`#${prefix}KapKardus`).val() || 0);
                const actK = Number($(`#${prefix}ActKardus`).val() || 0);
                const kapP = Number($(`#${prefix}KapPouch`).val() || 0);
                const actP = Number($(`#${prefix}ActPouch`).val() || 0);
                const kapL = Number($(`#${prefix}KapLain`).val() || 0);
                const actL = Number($(`#${prefix}ActLain`).val() || 0);

                const pctK = kapK > 0 ? Math.round((actK / kapK) * 100) : 0;
                const pctP = kapP > 0 ? Math.round((actP / kapP) * 100) : 0;
                const pctL = kapL > 0 ? Math.round((actL / kapL) * 100) : 0;

                $(`#${prefix}DiffKardus`).text(fmt(kapK - actK));
                $(`#${prefix}PctKardus`).text(pctK + '%').toggleClass('text-danger', pctK >= 85).toggleClass(
                    'text-success', pctK < 85);
                $(`#${prefix}DiffPouch`).text(fmt(kapP - actP));
                $(`#${prefix}PctPouch`).text(pctP + '%').toggleClass('text-danger', pctP >= 85).toggleClass(
                    'text-success', pctP < 85);
                $(`#${prefix}DiffLain`).text(fmt(kapL - actL));
                $(`#${prefix}PctLain`).text(pctL + '%').toggleClass('text-danger', pctL >= 85).toggleClass(
                    'text-success', pctL < 85);

                const totKap = kapK + kapP + kapL;
                const totAct = actK + actP + actL;
                const totPct = totKap > 0 ? Math.round((totAct / totKap) * 100) : 0;

                $(`#${prefix}TotKap`).text(fmt(totKap));
                $(`#${prefix}TotAct`).text(fmt(totAct));
                $(`#${prefix}TotDiff`).text(fmt(totKap - totAct));
                $(`#${prefix}TotPct`).text(totPct + '%');
            }

            $(document).on('input', '.wpm-calc-add', () => updateCalcPreview('add'));
            $(document).on('input', '.wpm-calc-edit', () => updateCalcPreview('edit'));
            $('#addWpmYearSelect').on('change', function() {
                populateWeekOptions($(this).val());
            });

            function renderPagination($ul, pg, btnClass) {
                $ul.empty();
                const cur = Number(pg.current_page || 1);
                const last = Number(pg.last_page || 1);
                if (last <= 1) return;
                const item = (p, label, disabled = false, active = false) => `
                    <li class="page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}">
                        <button type="button" class="page-link ${btnClass}" data-page="${p}">${label}</button>
                    </li>`;
                let h = item(1, '&laquo;', cur <= 1) + item(cur - 1, '&lsaquo;', cur <= 1);
                for (let p = Math.max(1, cur - 2); p <= Math.min(last, cur + 2); p++) {
                    h += item(p, p, false, p === cur);
                }
                h += item(cur + 1, '&rsaquo;', cur >= last) + item(last, '&raquo;', cur >= last);
                $ul.html(h);
            }

            function loadWpm(page = 1) {
                wpmPage = page;
                $.get("{{ route('weekly-report.wpm_inventory.list') }}", {
                    page,
                    year: $('#filterWpmYear').val(),
                    sort_by: wpmSort.by,
                    sort_dir: wpmSort.dir
                }).done(function(res) {
                    const tbody = $('#tbodyWpm');
                    if (!res.data || res.data.length === 0) {
                        tbody.html(
                            '<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada data WPM Inventory.</td></tr>'
                        );
                        $('#wpmPaginationInfo').text('0 data');
                        $('#pagesWpm').empty();
                        return;
                    }
                    const pg = res.pagination;
                    const offset = (Number(pg.current_page) - 1) * Number(pg.per_page);
                    let html = '';
                    wpmRowMap = {};
                    res.data.forEach((r, idx) => {
                        wpmRowMap[r.id] = r;
                        const pct = Math.round(Number(r.pct_kapasitas || 0));
                        const pctCls = pct >= 85 ? 'text-danger' : 'text-success';
                        html += `
                            <tr>
                                <td class="text-center text-muted">${offset + idx + 1}</td>
                                <td>
                                    <span class="fw-bold">${esc(r.week_label)}</span>
                                    <div class="text-muted fs-11 font-monospace">${fmtDate(r.week_start)} s/d ${fmtDate(r.week_end)}</div>
                                </td>
                                <td class="text-end">${fmt(r.actual_kardus)} / <span class="text-muted">${fmt(r.kapasitas_kardus)}</span></td>
                                <td class="text-end">${fmt(r.actual_pouch)} / <span class="text-muted">${fmt(r.kapasitas_pouch)}</span></td>
                                <td class="text-end">${fmt(r.actual_lain)} / <span class="text-muted">${fmt(r.kapasitas_lain)}</span></td>
                                <td class="text-end fw-semibold">${fmt(r.total_kapasitas)}</td>
                                <td class="text-end fw-bold text-primary">${fmt(r.total_actual)}</td>
                                <td class="text-end fw-bold ${pctCls}">${pct}%</td>
                                <td class="fs-11 text-muted">${esc(r.note || '-')}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-warning btn-edit-wpm me-1" data-id="${r.id}"><i class="ri-pencil-line"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-wpm" data-id="${r.id}"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>`;
                    });
                    tbody.html(html);
                    $('#wpmPaginationInfo').text(
                        `Menampilkan ${pg.from ?? 1}–${pg.to ?? res.data.length} dari ${pg.total} week (Hal ${pg.current_page}/${pg.last_page})`
                    );
                    renderPagination($('#pagesWpm'), pg, 'wpm-page-btn');
                });
            }

            $(document).on('click', '.wpm-page-btn', function() {
                const $li = $(this).closest('.page-item');
                if ($li.hasClass('disabled') || $li.hasClass('active')) return;
                loadWpm(Number($(this).data('page')));
            });

            $(document).on('click', '.wpm-sort', function() {
                const col = $(this).data('sort');
                if (wpmSort.by === col) {
                    wpmSort.dir = wpmSort.dir === 'asc' ? 'desc' : 'asc';
                } else {
                    wpmSort.by = col;
                    wpmSort.dir = 'desc';
                }
                loadWpm(1);
            });

            $('#filterWpmYear').on('change', () => loadWpm(1));

            $('#formWpmUpload').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnUploadWpm').prop('disabled', true).text('Mengimpor...');
                $.ajax({
                    url: "{{ route('weekly-report.wpm_inventory.import') }}",
                    method: 'POST',
                    data: new FormData(this),
                    processData: false,
                    contentType: false,
                    success: res => {
                        Swal.fire('Berhasil', res.message, 'success');
                        $('#fileWpm').val('');
                        loadWpm(1);
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal mengimpor Excel.', 'error'),
                    complete: () => btn.prop('disabled', false).html(
                        '<i class="ri-upload-2-line me-1"></i> Upload Excel')
                });
            });

            $('#formWpmAdd').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSaveWpm').prop('disabled', true);
                $.post("{{ route('weekly-report.wpm_inventory.store') }}", $(this).serialize())
                    .done(res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAddWpm'))
                            .hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Tersimpan',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        loadWpm(1);
                    })
                    .fail(xhr => Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan.',
                        'error'))
                    .always(() => btn.prop('disabled', false));
            });

            $(document).on('click', '.btn-edit-wpm', function() {
                const r = wpmRowMap[$(this).data('id')];
                if (!r) return;
                $('#editWpmId').val(r.id);
                $('#editWpmWeekStart').val(String(r.week_start || '').substring(0, 10));
                $('#editWpmWeekLabel').text(r.week_label || '-');
                $('#editKapKardus').val(r.kapasitas_kardus);
                $('#editActKardus').val(r.actual_kardus);
                $('#editKapPouch').val(r.kapasitas_pouch);
                $('#editActPouch').val(r.actual_pouch);
                $('#editKapLain').val(r.kapasitas_lain);
                $('#editActLain').val(r.actual_lain);
                $('#editWpmNote').val(r.note || '');
                updateCalcPreview('edit');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditWpm')).show();
            });

            $('#formWpmEdit').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editWpmId').val();
                const btn = $('#btnUpdateWpm').prop('disabled', true);
                $.ajax({
                    url: "{{ url('weekly-report/wpm-inventory/update') }}/" + id,
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    data: $(this).serialize(),
                    success: res => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById(
                            'modalEditWpm')).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'Diperbarui',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        loadWpm(wpmPage);
                    },
                    error: xhr => Swal.fire('Gagal', xhr.responseJSON?.message ||
                        'Gagal memperbarui.', 'error'),
                    complete: () => btn.prop('disabled', false)
                });
            });

            $(document).on('click', '.btn-del-wpm', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data WPM week ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Ya, hapus'
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: "{{ url('weekly-report/wpm-inventory/delete') }}/" + id,
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        success: res => {
                            Swal.fire('Terhapus', res.message, 'success');
                            loadWpm(wpmPage);
                        }
                    });
                });
            });

            populateWeekOptions($('#addWpmYearSelect').val());
            updateCalcPreview('add');
            loadWpm(1);
        });
    </script>
@endsection
