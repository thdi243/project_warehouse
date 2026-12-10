@extends('layouts.app')

@section('title', '| Rollback Step & Update Foto Filling Kempu (Admin)')

@section('styles')
    <style>
        .rb-hero-card {
            border-left: 4px solid #f7b84b;
            background: linear-gradient(135deg, rgba(247, 184, 75, 0.1) 0%, rgba(64, 81, 137, 0.05) 100%);
        }

        .rb-tab-nav .nav-link.active {
            background-color: #405189;
            color: #fff;
        }

        .photo-slot-card {
            border: 1px dashed rgba(64, 81, 137, 0.35);
            border-radius: 10px;
            padding: 10px;
            background: rgba(64, 81, 137, 0.02);
            height: 100%;
        }

        .photo-preview-wrap {
            height: 140px;
            border-radius: 8px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        .photo-preview-wrap img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .photo-slot-card.marked-clear {
            border-color: #f06548;
            background: rgba(240, 101, 72, 0.06);
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            {{-- Page Title --}}
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">
                            <i class="ri-history-line text-warning me-1 align-middle"></i>Rollback Step &amp; Update Foto Filling Kempu
                        </h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="javascript:void(0);">Admin Force Kempu</a></li>
                                <li class="breadcrumb-item active">Rollback &amp; Foto Filling</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Notice Banner --}}
            <div class="row mb-3">
                <div class="col-12">
                    <div class="card rb-hero-card shadow-sm border-0 mb-0">
                        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-danger text-white">ADMIN ONLY</span>
                                    <h5 class="mb-0 fw-bold">Panel Rollback Step &amp; Koreksi Foto Filling Langsung</h5>
                                </div>
                                <p class="text-muted mb-0 fs-13">
                                    Kembalikan posisi/status kempu ke titik riwayat sebelumnya (<strong>Rollback Step</strong>) atau perbarui <strong>Foto Filling Before &amp; After (8 slot)</strong> secara langsung <strong>tanpa terikat urutan step</strong>.
                                </p>
                            </div>
                            <a href="{{ route('kempu.admin_force.index') }}" class="btn btn-soft-primary fw-semibold">
                                <i class="ri-shield-flash-line me-1 align-middle"></i>Ke Force Step &amp; Reused
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Lookup Bar --}}
            <div class="row mb-3">
                <div class="col-12">
                    <div class="card shadow-sm border-0 mb-0">
                        <div class="card-body">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-6 col-lg-5">
                                    <label class="form-label fw-semibold mb-1">Cari / Scan ID Kempu atau RFID</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control text-uppercase fw-semibold"
                                            id="rbKempuCode" placeholder="Contoh: 2601010001 / 10267..." autocomplete="off">
                                        <button class="btn btn-primary" type="button" id="btnRbLookup">
                                            <i class="ri-search-line me-1"></i>Cek Kempu
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-7">
                                    <div id="rbSummaryEmpty" class="text-muted small py-2">
                                        Masukkan ID Kempu atau RFID untuk memuat riwayat step (rollback) &amp; galeri foto filling.
                                    </div>
                                    <div id="rbSummaryBox" class="d-none border rounded-3 p-2 px-3 bg-light">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <div>
                                                <span class="fw-bold text-primary fs-15" id="rbSumId">-</span>
                                                <span class="text-muted small ms-2">RFID: <strong id="rbSumRfid">-</strong></span>
                                                <span class="text-muted small ms-2">PO: <strong id="rbSumPo">-</strong></span>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                                <span class="badge bg-info-subtle text-info" id="rbSumStatus">-</span>
                                                <span class="badge bg-secondary-subtle text-secondary" id="rbSumLoc">-</span>
                                                <span class="badge bg-warning-subtle text-warning">Reused: <span id="rbSumReused">0</span>/21x</span>
                                            </div>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            Last Action: <strong id="rbSumLastAction">-</strong> (<span id="rbSumLastTime">-</span>)
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Workspace Tabs (Hidden until Kempu loaded) --}}
            <div class="row d-none" id="rbWorkspace">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header border-bottom bg-transparent py-3">
                            <ul class="nav nav-pills rb-tab-nav gap-2" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold" id="tabRollbackBtn" data-bs-toggle="pill"
                                        data-bs-target="#paneRollback" type="button" role="tab">
                                        <i class="ri-arrow-go-back-line me-1 align-middle"></i>Rollback Step
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold" id="tabPhotosBtn" data-bs-toggle="pill"
                                        data-bs-target="#panePhotos" type="button" role="tab">
                                        <i class="ri-image-edit-line me-1 align-middle"></i>Update Foto Filling Langsung (Abaikan Step)
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body">
                            <div class="tab-content">
                                {{-- TAB 1: ROLLBACK STEP --}}
                                <div class="tab-pane fade show active" id="paneRollback" role="tabpanel">
                                    <div id="undoLastBox" class="alert alert-warning d-none d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <div>
                                            <div class="fw-bold"><i class="ri-reply-line me-1"></i>Undo Step Terakhir</div>
                                            <div class="small" id="undoLastText">-</div>
                                        </div>
                                        <button type="button" class="btn btn-warning fw-semibold btn-sm" id="btnUndoLast">
                                            <i class="ri-arrow-go-back-line me-1"></i>Undo Step Terakhir
                                        </button>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold mb-1">Catatan Rollback (Opsional)</label>
                                            <input type="text" class="form-control" id="rbNotes"
                                                placeholder="Alasan rollback step (misal: salah scan oleh operator)...">
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Waktu</th>
                                                    <th>Stage</th>
                                                    <th>Aksi / Log</th>
                                                    <th>Rute</th>
                                                    <th>Status Hasil</th>
                                                    <th>Reused</th>
                                                    <th>Operator</th>
                                                    <th class="text-end">Aksi Rollback</th>
                                                </tr>
                                            </thead>
                                            <tbody id="rbHistoryTbody">
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted py-3">Belum ada data.</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                {{-- TAB 2: UPDATE FOTO FILLING LANGSUNG --}}
                                <div class="tab-pane fade" id="panePhotos" role="tabpanel">
                                    <form id="formUpdatePhotos" enctype="multipart/form-data">
                                        <div class="row g-3 mb-3 p-3 bg-light rounded-3 border">
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold mb-1">Siklus Reused (0–21x)</label>
                                                <select class="form-select" id="phCycleSelect" name="reused_count"></select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold mb-1">No. PO (Opsional)</label>
                                                <input type="text" class="form-control" id="phNoPo" name="no_po"
                                                    placeholder="Isi / ubah No. PO...">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-semibold mb-1">Catatan Audit (Opsional)</label>
                                                <input type="text" class="form-control" id="phNotes" name="notes"
                                                    placeholder="Misal: susulan foto filling...">
                                            </div>
                                            <div class="col-md-3 d-flex align-items-end">
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" id="phSyncToMain"
                                                        name="sync_to_main" value="1" checked>
                                                    <label class="form-check-label fw-semibold small" for="phSyncToMain">
                                                        Sinkronkan ke Data Aktif
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <h6 class="fw-bold text-primary mb-2">
                                            <i class="ri-camera-line me-1"></i>Foto Before Filling (4 Slot)
                                        </h6>
                                        <div class="row g-3 mb-4" id="gridBeforePhotos"></div>

                                        <h6 class="fw-bold text-success mb-2">
                                            <i class="ri-camera-switch-line me-1"></i>Foto After Filling (4 Slot)
                                        </h6>
                                        <div class="row g-3 mb-4" id="gridAfterPhotos"></div>

                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="submit" class="btn btn-success fw-semibold px-4" id="btnSavePhotos">
                                                <i class="ri-save-3-line me-1"></i>Simpan Perubahan Foto (Abaikan Step)
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(function() {
            const URLS = {
                lookup: "{{ route('kempu.admin_force.rollback_photos.lookup') }}",
                rollback: "{{ route('kempu.admin_force.rollback_photos.rollback') }}",
                updatePhotos: "{{ route('kempu.admin_force.rollback_photos.update_photos') }}",
            };
            const CSRF = "{{ csrf_token() }}";

            const BEFORE_KEYS = ['foto_before_1', 'foto_before_2', 'foto_before_3', 'foto_before_4'];
            const AFTER_KEYS = ['foto_after_1', 'foto_after_2', 'foto_after_3', 'foto_after_4'];

            let currentData = null;
            let clearedSlots = new Set();

            function esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function buildPhotoSlotHtml(key, label, url) {
                const previewHtml = url
                    ? `<img src="${esc(url)}" alt="${esc(label)}">`
                    : `<span class="text-muted small"><i class="ri-image-line fs-20 d-block text-center"></i>Belum ada foto</span>`;

                return `
                    <div class="col-6 col-md-3">
                        <div class="photo-slot-card" data-slot="${key}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold fs-12">${esc(label)}</span>
                                ${url ? `<button type="button" class="btn btn-xs btn-soft-danger py-0 px-2 btn-toggle-clear" data-slot="${key}">Hapus</button>` : ''}
                            </div>
                            <div class="photo-preview-wrap mb-2" id="prev_${key}">${previewHtml}</div>
                            <input type="file" class="form-control form-control-sm input-photo-slot" name="${key}"
                                data-slot="${key}" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                `;
            }

            function renderPhotoSlotsForCycle(reusedCount) {
                if (!currentData) return;
                clearedSlots.clear();
                const cycle = (currentData.cycles || []).find(c => Number(c.reused_count) === Number(reusedCount));
                const urls = cycle ? (cycle.photo_urls || {}) : {};

                $('#phNoPo').val(cycle ? (cycle.no_po || '') : (currentData.no_po || ''));
                $('#phSyncToMain').prop('checked', Number(reusedCount) === Number(currentData.reused_count));

                let beforeHtml = '';
                BEFORE_KEYS.forEach((k, idx) => {
                    beforeHtml += buildPhotoSlotHtml(k, `Before ${idx + 1}`, urls[k] || null);
                });
                $('#gridBeforePhotos').html(beforeHtml);

                let afterHtml = '';
                AFTER_KEYS.forEach((k, idx) => {
                    afterHtml += buildPhotoSlotHtml(k, `After ${idx + 1}`, urls[k] || null);
                });
                $('#gridAfterPhotos').html(afterHtml);
            }

            function renderKempuData(d) {
                currentData = d;
                $('#rbSummaryEmpty').addClass('d-none');
                $('#rbSummaryBox').removeClass('d-none');
                $('#rbWorkspace').removeClass('d-none');

                $('#rbSumId').text(d.id_kempu);
                $('#rbSumRfid').text(d.rfid || '-');
                $('#rbSumPo').text(d.no_po || '-');
                $('#rbSumStatus').text(d.status_label || d.current_status);
                $('#rbSumLoc').text(d.current_location || '-');
                $('#rbSumReused').text(d.reused_count ?? 0);
                $('#rbSumLastAction').text(d.last_action || '-');
                $('#rbSumLastTime').text(d.last_scanned_at || '-');

                // Undo Step Terakhir banner
                const histories = d.histories || [];
                const latest = histories[0] || null;
                if (latest && latest.old_status) {
                    $('#undoLastBox').removeClass('d-none');
                    $('#undoLastText').html(
                        `Kembalikan aksi terakhir <strong>${esc(latest.action)}</strong> ke status sebelumnya: <strong>${esc(latest.old_status_label || latest.old_status)}</strong> (Reused: <strong>${latest.old_reused ?? d.reused_count}x</strong>).`
                    );
                    $('#btnUndoLast').data('history-id', latest.id);
                } else {
                    $('#undoLastBox').addClass('d-none');
                }

                // History table
                if (!histories.length) {
                    $('#rbHistoryTbody').html('<tr><td colspan="8" class="text-center text-muted py-3">Belum ada riwayat tracking.</td></tr>');
                } else {
                    let rows = '';
                    histories.forEach((h, idx) => {
                        const btnHtml = h.can_rollback
                            ? `<button type="button" class="btn btn-xs btn-soft-warning fw-semibold btn-rollback-row"
                                    data-history-id="${h.id}"
                                    data-status="${esc(h.resolved_status_label)}"
                                    data-loc="${esc(h.resolved_location)}"
                                    data-reused="${h.reused_count}">
                                    <i class="ri-arrow-go-back-line me-1"></i>Rollback ke Titik Ini
                               </button>`
                            : `<span class="text-muted small">-</span>`;

                        rows += `
                            <tr class="${idx === 0 ? 'table-active' : ''}">
                                <td class="small text-nowrap">${esc(h.time)}</td>
                                <td><span class="badge bg-light text-dark">${esc(h.stage)}</span></td>
                                <td>
                                    <div class="fw-semibold">${esc(h.action)}</div>
                                    <div class="small text-muted">${esc(h.notes)}</div>
                                </td>
                                <td class="small text-nowrap">${esc(h.from_location)} &rarr; ${esc(h.to_location)}</td>
                                <td class="small">
                                    <span class="badge bg-info-subtle text-info">${esc(h.resolved_status_label)}</span>
                                </td>
                                <td class="small fw-semibold">${h.reused_count}x</td>
                                <td class="small">${esc(h.operator)}</td>
                                <td class="text-end text-nowrap">${btnHtml}</td>
                            </tr>
                        `;
                    });
                    $('#rbHistoryTbody').html(rows);
                }

                // Cycles dropdown (0..21 + existing cycles highlighted)
                const existingMap = new Map();
                (d.cycles || []).forEach(c => existingMap.set(Number(c.reused_count), c));

                let optHtml = '';
                for (let r = 0; r <= 21; r++) {
                    const c = existingMap.get(r);
                    const tags = [];
                    if (r === Number(d.reused_count)) tags.push('Saat Ini');
                    if (c && c.id) tags.push('Ada Data Filling');
                    const suffix = tags.length ? ` (${tags.join(', ')})` : '';
                    optHtml += `<option value="${r}" ${r === Number(d.reused_count) ? 'selected' : ''}>Siklus ${r}x${suffix}</option>`;
                }
                $('#phCycleSelect').html(optHtml);
                renderPhotoSlotsForCycle(d.reused_count);
            }

            function lookupKempu(code) {
                const clean = (code || '').trim().toUpperCase();
                if (!clean) {
                    Swal.fire({ icon: 'warning', title: 'ID Kempu Kosong', text: 'Masukkan ID Kempu atau RFID terlebih dahulu.' });
                    return;
                }

                $('#btnRbLookup').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
                $.post(URLS.lookup, { _token: CSRF, code: clean })
                    .done(res => {
                        if (res.status && res.data) {
                            renderKempuData(res.data);
                        } else {
                            Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Kempu tidak ditemukan.' });
                        }
                    })
                    .fail(xhr => {
                        Swal.fire({ icon: 'error', title: 'Tidak Ditemukan', text: xhr.responseJSON?.message || 'Gagal mengecek kempu.' });
                    })
                    .always(() => {
                        $('#btnRbLookup').prop('disabled', false).html('<i class="ri-search-line me-1"></i>Cek Kempu');
                    });
            }

            $('#btnRbLookup').on('click', () => lookupKempu($('#rbKempuCode').val()));
            $('#rbKempuCode').on('keypress', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    lookupKempu($(this).val());
                }
            });

            function submitRollback(historyId, mode, summaryText) {
                if (!currentData) return;
                Swal.fire({
                    icon: 'question',
                    title: 'Konfirmasi Rollback Step?',
                    html: summaryText,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Rollback Sekarang',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#f7b84b',
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.post(URLS.rollback, {
                        _token: CSRF,
                        id_kempu: currentData.id_kempu,
                        history_id: historyId,
                        mode: mode,
                        notes: $('#rbNotes').val().trim(),
                    })
                        .done(res => {
                            Swal.fire({ icon: 'success', title: 'Rollback Berhasil', text: res.message });
                            lookupKempu(currentData.id_kempu);
                        })
                        .fail(xhr => {
                            Swal.fire({ icon: 'error', title: 'Rollback Gagal', text: xhr.responseJSON?.message || 'Terjadi kesalahan.' });
                        });
                });
            }

            $(document).on('click', '.btn-rollback-row', function() {
                const hid = $(this).data('history-id');
                const st = $(this).data('status');
                const loc = $(this).data('loc');
                const reused = $(this).data('reused');
                submitRollback(hid, 'at_log', `Kempu <b>${esc(currentData.id_kempu)}</b> akan dikembalikan ke:<br>Status: <b>${esc(st)}</b><br>Lokasi: <b>${esc(loc)}</b><br>Reused: <b>${reused}x</b>`);
            });

            $('#btnUndoLast').on('click', function() {
                const hid = $(this).data('history-id');
                submitRollback(hid, 'undo_last', `Batalkan step terakhir kempu <b>${esc(currentData.id_kempu)}</b> dan kembalikan ke status sebelumnya?`);
            });

            $('#phCycleSelect').on('change', function() {
                renderPhotoSlotsForCycle($(this).val());
            });

            $(document).on('click', '.btn-toggle-clear', function() {
                const slot = $(this).data('slot');
                const card = $(this).closest('.photo-slot-card');
                if (clearedSlots.has(slot)) {
                    clearedSlots.delete(slot);
                    card.removeClass('marked-clear');
                    $(this).text('Hapus').removeClass('btn-danger').addClass('btn-soft-danger');
                } else {
                    clearedSlots.add(slot);
                    card.addClass('marked-clear');
                    card.find('.input-photo-slot').val('');
                    $(this).text('Batal Hapus').removeClass('btn-soft-danger').addClass('btn-danger');
                }
            });

            $(document).on('change', '.input-photo-slot', function() {
                const slot = $(this).data('slot');
                const file = this.files && this.files[0];
                if (!file) return;

                clearedSlots.delete(slot);
                const card = $(this).closest('.photo-slot-card');
                card.removeClass('marked-clear');
                card.find('.btn-toggle-clear').text('Hapus').removeClass('btn-danger').addClass('btn-soft-danger');

                const reader = new FileReader();
                reader.onload = function(ev) {
                    $(`#prev_${slot}`).html(`<img src="${ev.target.result}" alt="${esc(slot)}">`);
                };
                reader.readAsDataURL(file);
            });

            $('#formUpdatePhotos').on('submit', function(e) {
                e.preventDefault();
                if (!currentData) return;

                const fd = new FormData(this);
                fd.append('_token', CSRF);
                fd.append('id_kempu', currentData.id_kempu);
                if (!$('#phSyncToMain').is(':checked')) {
                    fd.set('sync_to_main', '0');
                }
                clearedSlots.forEach(s => fd.append('clear_photos[]', s));

                $('#btnSavePhotos').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');
                $.ajax({
                    url: URLS.updatePhotos,
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                })
                    .done(res => {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message });
                        lookupKempu(currentData.id_kempu);
                    })
                    .fail(xhr => {
                        let msg = xhr.responseJSON?.message || 'Gagal menyimpan foto filling.';
                        if (xhr.responseJSON?.errors) {
                            msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                        }
                        Swal.fire({ icon: 'error', title: 'Gagal', html: msg });
                    })
                    .always(() => {
                        $('#btnSavePhotos').prop('disabled', false).html('<i class="ri-save-3-line me-1"></i>Simpan Perubahan Foto (Abaikan Step)');
                    });
            });
        });
    </script>
@endsection
