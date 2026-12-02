@extends('layouts.app')

@section('title', ' | Monitoring Bongkar Muat (All Section)')

@section('sidebar-size', 'sm')

@section('styles')
    <style>
        :root {
            --bm-bg: transparent;
            --bm-surface: var(--vz-card-bg-custom, #ffffff);
            --bm-surface-soft: var(--vz-light, #f8fafc);
            --bm-surface-alt: #f1f5f9;
            --bm-border: var(--vz-border-color, #e2e8f0);
            --bm-border-strong: #cbd5e1;
            --bm-text: var(--vz-body-color, #334155);
            --bm-text-strong: #0f172a;
            --bm-muted: #64748b;
            --bm-header-grad: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            --bm-shadow: 0 2px 10px rgba(15, 23, 42, .04);
            --bm-shadow-hover: 0 12px 26px -8px rgba(15, 23, 42, .11);
            --bm-active-bg: #0f172a;
            --bm-active-fg: #ffffff;
            --bm-wfg: #4f46e5;
            --bm-wrm: #d97706;
            --bm-wpm: #059669;
        }

        [data-layout-mode="dark"],
        [data-bs-theme="dark"] {
            --bm-bg: transparent;
            --bm-surface: var(--vz-card-bg-custom, #212529);
            --bm-surface-soft: #262a2f;
            --bm-surface-alt: #2b3036;
            --bm-border: rgba(255, 255, 255, 0.09);
            --bm-border-strong: rgba(255, 255, 255, 0.16);
            --bm-text: #ced4da;
            --bm-text-strong: #f3f6f9;
            --bm-muted: #878a99;
            --bm-header-grad: linear-gradient(135deg, #212529 0%, #262a2f 100%);
            --bm-shadow: 0 2px 12px rgba(0, 0, 0, .28);
            --bm-shadow-hover: 0 12px 26px -8px rgba(0, 0, 0, .48);
            --bm-active-bg: #4f46e5;
            --bm-active-fg: #ffffff;
        }

        .bm-page {
            background: var(--bm-bg);
            color: var(--bm-text);
            min-height: calc(100vh - 70px);
        }

        .bm-text-strong {
            color: var(--bm-text-strong) !important;
        }

        .bm-text-muted {
            color: var(--bm-muted) !important;
        }

        .bm-surface-soft {
            background: var(--bm-surface-soft) !important;
            border-color: var(--bm-border) !important;
        }

        .bm-input-addon {
            background: var(--bm-surface-soft) !important;
            border-color: var(--bm-border) !important;
            color: var(--bm-muted) !important;
        }

        .bm-page .form-control,
        .bm-page .form-select {
            background-color: var(--bm-surface-soft);
            border-color: var(--bm-border);
            color: var(--bm-text-strong);
        }

        .bm-page .form-control::placeholder {
            color: var(--bm-muted);
        }

        .bm-page .border-top,
        .bm-page .border-bottom,
        .bm-page .border-end,
        .bm-page .border {
            border-color: var(--bm-border) !important;
        }

        /* Command Header */
        .bm-header-card {
            background: var(--bm-header-grad);
            border: 1px solid var(--bm-border);
            border-radius: 16px;
            box-shadow: var(--bm-shadow);
        }

        .live-indicator {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(16, 185, 129, .12);
            border: 1px solid rgba(16, 185, 129, .35);
            color: #059669;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
        }

        [data-layout-mode="dark"] .live-indicator,
        [data-bs-theme="dark"] .live-indicator {
            background: rgba(16, 185, 129, .16);
            border-color: rgba(52, 211, 153, .35);
            color: #34d399;
        }

        .live-indicator.paused {
            background: var(--bm-surface-alt);
            border-color: var(--bm-border-strong);
            color: var(--bm-muted);
        }

        .live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            position: relative;
        }

        .live-dot::after {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            background: rgba(16, 185, 129, .45);
            animation: bm-ping 1.6s cubic-bezier(0, 0, 0.2, 1) infinite;
        }

        .live-indicator.paused .live-dot {
            background: #94a3b8;
        }

        .live-indicator.paused .live-dot::after {
            display: none;
        }

        @keyframes bm-ping {
            0% { transform: scale(.8); opacity: .9; }
            75%, 100% { transform: scale(2); opacity: 0; }
        }

        /* Section Filter Pills */
        .section-switcher {
            display: inline-flex;
            background: var(--bm-surface-alt);
            padding: 4px;
            border-radius: 12px;
            gap: 4px;
            border: 1px solid var(--bm-border);
        }

        .section-pill {
            border: none;
            background: transparent;
            color: var(--bm-muted);
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 9px;
            transition: all .18s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }

        .section-pill:hover {
            color: var(--bm-text-strong);
            background: rgba(148, 163, 184, .12);
        }

        .section-pill.active {
            background: var(--bm-surface);
            color: var(--bm-text-strong);
            box-shadow: 0 2px 6px rgba(0, 0, 0, .12);
        }

        .section-pill[data-section="wfg"].active { color: #6366f1; }
        .section-pill[data-section="wrm"].active { color: #f59e0b; }
        .section-pill[data-section="wpm"].active { color: #10b981; }

        .sec-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        /* Section Pulse Cards */
        .pulse-card {
            background: var(--bm-surface);
            border: 1px solid var(--bm-border);
            border-radius: 14px;
            padding: 16px 18px;
            transition: all .2s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            box-shadow: var(--bm-shadow);
        }

        .pulse-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
        }

        .pulse-card.pulse-wfg::before { background: var(--bm-wfg); }
        .pulse-card.pulse-wrm::before { background: var(--bm-wrm); }
        .pulse-card.pulse-wpm::before { background: var(--bm-wpm); }

        .pulse-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--bm-shadow-hover);
        }

        .pulse-card.selected-wfg { border-color: var(--bm-wfg); box-shadow: 0 0 0 3px rgba(79, 70, 229, .2); }
        .pulse-card.selected-wrm { border-color: var(--bm-wrm); box-shadow: 0 0 0 3px rgba(217, 119, 6, .22); }
        .pulse-card.selected-wpm { border-color: var(--bm-wpm); box-shadow: 0 0 0 3px rgba(5, 150, 105, .22); }

        .pulse-stats-box {
            background: var(--bm-surface-soft);
            border: 1px solid var(--bm-border);
            border-radius: 10px;
        }

        .pulse-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .pulse-live-wfg { background: rgba(79, 70, 229, .14); color: #4338ca; }
        .pulse-live-wrm { background: rgba(245, 158, 11, .16); color: #b45309; }
        .pulse-live-wpm { background: rgba(16, 185, 129, .14); color: #047857; }

        [data-layout-mode="dark"] .pulse-live-wfg,
        [data-bs-theme="dark"] .pulse-live-wfg { background: rgba(99, 102, 241, .2); color: #a5b4fc; }
        [data-layout-mode="dark"] .pulse-live-wrm,
        [data-bs-theme="dark"] .pulse-live-wrm { background: rgba(245, 158, 11, .2); color: #fcd34d; }
        [data-layout-mode="dark"] .pulse-live-wpm,
        [data-bs-theme="dark"] .pulse-live-wpm { background: rgba(16, 185, 129, .2); color: #6ee7b7; }

        .gate-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 10.5px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 6px;
            background: var(--bm-surface-alt);
            color: var(--bm-text-strong);
            border: 1px solid var(--bm-border);
        }

        /* Generic Dashboard Card */
        .bm-card {
            background: var(--bm-surface);
            border: 1px solid var(--bm-border);
            border-radius: 14px;
            box-shadow: var(--bm-shadow);
        }

        /* Live Dock Cards — Smooth Horizontal Scroll Rail */
        .live-carousel-wrap {
            position: relative;
        }

        .live-grid {
            display: flex;
            flex-wrap: nowrap;
            gap: 16px;
            overflow-x: auto;
            overflow-y: hidden;
            scroll-behavior: smooth;
            scroll-snap-type: x proximity;
            padding: 4px 2px 12px 2px;
            cursor: grab;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            scrollbar-color: var(--bm-border-strong) transparent;
        }

        .live-grid.is-dragging {
            cursor: grabbing;
            scroll-behavior: auto;
            scroll-snap-type: none;
            user-select: none;
        }

        .live-grid::-webkit-scrollbar {
            height: 7px;
        }

        .live-grid::-webkit-scrollbar-track {
            background: var(--bm-surface-alt);
            border-radius: 99px;
        }

        .live-grid::-webkit-scrollbar-thumb {
            background: var(--bm-border-strong);
            border-radius: 99px;
        }

        .live-grid::-webkit-scrollbar-thumb:hover {
            background: var(--bm-muted);
        }

        .live-nav-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid var(--bm-border);
            background: var(--bm-surface-soft);
            color: var(--bm-text-strong);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all .16s ease;
            font-size: 16px;
        }

        .live-nav-btn:hover:not(:disabled) {
            background: var(--bm-active-bg);
            border-color: var(--bm-active-bg);
            color: var(--bm-active-fg);
        }

        .live-nav-btn:disabled {
            opacity: .38;
            cursor: not-allowed;
        }

        .dock-card {
            flex: 0 0 340px;
            min-width: 340px;
            max-width: 340px;
            scroll-snap-align: start;
            background: var(--bm-surface);
            border: 1px solid var(--bm-border);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
            position: relative;
        }

        @media (max-width: 575.98px) {
            .dock-card {
                flex: 0 0 88%;
                min-width: 280px;
                max-width: 88%;
            }
        }

        .dock-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--bm-shadow-hover);
            border-color: var(--bm-border-strong);
        }

        .dock-card-footer {
            background: var(--bm-surface-soft);
            border-top: 1px solid var(--bm-border);
        }

        .dock-card-accent {
            height: 4px;
            width: 100%;
        }

        .dock-card-accent.sec-WFG { background: linear-gradient(90deg, #4f46e5, #0ea5e9); }
        .dock-card-accent.sec-WRM { background: linear-gradient(90deg, #f59e0b, #ea580c); }
        .dock-card-accent.sec-WPM { background: linear-gradient(90deg, #10b981, #0d9488); }

        .sec-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: .04em;
        }

        .sec-badge.sec-WFG { background: rgba(79, 70, 229, .12); color: #4338ca; border: 1px solid rgba(79, 70, 229, .28); }
        .sec-badge.sec-WRM { background: rgba(245, 158, 11, .14); color: #b45309; border: 1px solid rgba(245, 158, 11, .3); }
        .sec-badge.sec-WPM { background: rgba(16, 185, 129, .13); color: #047857; border: 1px solid rgba(16, 185, 129, .28); }

        [data-layout-mode="dark"] .sec-badge.sec-WFG,
        [data-bs-theme="dark"] .sec-badge.sec-WFG { background: rgba(99, 102, 241, .18); color: #a5b4fc; border-color: rgba(129, 140, 248, .35); }
        [data-layout-mode="dark"] .sec-badge.sec-WRM,
        [data-bs-theme="dark"] .sec-badge.sec-WRM { background: rgba(245, 158, 11, .18); color: #fcd34d; border-color: rgba(251, 191, 36, .35); }
        [data-layout-mode="dark"] .sec-badge.sec-WPM,
        [data-bs-theme="dark"] .sec-badge.sec-WPM { background: rgba(16, 185, 129, .18); color: #6ee7b7; border-color: rgba(52, 211, 153, .35); }

        .tipe-badge {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .tipe-badge.tipe-muat { background: rgba(59, 130, 246, .14); color: #1d4ed8; }
        .tipe-badge.tipe-bongkar { background: rgba(245, 158, 11, .16); color: #92400e; }

        [data-layout-mode="dark"] .tipe-badge.tipe-muat,
        [data-bs-theme="dark"] .tipe-badge.tipe-muat { background: rgba(59, 130, 246, .2); color: #93c5fd; }
        [data-layout-mode="dark"] .tipe-badge.tipe-bongkar,
        [data-bs-theme="dark"] .tipe-badge.tipe-bongkar { background: rgba(245, 158, 11, .2); color: #fde68a; }

        .nopol-plate {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .04em;
            color: var(--bm-text-strong);
            background: var(--bm-surface-soft);
            border: 1.5px solid var(--bm-border-strong);
            padding: 3px 10px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .gate-pill-strong {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: var(--bm-active-bg);
            color: var(--bm-active-fg);
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 7px;
        }

        /* Timer Box inside Dock Card */
        .timer-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 11px;
            border-radius: 10px;
            background: var(--bm-surface-soft);
            border: 1px solid var(--bm-border);
        }

        .timer-strip.timer-running {
            background: rgba(16, 185, 129, .1);
            border-color: rgba(16, 185, 129, .32);
        }

        .timer-strip.timer-warning {
            background: rgba(245, 158, 11, .12);
            border-color: rgba(245, 158, 11, .35);
        }

        .timer-strip.timer-danger {
            background: rgba(239, 68, 68, .13);
            border-color: rgba(239, 68, 68, .4);
            animation: bm-soft-pulse 2s infinite;
        }

        @keyframes bm-soft-pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, .22); }
            50% { box-shadow: 0 0 0 5px rgba(239, 68, 68, 0); }
        }

        .timer-clock {
            font-family: 'Consolas', 'Courier New', monospace;
            font-size: 13px;
            font-weight: 800;
            color: var(--bm-text-strong);
        }

        .timer-strip.timer-running .timer-clock { color: #10b981; }
        .timer-strip.timer-warning .timer-clock { color: #f59e0b; }
        .timer-strip.timer-danger .timer-clock { color: #ef4444; }

        /* Mini 4-Step Workflow Bar */
        .mini-stepper {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 4px;
        }

        .step-seg {
            text-align: center;
        }

        .step-bar {
            height: 4px;
            border-radius: 99px;
            background: var(--bm-border-strong);
            margin-bottom: 4px;
        }

        .step-seg.done .step-bar { background: #10b981; }
        .step-seg.current .step-bar { background: #3b82f6; }
        .step-seg.current-warn .step-bar { background: #f59e0b; }

        .step-lbl {
            font-size: 9.5px;
            font-weight: 600;
            color: var(--bm-muted);
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .step-seg.done .step-lbl { color: #10b981; }
        .step-seg.current .step-lbl { color: #3b82f6; font-weight: 700; }
        .step-seg.current-warn .step-lbl { color: #f59e0b; font-weight: 700; }

        /* Mini Items Box */
        .dock-items-box {
            background: var(--bm-surface-soft);
            border: 1px dashed var(--bm-border-strong);
            border-radius: 9px;
            padding: 8px 10px;
            font-size: 11px;
        }

        .dock-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 2px 0;
        }

        .bm-qty-pill {
            background: var(--bm-surface);
            color: var(--bm-text-strong);
            border: 1px solid var(--bm-border);
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 6px;
        }

        /* KPI Mini Cards */
        .kpi-tile {
            background: var(--bm-surface);
            border: 1px solid var(--bm-border);
            border-radius: 13px;
            padding: 15px 16px;
            height: 100%;
            box-shadow: var(--bm-shadow);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .kpi-tile:hover {
            transform: translateY(-2px);
            box-shadow: var(--bm-shadow-hover);
        }

        .kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        /* Status Badges */
        .st-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .st-draft { background: rgba(148, 163, 184, .16); color: #475569; border: 1px solid rgba(148, 163, 184, .35); }
        .st-submitted { background: rgba(59, 130, 246, .14); color: #1d4ed8; border: 1px solid rgba(59, 130, 246, .3); }
        .st-approved, .st-loaded { background: rgba(139, 92, 246, .14); color: #6d28d9; border: 1px solid rgba(139, 92, 246, .3); }
        .st-finished { background: rgba(245, 158, 11, .16); color: #b45309; border: 1px solid rgba(245, 158, 11, .35); }
        .st-verified { background: rgba(16, 185, 129, .14); color: #047857; border: 1px solid rgba(16, 185, 129, .3); }
        .st-rejected { background: rgba(239, 68, 68, .14); color: #b91c1c; border: 1px solid rgba(239, 68, 68, .3); }

        [data-layout-mode="dark"] .st-draft, [data-bs-theme="dark"] .st-draft { color: #cbd5e1; }
        [data-layout-mode="dark"] .st-submitted, [data-bs-theme="dark"] .st-submitted { color: #93c5fd; }
        [data-layout-mode="dark"] .st-approved, [data-bs-theme="dark"] .st-approved,
        [data-layout-mode="dark"] .st-loaded, [data-bs-theme="dark"] .st-loaded { color: #c4b5fd; }
        [data-layout-mode="dark"] .st-finished, [data-bs-theme="dark"] .st-finished { color: #fcd34d; }
        [data-layout-mode="dark"] .st-verified, [data-bs-theme="dark"] .st-verified { color: #6ee7b7; }
        [data-layout-mode="dark"] .st-rejected, [data-bs-theme="dark"] .st-rejected { color: #fca5a5; }

        /* Stage Filter Chips */
        .stage-chip {
            border: 1px solid var(--bm-border);
            background: var(--bm-surface-soft);
            color: var(--bm-text);
            font-size: 12px;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all .15s ease;
        }

        .stage-chip:hover {
            border-color: var(--bm-border-strong);
            color: var(--bm-text-strong);
        }

        .stage-chip.active {
            background: var(--bm-active-bg);
            border-color: var(--bm-active-bg);
            color: var(--bm-active-fg);
        }

        .stage-chip .cnt-pill {
            font-size: 10.5px;
            padding: 1px 7px;
            border-radius: 999px;
            background: rgba(148, 163, 184, .18);
        }

        .stage-chip.active .cnt-pill {
            background: rgba(255, 255, 255, .22);
            color: #ffffff;
        }

        /* Preset Buttons */
        .preset-btn {
            border: 1px solid var(--bm-border);
            background: var(--bm-surface-soft);
            color: var(--bm-text);
            font-size: 11.5px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 7px;
            cursor: pointer;
            transition: all .15s ease;
        }

        .preset-btn.active, .preset-btn:hover {
            background: rgba(79, 70, 229, .15);
            border-color: rgba(99, 102, 241, .45);
            color: #6366f1;
        }

        [data-layout-mode="dark"] .preset-btn.active,
        [data-layout-mode="dark"] .preset-btn:hover,
        [data-bs-theme="dark"] .preset-btn.active,
        [data-bs-theme="dark"] .preset-btn:hover {
            color: #a5b4fc;
        }

        /* WFG Breakdown Tinted Boxes */
        .wfg-box-indigo {
            background: rgba(79, 70, 229, .09);
            border: 1px solid rgba(79, 70, 229, .24);
        }

        .wfg-box-emerald {
            background: rgba(16, 185, 129, .09);
            border: 1px solid rgba(16, 185, 129, .24);
        }

        /* Table Polish */
        .bm-table {
            color: var(--bm-text);
        }

        .bm-table thead th {
            background: var(--bm-surface-soft) !important;
            color: var(--bm-muted);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            border-bottom: 1px solid var(--bm-border);
            white-space: nowrap;
        }

        .bm-table tbody td {
            font-size: 12.5px;
            vertical-align: middle;
            border-color: var(--bm-border);
            background: transparent;
            color: var(--bm-text);
        }

        .bm-table tbody tr:hover td {
            background: var(--bm-surface-soft);
        }

        .table-tabs .nav-link {
            font-size: 12px;
            font-weight: 600;
            color: var(--bm-muted);
            padding: 6px 12px;
            border-radius: 8px;
        }

        .table-tabs .nav-link:hover {
            color: var(--bm-text-strong);
            background: var(--bm-surface-soft);
        }

        .table-tabs .nav-link.active {
            background: var(--bm-active-bg);
            color: var(--bm-active-fg);
        }

        .empty-live-state {
            border: 1.5px dashed var(--bm-border-strong);
            border-radius: 14px;
            background: var(--bm-surface-soft);
            padding: 36px 20px;
            text-align: center;
        }

        .breakdown-bar {
            height: 8px;
            border-radius: 99px;
            background: var(--bm-surface-alt);
            overflow: hidden;
            display: flex;
        }
    </style>
@endsection

@section('content')
    <div class="page-content bm-page">
        <div class="container-fluid">

            {{-- ===================== COMMAND HEADER BAR ===================== --}}
            <div class="bm-header-card p-3 p-lg-4 mb-3">
                <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h4 class="mb-0 fw-bold bm-text-strong" style="letter-spacing:-.02em">
                                <i class="mdi mdi-truck-cargo-container text-primary me-1"></i>
                                Monitoring Bongkar Muat
                            </h4>
                            <span id="liveBadge" class="live-indicator" title="Auto-refresh setiap 30 detik">
                                <span class="live-dot"></span>
                                <span id="liveBadgeText">LIVE</span>
                            </span>
                            <span class="bm-text-muted small" id="lastUpdatedText">Memuat data...</span>
                        </div>
                        <p class="bm-text-muted mb-0 small">
                            Pantauan operasional bongkar muat real-time &amp; analitik terpadu seluruh area — <strong class="bm-text-strong">WFG</strong>, <strong class="bm-text-strong">WRM</strong>, dan <strong class="bm-text-strong">WPM</strong>.
                        </p>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        {{-- Section Switcher --}}
                        <div class="section-switcher" id="sectionSwitcher">
                            <button type="button" class="section-pill active" data-section="all">
                                <i class="mdi mdi-view-grid-outline"></i> Semua Area
                            </button>
                            <button type="button" class="section-pill" data-section="wfg">
                                <span class="sec-dot" style="background:var(--bm-wfg)"></span> WFG
                            </button>
                            <button type="button" class="section-pill" data-section="wrm">
                                <span class="sec-dot" style="background:var(--bm-wrm)"></span> WRM
                            </button>
                            <button type="button" class="section-pill" data-section="wpm">
                                <span class="sec-dot" style="background:var(--bm-wpm)"></span> WPM
                            </button>
                        </div>

                        {{-- Auto Refresh Toggle --}}
                        <button type="button" id="btnToggleAuto" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" title="Aktifkan/Matikan Auto Refresh 30 detik">
                            <i class="mdi mdi-sync"></i>
                            <span id="autoLabel">Auto 30s</span>
                        </button>

                        {{-- Manual Refresh --}}
                        <button type="button" id="btnRefresh" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                            <i class="bx bx-refresh fs-15" id="refreshIcon"></i>
                            <span>Refresh</span>
                        </button>
                    </div>
                </div>

                {{-- Period Filter Row (for KPI, Charts & History) --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="bm-text-muted small fw-semibold"><i class="bx bx-calendar me-1"></i>Periode Analitik:</span>
                        <button type="button" class="preset-btn" data-days="0">Hari Ini</button>
                        <button type="button" class="preset-btn" data-days="7">7 Hari</button>
                        <button type="button" class="preset-btn active" data-days="14">14 Hari</button>
                        <button type="button" class="preset-btn" data-days="30">30 Hari</button>
                        <button type="button" class="preset-btn" data-days="all">Semua</button>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <input type="date" id="startDate" class="form-control form-control-sm" style="width:142px" value="{{ now()->subDays(13)->format('Y-m-d') }}">
                        <span class="bm-text-muted small">s/d</span>
                        <input type="date" id="endDate" class="form-control form-control-sm" style="width:142px" value="{{ now()->format('Y-m-d') }}">
                        <button type="button" id="btnApplyFilter" class="btn btn-sm btn-primary">
                            <i class="bx bx-filter-alt me-1"></i>Terapkan
                        </button>
                    </div>
                </div>
            </div>

            {{-- ===================== 3-SECTION PULSE OVERVIEW ===================== --}}
            <div class="row g-3 mb-3">
                {{-- WFG Pulse --}}
                <div class="col-lg-4">
                    <div class="pulse-card pulse-wfg" data-card-section="wfg">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="sec-badge sec-WFG">WFG</span>
                                    <span class="fw-bold bm-text-strong fs-14">Warehouse Finish Goods</span>
                                </div>
                                <div class="bm-text-muted" style="font-size:11px">Muat Outbound &amp; Bongkar Inbound</div>
                            </div>
                            <span class="pulse-live-badge pulse-live-wfg" id="pulseLiveBadgeWfg">
                                <i class="mdi mdi-radiobox-marked"></i>
                                <span id="pulseLiveWfg">0</span> Aktif
                            </span>
                        </div>
                        <div class="row g-2 text-center my-2 py-2 pulse-stats-box mx-0">
                            <div class="col-3 border-end">
                                <div class="fw-bold text-primary fs-15" id="pulseTtdWfg">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Tunggu TTD</div>
                            </div>
                            <div class="col-3 border-end">
                                <div class="fw-bold text-warning fs-15" id="pulseVerifWfg">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Tunggu Verif</div>
                            </div>
                            <div class="col-3 border-end">
                                <div class="fw-bold bm-text-strong fs-15" id="pulseTodayWfg">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Hari Ini</div>
                            </div>
                            <div class="col-3">
                                <div class="fw-bold text-success fs-15" id="pulseAvgWfg">-</div>
                                <div class="bm-text-muted" style="font-size:10px">Avg Durasi</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                            <div class="d-flex flex-wrap gap-1 align-items-center" id="pulseGatesWfg">
                                <span class="bm-text-muted small">Memuat gate...</span>
                            </div>
                            <span class="bm-text-muted" style="font-size:11px" id="pulseSplitWfg">Muat: 0 &bull; Bongkar: 0</span>
                        </div>
                    </div>
                </div>

                {{-- WRM Pulse --}}
                <div class="col-lg-4">
                    <div class="pulse-card pulse-wrm" data-card-section="wrm">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="sec-badge sec-WRM">WRM</span>
                                    <span class="fw-bold bm-text-strong fs-14">Warehouse Raw Material</span>
                                </div>
                                <div class="bm-text-muted" style="font-size:11px">Bongkar Bahan Baku (Inbound)</div>
                            </div>
                            <span class="pulse-live-badge pulse-live-wrm" id="pulseLiveBadgeWrm">
                                <i class="mdi mdi-radiobox-marked"></i>
                                <span id="pulseLiveWrm">0</span> Aktif
                            </span>
                        </div>
                        <div class="row g-2 text-center my-2 py-2 pulse-stats-box mx-0">
                            <div class="col-3 border-end">
                                <div class="fw-bold text-primary fs-15" id="pulseTtdWrm">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Tunggu TTD</div>
                            </div>
                            <div class="col-3 border-end">
                                <div class="fw-bold text-warning fs-15" id="pulseVerifWrm">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Tunggu Verif</div>
                            </div>
                            <div class="col-3 border-end">
                                <div class="fw-bold bm-text-strong fs-15" id="pulseTodayWrm">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Hari Ini</div>
                            </div>
                            <div class="col-3">
                                <div class="fw-bold text-success fs-15" id="pulseAvgWrm">-</div>
                                <div class="bm-text-muted" style="font-size:10px">Avg Durasi</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                            <div class="d-flex flex-wrap gap-1 align-items-center" id="pulseGatesWrm">
                                <span class="bm-text-muted small">Memuat gate...</span>
                            </div>
                            <span class="bm-text-muted" style="font-size:11px" id="pulsePeriodWrm">Periode: 0 truk</span>
                        </div>
                    </div>
                </div>

                {{-- WPM Pulse --}}
                <div class="col-lg-4">
                    <div class="pulse-card pulse-wpm" data-card-section="wpm">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="sec-badge sec-WPM">WPM</span>
                                    <span class="fw-bold bm-text-strong fs-14">Warehouse Packaging Material</span>
                                </div>
                                <div class="bm-text-muted" style="font-size:11px">Bongkar Packaging / Kemasan (C001)</div>
                            </div>
                            <span class="pulse-live-badge pulse-live-wpm" id="pulseLiveBadgeWpm">
                                <i class="mdi mdi-radiobox-marked"></i>
                                <span id="pulseLiveWpm">0</span> Aktif
                            </span>
                        </div>
                        <div class="row g-2 text-center my-2 py-2 pulse-stats-box mx-0">
                            <div class="col-3 border-end">
                                <div class="fw-bold text-primary fs-15" id="pulseTtdWpm">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Tunggu TTD</div>
                            </div>
                            <div class="col-3 border-end">
                                <div class="fw-bold text-warning fs-15" id="pulseVerifWpm">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Tunggu Verif</div>
                            </div>
                            <div class="col-3 border-end">
                                <div class="fw-bold bm-text-strong fs-15" id="pulseTodayWpm">0</div>
                                <div class="bm-text-muted" style="font-size:10px">Hari Ini</div>
                            </div>
                            <div class="col-3">
                                <div class="fw-bold text-success fs-15" id="pulseAvgWpm">-</div>
                                <div class="bm-text-muted" style="font-size:10px">Avg Durasi</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                            <div class="d-flex flex-wrap gap-1 align-items-center" id="pulseGatesWpm">
                                <span class="bm-text-muted small">Memuat gate...</span>
                            </div>
                            <span class="bm-text-muted" style="font-size:11px" id="pulsePeriodWpm">Periode: 0 truk</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===================== HERO: LIVE ACTIVE DOCK & PIPELINE MONITOR ===================== --}}
            <div class="bm-card p-3 p-lg-4 mb-3">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="mb-0 fw-bold bm-text-strong">
                                <i class="mdi mdi-radar text-success me-1"></i>
                                Aktivitas Bongkar Muat Live &amp; Dalam Proses
                            </h5>
                            <span class="badge bg-primary-subtle text-primary rounded-pill" id="liveTotalBadge">0 Aktif</span>
                        </div>
                        <p class="bm-text-muted small mb-0">
                            Menampilkan khusus truk berstatus <strong>Draft</strong> yang sudah memulai proses muat/bongkar (memiliki jam mulai) di seluruh area secara real-time.
                        </p>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="input-group input-group-sm" style="width: 245px;">
                            <span class="input-group-text bm-input-addon border-end-0"><i class="bx bx-search"></i></span>
                            <input type="text" id="liveSearchInput" class="form-control border-start-0" placeholder="Cari nopol, gate, ECP, vendor...">
                        </div>
                        <div class="d-inline-flex align-items-center gap-1" id="liveNavControls" style="display:none !important;">
                            <button type="button" class="live-nav-btn" id="btnLivePrev" title="Geser ke kiri" disabled>
                                <i class="bx bx-chevron-left"></i>
                            </button>
                            <button type="button" class="live-nav-btn" id="btnLiveNext" title="Geser ke kanan" disabled>
                                <i class="bx bx-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Tipe Filter Bar --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                    <div class="d-flex flex-wrap gap-2" id="liveStageFilter">
                        <button type="button" class="stage-chip active" data-stage="all">
                            <span class="sec-dot" style="background:#10b981"></span>
                            Semua Sedang Proses <span class="cnt-pill" id="cntStageAll">0</span>
                        </button>
                        <button type="button" class="stage-chip" data-stage="muat">
                            <span class="sec-dot" style="background:#3b82f6"></span>
                            Sedang Muat <span class="cnt-pill" id="cntStageMuat">0</span>
                        </button>
                        <button type="button" class="stage-chip" data-stage="bongkar">
                            <span class="sec-dot" style="background:#f59e0b"></span>
                            Sedang Bongkar <span class="cnt-pill" id="cntStageBongkar">0</span>
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-3 small bm-text-muted">
                        <span><span class="sec-dot me-1" style="background:#10b981"></span>&lt; 60m Normal</span>
                        <span><span class="sec-dot me-1" style="background:#f59e0b"></span>60–119m Perhatian</span>
                        <span><span class="sec-dot me-1" style="background:#ef4444"></span>&ge; 120m Overdue</span>
                    </div>
                </div>

                {{-- Live Cards Container --}}
                <div id="liveMonitorContainer">
                    <div class="text-center py-5 bm-text-muted">
                        <i class="bx bx-loader-alt bx-spin fs-24 d-block mb-2"></i>
                        Memuat aktivitas bongkar muat live...
                    </div>
                </div>
            </div>

            {{-- ===================== KPI PERIOD SUMMARY STRIP ===================== --}}
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4 col-xl">
                    <div class="kpi-tile">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="bm-text-muted small fw-semibold">Total Aktivitas</span>
                            <div class="kpi-icon" style="background:rgba(79,70,229,.14); color:#6366f1">
                                <i class="mdi mdi-truck-check-outline"></i>
                            </div>
                        </div>
                        <div class="fs-24 fw-bold bm-text-strong lh-1 mb-2" id="kpiTotalPeriod">-</div>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge bg-primary-subtle text-primary" style="font-size:10.5px">Muat: <span id="kpiTotalMuat">0</span></span>
                            <span class="badge bg-warning-subtle text-warning" style="font-size:10.5px">Bongkar: <span id="kpiTotalBongkar">0</span></span>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-4 col-xl">
                    <div class="kpi-tile">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="bm-text-muted small fw-semibold">Terverifikasi</span>
                            <div class="kpi-icon" style="background:rgba(16,185,129,.14); color:#10b981">
                                <i class="mdi mdi-check-decagram-outline"></i>
                            </div>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <span class="fs-24 fw-bold text-success lh-1" id="kpiVerified">-</span>
                            <span class="small fw-semibold bm-text-muted" id="kpiVerifiedRate">(0%)</span>
                        </div>
                        <div class="progress" style="height:6px; border-radius:99px; background:var(--bm-surface-alt)">
                            <div class="progress-bar bg-success" id="kpiVerifiedBar" style="width:0%"></div>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-4 col-xl">
                    <div class="kpi-tile">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="bm-text-muted small fw-semibold">Antrian Approval</span>
                            <div class="kpi-icon" style="background:rgba(245,158,11,.15); color:#f59e0b">
                                <i class="mdi mdi-clipboard-clock-outline"></i>
                            </div>
                        </div>
                        <div class="fs-24 fw-bold text-warning lh-1 mb-2" id="kpiWaitingTotal">-</div>
                        <div class="bm-text-muted" style="font-size:11px">
                            TTD: <strong class="bm-text-strong" id="kpiWaitingTtd">0</strong> &bull; Verif: <strong class="bm-text-strong" id="kpiWaitingVerif">0</strong>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-6 col-xl">
                    <div class="kpi-tile">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="bm-text-muted small fw-semibold">Rata-Rata Durasi</span>
                            <div class="kpi-icon" style="background:rgba(14,165,233,.14); color:#0ea5e9">
                                <i class="mdi mdi-timer-outline"></i>
                            </div>
                        </div>
                        <div class="fs-24 fw-bold bm-text-strong lh-1 mb-2" id="kpiAvgDuration">-</div>
                        <div class="bm-text-muted" style="font-size:11px">
                            Aktivitas hari ini: <strong class="bm-text-strong" id="kpiTodayCount">0</strong> (<span id="kpiTodayVerified">0</span> verified)
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl">
                    <div class="kpi-tile">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="bm-text-muted small fw-semibold">Volume Tercatat</span>
                            <div class="kpi-icon" style="background:rgba(139,92,246,.15); color:#8b5cf6">
                                <i class="mdi mdi-package-variant-closed"></i>
                            </div>
                        </div>
                        <div class="fs-24 fw-bold bm-text-strong lh-1 mb-2" id="kpiTotalQty">-</div>
                        <div class="bm-text-muted" style="font-size:11px">
                            Total <strong class="bm-text-strong" id="kpiTotalLines">0</strong> baris item / pallet tercatat
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===================== CHARTS ROW 1: DAILY TREND & STATUS ===================== --}}
            <div class="row g-3 mb-3">
                <div class="col-xl-8">
                    <div class="bm-card p-3 p-lg-4 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <h6 class="fw-bold bm-text-strong mb-0">
                                    <i class="bx bx-bar-chart-alt-2 text-primary me-1"></i>
                                    Tren Aktivitas Bongkar Muat Harian per Area
                                </h6>
                                <small class="bm-text-muted">Perbandingan jumlah truk WFG Muat, WFG Bongkar, WRM, dan WPM</small>
                            </div>
                        </div>
                        <div id="chartTrend" style="height: 310px; width: 100%;"></div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="bm-card p-3 p-lg-4 h-100">
                        <div class="mb-2">
                            <h6 class="fw-bold bm-text-strong mb-0">
                                <i class="bx bx-pie-chart-alt-2 text-success me-1"></i>
                                Distribusi Status Dokumen
                            </h6>
                            <small class="bm-text-muted">Proporsi tahapan dokumen pada periode terpilih</small>
                        </div>
                        <div id="chartStatus" style="height: 310px; width: 100%;"></div>
                    </div>
                </div>
            </div>

            {{-- ===================== CHARTS ROW 2: TOP PARTNERS & SECTION BREAKDOWN ===================== --}}
            <div class="row g-3 mb-3">
                <div class="col-xl-7">
                    <div class="bm-card p-3 p-lg-4 h-100">
                        <div class="mb-2">
                            <h6 class="fw-bold bm-text-strong mb-0">
                                <i class="bx bx-map-pin text-info me-1"></i>
                                Top Destinasi &amp; Supplier / Vendor
                            </h6>
                            <small class="bm-text-muted">Mitra pengiriman / tujuan dengan frekuensi bongkar muat tertinggi</small>
                        </div>
                        <div id="chartDestination" style="height: 290px; width: 100%;"></div>
                    </div>
                </div>

                <div class="col-xl-5">
                    <div class="bm-card p-3 p-lg-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="mb-3">
                                <h6 class="fw-bold bm-text-strong mb-0">
                                    <i class="mdi mdi-chart-box-outline text-primary me-1"></i>
                                    Komposisi Operasional &amp; WFG Outbound
                                </h6>
                                <small class="bm-text-muted">Proporsi volume antar area dan rincian muat WFG</small>
                            </div>

                            {{-- Area Distribution Bar --}}
                            <div class="mb-3 p-3 rounded-3 bm-surface-soft border">
                                <div class="d-flex justify-content-between small fw-semibold mb-1">
                                    <span class="bm-text-strong">Kontribusi Transaksi per Area</span>
                                    <span class="bm-text-muted" id="compTotalLabel">0 truk</span>
                                </div>
                                <div class="breakdown-bar mb-2">
                                    <div id="barWfg" style="width:33%; background:var(--bm-wfg)"></div>
                                    <div id="barWrm" style="width:33%; background:var(--bm-wrm)"></div>
                                    <div id="barWpm" style="width:34%; background:var(--bm-wpm)"></div>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span><span class="sec-dot me-1" style="background:var(--bm-wfg)"></span>WFG: <strong class="bm-text-strong" id="compWfg">0</strong></span>
                                    <span><span class="sec-dot me-1" style="background:var(--bm-wrm)"></span>WRM: <strong class="bm-text-strong" id="compWrm">0</strong></span>
                                    <span><span class="sec-dot me-1" style="background:var(--bm-wpm)"></span>WPM: <strong class="bm-text-strong" id="compWpm">0</strong></span>
                                </div>
                            </div>

                            {{-- WFG Outbound Detail --}}
                            <div id="wfgBreakdownBox" class="row g-2">
                                <div class="col-6">
                                    <div class="p-3 rounded-3 h-100 wfg-box-indigo">
                                        <div class="bm-text-muted fw-semibold" style="font-size:11px">WFG Muat (Slipsheet vs Curah)</div>
                                        <div class="fs-18 fw-bold text-primary mt-1" id="wfgTruckFinish">0 Truk</div>
                                        <div class="mt-2 d-flex justify-content-between" style="font-size:11px">
                                            <span>Slipsheet: <strong class="bm-text-strong" id="wfgSlipsheet">0</strong></span>
                                            <span>Curah: <strong class="bm-text-strong" id="wfgCurah">0</strong></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-3 rounded-3 h-100 wfg-box-emerald">
                                        <div class="bm-text-muted fw-semibold" style="font-size:11px">WFG Outbound (BAS vs SMU)</div>
                                        <div class="fs-18 fw-bold text-success mt-1" id="wfgTotalOutbound">0 Line</div>
                                        <div class="mt-2 d-flex justify-content-between" style="font-size:11px">
                                            <span>BAS: <strong class="bm-text-strong" id="wfgBas">0</strong></span>
                                            <span>SMU: <strong class="bm-text-strong" id="wfgSmu">0</strong></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="p-2 px-3 rounded-3 bm-surface-soft border d-flex justify-content-between align-items-center" style="font-size:12px">
                                        <span class="bm-text-muted fw-medium">WFG Qty Muat (Non-Draft):</span>
                                        <div class="d-flex gap-3">
                                            <span>Full: <strong class="text-success" id="wfgQtyFull">0</strong></span>
                                            <span>Receh: <strong class="text-warning" id="wfgQtyReceh">0</strong></span>
                                            <span>Total: <strong class="bm-text-strong" id="wfgQtyBox">0</strong></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===================== UNIFIED MONITORING TABLE ===================== --}}
            <div class="bm-card overflow-hidden mb-4">
                <div class="p-3 p-lg-4 border-bottom">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
                        <div>
                            <h6 class="fw-bold bm-text-strong mb-0">
                                <i class="bx bx-table text-primary me-1"></i>
                                Daftar Monitoring Bongkar Muat (Semua Area)
                            </h6>
                            <small class="bm-text-muted">Telusuri dokumen aktif, antrian approval, hingga riwayat terverifikasi lintas area</small>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <select id="tableTipeFilter" class="form-select form-select-sm" style="width:135px">
                                <option value="all">Semua Tipe</option>
                                <option value="muat">Muat Saja</option>
                                <option value="bongkar">Bongkar Saja</option>
                            </select>
                            <div class="input-group input-group-sm" style="width: 245px;">
                                <span class="input-group-text bm-input-addon border-end-0"><i class="bx bx-search"></i></span>
                                <input type="text" id="tableSearchInput" class="form-control border-start-0" placeholder="Cari nopol, ECP, SPKB, vendor...">
                            </div>
                        </div>
                    </div>

                    {{-- Status Tabs --}}
                    <ul class="nav nav-pills table-tabs gap-1" id="tableStatusTabs">
                        <li class="nav-item"><a class="nav-link active" href="#" data-status="pending">Antrian Belum Verif</a></li>
                        <li class="nav-item"><a class="nav-link" href="#" data-status="all">Semua</a></li>
                        <li class="nav-item"><a class="nav-link" href="#" data-status="draft">Draft (Proses)</a></li>
                        <li class="nav-item"><a class="nav-link" href="#" data-status="submitted">Tunggu TTD Pengawas</a></li>
                        <li class="nav-item"><a class="nav-link" href="#" data-status="approved">Tunggu TTD Sopir</a></li>
                        <li class="nav-item"><a class="nav-link" href="#" data-status="finished">Menunggu Verifikasi</a></li>
                        <li class="nav-item"><a class="nav-link" href="#" data-status="verified">Terverifikasi</a></li>
                    </ul>
                </div>

                <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
                    <table class="table bm-table align-middle mb-0">
                        <thead class="sticky-top">
                            <tr>
                                <th class="ps-3">Tanggal</th>
                                <th>Area &amp; Tipe</th>
                                <th>Dokumen / ECP</th>
                                <th>Nopol &amp; Gate</th>
                                <th>Destinasi / Vendor</th>
                                <th>Petugas</th>
                                <th class="text-center">Item / Qty</th>
                                <th class="text-center">Waktu &amp; Durasi</th>
                                <th class="text-center">Status</th>
                                <th class="text-center pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="monitoringTableBody">
                            <tr>
                                <td colspan="10" class="text-center py-4 bm-text-muted">
                                    <i class="bx bx-loader-alt bx-spin me-1"></i>Memuat data...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function() {
            const API = {
                kpi: '/api/dashboard/bongkar-muat/kpi',
                live: '/api/dashboard/bongkar-muat/live-monitor',
                table: '/api/dashboard/bongkar-muat/wavepick-status',
                trend: '/api/dashboard/bongkar-muat/chart-trend',
                status: '/api/dashboard/bongkar-muat/chart-status',
                destination: '/api/dashboard/bongkar-muat/chart-destination',
            };

            const STATUS_LABEL = {
                draft: 'Sedang Proses',
                submitted: 'Tunggu TTD Pengawas',
                approved: 'Tunggu TTD Sopir',
                loaded: 'Tunggu TTD Sopir',
                finished: 'Menunggu Verifikasi',
                verified: 'Terverifikasi',
                rejected: 'Ditolak'
            };

            const state = {
                section: 'all',
                liveStage: 'all',
                liveSearch: '',
                tableStatus: 'pending',
                tableTipe: 'all',
                tableSearch: '',
                autoRefresh: true,
                autoTimer: null,
                liveCache: [],
                chartDataCache: {
                    trend: null,
                    status: null,
                    dest: null,
                }
            };

            let trendChart = null;
            let statusChart = null;
            let destChart = null;

            function isDarkMode() {
                const html = document.documentElement;
                return html.getAttribute('data-layout-mode') === 'dark' || html.getAttribute('data-bs-theme') === 'dark';
            }

            function chartTheme() {
                const dark = isDarkMode();
                return {
                    text: dark ? '#cbd5e1' : '#334155',
                    muted: dark ? '#94a3b8' : '#64748b',
                    grid: dark ? 'rgba(255,255,255,0.08)' : '#f1f5f9',
                    line: dark ? 'rgba(255,255,255,0.14)' : '#e2e8f0',
                    pieBorder: dark ? '#212529' : '#ffffff',
                    splineColor: dark ? '#e2e8f0' : '#0f172a',
                    tooltipBg: dark ? '#1a1d21' : '#ffffff',
                    tooltipBorder: dark ? '#343a40' : '#cbd5e1',
                    emptyColor: dark ? '#343a40' : '#e2e8f0',
                };
            }

            function fmt(n) {
                if (n === null || n === undefined || isNaN(n)) return '0';
                return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            }

            function esc(str) {
                if (str === null || str === undefined) return '-';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function getParams() {
                return {
                    section: state.section,
                    start_date: $('#startDate').val(),
                    end_date: $('#endDate').val(),
                };
            }

            function setLastUpdated() {
                const now = new Date();
                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                const ss = String(now.getSeconds()).padStart(2, '0');
                $('#lastUpdatedText').text('Update: ' + hh + ':' + mm + ':' + ss + ' WIB');
            }

            function syncSectionUI() {
                $('#sectionSwitcher .section-pill').removeClass('active');
                $('#sectionSwitcher .section-pill[data-section="' + state.section + '"]').addClass('active');

                $('.pulse-card').removeClass('selected-wfg selected-wrm selected-wpm');
                if (state.section !== 'all') {
                    $('.pulse-card[data-card-section="' + state.section + '"]').addClass('selected-' + state.section);
                }

                if (state.section === 'all' || state.section === 'wfg') {
                    $('#wfgBreakdownBox').show();
                } else {
                    $('#wfgBreakdownBox').hide();
                }
            }

            // =========================================================
            // 1. LOAD KPI & SECTION PULSE CARDS
            // =========================================================
            function loadKpi() {
                $.get(API.kpi, getParams(), function(res) {
                    if (!res.status || !res.data) return;
                    const d = res.data;

                    $('#kpiTotalPeriod').text(fmt(d.total_orders_period));
                    $('#kpiTotalMuat').text(fmt(d.total_muat));
                    $('#kpiTotalBongkar').text(fmt(d.total_bongkar));

                    $('#kpiVerified').text(fmt(d.verified_period));
                    $('#kpiVerifiedRate').text('(' + (d.verified_rate || 0) + '%)');
                    $('#kpiVerifiedBar').css('width', (d.verified_rate || 0) + '%');

                    $('#kpiWaitingTotal').text(fmt(d.waiting_total));
                    $('#kpiWaitingTtd').text(fmt(d.waiting_ttd));
                    $('#kpiWaitingVerif').text(fmt(d.waiting_verification));

                    $('#kpiAvgDuration').text(d.avg_duration_text || '-');
                    $('#kpiTodayCount').text(fmt(d.today_count));
                    $('#kpiTodayVerified').text(fmt(d.today_verified));

                    $('#kpiTotalQty').text(fmt(d.total_qty));
                    $('#kpiTotalLines').text(fmt(d.total_items_lines));

                    const secs = d.sections || {};
                    ['wfg', 'wrm', 'wpm'].forEach(function(k) {
                        const s = secs[k];
                        if (!s) return;
                        const Cap = k.charAt(0).toUpperCase() + k.slice(1);
                        $('#pulseLive' + Cap).text(fmt(s.live_active));
                        $('#pulseTtd' + Cap).text(fmt(s.waiting_ttd));
                        $('#pulseVerif' + Cap).text(fmt(s.waiting_verification));
                        $('#pulseToday' + Cap).text(fmt(s.today_total));
                        $('#pulseAvg' + Cap).text(s.avg_duration_text || '-');

                        const gatesEl = $('#pulseGates' + Cap);
                        if (s.occupied_gates && s.occupied_gates.length > 0) {
                            let gh = '';
                            s.occupied_gates.slice(0, 5).forEach(function(g) {
                                const label = String(g).toLowerCase().startsWith('gate') ? g : ('Gate ' + g);
                                gh += '<span class="gate-chip"><i class="mdi mdi-garage-open-variant"></i>' + esc(label) + '</span>';
                            });
                            if (s.occupied_gates.length > 5) {
                                gh += '<span class="gate-chip">+' + (s.occupied_gates.length - 5) + '</span>';
                            }
                            gatesEl.html(gh);
                        } else {
                            gatesEl.html('<span class="bm-text-muted" style="font-size:11px"><i class="mdi mdi-check-circle-outline text-success me-1"></i>Semua gate standby</span>');
                        }
                    });

                    if (secs.wfg) {
                        $('#pulseSplitWfg').text('Muat: ' + fmt(secs.wfg.muat_count) + ' • Bongkar: ' + fmt(secs.wfg.bongkar_count));
                    }
                    if (secs.wrm) {
                        $('#pulsePeriodWrm').text('Periode: ' + fmt(secs.wrm.period_total) + ' truk');
                    }
                    if (secs.wpm) {
                        $('#pulsePeriodWpm').text('Periode: ' + fmt(secs.wpm.period_total) + ' truk');
                    }

                    const cWfg = secs.wfg ? secs.wfg.period_total : 0;
                    const cWrm = secs.wrm ? secs.wrm.period_total : 0;
                    const cWpm = secs.wpm ? secs.wpm.period_total : 0;
                    const cSum = cWfg + cWrm + cWpm;
                    $('#compTotalLabel').text(fmt(cSum) + ' truk');
                    $('#compWfg').text(fmt(cWfg));
                    $('#compWrm').text(fmt(cWrm));
                    $('#compWpm').text(fmt(cWpm));
                    if (cSum > 0) {
                        $('#barWfg').css('width', ((cWfg / cSum) * 100).toFixed(1) + '%');
                        $('#barWrm').css('width', ((cWrm / cSum) * 100).toFixed(1) + '%');
                        $('#barWpm').css('width', ((cWpm / cSum) * 100).toFixed(1) + '%');
                    } else {
                        $('#barWfg, #barWrm, #barWpm').css('width', '0%');
                    }

                    const we = d.wfg_extra || {};
                    $('#wfgTruckFinish').text(fmt(we.truck_finish) + ' Truk');
                    $('#wfgSlipsheet').text(fmt(we.truck_slipsheet));
                    $('#wfgCurah').text(fmt(we.truck_curah));
                    $('#wfgTotalOutbound').text(fmt(we.total_outbound) + ' Line');
                    $('#wfgBas').text(fmt(we.outbound_bas));
                    $('#wfgSmu').text(fmt(we.outbound_smu));
                    $('#wfgQtyFull').text(fmt(we.total_qty_full));
                    $('#wfgQtyReceh').text(fmt(we.total_qty_receh));
                    $('#wfgQtyBox').text(fmt(we.total_qty_box));
                });
            }

            // =========================================================
            // 2. LOAD LIVE MONITOR CARDS
            // =========================================================
            function loadLiveMonitor() {
                $.get(API.live, { section: state.section }, function(res) {
                    if (!res.status) return;
                    const counts = res.counts || {};
                    $('#cntStageAll').text(fmt(counts.all_active || 0));
                    $('#cntStageMuat').text(fmt(counts.muat || 0));
                    $('#cntStageBongkar').text(fmt(counts.bongkar || 0));
                    $('#liveTotalBadge').text(fmt(counts.all_active || 0) + ' Live');

                    state.liveCache = res.data || [];
                    renderLiveCards();
                });
            }

            function renderLiveCards() {
                let items = state.liveCache.slice();

                // Guard frontend juga: hanya draft yang sudah mulai muat/bongkar
                items = items.filter(i => i.status === 'draft' && i.has_jam_muat);

                if (state.liveStage === 'muat') {
                    items = items.filter(i => i.tipe === 'muat');
                } else if (state.liveStage === 'bongkar') {
                    items = items.filter(i => i.tipe === 'bongkar');
                }

                const q = state.liveSearch.trim().toLowerCase();
                if (q) {
                    items = items.filter(function(o) {
                        const hay = [
                            o.section, o.tipe, o.dokumen, o.no_ecp, o.no_spkb,
                            o.no_mobil, o.gate, o.partner, o.checker, o.forklift_driver, o.driver_name
                        ].join(' ').toLowerCase();
                        return hay.includes(q);
                    });
                }

                if (!items.length) {
                    $('#liveMonitorContainer').html(`
                        <div class="empty-live-state">
                            <i class="mdi mdi-truck-check bm-text-muted" style="font-size:38px; opacity:.55"></i>
                            <div class="fw-semibold bm-text-strong mt-2">Tidak ada aktivitas bongkar muat yang sedang berlangsung saat ini</div>
                            <p class="bm-text-muted small mb-0">Semua dock sedang standby atau belum ada draft yang memulai jam muat/bongkar.</p>
                        </div>
                    `);
                    updateLiveNavButtons();
                    return;
                }

                let html = '<div class="live-grid">';
                items.forEach(function(o) {
                    const gateLabel = (o.gate && o.gate !== '-')
                        ? (String(o.gate).toLowerCase().startsWith('gate') ? o.gate : 'Gate ' + o.gate)
                        : 'Gate -';

                    const tipeIcon = o.tipe === 'muat' ? 'mdi-truck-fast-outline' : 'mdi-truck-delivery-outline';
                    const tipeText = o.tipe === 'muat' ? 'MUAT' : 'BONGKAR';

                    const step = o.stage_step || 1;
                    const s1 = step > 1 ? 'done' : 'current';
                    const s2 = step > 2 ? 'done' : (step === 2 ? 'current' : '');
                    const s3 = step > 3 ? 'done' : (step === 3 ? 'current' : '');
                    const s4 = step > 4 ? 'done' : (step === 4 ? 'current-warn' : '');

                    let timerHtml = '';
                    if (o.status === 'draft' && o.has_jam_muat && o.start_time) {
                        timerHtml = `
                            <div class="timer-strip timer-running live-timer-box" data-start="${esc(o.start_time)}" data-limit="120">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="live-dot"></span>
                                    <div>
                                        <div class="fw-semibold bm-text-strong" style="font-size:11px">Sedang Berlangsung</div>
                                        <div class="bm-text-muted" style="font-size:10.5px">${esc(o.tanggal)} &bull; Mulai ${esc(o.jam_muat)} WIB</div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="timer-clock live-timer-text">--:--</div>
                                    <div class="bm-text-muted" style="font-size:9.5px">Durasi Live</div>
                                </div>
                            </div>
                        `;
                    } else if (o.status === 'draft') {
                        timerHtml = `
                            <div class="timer-strip">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="mdi mdi-file-document-edit-outline bm-text-muted fs-16"></i>
                                    <div>
                                        <div class="fw-semibold bm-text-strong" style="font-size:11px">Draft Persiapan</div>
                                        <div class="bm-text-muted" style="font-size:10.5px">Jam mulai belum dicatat</div>
                                    </div>
                                </div>
                                <span class="badge bg-secondary-subtle text-secondary" style="font-size:10px">${esc(o.updated_at)}</span>
                            </div>
                        `;
                    } else {
                        const jamRange = (o.jam_muat || '-') + ' – ' + (o.jam_selesai || '-');
                        timerHtml = `
                            <div class="timer-strip">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="mdi mdi-clock-check-outline text-primary fs-16"></i>
                                    <div>
                                        <div class="fw-semibold bm-text-strong" style="font-size:11px">Jam: ${esc(jamRange)}</div>
                                        <div class="bm-text-muted" style="font-size:10.5px">${esc(o.tanggal)} &bull; Update ${esc(o.updated_at)}</div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="timer-clock" style="font-size:12px">${esc(o.duration_text)}</div>
                                    <div class="bm-text-muted" style="font-size:9.5px">Total Durasi</div>
                                </div>
                            </div>
                        `;
                    }

                    let qcPill = '';
                    if (o.section !== 'WFG') {
                        qcPill = o.qc_approved
                            ? '<span class="badge bg-success-subtle text-success" style="font-size:10px"><i class="mdi mdi-shield-check me-1"></i>QC OK</span>'
                            : '<span class="badge bg-info-subtle text-info" style="font-size:10px"><i class="mdi mdi-shield-outline me-1"></i>QC Belum</span>';
                    }

                    let itemsPreviewHtml = '';
                    if (o.items && o.items.length > 0) {
                        o.items.slice(0, 3).forEach(function(it) {
                            itemsPreviewHtml += `
                                <div class="dock-item-row">
                                    <span class="text-truncate bm-text-strong" style="max-width:72%" title="${esc(it.mid)} - ${esc(it.name)}">
                                        <strong class="bm-text-muted">${esc(it.mid)}</strong> ${esc(it.name)}
                                    </span>
                                    <span class="fw-bold bm-text-strong flex-shrink-0">${fmt(it.qty)} <span class="bm-text-muted fw-normal">${esc(it.uom)}</span></span>
                                </div>
                            `;
                        });
                        if (o.total_items > 3) {
                            itemsPreviewHtml += `<div class="bm-text-muted text-end mt-1" style="font-size:10px">+${o.total_items - 3} item lainnya</div>`;
                        }
                    } else {
                        itemsPreviewHtml = '<div class="bm-text-muted fst-italic" style="font-size:11px">Belum ada item yang diinput</div>';
                    }

                    const ctaLabel = o.status === 'draft'
                        ? '<i class="mdi mdi-pencil-outline me-1"></i>Lanjutkan Form'
                        : '<i class="mdi mdi-eye-outline me-1"></i>Detail &amp; Approval';
                    const ctaClass = o.status === 'finished' ? 'btn-warning text-dark' : (o.status === 'draft' ? 'btn-success' : 'btn-primary');

                    html += `
                        <div class="dock-card">
                            <div class="dock-card-accent sec-${esc(o.section)}"></div>
                            <div class="p-3 d-flex flex-column gap-2 flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="sec-badge sec-${esc(o.section)}">${esc(o.section)}</span>
                                        <span class="tipe-badge tipe-${esc(o.tipe)}"><i class="mdi ${tipeIcon}"></i>${tipeText}</span>
                                        ${qcPill}
                                    </div>
                                    <span class="gate-pill-strong"><i class="mdi mdi-garage-open-variant"></i>${esc(gateLabel)}</span>
                                </div>

                                <div class="d-flex justify-content-between align-items-center gap-2 mt-1">
                                    <span class="nopol-plate">
                                        <i class="mdi mdi-truck text-primary"></i>
                                        ${esc(o.no_mobil)}
                                    </span>
                                    <span class="st-badge st-${esc(o.status)}">${STATUS_LABEL[o.status] || esc(o.status)}</span>
                                </div>

                                <div style="font-size:12px">
                                    <div class="fw-semibold bm-text-strong text-truncate" title="${esc(o.partner)}">
                                        <i class="bx bx-buildings bm-text-muted me-1"></i>${esc(o.partner)}
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 bm-text-muted mt-1" style="font-size:11px">
                                        <span>${esc(o.doc_label)}: <strong class="bm-text-strong">${esc(o.dokumen)}</strong></span>
                                        ${o.no_ecp && o.no_ecp !== '-' ? '<span>ECP: <strong class="text-primary">' + esc(o.no_ecp) + '</strong></span>' : ''}
                                    </div>
                                </div>

                                ${timerHtml}

                                <div class="mini-stepper mt-1">
                                    <div class="step-seg ${s1}"><div class="step-bar"></div><span class="step-lbl">Proses</span></div>
                                    <div class="step-seg ${s2}"><div class="step-bar"></div><span class="step-lbl">TTD Pengawas</span></div>
                                    <div class="step-seg ${s3}"><div class="step-bar"></div><span class="step-lbl">TTD Sopir</span></div>
                                    <div class="step-seg ${s4}"><div class="step-bar"></div><span class="step-lbl">Verifikasi</span></div>
                                </div>

                                <div class="d-flex justify-content-between gap-2 bm-text-muted pt-1 border-top" style="font-size:11px">
                                    <span class="text-truncate"><i class="bx bx-user-check me-1"></i>Checker: <strong class="bm-text-strong">${esc(o.checker)}</strong></span>
                                    <span class="text-truncate"><i class="mdi mdi-forklift me-1"></i>FL: <strong class="bm-text-strong">${esc(o.forklift_driver)}</strong></span>
                                </div>

                                <div class="dock-items-box mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom">
                                        <span class="fw-bold text-uppercase bm-text-muted" style="font-size:10px">Ringkasan Muatan (${fmt(o.total_items)} Line)</span>
                                        <span class="bm-qty-pill">Total: ${fmt(o.total_qty)} ${esc(o.uom)}</span>
                                    </div>
                                    ${itemsPreviewHtml}
                                </div>
                            </div>

                            <div class="px-3 py-2 dock-card-footer d-flex justify-content-between align-items-center gap-2">
                                <span class="bm-text-muted" style="font-size:11px">
                                    <i class="bx bx-id-card me-1"></i>Sopir: <strong class="bm-text-strong">${esc(o.driver_name)}</strong>
                                </span>
                                <a href="${esc(o.url)}" class="btn btn-xs ${ctaClass} py-1 px-2 fw-semibold" style="font-size:11px">
                                    ${ctaLabel}
                                </a>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';

                $('#liveMonitorContainer').html('<div class="live-carousel-wrap">' + html + '</div>');
                tickLiveTimers();
                initLiveHorizontalScroll();
            }

            function updateLiveNavButtons() {
                const track = document.querySelector('#liveMonitorContainer .live-grid');
                const navWrap = document.getElementById('liveNavControls');
                const btnPrev = document.getElementById('btnLivePrev');
                const btnNext = document.getElementById('btnLiveNext');
                if (!track || !navWrap || !btnPrev || !btnNext) {
                    if (navWrap) navWrap.style.setProperty('display', 'none', 'important');
                    return;
                }

                const canScroll = track.scrollWidth > track.clientWidth + 4;
                if (!canScroll) {
                    navWrap.style.setProperty('display', 'none', 'important');
                    return;
                }

                navWrap.style.removeProperty('display');
                navWrap.style.display = 'inline-flex';
                btnPrev.disabled = track.scrollLeft <= 2;
                btnNext.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
            }

            function initLiveHorizontalScroll() {
                const track = document.querySelector('#liveMonitorContainer .live-grid');
                updateLiveNavButtons();
                if (!track) return;

                track.addEventListener('scroll', updateLiveNavButtons, { passive: true });

                // Smooth drag-to-scroll on desktop
                let isDown = false;
                let startX = 0;
                let scrollStart = 0;
                let moved = false;

                track.addEventListener('mousedown', function(e) {
                    if (e.target.closest('a, button, input')) return;
                    isDown = true;
                    moved = false;
                    startX = e.pageX - track.offsetLeft;
                    scrollStart = track.scrollLeft;
                    track.classList.add('is-dragging');
                });

                const stopDrag = function() {
                    if (!isDown) return;
                    isDown = false;
                    track.classList.remove('is-dragging');
                };

                track.addEventListener('mouseleave', stopDrag);
                track.addEventListener('mouseup', stopDrag);

                track.addEventListener('mousemove', function(e) {
                    if (!isDown) return;
                    e.preventDefault();
                    const x = e.pageX - track.offsetLeft;
                    const walk = (x - startX) * 1.25;
                    if (Math.abs(walk) > 4) moved = true;
                    track.scrollLeft = scrollStart - walk;
                });

                // Prevent accidental link click right after dragging
                track.addEventListener('click', function(e) {
                    if (moved) {
                        e.preventDefault();
                        moved = false;
                    }
                }, true);

                // Shift + Mouse wheel horizontal scroll
                track.addEventListener('wheel', function(e) {
                    if (e.shiftKey && Math.abs(e.deltaY) > 0) {
                        e.preventDefault();
                        track.scrollBy({ left: e.deltaY, behavior: 'smooth' });
                    }
                }, { passive: false });
            }

            function tickLiveTimers() {
                $('.live-timer-box').each(function() {
                    const $box = $(this);
                    const startStr = $box.data('start');
                    const limitMin = parseInt($box.data('limit'), 10) || 120;
                    if (!startStr) return;

                    let diffSec = 0;
                    if (typeof moment !== 'undefined') {
                        const st = moment(startStr, 'YYYY-MM-DD HH:mm:ss');
                        diffSec = moment().diff(st, 'seconds');
                    } else {
                        const st = new Date(String(startStr).replace(' ', 'T'));
                        diffSec = Math.floor((Date.now() - st.getTime()) / 1000);
                    }

                    if (isNaN(diffSec) || diffSec < 0) diffSec = 0;

                    const h = Math.floor(diffSec / 3600);
                    const m = Math.floor((diffSec % 3600) / 60);
                    const s = diffSec % 60;
                    const text = (h > 0 ? h + 'j ' : '') + String(m).padStart(2, '0') + 'm ' + String(s).padStart(2, '0') + 'd';

                    $box.find('.live-timer-text').text(text);

                    const totalMin = Math.floor(diffSec / 60);
                    $box.removeClass('timer-running timer-warning timer-danger');
                    if (totalMin >= limitMin) {
                        $box.addClass('timer-danger');
                    } else if (totalMin >= Math.floor(limitMin / 2)) {
                        $box.addClass('timer-warning');
                    } else {
                        $box.addClass('timer-running');
                    }
                });
            }

            // =========================================================
            // 3. LOAD UNIFIED MONITORING TABLE
            // =========================================================
            function loadTable() {
                const params = Object.assign(getParams(), {
                    status: state.tableStatus,
                    tipe: state.tableTipe,
                    search: state.tableSearch,
                });

                $('#monitoringTableBody').html(
                    '<tr><td colspan="10" class="text-center py-4 bm-text-muted"><i class="bx bx-loader-alt bx-spin me-1"></i>Memuat data...</td></tr>'
                );

                $.get(API.table, params, function(res) {
                    if (!res.status || !res.data || !res.data.length) {
                        $('#monitoringTableBody').html(
                            '<tr><td colspan="10" class="text-center py-4 bm-text-muted">Tidak ada data bongkar muat sesuai filter.</td></tr>'
                        );
                        return;
                    }

                    let html = '';
                    res.data.forEach(function(o) {
                        const gateLabel = (o.gate && o.gate !== '-')
                            ? (String(o.gate).toLowerCase().startsWith('gate') ? o.gate : 'Gate ' + o.gate)
                            : '-';
                        const jamInfo = o.jam_muat
                            ? (o.jam_muat + (o.jam_selesai ? ' – ' + o.jam_selesai : ' (aktif)'))
                            : '-';

                        html += `
                            <tr>
                                <td class="ps-3 text-nowrap">
                                    <div class="fw-semibold bm-text-strong">${esc(o.tanggal)}</div>
                                    <div class="bm-text-muted" style="font-size:10.5px">${esc(o.updated_at)}</div>
                                </td>
                                <td class="text-nowrap">
                                    <span class="sec-badge sec-${esc(o.section)}">${esc(o.section)}</span>
                                    <span class="tipe-badge tipe-${esc(o.tipe)} ms-1">${o.tipe === 'muat' ? 'MUAT' : 'BONGKAR'}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold bm-text-strong">${esc(o.dokumen)}</div>
                                    <div class="bm-text-muted" style="font-size:11px">
                                        ECP: <strong class="text-primary">${esc(o.no_ecp)}</strong>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-bold bm-text-strong font-monospace">${esc(o.no_mobil)}</div>
                                    <span class="gate-chip">${esc(gateLabel)}</span>
                                </td>
                                <td>
                                    <div class="fw-medium bm-text-strong text-truncate" style="max-width:200px" title="${esc(o.partner)}">${esc(o.partner)}</div>
                                    <div class="bm-text-muted" style="font-size:10.5px">Sopir: ${esc(o.driver_name)}</div>
                                </td>
                                <td>
                                    <div style="font-size:11.5px">Checker: <strong class="bm-text-strong">${esc(o.checker)}</strong></div>
                                    <div class="bm-text-muted" style="font-size:11px">FL: ${esc(o.forklift_driver)}</div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="fw-bold bm-text-strong">${fmt(o.total_qty)} <span class="bm-text-muted fw-normal" style="font-size:10.5px">${esc(o.uom)}</span></div>
                                    <div class="bm-text-muted" style="font-size:10.5px">${fmt(o.total_items)} line</div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="fw-semibold bm-text-strong" style="font-size:11.5px">${esc(o.duration_text)}</div>
                                    <div class="bm-text-muted" style="font-size:10.5px">${esc(jamInfo)}</div>
                                </td>
                                <td class="text-center">
                                    <span class="st-badge st-${esc(o.status)}">${STATUS_LABEL[o.status] || esc(o.status)}</span>
                                </td>
                                <td class="text-center pe-3 text-nowrap">
                                    <a href="${esc(o.url)}" class="btn btn-xs btn-outline-primary py-1 px-2" style="font-size:11px" title="${o.status === 'draft' ? 'Buka Form Draft' : 'Lihat Detail & Approval'}">
                                        <i class="bx ${o.status === 'draft' ? 'bx-edit-alt' : 'bx-show-alt'}"></i>
                                        ${o.status === 'draft' ? 'Form' : 'Detail'}
                                    </a>
                                </td>
                            </tr>
                        `;
                    });

                    $('#monitoringTableBody').html(html);
                });
            }

            // =========================================================
            // 4. CHARTS (HIGHCHARTS WITH VELZON DARK/LIGHT SYNC)
            // =========================================================
            function renderTrendChart(d) {
                if (!d) return;
                const t = chartTheme();
                if (trendChart) trendChart.destroy();

                const themedSeries = (d.series || []).map(function(s) {
                    const copy = Object.assign({}, s);
                    if (copy.type === 'spline') {
                        copy.color = t.splineColor;
                    }
                    return copy;
                });

                trendChart = Highcharts.chart('chartTrend', {
                    chart: { backgroundColor: 'transparent', marginTop: 32 },
                    title: { text: null },
                    credits: { enabled: false },
                    xAxis: {
                        categories: d.categories,
                        crosshair: true,
                        lineColor: t.line,
                        tickColor: t.line,
                        labels: { style: { fontSize: '11px', color: t.muted } }
                    },
                    yAxis: {
                        min: 0,
                        allowDecimals: false,
                        title: { text: 'Jumlah Truk', style: { fontSize: '11px', color: t.muted } },
                        labels: { style: { fontSize: '11px', color: t.muted } },
                        gridLineColor: t.grid
                    },
                    tooltip: {
                        shared: true,
                        backgroundColor: t.tooltipBg,
                        borderColor: t.tooltipBorder,
                        style: { color: t.text }
                    },
                    legend: {
                        verticalAlign: 'top',
                        itemStyle: { fontWeight: '600', fontSize: '11px', color: t.text },
                        itemHoverStyle: { color: '#6366f1' }
                    },
                    plotOptions: {
                        column: {
                            stacking: 'normal',
                            borderRadius: 3,
                            borderWidth: 0
                        },
                        spline: {
                            lineWidth: 2,
                            marker: { radius: 3 }
                        }
                    },
                    series: themedSeries
                });
            }

            function renderStatusChart(data) {
                const t = chartTheme();
                if (statusChart) statusChart.destroy();

                statusChart = Highcharts.chart('chartStatus', {
                    chart: { type: 'pie', backgroundColor: 'transparent' },
                    title: { text: null },
                    credits: { enabled: false },
                    tooltip: {
                        pointFormat: '<b>{point.y}</b> truk ({point.percentage:.1f}%)',
                        backgroundColor: t.tooltipBg,
                        borderColor: t.tooltipBorder,
                        style: { color: t.text }
                    },
                    plotOptions: {
                        pie: {
                            innerSize: '60%',
                            borderWidth: 2,
                            borderColor: t.pieBorder,
                            showInLegend: true,
                            dataLabels: {
                                enabled: true,
                                distance: 12,
                                format: '<b>{point.y}</b>',
                                style: { fontSize: '11px', fontWeight: '700', color: t.text, textOutline: 'none' }
                            }
                        }
                    },
                    legend: {
                        itemStyle: { fontSize: '11px', fontWeight: '500', color: t.text },
                        itemHoverStyle: { color: '#6366f1' }
                    },
                    series: [{
                        name: 'Dokumen',
                        colorByPoint: true,
                        data: (data && data.length) ? data : [{ name: 'Belum ada data', y: 1, color: t.emptyColor }]
                    }]
                });
            }

            function renderDestChart(d) {
                if (!d) return;
                const t = chartTheme();
                if (destChart) destChart.destroy();

                destChart = Highcharts.chart('chartDestination', {
                    chart: { type: 'bar', backgroundColor: 'transparent' },
                    title: { text: null },
                    credits: { enabled: false },
                    xAxis: {
                        categories: d.categories.length ? d.categories : ['Belum ada data'],
                        gridLineWidth: 0,
                        lineColor: t.line,
                        labels: { style: { fontSize: '11px', color: t.text } }
                    },
                    yAxis: {
                        min: 0,
                        allowDecimals: false,
                        title: { text: null },
                        labels: { style: { fontSize: '11px', color: t.muted } },
                        gridLineColor: t.grid
                    },
                    tooltip: {
                        valueSuffix: ' truk',
                        backgroundColor: t.tooltipBg,
                        borderColor: t.tooltipBorder,
                        style: { color: t.text }
                    },
                    legend: { enabled: false },
                    plotOptions: {
                        bar: {
                            borderRadius: 4,
                            borderWidth: 0,
                            dataLabels: {
                                enabled: true,
                                style: { fontSize: '11px', fontWeight: '700', color: t.text, textOutline: 'none' }
                            }
                        }
                    },
                    series: d.categories.length ? d.series : [{ name: 'Aktivitas', data: [0], color: t.emptyColor }]
                });
            }

            function loadTrendChart() {
                $.get(API.trend, getParams(), function(res) {
                    if (!res.status || !res.data) return;
                    state.chartDataCache.trend = res.data;
                    renderTrendChart(res.data);
                });
            }

            function loadStatusChart() {
                $.get(API.status, getParams(), function(res) {
                    if (!res.status) return;
                    state.chartDataCache.status = res.data || [];
                    renderStatusChart(state.chartDataCache.status);
                });
            }

            function loadDestChart() {
                $.get(API.destination, getParams(), function(res) {
                    if (!res.status || !res.data) return;
                    state.chartDataCache.dest = res.data;
                    renderDestChart(res.data);
                });
            }

            function rethemeCharts() {
                if (state.chartDataCache.trend) renderTrendChart(state.chartDataCache.trend);
                if (state.chartDataCache.status) renderStatusChart(state.chartDataCache.status);
                if (state.chartDataCache.dest) renderDestChart(state.chartDataCache.dest);
            }

            // =========================================================
            // ORCHESTRATION & AUTO-REFRESH
            // =========================================================
            function loadAll(spin) {
                if (spin) {
                    $('#refreshIcon').addClass('bx-spin');
                    setTimeout(() => $('#refreshIcon').removeClass('bx-spin'), 700);
                }
                loadKpi();
                loadLiveMonitor();
                loadTable();
                loadTrendChart();
                loadStatusChart();
                loadDestChart();
                setLastUpdated();
            }

            function startAutoRefresh() {
                stopAutoRefresh();
                state.autoTimer = setInterval(function() {
                    if (state.autoRefresh) {
                        loadKpi();
                        loadLiveMonitor();
                        loadTable();
                        setLastUpdated();
                    }
                }, 30000);
            }

            function stopAutoRefresh() {
                if (state.autoTimer) {
                    clearInterval(state.autoTimer);
                    state.autoTimer = null;
                }
            }

            // =========================================================
            // EVENT BINDINGS & VELZON THEME OBSERVER
            // =========================================================
            $(document).ready(function() {
                syncSectionUI();
                loadAll(false);
                startAutoRefresh();

                setInterval(tickLiveTimers, 1000);

                // Observe Velzon light/dark theme toggle on <html>
                const themeObserver = new MutationObserver(function(mutations) {
                    for (const m of mutations) {
                        if (m.attributeName === 'data-layout-mode' || m.attributeName === 'data-bs-theme') {
                            rethemeCharts();
                            break;
                        }
                    }
                });
                themeObserver.observe(document.documentElement, {
                    attributes: true,
                    attributeFilter: ['data-layout-mode', 'data-bs-theme']
                });

                $('#sectionSwitcher').on('click', '.section-pill', function() {
                    state.section = $(this).data('section');
                    syncSectionUI();
                    loadAll(true);
                });

                $('.pulse-card').on('click', function() {
                    const sec = $(this).data('card-section');
                    state.section = (state.section === sec) ? 'all' : sec;
                    syncSectionUI();
                    loadAll(true);
                });

                $('#liveStageFilter').on('click', '.stage-chip', function() {
                    $('#liveStageFilter .stage-chip').removeClass('active');
                    $(this).addClass('active');
                    state.liveStage = $(this).data('stage');
                    renderLiveCards();
                });

                $('#btnLivePrev').on('click', function() {
                    const track = document.querySelector('#liveMonitorContainer .live-grid');
                    if (track) track.scrollBy({ left: -360, behavior: 'smooth' });
                });

                $('#btnLiveNext').on('click', function() {
                    const track = document.querySelector('#liveMonitorContainer .live-grid');
                    if (track) track.scrollBy({ left: 360, behavior: 'smooth' });
                });

                $(window).on('resize', updateLiveNavButtons);

                $('#liveSearchInput').on('input', function() {
                    state.liveSearch = $(this).val();
                    renderLiveCards();
                });

                $('.preset-btn').on('click', function() {
                    $('.preset-btn').removeClass('active');
                    $(this).addClass('active');
                    const days = $(this).data('days');
                    if (days === 'all') {
                        $('#startDate').val('');
                        $('#endDate').val('');
                    } else {
                        const end = new Date();
                        const start = new Date();
                        start.setDate(end.getDate() - parseInt(days, 10));
                        const toIso = (dt) => dt.toISOString().slice(0, 10);
                        $('#startDate').val(toIso(start));
                        $('#endDate').val(toIso(end));
                    }
                    loadAll(true);
                });

                $('#btnApplyFilter').on('click', function() {
                    $('.preset-btn').removeClass('active');
                    loadAll(true);
                });

                $('#btnRefresh').on('click', function() {
                    loadAll(true);
                });

                $('#btnToggleAuto').on('click', function() {
                    state.autoRefresh = !state.autoRefresh;
                    if (state.autoRefresh) {
                        $(this).removeClass('btn-outline-secondary').addClass('btn-outline-success');
                        $('#autoLabel').text('Auto 30s');
                        $('#liveBadge').removeClass('paused');
                        $('#liveBadgeText').text('LIVE');
                    } else {
                        $(this).removeClass('btn-outline-success').addClass('btn-outline-secondary');
                        $('#autoLabel').text('Auto Off');
                        $('#liveBadge').addClass('paused');
                        $('#liveBadgeText').text('PAUSED');
                    }
                });

                $('#tableStatusTabs').on('click', '.nav-link', function(e) {
                    e.preventDefault();
                    $('#tableStatusTabs .nav-link').removeClass('active');
                    $(this).addClass('active');
                    state.tableStatus = $(this).data('status');
                    loadTable();
                });

                $('#tableTipeFilter').on('change', function() {
                    state.tableTipe = $(this).val();
                    loadTable();
                });

                let tableSearchDebounce = null;
                $('#tableSearchInput').on('input', function() {
                    clearTimeout(tableSearchDebounce);
                    state.tableSearch = $(this).val();
                    tableSearchDebounce = setTimeout(loadTable, 300);
                });
            });
        })();
    </script>
@endsection
