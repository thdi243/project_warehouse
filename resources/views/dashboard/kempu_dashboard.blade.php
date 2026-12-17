<!DOCTYPE html>
<html lang="id" data-layout-mode="dark">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="ie=edge">
        <title>Monitoring &amp; Traceability Kempu — PT BAS</title>

        <link rel="shortcut icon" href="{{ asset('assets/images/logo/kecap.png') }}">

        {{-- Restore theme early (default: dark untuk layar TV / monitoring) --}}
        <script>
            (function() {
                const saved = localStorage.getItem('kempu_dashboard_theme') || localStorage.getItem('theme') || 'dark';
                const mode = saved === 'light' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-layout-mode', mode);
                document.documentElement.setAttribute('data-bs-theme', mode);
            })();
        </script>

        {{-- 100% Local Assets (stabil di jaringan LAN pabrik tanpa ketergantungan internet) --}}
        <link href="{{ asset('material/assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('material/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('material/assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />

        <style>
            :root {
                --km-bg: transparent;
                --km-surface: var(--vz-card-bg-custom, #ffffff);
                --km-surface-soft: var(--vz-light, #f8fafc);
                --km-surface-alt: #f1f5f9;
                --km-border: var(--vz-border-color, #e2e8f0);
                --km-border-strong: #cbd5e1;
                --km-text: var(--vz-body-color, #334155);
                --km-text-strong: #0f172a;
                --km-muted: #64748b;
                --km-header-grad: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
                --km-shadow: 0 2px 10px rgba(15, 23, 42, .04);
                --km-shadow-hover: 0 12px 26px -8px rgba(15, 23, 42, .12);
                --km-active-bg: #4f46e5;
                --km-active-fg: #ffffff;
            }

            [data-layout-mode="dark"],
            [data-bs-theme="dark"] {
                --km-bg: transparent;
                --km-surface: var(--vz-card-bg-custom, #212529);
                --km-surface-soft: #262a2f;
                --km-surface-alt: #2b3036;
                --km-border: rgba(255, 255, 255, 0.09);
                --km-border-strong: rgba(255, 255, 255, 0.16);
                --km-text: #ced4da;
                --km-text-strong: #f3f6f9;
                --km-muted: #878a99;
                --km-header-grad: linear-gradient(135deg, #212529 0%, #262a2f 100%);
                --km-shadow: 0 2px 12px rgba(0, 0, 0, .28);
                --km-shadow-hover: 0 12px 26px -8px rgba(0, 0, 0, .5);
                --km-active-bg: #6366f1;
                --km-active-fg: #ffffff;
            }

            .km-page {
                background: var(--km-bg);
                color: var(--km-text);
                min-height: calc(100vh - 70px);
            }

            .km-text-strong {
                color: var(--km-text-strong) !important;
            }

            .km-text-muted {
                color: var(--km-muted) !important;
            }

            .km-surface {
                background: var(--km-surface) !important;
            }

            .km-surface-soft {
                background: var(--km-surface-soft) !important;
            }

            .km-input-addon {
                background: var(--km-surface-soft) !important;
                border-color: var(--km-border) !important;
                color: var(--km-muted) !important;
            }

            .km-page .form-control,
            .km-page .form-select {
                background-color: var(--km-surface-soft);
                border-color: var(--km-border);
                color: var(--km-text-strong);
            }

            .km-page .form-control::placeholder {
                color: var(--km-muted);
            }

            .km-page .border,
            .km-page .border-top,
            .km-page .border-bottom,
            .km-page .border-end {
                border-color: var(--km-border) !important;
            }

            /* Command Header */
            .km-header-card {
                background: var(--km-header-grad);
                border: 1px solid var(--km-border);
                border-radius: 16px;
                box-shadow: var(--km-shadow);
            }

            .km-card {
                background: var(--km-surface);
                border: 1px solid var(--km-border);
                border-radius: 14px;
                box-shadow: var(--km-shadow);
            }

            /* Live Pulse Badge */
            .km-live-badge {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 11px;
                border-radius: 999px;
                background: rgba(16, 185, 129, .13);
                border: 1px solid rgba(16, 185, 129, .35);
                color: #10b981;
                font-size: 11px;
                font-weight: 700;
                letter-spacing: .04em;
            }

            .km-live-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background: #10b981;
                position: relative;
            }

            .km-live-dot::after {
                content: '';
                position: absolute;
                inset: -4px;
                border-radius: 50%;
                background: rgba(16, 185, 129, .45);
                animation: km-ping 1.6s cubic-bezier(0, 0, 0.2, 1) infinite;
            }

            @keyframes km-ping {
                0% {
                    transform: scale(.8);
                    opacity: .9;
                }

                75%,
                100% {
                    transform: scale(2);
                    opacity: 0;
                }
            }

            /* Supply Chain Pipeline Strip */
            .pipeline-grid {
                display: grid;
                grid-template-columns: repeat(8, minmax(110px, 1fr));
                gap: 10px;
            }

            @media (max-width: 1199.98px) {
                .pipeline-grid {
                    grid-template-columns: repeat(4, 1fr);
                }
            }

            @media (max-width: 575.98px) {
                .pipeline-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }

            .station-node {
                background: var(--km-surface-soft);
                border: 1px solid var(--km-border);
                border-radius: 12px;
                padding: 11px 12px;
                cursor: pointer;
                transition: all .18s ease;
                position: relative;
                overflow: hidden;
            }

            .station-node::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 3px;
                background: var(--node-color, #4f46e5);
                opacity: .85;
            }

            .station-node:hover {
                transform: translateY(-2px);
                border-color: var(--node-color, #4f46e5);
                box-shadow: var(--km-shadow-hover);
            }

            .station-node.active-filter {
                border-color: var(--node-color, #4f46e5);
                box-shadow: 0 0 0 3px rgba(79, 70, 229, .2);
                background: var(--km-surface);
            }

            /* KPI Tiles */
            .kpi-tile {
                background: var(--km-surface);
                border: 1px solid var(--km-border);
                border-radius: 13px;
                padding: 14px 16px;
                height: 100%;
                box-shadow: var(--km-shadow);
                transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
            }

            .kpi-tile.clickable {
                cursor: pointer;
            }

            .kpi-tile:hover {
                transform: translateY(-2px);
                box-shadow: var(--km-shadow-hover);
                border-color: var(--km-border-strong);
            }

            .kpi-icon {
                width: 38px;
                height: 38px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 19px;
                flex-shrink: 0;
            }

            .reused-track {
                height: 6px;
                border-radius: 99px;
                background: var(--km-surface-alt);
                overflow: hidden;
            }

            /* Horizontal Photo Gallery Rail */
            .photo-rail {
                display: flex;
                flex-wrap: nowrap;
                gap: 14px;
                overflow-x: auto;
                overflow-y: hidden;
                scroll-behavior: smooth;
                scroll-snap-type: x proximity;
                padding: 4px 2px 10px 2px;
                cursor: grab;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
                scrollbar-color: var(--km-border-strong) transparent;
            }

            .photo-rail.is-dragging {
                cursor: grabbing;
                scroll-behavior: auto;
                scroll-snap-type: none;
                user-select: none;
            }

            .photo-rail::-webkit-scrollbar {
                height: 7px;
            }

            .photo-rail::-webkit-scrollbar-track {
                background: var(--km-surface-alt);
                border-radius: 99px;
            }

            .photo-rail::-webkit-scrollbar-thumb {
                background: var(--km-border-strong);
                border-radius: 99px;
            }

            .photo-doc-card {
                flex: 0 0 330px;
                min-width: 330px;
                max-width: 330px;
                scroll-snap-align: start;
                background: var(--km-surface);
                border: 1px solid var(--km-border);
                border-radius: 13px;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
            }

            .photo-doc-card:hover {
                transform: translateY(-2px);
                box-shadow: var(--km-shadow-hover);
                border-color: var(--km-border-strong);
            }

            @media (max-width: 575.98px) {
                .photo-doc-card {
                    flex: 0 0 88%;
                    min-width: 280px;
                    max-width: 88%;
                }
            }

            .thumb-grid-4 {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 6px;
            }

            .thumb-slot {
                aspect-ratio: 1 / 1;
                border-radius: 8px;
                overflow: hidden;
                border: 1px solid var(--km-border);
                background: var(--km-surface-soft);
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .thumb-slot.has-img {
                cursor: zoom-in;
            }

            .thumb-slot.has-img img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                transition: transform .22s ease;
            }

            .thumb-slot.has-img:hover img {
                transform: scale(1.08);
            }

            .thumb-slot.empty-slot {
                border-style: dashed;
                color: var(--km-muted);
                opacity: .55;
                font-size: 14px;
            }

            .thumb-tag {
                position: absolute;
                bottom: 2px;
                right: 2px;
                background: rgba(15, 23, 42, .72);
                color: #fff;
                font-size: 9px;
                font-weight: 700;
                padding: 0 4px;
                border-radius: 4px;
                line-height: 14px;
            }

            /* Mini Inline Table Thumbnails */
            .mini-thumb-stack {
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }

            .mini-thumb {
                width: 28px;
                height: 28px;
                border-radius: 6px;
                object-fit: cover;
                border: 1px solid var(--km-border-strong);
                cursor: zoom-in;
                transition: transform .15s ease;
            }

            .mini-thumb:hover {
                transform: scale(1.16);
                z-index: 2;
            }

            /* Nav Buttons & Chips */
            .km-nav-btn {
                width: 30px;
                height: 30px;
                border-radius: 8px;
                border: 1px solid var(--km-border);
                background: var(--km-surface-soft);
                color: var(--km-text-strong);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all .15s ease;
            }

            .km-nav-btn:hover:not(:disabled) {
                background: var(--km-active-bg);
                border-color: var(--km-active-bg);
                color: var(--km-active-fg);
            }

            .km-nav-btn:disabled {
                opacity: .35;
                cursor: not-allowed;
            }

            .km-chip {
                border: 1px solid var(--km-border);
                background: var(--km-surface-soft);
                color: var(--km-text);
                font-size: 11.5px;
                font-weight: 600;
                padding: 4px 11px;
                border-radius: 999px;
                cursor: pointer;
                transition: all .15s ease;
            }

            .km-chip:hover {
                color: var(--km-text-strong);
                border-color: var(--km-border-strong);
            }

            .km-chip.active {
                background: var(--km-active-bg);
                border-color: var(--km-active-bg);
                color: var(--km-active-fg);
            }

            /* Live Feed */
            .feed-list {
                max-height: 330px;
                overflow-y: auto;
                scrollbar-width: thin;
            }

            .feed-row {
                padding: 10px 14px;
                border-bottom: 1px solid var(--km-border);
                transition: background .15s ease;
            }

            .feed-row:last-child {
                border-bottom: none;
            }

            .feed-row:hover {
                background: var(--km-surface-soft);
            }

            /* Table Polish */
            .km-table {
                color: var(--km-text);
            }

            .km-table thead th {
                background: var(--km-surface-soft) !important;
                color: var(--km-muted);
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: .04em;
                border-bottom: 1px solid var(--km-border);
                white-space: nowrap;
            }

            .km-table tbody td {
                font-size: 12.5px;
                vertical-align: middle;
                border-color: var(--km-border);
                background: transparent;
                color: var(--km-text);
            }

            .km-table tbody tr:hover td {
                background: var(--km-surface-soft);
            }

            /* Badges */
            .km-pill {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                padding: 2px 8px;
                border-radius: 6px;
                font-size: 10.5px;
                font-weight: 700;
                white-space: nowrap;
            }

            .km-pill-ok {
                background: rgba(16, 185, 129, .14);
                color: #059669;
                border: 1px solid rgba(16, 185, 129, .3);
            }

            .km-pill-warn {
                background: rgba(245, 158, 11, .16);
                color: #b45309;
                border: 1px solid rgba(245, 158, 11, .35);
            }

            .km-pill-danger {
                background: rgba(239, 68, 68, .15);
                color: #dc2626;
                border: 1px solid rgba(239, 68, 68, .35);
            }

            .km-pill-info {
                background: rgba(14, 165, 233, .14);
                color: #0284c7;
                border: 1px solid rgba(14, 165, 233, .3);
            }

            .km-pill-primary {
                background: rgba(79, 70, 229, .14);
                color: #4338ca;
                border: 1px solid rgba(79, 70, 229, .3);
            }

            .km-pill-purple {
                background: rgba(139, 92, 246, .15);
                color: #6d28d9;
                border: 1px solid rgba(139, 92, 246, .3);
            }

            .km-pill-neutral {
                background: var(--km-surface-alt);
                color: var(--km-text);
                border: 1px solid var(--km-border);
            }

            [data-layout-mode="dark"] .km-pill-ok,
            [data-bs-theme="dark"] .km-pill-ok {
                color: #6ee7b7;
            }

            [data-layout-mode="dark"] .km-pill-warn,
            [data-bs-theme="dark"] .km-pill-warn {
                color: #fcd34d;
            }

            [data-layout-mode="dark"] .km-pill-danger,
            [data-bs-theme="dark"] .km-pill-danger {
                color: #fca5a5;
            }

            [data-layout-mode="dark"] .km-pill-info,
            [data-bs-theme="dark"] .km-pill-info {
                color: #7dd3fc;
            }

            [data-layout-mode="dark"] .km-pill-primary,
            [data-bs-theme="dark"] .km-pill-primary {
                color: #a5b4fc;
            }

            [data-layout-mode="dark"] .km-pill-purple,
            [data-bs-theme="dark"] .km-pill-purple {
                color: #c4b5fd;
            }

            /* Location Tag: Neutral Outlined + Colored Station Dot (Zero Clash with Status Badges) */
            .loc-tag {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 3px 9px;
                border-radius: 6px;
                font-size: 10.5px;
                font-weight: 700;
                letter-spacing: .15px;
                white-space: nowrap;
                background: var(--km-surface-alt);
                color: var(--km-text-strong);
                border: 1px solid var(--km-border-strong);
            }

            .loc-tag .loc-dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                flex-shrink: 0;
                box-shadow: 0 0 0 2px rgba(148, 163, 184, .18);
            }

            /* Status Badges: Vivid Semantic Tinted Pills + Status Icons */
            .st-pill {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                padding: 3px 9px;
                border-radius: 999px;
                font-size: 10.5px;
                font-weight: 700;
                white-space: nowrap;
                line-height: 1.25;
                border: 1px solid transparent;
            }

            .st-pill i {
                font-size: 11.5px;
                line-height: 1;
            }

            /* Release / OK / Passed */
            .st-pill-release {
                background: rgba(16, 185, 129, .14);
                color: #047857;
                border-color: rgba(16, 185, 129, .34);
            }

            /* Filling Selesai */
            .st-pill-filled {
                background: rgba(37, 99, 235, .13);
                color: #1d4ed8;
                border-color: rgba(37, 99, 235, .32);
            }

            /* Draft / Simpan Sementara (Dashed Border) */
            .st-pill-draft {
                background: rgba(245, 158, 11, .14);
                color: #b45309;
                border: 1px dashed rgba(217, 119, 6, .65);
            }

            /* Proses Cuci Kempu */
            .st-pill-cuci {
                background: rgba(20, 184, 166, .14);
                color: #0f766e;
                border-color: rgba(20, 184, 166, .35);
            }

            /* In Transit / Transfer Out */
            .st-pill-transit {
                background: rgba(14, 165, 233, .14);
                color: #0369a1;
                border-color: rgba(14, 165, 233, .34);
            }

            /* Diterima / Transfer In */
            .st-pill-received {
                background: rgba(99, 102, 241, .14);
                color: #4338ca;
                border-color: rgba(99, 102, 241, .34);
            }

            /* Menunggu / Pending / GR / Registered */
            .st-pill-pending {
                background: rgba(100, 116, 139, .13);
                color: #475569;
                border-color: rgba(100, 116, 139, .32);
            }

            /* QC Hold */
            .st-pill-hold {
                background: rgba(249, 115, 22, .15);
                color: #c2410c;
                border-color: rgba(249, 115, 22, .38);
            }

            /* Repro / Retur */
            .st-pill-repro {
                background: rgba(192, 38, 211, .13);
                color: #a21caf;
                border-color: rgba(192, 38, 211, .34);
            }

            /* Repair Workshop ENG */
            .st-pill-repair {
                background: rgba(202, 138, 4, .16);
                color: #854d0e;
                border-color: rgba(202, 138, 4, .38);
            }

            /* Reject / Not OK / Scrap */
            .st-pill-danger {
                background: rgba(239, 68, 68, .14);
                color: #dc2626;
                border-color: rgba(239, 68, 68, .36);
            }

            /* Dark Mode Status Badge Contrast */
            [data-layout-mode="dark"] .st-pill-release,
            [data-bs-theme="dark"] .st-pill-release {
                color: #6ee7b7;
                background: rgba(16, 185, 129, .18);
            }

            [data-layout-mode="dark"] .st-pill-filled,
            [data-bs-theme="dark"] .st-pill-filled {
                color: #93c5fd;
                background: rgba(37, 99, 235, .2);
            }

            [data-layout-mode="dark"] .st-pill-draft,
            [data-bs-theme="dark"] .st-pill-draft {
                color: #fcd34d;
                background: rgba(245, 158, 11, .18);
                border-color: rgba(251, 191, 36, .6);
            }

            [data-layout-mode="dark"] .st-pill-cuci,
            [data-bs-theme="dark"] .st-pill-cuci {
                color: #5eead4;
                background: rgba(20, 184, 166, .18);
            }

            [data-layout-mode="dark"] .st-pill-transit,
            [data-bs-theme="dark"] .st-pill-transit {
                color: #7dd3fc;
                background: rgba(14, 165, 233, .18);
            }

            [data-layout-mode="dark"] .st-pill-received,
            [data-bs-theme="dark"] .st-pill-received {
                color: #a5b4fc;
                background: rgba(99, 102, 241, .2);
            }

            [data-layout-mode="dark"] .st-pill-pending,
            [data-bs-theme="dark"] .st-pill-pending {
                color: #cbd5e1;
                background: rgba(148, 163, 184, .18);
            }

            [data-layout-mode="dark"] .st-pill-hold,
            [data-bs-theme="dark"] .st-pill-hold {
                color: #fdba74;
                background: rgba(249, 115, 22, .2);
            }

            [data-layout-mode="dark"] .st-pill-repro,
            [data-bs-theme="dark"] .st-pill-repro {
                color: #f0abfc;
                background: rgba(192, 38, 211, .2);
            }

            [data-layout-mode="dark"] .st-pill-repair,
            [data-bs-theme="dark"] .st-pill-repair {
                color: #fde047;
                background: rgba(202, 138, 4, .2);
            }

            [data-layout-mode="dark"] .st-pill-danger,
            [data-bs-theme="dark"] .st-pill-danger {
                color: #fca5a5;
                background: rgba(239, 68, 68, .2);
            }

            /* Modal & Timeline */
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

            .km-timeline-wrap {
                position: relative;
                padding-left: 28px;
                width: 100%;
            }

            .km-timeline-wrap::before {
                content: '';
                position: absolute;
                left: 9px;
                top: 14px;
                bottom: 14px;
                width: 2px;
                background: var(--km-border-strong);
            }

            .km-timeline-item {
                position: relative;
                width: 100%;
                padding-bottom: 12px;
            }

            .km-timeline-item:last-child {
                padding-bottom: 0;
            }

            .km-timeline-bullet {
                position: absolute;
                left: -24px;
                top: 14px;
                width: 12px;
                height: 12px;
                border-radius: 50%;
                background: #4f46e5;
                border: 2px solid var(--km-surface);
                box-shadow: 0 0 0 2px rgba(79, 70, 229, .35);
                z-index: 1;
            }

            .km-timeline-bullet.bullet-danger {
                background: #ef4444;
                box-shadow: 0 0 0 2px rgba(239, 68, 68, .35);
            }

            .km-timeline-bullet.bullet-warn {
                background: #f59e0b;
                box-shadow: 0 0 0 2px rgba(245, 158, 11, .35);
            }

            .km-timeline-bullet.bullet-ok {
                background: #10b981;
                box-shadow: 0 0 0 2px rgba(16, 185, 129, .35);
            }

            .km-timeline-bullet.bullet-info {
                background: #0ea5e9;
                box-shadow: 0 0 0 2px rgba(14, 165, 233, .35);
            }

            .km-timeline-bullet.bullet-hold {
                background: #f97316;
                box-shadow: 0 0 0 2px rgba(249, 115, 22, .35);
            }

            .km-timeline-bullet.bullet-repro {
                background: #c026d3;
                box-shadow: 0 0 0 2px rgba(192, 38, 211, .35);
            }

            .km-timeline-bullet.bullet-neutral {
                background: #64748b;
                box-shadow: 0 0 0 2px rgba(100, 116, 139, .35);
            }

            .km-timeline-card {
                width: 100%;
                background: var(--km-surface-soft);
                border: 1px solid var(--km-border);
                border-radius: 12px;
                padding: 12px 16px;
                transition: border-color .15s ease, box-shadow .15s ease;
            }

            .km-timeline-card:hover {
                border-color: var(--km-border-strong);
                box-shadow: 0 4px 12px rgba(15, 23, 42, .06);
            }

            .km-timeline-head {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding-bottom: 8px;
                border-bottom: 1px dashed var(--km-border);
            }

            .km-timeline-badges {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
            }

            .km-timeline-time {
                font-size: 11px;
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                color: var(--km-muted);
                white-space: nowrap;
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }

            .km-timeline-meta {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px 16px;
                margin-top: 8px;
                font-size: 11.5px;
                color: var(--km-muted);
            }

            .km-timeline-meta-item {
                display: inline-flex;
                align-items: center;
                gap: 5px;
            }

            .km-timeline-meta-item i {
                font-size: 13px;
                opacity: .75;
            }

            .km-timeline-notes {
                margin-top: 8px;
                padding: 7px 11px;
                border-radius: 8px;
                background: var(--km-surface);
                border: 1px solid var(--km-border);
                border-left: 3px solid var(--km-border-strong);
                font-size: 11.5px;
                color: var(--km-muted);
            }

            .km-timeline-photos {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                margin-top: 10px;
            }

            .km-timeline-photos .mini-thumb {
                width: 52px;
                height: 52px;
                border-radius: 8px;
            }

            .cycle-photo-card {
                background: var(--km-surface-soft);
                border: 1px solid var(--km-border);
                border-radius: 12px;
                padding: 14px;
            }

            .modal-photo-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
            }

            @media (max-width: 575.98px) {
                .modal-photo-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }

            .modal-photo-box {
                aspect-ratio: 4 / 3;
                border-radius: 9px;
                overflow: hidden;
                border: 1px solid var(--km-border);
                background: var(--km-surface);
                position: relative;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
            }

            .modal-photo-box.has-img {
                cursor: zoom-in;
            }

            .modal-photo-box.has-img img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                transition: transform .2s ease;
            }

            .modal-photo-box.has-img:hover img {
                transform: scale(1.06);
            }

            .modal-photo-caption {
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                background: linear-gradient(transparent, rgba(0, 0, 0, .72));
                color: #fff;
                font-size: 10px;
                font-weight: 600;
                padding: 10px 6px 4px;
            }

            /* Lightbox */
            #modalPhotoLightbox .modal-content {
                background: #0f172a;
                color: #f8fafc;
                border: 1px solid rgba(255, 255, 255, .12);
            }

            #lightboxImage {
                max-height: 72vh;
                max-width: 100%;
                object-fit: contain;
                border-radius: 8px;
            }

            .km-sortable-th {
                cursor: pointer;
                user-select: none;
                white-space: nowrap;
                transition: background-color 0.15s ease, color 0.15s ease;
            }

            .km-sortable-th:hover {
                background-color: rgba(79, 70, 229, 0.08);
                color: var(--km-text-strong);
            }

            .km-sortable-th.sort-active {
                color: #4f46e5;
            }

            [data-layout-mode="dark"] .km-sortable-th.sort-active {
                color: #818cf8;
            }

            .km-sort-icon {
                font-size: 13px;
                opacity: 0.45;
                vertical-align: middle;
                transition: opacity 0.15s ease;
            }

            .km-sortable-th:hover .km-sort-icon,
            .km-sortable-th.sort-active .km-sort-icon {
                opacity: 1;
            }
        </style>
        <style>
            body {
                background-color: var(--vz-body-bg, #1a1d21);
                margin: 0;
                padding: 0;
                overflow-x: hidden;
            }

            [data-layout-mode="light"] body {
                background-color: #f3f6f9;
            }

            .tv-topbar {
                background: var(--km-surface);
                border-bottom: 1px solid var(--km-border);
                padding: 25px 35px;
                position: sticky;
                top: 0;
                z-index: 1030;
                box-shadow: var(--km-shadow);
            }

            .tv-clock-box {
                font-family: 'Consolas', 'Courier New', monospace;
                font-size: 14px;
                font-weight: 800;
                color: var(--km-text-strong);
                background: var(--km-surface-soft);
                border: 1px solid var(--km-border);
                padding: 4px 12px;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }
        </style>
    </head>

    <body>
        {{-- Standalone Stateless Top Bar --}}
        <header class="tv-topbar d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="PT BAS"
                    style="height: 30px; width: auto;">
                <div>
                    <div class="fw-bold km-text-strong fs-14 lh-1">PT BUMI ALAM SEGAR — KEMPU MONITORING</div>
                    <div class="km-text-muted" style="font-size: 11px">Monitoring &amp; Traceability Kempu</div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="tv-clock-box">
                    <i class="ri-time-line text-primary"></i>
                    <span id="tvLiveDate">-</span>
                    <span class="text-primary" id="tvLiveClock">--:--:--</span>
                    <span class="km-text-muted" style="font-size:10.5px">WIB</span>
                </div>

                <button type="button" id="btnTvThemeToggle"
                    class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"
                    title="Ubah Tema Dark / Light">
                    <i class="ri-moon-line" id="tvThemeIcon"></i>
                    <span id="tvThemeLabel" class="d-none d-sm-inline">Dark</span>
                </button>

                <button type="button" id="btnTvFullscreen"
                    class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"
                    title="Mode Layar Penuh (Fullscreen)">
                    <i class="ri-fullscreen-line" id="tvFsIcon"></i>
                    <span class="d-none d-sm-inline">Fullscreen</span>
                </button>
            </div>
        </header>

        <div class="py-3 px-2 px-lg-3 km-page">
            <div class="container-fluid">

                {{-- ===================== 1. COMMAND HEADER BAR ===================== --}}
                <div class="km-header-card p-3 p-lg-4 mb-3">
                    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h4 class="mb-0 fw-bold km-text-strong" style="letter-spacing:-.02em">
                                    <i class="mdi mdi-cube-scan text-primary me-1"></i>
                                    Monitoring &amp; Traceability Kempu
                                </h4>
                            </div>
                            <p class="km-text-muted mb-0 small">
                                Pelacakan siklus IBC Tank real-time lintas area, dokumentasi foto Before &amp; After
                                Filling.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            {{-- Quick Trace Box --}}
                            <div class="input-group input-group-sm" style="width: 310px;">
                                <span class="input-group-text km-input-addon border-end-0">
                                    <i class="ri-qr-scan-2-line text-primary"></i>
                                </span>
                                <input type="text" id="quickTraceInput"
                                    class="form-control border-start-0 border-end-0"
                                    placeholder="Scan ID Kempu / RFID / No. PO..." autocomplete="off">
                                <button type="button" id="btnOpenCameraTrace" class="btn btn-outline-primary"
                                    title="Scan Barcode / QR dengan Kamera">
                                    <i class="ri-camera-lens-line"></i>
                                </button>
                                <button type="button" id="btnQuickTrace" class="btn btn-primary fw-semibold">
                                    <i class="ri-route-line me-1"></i>Lacak
                                </button>
                            </div>

                            {{-- Auto Refresh --}}
                            <select id="autoRefreshInterval" class="form-select form-select-sm"
                                style="width: 118px;">
                                <option value="0">Auto: Off</option>
                                <option value="15000">Auto: 15s</option>
                                <option value="30000" selected>Auto: 30s</option>
                                <option value="60000">Auto: 60s</option>
                            </select>

                            {{-- Refresh --}}
                            <button type="button" id="btnRefreshAll"
                                class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                <i class="ri-refresh-line" id="refreshIcon"></i>
                                <span>Refresh</span>
                            </button>

                            {{-- Export Excel --}}
                            <button type="button" id="btnExportHeader"
                                class="btn btn-sm btn-success d-inline-flex align-items-center gap-1">
                                <i class="ri-file-excel-2-line"></i>
                                <span>Export</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ===================== 2. SUPPLY CHAIN LIVE PIPELINE ===================== --}}
                <div class="km-card p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold km-text-strong fs-13">
                                <i class="ri-flow-chart text-primary me-1"></i>
                                Live Posisi &amp; Alur Rantai Pasok Kempu
                            </span>
                            <span class="km-text-muted small d-none d-md-inline">(Klik stasiun untuk memfilter
                                tabel)</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="km-pill km-pill-info flow-node-pill" data-location="IN_TRANSIT"
                                style="cursor:pointer" title="Filter kempu dalam perjalanan">
                                <i class="ri-truck-line"></i> In Transit: <strong id="flowCountInTransit">0</strong>
                            </span>
                            <button type="button" id="btnResetStationFilter"
                                class="btn btn-xs btn-outline-secondary py-0 px-2 fs-11 d-none">
                                <i class="ri-close-line"></i> Reset Stasiun
                            </button>
                        </div>
                    </div>

                    <div class="pipeline-grid">
                        <div class="station-node" data-location="WPM" style="--node-color:#4f46e5">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11 text-primary">1. WPM</span>
                            </div>
                            <div class="fs-20 fw-bold km-text-strong lh-1" id="flowCountWpm">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Gudang Packaging</div>
                        </div>

                        <div class="station-node" data-location="QC_PM" style="--node-color:#f59e0b">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11 text-warning">2. QC PM</span>
                            </div>
                            <div class="fs-20 fw-bold km-text-strong lh-1" id="flowCountQcPm">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Inspeksi Kemasan</div>
                        </div>

                        <div class="station-node" data-location="PRODUKSI" style="--node-color:#0ea5e9">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11 text-info">3. Produksi</span>
                            </div>
                            <div class="fs-20 fw-bold km-text-strong lh-1" id="flowCountProduksi">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Cuci / Filling</div>
                        </div>

                        <div class="station-node" data-location="QC_PROSES" style="--node-color:#d97706">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11 text-warning">4. QC Proses</span>
                            </div>
                            <div class="fs-20 fw-bold km-text-strong lh-1" id="flowCountQcProses">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Pre-Cuci / After Fill</div>
                        </div>

                        <div class="station-node" data-location="WFG" style="--node-color:#10b981">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11 text-success">5. WFG</span>
                            </div>
                            <div class="fs-20 fw-bold km-text-strong lh-1" id="flowCountWfg">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Finish Goods</div>
                        </div>

                        <div class="station-node" data-location="WAREHOUSE_PAS" style="--node-color:#8b5cf6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11" style="color:#8b5cf6">6. Whs PAS</span>
                            </div>
                            <div class="fs-20 fw-bold km-text-strong lh-1" id="flowCountPas">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Distribusi PT PAS</div>
                        </div>

                        <div class="station-node" data-location="ENGINEERING_WORKSHOP" style="--node-color:#64748b">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11 text-secondary">ENG Repair</span>
                            </div>
                            <div class="fs-20 fw-bold km-text-strong lh-1" id="flowCountEng">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Workshop Perbaikan</div>
                        </div>

                        <div class="station-node" data-location="SCRAP" style="--node-color:#ef4444">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-11 text-danger">Scrap / Afkir</span>
                                <i class="ri-delete-bin-line text-danger fs-12"></i>
                            </div>
                            <div class="fs-20 fw-bold text-danger lh-1" id="flowCountScrap">0</div>
                            <div class="km-text-muted mt-1" style="font-size:10.5px">Nonaktif / Rusak</div>
                        </div>
                    </div>

                    {{-- Antrean / Kempu Gantung per Stasiun Scan --}}
                    <div class="mt-3 pt-2 border-top">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <span class="fw-semibold fs-12 km-text-strong">
                                <i class="ri-time-line text-warning me-1"></i>
                                Antrean / Kempu Gantung per Stasiun Scan
                            </span>
                            <small class="km-text-muted fs-11">Klik stasiun untuk langsung menampilkan ID Kempu di
                                tabel</small>
                        </div>
                        <div class="d-flex flex-nowrap gap-2 overflow-auto pb-1" id="pendingStationStrip"
                            style="scrollbar-width: thin; -webkit-overflow-scrolling: touch;">
                            @php
                                $pendingStationChips = [
                                    ['key' => 'prod_transfer_in', 'label' => 'Transfer In WPM', 'color' => 'primary'],
                                    ['key' => 'prod_cuci', 'label' => 'Cuci Kempu', 'color' => 'info'],
                                    ['key' => 'prod_filling', 'label' => 'Filling Kempu', 'color' => 'success'],
                                    ['key' => 'prod_transfer_out', 'label' => 'Transfer Out WFG', 'color' => 'primary'],
                                    ['key' => 'prod_repro', 'label' => 'Repro Kempu', 'color' => 'warning'],
                                    ['key' => 'prod_ba_scrap', 'label' => 'Create BA Scrap', 'color' => 'danger'],
                                    ['key' => 'qc_pre_cuci', 'label' => 'QC Pre-Cuci', 'color' => 'primary'],
                                    ['key' => 'qc_after_filling', 'label' => 'QC After Filling', 'color' => 'success'],
                                    ['key' => 'qc_retur', 'label' => 'QC Cek Retur', 'color' => 'warning'],
                                    ['key' => 'qc_pm', 'label' => 'QC PM Incoming', 'color' => 'secondary'],
                                    ['key' => 'wpm_transfer_out', 'label' => 'WPM Out Prod', 'color' => 'primary'],
                                    ['key' => 'wpm_transfer_in', 'label' => 'WPM In PAS', 'color' => 'success'],
                                    ['key' => 'wfg_transfer_in', 'label' => 'WFG In Prod', 'color' => 'info'],
                                    ['key' => 'wfg_transfer_out', 'label' => 'WFG Out PAS', 'color' => 'primary'],
                                    ['key' => 'wfg_retur_pas', 'label' => 'WFG Retur PAS', 'color' => 'warning'],
                                ];
                            @endphp
                            @foreach ($pendingStationChips as $stChip)
                                <button type="button"
                                    class="btn btn-xs btn-outline-{{ $stChip['color'] }} rounded-pill px-2 py-1 fs-11 pending-station-chip d-inline-flex align-items-center gap-1 flex-shrink-0 text-nowrap"
                                    data-station="{{ $stChip['key'] }}">
                                    <span>{{ $stChip['label'] }}</span>
                                    <span class="badge bg-{{ $stChip['color'] }} text-white rounded-pill"
                                        id="pendingStCount_{{ $stChip['key'] }}">0</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- ===================== 3. EXECUTIVE KPI STRIP (6 TILES) ===================== --}}
                <div class="row g-3 mb-3">
                    {{-- 1. Kempu Aktif --}}
                    <div class="col-6 col-md-4 col-xxl-2">
                        <div class="kpi-tile">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="km-text-muted fs-11 fw-bold text-uppercase">Kempu Aktif</span>
                                <div class="kpi-icon" style="background:rgba(79,70,229,.14); color:#6366f1">
                                    <i class="mdi mdi-cube-outline"></i>
                                </div>
                            </div>
                            <div class="fs-22 fw-bold km-text-strong lh-1 mb-2" id="kpiTotalActive">0</div>
                            <div class="km-text-muted" style="font-size:11px">
                                Total: <strong class="km-text-strong" id="kpiTotalAll">0</strong> &bull;
                                Lama: <strong class="km-text-strong" id="kpiOldFormat">0</strong>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Scan Hari Ini + Force --}}
                    <div class="col-6 col-md-4 col-xxl-2">
                        <div class="kpi-tile">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="km-text-muted fs-11 fw-bold text-uppercase">Scan Hari Ini</span>
                                <div class="kpi-icon" style="background:rgba(16,185,129,.14); color:#10b981">
                                    <i class="mdi mdi-barcode-scan"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span class="fs-22 fw-bold text-success lh-1" id="kpiTodayScans">0</span>
                                <span class="km-pill km-pill-danger" title="Force Scan / Bypass Hari Ini">
                                    <i class="ri-shield-flash-line"></i><span id="kpiTodayForceCount">0</span>
                                </span>
                            </div>
                            <div class="km-text-muted" style="font-size:11px">
                                In: <strong class="text-info" id="kpiInflowToday">0</strong> &bull;
                                Out: <strong class="text-primary" id="kpiOutflowToday">0</strong>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Dokumentasi Filling & Foto --}}
                    <div class="col-6 col-md-4 col-xxl-2">
                        <div class="kpi-tile clickable" id="tileDraftFilling"
                            title="Klik untuk filter kempu dengan Draft Filling / Foto belum lengkap">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="km-text-muted fs-11 fw-bold text-uppercase">Foto Filling</span>
                                <div class="kpi-icon" style="background:rgba(14,165,233,.14); color:#0ea5e9">
                                    <i class="ri-camera-lens-line"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span class="fs-22 fw-bold text-info lh-1" id="kpiFillingComplete">0</span>
                                <span class="km-pill km-pill-warn" title="Draft Filling (foto belum 8/8)">
                                    Draft: <span id="kpiDraftFilling">0</span>
                                </span>
                            </div>
                            <div class="km-text-muted" style="font-size:11px">
                                Total Siklus: <strong class="km-text-strong" id="kpiFillingTotal">0</strong> (Hari
                                ini: <span id="kpiFillingToday">0</span>)
                            </div>
                        </div>
                    </div>

                    {{-- 4. Quality Gate & Anomali --}}
                    <div class="col-6 col-md-4 col-xxl-2">
                        <div class="kpi-tile clickable" id="tileQcHold"
                            title="Klik untuk filter kempu yang sedang QC Hold">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="km-text-muted fs-11 fw-bold text-uppercase">Hold &amp; Repro</span>
                                <div class="kpi-icon" style="background:rgba(245,158,11,.15); color:#f59e0b">
                                    <i class="ri-shield-check-line"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span class="fs-22 fw-bold text-warning lh-1" id="kpiQcHold">0</span>
                                <span class="km-text-muted" style="font-size:11px">QC Hold</span>
                            </div>
                            <div class="km-text-muted" style="font-size:11px">
                                Repro / Reject / Retur: <strong class="text-danger" id="kpiQcIssue">0</strong>
                            </div>
                        </div>
                    </div>

                    {{-- 5. Siklus Reused (Maks 21x) --}}
                    <div class="col-6 col-md-4 col-xxl-2">
                        <div class="kpi-tile clickable" id="tileReusedWarn"
                            title="Klik untuk filter kempu Warning Reused (18-20x)">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="km-text-muted fs-11 fw-bold text-uppercase">Siklus Reused</span>
                                <div class="kpi-icon" style="background:rgba(139,92,246,.15); color:#8b5cf6">
                                    <i class="mdi mdi-refresh-circle"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 mb-1">
                                <span class="fs-22 fw-bold text-warning lh-1" id="kpiReusedWarning">0</span>
                                <span class="km-pill km-pill-danger">Max: <span id="kpiReusedMax">0</span></span>
                            </div>
                            <div class="reused-track mb-1">
                                <div class="h-100 bg-warning" id="kpiReusedProgressBar" style="width:0%"></div>
                            </div>
                            <div class="km-text-muted" style="font-size:10.5px">Rata-rata: <strong
                                    class="km-text-strong" id="kpiAvgReused">0</strong>x / 21x</div>
                        </div>
                    </div>

                    {{-- 6. Fisik & Tag --}}
                    <div class="col-6 col-md-4 col-xxl-2">
                        <div class="kpi-tile clickable" id="tileTagIssue"
                            title="Klik untuk filter kempu dengan isu tag / barcode / RFID / NTI">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="km-text-muted fs-11 fw-bold text-uppercase">Fisik &amp; Tag</span>
                                <div class="kpi-icon" style="background:rgba(239,68,68,.14); color:#ef4444">
                                    <i class="ri-price-tag-3-line"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span class="fs-22 fw-bold text-danger lh-1" id="kpiNotOk">0</span>
                                <span class="km-text-muted" style="font-size:11px">Not OK</span>
                            </div>
                            <div class="km-text-muted" style="font-size:10.5px">
                                BC:<strong id="kpiMissBc">0</strong> &bull;
                                RF:<strong id="kpiMissRf">0</strong> &bull;
                                NTI:<strong id="kpiMissNti">0</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===================== 4. HERO: GALERI DOKUMENTASI FOTO FILLING (BEFORE & AFTER) ===================== --}}
                <div class="km-card p-3 p-lg-4 mb-3">
                    <div
                        class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="mb-0 fw-bold km-text-strong fs-15">
                                    <i class="ri-image-2-line text-info me-1"></i>
                                    Dokumentasi Foto Filling Terbaru (Before 4 &amp; After 4)
                                </h6>
                                <span class="km-pill km-pill-info" id="photoFeedCountBadge">0 Siklus</span>
                            </div>
                            <p class="km-text-muted small mb-0">
                                Klik foto mana saja untuk memperbesar (Lightbox), atau klik tombol detail untuk melihat
                                seluruh riwayat siklus &amp; audit trail.
                            </p>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="d-flex gap-1" id="photoFeedFilter">
                                <button type="button" class="km-chip active" data-filter="all">Semua</button>
                                <button type="button" class="km-chip" data-filter="complete">Lengkap (8/8)</button>
                                <button type="button" class="km-chip" data-filter="draft">Draft / Belum
                                    Lengkap</button>
                            </div>
                            <div class="d-inline-flex align-items-center gap-1" id="photoNavControls"
                                style="display:none !important;">
                                <button type="button" class="km-nav-btn" id="btnPhotoPrev" title="Geser ke kiri"
                                    disabled>
                                    <i class="bx bx-chevron-left"></i>
                                </button>
                                <button type="button" class="km-nav-btn" id="btnPhotoNext" title="Geser ke kanan"
                                    disabled>
                                    <i class="bx bx-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="photoGalleryContainer">
                        <div class="text-center py-4 km-text-muted">
                            <i class="ri-loader-4-line ri-spin fs-22 d-block mb-1"></i>
                            Memuat galeri dokumentasi foto filling...
                        </div>
                    </div>
                </div>

                {{-- ===================== 5. ANALYTICS CHARTS & LIVE FEED ===================== --}}
                <div class="row g-3 mb-3">
                    {{-- Chart 1: Daily Scan Trend --}}
                    <div class="col-xl-8">
                        <div class="km-card p-3 p-lg-4 h-100">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap">
                                <div>
                                    <h6 class="fw-bold km-text-strong mb-0">
                                        <i class="ri-line-chart-line text-primary me-1"></i>
                                        Tren Aktivitas Scan Kempu per Departemen
                                    </h6>
                                    <small class="km-text-muted">Akumulasi scan harian lintas stasiun (Force Scan
                                        tergabung di masing-masing area)</small>
                                </div>
                                <div class="d-flex gap-1">
                                    <button type="button" class="km-chip btn-trend-range active" data-days="7">7
                                        Hari</button>
                                    <button type="button" class="km-chip btn-trend-range" data-days="14">14
                                        Hari</button>
                                    <button type="button" class="km-chip btn-trend-range" data-days="30">30
                                        Hari</button>
                                </div>
                            </div>
                            <div id="chartScanTrend" style="min-height: 295px;"></div>
                        </div>
                    </div>

                    {{-- Chart 2: Location Donut --}}
                    <div class="col-xl-4">
                        <div class="km-card p-3 p-lg-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <h6 class="fw-bold km-text-strong mb-0">
                                        <i class="ri-pie-chart-2-line text-success me-1"></i>
                                        Proporsi Lokasi Kempu Live
                                    </h6>
                                    <small class="km-text-muted">Distribusi seluruh unit aktif &amp; scrap</small>
                                </div>
                            </div>
                            <div id="chartLocationDistribution" style="min-height: 295px;"></div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    {{-- Chart 3: Reused Age Distribution --}}
                    <div class="col-xl-4 col-lg-6">
                        <div class="km-card p-3 h-100">
                            <div class="mb-2">
                                <h6 class="fw-bold km-text-strong mb-0">
                                    <i class="ri-bar-chart-grouped-line text-info me-1"></i>
                                    Distribusi Umur Siklus Reused
                                </h6>
                                <small class="km-text-muted">Batas maksimal pemakaian 21x siklus</small>
                            </div>
                            <div id="chartReusedDistribution" style="min-height: 270px;"></div>
                        </div>
                    </div>

                    {{-- Chart 4: QC Decision Breakdown --}}
                    <div class="col-xl-4 col-lg-6">
                        <div class="km-card p-3 h-100">
                            <div class="mb-2">
                                <h6 class="fw-bold km-text-strong mb-0">
                                    <i class="ri-shield-star-line text-warning me-1"></i>
                                    Distribusi Keputusan Quality Gate (QC)
                                </h6>
                                <small class="km-text-muted">Hasil inspeksi QC PM &amp; QC Proses</small>
                            </div>
                            <div id="chartQcDistribution" style="min-height: 270px;"></div>
                        </div>
                    </div>

                    {{-- Live Activity Feed --}}
                    <div class="col-xl-4">
                        <div class="km-card overflow-hidden h-100 d-flex flex-column">
                            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold km-text-strong mb-0">
                                        <i class="ri-broadcast-line text-danger me-1"></i>
                                        Live Activity Feed (20 Terakhir)
                                    </h6>
                                </div>
                                <span class="km-live-badge" style="padding:2px 8px; font-size:10px">
                                    <span class="km-live-dot" style="width:6px; height:6px"></span> STREAM
                                </span>
                            </div>
                            <div class="feed-list flex-grow-1" id="recentScansFeed">
                                <div class="text-center py-4 km-text-muted">
                                    <i class="ri-loader-4-line ri-spin fs-20"></i>
                                    <p class="fs-12 mb-0 mt-1">Memuat aktivitas...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===================== 6. MASTER TRACEABILITY & STORY SCAN TABS ===================== --}}
                <div class="km-card overflow-hidden mb-4">
                    {{-- Top Mode Tabs --}}
                    <div
                        class="px-3 px-lg-4 pt-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <ul class="nav nav-pills gap-2 pb-3 mb-0" id="mainTableTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="km-chip active px-3 py-2" id="tabMasterAssetsBtn"
                                    data-bs-toggle="pill" data-bs-target="#paneMasterAssets" type="button"
                                    role="tab">
                                    <i class="ri-table-line me-1"></i>Daftar Aset Kempu
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="km-chip px-3 py-2" id="tabStoryScanBtn" data-bs-toggle="pill"
                                    data-bs-target="#paneStoryScan" type="button" role="tab">
                                    <i class="ri-history-line me-1"></i>Story / Riwayat Scan (Periode &amp; Area)
                                    <span class="badge bg-info bg-opacity-25 text-info ms-1"
                                        id="storyTabCountBadge">0</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="km-chip px-3 py-2" id="tabStockByDateBtn" data-bs-toggle="pill"
                                    data-bs-target="#paneStockByDate" type="button" role="tab">
                                    <i class="ri-calendar-check-line me-1"></i>Stock by Date (00:00)
                                    <span class="badge bg-success bg-opacity-25 text-success ms-1"
                                        id="stockDateTabCountBadge">0</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content">
                        {{-- TAB 1: DAFTAR ASET KEMPU --}}
                        <div class="tab-pane fade show active" id="paneMasterAssets" role="tabpanel">
                            <div class="p-3 p-lg-4 border-bottom">
                                <div
                                    class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold km-text-strong mb-0">
                                            <i class="ri-table-line text-primary me-1"></i>
                                            Daftar Monitoring &amp; Traceability Aset Kempu
                                        </h6>
                                        <small class="km-text-muted">Cari berdasarkan ID Kempu, RFID, SPB, atau No. PO
                                            Filling — lengkap dengan pratinjau foto Before/After</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" id="btnResetFilters"
                                            class="btn btn-sm btn-outline-secondary">
                                            <i class="ri-filter-off-line me-1"></i>Reset Filter
                                        </button>
                                        <button type="button" id="btnExportData" class="btn btn-sm btn-success">
                                            <i class="ri-file-excel-2-line me-1"></i>Export Excel
                                        </button>
                                    </div>
                                </div>

                                {{-- Filter Row --}}
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text km-input-addon border-end-0"><i
                                                    class="ri-search-line"></i></span>
                                            <input type="text" id="filterSearch"
                                                class="form-control border-start-0"
                                                placeholder="ID Kempu, RFID, SPB, No. PO...">
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <select id="filterLocation" class="form-select form-select-sm">
                                            <option value="all">Semua Lokasi</option>
                                            @foreach ($locations as $locKey => $locLabel)
                                                <option value="{{ $locKey }}">{{ $locLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <select id="filterStation" class="form-select form-select-sm">
                                            <option value="all">Semua Stasiun Pending</option>
                                            <optgroup label="Produksi">
                                                <option value="prod_transfer_in">Transfer In WPM</option>
                                                <option value="prod_cuci">Cuci Kempu</option>
                                                <option value="prod_filling">Filling Kempu</option>
                                                <option value="prod_transfer_out">Transfer Out WFG</option>
                                                <option value="prod_repro">Repro Kempu</option>
                                                <option value="prod_ba_scrap">Create BA Scrap</option>
                                            </optgroup>
                                            <optgroup label="QC Proses & QC PM">
                                                <option value="qc_pre_cuci">QC Pre-Cuci</option>
                                                <option value="qc_after_filling">QC After Filling</option>
                                                <option value="qc_retur">QC Cek Retur</option>
                                                <option value="qc_pm">QC PM Incoming</option>
                                            </optgroup>
                                            <optgroup label="WPM & WFG">
                                                <option value="wpm_transfer_out">WPM Out ke Produksi</option>
                                                <option value="wpm_transfer_in">WPM In dari PAS</option>
                                                <option value="wfg_transfer_in">WFG In dari Produksi</option>
                                                <option value="wfg_transfer_out">WFG Out ke PAS</option>
                                                <option value="wfg_retur_pas">WFG Retur dari PAS</option>
                                            </optgroup>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <select id="filterSpecial" class="form-select form-select-sm">
                                            <option value="all">Semua Status / Foto</option>
                                            <option value="draft_filling">Draft Filling (Belum Lengkap)</option>
                                            <option value="qc_hold">Sedang QC Hold</option>
                                            <option value="qc_issue">Repro / Reject / Retur</option>
                                            <option value="has_photos">Sudah Ada Foto Filling</option>
                                            <option value="incomplete_photos">Foto Siklus Belum 8/8</option>
                                            <option value="new_kempu">Format ID Standar (10 Digit)</option>
                                            <option value="old_kempu">Format ID Lama</option>
                                        </select>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <select id="filterReusedStatus" class="form-select form-select-sm">
                                            <option value="all">Semua Siklus</option>
                                            <option value="normal">Normal (&lt;18x)</option>
                                            <option value="warning">Warning (18–20x)</option>
                                            <option value="max">Maksimal (&ge;21x)</option>
                                        </select>
                                    </div>
                                    <div class="col-4 col-md-1">
                                        <select id="filterCondition" class="form-select form-select-sm">
                                            <option value="all">Fisik</option>
                                            <option value="OK">OK</option>
                                            <option value="NOT_OK">NOT OK</option>
                                        </select>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <select id="filterTagIssue" class="form-select form-select-sm">
                                            <option value="all">Semua Tag</option>
                                            <option value="any_missing">Ada Tag Rusak/Hilang</option>
                                            <option value="missing_barcode">Barcode Rusak</option>
                                            <option value="missing_rfid">RFID Rusak</option>
                                            <option value="missing_nti">NTI Rusak</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table km-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3" style="width:45px">No</th>
                                            <th class="km-sortable-th" data-sort="id_kempu">ID Kempu <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="no_po">RFID / SPB / No. PO <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="location">Lokasi <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="status">Status <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="reused" style="min-width:130px">
                                                Siklus Reused <i class="ri-arrow-up-down-line km-sort-icon ms-1"></i>
                                            </th>
                                            <th class="km-sortable-th" data-sort="photos">Dokumentasi Foto
                                                (Before/After) <i class="ri-arrow-up-down-line km-sort-icon ms-1"></i>
                                            </th>
                                            <th class="km-sortable-th" data-sort="condition">Fisik &amp; Tag <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="last_scanned_at">Aktivitas Terakhir
                                                <i class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center pe-3" style="width:110px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableKempuBody">
                                        <tr>
                                            <td colspan="10" class="text-center py-5 km-text-muted">
                                                <i class="ri-loader-4-line ri-spin fs-24 d-block mb-1"></i>
                                                Memuat data traceability kempu...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div
                                class="p-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="km-text-muted fs-12">
                                    Menampilkan <strong class="km-text-strong" id="paginationFrom">0</strong> –
                                    <strong class="km-text-strong" id="paginationTo">0</strong>
                                    dari <strong class="km-text-strong" id="paginationTotal">0</strong> unit kempu
                                </div>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination pagination-sm mb-0" id="paginationContainer"></ul>
                                </nav>
                            </div>
                        </div>

                        {{-- TAB 2: STORY / RIWAYAT SCAN PER PERIODE & AREA --}}
                        <div class="tab-pane fade" id="paneStoryScan" role="tabpanel">
                            <div class="p-3 p-lg-4 border-bottom">
                                <div
                                    class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold km-text-strong mb-0">
                                            <i class="ri-history-line text-info me-1"></i>
                                            Story / Riwayat Aktivitas Scan Kempu per Periode &amp; Area
                                        </h6>
                                        <small class="km-text-muted">Cek kempu apa saja yang discan pada tanggal dan
                                            area tertentu (mis. WFG, Produksi, QC, WPM, PAS, ENG)</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" id="btnStoryReset"
                                            class="btn btn-sm btn-outline-secondary">
                                            <i class="ri-filter-off-line me-1"></i>Reset
                                        </button>
                                        <button type="button" id="btnStoryExport" class="btn btn-sm btn-success">
                                            <i class="ri-file-excel-2-line me-1"></i>Export Story Excel
                                        </button>
                                    </div>
                                </div>

                                {{-- Quick Date Presets --}}
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                    <span class="km-text-muted fs-11 fw-bold text-uppercase">Periode Cepat:</span>
                                    <button type="button" class="km-chip btn-story-preset active"
                                        data-preset="today">Hari Ini</button>
                                    <button type="button" class="km-chip btn-story-preset"
                                        data-preset="yesterday">Kemarin</button>
                                    <button type="button" class="km-chip btn-story-preset" data-preset="7">7
                                        Hari</button>
                                    <button type="button" class="km-chip btn-story-preset" data-preset="30">30
                                        Hari</button>
                                    <button type="button" class="km-chip btn-story-preset" data-preset="all">Semua
                                        Tanggal</button>
                                </div>

                                {{-- Filter Controls --}}
                                <div class="row g-2 mb-3">
                                    <div class="col-6 col-md-2">
                                        <label class="form-label km-text-muted mb-1" style="font-size:10.5px">Dari
                                            Tanggal</label>
                                        <input type="date" id="storyStartDate"
                                            class="form-control form-control-sm"
                                            value="{{ now()->format('Y-m-d') }}">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label km-text-muted mb-1" style="font-size:10.5px">Sampai
                                            Tanggal</label>
                                        <input type="date" id="storyEndDate" class="form-control form-control-sm"
                                            value="{{ now()->format('Y-m-d') }}">
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label km-text-muted mb-1" style="font-size:10.5px">Area /
                                            Stage Scan</label>
                                        <select id="storyStage" class="form-select form-select-sm">
                                            <option value="all">Semua Area</option>
                                            <option value="WPM">WPM (Packaging)</option>
                                            <option value="QC_PM">QC PM</option>
                                            <option value="PRODUKSI">Produksi</option>
                                            <option value="QC_PROSES">QC Proses</option>
                                            <option value="WFG">WFG (Finish Goods)</option>
                                            <option value="PAS">Warehouse PT PAS</option>
                                            <option value="ENG">Workshop ENG</option>
                                            <option value="FORCE_ONLY">Khusus Force Scan</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <label class="form-label km-text-muted mb-1" style="font-size:10.5px">Hasil
                                            Scan</label>
                                        <select id="storyResult" class="form-select form-select-sm">
                                            <option value="all">Semua Hasil</option>
                                            <option value="OK">OK / Release</option>
                                            <option value="HOLD">Hold</option>
                                            <option value="REJECT_REPRO">Reject / Repro</option>
                                            <option value="SCRAPPED">Scrap</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label km-text-muted mb-1" style="font-size:10.5px">Cari ID
                                            Kempu / Aksi / PO / Operator</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text km-input-addon border-end-0"><i
                                                    class="ri-search-line"></i></span>
                                            <input type="text" id="storySearch"
                                                class="form-control border-start-0"
                                                placeholder="Ketik ID Kempu, nama operator, No. PO...">
                                            <button type="button" id="btnStoryApply"
                                                class="btn btn-primary fw-semibold">Terapkan</button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Live Summary Strip --}}
                                <div
                                    class="p-2 px-3 rounded-3 km-surface-soft border d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-3 fs-12">
                                        <span>Total Scan: <strong class="km-text-strong fs-14"
                                                id="storySummaryTotal">0</strong></span>
                                        <span>Kempu Unik: <strong class="text-primary fs-14"
                                                id="storySummaryUnique">0</strong></span>
                                        <span>Force Scan: <strong class="text-danger fs-14"
                                                id="storySummaryForce">0</strong></span>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1" id="storyActionPills">
                                        {{-- Populated dynamically by JS --}}
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table km-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3" style="width:45px">No</th>
                                            <th class="km-sortable-th" data-sort="created_at">Waktu Scan <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="id_kempu">ID Kempu <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="stage">Area / Stage <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="action">Aktivitas / Aksi <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="action_result">Status <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="route">Rute Perpindahan <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="reused_count">Siklus
                                                &amp; PO <i class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="operator">Operator <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="km-sortable-th" data-sort="notes">Foto / Catatan <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center pe-3" style="width:90px">Detail</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableStoryBody">
                                        <tr>
                                            <td colspan="11" class="text-center py-5 km-text-muted">
                                                <i class="ri-loader-4-line ri-spin fs-24 d-block mb-1"></i>
                                                Memuat riwayat scan...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div
                                class="p-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="km-text-muted fs-12">
                                    Menampilkan <strong class="km-text-strong" id="storyFrom">0</strong> – <strong
                                        class="km-text-strong" id="storyTo">0</strong>
                                    dari <strong class="km-text-strong" id="storyTotal">0</strong> transaksi scan
                                </div>
                                <nav aria-label="Story pagination">
                                    <ul class="pagination pagination-sm mb-0" id="storyPagination"></ul>
                                </nav>
                            </div>
                        </div>

                        {{-- TAB 3: STOCK BY DATE (SNAPSHOT 00:00 WIB) --}}
                        <div class="tab-pane fade" id="paneStockByDate" role="tabpanel">
                            <div class="p-3 p-lg-4 border-bottom">
                                <div
                                    class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold km-text-strong mb-0">
                                            <i class="ri-calendar-check-line text-success me-1"></i>
                                            Stock Kempu by Date per Area (Cut-Off 00:00 WIB)
                                        </h6>
                                        <small class="km-text-muted">Snapshot otomatis setiap hari pukul <strong>00:00
                                                WIB</strong>. Kempu <strong>In Transit</strong> otomatis dihitung
                                            sebagai stok sementara area tujuan.</small>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        {{-- <button type="button" id="btnSyncStockByDateNow"
                                            class="btn btn-sm btn-primary fw-semibold">
                                            <i class="ri-camera-line me-1"></i>Snapshot Sekarang
                                        </button> --}}
                                        <button type="button" id="btnExportStockByDate"
                                            class="btn btn-sm btn-success fw-semibold">
                                            <i class="ri-file-excel-2-line me-1"></i>Export Excel
                                        </button>
                                    </div>
                                </div>

                                <div id="stockByDateFeedback" class="alert d-none py-2 px-3 fs-12 mb-3"
                                    role="alert">
                                </div>

                                {{-- Quick Date Presets & Date Range Filter --}}
                                <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="km-text-muted fs-11 fw-bold text-uppercase">Periode:</span>
                                        <button type="button" class="km-chip btn-sbd-preset" data-preset="7">7
                                            Hari</button>
                                        <button type="button" class="km-chip btn-sbd-preset active"
                                            data-preset="30">30 Hari</button>
                                        <button type="button" class="km-chip btn-sbd-preset" data-preset="90">90
                                            Hari</button>
                                        <button type="button" class="km-chip btn-sbd-preset"
                                            data-preset="all">Semua</button>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-end gap-2">
                                        <div>
                                            <label class="form-label km-text-muted mb-1" style="font-size:10.5px">Dari
                                                Tanggal</label>
                                            <input type="date" id="sbdStartDate"
                                                class="form-control form-control-sm"
                                                value="{{ now()->subDays(29)->format('Y-m-d') }}">
                                        </div>
                                        <div>
                                            <label class="form-label km-text-muted mb-1"
                                                style="font-size:10.5px">Sampai Tanggal</label>
                                            <input type="date" id="sbdEndDate"
                                                class="form-control form-control-sm"
                                                value="{{ now()->format('Y-m-d') }}">
                                        </div>
                                        <button type="button" id="btnSbdApply"
                                            class="btn btn-sm btn-primary fw-semibold">Terapkan</button>
                                    </div>
                                </div>

                                {{-- Live Real-Time Area Stock Strip --}}
                                <div class="p-3 rounded-3 km-surface-soft border">
                                    <div
                                        class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <span class="fs-11 fw-bold text-uppercase text-primary">
                                            <i class="ri-pulse-line me-1"></i>Stok Live Saat Ini (Termasuk In Transit →
                                            Area Tujuan)
                                        </span>
                                        <span class="fs-11 km-text-muted" id="sbdLiveComputedAt">Memuat...</span>
                                    </div>
                                    <div class="row g-2" id="sbdLiveCardsRow">
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">WPM</div>
                                                <div class="fs-16 fw-bold km-text-strong" id="sbdLiveWpm">-</div>
                                                <div class="fs-10 text-info" id="sbdLiveTransitWpm"></div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">PRD</div>
                                                <div class="fs-16 fw-bold km-text-strong" id="sbdLivePrd">-</div>
                                                <div class="fs-10 text-info" id="sbdLiveTransitPrd"></div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">WFG</div>
                                                <div class="fs-16 fw-bold km-text-strong" id="sbdLiveWfg">-</div>
                                                <div class="fs-10 text-info" id="sbdLiveTransitWfg"></div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">PAS</div>
                                                <div class="fs-16 fw-bold km-text-strong" id="sbdLivePas">-</div>
                                                <div class="fs-10 text-info" id="sbdLiveTransitPas"></div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">QC PM</div>
                                                <div class="fs-16 fw-bold text-warning" id="sbdLiveQcPm">-</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">QC Proses</div>
                                                <div class="fs-16 fw-bold text-warning" id="sbdLiveQcProses">-</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">ENG Workshop</div>
                                                <div class="fs-16 fw-bold km-text-strong" id="sbdLiveEng">-</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 col-lg">
                                            <div class="p-2 rounded border bg-transparent text-center">
                                                <div class="fs-11 km-text-muted fw-semibold">Total Aktif</div>
                                                <div class="fs-16 fw-bold text-success" id="sbdLiveTotalActive">-
                                                </div>
                                                <div class="fs-10 km-text-muted" id="sbdLiveScrap">Scrap: 0</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table km-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3 text-center" style="width:45px">No</th>
                                            <th class="text-center km-sortable-th" data-sort="tanggal">Tanggal <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_wpm">WPM <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_prd">PRD <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_wfg">WFG <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_pas">PAS <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_qc_pm">QC PM <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_qc_proses">QC Proses
                                                <i class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_eng">ENG Workshop <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="total_active">Total
                                                Aktif <i class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="qty_scrap">Scrap <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center km-sortable-th" data-sort="total_all">Total Aset <i
                                                    class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                            <th class="text-center pe-3 km-sortable-th" data-sort="snapshot_at">Waktu
                                                Snapshot <i class="ri-arrow-up-down-line km-sort-icon ms-1"></i></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableStockByDateBody">
                                        <tr>
                                            <td colspan="13" class="text-center py-5 km-text-muted">
                                                <i class="ri-loader-4-line ri-spin fs-24 d-block mb-1"></i>
                                                Memuat data Stock by Date...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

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
                                <h5 class="modal-title fw-bold text-white mb-0">Detail Traceability &amp; Dokumentasi
                                    Kempu</h5>
                                <span class="fs-12 text-white-50" id="modalHistorySubtitle">ID Kempu: -</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-3 p-lg-4">
                        {{-- Quick Profile Card --}}
                        <div class="p-3 rounded-3 km-surface-soft border mb-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-sm-6 col-lg-3">
                                    <div class="fs-11 km-text-muted text-uppercase fw-semibold">ID Kempu &amp; RFID
                                    </div>
                                    <div class="d-flex align-items-center gap-1 mt-1">
                                        <span class="fw-bold fs-15 km-text-strong font-monospace"
                                            id="modalKempuId">-</span>
                                        <span id="modalKempuFormatBadge"></span>
                                    </div>
                                    <div class="fs-11 km-text-muted mt-1" id="modalKempuRfid">RFID: -</div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="fs-11 km-text-muted text-uppercase fw-semibold">Lokasi &amp; Status
                                    </div>
                                    <div class="mt-1" id="modalKempuLocBadge">-</div>
                                    <div class="fs-11 km-text-muted mt-1" id="modalKempuStatus">-</div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="fs-11 km-text-muted text-uppercase fw-semibold">Siklus Reused</div>
                                    <div class="fw-bold fs-14 km-text-strong mt-1" id="modalKempuReused">0 / 21x</div>
                                    <div class="reused-track mt-1">
                                        <div class="h-100 bg-success" id="modalReusedProgress" style="width:0%">
                                        </div>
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
                                <span><i class="ri-file-list-3-line text-primary me-1"></i>No. SPB: <strong
                                        class="km-text-strong" id="modalKempuSpb">-</strong></span>
                                <span><i class="ri-shopping-bag-3-line text-info me-1"></i>No. PO Terakhir: <strong
                                        class="km-text-strong" id="modalKempuPo">-</strong></span>
                                <span><i class="ri-calendar-line text-success me-1"></i>Tgl GR: <strong
                                        class="km-text-strong" id="modalKempuGrDate">-</strong></span>
                            </div>
                        </div>

                        {{-- Tabs inside Modal --}}
                        <ul class="nav nav-pills gap-2 mb-3" id="modalTraceTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active py-1 px-3 fs-12 fw-semibold" id="tabPhotosBtn"
                                    data-bs-toggle="pill" data-bs-target="#tabPhotosPane" type="button"
                                    role="tab">
                                    <i class="ri-image-2-line me-1"></i>Dokumentasi Foto per Siklus <span
                                        class="badge bg-dark bg-opacity-25 text-reset ms-1"
                                        id="modalCycleCountBadge">0</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 fs-12 fw-semibold" id="tabTimelineBtn"
                                    data-bs-toggle="pill" data-bs-target="#tabTimelinePane" type="button"
                                    role="tab">
                                    <i class="ri-history-line me-1"></i>Timeline Audit Trail <span
                                        class="badge bg-dark bg-opacity-25 text-reset ms-1"
                                        id="modalHistoryCountBadge">0</span>
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            {{-- Tab 1: Multi-Cycle Before/After Photos --}}
                            <div class="tab-pane fade show active" id="tabPhotosPane" role="tabpanel">
                                <div id="modalCyclesContainer">
                                    <div class="text-center py-4 km-text-muted">Memuat dokumentasi foto...</div>
                                </div>
                            </div>

                            {{-- Tab 2: Audit Trail Timeline --}}
                            <div class="tab-pane fade" id="tabTimelinePane" role="tabpanel">
                                <div class="km-timeline-wrap" id="modalTimelineContainer">
                                    <div class="text-center py-4 km-text-muted">Memuat riwayat pergerakan...</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-secondary"
                            data-bs-dismiss="modal">Tutup</button>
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
                            <a href="#" target="_blank" id="lightboxOpenOriginal"
                                class="btn btn-xs btn-outline-light py-1 px-2 fs-11">
                                <i class="ri-external-link-line me-1"></i>Buka Asli
                            </a>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                                aria-label="Close"></button>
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

        {{-- Camera Quick Trace Modal --}}
        <div class="modal fade" id="modalCameraTrace" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content km-card border-0 shadow-lg">
                    <div class="modal-header border-bottom py-2 px-3">
                        <h6 class="modal-title fw-bold km-text-strong mb-0">
                            <i class="ri-camera-lens-line text-primary me-1"></i> Scan Barcode / QR Kempu
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="km-text-muted" id="cameraTraceStatus">Mengaktifkan kamera...</small>
                            <button type="button" class="btn btn-xs btn-outline-secondary"
                                id="btnSwitchCamTrace">
                                <i class="ri-camera-switch-line me-1"></i> Ganti Kamera
                            </button>
                        </div>
                        <div id="dashboardKempuReader" class="rounded overflow-hidden bg-dark"
                            style="min-height: 260px;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 100% Local JS Dependencies --}}
        <script src="{{ asset('material/assets/js/jquery.min.js') }}"></script>
        <script src="{{ asset('material/assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('material/assets/libs/apexcharts/apexcharts.min.js') }}"></script>
        <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

        {{-- Top Bar Clock, Theme & Fullscreen Controller --}}
        <script>
            (function() {
                function tickClock() {
                    const now = new Date();
                    const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    const dateStr = days[now.getDay()] + ', ' + String(now.getDate()).padStart(2, '0') + ' ' + months[now
                        .getMonth()] + ' ' + now.getFullYear();
                    const timeStr = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2,
                        '0') + ':' + String(now.getSeconds()).padStart(2, '0');
                    const dEl = document.getElementById('tvLiveDate');
                    const cEl = document.getElementById('tvLiveClock');
                    if (dEl) dEl.textContent = dateStr;
                    if (cEl) cEl.textContent = timeStr;
                }
                tickClock();
                setInterval(tickClock, 1000);

                function syncThemeBtn() {
                    const dark = document.documentElement.getAttribute('data-layout-mode') === 'dark';
                    const icon = document.getElementById('tvThemeIcon');
                    const label = document.getElementById('tvThemeLabel');
                    if (icon) icon.className = dark ? 'ri-sun-line text-warning' : 'ri-moon-line';
                    if (label) label.textContent = dark ? 'Light' : 'Dark';
                }
                syncThemeBtn();

                document.getElementById('btnTvThemeToggle')?.addEventListener('click', function() {
                    const isDark = document.documentElement.getAttribute('data-layout-mode') === 'dark';
                    const next = isDark ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-layout-mode', next);
                    document.documentElement.setAttribute('data-bs-theme', next);
                    localStorage.setItem('kempu_dashboard_theme', next);
                    syncThemeBtn();
                });

                document.getElementById('btnTvFullscreen')?.addEventListener('click', function() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen?.().catch(() => {});
                    } else {
                        document.exitFullscreen?.().catch(() => {});
                    }
                });

                document.addEventListener('fullscreenchange', function() {
                    const icon = document.getElementById('tvFsIcon');
                    if (icon) {
                        icon.className = document.fullscreenElement ? 'ri-fullscreen-exit-line' :
                            'ri-fullscreen-line';
                    }
                });
            })();
        </script>

        <script>
            (function() {
                const URLS = {
                    kpi: "{{ route('api.kempu.dashboard.kpi') }}",
                    charts: "{{ route('api.kempu.dashboard.charts') }}",
                    data: "{{ route('api.kempu.dashboard.data') }}",
                    recent: "{{ route('api.kempu.dashboard.recent_scans') }}",
                    scanHistory: "{{ route('api.kempu.dashboard.scan_history') }}",
                    scanHistoryExport: "{{ route('api.kempu.dashboard.scan_history_export') }}",
                    stockByDate: "{{ route('api.kempu.dashboard.stock_by_date') }}",
                    stockByDateSync: "{{ route('api.kempu.dashboard.stock_by_date_sync') }}",
                    stockByDateExport: "{{ route('api.kempu.dashboard.stock_by_date_export') }}",
                    photoFeed: "{{ route('api.kempu.dashboard.photo_feed') }}",
                    historyBase: "{{ url('/api/kempu/dashboard/history') }}",
                    exportBase: "{{ route('api.kempu.dashboard.export') }}",
                };

                const LOCATION_LABELS = {
                    'WPM': 'Gudang WPM',
                    'QC_PM': 'QC PM',
                    'PRODUKSI': 'Produksi',
                    'QC_PROSES': 'QC Proses',
                    'WFG': 'Gudang WFG',
                    'WAREHOUSE_PAS': 'Whs PT PAS',
                    'PAS': 'Whs PT PAS',
                    'ENGINEERING_WORKSHOP': 'Workshop ENG',
                    'ENG': 'Workshop ENG',
                    'IN_TRANSIT': 'In Transit',
                    'SCRAP': 'Scrap / Afkir',
                    'PRODUKSI_FORCE': 'Produksi (Force)',
                    'QC_FORCE': 'QC (Force)',
                };

                const LOCATION_PILLS = {
                    'WPM': 'km-pill-primary',
                    'QC_PM': 'km-pill-warn',
                    'PRODUKSI': 'km-pill-info',
                    'QC_PROSES': 'km-pill-warn',
                    'WFG': 'km-pill-ok',
                    'WAREHOUSE_PAS': 'km-pill-purple',
                    'PAS': 'km-pill-purple',
                    'ENGINEERING_WORKSHOP': 'km-pill-neutral',
                    'ENG': 'km-pill-neutral',
                    'IN_TRANSIT': 'km-pill-info',
                    'SCRAP': 'km-pill-danger',
                    'PRODUKSI_FORCE': 'km-pill-danger',
                    'QC_FORCE': 'km-pill-danger',
                };

                const LOCATION_DOT_COLORS = {
                    'WPM': '#4f46e5',
                    'QC_PM': '#f59e0b',
                    'PRODUKSI': '#0ea5e9',
                    'QC_PROSES': '#f97316',
                    'WFG': '#10b981',
                    'WAREHOUSE_PAS': '#8b5cf6',
                    'PAS': '#8b5cf6',
                    'ENGINEERING_WORKSHOP': '#64748b',
                    'ENG': '#64748b',
                    'IN_TRANSIT': '#06b6d4',
                    'SCRAP': '#ef4444',
                    'PRODUKSI_FORCE': '#ef4444',
                    'QC_FORCE': '#ef4444',
                };

                function renderLocationTag(locKey, customLabel) {
                    const key = (locKey || '').toString().toUpperCase().trim();
                    const label = customLabel || LOCATION_LABELS[key] || (locKey || '-');
                    const dotColor = LOCATION_DOT_COLORS[key] || '#94a3b8';
                    return `<span class="loc-tag" title="Lokasi / Area: ${esc(label)}"><span class="loc-dot" style="background:${dotColor}"></span>${esc(label)}</span>`;
                }

                const STATUS_BADGE_MAP = {
                    // Pending / GR / Registered
                    'REGISTERED': {
                        cls: 'st-pill-pending',
                        icon: 'ri-file-add-line'
                    },
                    'GR_COMPLETED': {
                        cls: 'st-pill-pending',
                        icon: 'ri-checkbox-indeterminate-line'
                    },
                    'QC_PM_PENDING': {
                        cls: 'st-pill-pending',
                        icon: 'ri-time-line'
                    },
                    'QC_PRE_CUCI_PENDING': {
                        cls: 'st-pill-pending',
                        icon: 'ri-time-line'
                    },
                    'QC_AFTER_FILLING_PENDING': {
                        cls: 'st-pill-pending',
                        icon: 'ri-time-line'
                    },
                    // In Transit / Transfer Out
                    'WPM_TRANSFER_OUT_TO_PROD': {
                        cls: 'st-pill-transit',
                        icon: 'ri-truck-line'
                    },
                    'PROD_TRANSFER_OUT_TO_WFG': {
                        cls: 'st-pill-transit',
                        icon: 'ri-truck-line'
                    },
                    'WFG_TRANSFER_OUT_TO_PAS': {
                        cls: 'st-pill-transit',
                        icon: 'ri-truck-line'
                    },
                    'PAS_TRANSFER_OUT_TO_BAS': {
                        cls: 'st-pill-transit',
                        icon: 'ri-truck-line'
                    },
                    // Diterima / Transfer In
                    'WPM_TRANSFER_IN_FROM_PAS': {
                        cls: 'st-pill-received',
                        icon: 'ri-inbox-archive-line'
                    },
                    'PROD_TRANSFER_IN_FROM_WPM': {
                        cls: 'st-pill-received',
                        icon: 'ri-inbox-archive-line'
                    },
                    'WFG_TRANSFER_IN_FROM_PROD': {
                        cls: 'st-pill-received',
                        icon: 'ri-inbox-archive-line'
                    },
                    'PAS_TRANSFER_IN_FROM_BAS': {
                        cls: 'st-pill-received',
                        icon: 'ri-inbox-archive-line'
                    },
                    // Produksi Proses
                    'PROD_CUCI_KEMPU': {
                        cls: 'st-pill-cuci',
                        icon: 'ri-water-flash-line'
                    },
                    'PROD_FILLING_DRAFT': {
                        cls: 'st-pill-draft',
                        icon: 'ri-draft-line'
                    },
                    'PROD_FILLING_KEMPU': {
                        cls: 'st-pill-filled',
                        icon: 'ri-drop-line'
                    },
                    // QC Release
                    'QC_PM_RELEASE': {
                        cls: 'st-pill-release',
                        icon: 'ri-checkbox-circle-line'
                    },
                    'QC_PRE_CUCI_RELEASE': {
                        cls: 'st-pill-release',
                        icon: 'ri-checkbox-circle-line'
                    },
                    'QC_AFTER_FILLING_RELEASE': {
                        cls: 'st-pill-release',
                        icon: 'ri-shield-check-line'
                    },
                    // QC Hold
                    'QC_PM_HOLD': {
                        cls: 'st-pill-hold',
                        icon: 'ri-pause-circle-line'
                    },
                    'QC_PRE_CUCI_HOLD': {
                        cls: 'st-pill-hold',
                        icon: 'ri-pause-circle-line'
                    },
                    'QC_AFTER_FILLING_HOLD': {
                        cls: 'st-pill-hold',
                        icon: 'ri-pause-circle-line'
                    },
                    // Repro / Retur
                    'QC_AFTER_FILLING_REPRO': {
                        cls: 'st-pill-repro',
                        icon: 'ri-loop-left-line'
                    },
                    'PROD_REPRO_KEMPU': {
                        cls: 'st-pill-repro',
                        icon: 'ri-loop-left-line'
                    },
                    'WFG_RETUR_FROM_PAS': {
                        cls: 'st-pill-repro',
                        icon: 'ri-arrow-go-back-line'
                    },
                    'PROD_TRANSFER_IN_FROM_WFG': {
                        cls: 'st-pill-repro',
                        icon: 'ri-arrow-go-back-line'
                    },
                    // Repair ENG
                    'ENG_REPAIR': {
                        cls: 'st-pill-repair',
                        icon: 'ri-tools-line'
                    },
                    // Reject / Scrap
                    'QC_AFTER_FILLING_REJECT': {
                        cls: 'st-pill-danger',
                        icon: 'ri-close-circle-line'
                    },
                    'WFG_REJECT_FROM_PROD': {
                        cls: 'st-pill-danger',
                        icon: 'ri-close-circle-line'
                    },
                    'ENG_SCRAP_PRODUKSI': {
                        cls: 'st-pill-danger',
                        icon: 'ri-delete-bin-line'
                    },
                    'SCRAPPED': {
                        cls: 'st-pill-danger',
                        icon: 'ri-forbid-line'
                    },
                };

                function renderStatusBadge(statusCode, statusLabel) {
                    const code = (statusCode || '').toString().toUpperCase().trim();
                    const text = statusLabel || normalizeKempuStatus(statusCode) || '-';
                    let cfg = STATUS_BADGE_MAP[code];
                    if (!cfg) {
                        if (code.includes('DRAFT')) cfg = {
                            cls: 'st-pill-draft',
                            icon: 'ri-draft-line'
                        };
                        else if (code.includes('RELEASE') || code.includes('PASSED')) cfg = {
                            cls: 'st-pill-release',
                            icon: 'ri-checkbox-circle-line'
                        };
                        else if (code.includes('HOLD')) cfg = {
                            cls: 'st-pill-hold',
                            icon: 'ri-pause-circle-line'
                        };
                        else if (code.includes('REPRO') || code.includes('RETUR')) cfg = {
                            cls: 'st-pill-repro',
                            icon: 'ri-loop-left-line'
                        };
                        else if (code.includes('REPAIR')) cfg = {
                            cls: 'st-pill-repair',
                            icon: 'ri-tools-line'
                        };
                        else if (code.includes('REJECT') || code.includes('SCRAP')) cfg = {
                            cls: 'st-pill-danger',
                            icon: 'ri-close-circle-line'
                        };
                        else if (code.includes('TRANSFER_OUT') || code.includes('TRANSIT')) cfg = {
                            cls: 'st-pill-transit',
                            icon: 'ri-truck-line'
                        };
                        else if (code.includes('TRANSFER_IN') || code.includes('RECEIVED')) cfg = {
                            cls: 'st-pill-received',
                            icon: 'ri-inbox-archive-line'
                        };
                        else if (code.includes('CUCI')) cfg = {
                            cls: 'st-pill-cuci',
                            icon: 'ri-water-flash-line'
                        };
                        else if (code.includes('FILLING')) cfg = {
                            cls: 'st-pill-filled',
                            icon: 'ri-drop-line'
                        };
                        else cfg = {
                            cls: 'st-pill-pending',
                            icon: 'ri-information-line'
                        };
                    }
                    return `<span class="st-pill ${cfg.cls}" title="${esc(text)}"><i class="${cfg.icon}"></i>${esc(text)}</span>`;
                }

                const ACTION_RESULT_MAP = {
                    'OK': {
                        cls: 'st-pill-release',
                        icon: 'ri-checkbox-circle-line',
                        label: 'OK'
                    },
                    'RELEASE': {
                        cls: 'st-pill-release',
                        icon: 'ri-shield-check-line',
                        label: 'RELEASE'
                    },
                    'PASSED': {
                        cls: 'st-pill-release',
                        icon: 'ri-checkbox-circle-line',
                        label: 'PASSED'
                    },
                    'SUCCESS': {
                        cls: 'st-pill-release',
                        icon: 'ri-checkbox-circle-line',
                        label: 'SUCCESS'
                    },
                    'RESTORED': {
                        cls: 'st-pill-release',
                        icon: 'ri-refresh-line',
                        label: 'RESTORED'
                    },
                    'DRAFT': {
                        cls: 'st-pill-draft',
                        icon: 'ri-draft-line',
                        label: 'DRAFT'
                    },
                    'RECEIVED': {
                        cls: 'st-pill-received',
                        icon: 'ri-inbox-archive-line',
                        label: 'RECEIVED'
                    },
                    'TRANSFERRED': {
                        cls: 'st-pill-transit',
                        icon: 'ri-truck-line',
                        label: 'TRANSFERRED'
                    },
                    'REGISTERED': {
                        cls: 'st-pill-pending',
                        icon: 'ri-file-add-line',
                        label: 'REGISTERED'
                    },
                    'HOLD': {
                        cls: 'st-pill-hold',
                        icon: 'ri-pause-circle-line',
                        label: 'HOLD'
                    },
                    'EXPIRED_CUCI': {
                        cls: 'st-pill-hold',
                        icon: 'ri-time-line',
                        label: 'EXPIRED > H+3'
                    },
                    'REPRO': {
                        cls: 'st-pill-repro',
                        icon: 'ri-loop-left-line',
                        label: 'REPRO'
                    },
                    'REPRO_COMPLETED': {
                        cls: 'st-pill-cuci',
                        icon: 'ri-checkbox-multiple-line',
                        label: 'REPRO SELESAI'
                    },
                    'BISA_REPAIR': {
                        cls: 'st-pill-repair',
                        icon: 'ri-tools-line',
                        label: 'BISA REPAIR'
                    },
                    'NOT_OK': {
                        cls: 'st-pill-danger',
                        icon: 'ri-close-circle-line',
                        label: 'NOT OK'
                    },
                    'REJECT': {
                        cls: 'st-pill-danger',
                        icon: 'ri-close-circle-line',
                        label: 'REJECT'
                    },
                    'TIDAK_BISA_REPAIR': {
                        cls: 'st-pill-danger',
                        icon: 'ri-error-warning-line',
                        label: 'TDK BISA REPAIR'
                    },
                    'SCRAPPED': {
                        cls: 'st-pill-danger',
                        icon: 'ri-forbid-line',
                        label: 'SCRAPPED'
                    },
                    'BA_SCRAP': {
                        cls: 'st-pill-danger',
                        icon: 'ri-delete-bin-line',
                        label: 'BA SCRAP'
                    },
                    'DEACTIVATED': {
                        cls: 'st-pill-danger',
                        icon: 'ri-shut-down-line',
                        label: 'NONAKTIF'
                    },
                };

                function renderActionResultBadge(actionResult, actionText) {
                    const code = (actionResult || '').toString().toUpperCase().trim();
                    let cfg = ACTION_RESULT_MAP[code];
                    if (!cfg) {
                        const actUp = (actionText || '').toString().toUpperCase();
                        if (code.includes('DRAFT') || actUp.includes('SIMPAN SEMENTARA')) {
                            cfg = {
                                cls: 'st-pill-draft',
                                icon: 'ri-draft-line',
                                label: actionResult || 'DRAFT'
                            };
                        } else if (code.includes('HOLD')) {
                            cfg = {
                                cls: 'st-pill-hold',
                                icon: 'ri-pause-circle-line',
                                label: actionResult || 'HOLD'
                            };
                        } else if (code.includes('REPRO')) {
                            cfg = {
                                cls: 'st-pill-repro',
                                icon: 'ri-loop-left-line',
                                label: actionResult || 'REPRO'
                            };
                        } else if (code.includes('REPAIR')) {
                            cfg = {
                                cls: 'st-pill-repair',
                                icon: 'ri-tools-line',
                                label: actionResult || 'REPAIR'
                            };
                        } else if (code.includes('REJECT') || code.includes('SCRAP') || code.includes('NOT_OK')) {
                            cfg = {
                                cls: 'st-pill-danger',
                                icon: 'ri-close-circle-line',
                                label: actionResult || 'REJECT'
                            };
                        } else {
                            cfg = {
                                cls: 'st-pill-pending',
                                icon: 'ri-information-line',
                                label: actionResult || '-'
                            };
                        }
                    }
                    return `<span class="st-pill ${cfg.cls}"><i class="${cfg.icon}"></i>${esc(cfg.label)}</span>`;
                }

                function getActionBadgeConfig(actionText, actionResult) {
                    const act = (actionText || '').toString().toUpperCase().trim();
                    const res = (actionResult || '').toString().toUpperCase().trim();

                    // 1. Draft / Simpan Sementara
                    if (act.includes('DRAFT') || act.includes('SIMPAN SEMENTARA') || res === 'DRAFT') {
                        return {
                            cls: 'st-pill-draft',
                            icon: 'ri-draft-line',
                            dot: '#d97706'
                        };
                    }
                    // 1b. Expired Cuci (> H+3)
                    if (act.includes('EXPIRED') || act.includes('KADALUARSA') || res === 'EXPIRED_CUCI') {
                        return {
                            cls: 'st-pill-hold',
                            icon: 'ri-time-line',
                            dot: '#ea580c'
                        };
                    }
                    // 2. Scrap / Nonaktif / Repair Gagal
                    if (
                        act.includes('SCRAP') ||
                        act.includes('NONAKTIF') ||
                        act.includes('PENONAKTIFAN') ||
                        act.includes('TIDAK BISA REPAIR') ||
                        act.includes('REPAIR GAGAL') || ['SCRAPPED', 'BA_SCRAP', 'TIDAK_BISA_REPAIR', 'DEACTIVATED']
                        .includes(res)
                    ) {
                        return {
                            cls: 'st-pill-danger',
                            icon: 'ri-forbid-line',
                            dot: '#dc2626'
                        };
                    }
                    // 3. Repro (cek sebelum Reject karena ada "After Filling Repro (Produk Reject)")
                    if (act.includes('REPRO') || res === 'REPRO' || res === 'REPRO_COMPLETED') {
                        return {
                            cls: 'st-pill-repro',
                            icon: 'ri-loop-left-line',
                            dot: '#a21caf'
                        };
                    }
                    // 4. Reject / Not OK (cek sebelum Repair karena ada "Reject (Kirim Repair)")
                    if (act.includes('REJECT') || res === 'NOT_OK' || res === 'REJECT') {
                        return {
                            cls: 'st-pill-danger',
                            icon: 'ri-close-circle-line',
                            dot: '#dc2626'
                        };
                    }
                    // 5. Hold / Ditahan
                    if (act.includes('HOLD') || act.includes('DITAHAN') || act.includes('TAHAN') || res === 'HOLD') {
                        return {
                            cls: 'st-pill-hold',
                            icon: 'ri-pause-circle-line',
                            dot: '#ea580c'
                        };
                    }
                    // 6. Repair Workshop ENG
                    if (act.includes('REPAIR') || res === 'BISA_REPAIR') {
                        return {
                            cls: 'st-pill-repair',
                            icon: 'ri-tools-line',
                            dot: '#ca8a04'
                        };
                    }
                    // 7. QC Release / Lolos / Pemulihan
                    if (
                        act.includes('LOLOS') ||
                        act.includes('RELEASE') ||
                        act.includes('PASSED') ||
                        act.includes('PEMULIHAN') || ['RELEASE', 'PASSED', 'RESTORED'].includes(res)
                    ) {
                        return {
                            cls: 'st-pill-release',
                            icon: 'ri-shield-check-line',
                            dot: '#059669'
                        };
                    }
                    // 8. Cuci Kempu
                    if (act.includes('CUCI')) {
                        return {
                            cls: 'st-pill-cuci',
                            icon: 'ri-water-flash-line',
                            dot: '#0d9488'
                        };
                    }
                    // 9. Filling Kempu (Selesai)
                    if (act.includes('FILLING')) {
                        return {
                            cls: 'st-pill-filled',
                            icon: 'ri-drop-line',
                            dot: '#2563eb'
                        };
                    }
                    // 10. Retur
                    if (act.includes('RETUR')) {
                        return {
                            cls: 'st-pill-repro',
                            icon: 'ri-arrow-go-back-line',
                            dot: '#a21caf'
                        };
                    }
                    // 11. Transfer Out / In Transit
                    if (act.includes('TRANSFER OUT') || act.includes('TRANSIT') || res === 'TRANSFERRED') {
                        return {
                            cls: 'st-pill-transit',
                            icon: 'ri-truck-line',
                            dot: '#0284c7'
                        };
                    }
                    // 12. Transfer In / Diterima
                    if (act.includes('TRANSFER IN') || act.includes('DITERIMA') || res === 'RECEIVED') {
                        return {
                            cls: 'st-pill-received',
                            icon: 'ri-inbox-archive-line',
                            dot: '#4f46e5'
                        };
                    }
                    // 13. Pendaftaran GR / Master
                    if (act.includes('PENDAFTARAN') || act.includes('REGISTER') || act.includes(' GR') || res ===
                        'REGISTERED') {
                        return {
                            cls: 'st-pill-pending',
                            icon: 'ri-file-add-line',
                            dot: '#64748b'
                        };
                    }
                    // Fallback berbasis actionResult
                    if (['OK', 'SUCCESS'].includes(res)) {
                        return {
                            cls: 'st-pill-release',
                            icon: 'ri-checkbox-circle-line',
                            dot: '#059669'
                        };
                    }
                    return {
                        cls: 'st-pill-pending',
                        icon: 'ri-history-line',
                        dot: '#64748b'
                    };
                }

                function renderActionBadge(actionText, actionResult) {
                    const text = actionText || '-';
                    const cfg = getActionBadgeConfig(text, actionResult);
                    return `<span class="st-pill ${cfg.cls}" title="${esc(text)}"><i class="${cfg.icon}"></i>${esc(text)}</span>`;
                }

                function getResultBulletClass(actionResult, isForce) {
                    if (isForce) return 'bullet-danger';
                    const code = (actionResult || '').toString().toUpperCase().trim();
                    if (['OK', 'RELEASE', 'PASSED', 'SUCCESS', 'RESTORED', 'REPRO_COMPLETED'].includes(code))
                    return 'bullet-ok';
                    if (['DRAFT', 'BISA_REPAIR'].includes(code)) return 'bullet-warn';
                    if (['HOLD', 'EXPIRED_CUCI'].includes(code)) return 'bullet-hold';
                    if (code === 'REPRO') return 'bullet-repro';
                    if (['TRANSFERRED', 'RECEIVED'].includes(code)) return 'bullet-info';
                    if (['REGISTERED'].includes(code)) return 'bullet-neutral';
                    return 'bullet-danger';
                }

                const state = {
                    currentPage: 1,
                    sortBy: 'last_scanned_at',
                    sortDir: 'desc',
                    storyPage: 1,
                    storySortBy: 'created_at',
                    storySortDir: 'desc',
                    sbdSortBy: 'tanggal',
                    sbdSortDir: 'desc',
                    storyActionName: 'all',
                    trendDays: 7,
                    photoFilter: 'all',
                    autoTimer: null,
                    chartsCache: null,
                    chartsThemeMode: null,
                    photoGalleryRegistry: {}, // key -> array of {label, url, subtitle}
                    lightboxList: [],
                    lightboxIndex: 0,
                };

                let chartScanTrend = null;
                let chartLocation = null;
                let chartReused = null;
                let chartQc = null;

                function isDark() {
                    const h = document.documentElement;
                    return h.getAttribute('data-layout-mode') === 'dark' || h.getAttribute('data-bs-theme') === 'dark';
                }

                function fmt(n) {
                    if (n === null || n === undefined || isNaN(n)) return '0';
                    return Number(n).toLocaleString('id-ID');
                }

                function esc(str) {
                    if (str === null || str === undefined) return '-';
                    return String(str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                function setLastUpdated() {
                    const d = new Date();
                    const hh = String(d.getHours()).padStart(2, '0');
                    const mm = String(d.getMinutes()).padStart(2, '0');
                    const ss = String(d.getSeconds()).padStart(2, '0');
                    $('#lastUpdatedText').text('Update: ' + hh + ':' + mm + ':' + ss + ' WIB');
                }

                // =========================================================
                // LIGHTBOX CONTROLLER
                // =========================================================
                function openLightbox(galleryKey, startIdx) {
                    const list = state.photoGalleryRegistry[galleryKey] || [];
                    if (!list.length) return;
                    state.lightboxList = list;
                    state.lightboxIndex = Math.max(0, Math.min(startIdx || 0, list.length - 1));
                    renderLightboxFrame();
                    const modalEl = document.getElementById('modalPhotoLightbox');
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }

                function renderLightboxFrame() {
                    const item = state.lightboxList[state.lightboxIndex];
                    if (!item) return;
                    $('#lightboxImage').attr('src', item.url);
                    $('#lightboxTitle').text(item.title || item.label || 'Dokumentasi Foto');
                    $('#lightboxSubtitle').text(item.subtitle || '');
                    $('#lightboxCounter').text((state.lightboxIndex + 1) + ' / ' + state.lightboxList.length);
                    $('#lightboxOpenOriginal').attr('href', item.url);

                    const multi = state.lightboxList.length > 1;
                    $('#btnLightboxPrev, #btnLightboxNext').toggle(multi);
                }

                function stepLightbox(dir) {
                    if (state.lightboxList.length <= 1) return;
                    state.lightboxIndex = (state.lightboxIndex + dir + state.lightboxList.length) % state.lightboxList
                        .length;
                    renderLightboxFrame();
                }

                // =========================================================
                // 1. LOAD KPI & PIPELINE
                // =========================================================
                function loadKpi() {
                    $.get(URLS.kpi, function(res) {
                        if (!res.status || !res.data) return;
                        const d = res.data;

                        $('#kpiTotalActive').text(fmt(d.total_active));
                        $('#kpiTotalAll').text(fmt(d.total_kempu));
                        $('#kpiOldFormat').text(fmt(d.format_types?.old_format || 0));

                        $('#kpiTodayScans').text(fmt(d.today?.scans || 0));
                        $('#kpiTodayForceCount').text(fmt(d.today?.force_scans || 0));
                        $('#kpiInflowToday').text(fmt(d.today?.inflow || 0));
                        $('#kpiOutflowToday').text(fmt(d.today?.outflow || 0));

                        $('#kpiFillingComplete').text(fmt(d.filling?.complete_cycles || 0));
                        $('#kpiDraftFilling').text(fmt(d.alerts?.draft_filling || 0));
                        $('#kpiFillingTotal').text(fmt(d.filling?.total_cycles || 0));
                        $('#kpiFillingToday').text(fmt(d.filling?.today || 0));

                        $('#kpiQcHold').text(fmt(d.alerts?.qc_hold || 0));
                        $('#kpiQcIssue').text(fmt(d.alerts?.qc_issue || 0));

                        $('#kpiReusedWarning').text(fmt(d.reused?.warning || 0));
                        $('#kpiReusedMax').text(fmt(d.reused?.max || 0));
                        $('#kpiAvgReused').text(d.reused?.average ?? 0);
                        const avgPct = Math.min(100, Math.round(((d.reused?.average || 0) / 21) * 100));
                        $('#kpiReusedProgressBar').css('width', avgPct + '%');

                        $('#kpiNotOk').text(fmt(d.health?.not_ok || 0));
                        $('#kpiMissBc').text(fmt(d.health?.missing_barcode || 0));
                        $('#kpiMissRf').text(fmt(d.health?.missing_rfid || 0));
                        $('#kpiMissNti').text(fmt(d.health?.missing_nti || 0));

                        // Pipeline Live Counts
                        const locs = d.locations || {};
                        $('#flowCountWpm').text(fmt(locs.wpm));
                        $('#flowCountQcPm').text(fmt(locs.qc_pm));
                        $('#flowCountProduksi').text(fmt(locs.produksi));
                        $('#flowCountQcProses').text(fmt(locs.qc_proses));
                        $('#flowCountWfg').text(fmt(locs.wfg));
                        $('#flowCountPas').text(fmt(locs.pas));
                        $('#flowCountEng').text(fmt(locs.eng));
                        $('#flowCountScrap').text(fmt(locs.scrap));
                        $('#flowCountInTransit').text(fmt(locs.in_transit));

                        // Pending per Scan Station Counts
                        const pStations = d.pending_stations || {};
                        Object.keys(pStations).forEach(function(stKey) {
                            $('#pendingStCount_' + stKey).text(fmt(pStations[stKey]));
                        });

                        setLastUpdated();
                    });
                }

                // =========================================================
                // 2. LOAD PHOTO GALLERY RAIL (BEFORE & AFTER 8 SLOT)
                // =========================================================
                function loadPhotoFeed() {
                    $.get(URLS.photoFeed, {
                        filter: state.photoFilter
                    }, function(res) {
                        if (!res.status) return;
                        const rows = res.data || [];
                        $('#photoFeedCountBadge').text(rows.length + ' Siklus');

                        if (!rows.length) {
                            $('#photoGalleryContainer').html(`
                            <div class="text-center py-4 rounded-3 km-surface-soft border border-dashed km-text-muted">
                                <i class="ri-image-line fs-28 d-block mb-1 opacity-50"></i>
                                <div class="fw-semibold km-text-strong fs-13">Belum ada dokumentasi foto filling pada filter ini</div>
                                <small>Foto Before &amp; After dari scan Filling Produksi akan muncul otomatis di sini.</small>
                            </div>
                        `);
                            updatePhotoNavButtons();
                            return;
                        }

                        let html = '<div class="photo-rail">';
                        rows.forEach(function(item) {
                            const photos = item.photos || {};
                            const galleryKey = 'feed_' + item.id;
                            const flatList = (photos.photos_list || []).map(p => ({
                                url: p.url,
                                title: item.id_kempu + ' — ' + p.label,
                                subtitle: 'Siklus #' + item.reused_count + 'x • PO: ' + item
                                    .no_po + ' • Operator: ' + item.operator + ' (' + item
                                    .filled_at + ')',
                            }));
                            state.photoGalleryRegistry[galleryKey] = flatList;

                            const statusBadge = item.is_draft ?
                                '<span class="km-pill km-pill-warn"><i class="ri-draft-line"></i>DRAFT ' + (
                                    photos.total_count || 0) + '/8</span>' :
                                '<span class="km-pill km-pill-ok"><i class="ri-checkbox-circle-line"></i>LENGKAP 8/8</span>';

                            // Build 4 Before & 4 After slots
                            const buildSlots = function(groupObj, prefix, tagPrefix) {
                                let sHtml = '';
                                for (let i = 1; i <= 4; i++) {
                                    const slotKey = prefix + i;
                                    const url = groupObj ? groupObj[slotKey] : null;
                                    if (url) {
                                        const idx = flatList.findIndex(x => x.url === url);
                                        sHtml += `
                                        <div class="thumb-slot has-img btn-open-lightbox" data-gallery="${galleryKey}" data-index="${idx >= 0 ? idx : 0}" title="Klik untuk perbesar ${tagPrefix}${i}">
                                            <img src="${esc(url)}" loading="lazy" alt="${tagPrefix}${i}">
                                            <span class="thumb-tag">${tagPrefix}${i}</span>
                                        </div>
                                    `;
                                    } else {
                                        sHtml +=
                                            `<div class="thumb-slot empty-slot" title="${tagPrefix}${i} belum diunggah"><i class="ri-camera-off-line"></i></div>`;
                                    }
                                }
                                return sHtml;
                            };

                            html += `
                            <div class="photo-doc-card">
                                <div class="p-3 d-flex flex-column gap-2 flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="d-flex align-items-center gap-1">
                                                <a href="javascript:void(0);" class="fw-bold km-text-strong font-monospace fs-13 text-decoration-none btn-show-history" data-id="${esc(item.id_kempu)}">${esc(item.id_kempu)}</a>
                                                <span class="km-pill km-pill-primary">#${item.reused_count}x</span>
                                            </div>
                                            <div class="km-text-muted mt-1" style="font-size:11px">
                                                PO: <strong class="km-text-strong">${esc(item.no_po)}</strong>
                                            </div>
                                        </div>
                                        ${statusBadge}
                                    </div>

                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:10.5px">
                                            <span class="fw-bold text-info">BEFORE FILLING</span>
                                            <span class="km-text-muted">${photos.before_count || 0}/4 foto</span>
                                        </div>
                                        <div class="thumb-grid-4">${buildSlots(photos.before, 'foto_before_', 'B')}</div>
                                    </div>

                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:10.5px">
                                            <span class="fw-bold text-success">AFTER FILLING</span>
                                            <span class="km-text-muted">${photos.after_count || 0}/4 foto</span>
                                        </div>
                                        <div class="thumb-grid-4">${buildSlots(photos.after, 'foto_after_', 'A')}</div>
                                    </div>
                                </div>

                                <div class="px-3 py-2 km-surface-soft border-top d-flex justify-content-between align-items-center gap-2">
                                    <div class="text-truncate" style="font-size:11px">
                                        <span class="km-text-strong fw-medium">${esc(item.operator)}</span>
                                        <span class="km-text-muted d-block" style="font-size:10px">${esc(item.filled_at)}</span>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2 fs-11 fw-semibold flex-shrink-0 btn-show-history" data-id="${esc(item.id_kempu)}">
                                        <i class="ri-route-line me-1"></i>Trace
                                    </button>
                                </div>
                            </div>
                        `;
                        });
                        html += '</div>';

                        $('#photoGalleryContainer').html(html);
                        initPhotoRailScroll();
                    });
                }

                function updatePhotoNavButtons() {
                    const rail = document.querySelector('#photoGalleryContainer .photo-rail');
                    const wrap = document.getElementById('photoNavControls');
                    const prev = document.getElementById('btnPhotoPrev');
                    const next = document.getElementById('btnPhotoNext');
                    if (!rail || !wrap || !prev || !next) {
                        if (wrap) wrap.style.setProperty('display', 'none', 'important');
                        return;
                    }
                    if (rail.scrollWidth <= rail.clientWidth + 4) {
                        wrap.style.setProperty('display', 'none', 'important');
                        return;
                    }
                    wrap.style.removeProperty('display');
                    wrap.style.display = 'inline-flex';
                    prev.disabled = rail.scrollLeft <= 2;
                    next.disabled = rail.scrollLeft + rail.clientWidth >= rail.scrollWidth - 2;
                }

                function initPhotoRailScroll() {
                    const rail = document.querySelector('#photoGalleryContainer .photo-rail');
                    updatePhotoNavButtons();
                    if (!rail) return;

                    rail.addEventListener('scroll', updatePhotoNavButtons, {
                        passive: true
                    });

                    let isDown = false,
                        startX = 0,
                        scrollStart = 0,
                        moved = false;
                    rail.addEventListener('mousedown', function(e) {
                        if (e.target.closest('a, button, .btn-open-lightbox')) return;
                        isDown = true;
                        moved = false;
                        startX = e.pageX - rail.offsetLeft;
                        scrollStart = rail.scrollLeft;
                        rail.classList.add('is-dragging');
                    });
                    const stop = () => {
                        isDown = false;
                        rail.classList.remove('is-dragging');
                    };
                    rail.addEventListener('mouseleave', stop);
                    rail.addEventListener('mouseup', stop);
                    rail.addEventListener('mousemove', function(e) {
                        if (!isDown) return;
                        e.preventDefault();
                        const walk = ((e.pageX - rail.offsetLeft) - startX) * 1.25;
                        if (Math.abs(walk) > 4) moved = true;
                        rail.scrollLeft = scrollStart - walk;
                    });
                    rail.addEventListener('wheel', function(e) {
                        if (e.shiftKey && Math.abs(e.deltaY) > 0) {
                            e.preventDefault();
                            rail.scrollBy({
                                left: e.deltaY,
                                behavior: 'smooth'
                            });
                        }
                    }, {
                        passive: false
                    });
                }

                // =========================================================
                // 3. CHARTS (APEXCHARTS WITH VELZON DARK/LIGHT SYNC)
                // =========================================================
                function loadCharts() {
                    $.get(URLS.charts, {
                        days: state.trendDays
                    }, function(res) {
                        if (!res.status || !res.data) return;
                        state.chartsCache = res.data;
                        renderAllCharts(res.data);
                    });
                }

                function renderAllCharts(d, themeChangedOnly) {
                    if (!d) return;
                    const dark = isDark();
                    const foreColor = dark ? '#94a3b8' : '#64748b';
                    const gridColor = dark ? 'rgba(255,255,255,0.08)' : '#e2e8f0';
                    const strokeBg = dark ? '#212529' : '#ffffff';
                    const themeMode = dark ? 'dark' : 'light';
                    const smoothAnim = {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 420,
                        animateGradually: {
                            enabled: false
                        },
                        dynamicAnimation: {
                            enabled: true,
                            speed: 320
                        }
                    };

                    // 1. Trend Stacked Bar (Smooth In-Place Update)
                    const trendSeries = d.trend?.series || [];
                    const trendCats = d.trend?.categories || [];
                    if (!chartScanTrend) {
                        chartScanTrend = new ApexCharts(document.querySelector('#chartScanTrend'), {
                            series: trendSeries,
                            chart: {
                                type: 'bar',
                                height: 295,
                                stacked: true,
                                toolbar: {
                                    show: false
                                },
                                background: 'transparent',
                                foreColor: foreColor,
                                animations: smoothAnim,
                            },
                            theme: {
                                mode: themeMode
                            },
                            colors: ['#4f46e5', '#f59e0b', '#0ea5e9', '#d97706', '#10b981', '#8b5cf6', '#64748b'],
                            plotOptions: {
                                bar: {
                                    borderRadius: 4,
                                    columnWidth: '52%'
                                }
                            },
                            dataLabels: {
                                enabled: false
                            },
                            xaxis: {
                                categories: trendCats,
                                axisBorder: {
                                    show: false
                                },
                                axisTicks: {
                                    show: false
                                }
                            },
                            yaxis: {
                                labels: {
                                    formatter: v => Math.round(v)
                                }
                            },
                            grid: {
                                borderColor: gridColor,
                                strokeDashArray: 4
                            },
                            legend: {
                                position: 'top',
                                horizontalAlign: 'left',
                                fontSize: '11px'
                            },
                            tooltip: {
                                shared: true,
                                intersect: false
                            }
                        });
                        chartScanTrend.render();
                    } else {
                        chartScanTrend.updateOptions({
                            chart: {
                                foreColor: foreColor
                            },
                            theme: {
                                mode: themeMode
                            },
                            xaxis: {
                                categories: trendCats
                            },
                            grid: {
                                borderColor: gridColor
                            },
                        }, false, true);
                        if (!themeChangedOnly) {
                            chartScanTrend.updateSeries(trendSeries, true);
                        }
                    }

                    // 2. Location Donut (Smooth In-Place Update)
                    const locSeries = d.location?.series || [];
                    const locLabels = d.location?.labels || [];
                    if (!chartLocation) {
                        chartLocation = new ApexCharts(document.querySelector('#chartLocationDistribution'), {
                            series: locSeries,
                            labels: locLabels,
                            chart: {
                                type: 'donut',
                                height: 295,
                                background: 'transparent',
                                foreColor: foreColor,
                                animations: smoothAnim,
                            },
                            theme: {
                                mode: themeMode
                            },
                            colors: ['#4f46e5', '#f59e0b', '#0ea5e9', '#d97706', '#10b981', '#8b5cf6', '#64748b',
                                '#06b6d4', '#ef4444'
                            ],
                            stroke: {
                                width: 2,
                                colors: [strokeBg]
                            },
                            legend: {
                                position: 'bottom',
                                fontSize: '11px'
                            },
                            dataLabels: {
                                enabled: false
                            },
                            plotOptions: {
                                pie: {
                                    donut: {
                                        size: '64%',
                                        labels: {
                                            show: true,
                                            total: {
                                                show: true,
                                                label: 'Total Unit',
                                                fontSize: '11px',
                                                color: foreColor
                                            }
                                        }
                                    }
                                }
                            }
                        });
                        chartLocation.render();
                    } else {
                        chartLocation.updateOptions({
                            labels: locLabels,
                            chart: {
                                foreColor: foreColor
                            },
                            theme: {
                                mode: themeMode
                            },
                            stroke: {
                                colors: [strokeBg]
                            },
                            plotOptions: {
                                pie: {
                                    donut: {
                                        labels: {
                                            total: {
                                                color: foreColor
                                            }
                                        }
                                    }
                                }
                            }
                        }, false, true);
                        if (!themeChangedOnly) {
                            chartLocation.updateSeries(locSeries, true);
                        }
                    }

                    // 3. Reused Age Bar (Smooth In-Place Update)
                    const reusedData = d.reused?.series || [];
                    const reusedCats = d.reused?.labels || [];
                    if (!chartReused) {
                        chartReused = new ApexCharts(document.querySelector('#chartReusedDistribution'), {
                            series: [{
                                name: 'Jumlah Kempu',
                                data: reusedData
                            }],
                            chart: {
                                type: 'bar',
                                height: 265,
                                toolbar: {
                                    show: false
                                },
                                background: 'transparent',
                                foreColor: foreColor,
                                animations: smoothAnim,
                            },
                            theme: {
                                mode: themeMode
                            },
                            colors: ['#10b981', '#0ea5e9', '#6366f1', '#f59e0b', '#ef4444'],
                            plotOptions: {
                                bar: {
                                    distributed: true,
                                    borderRadius: 6,
                                    columnWidth: '54%'
                                }
                            },
                            legend: {
                                show: false
                            },
                            dataLabels: {
                                enabled: true,
                                style: {
                                    fontSize: '11px'
                                }
                            },
                            xaxis: {
                                categories: reusedCats,
                                labels: {
                                    style: {
                                        fontSize: '10.5px'
                                    }
                                }
                            },
                            grid: {
                                borderColor: gridColor,
                                strokeDashArray: 4
                            }
                        });
                        chartReused.render();
                    } else {
                        chartReused.updateOptions({
                            chart: {
                                foreColor: foreColor
                            },
                            theme: {
                                mode: themeMode
                            },
                            xaxis: {
                                categories: reusedCats
                            },
                            grid: {
                                borderColor: gridColor
                            },
                        }, false, true);
                        if (!themeChangedOnly) {
                            chartReused.updateSeries([{
                                name: 'Jumlah Kempu',
                                data: reusedData
                            }], true);
                        }
                    }

                    // 4. QC Quality Gate Donut (Smooth In-Place Update)
                    const qcSeriesRaw = d.qc?.series || [0, 0, 0, 0];
                    const hasQcData = qcSeriesRaw.some(v => v > 0);
                    const qcSeries = hasQcData ? qcSeriesRaw : [1];
                    const qcLabels = hasQcData ? (d.qc?.labels || []) : ['Belum ada data QC'];
                    const qcColors = hasQcData ? ['#10b981', '#f59e0b', '#ef4444', '#64748b'] : [gridColor];

                    if (!chartQc) {
                        chartQc = new ApexCharts(document.querySelector('#chartQcDistribution'), {
                            series: qcSeries,
                            labels: qcLabels,
                            chart: {
                                type: 'donut',
                                height: 265,
                                background: 'transparent',
                                foreColor: foreColor,
                                animations: smoothAnim,
                            },
                            theme: {
                                mode: themeMode
                            },
                            colors: qcColors,
                            stroke: {
                                width: 2,
                                colors: [strokeBg]
                            },
                            legend: {
                                position: 'bottom',
                                fontSize: '11px'
                            },
                            dataLabels: {
                                enabled: hasQcData
                            },
                            plotOptions: {
                                pie: {
                                    donut: {
                                        size: '62%',
                                        labels: {
                                            show: hasQcData,
                                            total: {
                                                show: hasQcData,
                                                label: 'Total QC',
                                                fontSize: '11px',
                                                color: foreColor
                                            }
                                        }
                                    }
                                }
                            }
                        });
                        chartQc.render();
                    } else {
                        chartQc.updateOptions({
                            labels: qcLabels,
                            colors: qcColors,
                            chart: {
                                foreColor: foreColor
                            },
                            theme: {
                                mode: themeMode
                            },
                            stroke: {
                                colors: [strokeBg]
                            },
                            dataLabels: {
                                enabled: hasQcData
                            },
                            plotOptions: {
                                pie: {
                                    donut: {
                                        labels: {
                                            show: hasQcData,
                                            total: {
                                                show: hasQcData,
                                                color: foreColor
                                            }
                                        }
                                    }
                                }
                            }
                        }, false, true);
                        if (!themeChangedOnly) {
                            chartQc.updateSeries(qcSeries, true);
                        }
                    }

                    state.chartsThemeMode = themeMode;
                }

                // =========================================================
                // 4. LIVE ACTIVITY FEED
                // =========================================================
                function loadRecentScans() {
                    $.get(URLS.recent, function(res) {
                        if (!res.status) return;
                        const scans = res.data || [];
                        if (!scans.length) {
                            $('#recentScansFeed').html(
                                '<div class="text-center py-5 km-text-muted fs-12">Belum ada aktivitas scan terbaru.</div>'
                            );
                            return;
                        }

                        let html = '';
                        scans.forEach(function(s) {
                            const stageTagHtml = renderLocationTag(s.stage);
                            const actionBadgeHtml = renderActionBadge(s.action, s.action_result);
                            const resBadgeHtml = renderActionResultBadge(s.action_result, s.action);

                            let photoBadge = '';
                            if (s.photo_count > 0) {
                                const gKey = 'scan_' + s.id;
                                state.photoGalleryRegistry[gKey] = (s.photos || []).map(p => ({
                                    url: p.url,
                                    title: s.id_kempu + ' — ' + p.label,
                                    subtitle: s.action + ' • ' + s.operator + ' (' + s
                                        .scanned_at + ')',
                                }));
                                photoBadge =
                                    `<button type="button" class="btn btn-link p-0 text-decoration-none km-pill km-pill-info btn-open-lightbox" data-gallery="${gKey}" data-index="0" title="Lihat ${s.photo_count} foto"><i class="ri-camera-line"></i>${s.photo_count}</button>`;
                            }

                            html += `
                            <div class="feed-row">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <a href="javascript:void(0);" class="fw-bold km-text-strong font-monospace fs-12 text-decoration-none btn-show-history" data-id="${esc(s.id_kempu)}">${esc(s.id_kempu)}</a>
                                        ${stageTagHtml}
                                        ${s.is_force ? '<span class="km-pill km-pill-danger"><i class="ri-shield-flash-line"></i>FORCE</span>' : ''}
                                        ${photoBadge}
                                    </div>
                                    <span class="km-text-muted text-nowrap" style="font-size:10.5px">${esc(s.time_ago)}</span>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mt-1">
                                    ${actionBadgeHtml}
                                    ${resBadgeHtml}
                                </div>
                                <div class="km-text-muted mt-1 d-flex flex-wrap gap-2" style="font-size:10.5px">
                                    <span>${esc(s.from_location)} → <strong class="km-text-strong">${esc(s.to_location)}</strong></span>
                                    <span>&bull; ${esc(s.operator)}</span>
                                    ${s.no_po ? '<span>&bull; PO: <strong class="km-text-strong">' + esc(s.no_po) + '</strong></span>' : ''}
                                </div>
                            </div>
                        `;
                        });

                        $('#recentScansFeed').html(html);
                    });
                }

                // =========================================================
                // 5. MASTER TRACEABILITY TABLE
                // =========================================================
                function getTableParams(page) {
                    return {
                        page: page || state.currentPage,
                        per_page: 25,
                        sort_by: state.sortBy,
                        sort_dir: state.sortDir,
                        search: $('#filterSearch').val() || '',
                        location: $('#filterLocation').val() || 'all',
                        station_filter: $('#filterStation').val() || 'all',
                        special_filter: $('#filterSpecial').val() || 'all',
                        reused_status: $('#filterReusedStatus').val() || 'all',
                        condition: $('#filterCondition').val() || 'all',
                        tag_issue: $('#filterTagIssue').val() || 'all',
                    };
                }

                function updatePaneSortIcons(paneSelector, activeCol, activeDir) {
                    $(paneSelector + ' .km-sortable-th').each(function() {
                        const col = $(this).data('sort');
                        const $icon = $(this).find('.km-sort-icon');
                        if (col === activeCol) {
                            $(this).addClass('sort-active');
                            $icon.attr('class', activeDir === 'asc' ?
                                'ri-arrow-up-s-fill km-sort-icon ms-1' :
                                'ri-arrow-down-s-fill km-sort-icon ms-1');
                        } else {
                            $(this).removeClass('sort-active');
                            $icon.attr('class', 'ri-arrow-up-down-line km-sort-icon ms-1');
                        }
                    });
                }

                function updateSortHeaderIcons() {
                    updatePaneSortIcons('#paneMasterAssets', state.sortBy, state.sortDir);
                    updatePaneSortIcons('#paneStoryScan', state.storySortBy, state.storySortDir);
                    updatePaneSortIcons('#paneStockByDate', state.sbdSortBy, state.sbdSortDir);
                }

                function loadTable(page, silent) {
                    state.currentPage = page || 1;
                    if (!silent) {
                        $('#tableKempuBody').css('opacity', '0.55');
                    }

                    $.get(URLS.data, getTableParams(state.currentPage), function(res) {
                        $('#tableKempuBody').css('opacity', '1');
                        if (!res.status || !res.data) return;
                        const data = res.data;
                        const items = data.items || [];

                        $('#paginationFrom').text(data.from || 0);
                        $('#paginationTo').text(data.to || 0);
                        $('#paginationTotal').text(fmt(data.total || 0));
                        renderPagination(data.current_page, data.last_page);

                        if (!items.length) {
                            $('#tableKempuBody').html(
                                '<tr><td colspan="10" class="text-center py-5 km-text-muted">Tidak ada unit kempu sesuai filter yang dipilih.</td></tr>'
                            );
                            return;
                        }

                        let html = '';
                        const startNo = data.from || 1;
                        items.forEach(function(row, idx) {
                            const locLabel = LOCATION_LABELS[row.current_location] || row.current_location;
                            const locTagHtml = renderLocationTag(row.current_location, locLabel);
                            const statusBadgeHtml = renderStatusBadge(row.current_status, row.status_label);

                            let barColor = 'bg-success';
                            if (row.reused_count >= 21) barColor = 'bg-danger';
                            else if (row.reused_count >= 18) barColor = 'bg-warning';

                            // Photos cell
                            const ph = row.photos || {};
                            const gKey = 'row_' + row.id;
                            const flatList = (ph.photos_list || []).map(p => ({
                                url: p.url,
                                title: row.id_kempu + ' — ' + p.label,
                                subtitle: 'Siklus #' + row.reused_count + 'x • PO: ' + row
                                    .no_po + ' • ' + row.status_label,
                            }));
                            state.photoGalleryRegistry[gKey] = flatList;

                            let photoCellHtml = '';
                            if ((ph.total_count || 0) > 0) {
                                const pillCls = ph.is_complete ? 'km-pill-ok' : 'km-pill-warn';
                                let thumbsHtml = '<div class="mini-thumb-stack mt-1">';
                                (ph.thumbnails || []).forEach(function(t, ti) {
                                    thumbsHtml +=
                                        `<img src="${esc(t.url)}" class="mini-thumb btn-open-lightbox" data-gallery="${gKey}" data-index="${ti}" loading="lazy" title="${esc(t.label)}">`;
                                });
                                if (ph.total_count > 4) {
                                    thumbsHtml +=
                                        `<span class="km-pill km-pill-neutral btn-open-lightbox" style="cursor:pointer" data-gallery="${gKey}" data-index="4">+${ph.total_count - 4}</span>`;
                                }
                                thumbsHtml += '</div>';

                                photoCellHtml = `
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="km-pill ${pillCls}">B:${ph.before_count}/4 • A:${ph.after_count}/4</span>
                                    ${row.is_draft_filling ? '<span class="km-pill km-pill-warn">DRAFT</span>' : ''}
                                </div>
                                ${thumbsHtml}
                            `;
                            } else {
                                photoCellHtml =
                                    '<span class="km-text-muted fs-11 fst-italic">Belum ada foto</span>';
                            }

                            const condBadge = row.condition === 'OK' ?
                                '<span class="km-pill km-pill-ok">OK</span>' :
                                '<span class="km-pill km-pill-danger">NOT OK</span>';

                            const tagB = row.has_barcode ?
                                '<span class="km-pill km-pill-ok" title="Barcode OK">BC</span>' :
                                '<span class="km-pill km-pill-danger" title="Barcode Rusak/Hilang">BC</span>';
                            const tagR = row.has_rfid ?
                                '<span class="km-pill km-pill-ok" title="RFID OK">RF</span>' :
                                '<span class="km-pill km-pill-danger" title="RFID Rusak/Hilang">RF</span>';
                            const tagN = row.has_nti ?
                                '<span class="km-pill km-pill-ok" title="NTI OK">NTI</span>' :
                                '<span class="km-pill km-pill-danger" title="NTI Rusak/Hilang">NTI</span>';

                            html += `
                            <tr>
                                <td class="ps-3 km-text-muted">${startNo + idx}</td>
                                <td class="text-nowrap">
                                    <div class="d-flex align-items-center gap-1">
                                        <a href="javascript:void(0);" class="fw-bold km-text-strong font-monospace text-decoration-none btn-show-history" data-id="${esc(row.id_kempu)}">${esc(row.id_kempu)}</a>
                                        ${row.is_old_kempu ? '<span class="km-pill km-pill-warn" style="font-size:9.5px">LAMA</span>' : ''}
                                    </div>
                                    <div class="km-text-muted" style="font-size:10.5px">${row.cycles_count} siklus filling</div>
                                </td>
                                <td>
                                    <div class="fs-11"><span class="km-text-muted">PO:</span> <strong class="km-text-strong">${esc(row.no_po)}</strong></div>
                                    <div class="km-text-muted" style="font-size:10.5px">SPB: ${esc(row.no_spb)} &bull; RF: ${esc(row.rfid)}</div>
                                </td>
                                <td class="text-nowrap">${locTagHtml}</td>
                                <td class="text-nowrap">${statusBadgeHtml}</td>
                                <td>
                                    <div class="d-flex justify-content-between fs-11 mb-1">
                                        <strong class="km-text-strong">${row.reused_count} / ${row.max_reused}x</strong>
                                        <span class="km-text-muted">${row.reused_pct}%</span>
                                    </div>
                                    <div class="reused-track"><div class="h-100 ${barColor}" style="width:${row.reused_pct}%"></div></div>
                                </td>
                                <td>${photoCellHtml}</td>
                                <td>
                                    <div class="mb-1">${condBadge}</div>
                                    <div class="d-flex gap-1">${tagB}${tagR}${tagN}</div>
                                </td>
                                <td>
                                    <div class="fw-medium km-text-strong text-truncate" style="max-width:190px; font-size:11.5px" title="${esc(row.last_action)}">${esc(row.last_action)}</div>
                                    <div class="km-text-muted" style="font-size:10.5px">${esc(row.last_scanned_at)}</div>
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2 fs-11 fw-semibold btn-show-history" data-id="${esc(row.id_kempu)}">
                                        <i class="ri-route-line me-1"></i>Detail
                                    </button>
                                </td>
                            </tr>
                        `;
                        });

                        $('#tableKempuBody').html(html);
                    });
                }

                function renderPagination(current, last) {
                    const c = $('#paginationContainer');
                    c.empty();
                    if (!last || last <= 1) return;

                    c.append(
                        `<li class="page-item ${current === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${current - 1}">&laquo;</a></li>`
                    );
                    const start = Math.max(1, current - 2);
                    const end = Math.min(last, current + 2);
                    if (start > 1) {
                        c.append('<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>');
                        if (start > 2) c.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
                    }
                    for (let i = start; i <= end; i++) {
                        c.append(
                            `<li class="page-item ${i === current ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`
                        );
                    }
                    if (end < last) {
                        if (end < last - 1) c.append(
                            '<li class="page-item disabled"><span class="page-link">...</span></li>');
                        c.append(
                            `<li class="page-item"><a class="page-link" href="#" data-page="${last}">${last}</a></li>`);
                    }
                    c.append(
                        `<li class="page-item ${current === last ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${current + 1}">&raquo;</a></li>`
                    );
                }

                // =========================================================
                // 6. TRACEABILITY, MULTI-CYCLE PHOTOS & AUDIT TRAIL MODAL
                // =========================================================
                function openTraceabilityModal(idKempu) {
                    if (!idKempu) return;

                    $('#modalHistorySubtitle').text('Memuat ID / RFID / PO: ' + idKempu);
                    $('#modalCyclesContainer').html(
                        '<div class="text-center py-4 km-text-muted"><i class="ri-loader-4-line ri-spin fs-22 d-block mb-1"></i>Memuat dokumentasi foto siklus...</div>'
                    );
                    $('#modalTimelineContainer').html(
                        '<div class="text-center py-4 km-text-muted"><i class="ri-loader-4-line ri-spin fs-22 d-block mb-1"></i>Memuat riwayat jejak kempu...</div>'
                    );

                    const modalEl = document.getElementById('modalTraceabilityHistory');
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();

                    $.ajax({
                        url: URLS.historyBase + '/' + encodeURIComponent(idKempu),
                        type: 'GET',
                        dataType: 'json',
                        success: function(res) {
                            if (!res.status || !res.kempu) return;
                            const k = res.kempu;
                            const cycles = res.cycle_fillings || [];
                            const histories = res.histories || [];

                            $('#modalHistorySubtitle').text('ID Kempu: ' + k.id_kempu + ' • Update terakhir: ' +
                                k.last_scanned_at);
                            $('#modalKempuId').text(k.id_kempu);
                            $('#modalKempuFormatBadge').html(k.is_old_kempu ?
                                '<span class="km-pill km-pill-warn">FORMAT LAMA</span>' :
                                '<span class="km-pill km-pill-primary">STANDAR</span>');
                            $('#modalKempuRfid').text('RFID: ' + k.rfid);
                            $('#modalKempuSpb').text(k.no_spb);
                            $('#modalKempuPo').text(k.no_po);
                            $('#modalKempuGrDate').text(k.gr_date);

                            const locLabel = LOCATION_LABELS[k.current_location] || k.current_location;
                            $('#modalKempuLocBadge').html(renderLocationTag(k.current_location, locLabel));
                            $('#modalKempuStatus').html(renderStatusBadge(k.current_status, k.status_label));

                            const pct = Math.min(100, Math.round((k.reused_count / Math.max(1, k.max_reused)) *
                                100));
                            $('#modalKempuReused').text(k.reused_count + ' / ' + k.max_reused + 'x (' + pct +
                                '%)');
                            $('#modalReusedProgress')
                                .css('width', pct + '%')
                                .removeClass('bg-success bg-warning bg-danger')
                                .addClass(k.reused_count >= 21 ? 'bg-danger' : (k.reused_count >= 18 ?
                                    'bg-warning' : 'bg-success'));

                            $('#modalKempuCond').html(k.condition === 'OK' ?
                                '<span class="km-pill km-pill-ok">Fisik OK</span>' :
                                '<span class="km-pill km-pill-danger">NOT OK</span>');

                            $('#modalKempuTags').html(
                                (k.has_barcode ? '<span class="km-pill km-pill-ok">✓ BC</span>' :
                                    '<span class="km-pill km-pill-danger">✗ BC</span>') +
                                (k.has_rfid ? '<span class="km-pill km-pill-ok">✓ RF</span>' :
                                    '<span class="km-pill km-pill-danger">✗ RF</span>') +
                                (k.has_nti ? '<span class="km-pill km-pill-ok">✓ NTI</span>' :
                                    '<span class="km-pill km-pill-danger">✗ NTI</span>')
                            );

                            $('#modalCycleCountBadge').text(cycles.length);
                            $('#modalHistoryCountBadge').text(histories.length);

                            // --- Render Tab 1: Multi-Cycle Before/After Photos ---
                            if (!cycles.length) {
                                $('#modalCyclesContainer').html(`
                                <div class="text-center py-4 km-surface-soft rounded-3 border border-dashed km-text-muted">
                                    <i class="ri-camera-off-line fs-28 d-block mb-1 opacity-50"></i>
                                    <div class="fw-semibold km-text-strong fs-13">Belum ada dokumentasi foto filling pada kempu ini</div>
                                    <small>Foto Before (4) &amp; After (4) akan tersimpan per siklus setelah proses Filling Produksi.</small>
                                </div>
                            `);
                                // Auto switch to Timeline tab if no photos exist
                                bootstrap.Tab.getOrCreateInstance(document.getElementById('tabTimelineBtn'))
                                    .show();
                            } else {
                                bootstrap.Tab.getOrCreateInstance(document.getElementById('tabPhotosBtn'))
                                    .show();
                                let cHtml = '<div class="d-flex flex-column gap-3">';
                                cycles.forEach(function(cy, cIdx) {
                                    const ph = cy.photos || {};
                                    const gKey = 'modal_cycle_' + k.id + '_' + cIdx;
                                    const flatList = (ph.photos_list || []).map(p => ({
                                        url: p.url,
                                        title: k.id_kempu + ' — ' + p.label,
                                        subtitle: 'Siklus #' + cy.reused_count +
                                            'x • PO: ' + cy.no_po + ' • ' + cy.operator +
                                            ' (' + cy.filled_at + ')',
                                    }));
                                    state.photoGalleryRegistry[gKey] = flatList;

                                    const buildModalSlots = function(groupObj, prefix, labelText) {
                                        let s = '';
                                        for (let i = 1; i <= 4; i++) {
                                            const url = groupObj ? groupObj[prefix + i] : null;
                                            if (url) {
                                                const idx = flatList.findIndex(x => x.url === url);
                                                s += `
                                                <div class="modal-photo-box has-img btn-open-lightbox" data-gallery="${gKey}" data-index="${idx >= 0 ? idx : 0}">
                                                    <img src="${esc(url)}" loading="lazy" alt="${labelText} ${i}">
                                                    <div class="modal-photo-caption">${labelText} ${i}</div>
                                                </div>
                                            `;
                                            } else {
                                                s += `
                                                <div class="modal-photo-box border-dashed km-text-muted">
                                                    <i class="ri-camera-off-line fs-18 opacity-50"></i>
                                                    <span style="font-size:10px">${labelText} ${i} Kosong</span>
                                                </div>
                                            `;
                                            }
                                        }
                                        return s;
                                    };

                                    const stBadge = cy.is_draft ?
                                        '<span class="km-pill km-pill-warn"><i class="ri-draft-line"></i>DRAFT (' +
                                        (ph.total_count || 0) + '/8)</span>' :
                                        '<span class="km-pill km-pill-ok"><i class="ri-checkbox-circle-line"></i>LENGKAP 8/8</span>';

                                    cHtml += `
                                    <div class="cycle-photo-card">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <span class="km-pill km-pill-primary fs-11">Siklus #${cy.reused_count}x</span>
                                                <span class="fs-12">No. PO: <strong class="km-text-strong">${esc(cy.no_po)}</strong></span>
                                                ${stBadge}
                                            </div>
                                            <div class="fs-11 km-text-muted">
                                                <i class="ri-user-line me-1"></i>${esc(cy.operator)} &bull; <i class="ri-time-line me-1"></i>${esc(cy.filled_at)}
                                            </div>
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

                            // --- Render Tab 2: Audit Trail Timeline ---
                            if (!histories.length) {
                                $('#modalTimelineContainer').html(
                                    '<div class="text-center py-4 km-text-muted fs-12">Belum ada riwayat pergerakan tercatat.</div>'
                                );
                            } else {
                                let tHtml = '';
                                histories.forEach(function(h) {
                                    const stageTagHtml = renderLocationTag(h.stage);
                                    const actionBadgeHtml = renderActionBadge(h.action, h
                                    .action_result);
                                    const resBadgeHtml = renderActionResultBadge(h.action_result, h
                                        .action);
                                    const bulletCls = getResultBulletClass(h.action_result, h.is_force);

                                    let hPhotosHtml = '';
                                    if (h.photos && h.photos.length) {
                                        const gKey = 'hist_' + h.id;
                                        state.photoGalleryRegistry[gKey] = h.photos.map(p => ({
                                            url: p.url,
                                            title: k.id_kempu + ' — ' + p.label,
                                            subtitle: h.action + ' • ' + h
                                                .operator_display_name + ' (' + h
                                                .created_at + ')',
                                        }));
                                        hPhotosHtml = '<div class="km-timeline-photos">';
                                        h.photos.forEach(function(p, pi) {
                                            hPhotosHtml +=
                                                `<img src="${esc(p.url)}" class="mini-thumb btn-open-lightbox" data-gallery="${gKey}" data-index="${pi}" loading="lazy" title="${esc(p.label)}">`;
                                        });
                                        hPhotosHtml += '</div>';
                                    }

                                    tHtml += `
                                    <div class="km-timeline-item">
                                        <div class="km-timeline-bullet ${bulletCls}"></div>
                                        <div class="km-timeline-card">
                                            <div class="km-timeline-head">
                                                <div class="km-timeline-badges">
                                                    ${stageTagHtml}
                                                    ${actionBadgeHtml}
                                                    ${h.is_force ? '<span class="km-pill km-pill-danger"><i class="ri-shield-flash-line"></i>FORCE</span>' : ''}
                                                    ${resBadgeHtml}
                                                </div>
                                                <span class="km-timeline-time"><i class="ri-time-line"></i>${esc(h.created_at)}</span>
                                            </div>
                                            <div class="km-timeline-meta">
                                                <span class="km-timeline-meta-item"><i class="ri-route-line text-primary"></i><span>Rute: <strong class="km-text-strong">${esc(h.from_location)}</strong> <i class="ri-arrow-right-line mx-1"></i> <strong class="km-text-strong">${esc(h.to_location)}</strong></span></span>
                                                <span class="km-timeline-meta-item"><i class="ri-user-3-line text-info"></i><span>Operator: <strong class="km-text-strong">${esc(h.operator_display_name)}</strong></span></span>
                                                <span class="km-timeline-meta-item"><i class="ri-refresh-line text-success"></i><span>Siklus: <strong class="km-text-strong">${h.reused_count}x</strong></span></span>
                                                ${h.no_po ? '<span class="km-timeline-meta-item"><i class="ri-shopping-bag-3-line text-warning"></i><span>PO: <strong class="km-text-strong font-monospace">' + esc(h.no_po) + '</strong></span></span>' : ''}
                                            </div>
                                            ${h.notes ? '<div class="km-timeline-notes"><i class="ri-sticky-note-line me-1"></i>' + esc(h.notes) + '</div>' : ''}
                                            ${hPhotosHtml}
                                        </div>
                                    </div>
                                `;
                                });
                                $('#modalTimelineContainer').html(tHtml);
                            }
                        },
                        error: function(xhr) {
                            const msg = xhr.responseJSON?.message || ('Kempu "' + idKempu +
                                '" tidak ditemukan.');
                            $('#modalCyclesContainer, #modalTimelineContainer').html(`
                            <div class="text-center py-4 text-danger">
                                <i class="ri-error-warning-line fs-24 d-block mb-1"></i>
                                <div class="fs-13 fw-semibold">${esc(msg)}</div>
                            </div>
                        `);
                        }
                    });
                }

                // =========================================================
                // 5B. STORY / RIWAYAT SCAN PER PERIODE & AREA
                // =========================================================
                function getStoryParams(page) {
                    return {
                        page: page || state.storyPage,
                        per_page: 25,
                        sort_by: state.storySortBy,
                        sort_dir: state.storySortDir,
                        start_date: $('#storyStartDate').val() || '',
                        end_date: $('#storyEndDate').val() || '',
                        stage: $('#storyStage').val() || 'all',
                        action_result: $('#storyResult').val() || 'all',
                        action_name: state.storyActionName || 'all',
                        search: $('#storySearch').val() || '',
                    };
                }

                function loadScanHistory(page, silent) {
                    state.storyPage = page || 1;
                    if (!silent) {
                        $('#tableStoryBody').css('opacity', '0.55');
                    }

                    $.get(URLS.scanHistory, getStoryParams(state.storyPage), function(res) {
                        $('#tableStoryBody').css('opacity', '1');
                        if (!res.status || !res.data) return;

                        const sum = res.summary || {};
                        $('#storySummaryTotal').text(fmt(sum.total_scans || 0));
                        $('#storySummaryUnique').text(fmt(sum.unique_kempu || 0));
                        $('#storySummaryForce').text(fmt(sum.force_scans || 0));
                        $('#storyTabCountBadge').text(fmt(sum.total_scans || 0));

                        // Action breakdown pills (clickable to drill down)
                        const actions = sum.by_action || [];
                        let pillHtml = '';
                        if (state.storyActionName && state.storyActionName !== 'all') {
                            pillHtml +=
                                `<button type="button" class="km-chip active btn-story-action-pill" data-action="all"><i class="ri-close-line me-1"></i>${esc(state.storyActionName)}</button>`;
                        } else {
                            actions.forEach(function(a) {
                                const actCfg = getActionBadgeConfig(a.action, '');
                                pillHtml +=
                                    `<button type="button" class="km-chip d-inline-flex align-items-center gap-1 btn-story-action-pill" data-action="${esc(a.action)}"><span class="loc-dot" style="width:7px;height:7px;border-radius:50%;display:inline-block;background:${actCfg.dot}"></span>${esc(a.action)}: <strong>${fmt(a.total)}</strong></button>`;
                            });
                        }
                        $('#storyActionPills').html(pillHtml);

                        const data = res.data;
                        const items = data.items || [];
                        $('#storyFrom').text(data.from || 0);
                        $('#storyTo').text(data.to || 0);
                        $('#storyTotal').text(fmt(data.total || 0));
                        renderStoryPagination(data.current_page, data.last_page);

                        if (!items.length) {
                            $('#tableStoryBody').html(
                                '<tr><td colspan="11" class="text-center py-5 km-text-muted">Tidak ada aktivitas scan pada periode &amp; area yang dipilih.</td></tr>'
                            );
                            return;
                        }

                        let html = '';
                        const startNo = data.from || 1;
                        items.forEach(function(h, idx) {
                            const stageTagHtml = renderLocationTag(h.stage);
                            const actionBadgeHtml = renderActionBadge(h.action, h.action_result);
                            const resBadgeHtml = renderActionResultBadge(h.action_result, h.action);

                            let photoNotesHtml = '';
                            if (h.photo_count > 0) {
                                const gKey = 'story_' + h.id;
                                state.photoGalleryRegistry[gKey] = (h.photos || []).map(p => ({
                                    url: p.url,
                                    title: h.id_kempu + ' — ' + p.label,
                                    subtitle: h.action + ' • ' + h.operator + ' (' + h
                                        .scanned_at + ')',
                                }));
                                photoNotesHtml +=
                                    `<button type="button" class="btn btn-link p-0 text-decoration-none km-pill km-pill-info btn-open-lightbox me-1" data-gallery="${gKey}" data-index="0"><i class="ri-camera-line"></i>${h.photo_count} Foto</button>`;
                            }
                            if (h.notes) {
                                photoNotesHtml +=
                                    `<span class="km-text-muted fs-11 d-block text-truncate" style="max-width:190px" title="${esc(h.notes)}">${esc(h.notes)}</span>`;
                            }
                            if (!photoNotesHtml) {
                                photoNotesHtml = '<span class="km-text-muted fs-11">-</span>';
                            }

                            html += `
                                <tr>
                                    <td class="ps-3 km-text-muted">${startNo + idx}</td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold km-text-strong fs-12">${esc(h.scanned_date)}</div>
                                        <div class="km-text-muted font-monospace" style="font-size:11px">${esc(h.scanned_time)}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="javascript:void(0);" class="fw-bold km-text-strong font-monospace text-decoration-none btn-show-history" data-id="${esc(h.id_kempu)}">${esc(h.id_kempu)}</a>
                                        <div class="km-text-muted" style="font-size:10.5px">RF: ${esc(h.rfid)}</div>
                                    </td>
                                    <td class="text-nowrap">
                                        ${stageTagHtml}
                                        ${h.is_force ? '<span class="km-pill km-pill-danger ms-1"><i class="ri-shield-flash-line"></i>FORCE</span>' : ''}
                                    </td>
                                    <td class="text-nowrap">
                                        ${actionBadgeHtml}
                                    </td>
                                    <td class="text-nowrap">
                                        ${resBadgeHtml}
                                    </td>
                                    <td class="text-nowrap fs-11">
                                        <span class="km-text-muted">${esc(h.from_location)}</span>
                                        <i class="ri-arrow-right-line mx-1 text-primary"></i>
                                        <strong class="km-text-strong">${esc(h.to_location)}</strong>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="km-pill km-pill-primary">${h.reused_count}x</span>
                                        <div class="km-text-muted mt-1" style="font-size:10.5px">PO: <strong class="km-text-strong">${esc(h.no_po)}</strong></div>
                                    </td>
                                    <td class="fs-12 km-text-strong">${esc(h.operator)}</td>
                                    <td>${photoNotesHtml}</td>
                                    <td class="text-center pe-3 text-nowrap">
                                        <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2 fs-11 fw-semibold btn-show-history" data-id="${esc(h.id_kempu)}">
                                            <i class="ri-route-line"></i>
                                        </button>
                                    </td>
                                </tr>
                            `;
                        });

                        $('#tableStoryBody').html(html);
                    });
                }

                function renderStoryPagination(current, last) {
                    const c = $('#storyPagination');
                    c.empty();
                    if (!last || last <= 1) return;

                    c.append(
                        `<li class="page-item ${current === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${current - 1}">&laquo;</a></li>`
                    );
                    const start = Math.max(1, current - 2);
                    const end = Math.min(last, current + 2);
                    if (start > 1) {
                        c.append('<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>');
                        if (start > 2) c.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
                    }
                    for (let i = start; i <= end; i++) {
                        c.append(
                            `<li class="page-item ${i === current ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`
                        );
                    }
                    if (end < last) {
                        if (end < last - 1) c.append(
                            '<li class="page-item disabled"><span class="page-link">...</span></li>');
                        c.append(
                            `<li class="page-item"><a class="page-link" href="#" data-page="${last}">${last}</a></li>`);
                    }
                    c.append(
                        `<li class="page-item ${current === last ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${current + 1}">&raquo;</a></li>`
                    );
                }

                // =========================================================
                // ORCHESTRATION & EVENTS
                // =========================================================
                function loadAll(spin) {
                    if (spin) {
                        $('#refreshIcon').addClass('ri-spin');
                        setTimeout(() => $('#refreshIcon').removeClass('ri-spin'), 700);
                    }
                    loadKpi();
                    loadPhotoFeed();
                    loadCharts();
                    loadRecentScans();
                    loadTable(state.currentPage, true);
                    loadScanHistory(state.storyPage, true);
                }

                function triggerExport() {
                    const params = new URLSearchParams(getTableParams(1));
                    window.location.href = URLS.exportBase + '?' + params.toString();
                }

                function triggerStoryExport() {
                    const params = new URLSearchParams(getStoryParams(1));
                    window.location.href = URLS.scanHistoryExport + '?' + params.toString();
                }

                // =========================================================
                // STOCK BY DATE (00:00 WIB) LOADER & ACTIONS
                // =========================================================
                function getStockByDateParams() {
                    const start = $('#sbdStartDate').val();
                    const end = $('#sbdEndDate').val();
                    const isAll = !start && !end;
                    return {
                        sort_by: state.sbdSortBy,
                        sort_dir: state.sbdSortDir,
                        start_date: start || '',
                        end_date: end || '',
                        all: isAll ? '1' : '0',
                    };
                }

                function showStockByDateFeedback(message, type) {
                    const $box = $('#stockByDateFeedback');
                    if (!$box.length) return;
                    $box.removeClass('d-none alert-success alert-warning alert-danger alert-info')
                        .addClass('alert-' + (type || 'info'))
                        .text(message);
                }

                function renderLiveStockByDate(live) {
                    if (!live) return;
                    $('#sbdLiveComputedAt').text(live.computed_at ? ('Update: ' + live.computed_at) : '-');
                    $('#sbdLiveWpm').text(live.qty_wpm ?? 0);
                    $('#sbdLivePrd').text(live.qty_prd ?? 0);
                    $('#sbdLiveWfg').text(live.qty_wfg ?? 0);
                    $('#sbdLivePas').text(live.qty_pas ?? 0);
                    $('#sbdLiveQcPm').text(live.qty_qc_pm ?? 0);
                    $('#sbdLiveQcProses').text(live.qty_qc_proses ?? 0);
                    $('#sbdLiveEng').text(live.qty_eng ?? 0);
                    $('#sbdLiveTotalActive').text(live.total_active ?? 0);
                    $('#sbdLiveScrap').text('Scrap: ' + (live.qty_scrap ?? 0));

                    const fmtTransit = (val) => val > 0 ? `(+${val} transit)` : '';
                    $('#sbdLiveTransitWpm').text(fmtTransit(live.in_transit_to_wpm || 0));
                    $('#sbdLiveTransitPrd').text(fmtTransit(live.in_transit_to_prd || 0));
                    $('#sbdLiveTransitWfg').text(fmtTransit(live.in_transit_to_wfg || 0));
                    $('#sbdLiveTransitPas').text(fmtTransit(live.in_transit_to_pas || 0));
                }

                function loadStockByDate(silent) {
                    if (!silent) {
                        $('#tableStockByDateBody').css('opacity', '0.55');
                    }

                    $.ajax({
                        url: URLS.stockByDate,
                        method: 'GET',
                        data: getStockByDateParams(),
                        success: function(res) {
                            $('#tableStockByDateBody').css('opacity', '1');
                            renderLiveStockByDate(res.live);

                            if (res.table_ready === false) {
                                showStockByDateFeedback(res.message ||
                                    'Tabel kempu_stock_by_date belum dimigrasi.', 'warning');
                            } else {
                                $('#stockByDateFeedback').addClass('d-none');
                            }

                            const rows = Array.isArray(res.records) ? res.records : [];
                            $('#stockDateTabCountBadge').text(rows.length);

                            if (rows.length === 0) {
                                $('#tableStockByDateBody').html(
                                    '<tr><td colspan="13" class="text-center py-5 km-text-muted">Belum ada snapshot Stock by Date pada periode ini. Klik <strong>Snapshot Sekarang</strong> atau tunggu jadwal otomatis pukul 00:00 WIB.</td></tr>'
                                );
                                return;
                            }

                            const areaCell = (qty, transit) => {
                                const trBadge = (transit && transit > 0) ?
                                    `<div><span class="badge bg-info bg-opacity-10 text-info" style="font-size:10px">+${transit} transit</span></div>` :
                                    '';
                                return `<td class="text-center"><strong class="km-text-strong">${qty}</strong>${trBadge}</td>`;
                            };

                            let html = '';
                            rows.forEach((r, idx) => {
                                const srcBadge = r.source === 'manual' ?
                                    '<span class="badge bg-primary bg-opacity-10 text-primary ms-1" style="font-size:10px">Manual</span>' :
                                    '<span class="badge bg-success bg-opacity-10 text-success ms-1" style="font-size:10px">00:00 Auto</span>';
                                html += `<tr>
                                    <td class="ps-3 text-center km-text-muted">${idx + 1}</td>
                                    <td class="text-center fw-semibold km-text-strong">${r.tanggal_formatted || '-'}</td>
                                    ${areaCell(r.qty_wpm, r.in_transit_to_wpm)}
                                    ${areaCell(r.qty_prd, r.in_transit_to_prd)}
                                    ${areaCell(r.qty_wfg, r.in_transit_to_wfg)}
                                    ${areaCell(r.qty_pas, r.in_transit_to_pas)}
                                    <td class="text-center fw-semibold text-warning">${r.qty_qc_pm}</td>
                                    <td class="text-center fw-semibold text-warning">${r.qty_qc_proses}</td>
                                    <td class="text-center fw-semibold km-text-strong">${r.qty_eng}</td>
                                    <td class="text-center fw-bold text-success">${r.total_active}</td>
                                    <td class="text-center text-danger fw-semibold">${r.qty_scrap}</td>
                                    <td class="text-center fw-bold km-text-strong">${r.total_all}</td>
                                    <td class="text-center pe-3 fs-11 km-text-muted">${r.snapshot_at || '-'}${srcBadge}</td>
                                </tr>`;
                            });

                            $('#tableStockByDateBody').html(html);
                        },
                        error: function() {
                            $('#tableStockByDateBody').css('opacity', '1').html(
                                '<tr><td colspan="13" class="text-center py-4 text-danger">Gagal memuat data Stock by Date.</td></tr>'
                            );
                        }
                    });
                }

                function triggerStockByDateExport() {
                    const params = new URLSearchParams(getStockByDateParams());
                    window.location.href = URLS.stockByDateExport + '?' + params.toString();
                }

                function setupAutoRefresh(ms) {
                    if (state.autoTimer) {
                        clearInterval(state.autoTimer);
                        state.autoTimer = null;
                    }
                    if (ms > 0) {
                        state.autoTimer = setInterval(function() {
                            loadKpi();
                            loadPhotoFeed();
                            loadCharts();
                            loadRecentScans();
                            loadTable(state.currentPage, true);
                            loadScanHistory(state.storyPage, true);
                        }, ms);
                    }
                }

                $(document).ready(function() {
                    loadAll(false);
                    setupAutoRefresh(30000);

                    // Observe Velzon Light/Dark Mode toggle -> smooth in-place chart re-theme (no destroy/flicker)
                    const themeObserver = new MutationObserver(function(muts) {
                        for (const m of muts) {
                            if (m.attributeName === 'data-layout-mode' || m.attributeName ===
                                'data-bs-theme') {
                                if (state.chartsCache) renderAllCharts(state.chartsCache, true);
                                break;
                            }
                        }
                    });
                    themeObserver.observe(document.documentElement, {
                        attributes: true,
                        attributeFilter: ['data-layout-mode', 'data-bs-theme']
                    });

                    // Main Tab switch pill active sync
                    $('#mainTableTabs').on('shown.bs.tab', 'button', function() {
                        $('#mainTableTabs .km-chip').removeClass('active');
                        $(this).addClass('active');
                        const tabId = $(this).attr('id');
                        if (tabId === 'tabStoryScanBtn') {
                            loadScanHistory(1, false);
                        } else if (tabId === 'tabStockByDateBtn') {
                            loadStockByDate(false);
                        }
                    });

                    // Stock by Date Quick Presets & Actions
                    $('.btn-sbd-preset').on('click', function() {
                        $('.btn-sbd-preset').removeClass('active');
                        $(this).addClass('active');
                        const preset = String($(this).data('preset'));
                        const toIso = (dt) => {
                            const y = dt.getFullYear();
                            const m = String(dt.getMonth() + 1).padStart(2, '0');
                            const d = String(dt.getDate()).padStart(2, '0');
                            return `${y}-${m}-${d}`;
                        };
                        const today = new Date();
                        if (preset === 'all') {
                            $('#sbdStartDate').val('');
                            $('#sbdEndDate').val('');
                        } else {
                            const start = new Date();
                            start.setDate(today.getDate() - (parseInt(preset, 10) - 1));
                            $('#sbdStartDate').val(toIso(start));
                            $('#sbdEndDate').val(toIso(today));
                        }
                        loadStockByDate(false);
                    });

                    $('#sbdStartDate, #sbdEndDate').on('change', function() {
                        $('.btn-sbd-preset').removeClass('active');
                        loadStockByDate(false);
                    });

                    $('#btnSbdApply').on('click', function() {
                        loadStockByDate(false);
                    });

                    $('#btnExportStockByDate').on('click', triggerStockByDateExport);

                    $('#btnSyncStockByDateNow').on('click', function() {
                        const $btn = $(this);
                        const origHtml = $btn.html();
                        $btn.prop('disabled', true).html(
                            '<i class="ri-loader-4-line ri-spin me-1"></i>Menyimpan...');

                        $.ajax({
                            url: URLS.stockByDateSync,
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json'
                            },
                            success: function(res) {
                                showStockByDateFeedback(res.message ||
                                    'Snapshot berhasil disimpan.', 'success');
                                loadStockByDate(false);
                            },
                            error: function(xhr) {
                                const msg = xhr.responseJSON?.message ||
                                    'Gagal menyimpan snapshot Stock by Date.';
                                showStockByDateFeedback(msg, 'danger');
                            },
                            complete: function() {
                                $btn.prop('disabled', false).html(origHtml);
                            }
                        });
                    });

                    // Story Scan Date Quick Presets
                    $('.btn-story-preset').on('click', function() {
                        $('.btn-story-preset').removeClass('active');
                        $(this).addClass('active');
                        const preset = String($(this).data('preset'));
                        const toIso = (dt) => {
                            const y = dt.getFullYear();
                            const m = String(dt.getMonth() + 1).padStart(2, '0');
                            const d = String(dt.getDate()).padStart(2, '0');
                            return `${y}-${m}-${d}`;
                        };
                        const today = new Date();
                        if (preset === 'today') {
                            $('#storyStartDate').val(toIso(today));
                            $('#storyEndDate').val(toIso(today));
                        } else if (preset === 'yesterday') {
                            const yest = new Date();
                            yest.setDate(today.getDate() - 1);
                            $('#storyStartDate').val(toIso(yest));
                            $('#storyEndDate').val(toIso(yest));
                        } else if (preset === 'all') {
                            $('#storyStartDate').val('');
                            $('#storyEndDate').val('');
                        } else {
                            const start = new Date();
                            start.setDate(today.getDate() - (parseInt(preset, 10) - 1));
                            $('#storyStartDate').val(toIso(start));
                            $('#storyEndDate').val(toIso(today));
                        }
                        state.storyActionName = 'all';
                        loadScanHistory(1, false);
                    });

                    $('#storyStartDate, #storyEndDate').on('change', function() {
                        $('.btn-story-preset').removeClass('active');
                        state.storyActionName = 'all';
                        loadScanHistory(1, false);
                    });

                    $('#storyStage, #storyResult').on('change', function() {
                        state.storyActionName = 'all';
                        loadScanHistory(1, false);
                    });

                    $('#btnStoryApply').on('click', function() {
                        loadScanHistory(1, false);
                    });

                    let storySearchTimer = null;
                    $('#storySearch').on('input', function() {
                        clearTimeout(storySearchTimer);
                        storySearchTimer = setTimeout(() => loadScanHistory(1, false), 350);
                    });

                    $(document).on('click', '.btn-story-action-pill', function() {
                        state.storyActionName = $(this).data('action') || 'all';
                        loadScanHistory(1, false);
                    });

                    $('#btnStoryReset').on('click', function() {
                        const now = new Date();
                        const iso =
                            `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
                        $('#storyStartDate').val(iso);
                        $('#storyEndDate').val(iso);
                        $('#storyStage').val('all');
                        $('#storyResult').val('all');
                        $('#storySearch').val('');
                        state.storyActionName = 'all';
                        state.storySortBy = 'created_at';
                        state.storySortDir = 'desc';
                        updateSortHeaderIcons();
                        $('.btn-story-preset').removeClass('active');
                        $('.btn-story-preset[data-preset="today"]').addClass('active');
                        loadScanHistory(1, false);
                    });

                    $('#btnStoryExport').on('click', triggerStoryExport);

                    $(document).on('click', '#storyPagination .page-link', function(e) {
                        e.preventDefault();
                        const p = parseInt($(this).data('page'), 10);
                        if (p && p !== state.storyPage) loadScanHistory(p, false);
                    });

                    // Station pipeline click (sync ke Daftar Aset & Story Scan sekaligus)
                    const LOC_TO_STORY_STAGE = {
                        'WPM': 'WPM',
                        'QC_PM': 'QC_PM',
                        'PRODUKSI': 'PRODUKSI',
                        'QC_PROSES': 'QC_PROSES',
                        'WFG': 'WFG',
                        'WAREHOUSE_PAS': 'PAS',
                        'ENGINEERING_WORKSHOP': 'ENG',
                    };

                    $('.station-node, .flow-node-pill').on('click', function() {
                        const loc = $(this).data('location');
                        $('.station-node, .flow-node-pill, .pending-station-chip').removeClass(
                            'active active-filter');
                        $(this).addClass('active-filter');
                        $('#filterLocation').val(loc);
                        $('#filterStation').val('all');
                        $('#btnResetStationFilter').removeClass('d-none');
                        loadTable(1);

                        if (LOC_TO_STORY_STAGE[loc]) {
                            $('#storyStage').val(LOC_TO_STORY_STAGE[loc]);
                            state.storyActionName = 'all';
                            loadScanHistory(1, false);
                        }
                    });

                    $('.pending-station-chip').on('click', function() {
                        const stKey = $(this).data('station');
                        $('.station-node, .flow-node-pill, .pending-station-chip').removeClass(
                            'active active-filter');
                        $(this).addClass('active');
                        $('#filterLocation').val('all');
                        $('#filterStation').val(stKey);
                        $('#btnResetStationFilter').removeClass('d-none');
                        loadTable(1);

                        const tableEl = document.getElementById('filterStation');
                        if (tableEl) {
                            tableEl.scrollIntoView({
                                behavior: 'smooth',
                                block: 'center'
                            });
                        }
                    });

                    $('#btnResetStationFilter').on('click', function() {
                        $('.station-node, .flow-node-pill, .pending-station-chip').removeClass(
                            'active active-filter');
                        $(this).addClass('d-none');
                        $('#filterLocation').val('all');
                        $('#filterStation').val('all');
                        $('#storyStage').val('all');
                        state.storyActionName = 'all';
                        loadTable(1);
                        loadScanHistory(1, false);
                    });

                    // Interactive KPI tile shortcuts
                    $('#tileDraftFilling').on('click', function() {
                        $('#filterSpecial').val('draft_filling');
                        loadTable(1);
                    });
                    $('#tileQcHold').on('click', function() {
                        $('#filterSpecial').val('qc_hold');
                        loadTable(1);
                    });
                    $('#tileReusedWarn').on('click', function() {
                        $('#filterReusedStatus').val('warning');
                        loadTable(1);
                    });
                    $('#tileTagIssue').on('click', function() {
                        $('#filterTagIssue').val('any_missing');
                        loadTable(1);
                    });

                    // Photo gallery filter & horizontal nav
                    $('#photoFeedFilter').on('click', '.km-chip', function() {
                        $('#photoFeedFilter .km-chip').removeClass('active');
                        $(this).addClass('active');
                        state.photoFilter = $(this).data('filter');
                        loadPhotoFeed();
                    });

                    $('#btnPhotoPrev').on('click', function() {
                        const rail = document.querySelector('#photoGalleryContainer .photo-rail');
                        if (rail) rail.scrollBy({
                            left: -350,
                            behavior: 'smooth'
                        });
                    });
                    $('#btnPhotoNext').on('click', function() {
                        const rail = document.querySelector('#photoGalleryContainer .photo-rail');
                        if (rail) rail.scrollBy({
                            left: 350,
                            behavior: 'smooth'
                        });
                    });
                    $(window).on('resize', updatePhotoNavButtons);

                    // Trend range
                    $('.btn-trend-range').on('click', function() {
                        $('.btn-trend-range').removeClass('active');
                        $(this).addClass('active');
                        state.trendDays = $(this).data('days');
                        loadCharts();
                    });

                    // Table filters
                    $('#filterLocation, #filterStation, #filterSpecial, #filterReusedStatus, #filterCondition, #filterTagIssue')
                        .on(
                            'change',
                            function() {
                                loadTable(1);
                            });

                    let searchTimer = null;
                    $('#filterSearch').on('input', function() {
                        clearTimeout(searchTimer);
                        searchTimer = setTimeout(() => loadTable(1), 350);
                    });

                    $('#btnResetFilters').on('click', function() {
                        $('#filterSearch').val('');
                        $('#filterLocation, #filterStation, #filterSpecial, #filterReusedStatus, #filterCondition, #filterTagIssue')
                            .val('all');
                        $('.station-node, .flow-node-pill, .pending-station-chip').removeClass(
                            'active active-filter');
                        $('#btnResetStationFilter').addClass('d-none');
                        state.sortBy = 'last_scanned_at';
                        state.sortDir = 'desc';
                        updateSortHeaderIcons();
                        loadTable(1);
                    });

                    // Table Header Sorting (Tab 1, Tab 2, Tab 3)
                    $('#paneMasterAssets').on('click', '.km-sortable-th', function() {
                        const col = $(this).data('sort');
                        if (!col) return;
                        if (state.sortBy === col) {
                            state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
                        } else {
                            state.sortBy = col;
                            state.sortDir = ['reused', 'photos', 'last_scanned_at'].includes(col) ? 'desc' :
                                'asc';
                        }
                        updateSortHeaderIcons();
                        loadTable(1);
                    });

                    $('#paneStoryScan').on('click', '.km-sortable-th', function() {
                        const col = $(this).data('sort');
                        if (!col) return;
                        if (state.storySortBy === col) {
                            state.storySortDir = state.storySortDir === 'asc' ? 'desc' : 'asc';
                        } else {
                            state.storySortBy = col;
                            state.storySortDir = ['created_at', 'reused_count'].includes(col) ? 'desc' :
                                'asc';
                        }
                        updateSortHeaderIcons();
                        loadScanHistory(1, false);
                    });

                    $('#paneStockByDate').on('click', '.km-sortable-th', function() {
                        const col = $(this).data('sort');
                        if (!col) return;
                        if (state.sbdSortBy === col) {
                            state.sbdSortDir = state.sbdSortDir === 'asc' ? 'desc' : 'asc';
                        } else {
                            state.sbdSortBy = col;
                            state.sbdSortDir = 'desc';
                        }
                        updateSortHeaderIcons();
                        loadStockByDate(false);
                    });

                    updateSortHeaderIcons();

                    // Pagination
                    $(document).on('click', '#paginationContainer .page-link', function(e) {
                        e.preventDefault();
                        const p = parseInt($(this).data('page'), 10);
                        if (p && p !== state.currentPage) loadTable(p);
                    });

                    // Open Traceability Modal
                    $(document).on('click', '.btn-show-history', function() {
                        openTraceabilityModal($(this).data('id'));
                    });

                    $('#btnQuickTrace').on('click', function() {
                        const q = $('#quickTraceInput').val().trim();
                        if (q) openTraceabilityModal(q);
                        else $('#quickTraceInput').focus();
                    });
                    $('#quickTraceInput').on('keypress', function(e) {
                        if (e.which === 13) {
                            e.preventDefault();
                            $('#btnQuickTrace').click();
                        }
                    });

                    // Camera Scanner for Quick Trace
                    let traceQrScanner = null;
                    let traceFacingMode = 'environment';
                    let isTraceScannerRunning = false;

                    async function stopTraceCamera() {
                        if (traceQrScanner && isTraceScannerRunning) {
                            try {
                                await traceQrScanner.stop();
                            } catch (err) {}
                        }
                        isTraceScannerRunning = false;
                    }

                    async function startTraceCamera() {
                        await stopTraceCamera();
                        if (typeof Html5Qrcode === 'undefined') {
                            $('#cameraTraceStatus').text('Library kamera gagal dimuat.');
                            return;
                        }
                        if (!traceQrScanner) {
                            traceQrScanner = new Html5Qrcode('dashboardKempuReader');
                        }
                        $('#cameraTraceStatus').text('Arahkan kamera ke barcode / QR Kempu...');
                        const config = {
                            fps: 12,
                            qrbox: {
                                width: 240,
                                height: 160
                            }
                        };
                        const onSuccess = async (decodedText) => {
                            const code = String(decodedText || '').trim();
                            if (!code) return;
                            await stopTraceCamera();
                            bootstrap.Modal.getOrCreateInstance(document.getElementById(
                                'modalCameraTrace')).hide();
                            $('#quickTraceInput').val(code);
                            openTraceabilityModal(code);
                        };

                        try {
                            await traceQrScanner.start({
                                facingMode: traceFacingMode
                            }, config, onSuccess, () => {});
                            isTraceScannerRunning = true;
                        } catch (err) {
                            try {
                                const cams = await Html5Qrcode.getCameras();
                                if (cams && cams.length) {
                                    await traceQrScanner.start(cams[0].id, config, onSuccess, () => {});
                                    isTraceScannerRunning = true;
                                } else {
                                    $('#cameraTraceStatus').text('Kamera tidak ditemukan atau izin ditolak.');
                                }
                            } catch (e2) {
                                $('#cameraTraceStatus').text('Gagal membuka kamera: ' + (e2?.message || e2));
                            }
                        }
                    }

                    $('#btnOpenCameraTrace').on('click', function() {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCameraTrace'))
                            .show();
                    });

                    $('#modalCameraTrace').on('shown.bs.modal', function() {
                        startTraceCamera();
                    });

                    $('#modalCameraTrace').on('hidden.bs.modal', function() {
                        stopTraceCamera();
                    });

                    $('#btnSwitchCamTrace').on('click', function() {
                        traceFacingMode = (traceFacingMode === 'environment') ? 'user' : 'environment';
                        startTraceCamera();
                    });

                    // Open Lightbox
                    $(document).on('click', '.btn-open-lightbox', function(e) {
                        e.stopPropagation();
                        openLightbox($(this).data('gallery'), parseInt($(this).data('index'), 10) || 0);
                    });

                    $('#btnLightboxPrev').on('click', () => stepLightbox(-1));
                    $('#btnLightboxNext').on('click', () => stepLightbox(1));

                    $(document).on('keydown', function(e) {
                        if ($('#modalPhotoLightbox').hasClass('show')) {
                            if (e.key === 'ArrowLeft') stepLightbox(-1);
                            else if (e.key === 'ArrowRight') stepLightbox(1);
                        }
                    });

                    // Refresh / Auto / Export
                    $('#btnRefreshAll').on('click', () => loadAll(true));
                    $('#autoRefreshInterval').on('change', function() {
                        setupAutoRefresh(parseInt($(this).val(), 10) || 0);
                    });
                    $('#btnExportData, #btnExportHeader').on('click', triggerExport);
                });
            })();
        </script>
    </body>

</html>
