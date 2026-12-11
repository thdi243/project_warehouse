{{-- Modal Daftar Kempu Gantung / Pending per Stasiun Scan --}}
<div class="modal fade" id="modalPendingStation" tabindex="-1" aria-labelledby="modalPendingStationLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-bottom py-3">
                <div>
                    <h5 class="modal-title fw-bold text-body mb-0" id="modalPendingStationLabel">
                        <i class="ri-list-check-2 text-primary me-1"></i>
                        Kempu Pending — <span id="pendingModalStationTitle">-</span>
                    </h5>
                    <small class="text-muted">Daftar ID Kempu yang saat ini menggantung / menunggu proses di stasiun ini</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <span class="badge bg-primary-subtle text-primary fs-12 px-3 py-2 rounded-pill" id="pendingModalCountBadge">
                        0 kempu
                    </span>
                    <div class="input-group input-group-sm" style="max-width: 280px;">
                        <span class="input-group-text bg-light"><i class="ri-search-line"></i></span>
                        <input type="text" id="pendingModalSearch" class="form-control" placeholder="Cari ID Kempu / No. PO / Status...">
                    </div>
                </div>

                <div class="table-responsive border rounded" style="max-height: 400px;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top fs-12">
                            <tr>
                                <th class="ps-3" style="width: 45px;">No</th>
                                <th>ID Kempu</th>
                                <th>Status</th>
                                <th class="text-center">Reused</th>
                                <th>No. PO / SPB</th>
                                <th>Update Terakhir</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="pendingModalTbody" class="fs-12">
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Tidak ada data.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2 justify-content-between">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="pendingModalScannerLink" class="btn btn-sm btn-primary fw-semibold">
                    <i class="ri-qr-scan-2-line me-1"></i> Buka Scanner Stasiun Ini
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        let currentPendingItems = [];

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderPendingModalRows(keyword = '') {
            const tbody = document.getElementById('pendingModalTbody');
            if (!tbody) return;

            const q = keyword.trim().toLowerCase();
            const filtered = q
                ? currentPendingItems.filter(item =>
                    String(item.id_kempu || '').toLowerCase().includes(q) ||
                    String(item.rfid || '').toLowerCase().includes(q) ||
                    String(item.no_po || '').toLowerCase().includes(q) ||
                    String(item.status_label || item.current_status || '').toLowerCase().includes(q)
                )
                : currentPendingItems;

            if (!filtered.length) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">
                    ${currentPendingItems.length ? 'Tidak ada ID Kempu yang cocok dengan pencarian.' : 'Tidak ada kempu pending di stasiun ini.'}
                </td></tr>`;
                return;
            }

            tbody.innerHTML = filtered.map((item, idx) => {
                const reused = Number(item.reused_count || 0);
                const reusedClass = reused >= 21 ? 'bg-danger' : (reused >= 18 ? 'bg-warning text-dark' : 'bg-secondary-subtle text-body');
                return `<tr>
                    <td class="ps-3 text-muted">${idx + 1}</td>
                    <td>
                        <span class="fw-bold font-monospace text-primary">${escapeHtml(item.id_kempu)}</span>
                        ${item.rfid ? `<div class="text-muted fs-10 font-monospace">RFID: ${escapeHtml(item.rfid)}</div>` : ''}
                    </td>
                    <td>
                        <span class="badge bg-info-subtle text-info">${escapeHtml(item.status_label || item.current_status || '-')}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge ${reusedClass}">${reused}/21x</span>
                    </td>
                    <td class="font-monospace">${escapeHtml(item.no_po || '-')}</td>
                    <td>
                        <div>${escapeHtml(item.updated_at || '-')}</div>
                        <small class="text-muted">${escapeHtml(item.updated_ago || '')}</small>
                    </td>
                    <td class="text-end pe-3">
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-copy-kempu-id" data-id="${escapeHtml(item.id_kempu)}" title="Salin ID Kempu">
                            <i class="ri-file-copy-line"></i> Salin
                        </button>
                    </td>
                </tr>`;
            }).join('');
        }

        window.openPendingStationModal = function(title, scannerUrl, items) {
            currentPendingItems = Array.isArray(items) ? items : [];
            const titleEl = document.getElementById('pendingModalStationTitle');
            const badgeEl = document.getElementById('pendingModalCountBadge');
            const linkEl  = document.getElementById('pendingModalScannerLink');
            const searchEl = document.getElementById('pendingModalSearch');

            if (titleEl) titleEl.textContent = title || '-';
            if (badgeEl) badgeEl.textContent = `${currentPendingItems.length} kempu`;
            if (linkEl) {
                linkEl.href = scannerUrl || '#';
                linkEl.classList.toggle('d-none', !scannerUrl);
            }
            if (searchEl) searchEl.value = '';

            renderPendingModalRows('');

            const modalEl = document.getElementById('modalPendingStation');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else if (window.jQuery) {
                $('#modalPendingStation').modal('show');
            }
        };

        document.addEventListener('input', function(e) {
            if (e.target && e.target.id === 'pendingModalSearch') {
                renderPendingModalRows(e.target.value);
            }
        });

        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-copy-kempu-id');
            if (!btn) return;
            const id = btn.getAttribute('data-id') || '';
            if (!id) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(id);
            }
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<i class="ri-check-line text-success"></i> Tersalin';
            setTimeout(() => { btn.innerHTML = origHtml; }, 1200);
        });
    })();
</script>
