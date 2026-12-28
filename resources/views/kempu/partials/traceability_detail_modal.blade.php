<style>
    :root {
        --km-surface: #ffffff;
        --km-surface-soft: #f8fafc;
        --km-surface-alt: #f1f5f9;
        --km-border: #e2e8f0;
        --km-border-strong: #cbd5e1;
        --km-text: #334155;
        --km-text-strong: #0f172a;
        --km-muted: #64748b;
    }

    [data-layout-mode="dark"],
    [data-bs-theme="dark"] {
        --km-surface: #1e242b;
        --km-surface-soft: #242b33;
        --km-surface-alt: #2b333d;
        --km-border: rgba(255, 255, 255, 0.1);
        --km-border-strong: rgba(255, 255, 255, 0.18);
        --km-text: #cbd5e1;
        --km-text-strong: #f8fafc;
        --km-muted: #94a3b8;
    }

    .km-surface-soft { background: var(--km-surface-soft); }
    .km-text-strong { color: var(--km-text-strong); }
    .km-text-muted { color: var(--km-muted); }

    .reused-track {
        height: 7px;
        border-radius: 99px;
        background: var(--km-surface-alt);
        overflow: hidden;
    }

    .km-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 99px;
        font-size: 10.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    .km-pill-ok { background: rgba(16, 185, 129, .14); color: #047857; border: 1px solid rgba(16, 185, 129, .3); }
    .km-pill-warn { background: rgba(245, 158, 11, .16); color: #b45309; border: 1px solid rgba(245, 158, 11, .35); }
    .km-pill-danger { background: rgba(239, 68, 68, .15); color: #dc2626; border: 1px solid rgba(239, 68, 68, .35); }
    .km-pill-info { background: rgba(14, 165, 233, .14); color: #0284c7; border: 1px solid rgba(14, 165, 233, .3); }
    .km-pill-primary { background: rgba(79, 70, 229, .14); color: #4338ca; border: 1px solid rgba(79, 70, 229, .3); }
    .km-pill-purple { background: rgba(139, 92, 246, .15); color: #6d28d9; border: 1px solid rgba(139, 92, 246, .3); }
    .km-pill-neutral { background: var(--km-surface-alt); color: var(--km-text); border: 1px solid var(--km-border); }

    [data-layout-mode="dark"] .km-pill-ok, [data-bs-theme="dark"] .km-pill-ok { color: #6ee7b7; }
    [data-layout-mode="dark"] .km-pill-warn, [data-bs-theme="dark"] .km-pill-warn { color: #fcd34d; }
    [data-layout-mode="dark"] .km-pill-danger, [data-bs-theme="dark"] .km-pill-danger { color: #fca5a5; }
    [data-layout-mode="dark"] .km-pill-info, [data-bs-theme="dark"] .km-pill-info { color: #7dd3fc; }
    [data-layout-mode="dark"] .km-pill-primary, [data-bs-theme="dark"] .km-pill-primary { color: #a5b4fc; }

    .loc-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
        background: var(--km-surface-alt);
        color: var(--km-text-strong);
        border: 1px solid var(--km-border);
    }

    .loc-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .st-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: 99px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
        line-height: 1.25;
        border: 1px solid transparent;
    }

    .st-pill-release { background: rgba(16, 185, 129, .14); color: #047857; border-color: rgba(16, 185, 129, .34); }
    .st-pill-filled { background: rgba(37, 99, 235, .13); color: #1d4ed8; border-color: rgba(37, 99, 235, .32); }
    .st-pill-draft { background: rgba(245, 158, 11, .14); color: #b45309; border: 1px dashed rgba(217, 119, 6, .65); }
    .st-pill-cuci { background: rgba(20, 184, 166, .14); color: #0f766e; border-color: rgba(20, 184, 166, .35); }
    .st-pill-transit { background: rgba(14, 165, 233, .14); color: #0369a1; border-color: rgba(14, 165, 233, .34); }
    .st-pill-received { background: rgba(99, 102, 241, .14); color: #4338ca; border-color: rgba(99, 102, 241, .34); }
    .st-pill-pending { background: rgba(100, 116, 139, .13); color: #475569; border-color: rgba(100, 116, 139, .32); }
    .st-pill-hold { background: rgba(249, 115, 22, .15); color: #c2410c; border-color: rgba(249, 115, 22, .38); }
    .st-pill-repro { background: rgba(192, 38, 211, .13); color: #a21caf; border-color: rgba(192, 38, 211, .34); }
    .st-pill-repair { background: rgba(202, 138, 4, .16); color: #854d0e; border-color: rgba(202, 138, 4, .38); }
    .st-pill-danger { background: rgba(239, 68, 68, .14); color: #dc2626; border-color: rgba(239, 68, 68, .36); }

    .km-modal .modal-content {
        background: var(--km-surface);
        color: var(--km-text);
        border: 1px solid var(--km-border);
        border-radius: 16px;
        overflow: hidden;
    }

    .km-modal .modal-footer {
        background: var(--km-surface-soft);
        border-top: 1px solid var(--km-border);
    }

    .km-timeline-wrap { position: relative; padding-left: 28px; width: 100%; }
    .km-timeline-wrap::before { content: ''; position: absolute; left: 9px; top: 14px; bottom: 14px; width: 2px; background: var(--km-border-strong); }
    .km-timeline-item { position: relative; width: 100%; padding-bottom: 12px; }
    .km-timeline-item:last-child { padding-bottom: 0; }

    .km-timeline-bullet {
        position: absolute; left: -24px; top: 14px; width: 12px; height: 12px;
        border-radius: 50%; background: #4f46e5; border: 2px solid var(--km-surface);
        box-shadow: 0 0 0 2px rgba(79, 70, 229, .35); z-index: 1;
    }
    .km-timeline-bullet.bullet-danger { background: #ef4444; box-shadow: 0 0 0 2px rgba(239, 68, 68, .35); }
    .km-timeline-bullet.bullet-warn { background: #f59e0b; box-shadow: 0 0 0 2px rgba(245, 158, 11, .35); }
    .km-timeline-bullet.bullet-ok { background: #10b981; box-shadow: 0 0 0 2px rgba(16, 185, 129, .35); }
    .km-timeline-bullet.bullet-info { background: #0ea5e9; box-shadow: 0 0 0 2px rgba(14, 165, 233, .35); }
    .km-timeline-bullet.bullet-hold { background: #f97316; box-shadow: 0 0 0 2px rgba(249, 115, 22, .35); }
    .km-timeline-bullet.bullet-repro { background: #c026d3; box-shadow: 0 0 0 2px rgba(192, 38, 211, .35); }
    .km-timeline-bullet.bullet-neutral { background: #64748b; box-shadow: 0 0 0 2px rgba(100, 116, 139, .35); }

    .km-timeline-card {
        width: 100%; background: var(--km-surface-soft); border: 1px solid var(--km-border);
        border-radius: 12px; padding: 12px 16px;
    }

    .km-timeline-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 8px; padding-bottom: 8px; border-bottom: 1px dashed var(--km-border);
    }

    .km-timeline-badges { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .km-timeline-time { font-size: 11px; font-family: ui-monospace, Menlo, Consolas, monospace; color: var(--km-muted); white-space: nowrap; display: inline-flex; align-items: center; gap: 4px; }
    .km-timeline-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 16px; margin-top: 8px; font-size: 11.5px; color: var(--km-muted); }
    .km-timeline-meta-item { display: inline-flex; align-items: center; gap: 5px; }
    .km-timeline-notes { margin-top: 8px; padding: 7px 11px; border-radius: 8px; background: var(--km-surface); border: 1px solid var(--km-border); border-left: 3px solid var(--km-border-strong); font-size: 11.5px; color: var(--km-muted); }

    .km-timeline-photos { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .km-timeline-photos .mini-thumb { width: 52px; height: 52px; border-radius: 8px; object-fit: cover; cursor: zoom-in; border: 1px solid var(--km-border); }

    .cycle-photo-card { background: var(--km-surface-soft); border: 1px solid var(--km-border); border-radius: 12px; padding: 14px; }
    .modal-photo-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
    @media (max-width: 575.98px) { .modal-photo-grid { grid-template-columns: repeat(2, 1fr); } }

    .modal-photo-box {
        aspect-ratio: 4 / 3; border-radius: 9px; overflow: hidden; border: 1px solid var(--km-border);
        background: var(--km-surface); position: relative; display: flex; flex-direction: column;
        align-items: center; justify-content: center;
    }
    .modal-photo-box.has-img { cursor: zoom-in; }
    .modal-photo-box.has-img img { width: 100%; height: 100%; object-fit: cover; transition: transform .2s ease; }
    .modal-photo-box.has-img:hover img { transform: scale(1.06); }
    .modal-photo-caption { position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(transparent, rgba(0, 0, 0, .72)); color: #fff; font-size: 10px; font-weight: 600; padding: 10px 6px 4px; }

    #modalPhotoLightbox .modal-content { background: #0f172a; color: #f8fafc; border: 1px solid rgba(255, 255, 255, .12); }
    #lightboxImage { max-height: 72vh; max-width: 100%; object-fit: contain; border-radius: 8px; }
</style>

{{-- ===================== MODAL: TRACEABILITY, MULTI-CYCLE PHOTOS & TIMELINE ===================== --}}
<div class="modal fade km-modal" id="modalTraceabilityHistory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-primary text-white py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center"
                        style="width:36px; height:36px; background:rgba(255,255,255,.18)">
                        <i class="ri-route-line fs-18"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0">Detail Traceability &amp; Dokumentasi Kempu</h5>
                        <span class="fs-12 text-white-50" id="modalHistorySubtitle">ID Kempu: -</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-lg-4">
                {{-- Quick Profile Card --}}
                <div class="p-3 rounded-3 km-surface-soft border mb-3">
                    <div class="row g-3 align-items-center">
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 km-text-muted text-uppercase fw-semibold">ID Kempu &amp; RFID</div>
                            <div class="d-flex align-items-center gap-1 mt-1">
                                <span class="fw-bold fs-15 km-text-strong font-monospace" id="modalKempuId">-</span>
                                <span id="modalKempuFormatBadge"></span>
                            </div>
                            <div class="fs-11 km-text-muted mt-1" id="modalKempuRfid">RFID: -</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 km-text-muted text-uppercase fw-semibold">Lokasi &amp; Status</div>
                            <div class="mt-1" id="modalKempuLocBadge">-</div>
                            <div class="fs-11 km-text-muted mt-1" id="modalKempuStatus">-</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 km-text-muted text-uppercase fw-semibold">Siklus Reused</div>
                            <div class="fw-bold fs-14 km-text-strong mt-1" id="modalKempuReused">0 / 21x</div>
                            <div class="reused-track mt-1">
                                <div class="h-100 bg-success" id="modalReusedProgress" style="width:0%"></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="fs-11 km-text-muted text-uppercase fw-semibold">Fisik &amp; Tag</div>
                            <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                <span id="modalKempuCond"></span>
                                <span id="modalKempuTags" class="d-inline-flex gap-1"></span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 pt-2 mt-2 border-top fs-12 km-text-muted">
                        <span><i class="ri-file-list-3-line text-primary me-1"></i>No. SPB: <strong class="km-text-strong" id="modalKempuSpb">-</strong></span>
                        <span><i class="ri-shopping-bag-3-line text-info me-1"></i>No. PO Terakhir: <strong class="km-text-strong" id="modalKempuPo">-</strong></span>
                        <span><i class="ri-calendar-line text-success me-1"></i>Tgl GR: <strong class="km-text-strong" id="modalKempuGrDate">-</strong></span>
                    </div>
                </div>

                {{-- Tabs inside Modal --}}
                <ul class="nav nav-pills gap-2 mb-3" id="modalTraceTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1 px-3 fs-12 fw-semibold" id="tabPhotosBtn"
                            data-bs-toggle="pill" data-bs-target="#tabPhotosPane" type="button" role="tab">
                            <i class="ri-image-2-line me-1"></i>Dokumentasi Foto per Siklus <span
                                class="badge bg-dark bg-opacity-25 text-reset ms-1" id="modalCycleCountBadge">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3 fs-12 fw-semibold" id="tabTimelineBtn"
                            data-bs-toggle="pill" data-bs-target="#tabTimelinePane" type="button" role="tab">
                            <i class="ri-history-line me-1"></i>Timeline Audit Trail <span
                                class="badge bg-dark bg-opacity-25 text-reset ms-1" id="modalHistoryCountBadge">0</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabPhotosPane" role="tabpanel">
                        <div id="modalCyclesContainer">
                            <div class="text-center py-4 km-text-muted">Memuat dokumentasi foto...</div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="tabTimelinePane" role="tabpanel">
                        <div class="km-timeline-wrap" id="modalTimelineContainer">
                            <div class="text-center py-4 km-text-muted">Memuat riwayat pergerakan...</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-2 d-flex justify-content-between align-items-center">
                <div>
                    @can('permission', 'kempu-edit-data')
                    <button type="button" class="btn btn-sm btn-warning fw-semibold d-none" id="btnOpenEditFromDetail">
                        <i class="ri-edit-box-line me-1"></i>Edit Data
                    </button>
                    @endcan
                </div>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ===================== MODAL: FULL-SCREEN PHOTO LIGHTBOX ===================== --}}
<div class="modal fade" id="modalPhotoLightbox" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header border-bottom border-secondary border-opacity-25 py-2 px-3">
                <div>
                    <h6 class="modal-title text-white fw-bold mb-0" id="lightboxTitle">Dokumentasi Foto</h6>
                    <small class="text-white-50" id="lightboxSubtitle">-</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-secondary" id="lightboxCounter">1 / 1</span>
                    <a href="#" target="_blank" id="lightboxOpenOriginal" class="btn btn-xs btn-outline-light py-1 px-2 fs-11">
                        <i class="ri-external-link-line me-1"></i>Buka Asli
                    </a>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body text-center p-3 position-relative" style="min-height: 360px;">
                <button type="button" id="btnLightboxPrev"
                    class="btn btn-dark bg-opacity-75 position-absolute top-50 start-0 translate-middle-y ms-2 rounded-circle"
                    style="width:40px; height:40px; z-index:5;">
                    <i class="ri-arrow-left-s-line fs-20"></i>
                </button>
                <img id="lightboxImage" src="" alt="Foto Dokumentasi Kempu">
                <button type="button" id="btnLightboxNext"
                    class="btn btn-dark bg-opacity-75 position-absolute top-50 end-0 translate-middle-y me-2 rounded-circle"
                    style="width:40px; height:40px; z-index:5;">
                    <i class="ri-arrow-right-s-line fs-20"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.__kempuTraceModalInitialized) return;
    window.__kempuTraceModalInitialized = true;

    const HISTORY_BASE_URL = "{{ url('/api/kempu/dashboard/history') }}";
    const modalState = {
        photoGalleryRegistry: {},
        lightboxList: [],
        lightboxIndex: 0,
        currentKempuId: null,
    };

    const LOCATION_LABELS = {
        'WPM': 'Warehouse PM',
        'QC_PM': 'QC PM',
        'PRODUKSI': 'Produksi',
        'QC_PROSES': 'QC Proses',
        'WFG': 'Warehouse FG',
        'WAREHOUSE_PAS': 'Warehouse PAS',
        'PAS': 'Warehouse PAS',
        'ENGINEERING_WORKSHOP': 'ENG Workshop',
        'ENG': 'ENG Workshop',
        'IN_TRANSIT': 'In Transit',
        'SCRAP': 'Scrap / Afkir',
        'PRODUKSI_FORCE': 'Produksi (Force)',
        'QC_FORCE': 'QC (Force)',
        'DATA_EDIT': 'Edit Data',
    };

    const LOCATION_DOT_COLORS = {
        'WPM': '#4f46e5', 'QC_PM': '#f59e0b', 'PRODUKSI': '#0ea5e9',
        'QC_PROSES': '#f97316', 'WFG': '#10b981', 'WAREHOUSE_PAS': '#8b5cf6',
        'PAS': '#8b5cf6', 'ENGINEERING_WORKSHOP': '#64748b', 'ENG': '#64748b',
        'IN_TRANSIT': '#06b6d4', 'SCRAP': '#ef4444', 'PRODUKSI_FORCE': '#ef4444', 'QC_FORCE': '#ef4444',
        'DATA_EDIT': '#f59e0b',
    };

    const STATUS_BADGE_MAP = {
        'REGISTERED': { cls: 'st-pill-pending', icon: 'ri-file-add-line' },
        'GR_COMPLETED': { cls: 'st-pill-pending', icon: 'ri-checkbox-indeterminate-line' },
        'QC_PM_PENDING': { cls: 'st-pill-pending', icon: 'ri-time-line' },
        'QC_PRE_CUCI_PENDING': { cls: 'st-pill-pending', icon: 'ri-time-line' },
        'QC_AFTER_FILLING_PENDING': { cls: 'st-pill-pending', icon: 'ri-time-line' },
        'WPM_TRANSFER_OUT_TO_PROD': { cls: 'st-pill-transit', icon: 'ri-truck-line' },
        'PROD_TRANSFER_OUT_TO_WFG': { cls: 'st-pill-transit', icon: 'ri-truck-line' },
        'WFG_TRANSFER_OUT_TO_PAS': { cls: 'st-pill-transit', icon: 'ri-truck-line' },
        'PAS_TRANSFER_OUT_TO_BAS': { cls: 'st-pill-transit', icon: 'ri-truck-line' },
        'WPM_TRANSFER_IN_FROM_PAS': { cls: 'st-pill-received', icon: 'ri-inbox-archive-line' },
        'PROD_TRANSFER_IN_FROM_WPM': { cls: 'st-pill-received', icon: 'ri-inbox-archive-line' },
        'WFG_TRANSFER_IN_FROM_PROD': { cls: 'st-pill-received', icon: 'ri-inbox-archive-line' },
        'PAS_TRANSFER_IN_FROM_BAS': { cls: 'st-pill-received', icon: 'ri-inbox-archive-line' },
        'PROD_CUCI_KEMPU': { cls: 'st-pill-cuci', icon: 'ri-water-flash-line' },
        'PROD_FILLING_DRAFT': { cls: 'st-pill-draft', icon: 'ri-draft-line' },
        'PROD_FILLING_KEMPU': { cls: 'st-pill-filled', icon: 'ri-drop-line' },
        'QC_PM_RELEASE': { cls: 'st-pill-release', icon: 'ri-checkbox-circle-line' },
        'QC_PRE_CUCI_RELEASE': { cls: 'st-pill-release', icon: 'ri-checkbox-circle-line' },
        'QC_AFTER_FILLING_RELEASE': { cls: 'st-pill-release', icon: 'ri-shield-check-line' },
        'QC_PM_HOLD': { cls: 'st-pill-hold', icon: 'ri-pause-circle-line' },
        'QC_PRE_CUCI_HOLD': { cls: 'st-pill-hold', icon: 'ri-pause-circle-line' },
        'QC_AFTER_FILLING_HOLD': { cls: 'st-pill-hold', icon: 'ri-pause-circle-line' },
        'QC_AFTER_FILLING_REPRO': { cls: 'st-pill-repro', icon: 'ri-loop-left-line' },
        'PROD_REPRO_KEMPU': { cls: 'st-pill-repro', icon: 'ri-loop-left-line' },
        'WFG_RETUR_FROM_PAS': { cls: 'st-pill-repro', icon: 'ri-arrow-go-back-line' },
        'PROD_TRANSFER_IN_FROM_WFG': { cls: 'st-pill-repro', icon: 'ri-arrow-go-back-line' },
        'ENG_REPAIR': { cls: 'st-pill-repair', icon: 'ri-tools-line' },
        'QC_AFTER_FILLING_REJECT': { cls: 'st-pill-danger', icon: 'ri-close-circle-line' },
        'WFG_REJECT_FROM_PROD': { cls: 'st-pill-danger', icon: 'ri-close-circle-line' },
        'ENG_SCRAP_PRODUKSI': { cls: 'st-pill-danger', icon: 'ri-delete-bin-line' },
        'SCRAPPED': { cls: 'st-pill-danger', icon: 'ri-forbid-line' },
    };

    function esc(str) {
        if (str === null || str === undefined) return '-';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function renderLocationTag(locKey, customLabel) {
        const key = (locKey || '').toString().toUpperCase().trim();
        const label = customLabel || LOCATION_LABELS[key] || (locKey || '-');
        const dotColor = LOCATION_DOT_COLORS[key] || '#94a3b8';
        return `<span class="loc-tag"><span class="loc-dot" style="background:${dotColor}"></span>${esc(label)}</span>`;
    }

    function renderStatusBadge(statusCode, statusLabel) {
        const code = (statusCode || '').toString().toUpperCase().trim();
        const text = statusLabel || (typeof normalizeKempuStatus === 'function' ? normalizeKempuStatus(statusCode) : statusCode) || '-';
        let cfg = STATUS_BADGE_MAP[code] || { cls: 'st-pill-pending', icon: 'ri-information-line' };
        return `<span class="st-pill ${cfg.cls}"><i class="${cfg.icon}"></i>${esc(text)}</span>`;
    }

    function getActionBadgeConfig(actionText, actionResult) {
        const act = (actionText || '').toString().toUpperCase().trim();
        const res = (actionResult || '').toString().toUpperCase().trim();
        if (act.includes('DRAFT') || res === 'DRAFT') return { cls: 'st-pill-draft', icon: 'ri-draft-line' };
        if (act.includes('EXPIRED') || res === 'EXPIRED_CUCI') return { cls: 'st-pill-hold', icon: 'ri-time-line' };
        if (act.includes('SCRAP') || act.includes('NONAKTIF') || ['SCRAPPED', 'BA_SCRAP', 'TIDAK_BISA_REPAIR'].includes(res)) return { cls: 'st-pill-danger', icon: 'ri-forbid-line' };
        if (act.includes('REPRO') || res === 'REPRO' || res === 'REPRO_COMPLETED') return { cls: 'st-pill-repro', icon: 'ri-loop-left-line' };
        if (act.includes('REJECT') || res === 'NOT_OK' || res === 'REJECT') return { cls: 'st-pill-danger', icon: 'ri-close-circle-line' };
        if (act.includes('HOLD') || res === 'HOLD') return { cls: 'st-pill-hold', icon: 'ri-pause-circle-line' };
        if (act.includes('REPAIR') || res === 'BISA_REPAIR') return { cls: 'st-pill-repair', icon: 'ri-tools-line' };
        if (act.includes('LOLOS') || act.includes('RELEASE') || act.includes('PASSED') || ['RELEASE', 'PASSED', 'RESTORED'].includes(res)) return { cls: 'st-pill-release', icon: 'ri-shield-check-line' };
        if (act.includes('CUCI')) return { cls: 'st-pill-cuci', icon: 'ri-water-flash-line' };
        if (act.includes('FILLING')) return { cls: 'st-pill-filled', icon: 'ri-drop-line' };
        if (act.includes('RETUR')) return { cls: 'st-pill-repro', icon: 'ri-arrow-go-back-line' };
        if (act.includes('TRANSFER OUT') || act.includes('TRANSIT') || res === 'TRANSFERRED') return { cls: 'st-pill-transit', icon: 'ri-truck-line' };
        if (act.includes('TRANSFER IN') || act.includes('DITERIMA') || res === 'RECEIVED') return { cls: 'st-pill-received', icon: 'ri-inbox-archive-line' };
        if (['OK', 'SUCCESS'].includes(res)) return { cls: 'st-pill-release', icon: 'ri-checkbox-circle-line' };
        return { cls: 'st-pill-pending', icon: 'ri-history-line' };
    }

    function renderActionBadge(actionText, actionResult) {
        const text = actionText || '-';
        const cfg = getActionBadgeConfig(text, actionResult);
        return `<span class="st-pill ${cfg.cls}"><i class="${cfg.icon}"></i>${esc(text)}</span>`;
    }

    function renderActionResultBadge(actionResult) {
        const code = (actionResult || '').toString().toUpperCase().trim();
        const map = {
            'OK': { cls: 'st-pill-release', icon: 'ri-checkbox-circle-line', label: 'OK' },
            'RELEASE': { cls: 'st-pill-release', icon: 'ri-shield-check-line', label: 'RELEASE' },
            'PASSED': { cls: 'st-pill-release', icon: 'ri-checkbox-circle-line', label: 'PASSED' },
            'SUCCESS': { cls: 'st-pill-release', icon: 'ri-checkbox-circle-line', label: 'SUCCESS' },
            'DRAFT': { cls: 'st-pill-draft', icon: 'ri-draft-line', label: 'DRAFT' },
            'RECEIVED': { cls: 'st-pill-received', icon: 'ri-inbox-archive-line', label: 'RECEIVED' },
            'TRANSFERRED': { cls: 'st-pill-transit', icon: 'ri-truck-line', label: 'TRANSFERRED' },
            'HOLD': { cls: 'st-pill-hold', icon: 'ri-pause-circle-line', label: 'HOLD' },
            'REPRO': { cls: 'st-pill-repro', icon: 'ri-loop-left-line', label: 'REPRO' },
            'UPDATED': { cls: 'st-pill-draft', icon: 'ri-edit-box-line', label: 'UPDATED' },
            'NOT_OK': { cls: 'st-pill-danger', icon: 'ri-close-circle-line', label: 'NOT OK' },
            'REJECT': { cls: 'st-pill-danger', icon: 'ri-close-circle-line', label: 'REJECT' },
            'SCRAPPED': { cls: 'st-pill-danger', icon: 'ri-forbid-line', label: 'SCRAPPED' },
        };
        const cfg = map[code] || { cls: 'st-pill-pending', icon: 'ri-information-line', label: actionResult || '-' };
        return `<span class="st-pill ${cfg.cls}"><i class="${cfg.icon}"></i>${esc(cfg.label)}</span>`;
    }

    function getResultBulletClass(actionResult, isForce) {
        if (isForce) return 'bullet-danger';
        const code = (actionResult || '').toString().toUpperCase().trim();
        if (['OK', 'RELEASE', 'PASSED', 'SUCCESS', 'RESTORED', 'REPRO_COMPLETED'].includes(code)) return 'bullet-ok';
        if (['DRAFT', 'BISA_REPAIR', 'UPDATED'].includes(code)) return 'bullet-warn';
        if (['HOLD', 'EXPIRED_CUCI'].includes(code)) return 'bullet-hold';
        if (code === 'REPRO') return 'bullet-repro';
        if (['TRANSFERRED', 'RECEIVED'].includes(code)) return 'bullet-info';
        if (['REGISTERED'].includes(code)) return 'bullet-neutral';
        return 'bullet-danger';
    }

    function openLightbox(galleryKey, startIdx) {
        const list = modalState.photoGalleryRegistry[galleryKey] || [];
        if (!list.length) return;
        modalState.lightboxList = list;
        modalState.lightboxIndex = Math.max(0, Math.min(startIdx || 0, list.length - 1));
        renderLightboxFrame();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPhotoLightbox')).show();
    }

    function renderLightboxFrame() {
        const item = modalState.lightboxList[modalState.lightboxIndex];
        if (!item) return;
        $('#lightboxImage').attr('src', item.url);
        $('#lightboxTitle').text(item.title || 'Dokumentasi Foto');
        $('#lightboxSubtitle').text(item.subtitle || '');
        $('#lightboxCounter').text((modalState.lightboxIndex + 1) + ' / ' + modalState.lightboxList.length);
        $('#lightboxOpenOriginal').attr('href', item.url);
        $('#btnLightboxPrev, #btnLightboxNext').toggle(modalState.lightboxList.length > 1);
    }

    function stepLightbox(dir) {
        if (modalState.lightboxList.length <= 1) return;
        modalState.lightboxIndex = (modalState.lightboxIndex + dir + modalState.lightboxList.length) % modalState.lightboxList.length;
        renderLightboxFrame();
    }

    window.openKempuTraceabilityModal = function(idKempu) {
        if (!idKempu) return;

        modalState.currentKempuId = null;
        $('#btnOpenEditFromDetail').addClass('d-none');

        $('#modalHistorySubtitle').text('Memuat ID / RFID / PO: ' + idKempu);
        $('#modalCyclesContainer').html('<div class="text-center py-4 km-text-muted"><i class="ri-loader-4-line ri-spin fs-22 d-block mb-1"></i>Memuat dokumentasi foto siklus...</div>');
        $('#modalTimelineContainer').html('<div class="text-center py-4 km-text-muted"><i class="ri-loader-4-line ri-spin fs-22 d-block mb-1"></i>Memuat riwayat jejak kempu...</div>');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTraceabilityHistory')).show();

        $.get(HISTORY_BASE_URL + '/' + encodeURIComponent(idKempu))
            .done(function(res) {
                if (!res.status || !res.kempu) return;
                const k = res.kempu;
                const cycles = res.cycle_fillings || [];
                const histories = res.histories || [];

                modalState.currentKempuId = k.id_kempu;
                $('#btnOpenEditFromDetail').removeClass('d-none');

                $('#modalHistorySubtitle').text('ID Kempu: ' + k.id_kempu + ' • Update terakhir: ' + k.last_scanned_at);
                $('#modalKempuId').text(k.id_kempu);
                $('#modalKempuFormatBadge').html(k.is_old_kempu ? '<span class="km-pill km-pill-warn">FORMAT LAMA</span>' : '<span class="km-pill km-pill-primary">STANDAR</span>');
                $('#modalKempuRfid').text('RFID: ' + k.rfid);
                $('#modalKempuSpb').text(k.no_spb);
                $('#modalKempuPo').text(k.no_po);
                $('#modalKempuGrDate').text(k.gr_date);

                const locLabel = LOCATION_LABELS[k.current_location] || k.current_location;
                $('#modalKempuLocBadge').html(renderLocationTag(k.current_location, locLabel));
                $('#modalKempuStatus').html(renderStatusBadge(k.current_status, k.status_label));

                const pct = Math.min(100, Math.round((k.reused_count / Math.max(1, k.max_reused)) * 100));
                $('#modalKempuReused').text(k.reused_count + ' / ' + k.max_reused + 'x (' + pct + '%)');
                $('#modalReusedProgress').css('width', pct + '%').removeClass('bg-success bg-warning bg-danger')
                    .addClass(k.reused_count >= 21 ? 'bg-danger' : (k.reused_count >= 18 ? 'bg-warning' : 'bg-success'));

                $('#modalKempuCond').html(k.condition === 'OK' ? '<span class="km-pill km-pill-ok">Fisik OK</span>' : '<span class="km-pill km-pill-danger">NOT OK</span>');
                $('#modalKempuTags').html(
                    (k.has_barcode ? '<span class="km-pill km-pill-ok">✓ BC</span>' : '<span class="km-pill km-pill-danger">✗ BC</span>') +
                    (k.has_rfid ? '<span class="km-pill km-pill-ok">✓ RF</span>' : '<span class="km-pill km-pill-danger">✗ RF</span>') +
                    (k.has_nti ? '<span class="km-pill km-pill-ok">✓ NTI</span>' : '<span class="km-pill km-pill-danger">✗ NTI</span>')
                );

                $('#modalCycleCountBadge').text(cycles.length);
                $('#modalHistoryCountBadge').text(histories.length);

                if (!cycles.length) {
                    $('#modalCyclesContainer').html(`
                        <div class="text-center py-4 km-surface-soft rounded-3 border border-dashed km-text-muted">
                            <i class="ri-camera-off-line fs-28 d-block mb-1 opacity-50"></i>
                            <div class="fw-semibold km-text-strong fs-13">Belum ada dokumentasi foto filling pada kempu ini</div>
                            <small>Foto Before (4) &amp; After (4) akan tersimpan per siklus setelah proses Filling Produksi.</small>
                        </div>
                    `);
                    bootstrap.Tab.getOrCreateInstance(document.getElementById('tabTimelineBtn')).show();
                } else {
                    bootstrap.Tab.getOrCreateInstance(document.getElementById('tabPhotosBtn')).show();
                    let cHtml = '<div class="d-flex flex-column gap-3">';
                    cycles.forEach(function(cy, cIdx) {
                        const ph = cy.photos || {};
                        const gKey = 'modal_cycle_' + k.id + '_' + cIdx;
                        const flatList = (ph.photos_list || []).map(p => ({
                            url: p.url,
                            title: k.id_kempu + ' — ' + p.label,
                            subtitle: 'Siklus #' + cy.reused_count + 'x • PO: ' + cy.no_po + ' • ' + cy.operator + ' (' + cy.filled_at + ')',
                        }));
                        modalState.photoGalleryRegistry[gKey] = flatList;

                        const buildModalSlots = function(groupObj, prefix, labelText) {
                            let s = '';
                            for (let i = 1; i <= 4; i++) {
                                const url = groupObj ? groupObj[prefix + i] : null;
                                if (url) {
                                    const idx = flatList.findIndex(x => x.url === url);
                                    s += `<div class="modal-photo-box has-img btn-open-lightbox" data-gallery="${gKey}" data-index="${idx >= 0 ? idx : 0}"><img src="${esc(url)}" loading="lazy" alt="${labelText} ${i}"><div class="modal-photo-caption">${labelText} ${i}</div></div>`;
                                } else {
                                    s += `<div class="modal-photo-box border-dashed km-text-muted"><i class="ri-camera-off-line fs-18 opacity-50"></i><span style="font-size:10px">${labelText} ${i} Kosong</span></div>`;
                                }
                            }
                            return s;
                        };

                        const stBadge = cy.is_draft
                            ? '<span class="km-pill km-pill-warn"><i class="ri-draft-line"></i>DRAFT (' + (ph.total_count || 0) + '/8)</span>'
                            : '<span class="km-pill km-pill-ok"><i class="ri-checkbox-circle-line"></i>LENGKAP 8/8</span>';

                        cHtml += `
                            <div class="cycle-photo-card">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="km-pill km-pill-primary fs-11">Siklus #${cy.reused_count}x</span>
                                        <span class="fs-12">No. PO: <strong class="km-text-strong">${esc(cy.no_po)}</strong></span>
                                        ${stBadge}
                                    </div>
                                    <div class="fs-11 km-text-muted"><i class="ri-user-line me-1"></i>${esc(cy.operator)} &bull; <i class="ri-time-line me-1"></i>${esc(cy.filled_at)}</div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-lg-6">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fs-11 fw-bold text-info text-uppercase"><i class="ri-camera-line me-1"></i>Foto Before Filling</span>
                                            <span class="km-pill km-pill-info">${ph.before_count || 0} / 4</span>
                                        </div>
                                        <div class="modal-photo-grid">${buildModalSlots(ph.before, 'foto_before_', 'Before')}</div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fs-11 fw-bold text-success text-uppercase"><i class="ri-camera-3-line me-1"></i>Foto After Filling</span>
                                            <span class="km-pill km-pill-ok">${ph.after_count || 0} / 4</span>
                                        </div>
                                        <div class="modal-photo-grid">${buildModalSlots(ph.after, 'foto_after_', 'After')}</div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    cHtml += '</div>';
                    $('#modalCyclesContainer').html(cHtml);
                }

                if (!histories.length) {
                    $('#modalTimelineContainer').html('<div class="text-center py-4 km-text-muted fs-12">Belum ada riwayat pergerakan tercatat.</div>');
                } else {
                    let tHtml = '';
                    histories.forEach(function(h) {
                        let hPhotosHtml = '';
                        if (h.photos && h.photos.length) {
                            const gKey = 'hist_' + h.id;
                            modalState.photoGalleryRegistry[gKey] = h.photos.map(p => ({
                                url: p.url,
                                title: k.id_kempu + ' — ' + p.label,
                                subtitle: h.action + ' • ' + h.operator_display_name + ' (' + h.created_at + ')',
                            }));
                            hPhotosHtml = '<div class="km-timeline-photos">';
                            h.photos.forEach((p, pi) => {
                                hPhotosHtml += `<img src="${esc(p.url)}" class="mini-thumb btn-open-lightbox" data-gallery="${gKey}" data-index="${pi}" loading="lazy" title="${esc(p.label)}">`;
                            });
                            hPhotosHtml += '</div>';
                        }

                        let editDiffHtml = '';
                        if (h.edit_changes && h.edit_changes.length) {
                            let rowsHtml = '';
                            h.edit_changes.forEach(c => {
                                rowsHtml += `<tr>
                                    <td class="py-1 px-2 fw-semibold">${esc(c.label || c.field)}</td>
                                    <td class="py-1 px-2 text-danger text-decoration-line-through font-monospace">${esc(c.old)}</td>
                                    <td class="py-1 px-2 text-success fw-semibold font-monospace">${esc(c.new)}</td>
                                </tr>`;
                            });
                            editDiffHtml = `
                                <div class="mt-2 p-2 rounded border bg-warning bg-opacity-10">
                                    ${h.edit_reason ? `<div class="fs-11 mb-1"><strong>Alasan Edit:</strong> ${esc(h.edit_reason)}</div>` : ''}
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-0 fs-11 bg-body">
                                            <thead><tr class="table-light"><th>Field</th><th>Nilai Lama</th><th>Nilai Baru</th></tr></thead>
                                            <tbody>${rowsHtml}</tbody>
                                        </table>
                                    </div>
                                </div>
                            `;
                        }

                        tHtml += `
                            <div class="km-timeline-item">
                                <div class="km-timeline-bullet ${getResultBulletClass(h.action_result, h.is_force)}"></div>
                                <div class="km-timeline-card">
                                    <div class="km-timeline-head">
                                        <div class="km-timeline-badges">
                                            ${renderLocationTag(h.stage)}
                                            ${renderActionBadge(h.action, h.action_result)}
                                            ${h.is_force ? '<span class="km-pill km-pill-danger"><i class="ri-shield-flash-line"></i>FORCE</span>' : ''}
                                            ${h.is_data_edit ? '<span class="km-pill km-pill-warn"><i class="ri-edit-box-line"></i>EDIT DATA</span>' : ''}
                                            ${renderActionResultBadge(h.action_result)}
                                        </div>
                                        <span class="km-timeline-time"><i class="ri-time-line"></i>${esc(h.created_at)}</span>
                                    </div>
                                    <div class="km-timeline-meta">
                                        <span class="km-timeline-meta-item"><i class="ri-route-line text-primary"></i><span>Rute: <strong class="km-text-strong">${esc(h.from_location)}</strong> <i class="ri-arrow-right-line mx-1"></i> <strong class="km-text-strong">${esc(h.to_location)}</strong></span></span>
                                        <span class="km-timeline-meta-item"><i class="ri-user-3-line text-info"></i><span>Operator: <strong class="km-text-strong">${esc(h.operator_display_name)}</strong></span></span>
                                        <span class="km-timeline-meta-item"><i class="ri-refresh-line text-success"></i><span>Siklus: <strong class="km-text-strong">${h.reused_count}x</strong></span></span>
                                        ${h.no_po ? '<span class="km-timeline-meta-item"><i class="ri-shopping-bag-3-line text-warning"></i><span>PO: <strong class="km-text-strong font-monospace">' + esc(h.no_po) + '</strong></span></span>' : ''}
                                    </div>
                                    ${editDiffHtml || (h.notes ? '<div class="km-timeline-notes"><i class="ri-sticky-note-line me-1"></i>' + esc(h.notes) + '</div>' : '')}
                                    ${hPhotosHtml}
                                </div>
                            </div>
                        `;
                    });
                    $('#modalTimelineContainer').html(tHtml);
                }
            })
            .fail(function(xhr) {
                const msg = xhr.responseJSON?.message || ('Kempu "' + idKempu + '" tidak ditemukan.');
                $('#modalCyclesContainer, #modalTimelineContainer').html(`<div class="text-center py-4 text-danger"><i class="ri-error-warning-line fs-24 d-block mb-1"></i><div class="fs-13 fw-semibold">${esc(msg)}</div></div>`);
            });
    };

    $(document).on('click', '.btn-view-history', function() {
        window.openKempuTraceabilityModal($(this).data('id'));
    });

    $(document).on('click', '#btnOpenEditFromDetail', function() {
        if (!modalState.currentKempuId || typeof window.openKempuEditModal !== 'function') return;
        window.openKempuEditModal(modalState.currentKempuId, function() {
            window.openKempuTraceabilityModal(modalState.currentKempuId);
        });
    });

    $(document).on('click', '.btn-open-lightbox', function(e) {
        e.stopPropagation();
        openLightbox($(this).data('gallery'), parseInt($(this).data('index'), 10) || 0);
    });

    $(document).on('click', '#btnLightboxPrev', () => stepLightbox(-1));
    $(document).on('click', '#btnLightboxNext', () => stepLightbox(1));

    $(document).on('keydown', function(e) {
        if ($('#modalPhotoLightbox').hasClass('show')) {
            if (e.key === 'ArrowLeft') stepLightbox(-1);
            else if (e.key === 'ArrowRight') stepLightbox(1);
        }
    });
})();
</script>
@include('kempu.partials.edit_data_modal')
