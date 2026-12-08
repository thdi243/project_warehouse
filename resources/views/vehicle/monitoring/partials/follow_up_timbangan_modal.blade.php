<script>
    window.openFollowUpTimbanganModal = function(config) {
        const cfg = config || {};
        const area = String(cfg.area || 'AREA').toUpperCase();
        const areaLabel = cfg.areaLabel || area;
        const vendors = Array.isArray(cfg.vendors) ? cfg.vendors : [];
        const areaItems = Array.isArray(cfg.items) ? cfg.items : [];
        const allItems = Array.isArray(cfg.allItems) && cfg.allItems.length > 0 ? cfg.allItems : areaItems;
        const targetLocations = Array.isArray(cfg.targetLocations) ? cfg.targetLocations : [];
        const activeVehicles = Array.isArray(cfg.activeVehicles) ? cfg.activeVehicles : [];
        const preselectTxId = cfg.preselectTxId ? String(cfg.preselectTxId) : '';
        const initialMode = preselectTxId ? 'data_correction' : 'unregistered';

        const allowedJenisMap = {
            WFG: [
                { value: 'slipsheet', label: 'Slipsheet' },
                { value: 'curah', label: 'Curah' },
                { value: 'bongkaran', label: 'Bongkaran' },
            ],
            SMU: [
                { value: 'bongkaran', label: 'Bongkaran' },
                { value: 'slipsheet', label: 'Slipsheet' },
            ],
            WRM: [
                { value: 'bongkaran', label: 'Bongkaran' },
                { value: 'retur', label: 'Retur' },
            ],
            WPM: [
                { value: 'bongkaran', label: 'Bongkaran' },
                { value: 'retur', label: 'Retur' },
            ],
            QC: [
                { value: 'bongkaran', label: 'Bongkaran' },
                { value: 'slipsheet', label: 'Slipsheet' },
                { value: 'curah', label: 'Curah' },
                { value: 'retur', label: 'Retur' },
            ],
        };
        const jenisList = allowedJenisMap[area] || allowedJenisMap.QC;
        const defaultJenis = cfg.defaultJenis || (jenisList[0]?.value || 'bongkaran');

        const escapeHtml = (val) => String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        const vendorOptions = vendors.map(v => `<option value="${escapeHtml(v.name)}">${escapeHtml(v.name)}</option>`).join('');
        const unregItemOptions = areaItems.map(i => `<option value="${i.id}">${escapeHtml(i.name)}</option>`).join('');
        const corrItemOptions = allItems.map(i => `<option value="${i.id}">${escapeHtml(i.name)}</option>`).join('');
        const jenisOptions = jenisList.map(j => `<option value="${j.value}" ${j.value === defaultJenis ? 'selected' : ''}>${j.label}</option>`).join('');
        const allJenisOptions = [
            { value: '', label: '-- Tidak Diubah --' },
            { value: 'slipsheet', label: 'Slipsheet' },
            { value: 'curah', label: 'Curah' },
            { value: 'bongkaran', label: 'Bongkaran' },
            { value: 'retur', label: 'Retur' },
        ].map(j => `<option value="${j.value}">${j.label}</option>`).join('');
        const locOptions = targetLocations.map(l => `<option value="${l.id}">${escapeHtml(l.name)} (${escapeHtml(l.s_loc)})</option>`).join('');

        const txOptions = activeVehicles.map(tx => {
            const spbTxt = tx.no_spb && tx.no_spb !== '-' ? ` | SPB: ${tx.no_spb}` : '';
            const vendorTxt = tx.vendor && tx.vendor !== '-' ? ` (${tx.vendor})` : '';
            return `<option value="${tx.id}" ${String(tx.id) === preselectTxId ? 'selected' : ''}>${escapeHtml(tx.no_pol || 'N/A')}${escapeHtml(vendorTxt)}${escapeHtml(spbTxt)}</option>`;
        }).join('');

        let activeMode = initialMode;

        const renderCurrentTxCard = (txId) => {
            const box = document.getElementById('fu_corr_current_box');
            if (!box) return;
            const tx = activeVehicles.find(t => String(t.id) === String(txId));
            if (!tx) {
                box.innerHTML = '<span class="text-muted small">Pilih kendaraan aktif di atas untuk melihat data tercatat saat ini.</span>';
                return;
            }
            const qtyDisplay = tx.qty_spb && tx.qty_spb !== '-' ? `${tx.qty_spb}` : '-';
            box.innerHTML = `
                <div class="row g-1 small">
                    <div class="col-6"><span class="text-muted">No. Polisi:</span> <strong>${escapeHtml(tx.no_pol || '-')}</strong></div>
                    <div class="col-6"><span class="text-muted">Jenis:</span> <strong class="text-capitalize">${escapeHtml(tx.jenis || '-')}</strong></div>
                    <div class="col-12"><span class="text-muted">Vendor:</span> <strong>${escapeHtml(tx.vendor || '-')}</strong></div>
                    <div class="col-12"><span class="text-muted">Item:</span> <strong>${escapeHtml(tx.item_name || '-')}</strong></div>
                    <div class="col-6"><span class="text-muted">No. SPB:</span> <strong>${escapeHtml(tx.no_spb || '-')}</strong></div>
                    <div class="col-6"><span class="text-muted">Qty SPB:</span> <strong>${escapeHtml(qtyDisplay)}</strong></div>
                    <div class="col-12"><span class="text-muted">Tujuan:</span> <strong>${escapeHtml(tx.target_sloc || tx.sloc || '-')}</strong></div>
                </div>
            `;
        };

        Swal.fire({
            title: '<span class="text-warning fw-bold"><i class="ri-alarm-warning-line me-1"></i> Follow Up ke Timbangan</span>',
            width: '640px',
            html: `
                <div class="text-start">
                    <div class="btn-group w-100 mb-3" role="group">
                        <button type="button" class="btn btn-sm ${initialMode === 'unregistered' ? 'btn-warning fw-bold' : 'btn-outline-warning'}" id="fuModeUnregBtn">
                            <i class="ri-add-circle-line me-1"></i>Tambah Data (Belum Terdaftar)
                        </button>
                        <button type="button" class="btn btn-sm ${initialMode === 'data_correction' ? 'btn-danger fw-bold' : 'btn-outline-danger'}" id="fuModeCorrBtn">
                            <i class="ri-error-warning-line me-1"></i>Kesalahan Data (Koreksi)
                        </button>
                    </div>

                    {{-- SECTION 1: TAMBAH DATA BARU (BELUM TERDAFTAR) --}}
                    <div id="fuSectionUnreg" class="${initialMode === 'unregistered' ? '' : 'd-none'}">
                        <p class="text-muted small mb-2">Lapor ke Timbangan jika ada truk yang <strong>sudah tiba di ${escapeHtml(areaLabel)}</strong> namun belum terdaftar di sistem.</p>
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">No. Polisi <span class="text-danger">*</span></label>
                            <input type="text" id="fu_nopol" class="form-control form-control-sm text-uppercase" placeholder="Contoh: B1234XYZ" autocomplete="off">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-bold small mb-1">Item / Barang <span class="text-danger">*</span></label>
                                <select id="fu_item_id" class="form-select form-select-sm">
                                    <option value="" selected disabled>Pilih Item</option>
                                    ${unregItemOptions}
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small mb-1">Jenis Aktivitas <span class="text-danger">*</span></label>
                                <select id="fu_jenis" class="form-select form-select-sm">
                                    ${jenisOptions}
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-bold small mb-1">No. SPB (Opsional)</label>
                                <input type="text" id="fu_no_spb" class="form-control form-control-sm text-uppercase" placeholder="Contoh: SPB-001" autocomplete="off">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small mb-1">Qty SPB (Opsional)</label>
                                <input type="number" id="fu_qty_spb" step="any" min="0" class="form-control form-control-sm" placeholder="Contoh: 1000">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">Nama Vendor</label>
                            <input type="text" id="fu_vendor" class="form-control form-control-sm" list="fu_vendor_list" placeholder="Pilih atau ketik vendor..." autocomplete="off">
                            <datalist id="fu_vendor_list">${vendorOptions}</datalist>
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-bold small mb-1">Catatan / Keterangan (Opsional)</label>
                            <textarea id="fu_notes" class="form-control form-control-sm" rows="2" placeholder="Contoh: Truk sudah standby di area ${escapeHtml(areaLabel)}, mohon segera input timbangan."></textarea>
                        </div>
                    </div>

                    {{-- SECTION 2: LAPOR KESALAHAN DATA (KOREKSI) --}}
                    <div id="fuSectionCorr" class="${initialMode === 'data_correction' ? '' : 'd-none'}">
                        <p class="text-muted small mb-2">Lapor ke Timbangan jika data truk yang sudah masuk di <strong>${escapeHtml(areaLabel)}</strong> ada kesalahan (misal <strong>salah vendor, item, jenis, tujuan, SPB, atau nopol</strong>).</p>
                        <div class="mb-2">
                            <label class="form-label fw-bold small mb-1">Pilih Kendaraan Bermasalah <span class="text-danger">*</span></label>
                            <select id="fu_corr_tx_id" class="form-select form-select-sm">
                                <option value="">-- Pilih Kendaraan Aktif di ${escapeHtml(areaLabel)} (${activeVehicles.length}) --</option>
                                ${txOptions}
                            </select>
                        </div>
                        <div id="fu_corr_current_box" class="p-2 rounded bg-light border mb-2">
                            <span class="text-muted small">Pilih kendaraan aktif di atas untuk melihat data tercatat saat ini.</span>
                        </div>
                        <div class="small fw-bold text-danger mb-1">Usulan Perbaikan (Isi bagian yang salah saja, kosongkan jika sudah benar):</div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Vendor yang Benar</label>
                                <input type="text" id="fu_corr_vendor" class="form-control form-control-sm" list="fu_corr_vendor_list" placeholder="Kosongkan jika benar..." autocomplete="off">
                                <datalist id="fu_corr_vendor_list">${vendorOptions}</datalist>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">No. Polisi yang Benar</label>
                                <input type="text" id="fu_corr_nopol" class="form-control form-control-sm text-uppercase" placeholder="Kosongkan jika benar..." autocomplete="off">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Item / Barang yang Benar</label>
                                <select id="fu_corr_item_id" class="form-select form-select-sm">
                                    <option value="">-- Tidak Diubah --</option>
                                    ${corrItemOptions}
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold mb-1">Jenis Aktivitas yang Benar</label>
                                <select id="fu_corr_jenis" class="form-select form-select-sm">
                                    ${allJenisOptions}
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Lokasi Tujuan</label>
                                <select id="fu_corr_target_loc_id" class="form-select form-select-sm">
                                    <option value="">-- Tidak Diubah --</option>
                                    ${locOptions}
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">No. SPB Benar</label>
                                <input type="text" id="fu_corr_no_spb" class="form-control form-control-sm text-uppercase" placeholder="Opsional..." autocomplete="off">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Qty SPB Benar</label>
                                <input type="number" id="fu_corr_qty_spb" step="any" min="0" class="form-control form-control-sm" placeholder="Opsional...">
                            </div>
                        </div>
                        <div class="mb-1">
                            <label class="form-label small fw-semibold mb-1">Catatan Kesalahan (Opsional)</label>
                            <textarea id="fu_corr_notes" class="form-control form-control-sm" rows="2" placeholder="Contoh: Di surat jalan vendor seharusnya PT ABC bukan PT XYZ..."></textarea>
                        </div>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonColor: '#ffbb44',
            confirmButtonText: '<i class="ri-send-plane-fill me-1"></i> Kirim Follow Up',
            cancelButtonColor: '#6c757d',
            cancelButtonText: 'Batal',
            didOpen: () => {
                const switchMode = (mode) => {
                    activeMode = mode;
                    if (mode === 'unregistered') {
                        $('#fuSectionUnreg').removeClass('d-none');
                        $('#fuSectionCorr').addClass('d-none');
                        $('#fuModeUnregBtn').removeClass('btn-outline-warning').addClass('btn-warning fw-bold');
                        $('#fuModeCorrBtn').removeClass('btn-danger fw-bold').addClass('btn-outline-danger');
                    } else {
                        $('#fuSectionUnreg').addClass('d-none');
                        $('#fuSectionCorr').removeClass('d-none');
                        $('#fuModeCorrBtn').removeClass('btn-outline-danger').addClass('btn-danger fw-bold');
                        $('#fuModeUnregBtn').removeClass('btn-warning fw-bold').addClass('btn-outline-warning');
                    }
                    Swal.resetValidationMessage();
                };

                $('#fuModeUnregBtn').on('click', () => switchMode('unregistered'));
                $('#fuModeCorrBtn').on('click', () => switchMode('data_correction'));
                $('#fu_corr_tx_id').on('change', function() {
                    renderCurrentTxCard($(this).val());
                });
                if (preselectTxId) {
                    renderCurrentTxCard(preselectTxId);
                }
            },
            preConfirm: () => {
                if (activeMode === 'data_correction') {
                    const txId = $('#fu_corr_tx_id').val();
                    const vendor = $('#fu_corr_vendor').val().trim();
                    const noPol = $('#fu_corr_nopol').val().trim().toUpperCase().replace(/\s+/g, '');
                    const itemId = $('#fu_corr_item_id').val();
                    const jenis = $('#fu_corr_jenis').val();
                    const targetLocId = $('#fu_corr_target_loc_id').val();
                    const noSpb = $('#fu_corr_no_spb').val().trim().toUpperCase();
                    const qtySpb = $('#fu_corr_qty_spb').val();
                    const notes = $('#fu_corr_notes').val().trim();

                    if (!txId) {
                        Swal.showValidationMessage('Pilih kendaraan aktif yang datanya salah!');
                        return false;
                    }
                    if (!vendor && !noPol && !itemId && !jenis && !targetLocId && !noSpb && qtySpb === '' && !notes) {
                        Swal.showValidationMessage('Isi minimal satu usulan perubahan data atau catatan kesalahan!');
                        return false;
                    }

                    return {
                        follow_up_type: 'data_correction',
                        transaction_id: txId,
                        area: area,
                        corrected_vendor: vendor,
                        corrected_no_pol: noPol,
                        corrected_item_id: itemId,
                        corrected_jenis: jenis,
                        corrected_target_location_id: targetLocId,
                        corrected_no_spb: noSpb,
                        corrected_qty_spb: qtySpb,
                        notes: notes,
                    };
                }

                const nopol = $('#fu_nopol').val().trim().toUpperCase().replace(/\s+/g, '');
                const itemId = $('#fu_item_id').val();
                const jenis = $('#fu_jenis').val();
                const noSpb = $('#fu_no_spb').val().trim().toUpperCase();
                const qtySpb = $('#fu_qty_spb').val();
                const vendor = $('#fu_vendor').val().trim();
                const notes = $('#fu_notes').val().trim();

                if (!nopol) {
                    Swal.showValidationMessage('No. Polisi wajib diisi!');
                    return false;
                }
                if (!itemId) {
                    Swal.showValidationMessage('Pilih item / barang!');
                    return false;
                }
                if (!jenis) {
                    Swal.showValidationMessage('Pilih jenis aktivitas!');
                    return false;
                }

                return {
                    follow_up_type: 'unregistered',
                    no_pol: nopol,
                    item_id: itemId,
                    jenis: jenis,
                    no_spb: noSpb,
                    qty_spb: qtySpb,
                    vendor: vendor,
                    area: area,
                    notes: notes,
                };
            }
        }).then((result) => {
            if (!result.isConfirmed) return;
            const postData = Object.assign({ _token: "{{ csrf_token() }}" }, result.value);

            $.ajax({
                url: "{{ route('vehicle.monitoring.follow_up_timbangan') }}",
                type: 'POST',
                data: postData,
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Terkirim!',
                        text: response.message,
                        timer: 3000,
                        showConfirmButton: false,
                    });
                },
                error: function(xhr) {
                    Swal.fire('Gagal!', xhr.responseJSON?.message || 'Terjadi kesalahan saat mengirim follow up.', 'error');
                }
            });
        });
    };
</script>
