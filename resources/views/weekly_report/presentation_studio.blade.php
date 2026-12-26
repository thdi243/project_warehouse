<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Studio Presentasi Weekly Warehouse | PT Bumi Alam Segar</title>
        <link rel="shortcut icon" href="{{ asset('assets/images/logo/logo-no-teks.png') }}">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font@7.4.47/css/materialdesignicons.min.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
            rel="stylesheet">

        <style>
            :root {
                --bas-crimson: #8B0D0D;
                --bas-crimson-hover: #700A0A;
                --bas-crimson-bright: #C81E1E;
                --bas-red: #990000;
                --bas-red-bright: #b80000;
                --bas-cream: #f4f3eb;
                --bas-crimson-soft: #FEF2F2;
                --bas-crimson-border: #FECACA;
                --bas-ink: #0F172A;
                --bas-slate: #334155;
                --bas-muted: #64748B;
                --bas-border: #E2E8F0;
                --bas-surface: #F8FAFC;
                --bas-white: #FFFFFF;
                --bas-green: #15803D;
                --bas-green-soft: #ECFDF5;
                --bas-green-border: #A7F3D0;
                --bas-amber: #B45309;
                --bas-amber-soft: #FFFBEB;

                --studio-bg: #E2E8F0;
                --studio-top: #0F172A;
                --studio-rail: #FFFFFF;
                --studio-rail-w: 320px;
                --radius-sm: 6px;
                --radius-md: 10px;
                --radius-lg: 14px;
            }

            *,
            *::before,
            *::after {
                box-sizing: border-box;
            }

            html,
            body {
                margin: 0;
                padding: 0;
                height: 100%;
                font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                background: var(--studio-bg);
                color: var(--bas-ink);
                -webkit-font-smoothing: antialiased;
            }

            button,
            a,
            select,
            input[type="date"] {
                font-family: inherit;
            }

            button:not(:disabled),
            a[href],
            select,
            summary {
                cursor: pointer;
            }

            button:disabled {
                cursor: not-allowed;
                opacity: 0.6;
            }

            :focus-visible {
                outline: 2px solid var(--bas-crimson-bright);
                outline-offset: 2px;
            }

            @media (prefers-reduced-motion: reduce) {

                *,
                *::before,
                *::after {
                    animation-duration: 0.01ms !important;
                    transition-duration: 0.01ms !important;
                }
            }

            /* ================= TOP BAR ================= */
            .studio-header {
                position: sticky;
                top: 0;
                z-index: 40;
                background: var(--studio-top);
                color: #F8FAFC;
                border-bottom: 3px solid var(--bas-crimson);
                padding: 8px 14px;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }

            .studio-brand {
                display: flex;
                align-items: center;
                gap: 10px;
                min-width: 0;
            }

            .studio-back {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 34px;
                height: 34px;
                border-radius: var(--radius-sm);
                background: rgba(255, 255, 255, 0.08);
                color: #F8FAFC;
                text-decoration: none;
                transition: background 0.15s ease;
                flex-shrink: 0;
            }

            .studio-back:hover {
                background: rgba(255, 255, 255, 0.16);
            }

            .studio-logo {
                width: auto;
                height: 28px;
                object-fit: contain;
                background: #FFFFFF;
                border-radius: 5px;
                padding: 3px 6px;
                flex-shrink: 0;
            }

            .studio-title-wrap h1 {
                margin: 0;
                font-size: 14px;
                font-weight: 700;
                letter-spacing: -0.01em;
                color: #FFFFFF;
                line-height: 1.2;
            }

            .studio-title-wrap p {
                margin: 0;
                font-size: 10.5px;
                color: #94A3B8;
            }

            .studio-controls {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
            }

            .period-group {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                background: #1E293B;
                border: 1px solid #334155;
                border-radius: var(--radius-sm);
                padding: 3px 7px;
            }

            .period-group label {
                font-size: 11px;
                font-weight: 600;
                color: #CBD5E1;
            }

            .period-group input[type="date"],
            .period-group select {
                background: #0F172A;
                color: #F8FAFC;
                border: 1px solid #334155;
                border-radius: 4px;
                padding: 3px 6px;
                font-size: 11.5px;
            }

            .btn-studio {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                height: 34px;
                padding: 0 10px;
                border-radius: var(--radius-sm);
                border: 1px solid #334155;
                background: #1E293B;
                color: #F8FAFC;
                font-size: 12px;
                font-weight: 600;
                text-decoration: none;
                white-space: nowrap;
                transition: background 0.15s ease, border-color 0.15s ease;
            }

            .btn-studio:hover {
                background: #334155;
                border-color: #475569;
            }

            .btn-studio-primary {
                background: var(--bas-crimson);
                border-color: var(--bas-crimson);
                color: #FFFFFF;
            }

            .btn-studio-primary:hover {
                background: var(--bas-crimson-hover);
                border-color: var(--bas-crimson-hover);
            }

            .btn-studio-light {
                background: #FFFFFF;
                border-color: #CBD5E1;
                color: var(--bas-ink);
            }

            .btn-studio-light:hover {
                background: #F1F5F9;
            }

            .mobile-rail-toggle {
                display: none;
            }

            /* ================= WORKSPACE ================= */
            .studio-workspace {
                display: grid;
                grid-template-columns: var(--studio-rail-w) minmax(0, 1fr);
                height: calc(100vh - 57px);
                min-height: 600px;
            }

            /* ================= LEFT RAIL ================= */
            .studio-rail {
                background: var(--studio-rail);
                border-right: 1px solid var(--bas-border);
                display: flex;
                flex-direction: column;
                min-height: 0;
            }

            .rail-tabs {
                display: grid;
                grid-template-columns: 1fr 1fr;
                border-bottom: 1px solid var(--bas-border);
                background: var(--bas-surface);
            }

            .rail-tab {
                border: none;
                background: transparent;
                padding: 12px 10px;
                font-size: 12.5px;
                font-weight: 700;
                color: var(--bas-muted);
                border-bottom: 2px solid transparent;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
            }

            .rail-tab.active {
                color: var(--bas-crimson);
                background: var(--bas-white);
                border-bottom-color: var(--bas-crimson);
            }

            .rail-pane {
                display: none;
                flex-direction: column;
                flex: 1;
                min-height: 0;
                overflow: hidden;
            }

            .rail-pane.active {
                display: flex;
            }

            .rail-search-wrap {
                padding: 10px 12px;
                border-bottom: 1px solid var(--bas-border);
            }

            .rail-search {
                width: 100%;
                height: 36px;
                padding: 0 10px 0 32px;
                border: 1px solid var(--bas-border);
                border-radius: var(--radius-sm);
                font-size: 12.5px;
                color: var(--bas-ink);
                background: var(--bas-surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2364748B' viewBox='0 0 24 24'%3E%3Cpath d='M9.5,3A6.5,6.5 0 0,1 16,9.5C16,11.11 15.41,12.59 14.44,13.73L14.71,14H15.5L20.5,19L19,20.5L14,15.5V14.71L13.73,14.44C12.59,15.41 11.11,16 9.5,16A6.5,6.5 0 0,1 3,9.5A6.5,6.5 0 0,1 9.5,3M9.5,5C7,5 5,7 5,9.5C5,12 7,14 9.5,14C12,14 14,12 14,9.5C14,7 12,5 9.5,5Z'/%3E%3C/svg%3E") no-repeat 9px center;
            }

            .rail-scroll {
                flex: 1;
                overflow-y: auto;
                padding: 10px 12px 18px;
            }

            .widget-group {
                margin-bottom: 14px;
            }

            .widget-group-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 6px;
                padding: 0 2px;
            }

            .widget-group-title {
                font-size: 11px;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: var(--bas-crimson);
            }

            .widget-group-link {
                font-size: 11px;
                color: var(--bas-muted);
                text-decoration: none;
            }

            .widget-group-link:hover {
                color: var(--bas-crimson);
                text-decoration: underline;
            }

            .palette-item {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 8px 10px;
                margin-bottom: 6px;
                background: var(--bas-surface);
                border: 1px solid var(--bas-border);
                border-radius: var(--radius-sm);
                cursor: grab;
                transition: border-color 0.15s ease, background 0.15s ease;
            }

            .palette-item:hover {
                border-color: var(--bas-crimson);
                background: var(--bas-white);
            }

            .palette-item:active {
                cursor: grabbing;
            }

            .palette-icon {
                width: 30px;
                height: 30px;
                border-radius: 6px;
                background: var(--bas-white);
                border: 1px solid var(--bas-border);
                color: var(--bas-crimson);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                flex-shrink: 0;
            }

            .palette-info {
                min-width: 0;
                flex: 1;
            }

            .palette-name {
                font-size: 12px;
                font-weight: 700;
                color: var(--bas-ink);
                line-height: 1.25;
            }

            .palette-sub {
                font-size: 10.5px;
                color: var(--bas-muted);
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin-top: 2px;
            }

            .palette-add-btn {
                width: 28px;
                height: 28px;
                border-radius: 6px;
                border: 1px solid var(--bas-border);
                background: var(--bas-white);
                color: var(--bas-slate);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .palette-add-btn:hover {
                background: var(--bas-crimson);
                border-color: var(--bas-crimson);
                color: #FFFFFF;
            }

            /* Slide Navigator */
            .slide-add-bar {
                padding: 10px 12px;
                border-bottom: 1px solid var(--bas-border);
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 6px;
            }

            .slide-add-btn {
                height: 34px;
                border: 1px solid var(--bas-border);
                border-radius: var(--radius-sm);
                background: var(--bas-surface);
                color: var(--bas-ink);
                font-size: 11.5px;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 4px;
            }

            .slide-add-btn:hover {
                border-color: var(--bas-crimson);
                color: var(--bas-crimson);
                background: var(--bas-crimson-soft);
            }

            .slide-thumb-card {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 9px 10px;
                margin-bottom: 8px;
                border-radius: var(--radius-sm);
                border: 1.5px solid var(--bas-border);
                background: var(--bas-surface);
                transition: border-color 0.15s ease, background 0.15s ease;
            }

            .slide-thumb-card.active {
                border-color: var(--bas-crimson);
                background: var(--bas-crimson-soft);
            }

            .slide-thumb-card.drag-over {
                border-color: var(--bas-crimson-bright);
                border-style: dashed;
            }

            .slide-thumb-card.is-hidden {
                opacity: 0.58;
                background: #F1F5F9;
            }

            .slide-thumb-card.is-hidden .slide-thumb-title {
                text-decoration: line-through;
                color: var(--bas-muted);
            }

            .slide-hidden-tag {
                display: inline-block;
                font-size: 9.5px;
                font-weight: 700;
                color: var(--bas-amber);
                background: var(--bas-amber-soft);
                border: 1px solid #FDE68A;
                padding: 1px 5px;
                border-radius: 4px;
                margin-left: 4px;
            }

            .slide-hidden-banner {
                background: var(--bas-amber-soft);
                border-bottom: 1px solid #FDE68A;
                color: var(--bas-amber);
                padding: 6px 18px;
                font-size: 12px;
                font-weight: 700;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                flex-shrink: 0;
            }

            .slide-hidden-banner-left {
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            .slide-num-badge {
                width: 26px;
                height: 26px;
                border-radius: 5px;
                background: var(--bas-ink);
                color: #FFFFFF;
                font-size: 11px;
                font-weight: 800;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .slide-thumb-card.active .slide-num-badge {
                background: var(--bas-crimson);
            }

            .slide-thumb-main {
                flex: 1;
                min-width: 0;
                background: none;
                border: none;
                text-align: left;
                padding: 0;
            }

            .slide-thumb-title {
                font-size: 12px;
                font-weight: 700;
                color: var(--bas-ink);
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .slide-thumb-meta {
                font-size: 10.5px;
                color: var(--bas-muted);
                margin-top: 2px;
            }

            .slide-thumb-actions {
                display: inline-flex;
                gap: 4px;
            }

            .icon-btn-xs {
                width: 26px;
                height: 26px;
                border-radius: 5px;
                border: 1px solid transparent;
                background: transparent;
                color: var(--bas-muted);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
            }

            .icon-btn-xs:hover {
                background: var(--bas-white);
                border-color: var(--bas-border);
                color: var(--bas-ink);
            }

            .icon-btn-xs.danger:hover {
                color: var(--bas-crimson-bright);
                border-color: var(--bas-crimson-border);
                background: var(--bas-crimson-soft);
            }

            /* ================= CENTER STAGE ================= */
            .studio-stage {
                overflow-y: auto;
                padding: 20px 26px 40px;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 14px;
            }

            .stage-toolbar {
                width: 100%;
                max-width: 1140px;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                background: var(--bas-white);
                border: 1px solid var(--bas-border);
                border-radius: var(--radius-md);
                padding: 8px 14px;
            }

            .stage-nav-group {
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }

            .stage-counter {
                font-size: 12.5px;
                font-weight: 700;
                color: var(--bas-ink);
                min-width: 88px;
                text-align: center;
            }

            .stage-hint {
                font-size: 12px;
                color: var(--bas-muted);
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }

            /* ================= SLIDE CANVAS (PT BAS SLIDESHOW THEME) ================= */
            .slide-frame {
                width: 100%;
                max-width: 1140px;
                min-height: 641px;
                background: var(--bas-cream);
                border-radius: var(--radius-md);
                box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
                border: 1px solid #CBD5E1;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                position: relative;
            }

            .slide-header {
                display: flex;
                align-items: stretch;
                height: 76px;
                background: #ffffff;
                position: relative;
                padding: 0;
                flex-shrink: 0;
            }

            .slide-logo-box {
                padding: 10px 24px 10px 28px;
                display: flex;
                align-items: center;
                background: #ffffff;
                z-index: 2;
                flex-shrink: 0;
            }

            .slide-logo-box img {
                height: 52px;
                width: auto;
                object-fit: contain;
            }

            .slide-red-banner {
                flex: 1;
                background: var(--bas-red-bright);
                color: #ffffff;
                padding: 10px 28px 10px 42px;
                display: flex;
                flex-direction: column;
                justify-content: center;
                clip-path: polygon(26px 0, 100% 0, 100% 100%, 0 100%);
                margin-left: -14px;
                min-width: 0;
            }

            .slide-red-banner h2.slide-title {
                font-size: clamp(18px, 1.8vw, 24px);
                font-weight: 700;
                margin: 0;
                line-height: 1.2;
                color: #ffffff;
                padding: 1px 4px;
                margin-left: -4px;
                border-radius: 4px;
            }

            .slide-red-banner .update-text {
                font-size: clamp(12px, 1.05vw, 14px);
                font-weight: 600;
                opacity: 0.95;
                margin: 2px 0 0;
                color: #ffffff;
                padding: 1px 4px;
                margin-left: -4px;
                border-radius: 4px;
            }

            .slide-footer-bar {
                height: 10px;
                display: flex;
                margin-top: auto;
                flex-shrink: 0;
            }

            .slide-footer-bar .bar-red {
                width: 82%;
                background: var(--bas-red-bright);
            }

            .slide-footer-bar .bar-grey {
                width: 18%;
                background: #6b7280;
            }

            [contenteditable="true"]:hover {
                background: rgba(139, 13, 13, 0.05);
            }

            [contenteditable="true"]:focus {
                background: #FFFBEB;
                outline: 1.5px solid var(--bas-crimson);
            }

            .slide-red-banner [contenteditable="true"]:hover,
            .cover-body [contenteditable="true"]:hover {
                background: rgba(255, 255, 255, 0.14);
            }

            .slide-red-banner [contenteditable="true"]:focus,
            .cover-body [contenteditable="true"]:focus {
                background: rgba(255, 255, 255, 0.22);
                outline: 1.5px solid #ffffff;
                color: #ffffff;
            }

            /* Drag & Drop Grid Canvas */
            .slide-body {
                flex: 1;
                padding: 8px 20px 10px;
                display: flex;
                flex-direction: column;
            }

            .slide-drop-grid {
                flex: 1;
                display: grid;
                grid-template-columns: repeat(12, minmax(0, 1fr));
                gap: 10px;
                align-content: start;
                padding: 6px;
                border: 2px dashed transparent;
                border-radius: var(--radius-md);
                transition: border-color 0.15s ease, background 0.15s ease;
                min-height: 410px;
            }

            .slide-drop-grid.is-drag-over {
                border-color: var(--bas-crimson);
                background: rgba(139, 13, 13, 0.035);
            }

            .slide-empty-drop {
                grid-column: 1 / -1;
                min-height: 360px;
                border: 2px dashed #CBD5E1;
                border-radius: var(--radius-md);
                background: var(--bas-surface);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: 28px;
                color: var(--bas-muted);
                gap: 8px;
            }

            .slide-empty-drop i {
                font-size: 36px;
                color: var(--bas-crimson);
            }

            .slide-empty-drop strong {
                font-size: 15px;
                color: var(--bas-ink);
            }

            .slide-empty-drop span {
                font-size: 12.5px;
                max-width: 460px;
            }

            /* Widget Card */
            .wp-widget-card {
                background: var(--bas-white);
                border: 1px solid var(--bas-border);
                border-radius: var(--radius-md);
                display: flex;
                flex-direction: column;
                min-width: 0;
                position: relative;
                transition: border-color 0.15s ease, box-shadow 0.15s ease;
            }

            .wp-widget-card:hover {
                border-color: #94A3B8;
            }

            .wp-widget-card.is-dragging {
                opacity: 0.45;
            }

            .wp-widget-card.drag-target {
                border-color: var(--bas-crimson);
                box-shadow: 0 0 0 2px rgba(139, 13, 13, 0.2);
            }

            .wp-col-3 {
                grid-column: span 3;
            }

            .wp-col-4 {
                grid-column: span 4;
            }

            .wp-col-6 {
                grid-column: span 6;
            }

            .wp-col-8 {
                grid-column: span 8;
            }

            .wp-col-12 {
                grid-column: span 12;
            }

            .wp-widget-card.wp-h-mini .wp-widget-head {
                padding: 6px 10px 2px;
            }

            .wp-widget-card.wp-h-mini .wp-widget-title {
                font-size: 11.5px;
            }

            .wp-widget-card.wp-h-mini .wp-widget-body {
                padding: 2px 8px 8px;
                min-height: 48px;
            }

            .wp-widget-card.wp-h-mini .wp-kpi-box {
                padding: 7px 9px;
            }

            .wp-widget-card.wp-h-mini .wp-kpi-value {
                font-size: 16px;
            }

            .wp-widget-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 10px 12px 6px;
            }

            .wp-widget-head-left {
                display: flex;
                align-items: center;
                gap: 6px;
                min-width: 0;
                flex: 1;
            }

            .wp-drag-handle {
                color: #94A3B8;
                cursor: grab;
                font-size: 16px;
                display: inline-flex;
                align-items: center;
            }

            .wp-drag-handle:hover {
                color: var(--bas-crimson);
            }

            .wp-widget-title {
                font-size: 13px;
                font-weight: 700;
                color: var(--bas-ink);
                margin: 0;
                padding: 1px 4px;
                border-radius: 4px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .wp-widget-tools {
                display: inline-flex;
                align-items: center;
                gap: 3px;
                opacity: 0.35;
                transition: opacity 0.15s ease;
            }

            .wp-widget-card:hover .wp-widget-tools,
            .wp-widget-card:focus-within .wp-widget-tools {
                opacity: 1;
            }

            .wp-tool-pill {
                height: 22px;
                padding: 0 6px;
                border-radius: 4px;
                border: 1px solid var(--bas-border);
                background: var(--bas-surface);
                color: var(--bas-slate);
                font-size: 10px;
                font-weight: 700;
            }

            .wp-tool-pill:hover {
                border-color: var(--bas-crimson);
                color: var(--bas-crimson);
            }

            .wp-tool-pill.active {
                background: var(--bas-crimson);
                border-color: var(--bas-crimson);
                color: #FFFFFF;
            }

            .wp-widget-body {
                padding: 4px 12px 12px;
                flex: 1;
                min-height: 80px;
            }

            .slide-footer {
                margin-top: auto;
                padding: 10px 28px 14px;
                border-top: 1px solid var(--bas-border);
                display: flex;
                align-items: center;
                justify-content: space-between;
                font-size: 11px;
                color: var(--bas-muted);
            }

            /* ================= COVER SLIDE (SLIDESHOW STYLE) ================= */
            .slide-cover {
                flex: 1;
                display: flex;
                flex-direction: column;
                min-height: 641px;
                background: var(--bas-red);
            }

            .cover-top {
                background: #ffffff;
                height: 22%;
                min-height: 118px;
                padding: 20px 44px;
                display: flex;
                align-items: center;
            }

            .cover-top img {
                height: 64px;
                width: auto;
                object-fit: contain;
            }

            .cover-body {
                background: var(--bas-red);
                color: #ffffff;
                flex: 1;
                padding: 48px 60px 36px 60px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }

            .cover-main-title {
                font-size: clamp(36px, 4vw, 56px);
                font-weight: 700;
                letter-spacing: 0.5px;
                color: #ffffff;
                margin: 0 0 10px;
                white-space: pre-line;
                padding: 2px 6px;
                margin-left: -6px;
                border-radius: 6px;
            }

            .cover-sub-text {
                font-size: clamp(16px, 1.6vw, 22px);
                font-weight: 400;
                opacity: 0.95;
                color: #ffffff;
                margin: 0 0 32px;
                padding: 2px 6px;
                margin-left: -6px;
                border-radius: 6px;
            }

            .cover-period-block {
                font-size: clamp(15px, 1.4vw, 20px);
                line-height: 1.75;
                color: #ffffff;
            }

            .cover-presenter-block {
                font-size: 14px;
                line-height: 1.6;
                opacity: 0.92;
                color: #ffffff;
            }

            /* ================= SECTION DIVIDER SLIDE ================= */
            .slide-divider {
                flex: 1;
                min-height: 641px;
                background: var(--bas-crimson);
                color: #FFFFFF;
                padding: 54px 68px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                border-left: 18px solid var(--bas-crimson-bright);
            }

            .divider-badge {
                display: inline-block;
                background: #FFFFFF;
                color: var(--bas-crimson);
                font-size: 12px;
                font-weight: 800;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                padding: 6px 16px;
                border-radius: 6px;
                align-self: flex-start;
            }

            .divider-title {
                font-size: 44px;
                font-weight: 800;
                line-height: 1.1;
                letter-spacing: -0.02em;
                margin: 22px 0 0;
                color: #FFFFFF;
            }

            .divider-rule {
                width: 84px;
                height: 4px;
                background: #FFFFFF;
                margin: 20px 0;
            }

            .divider-sub {
                font-size: 16px;
                color: #FEE2E2;
                max-width: 720px;
                line-height: 1.5;
                margin: 0;
            }

            .divider-footer {
                font-size: 11px;
                color: #FCA5A5;
                letter-spacing: 0.04em;
                text-transform: uppercase;
            }

            /* ================= WIDGET INNER COMPONENTS ================= */
            .wp-kpi-grid {
                display: grid;
                gap: 10px;
            }

            .wp-kpi-box {
                padding: 11px 13px;
                border-radius: 8px;
                border: 1px solid var(--bas-border);
                background: var(--bas-surface);
            }

            .wp-kpi-box.wp-tone-ok {
                background: var(--bas-green-soft);
                border-color: var(--bas-green-border);
            }

            .wp-kpi-box.wp-tone-danger {
                background: var(--bas-crimson-soft);
                border-color: var(--bas-crimson-border);
            }

            .wp-kpi-box.wp-tone-warn {
                background: var(--bas-amber-soft);
                border-color: #FDE68A;
            }

            .wp-kpi-box.wp-tone-crimson {
                background: var(--bas-crimson);
                border-color: var(--bas-crimson);
                color: #FFFFFF;
            }

            .wp-kpi-label {
                font-size: 10px;
                font-weight: 800;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: var(--bas-muted);
            }

            .wp-tone-crimson .wp-kpi-label,
            .wp-tone-crimson .wp-kpi-sub {
                color: #FEE2E2;
            }

            .wp-kpi-value {
                font-size: 20px;
                font-weight: 800;
                color: var(--bas-ink);
                margin: 4px 0 2px;
                line-height: 1.15;
            }

            .wp-tone-ok .wp-kpi-value {
                color: var(--bas-green);
            }

            .wp-tone-danger .wp-kpi-value {
                color: var(--bas-crimson);
            }

            .wp-tone-warn .wp-kpi-value {
                color: var(--bas-amber);
            }

            .wp-tone-crimson .wp-kpi-value {
                color: #FFFFFF;
            }

            .wp-kpi-sub {
                font-size: 11px;
                color: var(--bas-muted);
                line-height: 1.3;
            }

            .wp-kpi-hero .wp-kpi-value {
                font-size: 32px;
            }

            .wp-tone-select {
                height: 26px;
                border: 1px solid var(--bas-border);
                border-radius: 5px;
                background: var(--bas-white);
                color: var(--bas-ink);
                font-size: 11px;
                padding: 0 6px;
            }

            /* Tables */
            .wp-table-wrap {
                overflow-x: auto;
            }

            .wp-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 11.5px;
            }

            .wp-table th {
                background: var(--bas-ink);
                color: #FFFFFF;
                font-weight: 700;
                padding: 7px 9px;
                text-align: left;
                white-space: nowrap;
            }

            .wp-table td {
                padding: 6px 9px;
                border-bottom: 1px solid var(--bas-border);
                color: var(--bas-slate);
            }

            .wp-table tbody tr:nth-child(even) {
                background: var(--bas-surface);
            }

            .wp-table-editable th[contenteditable="true"]:focus {
                background: #7F1D1D;
                outline: 1.5px solid #FCA5A5;
            }

            .text-end {
                text-align: right !important;
            }

            .text-center {
                text-align: center !important;
            }

            .wp-status-tag {
                display: inline-block;
                padding: 2px 7px;
                border-radius: 4px;
                font-size: 10px;
                font-weight: 700;
            }

            .wp-tag-ok {
                background: var(--bas-green-soft);
                color: var(--bas-green);
            }

            .wp-tag-danger {
                background: var(--bas-crimson-soft);
                color: var(--bas-crimson);
            }

            .wp-tag-warn {
                background: var(--bas-amber-soft);
                color: var(--bas-amber);
            }

            .wp-tag-neutral {
                background: #E2E8F0;
                color: var(--bas-slate);
            }

            /* Insight & Action Plan */
            .wp-insight-box {
                background: var(--bas-crimson-soft);
                border: 1px solid var(--bas-crimson-border);
                border-radius: 8px;
                padding: 12px 14px;
            }

            .wp-insight-title {
                font-size: 12.5px;
                font-weight: 800;
                color: var(--bas-crimson);
                margin-bottom: 8px;
            }

            .wp-insight-list {
                margin: 0;
                padding-left: 18px;
                font-size: 12.5px;
                color: var(--bas-slate);
                line-height: 1.55;
            }

            .wp-insight-editor {
                width: 100%;
                border: 1px solid var(--bas-crimson-border);
                border-radius: 6px;
                padding: 8px;
                font-size: 12px;
                color: var(--bas-ink);
                background: #FFFFFF;
                resize: vertical;
            }

            .wp-editor-hint {
                font-size: 10.5px;
                color: var(--bas-muted);
                margin-top: 5px;
            }

            .wp-action-list {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .wp-action-item {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                padding: 9px 10px;
                background: var(--bas-surface);
                border: 1px solid var(--bas-border);
                border-radius: 8px;
            }

            .wp-action-num {
                width: 28px;
                height: 28px;
                border-radius: 6px;
                background: var(--bas-crimson);
                color: #FFFFFF;
                font-size: 12px;
                font-weight: 800;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .wp-action-body {
                flex: 1;
                min-width: 0;
            }

            .wp-action-top {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }

            .wp-action-title {
                font-size: 12.5px;
                font-weight: 700;
                color: var(--bas-ink);
            }

            .wp-action-desc {
                font-size: 11.5px;
                color: var(--bas-muted);
                margin-top: 2px;
                line-height: 1.4;
            }

            .wp-action-controls {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 8px;
            }

            .wp-mini-btn {
                border: 1px solid var(--bas-border);
                background: var(--bas-white);
                color: var(--bas-slate);
                border-radius: 5px;
                padding: 4px 8px;
                font-size: 11px;
                font-weight: 600;
            }

            .wp-mini-btn:hover {
                border-color: var(--bas-crimson);
                color: var(--bas-crimson);
            }

            /* Photo Widget */
            .wp-photo-grid {
                display: grid;
                gap: 10px;
            }

            .wp-photo-card {
                margin: 0;
                border: 1px solid var(--bas-border);
                border-radius: 8px;
                overflow: hidden;
                background: var(--bas-surface);
            }

            .wp-photo-img-wrap {
                position: relative;
                width: 100%;
                aspect-ratio: 16 / 10;
                background: #E2E8F0;
                overflow: hidden;
            }

            .wp-photo-img-wrap img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }

            .wp-photo-del {
                position: absolute;
                top: 6px;
                right: 6px;
                width: 24px;
                height: 24px;
                border-radius: 50%;
                border: none;
                background: rgba(15, 23, 42, 0.78);
                color: #FFFFFF;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 13px;
            }

            .wp-photo-del:hover {
                background: var(--bas-crimson);
            }

            .wp-photo-caption {
                padding: 6px 8px;
                font-size: 11.5px;
                font-weight: 600;
                color: var(--bas-slate);
                text-align: center;
            }

            .wp-photo-empty {
                min-height: 120px;
                border: 1.5px dashed #CBD5E1;
                border-radius: 8px;
                background: var(--bas-surface);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                padding: 18px;
                gap: 4px;
                color: var(--bas-muted);
            }

            .wp-photo-empty i {
                font-size: 28px;
                color: var(--bas-crimson);
            }

            .wp-photo-bar {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-top: 8px;
            }

            .wp-upload-label {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                cursor: pointer;
            }

            .wp-upload-status {
                font-size: 11px;
                color: var(--bas-muted);
            }

            /* Modals */
            .wp-modal-backdrop {
                position: fixed;
                inset: 0;
                z-index: 120;
                background: rgba(15, 23, 42, 0.62);
                display: none;
                align-items: center;
                justify-content: center;
                padding: 18px;
            }

            .wp-modal-backdrop.open {
                display: flex;
            }

            .wp-modal {
                width: 100%;
                max-width: 560px;
                max-height: 85vh;
                background: var(--bas-white);
                border-radius: var(--radius-md);
                border: 1px solid var(--bas-border);
                box-shadow: 0 20px 50px rgba(15, 23, 42, 0.3);
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }

            .wp-modal-head {
                padding: 14px 18px;
                border-bottom: 1px solid var(--bas-border);
                display: flex;
                align-items: center;
                justify-content: space-between;
                background: var(--bas-surface);
            }

            .wp-modal-head h2 {
                margin: 0;
                font-size: 15px;
                font-weight: 800;
                color: var(--bas-ink);
            }

            .wp-modal-body {
                padding: 16px 18px;
                overflow-y: auto;
                flex: 1;
            }

            .wp-modal-foot {
                padding: 12px 18px;
                border-top: 1px solid var(--bas-border);
                display: flex;
                justify-content: flex-end;
                gap: 8px;
                background: var(--bas-surface);
            }

            .wp-field-label {
                display: block;
                font-size: 12px;
                font-weight: 700;
                color: var(--bas-ink);
                margin-bottom: 5px;
            }

            .wp-text-input {
                width: 100%;
                height: 38px;
                padding: 0 11px;
                border: 1px solid #CBD5E1;
                border-radius: 6px;
                font-size: 13px;
                color: var(--bas-ink);
            }

            .wp-archive-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 11px 12px;
                border: 1px solid var(--bas-border);
                border-radius: 8px;
                margin-bottom: 8px;
                background: var(--bas-surface);
            }

            .wp-archive-item.is-current {
                border-color: var(--bas-crimson);
                background: var(--bas-crimson-soft);
            }

            .wp-archive-meta {
                min-width: 0;
                flex: 1;
            }

            .wp-archive-title {
                font-size: 13px;
                font-weight: 700;
                color: var(--bas-ink);
            }

            .wp-archive-sub {
                font-size: 11.5px;
                color: var(--bas-muted);
                margin-top: 2px;
            }

            .wp-archive-actions {
                display: inline-flex;
                gap: 6px;
                flex-shrink: 0;
            }

            /* UI States */
            .wp-state {
                min-height: 110px;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                padding: 16px;
                border-radius: 8px;
                background: var(--bas-surface);
                color: var(--bas-muted);
                font-size: 12px;
            }

            .wp-state i {
                font-size: 22px;
                color: var(--bas-muted);
            }

            .wp-state-error {
                background: var(--bas-crimson-soft);
                color: var(--bas-crimson);
            }

            .wp-state-error i {
                color: var(--bas-crimson);
            }

            .wp-state-title {
                font-weight: 700;
                color: var(--bas-ink);
            }

            .wp-state-desc {
                font-size: 11.5px;
                margin-top: 2px;
            }

            .wp-retry-btn {
                border: 1px solid var(--bas-crimson);
                background: #FFFFFF;
                color: var(--bas-crimson);
                border-radius: 5px;
                padding: 5px 10px;
                font-size: 11.5px;
                font-weight: 700;
            }

            .wp-spinner {
                width: 18px;
                height: 18px;
                border: 2.5px solid #CBD5E1;
                border-top-color: var(--bas-crimson);
                border-radius: 50%;
                animation: wpSpin 0.75s linear infinite;
            }

            @keyframes wpSpin {
                to {
                    transform: rotate(360deg);
                }
            }

            /* ================= PRESENT FULLSCREEN MODE ================= */
            body.is-presenting .studio-header,
            body.is-presenting .studio-rail,
            body.is-presenting .stage-toolbar,
            body.is-presenting .wp-widget-tools,
            body.is-presenting .wp-drag-handle,
            body.is-presenting .wp-action-controls,
            body.is-presenting .wp-editor-hint {
                display: none !important;
            }

            body.is-presenting .studio-workspace {
                display: block;
                width: 100vw;
                height: 100vh;
                background: var(--bas-white);
                overflow: hidden;
            }

            body.is-presenting .studio-stage {
                width: 100vw;
                height: 100vh;
                padding: 0;
                gap: 0;
                overflow: hidden;
                align-items: stretch;
                justify-content: stretch;
            }

            body.is-presenting .slide-frame {
                width: 100vw;
                max-width: none;
                height: 100vh;
                min-height: 100vh;
                border-radius: 0;
                border: none;
                box-shadow: none;
            }

            body.is-presenting .slide-cover,
            body.is-presenting .slide-divider {
                min-height: 100vh;
                height: 100vh;
            }

            body.is-presenting .cover-main-title {
                font-size: clamp(44px, 4.2vw, 68px);
            }

            body.is-presenting .divider-title {
                font-size: clamp(44px, 4.2vw, 66px);
            }

            body.is-presenting .slide-header {
                height: 84px;
            }

            body.is-presenting .slide-logo-box img {
                height: 58px;
            }

            body.is-presenting .slide-red-banner h2.slide-title {
                font-size: 28px;
            }

            body.is-presenting .slide-red-banner .update-text {
                font-size: 15px;
            }

            body.is-presenting .slide-body {
                padding: 14px 36px 14px;
                overflow-y: auto;
            }

            body.is-presenting .slide-drop-grid {
                gap: 18px;
                padding: 4px 0;
            }

            body.is-presenting .wp-widget-title {
                font-size: 15px;
            }

            body.is-presenting .wp-kpi-value {
                font-size: 26px;
            }

            body.is-presenting .wp-table {
                font-size: 13px;
            }

            body.is-presenting .wp-insight-list,
            body.is-presenting .wp-action-desc {
                font-size: 14px;
            }

            body.is-presenting .wp-action-title {
                font-size: 15px;
            }

            body.is-presenting .slide-footer {
                padding: 12px 44px 16px;
                font-size: 12.5px;
            }

            .present-bar {
                display: none;
                position: fixed;
                bottom: 14px;
                right: 20px;
                z-index: 90;
                background: rgba(15, 23, 42, 0.88);
                border: 1px solid #334155;
                border-radius: 8px;
                padding: 5px 8px;
                align-items: center;
                gap: 6px;
                color: #FFFFFF;
                opacity: 0.35;
                transition: opacity 0.18s ease;
            }

            .present-bar:hover,
            .present-bar:focus-within {
                opacity: 1;
            }

            body.is-presenting .present-bar {
                display: inline-flex;
            }

            /* Toast */
            .wp-toast {
                position: fixed;
                bottom: 20px;
                right: 20px;
                z-index: 100;
                background: var(--bas-ink);
                color: #FFFFFF;
                padding: 10px 14px;
                border-radius: 8px;
                border-left: 4px solid var(--bas-crimson-bright);
                font-size: 12.5px;
                font-weight: 600;
                box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25);
                opacity: 0;
                pointer-events: none;
                transform: translateY(8px);
                transition: opacity 0.18s ease, transform 0.18s ease;
            }

            .wp-toast.show {
                opacity: 1;
                transform: translateY(0);
            }

            /* ================= RESPONSIVE ================= */
            @media (max-width: 1080px) {
                .studio-workspace {
                    grid-template-columns: 1fr;
                    height: auto;
                }

                .mobile-rail-toggle {
                    display: inline-flex;
                }

                .studio-rail {
                    position: fixed;
                    top: 57px;
                    left: 0;
                    bottom: 0;
                    width: min(320px, 90vw);
                    z-index: 60;
                    transform: translateX(-100%);
                    transition: transform 0.2s ease;
                    box-shadow: 8px 0 28px rgba(15, 23, 42, 0.2);
                }

                .studio-rail.open {
                    transform: translateX(0);
                }

                .wp-col-3,
                .wp-col-4,
                .wp-col-6,
                .wp-col-8 {
                    grid-column: span 12;
                }

                .slide-cover {
                    grid-template-columns: 1fr;
                }

                .cover-right {
                    clip-path: none;
                    padding: 28px;
                }
            }

            body.pdf-exporting .wp-card-actions,
            body.pdf-exporting .wp-card-tools,
            body.pdf-exporting .wp-resize-handle,
            body.pdf-exporting .slide-hidden-banner,
            body.pdf-exporting .wp-empty-drop {
                display: none !important;
            }
        </style>
    </head>

    <body>
        <header class="studio-header">
            <div class="studio-brand">
                <button type="button" class="btn-studio mobile-rail-toggle" id="btnToggleRail"
                    aria-label="Buka panel widget dan slide" aria-expanded="false">
                    <i class="mdi mdi-menu" aria-hidden="true"></i>
                </button>
                <a href="{{ route('weekly-report.slideshow') }}" class="studio-back"
                    title="Kembali ke Slideshow Presentasi" aria-label="Kembali ke Slideshow Presentasi">
                    <i class="mdi mdi-arrow-left" aria-hidden="true"></i>
                </a>
                <img src="{{ asset('assets/images/logo/logo.png') }}" alt="Logo PT Bumi Alam Segar" class="studio-logo"
                    width="30" height="30">
                <div class="studio-title-wrap">
                    <h1>Studio Presentasi Weekly Warehouse</h1>
                    <p>Drag &amp; Drop Live Dashboard Studio | PT Bumi Alam Segar</p>
                </div>
            </div>

            <div class="studio-controls">
                <div class="period-group">
                    <label for="whYear">Tahun</label>
                    <select id="whYear" aria-label="Pilih tahun laporan">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" {{ $y == $defaultYear ? 'selected' : '' }}>
                                {{ $y }}</option>
                        @endforeach
                    </select>
                    <label for="whWeek">Minggu</label>
                    <select id="whWeek" aria-label="Pilih minggu cut-off" style="max-width: 210px;">
                        <option value="">Otomatis (Terbaru)</option>
                    </select>
                    <label for="whUpdateDate">Update</label>
                    <input type="date" id="whUpdateDate" aria-label="Tanggal update">
                </div>

                <button type="button" class="btn-studio" id="btnReloadData">
                    <i class="mdi mdi-refresh" aria-hidden="true"></i> Muat Data
                </button>

                <button type="button" class="btn-studio" id="btnOpenArchive">
                    <i class="mdi mdi-archive-outline" aria-hidden="true"></i> Arsip Weekly
                </button>

                <button type="button" class="btn-studio" id="btnOpenSave">
                    <i class="mdi mdi-content-save-outline" aria-hidden="true"></i> Simpan
                </button>

                <button type="button" class="btn-studio" id="btnAutoDeck">
                    <i class="mdi mdi-auto-fix" aria-hidden="true"></i> Auto-Isi
                </button>

                <button type="button" class="btn-studio" id="btnPresent">
                    <i class="mdi mdi-play-box-outline" aria-hidden="true"></i> Presentasi
                </button>

                <button type="button" class="btn-studio btn-studio-primary" id="btnExportPptx">
                    <i class="mdi mdi-file-powerpoint-box" aria-hidden="true"></i> Export PPTX
                </button>

                <button type="button" class="btn-studio btn-studio-primary" id="btnExportPdf">
                    <i class="mdi mdi-file-pdf-box" aria-hidden="true"></i> Export PDF
                </button>
            </div>
        </header>

        <div class="studio-workspace">
            <!-- LEFT RAIL -->
            <aside class="studio-rail" id="studioRail" aria-label="Panel Widget dan Daftar Slide">
                <div class="rail-tabs" role="tablist">
                    <button type="button" class="rail-tab active" role="tab" aria-selected="true"
                        data-tab="widgets">
                        <i class="mdi mdi-widgets-outline" aria-hidden="true"></i> Widget Data
                    </button>
                    <button type="button" class="rail-tab" role="tab" aria-selected="false" data-tab="slides">
                        <i class="mdi mdi-view-carousel-outline" aria-hidden="true"></i> Slide (<span
                            id="slideCountBadge">0</span>)
                    </button>
                </div>

                <!-- TAB 1: WIDGET LIBRARY -->
                <div class="rail-pane active" id="pane-widgets" role="tabpanel">
                    <div class="rail-search-wrap">
                        <input type="search" id="widgetSearch" class="rail-search"
                            placeholder="Cari widget WFG, Vehicle, WPM, WRM, WLQ..."
                            aria-label="Cari widget dashboard">
                    </div>
                    <div class="rail-scroll" id="widgetLibraryList"></div>
                </div>

                <!-- TAB 2: SLIDE NAVIGATOR -->
                <div class="rail-pane" id="pane-slides" role="tabpanel">
                    <div class="slide-add-bar">
                        <button type="button" class="slide-add-btn" id="btnAddContentSlide">
                            <i class="mdi mdi-plus" aria-hidden="true"></i> Konten
                        </button>
                        <button type="button" class="slide-add-btn" id="btnAddDividerSlide">
                            <i class="mdi mdi-bookmark-outline" aria-hidden="true"></i> Pembatas
                        </button>
                        <button type="button" class="slide-add-btn" id="btnAddCoverSlide">
                            <i class="mdi mdi-image-frame" aria-hidden="true"></i> Cover
                        </button>
                    </div>
                    <div class="rail-scroll" id="slideListContainer"></div>
                </div>
            </aside>

            <!-- CENTER STAGE -->
            <main class="studio-stage">
                <div class="stage-toolbar">
                    <div class="stage-nav-group">
                        <button type="button" class="btn-studio btn-studio-light" id="btnPrevSlide"
                            aria-label="Slide sebelumnya">
                            <i class="mdi mdi-chevron-left" aria-hidden="true"></i>
                        </button>
                        <span class="stage-counter" id="stageCounter">Slide 1 / 1</span>
                        <button type="button" class="btn-studio btn-studio-light" id="btnNextSlide"
                            aria-label="Slide berikutnya">
                            <i class="mdi mdi-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="stage-hint">
                        <i class="mdi mdi-gesture-tap-hold" aria-hidden="true"></i>
                        <span>Tarik widget dari panel kiri ke slide, atau klik tombol + pada widget.</span>
                    </div>

                    <div class="stage-nav-group">
                        <button type="button" class="btn-studio btn-studio-light" id="btnToggleHideCurrent"
                            title="Sembunyikan / Tampilkan slide ini saat presentasi &amp; export">
                            <i class="mdi mdi-eye-off-outline" aria-hidden="true"></i> Sembunyikan
                        </button>
                        <button type="button" class="btn-studio btn-studio-light" id="btnDuplicateCurrent"
                            title="Duplikat slide ini">
                            <i class="mdi mdi-content-copy" aria-hidden="true"></i> Duplikat
                        </button>
                        <button type="button" class="btn-studio btn-studio-light" id="btnResetDeck"
                            title="Reset slide">
                            <i class="mdi mdi-restore" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>

                <section class="slide-frame" id="slideCanvas" aria-label="Kanvas Slide Aktif"></section>
            </main>
        </div>

        <!-- FULLSCREEN PRESENT CONTROLS -->
        <div class="present-bar" role="toolbar" aria-label="Navigasi Presentasi">
            <button type="button" class="btn-studio" id="btnPresPrev" aria-label="Slide sebelumnya">
                <i class="mdi mdi-chevron-left" aria-hidden="true"></i> Prev
            </button>
            <span class="stage-counter" id="presCounter" style="color:#fff;">1 / 1</span>
            <button type="button" class="btn-studio" id="btnPresNext" aria-label="Slide berikutnya">
                Next <i class="mdi mdi-chevron-right" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn-studio btn-studio-primary" id="btnPresExit">
                <i class="mdi mdi-close" aria-hidden="true"></i> Keluar (Esc)
            </button>
        </div>

        <div class="wp-toast" id="wpToast" role="status" aria-live="polite"></div>

        <!-- MODAL SIMPAN PRESENTASI -->
        <div class="wp-modal-backdrop" id="modalSaveDeck" role="dialog" aria-modal="true"
            aria-labelledby="modalSaveTitle">
            <div class="wp-modal">
                <div class="wp-modal-head">
                    <h2 id="modalSaveTitle">Simpan Presentasi Weekly Warehouse</h2>
                    <button type="button" class="icon-btn-xs" data-close-modal="modalSaveDeck"
                        aria-label="Tutup dialog">
                        <i class="mdi mdi-close" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="wp-modal-body">
                    <label class="wp-field-label" for="saveDeckTitleInput">Judul Arsip Presentasi</label>
                    <input type="text" id="saveDeckTitleInput" class="wp-text-input"
                        placeholder="Contoh: Weekly Warehouse W51 (Des 2026)">
                    <p id="saveDeckInfo" style="font-size:12px;color:#64748B;margin:10px 0 0;"></p>
                </div>
                <div class="wp-modal-foot">
                    <button type="button" class="btn-studio btn-studio-light"
                        data-close-modal="modalSaveDeck">Batal</button>
                    <button type="button" class="btn-studio btn-studio-light" id="btnSaveAsNew"
                        style="display:none;">Simpan Sebagai Baru</button>
                    <button type="button" class="btn-studio btn-studio-primary" id="btnConfirmSave">Simpan ke
                        Arsip</button>
                </div>
            </div>
        </div>

        <!-- MODAL ARSIP WEEKLY -->
        <div class="wp-modal-backdrop" id="modalArchiveDeck" role="dialog" aria-modal="true"
            aria-labelledby="modalArchiveTitle">
            <div class="wp-modal" style="max-width:640px;">
                <div class="wp-modal-head">
                    <h2 id="modalArchiveTitle">Arsip Presentasi Weekly Warehouse</h2>
                    <button type="button" class="icon-btn-xs" data-close-modal="modalArchiveDeck"
                        aria-label="Tutup dialog">
                        <i class="mdi mdi-close" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="wp-modal-body" id="archiveListBody">
                    <div class="wp-state"><span class="wp-spinner" aria-hidden="true"></span><span>Memuat arsip
                            weekly...</span></div>
                </div>
                <div class="wp-modal-foot">
                    <button type="button" class="btn-studio btn-studio-light"
                        data-close-modal="modalArchiveDeck">Tutup</button>
                </div>
            </div>
        </div>

        <!-- Scripts -->
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
        <script src="https://cdn.jsdelivr.net/npm/pptxgenjs@3.12.0/dist/pptxgen.bundle.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
        <script src="{{ asset('assets/js/warehouse-presentation-widgets.js') }}?v={{ time() }}"></script>
        <script src="{{ asset('assets/js/warehouse-presentation-pptx.js') }}?v={{ time() }}"></script>

        <script>
            (function() {
                'use strict';

                const STORAGE_KEY = 'wh_weekly_presentation_deck_v6';
                const LOGO_URL = @json(asset('assets/images/logo/logo.png'));
                const USER_NAME = @json(Auth::user()->nama_lengkap ?? (Auth::user()->name ?? (Auth::user()->username ?? 'Warehouse Team')));

                const ENDPOINTS = {
                    slideshowData: @json(route('weekly-report.slideshow.data')),
                    uploadImage: @json(route('weekly-report.studio.upload_image')),
                    listArchive: @json(route('weekly-report.studio.list')),
                    loadArchive: @json(url('weekly-report/studio/load')),
                    saveArchive: @json(route('weekly-report.studio.save')),
                    deleteArchive: @json(url('weekly-report/studio/delete'))
                };

                const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                const SOURCE_LINKS = {
                    wfg: {
                        label: 'WFG (Finished Goods)',
                        url: @json(route('weekly-report.manage'))
                    },
                    vehicle: {
                        label: 'Vehicle Stay Duration',
                        url: null
                    },
                    wpm: {
                        label: 'WPM (Packaging)',
                        url: @json(route('weekly-report.wpm_inventory.manage'))
                    },
                    wrm: {
                        label: 'WRM (Raw Material)',
                        url: @json(route('weekly-report.wrm.manage'))
                    },
                    wlq: {
                        label: 'WLQ (Liquid)',
                        url: @json(route('weekly-report.wlq.manage'))
                    },
                    wsp: {
                        label: 'WSP (Stock Batubara)',
                        url: @json(route('weekly-report.wsp_batubara.manage'))
                    },
                    manual: {
                        label: 'Elemen Kustom User',
                        url: null
                    }
                };

                window.WHWidgets.DataStore.setEndpoints(ENDPOINTS);

                let deck = null;
                let activeSavedId = null;
                let activeSlideIndex = 0;
                let draggingWidgetId = null;
                let draggingSlideIdx = null;
                let isPresenting = false;
                let currentWeekLabel = '';
                let currentUpdateDateLabel = '';

                function uid(prefix) {
                    return (prefix || 'id') + '_' + Math.random().toString(36).slice(2, 9);
                }

                function getFilter() {
                    return {
                        year: document.getElementById('whYear').value,
                        weekStart: document.getElementById('whWeek').value,
                        updateDate: document.getElementById('whUpdateDate').value
                    };
                }

                function getPeriodLabel() {
                    const selWeek = document.getElementById('whWeek');
                    const opt = selWeek.options[selWeek.selectedIndex];
                    if (opt && opt.value && opt.text) {
                        return opt.text;
                    }
                    if (currentWeekLabel) return currentWeekLabel;
                    return 'Tahun ' + (document.getElementById('whYear').value || '');
                }

                function showToast(msg) {
                    const el = document.getElementById('wpToast');
                    el.textContent = msg;
                    el.classList.add('show');
                    clearTimeout(showToast._t);
                    showToast._t = setTimeout(() => el.classList.remove('show'), 2600);
                }

                function createWidgetInstance(type) {
                    const meta = window.WHWidgets.CATALOG.find((c) => c.type === type);
                    return {
                        id: uid('w'),
                        type: type,
                        title: meta ? meta.title : 'Widget',
                        cols: meta ? meta.defaultCols : 6,
                        height: meta ? meta.defaultHeight : 'normal',
                        data: {}
                    };
                }

                function buildDefaultWarehouseDeck() {
                    return {
                        deckTitle: 'Weekly Warehouse Performance Report',
                        slides: [{
                                id: uid('s'),
                                layout: 'cover',
                                title: 'WAREHOUSE DEPT',
                                subtitle: 'WFG, WRM, WPM, WCP, WSP & BATU BARA',
                                presenter: 'Warehouse Dept. (' + USER_NAME + ')',
                                widgets: []
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WFG) - Outbound Target & Throughput',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wfg_kpi_ytd'), {
                                        cols: 12,
                                        height: 'compact'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_chart_ytd_donut'), {
                                        cols: 4,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_table_monthly'), {
                                        cols: 8,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WFG) - Warehouse Throughput',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wfg_kpi_throughput_stats'), {
                                        cols: 12,
                                        height: 'compact'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_chart_daily_throughput'), {
                                        cols: 6,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_chart_weekly_trend'), {
                                        cols: 6,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WFG) - Plan vs Actual',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wfg_kpi_plan_actual'), {
                                        cols: 12,
                                        height: 'compact'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_chart_plan_actual'), {
                                        cols: 6,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_table_plan_actual'), {
                                        cols: 6,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WFG) - Box /Manpower (All S.Loc)',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wfg_chart_box_mp_all'), {
                                        cols: 8,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_table_box_mp_all'), {
                                        cols: 4,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WFG) - Box /Manpower (BAS Only)',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wfg_chart_box_mp_bas'), {
                                        cols: 8,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_table_box_mp_bas'), {
                                        cols: 4,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '% Overtime Warehouse',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wfg_kpi_overtime'), {
                                        cols: 12,
                                        height: 'compact'
                                    }),
                                    Object.assign(createWidgetInstance('wfg_chart_overtime'), {
                                        cols: 12,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: 'Factory Stay Duration',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('veh_kpi_summary'), {
                                        cols: 12,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('veh_chart_stages'), {
                                        cols: 4,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('veh_chart_daily_checkin'), {
                                        cols: 4,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('veh_chart_hourly_checkin'), {
                                        cols: 4,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('veh_chart_weekly_duration'), {
                                        cols: 12,
                                        height: 'mini'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WPM) - Warehouse Capacity',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wpm_kpi_capacity'), {
                                        cols: 12,
                                        height: 'compact'
                                    }),
                                    Object.assign(createWidgetInstance('wpm_chart_capacity_bar'), {
                                        cols: 6,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wpm_chart_soh_history'), {
                                        cols: 6,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wpm_table_zones'), {
                                        cols: 12,
                                        height: 'mini'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WRM) - Total Capacity',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wrm_kpi_capacity'), {
                                        cols: 12,
                                        height: 'compact'
                                    }),
                                    Object.assign(createWidgetInstance('wrm_table_capacity'), {
                                        cols: 12,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WRM) - Incoming Updates',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wrm_chart_incoming_daily'), {
                                        cols: 6,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wrm_chart_incoming'), {
                                        cols: 6,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wrm_chart_incoming_by_item'), {
                                        cols: 12,
                                        height: 'mini'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WRM) - Reservasi Produksi',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wrm_chart_transfer'), {
                                        cols: 6,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wrm_chart_transfer_daily'), {
                                        cols: 6,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wrm_chart_transfer_by_item'), {
                                        cols: 12,
                                        height: 'mini'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WRM) - History Transfer Gula Kelapa',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wrm_chart_gula_kelapa'), {
                                        cols: 12,
                                        height: 'normal'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WRM) - Data Susut Gula',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wrm_table_susut'), {
                                        cols: 6,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wrm_chart_susut_monthly'), {
                                        cols: 6,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wrm_chart_susut_detail'), {
                                        cols: 12,
                                        height: 'mini'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WLQ) - Glukosa & Fruktosa',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wlq_chart_glukosa_pie'), {
                                        cols: 4,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wlq_chart_fruktosa_pie'), {
                                        cols: 4,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wlq_table_tanks'), {
                                        cols: 4,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wlq_chart_daily'), {
                                        cols: 12,
                                        height: 'mini'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WSP) - Stock Batubara (Ton)',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wsp_chart_batubara_monthly'), {
                                        cols: 6,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wsp_chart_batubara_daily'), {
                                        cols: 6,
                                        height: 'normal'
                                    }),
                                    Object.assign(createWidgetInstance('wsp_table_batubara_summary'), {
                                        cols: 6,
                                        height: 'compact'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WSP) - Stock Solar',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wsp_chart_solar_weekly'), {
                                        cols: 7,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wsp_chart_solar_usage'), {
                                        cols: 5,
                                        height: 'mini'
                                    }),
                                    Object.assign(createWidgetInstance('wsp_table_solar_highlight'), {
                                        cols: 12,
                                        height: 'compact'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WSP) - Outstanding PO Import',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wsp_po_import_master_detail'), {
                                        cols: 12,
                                        height: 'tall'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: '(WCP) - Warehouse Co-Product',
                                subtitle: '',
                                widgets: [
                                    Object.assign(createWidgetInstance('wcp_before_after'), {
                                        cols: 12,
                                        height: 'tall'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: 'Cost Ratio Warehouse 2026',
                                subtitle: ' ',
                                widgets: [
                                    Object.assign(createWidgetInstance('wh_cost_ratio_table'), {
                                        cols: 12,
                                        height: 'tall'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'content',
                                title: 'Improvement',
                                subtitle: ' ',
                                widgets: [
                                    Object.assign(createWidgetInstance('wh_improvement_before_after'), {
                                        cols: 12,
                                        height: 'tall'
                                    })
                                ]
                            },
                            {
                                id: uid('s'),
                                layout: 'closing',
                                title: 'THE END',
                                subtitle: 'Thank you very much.',
                                quote: 'Success is the result of perfection, hard work, learning from failure, loyalty, and persistence.',
                                presenter: 'Warehouse Dept',
                                widgets: []
                            }
                        ]
                    };
                }

                function loadDeck() {
                    try {
                        const raw = localStorage.getItem(STORAGE_KEY);
                        if (raw) {
                            const parsed = JSON.parse(raw);
                            if (parsed && Array.isArray(parsed.slides) && parsed.slides.length) {
                                return parsed;
                            }
                        }
                    } catch (e) {
                        // fallback to default
                    }
                    return buildDefaultWarehouseDeck();
                }

                function saveDeck() {
                    try {
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(deck));
                    } catch (e) {
                        // ignore quota errors
                    }
                }

                async function syncWeekOptionsFromApi() {
                    try {
                        const res = await window.WHWidgets.DataStore.fetchAll(getFilter());
                        if (!res) return;

                        const selWeek = document.getElementById('whWeek');
                        const prevVal = selWeek.value;
                        const weeks = res.available_weeks || [];

                        let html = '';
                        if (!weeks.length) {
                            html = '<option value="">Otomatis (Terbaru)</option>';
                        } else {
                            weeks.forEach((w) => {
                                const val = w.week_start || '';
                                const lbl = w.label || ('Week ' + (w.week_number || '') + ' (' + val + ')');
                                html += `<option value="${val}">${lbl}</option>`;
                            });
                        }
                        selWeek.innerHTML = html;

                        if (prevVal && Array.from(selWeek.options).some((o) => o.value === prevVal)) {
                            selWeek.value = prevVal;
                        } else if (res.selected_week && res.selected_week.week_start) {
                            selWeek.value = res.selected_week.week_start;
                        }

                        if (res.selected_week && res.selected_week.label) {
                            currentWeekLabel = res.selected_week.label;
                        }

                        if (res.slide1 && res.slide1.update_date_label) {
                            currentUpdateDateLabel = res.slide1.update_date_label;
                        }
                        const updInput = document.getElementById('whUpdateDate');
                        if (!updInput.value && res.slide1 && res.slide1.update_date_raw) {
                            updInput.value = res.slide1.update_date_raw;
                        }
                    } catch (e) {
                        // ignore network error during option sync
                    }
                }

                // ================= RENDER LEFT WIDGET LIBRARY =================
                function renderWidgetLibrary(searchQuery) {
                    const container = document.getElementById('widgetLibraryList');
                    const q = (searchQuery || '').trim().toLowerCase();
                    const groups = ['wfg', 'vehicle', 'wpm', 'wrm', 'wlq', 'wsp', 'manual'];
                    let html = '';

                    groups.forEach((src) => {
                        const items = window.WHWidgets.CATALOG.filter((c) => {
                            if (c.source !== src) return false;
                            if (!q) return true;
                            return (c.title + ' ' + c.subtitle + ' ' + src).toLowerCase().includes(q);
                        });
                        if (!items.length) return;

                        const info = SOURCE_LINKS[src];
                        html += `<div class="widget-group">
                        <div class="widget-group-head">
                            <span class="widget-group-title">${info.label}</span>
                            ${info.url ? `<a href="${info.url}" target="_blank" rel="noopener" class="widget-group-link">Kelola Data</a>` : ''}
                        </div>`;

                        items.forEach((item) => {
                            html += `
                            <div class="palette-item" draggable="true" data-widget-type="${item.type}">
                                <div class="palette-icon"><i class="mdi ${item.icon}" aria-hidden="true"></i></div>
                                <div class="palette-info">
                                    <div class="palette-name">${item.title}</div>
                                    <div class="palette-sub">${item.subtitle}</div>
                                </div>
                                <button type="button" class="palette-add-btn" data-quick-add="${item.type}" aria-label="Tambahkan ${item.title} ke slide">
                                    <i class="mdi mdi-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                        `;
                        });
                        html += '</div>';
                    });

                    if (!html) {
                        html =
                            '<div class="wp-state"><div class="wp-state-desc">Tidak ada widget yang cocok dengan pencarian Anda.</div></div>';
                    }

                    container.innerHTML = html;

                    container.querySelectorAll('.palette-item').forEach((el) => {
                        el.addEventListener('dragstart', (e) => {
                            draggingWidgetId = null;
                            e.dataTransfer.setData('text/wp-widget-type', el.dataset.widgetType);
                            e.dataTransfer.effectAllowed = 'copy';
                        });
                    });

                    container.querySelectorAll('[data-quick-add]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            addWidgetToCurrentSlide(btn.dataset.quickAdd);
                        });
                    });
                }

                function getVisibleSlideIndices() {
                    const out = [];
                    (deck.slides || []).forEach((s, idx) => {
                        if (!s.hidden) out.push(idx);
                    });
                    return out;
                }

                function toggleHideSlide(idx) {
                    const s = deck.slides[idx];
                    if (!s) return;
                    s.hidden = !s.hidden;
                    saveDeck();
                    renderSlideList();
                    renderActiveSlide();
                    showToast(s.hidden ? 'Slide disembunyikan dari presentasi & export.' : 'Slide ditampilkan kembali.');
                }

                // ================= RENDER LEFT SLIDE LIST =================
                function renderSlideList() {
                    const container = document.getElementById('slideListContainer');
                    const visibleCount = getVisibleSlideIndices().length;
                    document.getElementById('slideCountBadge').textContent = visibleCount === deck.slides.length ?
                        String(deck.slides.length) :
                        `${visibleCount}/${deck.slides.length}`;

                    let html = '';
                    deck.slides.forEach((s, idx) => {
                        const isActive = idx === activeSlideIndex;
                        const isHidden = !!s.hidden;
                        const layoutLabel = s.layout === 'cover' ? 'Cover' : s.layout === 'divider' ? 'Pembatas' : s.layout === 'closing' ? 'Penutup' :
                            `${(s.widgets || []).length} widget`;
                        html += `
                        <div class="slide-thumb-card ${isActive ? 'active' : ''} ${isHidden ? 'is-hidden' : ''}" draggable="true" data-slide-idx="${idx}">
                            <div class="slide-num-badge">${String(idx + 1).padStart(2, '0')}</div>
                            <button type="button" class="slide-thumb-main" data-select-slide="${idx}">
                                <div class="slide-thumb-title">${(s.title || 'Slide').replace(/\n/g, ' ')}</div>
                                <div class="slide-thumb-meta">${layoutLabel}${isHidden ? '<span class="slide-hidden-tag">Hidden</span>' : ''}</div>
                            </button>
                            <div class="slide-thumb-actions">
                                <button type="button" class="icon-btn-xs" data-hide-slide="${idx}" title="${isHidden ? 'Tampilkan slide' : 'Sembunyikan slide'}" aria-label="${isHidden ? 'Tampilkan' : 'Sembunyikan'} slide ${idx + 1}">
                                    <i class="mdi ${isHidden ? 'mdi-eye-off-outline' : 'mdi-eye-outline'}" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="icon-btn-xs" data-dup-slide="${idx}" aria-label="Duplikat slide ${idx + 1}">
                                    <i class="mdi mdi-content-copy" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="icon-btn-xs danger" data-del-slide="${idx}" aria-label="Hapus slide ${idx + 1}" ${deck.slides.length <= 1 ? 'disabled' : ''}>
                                    <i class="mdi mdi-trash-can-outline" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    `;
                    });

                    container.innerHTML = html;

                    container.querySelectorAll('[data-select-slide]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            selectSlide(parseInt(btn.dataset.selectSlide, 10));
                        });
                    });

                    container.querySelectorAll('[data-hide-slide]').forEach((btn) => {
                        btn.addEventListener('click', () => toggleHideSlide(parseInt(btn.dataset.hideSlide, 10)));
                    });

                    container.querySelectorAll('[data-dup-slide]').forEach((btn) => {
                        btn.addEventListener('click', () => duplicateSlide(parseInt(btn.dataset.dupSlide, 10)));
                    });

                    container.querySelectorAll('[data-del-slide]').forEach((btn) => {
                        btn.addEventListener('click', () => deleteSlide(parseInt(btn.dataset.delSlide, 10)));
                    });

                    container.querySelectorAll('.slide-thumb-card').forEach((card) => {
                        card.addEventListener('dragstart', (e) => {
                            draggingSlideIdx = parseInt(card.dataset.slideIdx, 10);
                            e.dataTransfer.effectAllowed = 'move';
                        });
                        card.addEventListener('dragover', (e) => {
                            if (draggingSlideIdx === null) return;
                            e.preventDefault();
                            card.classList.add('drag-over');
                        });
                        card.addEventListener('dragleave', () => card.classList.remove('drag-over'));
                        card.addEventListener('drop', (e) => {
                            e.preventDefault();
                            card.classList.remove('drag-over');
                            const targetIdx = parseInt(card.dataset.slideIdx, 10);
                            if (draggingSlideIdx === null || draggingSlideIdx === targetIdx) return;
                            const moved = deck.slides.splice(draggingSlideIdx, 1)[0];
                            deck.slides.splice(targetIdx, 0, moved);
                            activeSlideIndex = targetIdx;
                            draggingSlideIdx = null;
                            saveDeck();
                            renderSlideList();
                            renderActiveSlide();
                        });
                        card.addEventListener('dragend', () => {
                            draggingSlideIdx = null;
                        });
                    });
                }

                function addWidgetToCurrentSlide(type) {
                    let s = deck.slides[activeSlideIndex];
                    if (!s || s.layout !== 'content') {
                        const newSlide = {
                            id: uid('s'),
                            layout: 'content',
                            kicker: 'WEEKLY WAREHOUSE',
                            title: 'Slide Data Dashboard',
                            subtitle: 'Periode ' + getPeriodLabel(),
                            footerTag: 'Warehouse',
                            widgets: []
                        };
                        deck.slides.splice(activeSlideIndex + 1, 0, newSlide);
                        activeSlideIndex += 1;
                        s = newSlide;
                        showToast('Slide konten baru dibuat untuk menampung widget.');
                    }
                    const inst = createWidgetInstance(type);
                    s.widgets.push(inst);
                    saveDeck();
                    renderSlideList();
                    renderActiveSlide();
                }

                // ================= RENDER ACTIVE SLIDE CANVAS =================
                async function renderActiveSlide() {
                    const canvas = document.getElementById('slideCanvas');
                    const slide = deck.slides[activeSlideIndex];
                    if (!slide) return;

                    Object.keys(window.WHWidgets.chartInstances).forEach((id) => window.WHWidgets.destroyChart(id));

                    const counterText = `Slide ${activeSlideIndex + 1} / ${deck.slides.length}`;
                    document.getElementById('stageCounter').textContent = counterText;
                    document.getElementById('btnPrevSlide').disabled = activeSlideIndex === 0;
                    document.getElementById('btnNextSlide').disabled = activeSlideIndex >= deck.slides.length - 1;

                    const visibleIndices = getVisibleSlideIndices();
                    const visPos = visibleIndices.indexOf(activeSlideIndex);
                    document.getElementById('presCounter').textContent = visibleIndices.length ?
                        `${visPos >= 0 ? visPos + 1 : 1} / ${visibleIndices.length}` :
                        '0 / 0';
                    document.getElementById('btnPresPrev').disabled = visPos <= 0;
                    document.getElementById('btnPresNext').disabled = visPos < 0 || visPos >= visibleIndices.length - 1;

                    const hideBtn = document.getElementById('btnToggleHideCurrent');
                    if (hideBtn) {
                        hideBtn.innerHTML = slide.hidden ?
                            '<i class="mdi mdi-eye-outline" aria-hidden="true"></i> Tampilkan' :
                            '<i class="mdi mdi-eye-off-outline" aria-hidden="true"></i> Sembunyikan';
                    }

                    const attachHiddenBanner = () => {
                        if (isPresenting || !slide.hidden) return;
                        const banner = document.createElement('div');
                        banner.className = 'slide-hidden-banner';
                        banner.innerHTML = `
                            <span class="slide-hidden-banner-left">
                                <i class="mdi mdi-eye-off-outline" aria-hidden="true"></i>
                                <span>Slide ini disembunyikan (tidak tampil saat Presentasi &amp; Export PPTX)</span>
                            </span>
                            <button type="button" class="wp-mini-btn" data-unhide-active>Tampilkan Slide</button>
                        `;
                        banner.querySelector('[data-unhide-active]').addEventListener('click', () =>
                            toggleHideSlide(activeSlideIndex));
                        canvas.prepend(banner);
                    };

                    const filter = getFilter();
                    const periodLabel = getPeriodLabel();

                    if (slide.layout === 'cover') {
                        canvas.innerHTML = `
                        <div class="slide-cover">
                            <div class="cover-top">
                                <img src="${LOGO_URL}" alt="PT. Bumi Alam Segar">
                            </div>
                            <div class="cover-body">
                                <div>
                                    <div class="cover-main-title" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="title"'}>${slide.title || 'WAREHOUSE DEPT'}</div>
                                    <div class="cover-sub-text" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="subtitle"'}>${slide.subtitle || 'WFG, WRM, WPM, WCP, WSP & BATU BARA'}</div>
                                    <div class="cover-period-block">
                                        <div>Weekly Report</div>
                                        <div>${periodLabel}</div>
                                    </div>
                                </div>
                                <div class="cover-presenter-block">
                                    <div style="font-weight: 700; font-size: 14px; letter-spacing: 0.5px;">PRESENTED BY:</div>
                                    <div ${isPresenting ? '' : 'contenteditable="true" data-slide-field="presenter"'}>${slide.presenter || 'Warehouse Dept.'}</div>
                                </div>
                            </div>
                        </div>
                    `;
                        bindSlideEditableFields(canvas, slide);
                        attachHiddenBanner();
                        return;
                    }

                    if (slide.layout === 'divider') {
                        canvas.innerHTML = `
                        <div class="slide-divider">
                            <div>
                                <div class="divider-badge" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="kicker"'}>${slide.kicker || 'BAGIAN 01'}</div>
                                <div class="divider-title" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="title"'}>${slide.title || ''}</div>
                                <div class="divider-rule"></div>
                                <p class="divider-sub" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="subtitle"'}>${slide.subtitle || ''}</p>
                            </div>
                            <div class="divider-footer">WEEKLY WAREHOUSE PRESENTATION (${periodLabel}) | PT BUMI ALAM SEGAR</div>
                        </div>
                    `;
                        bindSlideEditableFields(canvas, slide);
                        attachHiddenBanner();
                        return;
                    }

                    if (slide.layout === 'closing') {
                        canvas.innerHTML = `
                        <div class="slide-cover">
                            <div class="cover-top">
                                <img src="${LOGO_URL}" alt="PT. Bumi Alam Segar">
                            </div>
                            <div class="cover-body">
                                <div style="display:flex;align-items:center;gap:32px;margin-top:36px;">
                                    <div>
                                        <div class="cover-main-title" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="title"'}>${slide.title || 'THE END'}</div>
                                        <div class="cover-sub-text" style="margin-bottom:0;" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="subtitle"'}>${slide.subtitle || 'Thank you very much.'}</div>
                                    </div>
                                    <div style="width:3px;height:105px;background:#ffffff;flex-shrink:0;"></div>
                                    <div style="font-size:18px;line-height:1.5;max-width:520px;color:#ffffff;">
                                        <span style="font-size:26px;font-weight:800;">&ldquo;</span>
                                        <span ${isPresenting ? '' : 'contenteditable="true" data-slide-field="quote"'}>${slide.quote || 'Success is the result of perfection, hard work, learning from failure, loyalty, and persistence.'}</span>
                                        <span style="font-size:26px;font-weight:800;">&rdquo;</span>
                                    </div>
                                </div>
                                <div class="cover-presenter-block">
                                    <div style="font-weight: 700; font-size: 14px; letter-spacing: 0.5px;">PRESENTED BY:</div>
                                    <div ${isPresenting ? '' : 'contenteditable="true" data-slide-field="presenter"'}>${slide.presenter || 'Warehouse Dept'}</div>
                                </div>
                            </div>
                        </div>
                    `;
                        bindSlideEditableFields(canvas, slide);
                        attachHiddenBanner();
                        return;
                    }

                    const defaultSub = currentUpdateDateLabel ?
                        ('Update : ' + currentUpdateDateLabel) :
                        ('Periode : ' + periodLabel);

                    canvas.innerHTML = `
                        <div class="slide-header">
                            <div class="slide-logo-box">
                                <img src="${LOGO_URL}" alt="PT. BAS">
                            </div>
                            <div class="slide-red-banner">
                                <h2 class="slide-title" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="title"'}>${slide.title || 'Judul Slide'}</h2>
                                <div class="update-text" ${isPresenting ? '' : 'contenteditable="true" data-slide-field="subtitle"'}>${slide.subtitle || defaultSub}</div>
                            </div>
                        </div>
                        <div class="slide-body">
                            <div class="slide-drop-grid" id="slideDropGrid"></div>
                        </div>
                        <div class="slide-footer-bar">
                            <div class="bar-red"></div>
                            <div class="bar-grey"></div>
                        </div>
                    `;

                    bindSlideEditableFields(canvas, slide);
                    attachHiddenBanner();

                    const grid = document.getElementById('slideDropGrid');
                    bindGridDropZone(grid, slide);

                    if (!slide.widgets || !slide.widgets.length) {
                        grid.innerHTML = `
                        <div class="slide-empty-drop">
                            <i class="mdi mdi-drag-variant" aria-hidden="true"></i>
                            <strong>Tarik &amp; Lepas Widget Dashboard ke Sini</strong>
                            <span>Pilih grafik, KPI, tabel (WFG, Vehicle, WPM, WRM, WLQ), atau Elemen Kustom User di panel sebelah kiri.</span>
                        </div>
                    `;
                        return;
                    }

                    slide.widgets.forEach((w) => {
                        const card = document.createElement('article');
                        const hMode = w.height || 'normal';
                        const hLabels = {
                            mini: 'XS',
                            compact: 'S',
                            normal: 'M',
                            tall: 'L'
                        };
                        card.className = `wp-widget-card wp-col-${w.cols || 6} wp-h-${hMode}`;
                        card.dataset.widgetId = w.id;
                        card.draggable = !isPresenting;

                        card.innerHTML = `
                            <div class="wp-widget-head">
                                <div class="wp-widget-head-left">
                                    <span class="wp-drag-handle" title="Tarik untuk ubah urutan" aria-hidden="true">
                                        <i class="mdi mdi-drag-vertical"></i>
                                    </span>
                                    <h3 class="wp-widget-title" ${isPresenting ? '' : 'contenteditable="true" data-w-title="' + w.id + '"'}>${w.title || 'Widget'}</h3>
                                </div>
                                <div class="wp-widget-tools">
                                    <button type="button" class="wp-tool-pill ${w.cols === 3 ? 'active' : ''}" data-set-col="3" title="Lebar 1/4">1/4</button>
                                    <button type="button" class="wp-tool-pill ${w.cols === 4 ? 'active' : ''}" data-set-col="4" title="Lebar 1/3">1/3</button>
                                    <button type="button" class="wp-tool-pill ${w.cols === 6 ? 'active' : ''}" data-set-col="6" title="Lebar 1/2">1/2</button>
                                    <button type="button" class="wp-tool-pill ${w.cols === 8 ? 'active' : ''}" data-set-col="8" title="Lebar 2/3">2/3</button>
                                    <button type="button" class="wp-tool-pill ${w.cols === 12 ? 'active' : ''}" data-set-col="12" title="Lebar Penuh">Full</button>
                                    <button type="button" class="wp-tool-pill" data-cycle-h title="Ubah tinggi: XS (Mini) / S (Kecil) / M (Sedang) / L (Tinggi)">${hLabels[hMode] || 'M'}</button>
                                    <button type="button" class="icon-btn-xs danger" data-remove-widget="${w.id}" aria-label="Hapus widget">
                                        <i class="mdi mdi-close" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="wp-widget-body" id="body-${w.id}"></div>
                        `;

                        const titleEl = card.querySelector(`[data-w-title="${w.id}"]`);
                        if (titleEl) {
                            titleEl.addEventListener('blur', () => {
                                w.title = titleEl.textContent.trim() || 'Widget';
                                saveDeck();
                            });
                        }

                        card.querySelectorAll('[data-set-col]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                w.cols = parseInt(btn.dataset.setCol, 10);
                                saveDeck();
                                renderActiveSlide();
                            });
                        });

                        const hBtn = card.querySelector('[data-cycle-h]');
                        if (hBtn) {
                            hBtn.addEventListener('click', () => {
                                const order = ['mini', 'compact', 'normal', 'tall'];
                                const next = order[(order.indexOf(w.height || 'normal') + 1) % order
                                    .length];
                                w.height = next;
                                saveDeck();
                                renderActiveSlide();
                            });
                        }

                        const rmBtn = card.querySelector(`[data-remove-widget="${w.id}"]`);
                        if (rmBtn) {
                            rmBtn.addEventListener('click', () => {
                                slide.widgets = slide.widgets.filter((x) => x.id !== w.id);
                                window.WHWidgets.destroyChart(w.id);
                                saveDeck();
                                renderSlideList();
                                renderActiveSlide();
                            });
                        }

                        card.addEventListener('dragstart', (e) => {
                            if (e.target.closest('[contenteditable="true"], textarea, input, select')) {
                                e.preventDefault();
                                return;
                            }
                            draggingWidgetId = w.id;
                            card.classList.add('is-dragging');
                            e.dataTransfer.effectAllowed = 'move';
                            e.dataTransfer.setData('text/wp-reorder-id', w.id);
                        });

                        card.addEventListener('dragend', () => {
                            draggingWidgetId = null;
                            card.classList.remove('is-dragging');
                            grid.querySelectorAll('.drag-target').forEach((n) => n.classList.remove(
                                'drag-target'));
                        });

                        card.addEventListener('dragover', (e) => {
                            e.preventDefault();
                            if (draggingWidgetId && draggingWidgetId !== w.id) {
                                card.classList.add('drag-target');
                            }
                        });

                        card.addEventListener('dragleave', () => card.classList.remove('drag-target'));

                        card.addEventListener('drop', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            card.classList.remove('drag-target');
                            grid.classList.remove('is-drag-over');

                            const newType = e.dataTransfer.getData('text/wp-widget-type');
                            if (newType) {
                                const targetIndex = slide.widgets.findIndex((x) => x.id === w.id);
                                slide.widgets.splice(targetIndex, 0, createWidgetInstance(newType));
                                saveDeck();
                                renderSlideList();
                                renderActiveSlide();
                                return;
                            }

                            if (draggingWidgetId && draggingWidgetId !== w.id) {
                                const fromIdx = slide.widgets.findIndex((x) => x.id ===
                                    draggingWidgetId);
                                const toIdx = slide.widgets.findIndex((x) => x.id === w.id);
                                if (fromIdx > -1 && toIdx > -1) {
                                    const moved = slide.widgets.splice(fromIdx, 1)[0];
                                    slide.widgets.splice(toIdx, 0, moved);
                                    saveDeck();
                                    renderActiveSlide();
                                }
                            }
                        });

                        grid.appendChild(card);
                    });

                    await Promise.all(slide.widgets.map((w) => {
                        const bodyEl = document.getElementById('body-' + w.id);
                        if (!bodyEl) return Promise.resolve();
                        return window.WHWidgets.renderWidget(bodyEl, w, filter, {
                            readOnly: isPresenting,
                            isPresent: isPresenting,
                            onChange: saveDeck
                        });
                    }));
                }

                function bindSlideEditableFields(canvas, slide) {
                    canvas.querySelectorAll('[data-slide-field]').forEach((el) => {
                        el.addEventListener('blur', () => {
                            const field = el.dataset.slideField;
                            slide[field] = el.innerText.trim();
                            saveDeck();
                            renderSlideList();
                        });
                    });
                }

                function bindGridDropZone(grid, slide) {
                    grid.addEventListener('dragover', (e) => {
                        e.preventDefault();
                        grid.classList.add('is-drag-over');
                    });
                    grid.addEventListener('dragleave', (e) => {
                        if (!grid.contains(e.relatedTarget)) {
                            grid.classList.remove('is-drag-over');
                        }
                    });
                    grid.addEventListener('drop', (e) => {
                        e.preventDefault();
                        grid.classList.remove('is-drag-over');
                        const newType = e.dataTransfer.getData('text/wp-widget-type');
                        if (newType) {
                            slide.widgets.push(createWidgetInstance(newType));
                            saveDeck();
                            renderSlideList();
                            renderActiveSlide();
                        }
                    });
                }

                // ================= SLIDE ACTIONS =================
                function selectSlide(idx) {
                    if (idx < 0 || idx >= deck.slides.length) return;
                    activeSlideIndex = idx;
                    renderSlideList();
                    renderActiveSlide();
                }

                function addSlide(layout) {
                    const periodLabel = getPeriodLabel();
                    let newSlide;
                    if (layout === 'cover') {
                        newSlide = {
                            id: uid('s'),
                            layout: 'cover',
                            title: 'WAREHOUSE DEPT',
                            subtitle: 'WFG, WRM, WPM, WCP, WSP & BATU BARA',
                            presenter: 'Warehouse Dept.',
                            widgets: []
                        };
                    } else if (layout === 'divider') {
                        newSlide = {
                            id: uid('s'),
                            layout: 'divider',
                            kicker: 'BAGIAN BARU',
                            title: 'JUDUL BAGIAN',
                            subtitle: 'Ringkasan cakupan data pada bagian ini',
                            widgets: []
                        };
                    } else {
                        newSlide = {
                            id: uid('s'),
                            layout: 'content',
                            title: 'Judul Slide Baru',
                            subtitle: currentUpdateDateLabel ? ('Update : ' + currentUpdateDateLabel) : ('Periode : ' +
                                periodLabel),
                            widgets: []
                        };
                    }

                    deck.slides.splice(activeSlideIndex + 1, 0, newSlide);
                    activeSlideIndex += 1;
                    saveDeck();
                    renderSlideList();
                    renderActiveSlide();
                    showToast('Slide baru ditambahkan.');
                }

                function duplicateSlide(idx) {
                    const src = deck.slides[idx];
                    if (!src) return;
                    const clone = JSON.parse(JSON.stringify(src));
                    clone.id = uid('s');
                    clone.widgets = (clone.widgets || []).map((w) => Object.assign({}, w, {
                        id: uid('w')
                    }));
                    deck.slides.splice(idx + 1, 0, clone);
                    activeSlideIndex = idx + 1;
                    saveDeck();
                    renderSlideList();
                    renderActiveSlide();
                    showToast('Slide berhasil diduplikasi.');
                }

                function deleteSlide(idx) {
                    if (deck.slides.length <= 1) return;
                    deck.slides.splice(idx, 1);
                    activeSlideIndex = Math.max(0, Math.min(activeSlideIndex, deck.slides.length - 1));
                    saveDeck();
                    renderSlideList();
                    renderActiveSlide();
                    showToast('Slide dihapus.');
                }

                // ================= FULLSCREEN PRESENT =================
                function stepActiveSlidePoImport(delta) {
                    const activeSlide = deck && deck.slides ? deck.slides[activeSlideIndex] : null;
                    if (!activeSlide || !Array.isArray(activeSlide.widgets)) return false;
                    const poWidget = activeSlide.widgets.find((w) => w.type === 'wsp_po_import_master_detail');
                    if (!poWidget || typeof window.WHWidgets.stepPoImportPoint !== 'function') return false;
                    return window.WHWidgets.stepPoImportPoint(poWidget.id, delta);
                }

                function navigatePresent(delta) {
                    if (stepActiveSlidePoImport(delta)) return;
                    const visible = getVisibleSlideIndices();
                    if (!visible.length) return;
                    const pos = visible.indexOf(activeSlideIndex);
                    const nextPos = pos < 0 ? 0 : pos + delta;
                    if (nextPos >= 0 && nextPos < visible.length) {
                        selectSlide(visible[nextPos]);
                    }
                }

                function enterPresentMode() {
                    const visible = getVisibleSlideIndices();
                    if (!visible.length) {
                        showToast('Semua slide disembunyikan. Tampilkan minimal 1 slide untuk presentasi.');
                        return;
                    }
                    if (deck.slides[activeSlideIndex] && deck.slides[activeSlideIndex].hidden) {
                        activeSlideIndex = visible[0];
                    }
                    isPresenting = true;
                    document.body.classList.add('is-presenting');
                    renderActiveSlide();
                    if (document.documentElement.requestFullscreen) {
                        document.documentElement.requestFullscreen().catch(() => {});
                    }
                }

                function exitPresentMode() {
                    if (!isPresenting) return;
                    isPresenting = false;
                    document.body.classList.remove('is-presenting');
                    if (document.fullscreenElement && document.exitFullscreen) {
                        document.exitFullscreen().catch(() => {});
                    }
                    renderActiveSlide();
                }

                // ================= SAVE & ARCHIVE =================
                function openModal(id) {
                    document.getElementById(id).classList.add('open');
                }

                function closeModal(id) {
                    document.getElementById(id).classList.remove('open');
                }

                function openSaveModal() {
                    const periodLabel = getPeriodLabel();
                    const defaultTitle = deck.savedTitle || ('Weekly Warehouse - ' + periodLabel);
                    document.getElementById('saveDeckTitleInput').value = defaultTitle;
                    const btnNew = document.getElementById('btnSaveAsNew');
                    const btnMain = document.getElementById('btnConfirmSave');
                    const info = document.getElementById('saveDeckInfo');

                    if (activeSavedId) {
                        btnNew.style.display = 'inline-flex';
                        btnMain.textContent = 'Perbarui Arsip Ini';
                        info.textContent = 'Sedang membuka arsip #' + activeSavedId +
                            '. Pilih "Perbarui Arsip Ini" untuk menimpa atau "Simpan Sebagai Baru" untuk membuat arsip minggu baru.';
                    } else {
                        btnNew.style.display = 'none';
                        btnMain.textContent = 'Simpan ke Arsip';
                        info.textContent =
                            'Seluruh susunan slide, catatan, action plan, tabel custom, foto yang diunggah, dan periode (' +
                            periodLabel + ') akan disimpan ke database.';
                    }
                    openModal('modalSaveDeck');
                }

                async function performSaveToDb(asNew) {
                    const title = document.getElementById('saveDeckTitleInput').value.trim();
                    if (!title) {
                        showToast('Judul arsip wajib diisi.');
                        return;
                    }
                    const filter = getFilter();
                    const periodLabel = getPeriodLabel();
                    const btn = document.getElementById('btnConfirmSave');
                    btn.disabled = true;

                    try {
                        const res = await fetch(ENDPOINTS.saveArchive, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                id: asNew ? null : activeSavedId,
                                title: title,
                                year: filter.year ? parseInt(filter.year, 10) : null,
                                week_start: filter.weekStart || null,
                                update_date: filter.updateDate || null,
                                week_label: periodLabel ? periodLabel.slice(0, 100) : null,
                                deck_json: deck
                            })
                        });
                        const json = await res.json();
                        if (!res.ok) {
                            throw new Error(json.message || 'Gagal menyimpan ke database');
                        }
                        activeSavedId = json.data.id;
                        deck.savedTitle = json.data.title;
                        saveDeck();
                        closeModal('modalSaveDeck');
                        showToast('Presentasi "' + json.data.title + '" tersimpan di Arsip Weekly.');
                    } catch (err) {
                        showToast('Gagal menyimpan: ' + (err.message || err));
                    } finally {
                        btn.disabled = false;
                    }
                }

                async function openArchiveModal() {
                    openModal('modalArchiveDeck');
                    const body = document.getElementById('archiveListBody');
                    body.innerHTML =
                        '<div class="wp-state"><span class="wp-spinner" aria-hidden="true"></span><span>Memuat daftar arsip weekly...</span></div>';

                    try {
                        const res = await fetch(ENDPOINTS.listArchive, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        const json = await res.json();
                        const list = (json && json.data) || [];

                        if (!list.length) {
                            body.innerHTML = `
                            <div class="wp-state">
                                <i class="mdi mdi-archive-off-outline" aria-hidden="true"></i>
                                <div>
                                    <div class="wp-state-title">Belum ada arsip tersimpan</div>
                                    <div class="wp-state-desc">Klik tombol "Simpan" di bar atas untuk menyimpan presentasi minggu ini agar bisa dibuka lagi nanti.</div>
                                </div>
                            </div>
                        `;
                            return;
                        }

                        body.innerHTML = list.map((item) => {
                            const isCur = activeSavedId && Number(activeSavedId) === Number(item.id);
                            return `
                            <div class="wp-archive-item ${isCur ? 'is-current' : ''}">
                                <div class="wp-archive-meta">
                                    <div class="wp-archive-title">${item.title}</div>
                                    <div class="wp-archive-sub">${item.week_label || ('Tahun ' + (item.year || '-'))} | Oleh: ${item.created_by_name} | Update: ${item.updated_at_formatted}</div>
                                </div>
                                <div class="wp-archive-actions">
                                    <button type="button" class="btn-studio btn-studio-primary" style="height:30px;font-size:11.5px;" data-load-archive="${item.id}">Buka</button>
                                    <button type="button" class="icon-btn-xs danger" data-del-archive="${item.id}" aria-label="Hapus arsip">
                                        <i class="mdi mdi-trash-can-outline" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                        }).join('');

                        body.querySelectorAll('[data-load-archive]').forEach((btn) => {
                            btn.addEventListener('click', () => loadFromArchive(btn.dataset.loadArchive));
                        });
                        body.querySelectorAll('[data-del-archive]').forEach((btn) => {
                            btn.addEventListener('click', () => deleteFromArchive(btn.dataset.delArchive));
                        });
                    } catch (err) {
                        body.innerHTML =
                            `<div class="wp-state wp-state-error"><div>Gagal memuat arsip: ${err.message || err}</div></div>`;
                    }
                }

                async function loadFromArchive(id) {
                    try {
                        const res = await fetch(ENDPOINTS.loadArchive + '/' + id, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        const json = await res.json();
                        if (!res.ok || !json.data || !json.data.deck_json) {
                            throw new Error('Data arsip tidak ditemukan.');
                        }
                        activeSavedId = json.data.id;
                        deck = json.data.deck_json;
                        deck.savedTitle = json.data.title;

                        if (json.data.year) {
                            document.getElementById('whYear').value = String(json.data.year);
                        }
                        if (json.data.update_date) {
                            document.getElementById('whUpdateDate').value = json.data.update_date;
                        }
                        window.WHWidgets.DataStore.invalidate();
                        await syncWeekOptionsFromApi();
                        if (json.data.week_start) {
                            const selWeek = document.getElementById('whWeek');
                            if (Array.from(selWeek.options).some((o) => o.value === json.data.week_start)) {
                                selWeek.value = json.data.week_start;
                            }
                        }

                        activeSlideIndex = 0;
                        saveDeck();
                        renderSlideList();
                        renderActiveSlide();
                        closeModal('modalArchiveDeck');
                        showToast('Arsip "' + json.data.title + '" berhasil dibuka.');
                    } catch (err) {
                        showToast('Gagal membuka arsip: ' + (err.message || err));
                    }
                }

                async function deleteFromArchive(id) {
                    if (!confirm('Hapus arsip presentasi weekly ini secara permanen?')) return;
                    try {
                        const res = await fetch(ENDPOINTS.deleteArchive + '/' + id, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN,
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });
                        if (!res.ok) throw new Error('Gagal menghapus arsip.');
                        if (Number(activeSavedId) === Number(id)) activeSavedId = null;
                        showToast('Arsip berhasil dihapus.');
                        openArchiveModal();
                    } catch (err) {
                        showToast('Gagal menghapus: ' + (err.message || err));
                    }
                }

                // ================= EXPORT PPTX =================
                async function handleExportPptx() {
                    const visibleEntries = deck.slides
                        .map((s, idx) => ({
                            slide: s,
                            idx
                        }))
                        .filter((x) => !x.slide.hidden);
                    if (!visibleEntries.length) {
                        showToast('Semua slide disembunyikan. Tampilkan minimal 1 slide untuk export PPTX.');
                        return;
                    }

                    const btn = document.getElementById('btnExportPptx');
                    const origHtml = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML =
                        '<span class="wp-spinner" style="width:14px;height:14px;border-width:2px;"></span> Membuat PPTX...';

                    const prevIdx = activeSlideIndex;
                    try {
                        const filter = getFilter();
                        const periodLabel = getPeriodLabel();
                        await window.WHPptxExporter.exportDeckToPptx({
                                deckTitle: 'Weekly_Warehouse_' + (filter.year || '') + '_' + (filter.weekStart ||
                                    'latest'),
                                periodLabel: periodLabel,
                                slides: visibleEntries.map((x) => x.slide)
                            },
                            async (exportIdx) => {
                                activeSlideIndex = visibleEntries[exportIdx].idx;
                                await renderActiveSlide();
                                await new Promise((r) => setTimeout(r, 320));
                            }
                        );
                        showToast('File PPTX tema WCO berhasil diunduh.');
                    } catch (err) {
                        showToast('Gagal export PPTX: ' + (err.message || err));
                    } finally {
                        activeSlideIndex = prevIdx;
                        await renderActiveSlide();
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                }

                async function handleExportPdf() {
                    const visibleEntries = (deck.slides || [])
                        .map((slide, idx) => ({
                            slide,
                            idx
                        }))
                        .filter((x) => !x.slide.hidden);
                    if (!visibleEntries.length) {
                        showToast('Semua slide disembunyikan. Tampilkan minimal 1 slide untuk export PDF.');
                        return;
                    }
                    if (typeof window.html2canvas !== 'function' || !window.jspdf || !window.jspdf.jsPDF) {
                        showToast('Library PDF (html2canvas / jsPDF) belum termuat. Periksa koneksi internet.');
                        return;
                    }

                    const btn = document.getElementById('btnExportPdf');
                    const origHtml = btn.innerHTML;
                    btn.disabled = true;
                    document.body.classList.add('pdf-exporting');

                    const prevIdx = activeSlideIndex;
                    try {
                        const pageW = 338.67;
                        const pageH = 190.5;
                        const pdf = new window.jspdf.jsPDF({
                            orientation: 'landscape',
                            unit: 'mm',
                            format: [pageW, pageH]
                        });

                        const frame = document.querySelector('#slideCanvasFrame') || document.querySelector(
                            '.slide-frame');
                        if (!frame) {
                            throw new Error('Elemen slide canvas tidak ditemukan.');
                        }

                        let pdfPageIdx = 0;
                        for (let i = 0; i < visibleEntries.length; i++) {
                            btn.innerHTML =
                                `<span class="wp-spinner" style="width:14px;height:14px;border-width:2px;"></span> PDF (${i + 1}/${visibleEntries.length})...`;
                            activeSlideIndex = visibleEntries[i].idx;
                            await renderActiveSlide();
                            await new Promise((r) => setTimeout(r, 420));

                            const slideObj = visibleEntries[i].slide;
                            const poWidget = (slideObj.widgets || []).find((w) => w.type === 'wsp_po_import_master_detail');
                            const poPayload = poWidget ? window.WHWidgets.renderedPayloads[poWidget.id] : null;
                            const poCount = (poPayload && poPayload.kind === 'po_import_master_detail' && Array.isArray(poPayload.items) && poPayload.items.length > 0)
                                ? poPayload.items.length
                                : 1;

                            for (let p = 0; p < poCount; p++) {
                                if (poWidget && poCount > 1) {
                                    btn.innerHTML =
                                        `<span class="wp-spinner" style="width:14px;height:14px;border-width:2px;"></span> PDF (${i + 1}/${visibleEntries.length} • Poin ${p + 1}/${poCount})...`;
                                    window.WHWidgets.setPoImportPoint(poWidget.id, p);
                                    await new Promise((r) => setTimeout(r, 220));
                                }

                                const canvas = await window.html2canvas(frame, {
                                    scale: 2,
                                    useCORS: true,
                                    allowTaint: true,
                                    backgroundColor: '#f4f3eb',
                                    logging: false
                                });

                                const imgData = canvas.toDataURL('image/jpeg', 0.92);
                                if (pdfPageIdx > 0) {
                                    pdf.addPage([pageW, pageH], 'landscape');
                                }
                                pdfPageIdx++;

                                const imgRatio = canvas.width / canvas.height;
                                const pageRatio = pageW / pageH;
                                let drawW = pageW;
                                let drawH = pageH;
                                if (imgRatio > pageRatio) {
                                    drawH = pageW / imgRatio;
                                } else {
                                    drawW = pageH * imgRatio;
                                }
                                const offsetX = (pageW - drawW) / 2;
                                const offsetY = (pageH - drawH) / 2;
                                pdf.addImage(imgData, 'JPEG', offsetX, offsetY, drawW, drawH);
                            }
                        }

                        const filter = getFilter();
                        const fname = 'Weekly_Warehouse_' + (filter.year || '') + '_' + (filter.weekStart || 'latest') +
                            '.pdf';
                        pdf.save(fname);
                        showToast('File PDF berhasil diunduh.');
                    } catch (err) {
                        showToast('Gagal export PDF: ' + (err.message || err));
                    } finally {
                        document.body.classList.remove('pdf-exporting');
                        activeSlideIndex = prevIdx;
                        await renderActiveSlide();
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                }

                // ================= WIRE EVENTS =================
                async function init() {
                    deck = loadDeck();
                    renderWidgetLibrary('');
                    renderSlideList();

                    await syncWeekOptionsFromApi();
                    renderActiveSlide();

                    document.querySelectorAll('.rail-tab').forEach((tab) => {
                        tab.addEventListener('click', () => {
                            document.querySelectorAll('.rail-tab').forEach((t) => {
                                t.classList.remove('active');
                                t.setAttribute('aria-selected', 'false');
                            });
                            document.querySelectorAll('.rail-pane').forEach((p) => p.classList.remove(
                                'active'));
                            tab.classList.add('active');
                            tab.setAttribute('aria-selected', 'true');
                            document.getElementById('pane-' + tab.dataset.tab).classList.add('active');
                        });
                    });

                    document.getElementById('widgetSearch').addEventListener('input', (e) => {
                        renderWidgetLibrary(e.target.value);
                    });

                    document.getElementById('btnAddContentSlide').addEventListener('click', () => addSlide('content'));
                    document.getElementById('btnAddDividerSlide').addEventListener('click', () => addSlide('divider'));
                    document.getElementById('btnAddCoverSlide').addEventListener('click', () => addSlide('cover'));

                    document.getElementById('btnPrevSlide').addEventListener('click', () => selectSlide(
                        activeSlideIndex - 1));
                    document.getElementById('btnNextSlide').addEventListener('click', () => selectSlide(
                        activeSlideIndex + 1));
                    document.getElementById('btnPresPrev').addEventListener('click', () => navigatePresent(-1));
                    document.getElementById('btnPresNext').addEventListener('click', () => navigatePresent(1));

                    document.getElementById('btnToggleHideCurrent').addEventListener('click', () => toggleHideSlide(
                        activeSlideIndex));
                    document.getElementById('btnDuplicateCurrent').addEventListener('click', () => duplicateSlide(
                        activeSlideIndex));
                    document.getElementById('btnResetDeck').addEventListener('click', () => {
                        if (!confirm('Reset seluruh slide kembali ke template standar Weekly Warehouse?'))
                            return;
                        deck = buildDefaultWarehouseDeck();
                        activeSlideIndex = 0;
                        saveDeck();
                        renderSlideList();
                        renderActiveSlide();
                        showToast('Deck direset ke template standar.');
                    });

                    document.getElementById('btnAutoDeck').addEventListener('click', () => {
                        deck = buildDefaultWarehouseDeck();
                        activeSlideIndex = 0;
                        window.WHWidgets.DataStore.invalidate();
                        saveDeck();
                        renderSlideList();
                        renderActiveSlide();
                        showToast('22 slide Weekly Warehouse otomatis dimuat dari data live.');
                    });

                    document.getElementById('whYear').addEventListener('change', async () => {
                        document.getElementById('whWeek').value = '';
                        window.WHWidgets.DataStore.invalidate();
                        await syncWeekOptionsFromApi();
                        renderActiveSlide();
                    });

                    ['whWeek', 'whUpdateDate'].forEach((id) => {
                        document.getElementById(id).addEventListener('change', () => {
                            window.WHWidgets.DataStore.invalidate();
                            renderActiveSlide();
                        });
                    });

                    document.getElementById('btnReloadData').addEventListener('click', async () => {
                        window.WHWidgets.DataStore.invalidate();
                        await syncWeekOptionsFromApi();
                        renderActiveSlide();
                        showToast('Data dashboard diperbarui.');
                    });

                    document.getElementById('btnPresent').addEventListener('click', enterPresentMode);
                    document.getElementById('btnPresExit').addEventListener('click', exitPresentMode);
                    document.getElementById('btnExportPptx').addEventListener('click', handleExportPptx);
                    document.getElementById('btnExportPdf').addEventListener('click', handleExportPdf);
                    document.getElementById('btnOpenSave').addEventListener('click', openSaveModal);
                    document.getElementById('btnOpenArchive').addEventListener('click', openArchiveModal);
                    document.getElementById('btnConfirmSave').addEventListener('click', () => performSaveToDb(false));
                    document.getElementById('btnSaveAsNew').addEventListener('click', () => performSaveToDb(true));

                    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
                        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
                    });
                    document.querySelectorAll('.wp-modal-backdrop').forEach((bd) => {
                        bd.addEventListener('click', (e) => {
                            if (e.target === bd) closeModal(bd.id);
                        });
                    });

                    const btnRail = document.getElementById('btnToggleRail');
                    const rail = document.getElementById('studioRail');
                    btnRail.addEventListener('click', () => {
                        const isOpen = rail.classList.toggle('open');
                        btnRail.setAttribute('aria-expanded', String(isOpen));
                    });

                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') {
                            closeModal('modalSaveDeck');
                            closeModal('modalArchiveDeck');
                            if (isPresenting) exitPresentMode();
                            if (rail.classList.contains('open')) {
                                rail.classList.remove('open');
                                btnRail.setAttribute('aria-expanded', 'false');
                            }
                            return;
                        }
                        if ((e.key === 'f' || e.key === 'F') && !e.ctrlKey && !e.altKey && !e.metaKey) {
                            const tgt = e.target;
                            if (tgt && (['INPUT', 'TEXTAREA', 'SELECT'].includes(tgt.tagName) || tgt
                                    .isContentEditable)) {
                                return;
                            }
                            if (document.querySelector('.wp-modal.open')) {
                                return;
                            }
                            e.preventDefault();
                            if (isPresenting) {
                                exitPresentMode();
                            } else {
                                enterPresentMode();
                            }
                            return;
                        }
                        if (isPresenting) {
                            if (e.key === 'ArrowRight' || e.key === 'ArrowDown' || e.key === 'PageDown' || e
                                .key === ' ') {
                                e.preventDefault();
                                navigatePresent(1);
                            } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp' || e.key === 'PageUp') {
                                e.preventDefault();
                                navigatePresent(-1);
                            }
                            return;
                        }

                        if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                            const tgt = e.target;
                            if (tgt && (['INPUT', 'TEXTAREA', 'SELECT'].includes(tgt.tagName) || tgt
                                    .isContentEditable)) {
                                return;
                            }
                            if (document.querySelector('.wp-modal.open')) {
                                return;
                            }
                            const delta = e.key === 'ArrowRight' ? 1 : -1;
                            if (stepActiveSlidePoImport(delta)) {
                                e.preventDefault();
                            }
                            return;
                        }

                        if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                            const tgt = e.target;
                            if (tgt && (['INPUT', 'TEXTAREA', 'SELECT'].includes(tgt.tagName) || tgt
                                    .isContentEditable)) {
                                return;
                            }
                            if (document.querySelector('.wp-modal.open')) {
                                return;
                            }
                            e.preventDefault();
                            const total = (deck && Array.isArray(deck.slides)) ? deck.slides.length : 0;
                            if (total <= 1) return;
                            const delta = e.key === 'ArrowDown' ? 1 : -1;
                            const nextIdx = Math.max(0, Math.min(total - 1, activeSlideIndex + delta));
                            if (nextIdx !== activeSlideIndex) {
                                selectSlide(nextIdx);
                                const activeCard = document.querySelector('.slide-thumb-card.active');
                                if (activeCard) {
                                    activeCard.scrollIntoView({
                                        block: 'nearest',
                                        behavior: 'smooth'
                                    });
                                }
                            }
                        }
                    });

                    document.addEventListener('fullscreenchange', () => {
                        if (!document.fullscreenElement && isPresenting) {
                            exitPresentMode();
                        }
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', init);
                } else {
                    init();
                }
            })();
        </script>
    </body>

</html>
