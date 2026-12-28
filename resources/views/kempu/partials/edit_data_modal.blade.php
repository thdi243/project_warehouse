@can('permission', 'kempu-edit-data')
<style>
    #modalKempuEditData, #modalKempuEditScan { z-index: 1065; }
    #modalKempuEditData .nav-pills .nav-link.active {
        background-color: #f59e0b;
        color: #111827;
    }
    #modalKempuEditData .nav-pills .nav-link {
        color: var(--km-text, #334155);
        border: 1px solid var(--km-border, #e2e8f0);
    }
</style>

<div class="modal fade km-modal" id="modalKempuEditData" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-warning text-dark py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center"
                        style="width:36px; height:36px; background:rgba(0,0,0,.1)">
                        <i class="ri-edit-box-line fs-18"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Edit Data Kempu</h5>
                        <span class="fs-12 text-dark opacity-75">ID Kempu: <strong class="font-monospace" id="editModalKempuBadge">-</strong></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formKempuEditData" autocomplete="off">
                <div class="modal-body p-3 p-lg-4">
                    <div id="editModalLoading" class="text-center py-5 d-none">
                        <div class="spinner-border text-warning mb-2" role="status"></div>
                        <div class="fs-13 text-muted">Memuat data Kempu...</div>
                    </div>

                    <div id="editModalError" class="alert alert-danger d-none fs-12 mb-3"></div>

                    <div id="editModalFormBody">
                        <div class="alert alert-info border-0 bg-info bg-opacity-10 text-info-emphasis fs-12 py-2 px-3 mb-3">
                            <i class="ri-shield-check-line me-1"></i>
                            Setiap perubahan akan <strong>dicatat sebagai log baru</strong> di Timeline Audit Trail tanpa menimpa riwayat scan lama.
                        </div>

                        {{-- Tabs --}}
                        <ul class="nav nav-pills gap-2 mb-3" id="editDataTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active py-1 px-3 fs-12 fw-semibold" id="editTabCycleBtn"
                                    data-bs-toggle="pill" data-bs-target="#editTabCycle" type="button" role="tab">
                                    <i class="ri-refresh-line me-1"></i>Siklus Reused / PO
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 fs-12 fw-semibold" id="editTabMasterBtn"
                                    data-bs-toggle="pill" data-bs-target="#editTabMaster" type="button" role="tab">
                                    <i class="ri-database-2-line me-1"></i>Data Master
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 fs-12 fw-semibold" id="editTabMainBtn"
                                    data-bs-toggle="pill" data-bs-target="#editTabMain" type="button" role="tab">
                                    <i class="ri-map-pin-line me-1"></i>Status Terkini
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content border rounded-3 p-3 km-surface-soft mb-3">
                            {{-- TAB 1: SIKLUS REUSED / PO --}}
                            <div class="tab-pane fade show active" id="editTabCycle" role="tabpanel">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="editCycleEnabled" checked>
                                    <label class="form-check-label fw-semibold fs-13" for="editCycleEnabled">
                                        Edit / Tambah Data Siklus Reused
                                    </label>
                                </div>

                                <div id="editCycleFieldsWrap">
                                    <div class="row g-3">
                                        <div class="col-md-7">
                                            <label class="form-label fs-12 fw-semibold">Pilih Siklus Reused</label>
                                            <select class="form-select form-select-sm" id="editCycleSelect"></select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label fs-12 fw-semibold">Nomor Siklus (Reused Count)</label>
                                            <input type="number" class="form-control form-control-sm" id="editCycleReusedCount" min="0" max="50">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">No. PO Siklus</label>
                                            <input type="text" class="form-control form-control-sm font-monospace" id="editCycleNoPo" maxlength="100" placeholder="Contoh: PO-2026-001">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">Tanggal &amp; Jam Filling</label>
                                            <input type="datetime-local" class="form-control form-control-sm" id="editCycleFilledAt">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fs-12 fw-semibold d-block mb-1">Kelengkapan Tag &amp; Status Siklus</label>
                                            <div class="d-flex flex-wrap gap-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="editCycleBarcode">
                                                    <label class="form-check-label fs-12" for="editCycleBarcode">Ada Barcode</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="editCycleRfid">
                                                    <label class="form-check-label fs-12" for="editCycleRfid">Ada RFID</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="editCycleNti">
                                                    <label class="form-check-label fs-12" for="editCycleNti">Ada NTI</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="editCycleDraft">
                                                    <label class="form-check-label fs-12 text-warning-emphasis" for="editCycleDraft">Status Draft</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 pt-2 border-top">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="editCycleSyncToMain">
                                                <label class="form-check-label fs-12 fw-semibold" for="editCycleSyncToMain">
                                                    Sinkronkan No. PO &amp; Tag ke Status Aktif (<code>kempu_main</code>)
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- TAB 2: DATA MASTER --}}
                            <div class="tab-pane fade" id="editTabMaster" role="tabpanel">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">ID Kempu</label>
                                        <input type="text" class="form-control form-control-sm font-monospace" id="editMasterIdKempu" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">RFID</label>
                                        <input type="text" class="form-control form-control-sm font-monospace" id="editMasterRfid" maxlength="100">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-semibold">No. SPB</label>
                                        <input type="text" class="form-control form-control-sm" id="editMasterNoSpb" maxlength="100">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-semibold">Tanggal GR</label>
                                        <input type="date" class="form-control form-control-sm" id="editMasterGrDate">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-semibold">Status Master</label>
                                        <select class="form-select form-select-sm" id="editMasterStatus"></select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fs-12 fw-semibold">Keterangan</label>
                                        <textarea class="form-control form-control-sm" id="editMasterKeterangan" rows="2" maxlength="500"></textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- TAB 3: STATUS TERKINI (MAIN) --}}
                            <div class="tab-pane fade" id="editTabMain" role="tabpanel">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">Lokasi Terkini</label>
                                        <select class="form-select form-select-sm" id="editMainLocation"></select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">Status Terkini</label>
                                        <select class="form-select form-select-sm" id="editMainStatus"></select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-semibold">Reused Count</label>
                                        <input type="number" class="form-control form-control-sm" id="editMainReusedCount" min="0" max="50">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-semibold">Max Reused</label>
                                        <input type="number" class="form-control form-control-sm" id="editMainMaxReused" min="1" max="100">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-semibold">Kondisi Fisik</label>
                                        <select class="form-select form-select-sm" id="editMainCondition"></select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">No. PO Aktif</label>
                                        <input type="text" class="form-control form-control-sm font-monospace" id="editMainNoPo" maxlength="100">
                                    </div>
                                    <div class="col-md-6 d-flex align-items-end">
                                        <div class="d-flex flex-wrap gap-3 pb-1">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="editMainBarcode">
                                                <label class="form-check-label fs-12" for="editMainBarcode">Barcode</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="editMainRfid">
                                                <label class="form-check-label fs-12" for="editMainRfid">RFID</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="editMainNti">
                                                <label class="form-check-label fs-12" for="editMainNti">NTI</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ALASAN PERUBAHAN (WAJIB) --}}
                        <div>
                            <label class="form-label fs-12 fw-bold text-danger">
                                Alasan Perubahan Data <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control form-control-sm" id="editReason" rows="2" maxlength="500"
                                placeholder="Contoh: Koreksi salah input No. PO pada siklus reused ke-4 sesuai surat jalan..." required></textarea>
                            <div class="form-text fs-11">Wajib diisi minimal 3 karakter sebagai catatan audit.</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold" id="btnSaveKempuEdit">
                        <i class="ri-save-3-line me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.__kempuEditModalInitialized) return;
    window.__kempuEditModalInitialized = true;

    const EDIT_BASE_URL = "{{ url('/kempu/edit-data') }}";
    const EDIT_SCAN_URL = "{{ url('/kempu/edit-scan') }}";
    const CSRF_TOKEN = "{{ csrf_token() }}";

    const editState = {
        kempuId: null,
        cycles: [],
        activeMainReused: 0,
        onSaved: null,
        scanHistoryId: null,
        onScanSaved: null,
    };

    function populateSelect($el, optionsObj, selectedVal) {
        $el.empty();
        Object.entries(optionsObj || {}).forEach(([val, label]) => {
            $el.append($('<option>', { value: val, text: label }));
        });
        if (selectedVal !== undefined && selectedVal !== null) {
            $el.val(String(selectedVal));
        }
    }

    function applyCycleToForm(cycleObj, fallbackMain) {
        if (cycleObj) {
            $('#editCycleReusedCount').val(cycleObj.reused_count).prop('readonly', true);
            $('#editCycleNoPo').val(cycleObj.no_po || '');
            $('#editCycleFilledAt').val(cycleObj.filled_at || '');
            $('#editCycleBarcode').prop('checked', !!cycleObj.has_barcode);
            $('#editCycleRfid').prop('checked', !!cycleObj.has_rfid);
            $('#editCycleNti').prop('checked', !!cycleObj.has_nti);
            $('#editCycleDraft').prop('checked', !!cycleObj.is_draft);
            $('#editCycleSyncToMain').prop('checked', Number(cycleObj.reused_count) === Number(editState.activeMainReused));
        } else {
            $('#editCycleReusedCount').val(editState.activeMainReused).prop('readonly', false);
            $('#editCycleNoPo').val(fallbackMain?.no_po || '');
            $('#editCycleFilledAt').val('');
            $('#editCycleBarcode').prop('checked', fallbackMain ? !!fallbackMain.has_barcode : true);
            $('#editCycleRfid').prop('checked', fallbackMain ? !!fallbackMain.has_rfid : true);
            $('#editCycleNti').prop('checked', fallbackMain ? !!fallbackMain.has_nti : true);
            $('#editCycleDraft').prop('checked', false);
            $('#editCycleSyncToMain').prop('checked', true);
        }
    }

    $('#editCycleEnabled').on('change', function() {
        const on = $(this).is(':checked');
        $('#editCycleFieldsWrap').toggleClass('opacity-50', !on);
        $('#editCycleFieldsWrap').find('input, select').prop('disabled', !on);
    });

    $('#editCycleSelect').on('change', function() {
        const val = $(this).val();
        if (val === '__new__') {
            applyCycleToForm(null, null);
        } else {
            const idx = parseInt(val, 10);
            const found = editState.cycles[idx] || null;
            applyCycleToForm(found, null);
        }
    });

    window.openKempuEditModal = function(idKempu, onSavedCallback) {
        if (!idKempu) return;

        editState.kempuId = idKempu;
        editState.onSaved = typeof onSavedCallback === 'function' ? onSavedCallback : null;

        $('#editModalKempuBadge').text(idKempu);
        $('#editModalError').addClass('d-none').text('');
        $('#editModalLoading').removeClass('d-none');
        $('#editModalFormBody').addClass('d-none');
        $('#btnSaveKempuEdit').prop('disabled', true);
        $('#editReason').val('');

        bootstrap.Tab.getOrCreateInstance(document.getElementById('editTabCycleBtn')).show();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKempuEditData')).show();

        $.get(EDIT_BASE_URL + '/' + encodeURIComponent(idKempu))
            .done(function(res) {
                if (!res.status) {
                    $('#editModalError').removeClass('d-none').text(res.message || 'Gagal memuat data.');
                    return;
                }

                const m = res.master || {};
                const mn = res.main || {};
                const opts = res.options || {};
                editState.cycles = res.cycles || [];
                editState.activeMainReused = Number(mn.reused_count ?? 0);

                // Master
                $('#editMasterIdKempu').val(m.id_kempu || '');
                $('#editMasterRfid').val(m.rfid || '');
                $('#editMasterNoSpb').val(m.no_spb || '');
                $('#editMasterGrDate').val(m.gr_date || '');
                populateSelect($('#editMasterStatus'), opts.master_statuses, m.status || 'aktif');
                $('#editMasterKeterangan').val(m.keterangan || '');

                // Main
                populateSelect($('#editMainLocation'), opts.locations, mn.current_location);
                populateSelect($('#editMainStatus'), opts.statuses, mn.current_status);
                $('#editMainReusedCount').val(mn.reused_count ?? 0);
                $('#editMainMaxReused').val(mn.max_reused ?? 21);
                populateSelect($('#editMainCondition'), opts.conditions, mn.condition || 'OK');
                $('#editMainNoPo').val(mn.no_po || '');
                $('#editMainBarcode').prop('checked', !!mn.has_barcode);
                $('#editMainRfid').prop('checked', !!mn.has_rfid);
                $('#editMainNti').prop('checked', !!mn.has_nti);

                // Cycles
                const $cSel = $('#editCycleSelect').empty();
                if (editState.cycles.length) {
                    editState.cycles.forEach((c, idx) => {
                        const poText = c.no_po ? `PO: ${c.no_po}` : 'Tanpa PO';
                        $cSel.append($('<option>', {
                            value: String(idx),
                            text: `Siklus #${c.reused_count}x — ${poText}${c.is_draft ? ' (Draft)' : ''}`
                        }));
                    });
                }
                $cSel.append($('<option>', { value: '__new__', text: '+ Input / Tambah Siklus Lain' }));

                if (editState.cycles.length) {
                    $('#editCycleEnabled').prop('checked', true).trigger('change');
                    $cSel.val('0');
                    applyCycleToForm(editState.cycles[0], mn);
                } else {
                    $('#editCycleEnabled').prop('checked', false).trigger('change');
                    $cSel.val('__new__');
                    applyCycleToForm(null, mn);
                }

                $('#editModalFormBody').removeClass('d-none');
                $('#btnSaveKempuEdit').prop('disabled', false);
            })
            .fail(function(xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal memuat data Kempu untuk diedit.';
                $('#editModalError').removeClass('d-none').text(msg);
            })
            .always(function() {
                $('#editModalLoading').addClass('d-none');
            });
    };

    $('#formKempuEditData').on('submit', function(e) {
        e.preventDefault();
        if (!editState.kempuId) return;

        const reason = ($('#editReason').val() || '').trim();
        if (reason.length < 3) {
            $('#editModalError').removeClass('d-none').text('Alasan perubahan data wajib diisi minimal 3 karakter.');
            $('#editReason').focus();
            return;
        }

        const payload = {
            _token: CSRF_TOKEN,
            reason: reason,
            master: {
                rfid: $('#editMasterRfid').val(),
                no_spb: $('#editMasterNoSpb').val(),
                gr_date: $('#editMasterGrDate').val(),
                status: $('#editMasterStatus').val(),
                keterangan: $('#editMasterKeterangan').val(),
            },
            main: {
                current_location: $('#editMainLocation').val(),
                current_status: $('#editMainStatus').val(),
                reused_count: $('#editMainReusedCount').val(),
                max_reused: $('#editMainMaxReused').val(),
                condition: $('#editMainCondition').val(),
                no_po: $('#editMainNoPo').val(),
                has_barcode: $('#editMainBarcode').is(':checked') ? 1 : 0,
                has_rfid: $('#editMainRfid').is(':checked') ? 1 : 0,
                has_nti: $('#editMainNti').is(':checked') ? 1 : 0,
            },
            cycle: {
                enabled: $('#editCycleEnabled').is(':checked') ? 1 : 0,
                reused_count: $('#editCycleReusedCount').val(),
                no_po: $('#editCycleNoPo').val(),
                filled_at: $('#editCycleFilledAt').val(),
                has_barcode: $('#editCycleBarcode').is(':checked') ? 1 : 0,
                has_rfid: $('#editCycleRfid').is(':checked') ? 1 : 0,
                has_nti: $('#editCycleNti').is(':checked') ? 1 : 0,
                is_draft: $('#editCycleDraft').is(':checked') ? 1 : 0,
                sync_to_main: $('#editCycleSyncToMain').is(':checked') ? 1 : 0,
            }
        };

        $('#editModalError').addClass('d-none').text('');
        const $btn = $('#btnSaveKempuEdit');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');

        $.post(EDIT_BASE_URL + '/' + encodeURIComponent(editState.kempuId), payload)
            .done(function(res) {
                if (!res.status) {
                    $('#editModalError').removeClass('d-none').text(res.message || 'Gagal menyimpan perubahan.');
                    return;
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKempuEditData')).hide();

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Diperbarui',
                        text: res.message || 'Data Kempu berhasil diperbarui.',
                        timer: 2000,
                        showConfirmButton: false,
                    });
                }

                if (editState.onSaved) {
                    editState.onSaved(res);
                }
            })
            .fail(function(xhr) {
                const json = xhr.responseJSON || {};
                let msg = json.message || 'Terjadi kesalahan saat menyimpan perubahan.';
                if (json.errors) {
                    const firstKey = Object.keys(json.errors)[0];
                    if (firstKey && json.errors[firstKey]?.length) {
                        msg = json.errors[firstKey][0];
                    }
                }
                $('#editModalError').removeClass('d-none').text(msg);
            })
            .always(function() {
                $btn.prop('disabled', false).html(origHtml);
            });
    });

    window.openKempuEditScanModal = function(historyId, onSavedCallback) {
        if (!historyId) return;

        editState.scanHistoryId = historyId;
        editState.onScanSaved = typeof onSavedCallback === 'function' ? onSavedCallback : null;

        $('#editScanKempuBadge').text('-');
        $('#editScanError').addClass('d-none').text('');
        $('#editScanLoading').removeClass('d-none');
        $('#editScanFormBody').addClass('d-none');
        $('#btnSaveKempuEditScan').prop('disabled', true);
        $('#editScanReason').val('');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKempuEditScan')).show();

        $.get(EDIT_SCAN_URL + '/' + encodeURIComponent(historyId))
            .done(function(res) {
                if (!res.status || !res.scan) {
                    $('#editScanError').removeClass('d-none').text(res.message || 'Gagal memuat transaksi scan.');
                    return;
                }
                const s = res.scan;
                $('#editScanKempuBadge').text(s.id_kempu || '-');
                $('#editScanActionLabel').text(s.action || '-');
                $('#editScanRouteLabel').text(`${s.from_location} → ${s.to_location}`);
                $('#editScanOperatorLabel').text(s.operator_display_name || '-');
                $('#editScanCreatedAt').val(s.created_at || '');
                $('#editScanNoPo').val(s.no_po || '');
                $('#editScanNotes').val(s.notes || '');

                $('#editScanFormBody').removeClass('d-none');
                $('#btnSaveKempuEditScan').prop('disabled', false);
            })
            .fail(function(xhr) {
                $('#editScanError').removeClass('d-none').text(xhr.responseJSON?.message || 'Gagal memuat transaksi scan.');
            })
            .always(function() {
                $('#editScanLoading').addClass('d-none');
            });
    };

    $('#formKempuEditScan').on('submit', function(e) {
        e.preventDefault();
        if (!editState.scanHistoryId) return;

        const reason = ($('#editScanReason').val() || '').trim();
        if (reason.length < 3) {
            $('#editScanError').removeClass('d-none').text('Alasan perubahan wajib diisi minimal 3 karakter.');
            $('#editScanReason').focus();
            return;
        }

        const payload = {
            _token: CSRF_TOKEN,
            reason: reason,
            created_at: $('#editScanCreatedAt').val(),
            no_po: $('#editScanNoPo').val(),
            notes: $('#editScanNotes').val(),
        };

        $('#editScanError').addClass('d-none').text('');
        const $btn = $('#btnSaveKempuEditScan');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');

        $.post(EDIT_SCAN_URL + '/' + encodeURIComponent(editState.scanHistoryId), payload)
            .done(function(res) {
                if (!res.status) {
                    $('#editScanError').removeClass('d-none').text(res.message || 'Gagal menyimpan transaksi.');
                    return;
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKempuEditScan')).hide();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'success', title: 'Berhasil Diperbarui', text: res.message, timer: 2000, showConfirmButton: false });
                }
                if (editState.onScanSaved) editState.onScanSaved(res);
            })
            .fail(function(xhr) {
                const json = xhr.responseJSON || {};
                let msg = json.message || 'Terjadi kesalahan saat menyimpan transaksi.';
                if (json.errors) {
                    const k = Object.keys(json.errors)[0];
                    if (k && json.errors[k]?.length) msg = json.errors[k][0];
                }
                $('#editScanError').removeClass('d-none').text(msg);
            })
            .always(function() {
                $btn.prop('disabled', false).html(origHtml);
            });
    });
})();
</script>

