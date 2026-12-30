@extends('layouts.app')

@section('title', '| Form Pengajuan MRP Sparepart')

{{-- @section('sidebar-size', 'sm') --}}

@section('styles')
    <style>
        .mrp-req-hero {
            border: 1px solid var(--vz-border-color, rgba(148, 163, 184, 0.25));
            border-left: 4px solid var(--vz-primary, #405189) !important;
            border-radius: 10px;
        }

        .mrp-user-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            background: rgba(var(--vz-primary-rgb, 64, 81, 137), 0.08);
            border: 1px solid rgba(var(--vz-primary-rgb, 64, 81, 137), 0.18);
            font-size: 12px;
            font-weight: 600;
        }

        .mrp-req-table th {
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: var(--vz-secondary-color, #64748b);
            padding: 10px 10px;
        }

        .mrp-req-table td {
            padding: 9px 10px;
            vertical-align: middle;
        }

        .select-action.action-add {
            border-color: rgba(16, 185, 129, 0.45);
            color: #059669;
            font-weight: 600;
        }

        .select-action.action-revise {
            border-color: rgba(14, 165, 233, 0.45);
            color: #0284c7;
            font-weight: 600;
        }

        .select-action.action-delete {
            border-color: rgba(239, 68, 68, 0.45);
            color: #dc2626;
            font-weight: 600;
        }

        [data-bs-theme="dark"] .select-action.action-add {
            color: #34d399;
        }

        [data-bs-theme="dark"] .select-action.action-revise {
            color: #38bdf8;
        }

        [data-bs-theme="dark"] .select-action.action-delete {
            color: #f87171;
        }

        #floatingMidSuggestions {
            position: absolute;
            z-index: 999999 !important;
            min-width: 390px;
            max-width: 500px;
            max-height: 290px;
            overflow-y: auto;
            box-shadow: 0 14px 34px rgba(0, 0, 0, 0.22);
            border: 1px solid #b4c6dc;
            background: #ffffff;
            border-radius: 10px;
        }

        #floatingMidSuggestions .mid-suggestion-item {
            cursor: pointer;
            background-color: #ffffff;
            color: #212529;
            border-bottom: 1px solid #eef2f5 !important;
            transition: background-color 0.12s ease, color 0.12s ease;
        }

        #floatingMidSuggestions .suggestion-mid {
            color: #0d6efd;
        }

        #floatingMidSuggestions .suggestion-desc {
            color: #212529;
        }

        #floatingMidSuggestions .suggestion-meta {
            color: #6c757d;
            font-size: 11px;
        }

        #floatingMidSuggestions .mid-suggestion-item:hover,
        #floatingMidSuggestions .mid-suggestion-item.active {
            background-color: #2563eb !important;
            color: #ffffff !important;
        }

        #floatingMidSuggestions .mid-suggestion-item:hover .suggestion-mid,
        #floatingMidSuggestions .mid-suggestion-item.active .suggestion-mid,
        #floatingMidSuggestions .mid-suggestion-item:hover .suggestion-desc,
        #floatingMidSuggestions .mid-suggestion-item.active .suggestion-desc,
        #floatingMidSuggestions .mid-suggestion-item:hover .suggestion-meta,
        #floatingMidSuggestions .mid-suggestion-item.active .suggestion-meta,
        #floatingMidSuggestions .mid-suggestion-item:hover b,
        #floatingMidSuggestions .mid-suggestion-item.active b {
            color: #ffffff !important;
        }

        #floatingMidSuggestions .mid-suggestion-item:hover .badge,
        #floatingMidSuggestions .mid-suggestion-item.active .badge {
            background-color: rgba(255, 255, 255, 0.22) !important;
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
        }

        [data-bs-theme="dark"] #floatingMidSuggestions,
        [data-layout-mode="dark"] #floatingMidSuggestions {
            background: #1e293b !important;
            border: 1px solid #334155 !important;
        }

        [data-bs-theme="dark"] #floatingMidSuggestions .mid-suggestion-item,
        [data-layout-mode="dark"] #floatingMidSuggestions .mid-suggestion-item {
            background-color: #1e293b !important;
            color: #e2e8f0 !important;
            border-bottom: 1px solid #334155 !important;
        }

        [data-bs-theme="dark"] #floatingMidSuggestions .suggestion-mid,
        [data-layout-mode="dark"] #floatingMidSuggestions .suggestion-mid {
            color: #60a5fa !important;
        }

        [data-bs-theme="dark"] #floatingMidSuggestions .suggestion-desc,
        [data-layout-mode="dark"] #floatingMidSuggestions .suggestion-desc {
            color: #f1f5f9 !important;
        }

        [data-bs-theme="dark"] #floatingMidSuggestions .suggestion-meta,
        [data-layout-mode="dark"] #floatingMidSuggestions .suggestion-meta {
            color: #94a3b8 !important;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h4 class="mb-1 fw-bold">
                        <i class="mdi mdi-file-document-edit-outline text-primary me-1"></i> Form Pengajuan MRP Sparepart
                    </h4>
                    <p class="text-muted mb-0 fs-13">
                        Ajukan penambahan item baru (<strong>Add</strong>), perubahan kuota (<strong>Revise</strong>), atau
                        penghapusan (<strong>Delete</strong>) sesuai kuota departemen.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('stock.mrp.master') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="mdi mdi-cube-scan me-1"></i> Master MRP
                    </a>
                    <a href="{{ route('stock.mrp.request.history') }}" class="btn btn-outline-primary btn-sm fw-semibold">
                        <i class="mdi mdi-history me-1"></i> Riwayat Pengajuan
                    </a>
                </div>
            </div>

            <form id="formMrpDirectRequest">
                @csrf
                <input type="hidden" name="departemen" id="reqDepartemen" value="{{ $currentUser->departemen ?? 'ENG' }}">
                <input type="hidden" name="bagian" id="reqBagian" value="{{ $currentUser->bagian ?? '' }}">

                <!-- Identity + Request Info -->
                <div class="card border-0 shadow-sm mrp-req-hero mb-3">
                    <div class="card-body py-3">
                        <div
                            class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="mrp-user-chip">
                                    <i class="mdi mdi-account-circle text-primary fs-15"></i>
                                    {{ $currentUser->nama_lengkap ?? $currentUser->username }}
                                    <span class="text-muted fw-normal">({{ ucfirst($currentUser->jabatan ?? '-') }})</span>
                                </span>
                                <span class="mrp-user-chip">
                                    <i class="mdi mdi-domain text-info fs-15"></i>
                                    Dept: <span class="text-uppercase">{{ $currentUser->departemen ?? 'ENG' }}</span>
                                </span>
                                @if (!empty($currentUser->bagian) && $currentUser->bagian !== '-')
                                    <span class="mrp-user-chip">
                                        <i class="mdi mdi-sitemap text-success fs-15"></i>
                                        Bagian: <span class="text-uppercase">{{ $currentUser->bagian }}</span>
                                    </span>
                                @endif
                            </div>
                            <span class="badge bg-primary-subtle text-primary fs-11 px-2 py-1">
                                <i class="mdi mdi-shield-check-outline me-1"></i> Kuota otomatis dicocokkan dengan Dept
                                &amp; Bagian Anda
                            </span>
                        </div>

                        <div class="row g-3 align-items-end">
                            <div class="col-md-3 col-lg-2">
                                <label class="form-label fw-semibold fs-12 mb-1">Tanggal Pengajuan <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="request_date" id="reqDate"
                                    class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-9 col-lg-10">
                                <label class="form-label fw-semibold fs-12 mb-1">Catatan / Alasan Pengajuan MRP</label>
                                <input type="text" name="catatan" id="reqCatatan" class="form-control form-control-sm"
                                    placeholder="Contoh: Kebutuhan preventive maintenance Q4, penyesuaian kuota part kritis, atau sparepart baru...">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Item Table Card -->
                <div class="card shadow-sm border-0 mb-4">
                    <div
                        class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h6 class="card-title mb-0 fw-bold">
                                <i class="mdi mdi-format-list-bulleted text-primary me-1"></i> Daftar Item Sparepart
                            </h6>
                            <span class="badge bg-secondary-subtle text-body" id="badgeTotalItems">1 Item</span>
                            <span class="badge bg-success-subtle text-success d-none" id="badgeCountAdd">0 Add</span>
                            <span class="badge bg-info-subtle text-info d-none" id="badgeCountRevise">0 Revise</span>
                            <span class="badge bg-danger-subtle text-danger d-none" id="badgeCountDelete">0 Delete</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-success fw-semibold" id="btnAddRow">
                            <i class="mdi mdi-plus me-1"></i> Tambah Baris
                        </button>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 mrp-req-table">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 44px;">No</th>
                                        <th style="min-width: 190px; width: 19%;">MID <span class="text-danger">*</span>
                                        </th>
                                        <th style="min-width: 220px;">Deskripsi Barang</th>
                                        <th class="text-center" style="width: 75px;">UoM</th>
                                        <th style="width: 150px;">Tipe Aksi</th>
                                        <th class="text-end" style="width: 120px;">As Is (MRP)</th>
                                        <th class="text-end" style="width: 170px;">Qty Requirement <span
                                                class="text-danger">*</span></th>
                                        <th class="text-center" style="width: 56px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyFormItems"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="fs-12 text-muted">
                            <i class="mdi mdi-lightbulb-on-outline text-warning me-1"></i>
                            Ketik <b>MID / Nama</b> lalu gunakan <b>&uarr; &darr; Enter</b> atau klik item. Item baru hanya
                            bisa <b>Add</b>; item milik departemen otomatis disarankan <b>Revise</b>.
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-danger btn-sm fw-semibold"
                                id="btnResetDirectForm">
                                <i class="mdi mdi-refresh me-1"></i> Reset Form
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold"
                                id="btnSubmitDirectRequest">
                                <i class="mdi mdi-send me-1"></i> Kirim Pengajuan MRP
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <div id="floatingMidSuggestions" class="list-group shadow-lg d-none"></div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let rowCounter = 0;
            let $activeMidInput = null;
            let $activeRow = null;

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function positionFloatingDropdown($input) {
                if (!$input || !$input.length) return;
                const offset = $input.offset();
                const inputHeight = $input.outerHeight();
                const parentTdWidth = $input.closest('td').outerWidth();
                const dropdownWidth = Math.max(390, parentTdWidth + 110);

                $('#floatingMidSuggestions').css({
                    top: (offset.top + inputHeight + 4) + 'px',
                    left: offset.left + 'px',
                    width: dropdownWidth + 'px'
                });
            }

            function updateSummaryBadges() {
                let total = 0,
                    addC = 0,
                    revC = 0,
                    delC = 0;
                $('#tbodyFormItems tr').each(function(idx) {
                    total++;
                    $(this).find('.row-no').text(idx + 1);
                    const act = $(this).find('.select-action').val();
                    if (act === 'add') addC++;
                    else if (act === 'revise') revC++;
                    else if (act === 'delete') delC++;
                });
                $('#badgeTotalItems').text(total + ' Item');
                $('#badgeCountAdd').text(addC + ' Add').toggleClass('d-none', addC === 0);
                $('#badgeCountRevise').text(revC + ' Revise').toggleClass('d-none', revC === 0);
                $('#badgeCountDelete').text(delC + ' Delete').toggleClass('d-none', delC === 0);
            }

            function styleActionSelect($select) {
                const v = $select.val();
                $select.removeClass('action-add action-revise action-delete');
                if (v === 'add') $select.addClass('action-add');
                else if (v === 'revise') $select.addClass('action-revise');
                else if (v === 'delete') $select.addClass('action-delete');
            }

            function updateRowDiff($row) {
                const asIs = parseFloat($row.find('.input-as-is').val()) || 0;
                const reqVal = $row.find('.input-requirement').val();
                const $diff = $row.find('.row-diff-badge');
                if (reqVal === '' || isNaN(parseFloat(reqVal))) {
                    $diff.text('').addClass('d-none');
                    return;
                }
                const diff = parseFloat(reqVal) - asIs;
                if (diff > 0) {
                    $diff.text('+' + diff).removeClass(
                        'd-none bg-danger-subtle text-danger bg-secondary-subtle text-secondary').addClass(
                        'bg-success-subtle text-success');
                } else if (diff < 0) {
                    $diff.text(String(diff)).removeClass(
                        'd-none bg-success-subtle text-success bg-secondary-subtle text-secondary').addClass(
                        'bg-danger-subtle text-danger');
                } else {
                    $diff.text('0').removeClass(
                        'd-none bg-success-subtle text-success bg-danger-subtle text-danger').addClass(
                        'bg-secondary-subtle text-secondary');
                }
            }

            function setActionOptions($row, existsInMaster, defaultAction = null, masterAsIs = 0) {
                const $select = $row.find('.select-action');
                $row.data('existsInMaster', !!existsInMaster);
                $row.data('masterAsIs', parseFloat(masterAsIs) || 0);
                $select.empty();

                if (!existsInMaster) {
                    $select.append('<option value="add" selected>Add (Baru)</option>');
                    $row.find('.input-as-is').val(0).prop('disabled', true);
                } else {
                    $select.append('<option value="revise">Revise (Ubah)</option>');
                    $select.append('<option value="delete">Delete (Nol-kan)</option>');
                    $select.append('<option value="add">Add (Baru)</option>');
                    $select.val(defaultAction || 'revise');
                }
                styleActionSelect($select);
                updateSummaryBadges();
            }

            function applySelectedItem($row, item) {
                clearTimeout($row.data('midTimer'));
                clearTimeout($row.find('.input-mid').data('searchTimer'));

                const mid = String(item.mid || '').trim();
                const desc = item.desc || item.deskripsi || '';
                const uom = item.uom || 'PCS';
                const exists = !!item.exists;
                const asIs = parseFloat(item.asIs ?? item.qty_as_is ?? 0) || 0;
                const action = item.action || item.suggested_action || (exists ? 'revise' : 'add');

                $row.data('selectedMid', mid);
                $row.find('.input-mid').val(mid);
                $row.find('.input-desc').val(desc);
                $row.find('.input-uom').val(uom);

                setActionOptions($row, exists, action, asIs);

                const $asIs = $row.find('.input-as-is');
                $asIs.val(action === 'add' ? 0 : asIs).prop('disabled', true);

                const $req = $row.find('.input-requirement');
                if (action === 'delete') {
                    $req.val(0).prop('readonly', true);
                } else {
                    $req.prop('readonly', false);
                }
                updateRowDiff($row);

                $('#floatingMidSuggestions').addClass('d-none').empty();
                $req.focus();
            }

            function addNewItemRow() {
                rowCounter++;
                const rowId = `item_row_${rowCounter}`;

                const html = `
                    <tr id="${rowId}" class="item-row">
                        <td class="text-center text-muted fw-semibold row-no">${rowCounter}</td>
                        <td>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control input-mid font-monospace" placeholder="Ketik MID / Nama..." autocomplete="off" required>
                                <button class="btn btn-outline-secondary btn-search-mid" type="button" title="Cari di Master Barang WSP">
                                    <i class="mdi mdi-magnify"></i>
                                </button>
                            </div>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm input-desc bg-body-tertiary" placeholder="Deskripsi otomatis..." readonly required>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm input-uom text-center bg-body-tertiary fw-semibold" placeholder="UoM" readonly required>
                        </td>
                        <td>
                            <select class="form-select form-select-sm select-action action-add">
                                <option value="add" selected>Add (Baru)</option>
                            </select>
                        </td>
                        <td>
                            <input type="number" step="any" min="0" class="form-control form-control-sm input-as-is text-end bg-body-tertiary" value="0" readonly disabled>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                <input type="number" step="any" min="0" class="form-control form-control-sm input-requirement text-end fw-bold" placeholder="0" required>
                                <span class="badge row-diff-badge d-none" style="min-width:34px;"></span>
                            </div>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-soft-danger btnRemoveRow" title="Hapus Baris"><i class="mdi mdi-close"></i></button>
                        </td>
                    </tr>
                `;

                $('#tbodyFormItems').append(html);
                updateSummaryBadges();
            }

            $('#btnAddRow').on('click', addNewItemRow);

            $(document).on('click', '.btnRemoveRow', function() {
                if ($('#tbodyFormItems tr').length > 1) {
                    $(this).closest('tr').remove();
                    $('#floatingMidSuggestions').addClass('d-none');
                    updateSummaryBadges();
                } else {
                    Swal.fire('Info', 'Minimal harus ada 1 item dalam pengajuan.', 'info');
                }
            });

            function searchBarangWsp($input, query) {
                $activeMidInput = $input;
                $activeRow = $input.closest('tr');
                const dept = $('#reqDepartemen').val();
                const bagian = $('#reqBagian').val();
                const $dropdown = $('#floatingMidSuggestions');

                if (!query || query.length < 1) {
                    $dropdown.addClass('d-none').empty();
                    return;
                }

                positionFloatingDropdown($input);
                $dropdown.removeClass('d-none').html(`
                    <div class="list-group-item small text-muted text-center py-2">
                        <span class="spinner-border spinner-border-sm me-1 text-primary"></span> Mencari di Master Barang WSP...
                    </div>
                `);

                $.ajax({
                    url: "{{ route('stock.mrp.request.search-barang') }}",
                    type: 'GET',
                    data: {
                        q: query,
                        departemen: dept,
                        bagian: bagian
                    },
                    success: function(items) {
                        if (!$activeMidInput || $activeMidInput[0] !== $input[0]) return;

                        if (!items || items.length === 0) {
                            $dropdown.html(`
                                <div class="list-group-item small text-muted text-center py-2">
                                    <i class="mdi mdi-alert-circle-outline me-1"></i> Tidak ditemukan barang di Master WSP
                                </div>
                            `);
                            return;
                        }

                        let listHtml = '';
                        items.forEach(function(item, idx) {
                            const statusBadge = item.exists_in_master ?
                                `<span class="badge bg-info-subtle text-info border border-info">MRP: ${item.qty_as_is} ${esc(item.uom)}</span>` :
                                `<span class="badge bg-success-subtle text-success border border-success">Baru (0)</span>`;
                            const activeClass = idx === 0 ? 'active' : '';

                            listHtml += `
                                <a href="javascript:void(0)" class="list-group-item list-group-item-action mid-suggestion-item py-2 px-3 border-bottom ${activeClass}"
                                   data-mid="${esc(item.mid)}"
                                   data-desc="${esc(item.deskripsi)}"
                                   data-uom="${esc(item.uom)}"
                                   data-exists="${item.exists_in_master ? 1 : 0}"
                                   data-asis="${item.qty_as_is}"
                                   data-action="${esc(item.suggested_action)}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong class="font-monospace suggestion-mid">${esc(item.mid)}</strong>
                                        ${statusBadge}
                                    </div>
                                    <div class="text-truncate small suggestion-desc fw-semibold" title="${esc(item.deskripsi)}">${esc(item.deskripsi)}</div>
                                    <div class="small suggestion-meta mt-1">
                                        UoM: <b class="suggestion-uom">${esc(item.uom)}</b> &bull; Rekomendasi: <b class="suggestion-action">${esc(item.suggested_action.toUpperCase())}</b>
                                    </div>
                                </a>
                            `;
                        });

                        $dropdown.html(listHtml);
                        positionFloatingDropdown($input);
                    },
                    error: function() {
                        $dropdown.html(`
                            <div class="list-group-item small text-danger text-center py-2">
                                Gagal memuat Master Barang
                            </div>
                        `);
                    }
                });
            }

            $(document).on('input', '.input-mid', function() {
                const $input = $(this);
                const $row = $input.closest('tr');
                $row.removeData('selectedMid');
                const q = $input.val().trim();

                clearTimeout($input.data('searchTimer'));
                $input.data('searchTimer', setTimeout(function() {
                    searchBarangWsp($input, q);
                }, 180));
            });

            $(document).on('keydown', '.input-mid', function(e) {
                const $dropdown = $('#floatingMidSuggestions');
                const isOpen = !$dropdown.hasClass('d-none');
                const $items = $dropdown.find('.mid-suggestion-item');

                if (!isOpen || $items.length === 0) {
                    if (e.which === 40) {
                        searchBarangWsp($(this), $(this).val().trim());
                    }
                    return;
                }

                let $active = $items.filter('.active');
                let currentIndex = $items.index($active);

                if (e.which === 40) {
                    e.preventDefault();
                    $items.removeClass('active');
                    const $next = (currentIndex < 0 || currentIndex >= $items.length - 1) ? $items.first() :
                        $items.eq(currentIndex + 1);
                    $next.addClass('active')[0].scrollIntoView({
                        block: 'nearest'
                    });
                } else if (e.which === 38) {
                    e.preventDefault();
                    $items.removeClass('active');
                    const $prev = (currentIndex <= 0) ? $items.last() : $items.eq(currentIndex - 1);
                    $prev.addClass('active')[0].scrollIntoView({
                        block: 'nearest'
                    });
                } else if (e.which === 13) {
                    e.preventDefault();
                    const $pick = $active.length ? $active : $items.first();
                    if ($pick.length && $activeRow && $activeRow.length) {
                        applySelectedItem($activeRow, {
                            mid: $pick.attr('data-mid'),
                            desc: $pick.attr('data-desc'),
                            uom: $pick.attr('data-uom'),
                            exists: $pick.attr('data-exists') === '1',
                            asIs: $pick.attr('data-asis'),
                            action: $pick.attr('data-action')
                        });
                    }
                } else if (e.which === 27) {
                    e.preventDefault();
                    $dropdown.addClass('d-none');
                }
            });

            $(document).on('mouseenter', '.mid-suggestion-item', function() {
                $('#floatingMidSuggestions .mid-suggestion-item').removeClass('active');
                $(this).addClass('active');
            });

            $(document).on('click', '.btn-search-mid', function() {
                const $input = $(this).closest('td').find('.input-mid');
                searchBarangWsp($input, $input.val().trim());
            });

            // Gunakan mousedown (preventDefault agar input tidak blur duluan sebelum data terisi)
            $(document).on('mousedown', '.mid-suggestion-item', function(e) {
                e.preventDefault();
                if (!$activeRow || !$activeRow.length) return;
                const $el = $(this);
                applySelectedItem($activeRow, {
                    mid: $el.attr('data-mid'),
                    desc: $el.attr('data-desc'),
                    uom: $el.attr('data-uom'),
                    exists: $el.attr('data-exists') === '1',
                    asIs: $el.attr('data-asis'),
                    action: $el.attr('data-action')
                });
            });

            $(window).on('scroll resize', function() {
                if (!$('#floatingMidSuggestions').hasClass('d-none') && $activeMidInput) {
                    positionFloatingDropdown($activeMidInput);
                }
            });

            $('.table-responsive').on('scroll', function() {
                if (!$('#floatingMidSuggestions').hasClass('d-none') && $activeMidInput) {
                    positionFloatingDropdown($activeMidInput);
                }
            });

            $(document).on('click', function(e) {
                if (!$(e.target).closest('#floatingMidSuggestions, .input-mid, .btn-search-mid').length) {
                    $('#floatingMidSuggestions').addClass('d-none');
                }
            });

            // Fallback on change (scan barcode / paste manual tanpa klik suggestion)
            $(document).on('change', '.input-mid', function() {
                const $input = $(this);
                const $row = $input.closest('tr');
                const mid = $input.val().trim();
                const dept = $('#reqDepartemen').val();
                const bagian = $('#reqBagian').val();

                if (!mid || $row.data('selectedMid') === mid) return;

                clearTimeout($row.data('midTimer'));
                $row.data('midTimer', setTimeout(() => {
                    if ($row.data('selectedMid') === mid || $row.find('.input-mid').val()
                    .trim() !== mid) return;
                    $.get("{{ route('stock.mrp.request.check-mid') }}", {
                        mid: mid,
                        departemen: dept,
                        bagian: bagian
                    }, function(res) {
                        if ($row.find('.input-mid').val().trim() !== mid) return;
                        if (res.deskripsi) $row.find('.input-desc').val(res.deskripsi);
                        if (res.uom) $row.find('.input-uom').val(res.uom);

                        setActionOptions($row, !!res.exists, res.exists ? 'revise' :
                            'add', res.qty_as_is || 0);
                        $row.find('.input-as-is').val(res.exists ? (res.qty_as_is ||
                            0) : 0).prop('disabled', true);
                        updateRowDiff($row);
                    });
                }, 180));
            });

            $(document).on('change', '.select-action', function() {
                const $sel = $(this);
                const val = $sel.val();
                const $row = $sel.closest('tr');
                const $asIs = $row.find('.input-as-is');
                const $req = $row.find('.input-requirement');
                const masterAsIs = parseFloat($row.data('masterAsIs')) || 0;

                if (val === 'add') {
                    $asIs.val(0).prop('disabled', true);
                    if ($req.val() == '0') $req.val('');
                    $req.prop('readonly', false);
                } else if (val === 'delete') {
                    $asIs.val(masterAsIs).prop('disabled', true);
                    $req.val(0).prop('readonly', true);
                } else {
                    $asIs.val(masterAsIs).prop('disabled', true);
                    $req.prop('readonly', false);
                }
                styleActionSelect($sel);
                updateRowDiff($row);
                updateSummaryBadges();
            });

            $(document).on('input', '.input-requirement', function() {
                updateRowDiff($(this).closest('tr'));
            });

            $('#btnResetDirectForm').on('click', function() {
                Swal.fire({
                    title: 'Reset Form?',
                    text: 'Seluruh inputan pada form ini akan dikosongkan.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Reset',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        $('#formMrpDirectRequest')[0].reset();
                        $('#reqDate').val(new Date().toISOString().substring(0, 10));
                        $('#tbodyFormItems').empty();
                        addNewItemRow();
                    }
                });
            });

            $('#formMrpDirectRequest').on('submit', function(e) {
                e.preventDefault();

                const items = [];
                let isValid = true;

                $('#tbodyFormItems tr').each(function() {
                    const mid = $(this).find('.input-mid').val().trim();
                    const desc = $(this).find('.input-desc').val().trim();
                    const uom = $(this).find('.input-uom').val().trim();
                    const action = $(this).find('.select-action').val();
                    const asIs = parseFloat($(this).find('.input-as-is').val()) || 0;
                    const req = parseFloat($(this).find('.input-requirement').val());

                    if (!mid || !desc || isNaN(req)) {
                        isValid = false;
                        return false;
                    }

                    items.push({
                        mid: mid,
                        deskripsi: desc,
                        uom: uom,
                        tipe_aksi: action,
                        qty_as_is: asIs,
                        qty_requirement: req
                    });
                });

                if (!isValid || items.length === 0) {
                    Swal.fire('Peringatan',
                        'Lengkapi seluruh data item sparepart dan kuantitas requirement.', 'warning');
                    return;
                }

                const payload = {
                    _token: "{{ csrf_token() }}",
                    request_date: $('#reqDate').val(),
                    departemen: $('#reqDepartemen').val(),
                    bagian: $('#reqBagian').val(),
                    catatan: $('#reqCatatan').val(),
                    items: items
                };

                Swal.fire({
                    title: 'Mengirim Pengajuan MRP...',
                    text: 'Harap tunggu sebentar',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: "{{ route('stock.mrp.request.store') }}",
                    type: 'POST',
                    data: payload,
                    success: function(res) {
                        Swal.close();
                        if (res.success) {
                            const docNo = res.data?.no_doc || '';
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Diajukan!',
                                html: `Pengajuan MRP <b class="user-select-all font-monospace text-primary">(${docNo})</b> berhasil dibuat dan diteruskan ke approval workflow.<br><small class="text-muted">Dokumen telah masuk ke antrean approval.</small>`,
                                showCancelButton: false,
                                confirmButtonText: 'OK',
                            }).then(() => {
                                $('#formMrpDirectRequest')[0].reset();
                                $('#reqDate').val(new Date().toISOString().substring(0,
                                    10));
                                $('#tbodyFormItems').empty();
                                addNewItemRow();
                            });
                        } else {
                            Swal.fire('Gagal', res.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        const msg = xhr.responseJSON?.message || 'Gagal memproses pengajuan.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            });

            addNewItemRow();
        });
    </script>
@endsection