{{-- ===================== MODAL 2: EDIT TRANSAKSI SCAN ===================== --}}
<div class="modal fade km-modal" id="modalKempuEditScan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-warning text-dark py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center"
                        style="width:34px; height:34px; background:rgba(0,0,0,.1)">
                        <i class="ri-time-line fs-18"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Edit Transaksi Scan</h5>
                        <span class="fs-12 text-dark opacity-75">ID Kempu: <strong class="font-monospace" id="editScanKempuBadge">-</strong></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formKempuEditScan" autocomplete="off">
                <div class="modal-body p-3 p-lg-4">
                    <div id="editScanLoading" class="text-center py-4 d-none">
                        <div class="spinner-border text-warning mb-2" role="status"></div>
                        <div class="fs-13 text-muted">Memuat detail transaksi scan...</div>
                    </div>

                    <div id="editScanError" class="alert alert-danger d-none fs-12 mb-3"></div>

                    <div id="editScanFormBody">
                        <div class="p-2 rounded border km-surface-soft mb-3 fs-12">
                            <div><strong>Aksi:</strong> <span id="editScanActionLabel">-</span></div>
                            <div><strong>Rute:</strong> <span id="editScanRouteLabel">-</span> &bull; <strong>Operator:</strong> <span id="editScanOperatorLabel">-</span></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fs-12 fw-semibold">Tanggal &amp; Jam Scan <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control form-control-sm" id="editScanCreatedAt" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fs-12 fw-semibold">No. PO</label>
                            <input type="text" class="form-control form-control-sm font-monospace" id="editScanNoPo" maxlength="100" placeholder="Opsional">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fs-12 fw-semibold">Catatan Transaksi</label>
                            <textarea class="form-control form-control-sm" id="editScanNotes" rows="2" maxlength="1000"></textarea>
                        </div>

                        <div>
                            <label class="form-label fs-12 fw-bold text-danger">
                                Alasan Perubahan <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control form-control-sm" id="editScanReason" rows="2" maxlength="500"
                                placeholder="Contoh: Koreksi jam scan karena penyesuaian shift..." required></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-semibold" id="btnSaveKempuEditScan">
                        <i class="ri-save-3-line me-1"></i>Simpan Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
