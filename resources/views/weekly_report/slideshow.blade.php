<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Weekly Report Slideshow — Warehouse Dept PT. BAS</title>
        <link href="{{ asset('material/assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
        <link href="{{ asset('material/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
        <link rel="shortcut icon" href="{{ asset('assets/images/logo/logo-no-teks.png') }}">
        <style>
            :root {
                --bas-red: #990000;
                --bas-red-bright: #b80000;
                --bas-cream: #f4f3eb;
                --bas-green: #69a64d;
                --bas-gap-red: #ea4335;
                --bas-blue: #3b82f6;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                padding: 0;
                /* background: #14171f; */
                font-family: 'Calibri', 'Segoe UI', Arial, sans-serif;
                overflow-x: hidden;
                color: #1f2937;
            }

            /* Top Control Bar */
            .presenter-toolbar {
                background: #1f2430;
                color: #fff;
                padding: 8px 18px;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
                position: sticky;
                top: 0;
                z-index: 100;
            }

            body.is-fullscreen .presenter-toolbar {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                opacity: 0;
                transition: opacity 0.25s ease;
            }

            body.is-fullscreen .presenter-toolbar:hover {
                opacity: 1;
            }

            /* Stage 16:9 */
            .slide-stage {
                width: 100vw;
                min-height: calc(100vh - 54px);
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
            }

            body.is-fullscreen .slide-stage {
                min-height: 100vh;
                padding: 0;
            }

            .slide-frame {
                width: min(1320px, 98vw);
                aspect-ratio: 16 / 9;
                background: var(--bas-cream);
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.55);
                position: relative;
                overflow: hidden;
                display: none;
                flex-direction: column;
            }

            body.is-fullscreen .slide-frame {
                width: min(100vw, calc(100vh * 16 / 9));
                height: min(100vh, calc(100vw * 9 / 16));
                box-shadow: none;
            }

            .slide-frame.active {
                display: flex;
                animation: slideFade 0.28s ease;
            }

            @keyframes slideFade {
                from {
                    opacity: 0;
                    transform: translateY(6px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            /* SLIDE 1: COVER */
            .cover-top {
                background: #ffffff;
                height: 22%;
                padding: 20px 44px;
                display: flex;
                align-items: center;
            }

            .cover-top img {
                height: 68px;
                object-fit: contain;
            }

            .cover-body {
                background: var(--bas-red);
                color: #ffffff;
                flex: 1;
                padding: 56px 64px 40px 64px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }

            .cover-title {
                font-size: 60px;
                font-weight: 700;
                letter-spacing: 1px;
                margin-bottom: 10px;
            }

            .cover-subtitle {
                font-size: 24px;
                font-weight: 400;
                opacity: 0.95;
                margin-bottom: 36px;
            }

            .cover-meta {
                font-size: clamp(16px, 1.6vw, 22px);
                line-height: 1.8;
            }

            .cover-presenter {
                font-size: 14px;
                line-height: 1.6;
                opacity: 0.9;
            }

            /* SLIDE HEADER (Slide 2 & 3) */
            .slide-header {
                display: flex;
                align-items: stretch;
                height: 76px;
                background: #ffffff;
                position: relative;
            }

            .slide-logo-box {
                padding: 10px 24px 10px 28px;
                display: flex;
                align-items: center;
                background: #ffffff;
                z-index: 2;
            }

            .slide-logo-box img {
                height: 52px;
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
            }

            .slide-red-banner.short-banner {
                flex: 0 0 54%;
            }

            .slide-red-banner h2 {
                font-size: clamp(18px, 1.9vw, 25px);
                font-weight: 700;
                margin: 0;
                line-height: 1.2;
                color: #fff;
            }

            .slide-red-banner .update-text {
                font-size: clamp(12px, 1.1vw, 15px);
                font-weight: 600;
                opacity: 0.95;
                margin-top: 2px;
            }

            .slide-footer-bar {
                height: 10px;
                display: flex;
                margin-top: auto;
            }

            .slide-footer-bar .bar-red {
                width: 82%;
                background: var(--bas-red-bright);
            }

            .slide-footer-bar .bar-grey {
                width: 18%;
                background: #6b7280;
            }

            /* SLIDE 2 BODY */
            .s2-body {
                flex: 1;
                padding: 14px 28px 14px 28px;
                display: flex;
                flex-direction: column;
                gap: 12px;
                min-height: 0;
                overflow: hidden;
            }

            .s2-top-grid {
                display: grid;
                grid-template-columns: 1fr 270px;
                gap: 18px;
                align-items: stretch;
                flex-shrink: 0;
            }

            .kpi-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 10px 14px;
            }

            .kpi-card {
                background: #ffffff;
                border-radius: 10px;
                display: flex;
                align-items: stretch;
                overflow: hidden;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
                min-height: 66px;
            }

            .kpi-icon {
                width: 58px;
                background: #e5e7eb;
                display: flex;
                align-items: center;
                justify-content: center;
                color: var(--bas-red-bright);
                font-size: 26px;
                flex-shrink: 0;
            }

            .kpi-content {
                flex: 1;
                padding: 6px 12px;
                display: flex;
                flex-direction: column;
                justify-content: center;
            }

            .kpi-label {
                font-size: 12.5px;
                font-weight: 700;
                color: #111827;
                border-bottom: 1.5px solid #111827;
                padding-bottom: 2px;
                margin-bottom: 3px;
            }

            .kpi-value {
                font-size: clamp(14px, 1.35vw, 18px);
                font-weight: 800;
                color: #111827;
            }

            .kpi-value.negative {
                color: #dc2626;
            }

            .kpi-value.positive {
                color: #15803d;
            }

            .s2-donut-card {
                background: #ffffff;
                border-radius: 10px;
                padding: 8px 10px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 4px;
                overflow: hidden;
            }

            .s2-table-wrap {
                flex: 1;
                min-height: 0;
                background: #ffffff;
                border-radius: 8px;
                padding: 6px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
                overflow-y: auto;
            }

            .s2-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 14px;
                background: #ffffff;
            }

            .s2-table th {
                background: #e5e7eb;
                color: #111827;
                font-weight: 700;
                border: 1px solid #4b5563;
                padding: 5px 7px;
                text-align: left;
                line-height: 1.2;
            }

            .s2-table td {
                border: 1px solid #9ca3af;
                padding: 3px 7px;
                color: #111827;
            }

            .s2-table td.num {
                text-align: right;
                font-variant-numeric: tabular-nums;
            }

            /* SLIDE 3 BODY */
            .s3-body {
                flex: 1;
                padding: 16px 28px 16px 28px;
                display: flex;
                flex-direction: column;
                gap: 14px;
                min-height: 0;
                overflow: hidden;
            }

            .s3-charts {
                flex: 1;
                display: grid;
                grid-template-columns: 1.08fr 1fr;
                gap: 16px;
                min-height: 0;
            }

            .chart-panel {
                background: #ffffff;
                border-radius: 10px;
                padding: 12px 14px 8px 14px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.07);
                display: flex;
                flex-direction: column;
                min-height: 0;
                overflow: hidden;
            }

            .chart-panel-title {
                font-size: 14.5px;
                font-weight: 700;
                color: #374151;
                margin-bottom: 6px;
                flex-shrink: 0;
            }

            .chart-canvas-box {
                flex: 1;
                min-height: 0;
                position: relative;
            }

            .s3-bottom {
                display: grid;
                grid-template-columns: 3.1fr 1.2fr;
                gap: 14px;
                flex-shrink: 0;
            }

            .s3-stat-card {
                background: #ffffff;
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.07);
            }

            .s3-stat-table {
                width: 100%;
                height: 100%;
                border-collapse: collapse;
                font-size: 14px;
                background: #ffffff;
            }

            .s3-stat-table td,
            .s3-stat-table th {
                border: 1px solid #e5e7eb;
                padding: 6px 10px;
            }

            .s3-stat-table th {
                background: #f3f4f6;
            }

            .s3-stat-table .val {
                text-align: right;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
            }

            .diff-arrow-up {
                display: inline-block;
                background: #2563eb;
                color: #fff;
                border-radius: 3px;
                padding: 0 4px;
                font-size: 11px;
                margin-left: 3px;
            }

            .diff-arrow-down {
                display: inline-block;
                background: #dc2626;
                color: #fff;
                border-radius: 3px;
                padding: 0 4px;
                font-size: 11px;
                margin-left: 3px;
            }

            /* === SLIDE 4: PLAN VS ACTUAL === */
            .s4-body {
                flex: 1;
                padding: 12px 26px 8px;
                display: flex;
                flex-direction: column;
                gap: 10px;
                min-height: 0;
            }

            .s4-top-grid {
                display: grid;
                grid-template-columns: 1fr 270px;
                gap: 14px;
                flex: 1;
                min-height: 230px;
            }

            .s4-summary-stack {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            .s4-week-card {
                background: #f3f4f6;
                border: 1px solid #d1d5db;
                border-radius: 6px;
                overflow: hidden;
            }

            .s4-week-title {
                background: #e5e7eb;
                font-size: 13px;
                font-weight: 800;
                text-align: center;
                padding: 4px 8px;
                color: #111827;
                border-bottom: 1px solid #d1d5db;
            }

            .s4-week-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 14px;
            }

            .s4-week-table td {
                padding: 4px 10px;
                color: #111827;
                border-bottom: 1px solid #e5e7eb;
            }

            .s4-week-table tr:last-child td {
                border-bottom: none;
            }

            .s4-week-table .val {
                text-align: right;
                font-weight: 800;
                font-variant-numeric: tabular-nums;
            }

            .s4-avg-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 14px;
                background: #ffffff;
                border: 1px solid #d1d5db;
            }

            .s4-avg-table td {
                padding: 4px 8px;
                border: 1px solid #d1d5db;
                color: #111827;
            }

            .s4-avg-table .val {
                text-align: right;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
            }

            .s4-table-wrap {
                overflow: auto;
                border: 1px solid #d1d5db;
                border-radius: 4px;
                background: #ffffff;
            }

            .s4-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 14px;
            }

            .s4-table thead th {
                background: #f3f4f6;
                color: #111827;
                font-weight: 800;
                text-align: center;
                padding: 4px 7px;
                border: 1px solid #d1d5db;
                white-space: nowrap;
            }

            .s4-table tbody td {
                padding: 4px 8px;
                border: 1px solid #e5e7eb;
                color: #111827;
                font-variant-numeric: tabular-nums;
            }

            .s4-table tbody td.num {
                text-align: right;
            }

            .s4-table tbody td.pct-good {
                background: #bbf7d0;
                color: #166534;
                font-weight: 700;
                text-align: right;
            }

            .s4-table tbody td.pct-bad {
                background: #fecaca;
                color: #991b1b;
                font-weight: 700;
                text-align: right;
            }

            /* === SLIDE 5 & 6 === */
            .s5-body {
                flex: 1;
                padding: 14px 26px 12px;
                display: flex;
                flex-direction: column;
                min-height: 0;
            }

            .s5-grid {
                display: grid;
                grid-template-columns: 1fr 290px;
                gap: 14px;
                flex: 1;
                min-height: 0;
            }

            .s5-chart-card {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                padding: 12px 14px 16px;
                display: flex;
                flex-direction: column;
                height: 100%;
                min-height: 0;
            }

            .s5-chart-card .chart-canvas-box {
                flex: 1;
                min-height: 0;
                width: 100%;
            }

            .s5-chart-title {
                font-size: 16px;
                font-weight: 700;
                color: #374151;
                margin-bottom: 6px;
            }

            .s5-side {
                display: flex;
                flex-direction: column;
                gap: 8px;
                min-height: 0;
            }

            .s5-kpi-card {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 6px;
                padding: 10px 14px;
            }

            .s5-kpi-sub {
                font-size: 14px;
                color: #6b7280;
                font-weight: 600;
            }

            .s5-kpi-main {
                font-size: 32px;
                font-weight: 800;
                color: #111827;
                line-height: 1.1;
                margin: 2px 0;
                font-variant-numeric: tabular-nums;
            }

            .s5-kpi-diff {
                font-size: 13px;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
            }

            .s5-detail-card {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 6px;
                padding: 8px 12px;
                font-size: 14px;
                line-height: 1.45;
                color: #111827;
            }

            .s5-table-card {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 6px;
                overflow-y: auto;
                flex: 1;
                display: flex;
                flex-direction: column;
                min-height: 0;
            }

            .s5-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 14px;
            }

            .s5-table thead th {
                background: #dbeafe;
                color: #111827;
                font-weight: 700;
                padding: 5px 10px;
                border-bottom: 1px solid #cbd5e1;
            }

            .s5-table tbody td {
                padding: 4px 10px;
                border-bottom: 1px solid #e5e7eb;
                color: #111827;
                font-variant-numeric: tabular-nums;
            }

            .s5-table tbody tr.is-highlight td:last-child {
                background: #bbf7d0;
                font-weight: 700;
            }

            /* === SLIDE 7: % OVERTIME WAREHOUSE === */
            .s7-grid {
                display: flex;
                flex-direction: column;
                gap: 12px;
                flex: 1;
                min-height: 0;
            }

            .s7-grid .s5-chart-card {
                flex: 1;
                min-height: 0;
            }

            .s7-detail-box {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                padding: 10px 18px;
                color: #111827;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                flex-wrap: wrap;
            }

            .s7-detail-title {
                font-size: 15px;
                font-weight: 800;
                margin-bottom: 0;
                color: #111827;
                white-space: nowrap;
            }

            .s7-detail-items {
                display: flex;
                align-items: center;
                gap: 28px;
                flex-wrap: wrap;
            }

            .s7-detail-item {
                font-size: 15px;
                font-weight: 700;
                margin-bottom: 0;
                color: #111827;
                font-variant-numeric: tabular-nums;
            }

            /* === SLIDE 8: FACTORY STAY DURATION === */
            .s8-body {
                flex: 1;
                padding: 10px 24px 10px;
                display: flex;
                flex-direction: column;
                gap: 10px;
                min-height: 0;
            }

            .s8-kpi-row {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 10px;
            }

            .s8-kpi-card {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                padding: 8px 12px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }

            .s8-kpi-label {
                font-size: 10.5px;
                font-weight: 800;
                text-transform: uppercase;
                color: #4b5563;
                letter-spacing: 0.2px;
                line-height: 1.25;
            }

            .s8-kpi-val {
                font-size: 24px;
                font-weight: 800;
                color: #111827;
                line-height: 1.15;
                margin: 2px 0;
                font-variant-numeric: tabular-nums;
            }

            .s8-kpi-sub {
                font-size: 11px;
                font-weight: 600;
                color: #6b7280;
            }

            .s8-charts-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                grid-template-rows: 1fr 1fr;
                gap: 10px;
                flex: 1;
                min-height: 0;
            }

            .s8-chart-card {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                padding: 8px 12px 16px;
                display: flex;
                flex-direction: column;
                min-height: 0;
            }

            .s8-chart-card .chart-canvas-box {
                flex: 1;
                min-height: 0;
                width: 100%;
            }

            .s8-chart-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 4px;
            }

            .s8-chart-title {
                font-size: 12px;
                font-weight: 800;
                color: #111827;
                text-transform: uppercase;
            }

            .s8-chart-badge {
                font-size: 10.5px;
                font-weight: 700;
                padding: 2px 8px;
                border-radius: 4px;
                background: #eff6ff;
                color: #1d4ed8;
                border: 1px solid #bfdbfe;
                white-space: nowrap;
            }

            /* === SLIDE 9: WPM WAREHOUSE CAPACITY === */
            .s9-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 16px;
                flex: 1;
                min-height: 0;
            }

            .s9-col {
                display: flex;
                flex-direction: column;
                gap: 10px;
                min-height: 0;
            }

            .s9-col .s5-chart-card {
                flex: 1;
                min-height: 0;
            }

            .s9-table-wrap {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 6px;
                overflow: hidden;
            }

            .s9-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 13px;
            }

            .s9-table thead th {
                background: #4f81bd;
                color: #ffffff;
                font-weight: 700;
                padding: 6px 10px;
                border: 1px solid #d1d5db;
                text-align: center;
            }

            .s9-table tbody td,
            .s9-table tfoot td {
                padding: 5px 10px;
                border: 1px solid #d1d5db;
                color: #111827;
                font-variant-numeric: tabular-nums;
            }

            .s9-table td.diff-ok {
                background: #dcfce7;
                color: #15803d;
                font-weight: 700;
                text-align: right;
            }

            .s9-table td.pct-ok {
                background: #dcfce7;
                color: #15803d;
                font-weight: 800;
                text-align: right;
            }

            .s9-table td.pct-warn {
                background: #fee2e2;
                color: #dc2626;
                font-weight: 800;
                text-align: right;
            }

            .s9-note-box {
                background: #ffffff;
                border: 1px solid #d1d5db;
                border-radius: 6px;
                padding: 12px 16px;
                font-size: 14px;
                font-weight: 700;
                color: #111827;
            }

            /* === SLIDES 10-13: WRM === */
            .s10-table-wrap {
                background: #ffffff;
                border: 1px solid #6b7280;
                overflow: auto;
                flex: 1;
                min-height: 0;
            }

            .s10-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 11.5px;
            }

            .s10-table thead th {
                background: #b91c1c;
                color: #ffffff;
                font-weight: 700;
                padding: 5px 8px;
                border: 1px solid #374151;
                white-space: nowrap;
            }

            .s10-table tbody td,
            .s10-table tfoot td {
                padding: 2.5px 8px;
                border: 1px solid #374151;
                color: #111827;
                font-variant-numeric: tabular-nums;
            }

            .s10-row-unusable td { background: #e06666; font-weight: 700; }
            .s10-row-pas td { background: #b6d7a8; font-weight: 700; }
            .s10-row-unused td { background: #ffff00; font-weight: 700; }
            .s10-pct-hi { background: #ffff00 !important; font-weight: 800; }

            .s11-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12px;
                flex: 1;
                min-height: 0;
            }

            .s11-col {
                display: flex;
                flex-direction: column;
                gap: 10px;
                min-height: 0;
            }

            .s11-col .s5-chart-card {
                flex: 1;
                min-height: 0;
            }

            .s11-highlight {
                background: #f3f4f6;
                border: 1.5px solid #2563eb;
                padding: 10px 14px;
                color: #111827;
                font-size: 13px;
            }

            .s12-highlight {
                background: #4f81bd;
                border: 1.5px solid #1e3a8a;
                padding: 10px 14px;
                color: #ffffff;
                font-size: 13px;
            }

            .s13-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 14px;
                flex: 1;
                min-height: 0;
            }

            /* Slide 14: WRM Data Susut Gula */
            .s14-grid {
                display: grid;
                grid-template-columns: 1.05fr 1.25fr;
                gap: 14px;
                flex: 1;
                height: 100%;
                min-height: 0;
            }

            .s14-grid > .s11-col {
                min-height: 0;
            }

            .s14-grid > .s11-col > .s5-chart-card {
                min-height: 0;
                padding-bottom: 14px;
            }

            .s14-table-wrap {
                background: #ffffff;
                border: 1px solid #9ca3af;
                padding: 0;
                overflow: auto;
            }

            .s14-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 12.5px;
                color: #111827;
            }

            .s14-table th,
            .s14-table td {
                border: 1px solid #9ca3af;
                padding: 5px 8px;
                line-height: 1.25;
            }

            .s14-table thead th {
                background: #e5e7eb;
                font-weight: 700;
            }

            .s14-row-spacer td {
                background: #d1d5db;
                height: 22px;
            }

            .s14-cell-yellow {
                background: #ffff00;
                font-weight: 700;
            }

            /* Slide 15: WLQ Glukosa & Fruktosa */
            .s15-grid {
                display: grid;
                grid-template-columns: 1fr 1fr 0.85fr;
                grid-template-rows: 1fr 1fr;
                gap: 12px;
                flex: 1;
                height: 100%;
                min-height: 0;
            }

            .s15-grid > .s5-chart-card {
                min-height: 0;
                padding-bottom: 14px;
            }

            .s15-right-col {
                grid-row: 1 / span 2;
                grid-column: 3;
                display: flex;
                flex-direction: column;
                gap: 10px;
                min-height: 0;
            }

            .s15-tank-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 11.5px;
                background: #ffffff;
                color: #111827;
                border: 1px solid #d1d5db;
            }

            .s15-tank-table th,
            .s15-tank-table td {
                padding: 5px 7px;
                border: 1px solid #e5e7eb;
                line-height: 1.2;
            }

            .s15-hdr-gluk {
                background: #1d70b8;
                color: #ffffff;
                text-align: center;
                font-weight: 700;
            }

            .s15-hdr-fruk {
                background: #ffff00;
                color: #111827;
                text-align: center;
                font-weight: 700;
            }

            .s15-row-diff td:not(:first-child) {
                background: #70ad47;
                color: #111827;
                font-weight: 700;
            }

            .s15-selisih-box {
                background: #f59e0b;
                color: #111827;
                font-weight: 700;
                font-size: 12px;
                padding: 7px 10px;
                display: grid;
                grid-template-columns: 1.2fr 1fr 1fr;
                align-items: center;
                gap: 4px;
            }

            .s15-note-box {
                background: #c6e0b4;
                border: 1.5px solid #1e3a8a;
                padding: 12px 14px;
                color: #111827;
                flex: 1;
                font-size: 13px;
            }

            /* Slide 16: WSP Stock Batubara */
            .s16-layout {
                display: flex;
                flex-direction: column;
                gap: 14px;
                flex: 1;
                height: 100%;
                min-height: 0;
            }

            .s16-charts-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 14px;
                flex: 1;
                min-height: 0;
            }

            .s16-charts-row > .s5-chart-card {
                min-height: 0;
                padding-bottom: 10px;
            }

            .s16-summary-table {
                width: 360px;
                border-collapse: collapse;
                background: #ffffff;
                font-size: 13px;
                color: #111827;
            }

            .s16-summary-table td {
                border: 1px solid #9ca3af;
                padding: 5px 10px;
            }

            /* Slide 18: WSP Outstanding PO Import (Master-Detail) */
            .s18-layout {
                display: flex;
                flex-direction: column;
                gap: 14px;
                flex: 1;
                height: 100%;
                min-height: 0;
            }

            .s18-table-wrap {
                max-height: 255px;
                overflow-y: auto;
                border: 1px solid #1f2937;
                background: #ffffff;
            }

            .s18-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 13px;
                color: #111827;
            }

            .s18-table thead th {
                background: #5b9bd5;
                color: #111827;
                font-weight: 700;
                border: 1px solid #1f2937;
                padding: 6px 10px;
                text-align: center;
                position: sticky;
                top: 0;
                z-index: 2;
            }

            .s18-table tbody tr {
                transition: background-color 0.12s ease;
            }

            .s18-table tbody tr.active-point {
                background: #fff2cc !important;
                font-weight: 600;
            }

            .s18-table tbody td {
                border: 1px solid #1f2937;
                padding: 5px 10px;
                vertical-align: middle;
            }

            .s18-detail-shell {
                display: flex;
                align-items: center;
                gap: 12px;
                flex: 1;
                min-height: 0;
            }

            .s18-arrow-btn {
                width: 38px;
                height: 38px;
                border-radius: 50%;
                border: 1px solid #cbd5e1;
                background: #ffffff;
                color: #1f2937;
                font-size: 22px;
                font-weight: 700;
                line-height: 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
                cursor: pointer;
                flex-shrink: 0;
                transition: all 0.15s ease;
            }

            .s18-arrow-btn:hover:not(:disabled) {
                background: #990000;
                border-color: #990000;
                color: #ffffff;
            }

            .s18-arrow-btn:disabled {
                opacity: 0.35;
                cursor: not-allowed;
            }

            .s18-point-pill {
                display: inline-block;
                padding: 2px 9px;
                border-radius: 999px;
                background: #e2e8f0;
                color: #1e293b;
                font-size: 11px;
                font-weight: 700;
            }

            .s18-detail-grid {
                display: grid;
                grid-template-columns: 1fr 1.15fr;
                gap: 20px;
                align-items: start;
                flex: 1;
                min-height: 0;
            }

            .s18-note-box {
                display: flex;
                flex-direction: column;
                justify-content: flex-start;
                height: 100%;
                min-height: 220px;
                padding: 4px 6px;
                color: #111827;
            }

            .s18-note-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 8px;
            }

            .s18-note-title {
                font-size: 16px;
                font-weight: 800;
                color: #111827;
                margin-bottom: 0;
            }

            .s18-note-text {
                font-size: 15px;
                line-height: 1.5;
                white-space: pre-line;
                color: #111827;
            }

            .s18-point-nav {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                margin-top: 12px;
            }

            .s18-img-box {
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                padding: 6px;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 220px;
                max-height: 280px;
                overflow: hidden;
            }

            .s18-img-box img {
                max-width: 100%;
                max-height: 266px;
                object-fit: contain;
                cursor: zoom-in;
            }

            .s18-lightbox {
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, 0.85);
                z-index: 9999;
                display: none;
                align-items: center;
                justify-content: center;
                padding: 24px;
            }

            .s18-lightbox.show {
                display: flex;
            }

            .s18-lightbox img {
                max-width: 94vw;
                max-height: 90vh;
                border-radius: 8px;
                background: #fff;
                box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
            }

            /* Slide 19: (WCP) - Warehouse Co-Product */
            .s19-grid {
                display: grid;
                grid-template-columns: 1fr 1fr 1.15fr;
                gap: 20px;
                flex: 1;
                min-height: 0;
                align-items: stretch;
            }

            .s19-photo-col {
                display: flex;
                flex-direction: column;
                align-items: center;
                min-height: 0;
            }

            .s19-photo-frame {
                width: 100%;
                flex: 1;
                min-height: 0;
                border: 1px solid #9ca3af;
                background: #ffffff;
                padding: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
            }

            .s19-photo-frame img {
                max-width: 100%;
                max-height: 100%;
                object-fit: contain;
                cursor: zoom-in;
            }

            .s19-photo-cap {
                margin-top: 8px;
                font-size: 16px;
                font-weight: 600;
                color: #111827;
            }

            .s19-text-col {
                display: flex;
                flex-direction: column;
                gap: 12px;
                min-height: 0;
                color: #111827;
            }

            .s19-title-box {
                background: #ffffff;
                padding: 8px 14px;
                font-size: 16px;
                font-weight: 800;
                color: #111827;
                border-radius: 3px;
            }

            .s19-body-text {
                font-size: 15px;
                line-height: 1.55;
                white-space: pre-line;
                padding: 0 6px;
                overflow-y: auto;
            }

            /* Slide 20: Cost Ratio Warehouse */
            .s20-wrap {
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: center;
                padding: 6px 26px;
            }

            .s20-table {
                width: 100%;
                border-collapse: collapse;
                background: transparent;
                font-size: 13.5px;
                color: #111827;
            }

            .s20-table th,
            .s20-table td {
                border: 1px solid #1f2937;
                padding: 5px 10px;
            }

            .s20-table th {
                font-weight: 600;
                text-align: center;
            }

            .s20-table .s20-top-head {
                font-weight: 800;
                font-size: 14px;
                text-align: center;
                padding: 6px 10px;
            }

            .s20-ratio-box {
                border: 3px solid #dc2626 !important;
                font-weight: 700;
                text-align: right;
            }

            /* Slide 21: Improvement */
            .s21-title {
                font-size: 17px;
                font-weight: 800;
                color: #111827;
                text-decoration: underline;
                margin-bottom: 12px;
            }

            .s21-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 28px;
                flex: 1;
                min-height: 0;
            }

            .s21-col {
                display: flex;
                flex-direction: column;
                gap: 10px;
                min-height: 0;
            }

            .s21-img-wrap {
                width: 100%;
                height: 245px;
                background: #0f172a;
                border: 1px solid #334155;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
            }

            .s21-img-wrap img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                cursor: zoom-in;
            }

            .s21-subhead {
                font-size: 14px;
                font-weight: 800;
                color: #111827;
                margin-bottom: 4px;
            }

            .s21-desc {
                font-size: 13px;
                line-height: 1.45;
                white-space: pre-line;
                color: #111827;
            }

            /* Slide 22: Closing Slide (THE END) */
            #slide22.slide-frame {
                background: #990000;
            }

            .s22-top {
                background: #ffffff;
                height: 22%;
                min-height: 118px;
                padding: 20px 44px;
                display: flex;
                align-items: center;
            }

            .s22-top img {
                height: 64px;
                width: auto;
                object-fit: contain;
            }

            .s22-body {
                background: #990000;
                color: #ffffff;
                flex: 1;
                padding: 46px 64px 36px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }

            .s22-center {
                display: flex;
                align-items: center;
                gap: 32px;
                margin-top: 38px;
            }

            .s22-end-title {
                font-size: 56px;
                font-weight: 800;
                letter-spacing: 1px;
                line-height: 1.05;
                margin: 0 0 8px;
            }

            .s22-thanks {
                font-size: 22px;
                font-weight: 400;
                margin: 0;
            }

            .s22-divider {
                width: 3px;
                height: 110px;
                background: #ffffff;
                flex-shrink: 0;
            }

            .s22-quote {
                font-size: 18px;
                line-height: 1.5;
                max-width: 520px;
                position: relative;
                padding: 0 26px;
            }

            .s22-presenter {
                font-size: 14px;
                line-height: 1.6;
            }

            /* Slide Manager Modal (Hide / Show Slides) */
            .slide-mgr-backdrop {
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, 0.72);
                z-index: 9998;
                display: none;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }

            .slide-mgr-backdrop.show {
                display: flex;
            }

            .slide-mgr-modal {
                width: 100%;
                max-width: 560px;
                max-height: 85vh;
                background: #ffffff;
                color: #0f172a;
                border-radius: 12px;
                box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }

            .slide-mgr-head {
                padding: 14px 18px;
                border-bottom: 1px solid #e2e8f0;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                background: #f8fafc;
            }

            .slide-mgr-list {
                padding: 10px 14px;
                overflow-y: auto;
                display: flex;
                flex-direction: column;
                gap: 6px;
            }

            .slide-mgr-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 8px 12px;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                background: #ffffff;
                transition: all 0.12s ease;
            }

            .slide-mgr-item.is-current {
                border-color: #990000;
                background: #fef2f2;
            }

            .slide-mgr-item.is-hidden {
                opacity: 0.55;
                background: #f1f5f9;
            }

            .slide-mgr-item-title {
                flex: 1;
                font-size: 13px;
                font-weight: 600;
                cursor: pointer;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .s16-soh-cell {
                background: #ffff00;
                font-weight: 700;
            }
        </style>
    </head>

    <body>
        <!-- Presenter Toolbar -->
        <div class="presenter-toolbar">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('weekly-report.manage') }}" class="btn btn-sm btn-outline-light">
                    <i class="ri-arrow-left-line me-1"></i> Kelola Data
                </a>
                <select id="selYear" class="form-select form-select-sm bg-white text-dark border-secondary"
                    style="width: 90px;">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" {{ $y == $defaultYear ? 'selected' : '' }}>
                            {{ $y }}</option>
                    @endforeach
                </select>
                <select id="selWeek" class="form-select form-select-sm bg-white text-dark border-secondary"
                    style="width: 210px;">
                    <option value="">Memuat minggu...</option>
                </select>
                <input type="date" id="selUpdateDate"
                    class="form-control form-control-sm bg-white text-dark border-secondary" style="width: 145px;"
                    title="Tanggal Update di Header Slide">
                <button type="button" id="btnRefreshSlide" class="btn btn-sm btn-primary">
                    <i class="ri-refresh-line"></i>
                </button>
            </div>

            <div class="d-flex align-items-center gap-2">
                <button type="button" id="btnPrev" class="btn btn-sm btn-secondary">
                    <i class="ri-arrow-left-s-line"></i> Prev
                </button>
                <span class="badge bg-danger px-3 py-2 fs-12" id="slideIndicator">Slide 1 / 22</span>
                <button type="button" id="btnNext" class="btn btn-sm btn-secondary">
                    Next <i class="ri-arrow-right-s-line"></i>
                </button>
                <button type="button" id="btnToggleHideSlide" class="btn btn-sm btn-outline-light"
                    title="Sembunyikan slide ini dari presentasi">
                    <i class="ri-eye-off-line"></i> Hide
                </button>
                <button type="button" id="btnSlideManager" class="btn btn-sm btn-outline-info"
                    title="Atur daftar slide yang tampil / disembunyikan">
                    <i class="ri-list-check-2 me-1"></i> Atur Slide
                    <span id="hiddenCountBadge" class="badge bg-warning text-dark ms-1 d-none">0</span>
                </button>
                <button type="button" id="btnFullscreen" class="btn btn-sm btn-outline-warning"
                    title="Fullscreen (Tekan F)">
                    <i class="ri-fullscreen-line me-1"></i> Fullscreen
                </button>
            </div>
        </div>

        <!-- Stage -->
        <div class="slide-stage">
            <!-- SLIDE 1: COVER -->
            <section class="slide-frame active" id="slide1">
                <div class="cover-top">
                    <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. Bumi Alam Segar">
                </div>
                <div class="cover-body">
                    <div>
                        <div class="cover-title" id="s1Title">WAREHOUSE DEPT</div>
                        <div class="cover-subtitle" id="s1Subtitle">WFG, WRM, WPM, WCP, WSP &amp; BATU BARA</div>
                        <div class="cover-meta">
                            <div>Weekly Report</div>
                            <div id="s1Periode">Periode Desember {{ $defaultYear }}</div>
                        </div>
                    </div>
                    <div class="cover-presenter">
                        <div style="font-weight: 700; font-size: 14px; letter-spacing: 0.5px;">PRESENTED BY:</div>
                        <div id="s1Presenter">Warehouse Dept.</div>
                    </div>
                </div>
            </section>

            <!-- SLIDE 2: OUTBOUND TARGET YTD & MONTHLY TABLE -->
            <section class="slide-frame" id="slide2">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2 id="s2Title">(WFG) - Outbound Target {{ $defaultYear }} (BAS Only)</h2>
                        <div class="update-text" id="s2UpdateDate">Update : -</div>
                    </div>
                </div>

                <div class="s2-body">
                    <div class="s2-top-grid">
                        <div>
                            <div class="fs-12 fw-semibold text-dark mb-1" id="s2TargetNote">&nbsp;</div>
                            <div class="kpi-grid">
                                <!-- Row 1 -->
                                <div class="kpi-card">
                                    <div class="kpi-icon"><i class="ri-focus-3-line"></i></div>
                                    <div class="kpi-content">
                                        <div class="kpi-label" id="lblTargetYtd">Target YTD {{ $defaultYear }}</div>
                                        <div class="kpi-value" id="valTargetYtd">0 Box</div>
                                    </div>
                                </div>
                                <div class="kpi-card">
                                    <div class="kpi-icon"><i class="ri-stack-fill"></i></div>
                                    <div class="kpi-content">
                                        <div class="kpi-label" id="lblActualYtd">Actual YTD {{ $defaultYear }}</div>
                                        <div class="kpi-value" id="valActualYtd">0 Box</div>
                                    </div>
                                </div>
                                <div class="kpi-card">
                                    <div class="kpi-icon"><i class="ri-arrow-left-right-line"></i></div>
                                    <div class="kpi-content">
                                        <div class="kpi-label" id="lblGapTarget">Gap Vs Target {{ $defaultYear }}
                                        </div>
                                        <div class="kpi-value negative" id="valGapTarget">0 Box</div>
                                    </div>
                                </div>
                                <!-- Row 2 -->
                                <div class="kpi-card">
                                    <div class="kpi-icon"><i class="ri-focus-2-line"></i></div>
                                    <div class="kpi-content">
                                        <div class="kpi-label" id="lblActualPrev">Actual YTD {{ $defaultYear - 1 }}
                                        </div>
                                        <div class="kpi-value" id="valActualPrev">0</div>
                                    </div>
                                </div>
                                <div class="kpi-card">
                                    <div class="kpi-icon"><i class="ri-arrow-left-right-line"></i></div>
                                    <div class="kpi-content">
                                        <div class="kpi-label" id="lblVersus">Versus
                                            {{ $defaultYear - 1 }}-{{ $defaultYear }}</div>
                                        <div class="kpi-value negative" id="valVersus">0</div>
                                    </div>
                                </div>
                                <div class="kpi-card">
                                    <div class="kpi-icon"><i class="ri-percent-line"></i></div>
                                    <div class="kpi-content">
                                        <div class="kpi-value negative" style="font-size: 24px;" id="valVersusPct">0%
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Donut Chart -->
                        <div class="s2-donut-card">
                            <div id="chartSlide2Donut" style="width: 155px; height: 155px;"></div>
                            <div class="d-flex align-items-center justify-content-center gap-3"
                                style="font-size: 11.5px; font-weight: 600; color: #374151;">
                                <span><span
                                        style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#69a64d;margin-right:4px;"></span><span
                                        id="lblDonutActual">Actual {{ $defaultYear }}</span></span>
                                <span><span
                                        style="display:inline-block;width:9px;height:9px;border-radius:50%;background:#ea4335;margin-right:4px;"></span>Gap
                                    vs Target</span>
                            </div>
                        </div>
                    </div>

                    <!-- Monthly Table -->
                    <div class="s2-table-wrap">
                        <table class="s2-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Period</th>
                                    <th>Qty Outbound Box</th>
                                    <th>Qty Outbound Pallet</th>
                                    <th>Qty Inbound Box</th>
                                    <th>Qty Inbound Pallet</th>
                                    <th>Total Throughput (Box)</th>
                                    <th>Total Throughput (Pallet)</th>
                                </tr>
                            </thead>
                            <tbody id="s2MonthlyTbody">
                                <tr>
                                    <td colspan="8" class="text-center py-3 text-muted">Memuat data bulanan...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 3: WAREHOUSE THROUGHPUT DAILY & WEEKLY TREND -->
            <section class="slide-frame" id="slide3">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WFG) - Warehouse Throughput (BAS Only)</h2>
                        <div class="update-text" id="s3UpdateDate">Update : -</div>
                    </div>
                </div>

                <div class="s3-body">
                    <div class="s3-charts">
                        <div class="chart-panel">
                            <div class="chart-panel-title">Inbound Vs Outbound Qty (Pallet)</div>
                            <div class="chart-canvas-box" id="chartSlide3Daily"></div>
                        </div>
                        <div class="chart-panel">
                            <div class="chart-panel-title">Outbound Trend In Pallet (Last 4 Weeks)</div>
                            <div class="chart-canvas-box" id="chartSlide3Trend"></div>
                        </div>
                    </div>

                    <div class="s3-bottom">
                        <div class="s3-stat-card">
                            <table class="s3-stat-table">
                                <tr>
                                    <td>Total Outbound</td>
                                    <td class="val" id="stTotalOut">0</td>
                                    <td>Pallet</td>
                                    <td>Max Outbound</td>
                                    <td class="val" id="stMaxOut">0</td>
                                    <td>Pallet</td>
                                    <td>Max Inbound</td>
                                    <td class="val" id="stMaxIn">0</td>
                                    <td>Pallet</td>
                                </tr>
                                <tr>
                                    <td>Total Inbound</td>
                                    <td class="val" id="stTotalIn">0</td>
                                    <td>Pallet</td>
                                    <td>Min Outbound</td>
                                    <td class="val" id="stMinOut">0</td>
                                    <td>Pallet</td>
                                    <td>Min Inbound</td>
                                    <td class="val" id="stMinIn">0</td>
                                    <td>Pallet</td>
                                </tr>
                                <tr>
                                    <td>Gap</td>
                                    <td class="val" id="stGap">0</td>
                                    <td>Pallet</td>
                                    <td>Avg Outbound</td>
                                    <td class="val" id="stAvgOut">0</td>
                                    <td>Pallet</td>
                                    <td>Avg Inbound</td>
                                    <td class="val" id="stAvgIn">0</td>
                                    <td>Pallet</td>
                                </tr>
                            </table>
                        </div>

                        <div class="s3-stat-card">
                            <table class="s3-stat-table text-center">
                                <tr>
                                    <th colspan="2" class="text-center fw-bold">Last Week</th>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Outbound (Pal)</td>
                                    <td class="fw-semibold">Inbound (Pal)</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold" id="stLastWeekOut">0</td>
                                    <td class="fw-bold" id="stLastWeekIn">0</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 4: (WFG) - PLAN VS ACTUAL -->
            <section class="slide-frame" id="slide4">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WFG) - Plan Vs Actual</h2>
                        <div class="update-text" id="s4UpdateDate">Update : -</div>
                    </div>
                </div>

                <div class="s4-body">
                    <div class="s4-top-grid">
                        <div class="chart-panel">
                            <div class="chart-panel-title">Outbound Qty &amp; Trucks Vs Jam Lembur</div>
                            <div class="chart-canvas-box" id="chartSlide4Outbound"></div>
                        </div>

                        <div class="s4-summary-stack">
                            <div class="s4-week-card">
                                <div class="s4-week-title" id="s4PrevWeekTitle">Week -</div>
                                <table class="s4-week-table">
                                    <tr>
                                        <td><i class="ri-truck-line me-1"></i>Plan</td>
                                        <td class="val" id="s4PrevPlan">0</td>
                                    </tr>
                                    <tr>
                                        <td><i class="ri-archive-line me-1"></i>Actual</td>
                                        <td class="val" id="s4PrevActual">0</td>
                                    </tr>
                                    <tr>
                                        <td><i class="ri-percent-line me-1"></i>% Fulfillment</td>
                                        <td class="val" id="s4PrevPct">0,00%</td>
                                    </tr>
                                </table>
                            </div>

                            <div class="s4-week-card">
                                <div class="s4-week-title" id="s4CurrWeekTitle">Week -</div>
                                <table class="s4-week-table">
                                    <tr>
                                        <td><i class="ri-truck-line me-1"></i>Plan</td>
                                        <td class="val" id="s4CurrPlan">0</td>
                                    </tr>
                                    <tr>
                                        <td><i class="ri-archive-line me-1"></i>Actual</td>
                                        <td class="val" id="s4CurrActual">0</td>
                                    </tr>
                                    <tr>
                                        <td><i class="ri-percent-line me-1"></i>% Fulfillment</td>
                                        <td class="val" id="s4CurrPct">0,00%</td>
                                    </tr>
                                </table>
                            </div>

                            <table class="s4-avg-table">
                                <tr>
                                    <td>Avg Qty Outbound BAS</td>
                                    <td class="val" id="s4AvgBas">0</td>
                                </tr>
                                <tr>
                                    <td>Avg Qty Outbound SMU</td>
                                    <td class="val" id="s4AvgSmu">0</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="s4-table-wrap">
                        <table class="s4-table text-nowrap">
                            <thead>
                                <tr>
                                    <th rowspan="2">Date</th>
                                    <th rowspan="2">SCM Plan (Box)</th>
                                    <th colspan="2">Outbound BAS</th>
                                    <th colspan="2">Outbound SMU (Box)</th>
                                    <th colspan="2">Outbound Total</th>
                                    <th rowspan="2">% Actual Vs Plan</th>
                                    <th rowspan="2">% Gap Actual Vs Plan</th>
                                </tr>
                                <tr>
                                    <th>Qty Box</th>
                                    <th>Qty Pal</th>
                                    <th>Qty Box</th>
                                    <th>Qty Pal</th>
                                    <th>Qty Box</th>
                                    <th>Qty Pal</th>
                                </tr>
                            </thead>
                            <tbody id="s4TableTbody">
                                <tr>
                                    <td colspan="10" class="text-center py-3 text-muted">Memuat data Plan Vs
                                        Actual...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 5: BOX / MANPOWER (ALL S.LOC) ==================== -->
            <section class="slide-frame" id="slide5">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WFG) - Box /Manpower (All S.Loc)</h2>
                        <div class="update-text">Update : <span id="s5UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s5-grid">
                        <div class="s5-chart-card">
                            <div class="s5-chart-title">Warehouse Throughput - Box /MP</div>
                            <div class="chart-canvas-box" id="chartSlide5"></div>
                        </div>
                        <div class="s5-side">
                            <div class="s5-kpi-card">
                                <div class="s5-kpi-sub" id="s5KpiSub">YTD - : -</div>
                                <div class="s5-kpi-main" id="s5KpiMain">0</div>
                                <div class="s5-kpi-diff" id="s5KpiDiff">-</div>
                            </div>
                            <div class="s5-detail-card">
                                <div class="fw-bold mb-1">Detail MP perhitungan Box/MP :</div>
                                <div>SMU = <span class="fw-semibold" id="s5MpSmu">8</span> Orang</div>
                                <div>BAS = <span class="fw-semibold" id="s5MpBas">19</span> Orang</div>
                                <div class="fw-bold">Total = <span id="s5MpTotal">27</span> Orang</div>
                            </div>
                            <div class="s5-table-card">
                                <table class="s5-table">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th class="text-end">Box /MP</th>
                                        </tr>
                                    </thead>
                                    <tbody id="s5TableTbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 6: BOX / MANPOWER (BAS ONLY) ==================== -->
            <section class="slide-frame" id="slide6">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WFG) - Box /Manpower (BAS Only)</h2>
                        <div class="update-text">Update : Jan - Desember <span id="s6YearLabel">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s5-grid">
                        <div class="s5-chart-card">
                            <div class="s5-chart-title">Box /MP YTD BAS Only</div>
                            <div class="chart-canvas-box" id="chartSlide6"></div>
                        </div>
                        <div class="s5-side">
                            <div class="s5-kpi-card">
                                <div class="s5-kpi-sub" id="s6KpiSub">Target - = - Box/MP</div>
                                <div class="s5-kpi-main" id="s6KpiMain">0</div>
                                <div class="s5-kpi-diff" id="s6KpiDiff">-</div>
                            </div>
                            <div class="s5-detail-card">
                                <div class="fw-bold mb-1">Detail MP BAS:</div>
                                <div id="s6MpDetail" class="mb-1">-</div>
                                <div class="fw-bold">Total = <span id="s6MpTotal">19</span> Orang</div>
                            </div>
                            <div class="s5-table-card">
                                <table class="s5-table">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th class="text-end">Box/MP</th>
                                        </tr>
                                    </thead>
                                    <tbody id="s6TableTbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 7: % OVERTIME WAREHOUSE ==================== -->
            <section class="slide-frame" id="slide7">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>% Overtime Warehouse</h2>
                        <div class="update-text">Update : <span id="s7UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s7-grid">
                        <div class="s5-chart-card">
                            <div class="s5-chart-title" id="s7ChartTitle">% Overtime - Vs -</div>
                            <div class="chart-canvas-box" id="chartSlide7"></div>
                        </div>
                        <div class="s7-detail-box">
                            <div class="s7-detail-title">Overtime Detail :</div>
                            <div class="s7-detail-items">
                                <div class="s7-detail-item" id="s7DetailCurr">*% Overtime MTD - = -</div>
                                <div class="s7-detail-item" id="s7DetailPrev">*% Overtime MTD - = -</div>
                                <div class="s7-detail-item" id="s7DetailDiff">*% Overtime MTD - Vs - = -</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 8: FACTORY STAY DURATION ==================== -->
            <section class="slide-frame" id="slide8">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>Factory Stay Duration</h2>
                        <div class="update-text">Update : <span id="s8UpdateDate">-</span> · Periode: <span
                                id="s8PeriodRange">-</span></div>
                    </div>
                </div>

                <div class="s8-body">
                    <div class="s8-kpi-row">
                        <div class="s8-kpi-card">
                            <div class="s8-kpi-label">TOTAL TRUK</div>
                            <div class="s8-kpi-val" id="s8KpiTotalTruk">0</div>
                            <div class="s8-kpi-sub">Kendaraan tercatat</div>
                        </div>
                        <div class="s8-kpi-card">
                            <div class="s8-kpi-label">AVG. KEDATANGAN KENDARAAN / HARI</div>
                            <div class="s8-kpi-val" id="s8KpiAvgDaily">0</div>
                            <div class="s8-kpi-sub">Truk / hari</div>
                        </div>
                        <div class="s8-kpi-card">
                            <div class="s8-kpi-label">AVG. DURASI TRUK (POS 1 → TIMBANGAN OUT)</div>
                            <div class="s8-kpi-val" id="s8KpiAvgDurasi">0 mnt</div>
                            <div class="s8-kpi-sub">Target ≤ 450 m (7.5j)</div>
                        </div>
                        <div class="s8-kpi-card">
                            <div class="s8-kpi-label">DURASI TRUK &gt; 7.5 JAM (450 MNT)</div>
                            <div class="s8-kpi-val text-danger" id="s8KpiOverSla">0</div>
                            <div class="s8-kpi-sub" id="s8KpiOverSlaRate">0% dari total truk</div>
                        </div>
                    </div>

                    <div class="s8-charts-grid">
                        <div class="s8-chart-card">
                            <div class="s8-chart-head">
                                <div class="s8-chart-title">DURASI TAHAPAN OPERASIONAL</div>
                                <span class="s8-chart-badge" id="s8BadgeBottleneck">Bottleneck: -</span>
                            </div>
                            <div class="chart-canvas-box" id="chartSlide8Stages"></div>
                        </div>
                        <div class="s8-chart-card">
                            <div class="s8-chart-head">
                                <div class="s8-chart-title">TREND TRUCK FACTORY DURATION WEEKLY</div>
                                <span class="s8-chart-badge">Target ≤ 7.5 Jam</span>
                            </div>
                            <div class="chart-canvas-box" id="chartSlide8Weekly"></div>
                        </div>
                        <div class="s8-chart-card">
                            <div class="s8-chart-head">
                                <div class="s8-chart-title">TOTAL KEDATANGAN TRUK &amp; RATA RATA</div>
                                <span class="s8-chart-badge" id="s8BadgeDailyAvg">Rerata: 0 / hari</span>
                            </div>
                            <div class="chart-canvas-box" id="chartSlide8Daily"></div>
                        </div>
                        <div class="s8-chart-card">
                            <div class="s8-chart-head">
                                <div class="s8-chart-title">TREND KEDATANGAN TRUCK IN HOURS</div>
                                <span class="s8-chart-badge" id="s8BadgePeakHour">Peak: -</span>
                            </div>
                            <div class="chart-canvas-box" id="chartSlide8Hourly"></div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 9: (WPM) - WAREHOUSE CAPACITY ==================== -->
            <section class="slide-frame" id="slide9">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WPM) - Warehouse Capacity</h2>
                        <div class="update-text">Update : <span id="s9UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s9-grid">
                        <div class="s9-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Kapasitas Vs Actual WPM</div>
                                <div class="chart-canvas-box" id="chartSlide9Capacity"></div>
                            </div>
                            <div class="s9-table-wrap">
                                <table class="s9-table">
                                    <thead>
                                        <tr>
                                            <th class="text-start">Zona</th>
                                            <th>Kapasitas</th>
                                            <th>Actual</th>
                                            <th>Diff</th>
                                            <th>% Kapasitas</th>
                                        </tr>
                                    </thead>
                                    <tbody id="s9TableTbody"></tbody>
                                    <tfoot id="s9TableTfoot" class="fw-bold"></tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="s9-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center" style="font-size: 20px;">SOH in Pallet</div>
                                <div class="chart-canvas-box" id="chartSlide9Soh"></div>
                            </div>
                            <div class="s9-note-box" id="s9NoteText">*SOH WPM -</div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 10: (WRM) - TOTAL CAPACITY ==================== -->
            <section class="slide-frame" id="slide10">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WRM) - Total Capacity</h2>
                        <div class="update-text">Update : <span id="s10UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s10-table-wrap">
                        <table class="s10-table">
                            <thead>
                                <tr>
                                    <th>MID</th>
                                    <th>DESC</th>
                                    <th class="text-end">WRM3</th>
                                    <th class="text-end">WRM5</th>
                                    <th class="text-end">WRM6</th>
                                    <th class="text-end">AKTUAL WHU</th>
                                    <th class="text-end">WHU MAX PPIC</th>
                                </tr>
                            </thead>
                            <tbody id="s10TableTbody"></tbody>
                            <tfoot id="s10TableTfoot"></tfoot>
                        </table>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 11: (WRM) - INCOMING UPDATES ==================== -->
            <section class="slide-frame" id="slide11">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WRM) - Incoming Updates</h2>
                        <div class="update-text">Update : <span id="s11UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s11-grid">
                        <div class="s11-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Jumlah Harian Bongkaran WRM (Kg)</div>
                                <div class="chart-canvas-box" id="chartSlide11Daily"></div>
                            </div>
                            <div class="s11-highlight">
                                <div class="fw-bold mb-1">Highlight</div>
                                <ul class="mb-0 ps-3" id="s11Highlights"></ul>
                            </div>
                        </div>
                        <div class="s11-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">DETAIL BONGKARAN WRM (KG)</div>
                                <div class="chart-canvas-box" id="chartSlide11Stacked"></div>
                            </div>
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Detail Bongkaran WRM (Kg)</div>
                                <div class="chart-canvas-box" id="chartSlide11ByItem"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 12: (WRM) - RESERVASI PRODUKSI ==================== -->
            <section class="slide-frame" id="slide12">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WRM) - Reservasi Produksi</h2>
                        <div class="update-text">Update : <span id="s12UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s11-grid">
                        <div class="s11-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Detail Daily Transfer WRM ke Produksi (Pallet)</div>
                                <div class="chart-canvas-box" id="chartSlide12Stacked"></div>
                            </div>
                            <div class="s12-highlight">
                                <div class="fw-bold mb-1">Highlight</div>
                                <ul class="mb-0 ps-3" id="s12Highlights"></ul>
                            </div>
                        </div>
                        <div class="s11-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Jumlah Transfer ke Produksi (Pallet)</div>
                                <div class="chart-canvas-box" id="chartSlide12Daily"></div>
                            </div>
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Detail Material Transfer ke Produksi (Pallet)</div>
                                <div class="chart-canvas-box" id="chartSlide12Detail"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- ==================== SLIDE 13: (WRM) - HISTORY TRANSFER GULA KELAPA ==================== -->
            <section class="slide-frame" id="slide13">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WRM) - History Transfer Gula Kelapa</h2>
                        <div class="update-text">Update : <span id="s13UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s13-grid">
                        <div class="s5-chart-card">
                            <div class="s5-chart-title" id="s13LeftTitle">Total Transfer Gula Kelapa (Kg)</div>
                            <div class="chart-canvas-box" id="chartSlide13Weekly"></div>
                        </div>
                        <div class="s11-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title" id="s13RightTitle">Rata-Rata Transfer Gula Kelapa (Kg/Hari)</div>
                                <div class="chart-canvas-box" id="chartSlide13Avg"></div>
                            </div>
                            <div class="s9-note-box" id="s13AvgNote">*Average last 26 weeks = 0 Kg /Day</div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 14: (WRM) - Data Susut Gula -->
            <section class="slide-frame" id="slide14">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WRM) - Data Susut Gula</h2>
                        <div class="update-text">Update : <span id="s14UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s14-grid">
                        <div class="s14-table-wrap">
                            <table class="s14-table">
                                <thead>
                                    <tr>
                                        <th>Mat Desc</th>
                                        <th class="text-end">Qty Susut</th>
                                        <th class="text-end">Qty Transfer</th>
                                        <th class="text-end">% Susut</th>
                                    </tr>
                                </thead>
                                <tbody id="s14TableTbody"></tbody>
                            </table>
                        </div>
                        <div class="s11-col">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title" id="s14MonthlyTitle">% Susut 2026</div>
                                <div class="chart-canvas-box" id="chartSlide14Monthly"></div>
                            </div>
                            <div class="s5-chart-card">
                                <div class="s5-chart-title" id="s14DetailTitle">Detail Susut 2026</div>
                                <div class="chart-canvas-box" id="chartSlide14Detail"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 15: (WLQ) - Glukosa & Fruktosa -->
            <section class="slide-frame" id="slide15">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WLQ) - Glukosa &amp; Fruktosa</h2>
                        <div class="update-text">Update : <span id="s15UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s15-grid">
                        <div class="s5-chart-card">
                            <div class="s5-chart-title text-center" id="s15GlukTitle">SPACE TANKI GLUKOSA (B008) / MAX 540 TON</div>
                            <div class="chart-canvas-box" id="chartSlide15Glukosa"></div>
                        </div>
                        <div class="s5-chart-card">
                            <div class="s5-chart-title text-center" id="s15FrukTitle">SPACE TANKI FRUKTOSA (B009) / MAX 1200 TON</div>
                            <div class="chart-canvas-box" id="chartSlide15Fruktosa"></div>
                        </div>
                        <div class="s5-chart-card">
                            <div class="s5-chart-title text-center">TRANSFER KE PRODUKSI (KG)</div>
                            <div class="chart-canvas-box" id="chartSlide15Transfer"></div>
                        </div>
                        <div class="s5-chart-card">
                            <div class="s5-chart-title text-center">DATA INCOMING WLQ (KG)</div>
                            <div class="chart-canvas-box" id="chartSlide15Incoming"></div>
                        </div>
                        <div class="s15-right-col">
                            <table class="s15-tank-table" id="s15TankTable"></table>
                            <div class="s15-selisih-box">
                                <div>Selisih fisik vs SAP</div>
                                <div class="text-end" id="s15SelisihGlukosa">0,00%</div>
                                <div class="text-end" id="s15SelisihFruktosa">0,00%</div>
                            </div>
                            <div class="s15-note-box">
                                <div class="fw-bold fs-15 mb-2">Note :</div>
                                <ul id="s15NoteList" class="mb-0 ps-3"></ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 16: (WSP) - Stock Batubara (Ton) -->
            <section class="slide-frame" id="slide16">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WSP) - Stock Batubara (Ton)</h2>
                        <div class="update-text">Update : <span id="s16UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s16-layout">
                        <div class="s16-charts-row">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Reservasi Batubara Bulanan (Ton)</div>
                                <div class="chart-canvas-box" id="chartSlide16Monthly"></div>
                            </div>
                            <div class="s5-chart-card">
                                <div class="s5-chart-title text-center">Reservasi Batubara Harian (Ton)</div>
                                <div class="chart-canvas-box" id="chartSlide16Daily"></div>
                            </div>
                        </div>
                        <div>
                            <table class="s16-summary-table" id="s16SummaryTable"></table>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 17: (WSP) - Stock Solar -->
            <section class="slide-frame" id="slide17">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WSP) - Stock Solar</h2>
                        <div class="update-text">Update : <span id="s17UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s16-layout">
                        <div class="s16-charts-row">
                            <div class="s5-chart-card">
                                <div class="s5-chart-title">Pemakaian Solar by Week</div>
                                <div class="chart-canvas-box" id="chartSlide17Weekly"></div>
                            </div>
                            <div class="s5-chart-card">
                                <div class="s5-chart-title">Usage MHE</div>
                                <div class="chart-canvas-box" id="chartSlide17Usage"></div>
                            </div>
                        </div>
                        <div class="px-1">
                            <div class="fw-bold fs-14 mb-1 text-dark">Highlight Solar:</div>
                            <ol id="s17Highlights" class="mb-0 ps-4 fs-13 text-dark fw-semibold"></ol>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 18: (WSP) - Outstanding PO Import -->
            <section class="slide-frame" id="slide18">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WSP) - Outstanding PO Import</h2>
                        <div class="update-text">Update : <span id="s18UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s18-layout">
                        <div class="s18-table-wrap">
                            <table class="s18-table">
                                <thead>
                                    <tr>
                                        <th style="width:45px">No</th>
                                        <th style="width:120px">No PO</th>
                                        <th style="width:105px">MID</th>
                                        <th>Deskripsi</th>
                                        <th style="width:65px">Qty</th>
                                        <th style="width:65px">UoM</th>
                                        <th style="width:120px">No PR</th>
                                        <th style="width:110px">PR Date</th>
                                    </tr>
                                </thead>
                                <tbody id="s18TableBody">
                                    <tr><td colspan="8" class="text-center text-muted py-3">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="s18-detail-shell">
                            <button type="button" class="s18-arrow-btn" id="s18PrevPoint" title="Point Sebelumnya">&lsaquo;</button>
                            <div class="s18-detail-grid">
                                <div class="s18-note-box">
                                    <div class="s18-note-head">
                                        <div class="s18-note-title" id="s18NoteTitle">Penjelasan point 1 :</div>
                                        <span class="s18-point-pill" id="s18PointCounter">0 / 0</span>
                                    </div>
                                    <div class="s18-note-text" id="s18NoteText">-</div>
                                </div>
                                <div class="s18-img-box" id="s18ImgBox">
                                    <span class="text-muted fs-12">Tidak ada gambar dokumentasi</span>
                                </div>
                            </div>
                            <button type="button" class="s18-arrow-btn" id="s18NextPoint" title="Point Berikutnya">&rsaquo;</button>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 19: (WCP) - Warehouse Co-Product -->
            <section class="slide-frame" id="slide19">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>(WCP) - Warehouse Co-Product</h2>
                        <div class="update-text">Update : <span id="s19UpdateDate">-</span></div>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s19-grid">
                        <div class="s19-photo-col">
                            <div class="s19-photo-frame" id="s19BeforeImg">
                                <span class="text-muted fs-12">Belum ada foto Before</span>
                            </div>
                            <div class="s19-photo-cap">Before</div>
                        </div>
                        <div class="s19-photo-col">
                            <div class="s19-photo-frame" id="s19AfterImg">
                                <span class="text-muted fs-12">Belum ada foto After</span>
                            </div>
                            <div class="s19-photo-cap">After</div>
                        </div>
                        <div class="s19-text-col">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <div class="s19-title-box flex-grow-1" id="s19Title">Hasil trial muatan Separator dengan kempu</div>
                                <div class="d-flex align-items-center gap-1 d-none" id="s19NavWrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="s19Prev">&lsaquo;</button>
                                    <span class="fs-11 fw-bold" id="s19Counter">1/1</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="s19Next">&rsaquo;</button>
                                </div>
                            </div>
                            <div class="s19-body-text" id="s19BodyText">-</div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 20: Cost Ratio Warehouse -->
            <section class="slide-frame" id="slide20">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2 id="s20HeaderTitle">Cost Ratio Warehouse 2026</h2>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="s20-wrap">
                        <table class="s20-table">
                            <thead>
                                <tr>
                                    <th colspan="7" class="s20-top-head" id="s20SubTitle">Actual cost 2026</th>
                                </tr>
                                <tr>
                                    <th style="width:95px;text-align:left;">Per</th>
                                    <th>Total Cost</th>
                                    <th>Cost Pareto</th>
                                    <th>Value Cost <span style="color:#dc2626;font-weight:800;">EXC pareto</span></th>
                                    <th>% Pareto Vs Total</th>
                                    <th>PGI Value</th>
                                    <th>% Cost ratio</th>
                                </tr>
                            </thead>
                            <tbody id="s20TableBody"></tbody>
                            <tfoot id="s20TableFoot"></tfoot>
                        </table>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 21: Improvement -->
            <section class="slide-frame" id="slide21">
                <div class="slide-header">
                    <div class="slide-logo-box">
                        <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. BAS">
                    </div>
                    <div class="slide-red-banner">
                        <h2>Improvement</h2>
                    </div>
                </div>

                <div class="s5-body">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <div class="s21-title mb-0" id="s21Title">Pemasangan 2 unit lampu tembak di area loading dock bongkar muat cross dock WFG.</div>
                        <div class="d-flex align-items-center gap-1 d-none" id="s21NavWrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="s21Prev">&lsaquo;</button>
                            <span class="fs-11 fw-bold" id="s21Counter">1/1</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="s21Next">&rsaquo;</button>
                        </div>
                    </div>
                    <div class="s21-grid">
                        <div class="s21-col">
                            <div class="s21-img-wrap" id="s21BeforeImg">
                                <span class="text-white-50 fs-12">Belum ada foto kondisi sebelum</span>
                            </div>
                            <div>
                                <div class="s21-subhead">Kondisi sebelum:</div>
                                <div class="s21-desc" id="s21BeforeText">-</div>
                            </div>
                        </div>
                        <div class="s21-col">
                            <div class="s21-img-wrap" id="s21AfterImg">
                                <span class="text-white-50 fs-12">Belum ada foto kondisi sesudah</span>
                            </div>
                            <div>
                                <div class="s21-subhead">Kondisi sesudah:</div>
                                <div class="s21-desc" id="s21AfterText">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-footer-bar">
                    <div class="bar-red"></div>
                    <div class="bar-grey"></div>
                </div>
            </section>

            <!-- SLIDE 22: THE END (Closing) -->
            <section class="slide-frame" id="slide22">
                <div class="s22-top">
                    <img src="{{ asset('assets/images/logo/logo.png') }}" alt="PT. Bumi Alam Segar">
                </div>
                <div class="s22-body">
                    <div class="s22-center">
                        <div>
                            <h1 class="s22-end-title">THE END</h1>
                            <p class="s22-thanks">Thank you very much.</p>
                        </div>
                        <div class="s22-divider"></div>
                        <div class="s22-quote">
                            <span style="font-size:28px;font-weight:800;line-height:1;">&ldquo;</span>
                            <span id="s22Quote">Success is the result of perfection, hard work, learning from failure, loyalty, and persistence.</span>
                            <span style="font-size:28px;font-weight:800;line-height:1;">&rdquo;</span>
                        </div>
                    </div>
                    <div class="s22-presenter">
                        <div class="fw-bold">PRESENTED BY:</div>
                        <div id="s22Presenter">Warehouse Dept</div>
                    </div>
                </div>
            </section>
        </div>

        <div class="s18-lightbox" id="s18Lightbox">
            <img id="s18LightboxImg" src="" alt="Dokumentasi SAP">
        </div>

        <div class="slide-mgr-backdrop" id="slideMgrBackdrop">
            <div class="slide-mgr-modal">
                <div class="slide-mgr-head">
                    <div>
                        <div class="fw-bold fs-14">Atur Slide Presentasi</div>
                        <div class="text-muted fs-11">Klik judul untuk pindah slide, atau toggle Hide / Show.</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnShowAllSlides">
                            <i class="ri-eye-line me-1"></i> Tampilkan Semua
                        </button>
                        <button type="button" class="btn-close" id="btnCloseSlideMgr" aria-label="Close"></button>
                    </div>
                </div>
                <div class="slide-mgr-list" id="slideMgrList"></div>
            </div>
        </div>

        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="{{ asset('material/assets/libs/apexcharts/apexcharts.min.js') }}"></script>
        <script>
            $(document).ready(function() {
                const totalSlides = 22;
                const HIDDEN_STORAGE_KEY = 'wh_slideshow_hidden_slides_v1';
                let hiddenSlides = new Set();
                try {
                    const savedHidden = JSON.parse(localStorage.getItem(HIDDEN_STORAGE_KEY) || '[]');
                    if (Array.isArray(savedHidden)) {
                        savedHidden.forEach(n => {
                            const num = Number(n);
                            if (num >= 1 && num <= totalSlides) hiddenSlides.add(num);
                        });
                    }
                } catch (e) {}

                let currentSlide = 1;
                let s18Items = [];
                let s18ActiveIdx = 0;
                let chartDonut = null;
                let chartDaily = null;
                let chartTrend = null;
                let chartSlide4 = null;
                let chartSlide5 = null;
                let chartSlide6 = null;
                let chartSlide7 = null;
                let chartSlide8Stages = null;
                let chartSlide8Weekly = null;
                let chartSlide8Daily = null;
                let chartSlide8Hourly = null;
                let chartSlide9Capacity = null;
                let chartSlide9Soh = null;
                let chartSlide11Daily = null, chartSlide11Stacked = null, chartSlide11ByItem = null;
                let chartSlide12Stacked = null, chartSlide12Daily = null, chartSlide12Detail = null;
                let chartSlide13Weekly = null, chartSlide13Avg = null;
                let chartSlide14Monthly = null, chartSlide14Detail = null;
                let chartSlide15Glukosa = null, chartSlide15Fruktosa = null, chartSlide15Transfer = null, chartSlide15Incoming = null;
                let chartSlide16Monthly = null, chartSlide16Daily = null;
                let chartSlide17Weekly = null, chartSlide17Usage = null;
                let lastPayload = null;

                function fmtId(val) {
                    return Math.round(Number(val || 0)).toLocaleString('id-ID');
                }

                function fmtPctId(val, decimals = 2) {
                    return Number(val || 0).toFixed(decimals).replace('.', ',') + '%';
                }

                function getVisibleSlides() {
                    const list = [];
                    for (let i = 1; i <= totalSlides; i++) {
                        if (!hiddenSlides.has(i)) list.push(i);
                    }
                    return list.length ? list : [1];
                }

                function saveHiddenSlides() {
                    try {
                        localStorage.setItem(HIDDEN_STORAGE_KEY, JSON.stringify(Array.from(hiddenSlides).sort((a, b) => a - b)));
                    } catch (e) {}
                    const count = hiddenSlides.size;
                    if (count > 0) {
                        $('#hiddenCountBadge').text(count).removeClass('d-none');
                    } else {
                        $('#hiddenCountBadge').addClass('d-none');
                    }
                }

                function getSlideTitle(num) {
                    if (num === 1) return 'Cover — WAREHOUSE DEPT';
                    if (num === 22) return 'THE END (Slide Penutup)';
                    const h2 = $('#slide' + num + ' .slide-red-banner h2').first().text().trim();
                    return h2 || ('Slide ' + num);
                }

                function renderSlideManagerList() {
                    let html = '';
                    for (let i = 1; i <= totalSlides; i++) {
                        const isHidden = hiddenSlides.has(i);
                        const isCurr = (i === currentSlide);
                        const title = getSlideTitle(i);
                        html += `
                            <div class="slide-mgr-item ${isCurr ? 'is-current' : ''} ${isHidden ? 'is-hidden' : ''}">
                                <span class="badge ${isCurr ? 'bg-danger' : 'bg-secondary'}">${String(i).padStart(2, '0')}</span>
                                <div class="slide-mgr-item-title" data-jump-slide="${i}" title="${title}">${title}</div>
                                <button type="button" class="btn btn-sm ${isHidden ? 'btn-outline-success' : 'btn-outline-secondary'} btn-mgr-toggle" data-toggle-slide="${i}">
                                    <i class="${isHidden ? 'ri-eye-line' : 'ri-eye-off-line'} me-1"></i>${isHidden ? 'Tampilkan' : 'Hide'}
                                </button>
                            </div>
                        `;
                    }
                    $('#slideMgrList').html(html);
                }

                function toggleHideSlideNumber(num) {
                    if (!hiddenSlides.has(num)) {
                        const visible = getVisibleSlides();
                        if (visible.length <= 1) {
                            alert('Minimal harus ada 1 slide yang tampil.');
                            return;
                        }
                        const pos = visible.indexOf(num);
                        hiddenSlides.add(num);
                        saveHiddenSlides();
                        if (currentSlide === num) {
                            const nextVisible = getVisibleSlides();
                            const target = nextVisible[Math.min(pos, nextVisible.length - 1)] || nextVisible[0];
                            showSlide(target);
                        } else {
                            updateNavButtons();
                        }
                    } else {
                        hiddenSlides.delete(num);
                        saveHiddenSlides();
                        updateNavButtons();
                    }
                    if ($('#slideMgrBackdrop').hasClass('show')) {
                        renderSlideManagerList();
                    }
                }

                function updateNavButtons() {
                    const visible = getVisibleSlides();
                    const pos = visible.indexOf(currentSlide);
                    const safePos = pos >= 0 ? pos : 0;
                    const canPrev = safePos > 0 || (currentSlide === 18 && s18ActiveIdx > 0);
                    const canNext = safePos < (visible.length - 1) || (currentSlide === 18 && s18ActiveIdx < s18Items.length - 1);
                    $('#btnPrev').prop('disabled', !canPrev);
                    $('#btnNext').prop('disabled', !canNext);
                    if (currentSlide === 18 && s18Items.length > 1) {
                        $('#slideIndicator').text(`Slide ${safePos + 1} / ${visible.length} (${s18ActiveIdx + 1}/${s18Items.length})`);
                    } else {
                        $('#slideIndicator').text(`Slide ${safePos + 1} / ${visible.length}`);
                    }
                }

                function handleSlideStep(delta) {
                    if (currentSlide === 18 && s18Items.length > 1) {
                        if (delta > 0 && s18ActiveIdx < s18Items.length - 1) {
                            selectSlide18Point(s18ActiveIdx + 1);
                            return;
                        }
                        if (delta < 0 && s18ActiveIdx > 0) {
                            selectSlide18Point(s18ActiveIdx - 1);
                            return;
                        }
                    }
                    const visible = getVisibleSlides();
                    const pos = visible.indexOf(currentSlide);
                    const nextPos = pos + delta;
                    if (nextPos >= 0 && nextPos < visible.length) {
                        showSlide(visible[nextPos]);
                    }
                }

                function showSlide(n) {
                    if (n < 1) n = 1;
                    if (n > totalSlides) n = totalSlides;
                    if (hiddenSlides.has(n)) {
                        const visible = getVisibleSlides();
                        n = visible[0];
                    }
                    if (n === currentSlide) {
                        updateNavButtons();
                        return;
                    }
                    currentSlide = n;
                    $('.slide-frame').removeClass('active');
                    $('#slide' + currentSlide).addClass('active');
                    updateNavButtons();

                    // Re-render chart pada slide aktif agar ukuran pas
                    if (lastPayload) {
                        if (currentSlide === 2) renderSlide2Donut(lastPayload);
                        if (currentSlide === 3) renderSlide3Charts(lastPayload);
                        if (currentSlide === 4) renderSlide4Charts(lastPayload);
                        if (currentSlide === 5) renderSlide5Charts(lastPayload);
                        if (currentSlide === 6) renderSlide6Charts(lastPayload);
                        if (currentSlide === 7) renderSlide7Charts(lastPayload);
                        if (currentSlide === 8) renderSlide8Charts(lastPayload);
                        if (currentSlide === 9) renderSlide9Charts(lastPayload);
                        if (currentSlide === 11) renderSlide11Charts(lastPayload);
                        if (currentSlide === 12) renderSlide12Charts(lastPayload);
                        if (currentSlide === 13) renderSlide13Charts(lastPayload);
                        if (currentSlide === 14) renderSlide14Charts(lastPayload);
                        if (currentSlide === 15) renderSlide15Charts(lastPayload);
                        if (currentSlide === 16) renderSlide16Charts(lastPayload);
                        if (currentSlide === 17) renderSlide17Charts(lastPayload);
                    }
                }

                $('#btnPrev').on('click', () => handleSlideStep(-1));
                $('#btnNext').on('click', () => handleSlideStep(1));
                $('#btnToggleHideSlide').on('click', () => toggleHideSlideNumber(currentSlide));
                $('#btnSlideManager').on('click', () => {
                    renderSlideManagerList();
                    $('#slideMgrBackdrop').addClass('show');
                });
                $('#btnCloseSlideMgr').on('click', () => $('#slideMgrBackdrop').removeClass('show'));
                $('#slideMgrBackdrop').on('click', function(e) {
                    if (e.target === this) $(this).removeClass('show');
                });
                $('#btnShowAllSlides').on('click', () => {
                    hiddenSlides.clear();
                    saveHiddenSlides();
                    updateNavButtons();
                    renderSlideManagerList();
                });
                $(document).on('click', '.btn-mgr-toggle', function() {
                    toggleHideSlideNumber(Number($(this).data('toggle-slide')));
                });
                $(document).on('click', '.slide-mgr-item-title', function() {
                    const num = Number($(this).data('jump-slide'));
                    if (hiddenSlides.has(num)) return;
                    showSlide(num);
                    $('#slideMgrBackdrop').removeClass('show');
                });

                $(document).on('keydown', function(e) {
                    if ($('#slideMgrBackdrop').hasClass('show')) {
                        if (e.key === 'Escape') $('#slideMgrBackdrop').removeClass('show');
                        return;
                    }
                    if ($(e.target).is('input, select, textarea')) return;
                    if (e.key === 'ArrowRight' || e.key === ' ') {
                        e.preventDefault();
                        handleSlideStep(1);
                    } else if (e.key === 'ArrowLeft') {
                        e.preventDefault();
                        handleSlideStep(-1);
                    } else if (e.key.toLowerCase() === 'f') {
                        toggleFullscreen();
                    }
                });

                function toggleFullscreen() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen?.();
                    } else {
                        document.exitFullscreen?.();
                    }
                }

                $('#btnFullscreen').on('click', toggleFullscreen);

                document.addEventListener('fullscreenchange', function() {
                    $('body').toggleClass('is-fullscreen', Boolean(document.fullscreenElement));
                    setTimeout(() => {
                        if (lastPayload) {
                            if (currentSlide === 2) renderSlide2Donut(lastPayload);
                            if (currentSlide === 3) renderSlide3Charts(lastPayload);
                            if (currentSlide === 4) renderSlide4Charts(lastPayload);
                            if (currentSlide === 5) renderSlide5Charts(lastPayload);
                            if (currentSlide === 6) renderSlide6Charts(lastPayload);
                            if (currentSlide === 7) renderSlide7Charts(lastPayload);
                            if (currentSlide === 8) renderSlide8Charts(lastPayload);
                            if (currentSlide === 9) renderSlide9Charts(lastPayload);
                            if (currentSlide === 11) renderSlide11Charts(lastPayload);
                            if (currentSlide === 12) renderSlide12Charts(lastPayload);
                            if (currentSlide === 13) renderSlide13Charts(lastPayload);
                        }
                    }, 150);
                });

                function loadSlideshowData(preserveWeek = false) {
                    const params = {
                        year: $('#selYear').val(),
                        update_date: $('#selUpdateDate').val() || ''
                    };
                    if (preserveWeek && $('#selWeek').val()) {
                        params.week_start = $('#selWeek').val();
                    }

                    $.get("{{ route('weekly-report.slideshow.data') }}", params).done(function(res) {
                        if (!res.status) return;
                        lastPayload = res;

                        // Populate week selector
                        const selWeek = $('#selWeek');
                        const weeks = res.available_weeks || [];
                        if (weeks.length > 0) {
                            let wHtml = '';
                            weeks.forEach(w => {
                                const isSel = res.selected_week && w.week_start === res.selected_week
                                    .week_start;
                                wHtml +=
                                    `<option value="${w.week_start}" ${isSel ? 'selected' : ''}>${w.label}</option>`;
                            });
                            selWeek.html(wHtml);
                        } else {
                            selWeek.html('<option value="">Belum ada data daily</option>');
                        }

                        if (!$('#selUpdateDate').val() && res.slide1.update_date_raw) {
                            $('#selUpdateDate').val(res.slide1.update_date_raw);
                        }

                        // === RENDER SLIDE 1 ===
                        $('#s1Title').text(res.slide1.cover_title);
                        $('#s1Subtitle').text(res.slide1.cover_subtitle);
                        $('#s1Periode').text(res.slide1.periode_label);
                        $('#s1Presenter').text(res.slide1.cover_presenter);

                        // === RENDER SLIDE 2 ===
                        const s2 = res.slide2;
                        $('#s2Title').text(`(WFG) - Outbound Target ${res.year} (BAS Only)`);
                        $('#s2UpdateDate').text(`Update : ${res.slide1.update_date_label}`);
                        $('#s2TargetNote').text(s2.target_note || ' ');

                        $('#lblTargetYtd').text(`Target YTD ${res.year}`);
                        $('#valTargetYtd').text(`${fmtId(s2.target_ytd)} Box`);

                        $('#lblActualYtd').text(`Actual YTD ${res.year}`);
                        $('#valActualYtd').text(`${fmtId(s2.actual_ytd)} Box`);

                        $('#lblGapTarget').text(`Gap Vs Target ${res.year}`);
                        $('#valGapTarget')
                            .text(`${fmtId(s2.gap_vs_target)} Box`)
                            .toggleClass('negative', s2.gap_vs_target < 0)
                            .toggleClass('positive', s2.gap_vs_target >= 0);

                        $('#lblActualPrev').text(`Actual YTD ${res.prev_year}`);
                        $('#valActualPrev').text(fmtId(s2.actual_ytd_prev));

                        $('#lblVersus').text(`Versus ${res.prev_year}-${res.year}`);
                        $('#valVersus')
                            .text(fmtId(s2.versus_prev))
                            .toggleClass('negative', s2.versus_prev < 0)
                            .toggleClass('positive', s2.versus_prev >= 0);

                        $('#valVersusPct')
                            .text(fmtPctId(s2.versus_prev_pct, 2))
                            .toggleClass('negative', s2.versus_prev_pct < 0)
                            .toggleClass('positive', s2.versus_prev_pct >= 0);

                        const mRows = s2.monthly_table || [];
                        if (mRows.length === 0) {
                            $('#s2MonthlyTbody').html(
                                '<tr><td colspan="8" class="text-center py-3 text-muted">Belum ada data bulanan. Silakan input/upload di menu Kelola Data.</td></tr>'
                            );
                        } else {
                            let mHtml = '';
                            mRows.forEach(r => {
                                mHtml += `
                                <tr>
                                    <td class="fw-semibold">${r.month_label}</td>
                                    <td class="num">${r.period_code}</td>
                                    <td class="num">${fmtId(r.qty_outbound_box)}</td>
                                    <td class="num">${fmtId(r.qty_outbound_pallet)}</td>
                                    <td class="num">${fmtId(r.qty_inbound_box)}</td>
                                    <td class="num">${fmtId(r.qty_inbound_pallet)}</td>
                                    <td class="num">${fmtId(r.total_throughput_box)}</td>
                                    <td class="num">${fmtId(r.total_throughput_pallet)}</td>
                                </tr>
                            `;
                            });
                            $('#s2MonthlyTbody').html(mHtml);
                        }

                        // === RENDER SLIDE 3 STATS ===
                        const st = res.slide3.stats;
                        const lw = res.slide3.last_week;
                        $('#s3UpdateDate').text(`Update : ${res.slide1.update_date_label}`);

                        $('#stTotalOut').text(fmtId(st.total_outbound));
                        $('#stTotalIn').text(fmtId(st.total_inbound));
                        $('#stGap').text(fmtId(st.gap));
                        $('#stMaxOut').text(fmtId(st.max_outbound));
                        $('#stMinOut').text(fmtId(st.min_outbound));
                        $('#stAvgOut').text(fmtId(st.avg_outbound));
                        $('#stMaxIn').text(fmtId(st.max_inbound));
                        $('#stMinIn').text(fmtId(st.min_inbound));
                        $('#stAvgIn').text(fmtId(st.avg_inbound));

                        const outArrow = lw.diff_outbound >= 0 ?
                            `<span class="diff-arrow-up">&uarr;</span>` :
                            `<span class="diff-arrow-down">&darr;</span>`;
                        const inArrow = lw.diff_inbound >= 0 ?
                            `<span class="diff-arrow-up">&uarr;</span>` :
                            `<span class="diff-arrow-down">&darr;</span>`;

                        $('#stLastWeekOut').html(
                            `${fmtId(lw.outbound)} ( ${fmtId(lw.diff_outbound)} ${outArrow} )`);
                        $('#stLastWeekIn').html(
                            `${fmtId(lw.inbound)} ( ${fmtId(lw.diff_inbound)} ${inArrow} )`);

                        // === RENDER SLIDE 4 SUMMARY & TABLE ===
                        const s4 = res.slide4 || {};
                        const s4Sum = s4.summary || {};
                        const s4Prev = s4Sum.prev_week || {};
                        const s4Curr = s4Sum.current_week || {};

                        $('#s4UpdateDate').text(`Update : ${res.slide1.update_date_label}`);
                        $('#s4PrevWeekTitle').text(s4Prev.label || 'Week -');
                        $('#s4PrevPlan').text(fmtId(s4Prev.plan));
                        $('#s4PrevActual').text(fmtId(s4Prev.actual));
                        $('#s4PrevPct').text(fmtPctId(s4Prev.fulfillment_pct, 2));

                        $('#s4CurrWeekTitle').text(s4Curr.label || 'Week -');
                        $('#s4CurrPlan').text(fmtId(s4Curr.plan));
                        $('#s4CurrActual').text(fmtId(s4Curr.actual));
                        $('#s4CurrPct').text(fmtPctId(s4Curr.fulfillment_pct, 2));

                        $('#s4AvgBas').text(fmtId(s4Sum.avg_outbound_bas));
                        $('#s4AvgSmu').text(fmtId(s4Sum.avg_outbound_smu));

                        const s4Rows = s4.table || [];
                        if (s4Rows.length === 0) {
                            $('#s4TableTbody').html(
                                '<tr><td colspan="10" class="text-center py-3 text-muted">Belum ada data Plan Vs Actual pada minggu ini.</td></tr>'
                            );
                        } else {
                            let s4Html = '';
                            s4Rows.forEach(r => {
                                const pctCls = Number(r.pct_actual_vs_plan) >= 100 ? 'pct-good' :
                                    'pct-bad';
                                s4Html += `
                                <tr>
                                    <td class="text-center font-monospace fw-semibold">${r.date_label}</td>
                                    <td class="num">${fmtId(r.scm_plan_box)}</td>
                                    <td class="num">${fmtId(r.outbound_bas_box)}</td>
                                    <td class="num">${fmtId(r.outbound_bas_pallet)}</td>
                                    <td class="num">${fmtId(r.outbound_smu_box)}</td>
                                    <td class="num">${fmtId(r.outbound_smu_pallet)}</td>
                                    <td class="num fw-semibold">${fmtId(r.outbound_total_box)}</td>
                                    <td class="num fw-semibold">${fmtId(r.outbound_total_pallet)}</td>
                                    <td class="${pctCls}">${fmtPctId(r.pct_actual_vs_plan, 2)}</td>
                                    <td class="num">${fmtPctId(r.pct_gap_actual_vs_plan, 2)}</td>
                                </tr>`;
                            });
                            $('#s4TableTbody').html(s4Html);
                        }

                        // Slide 5
                        const s5 = res.slide5 || {};
                        $('#s5UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        const s5Kpi = s5.kpi || {};
                        $('#s5KpiSub').text(`YTD ${res.prev_year || ''} : ${fmtId(s5Kpi.ytd_prev || 0)}`);
                        $('#s5KpiMain').text(fmtId(s5Kpi.ytd_current || 0));
                        const s5Diff = Number(s5Kpi.diff || 0);
                        $('#s5KpiDiff')
                            .text((s5Diff >= 0 ? '↑+' : '↓') + fmtId(s5Diff))
                            .css('color', s5Diff >= 0 ? '#15803d' : '#dc2626');
                        const s5Mp = s5.mp_detail || {};
                        $('#s5MpSmu').text(s5Mp.smu ?? 8);
                        $('#s5MpBas').text(s5Mp.bas ?? 19);
                        $('#s5MpTotal').text(s5Mp.total ?? 27);
                        const s5Rows = s5.monthly_table || [];
                        const s5Max = Math.max(0, ...s5Rows.map(x => Number(x.box_per_mp || 0)));
                        let s5Html = '';
                        s5Rows.forEach(r => {
                            const val = Number(r.box_per_mp || 0);
                            const hi = s5Max > 0 && val === s5Max ? 'is-highlight' : '';
                            s5Html +=
                                `<tr class="${hi}"><td>${r.month_short}</td><td class="text-end">${val > 0 ? fmtId(val) : '-'}</td></tr>`;
                        });
                        $('#s5TableTbody').html(s5Html);

                        // Slide 6
                        const s6 = res.slide6 || {};
                        $('#s6YearLabel').text(res.year || '');
                        const s6Kpi = s6.kpi || {};
                        $('#s6KpiSub').text(`Target ${res.year || ''} = ${fmtId(s6Kpi.target || 0)} Box/MP`);
                        $('#s6KpiMain').text(fmtId(s6Kpi.ytd_current || 0));
                        const s6Diff = Number(s6Kpi.diff || 0);
                        $('#s6KpiDiff')
                            .text((s6Diff >= 0 ? '↑+' : '↓') + fmtId(s6Diff))
                            .css('color', s6Diff >= 0 ? '#15803d' : '#dc2626');
                        const s6Mp = s6.mp_detail || {};
                        $('#s6MpDetail').text(s6Mp.detail_text || '-');
                        $('#s6MpTotal').text(s6Mp.total ?? 19);
                        const s6Rows = s6.monthly_table || [];
                        const s6Max = Math.max(0, ...s6Rows.map(x => Number(x.box_per_mp || 0)));
                        let s6Html = '';
                        s6Rows.forEach(r => {
                            const val = Number(r.box_per_mp || 0);
                            const hi = s6Max > 0 && val === s6Max ? 'is-highlight' : '';
                            s6Html +=
                                `<tr class="${hi}"><td>${r.month_short}</td><td class="text-end">${val > 0 ? fmtId(val) : '-'}</td></tr>`;
                        });
                        $('#s6TableTbody').html(s6Html);

                        // Slide 7
                        const s7 = res.slide7 || {};
                        $('#s7UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s7ChartTitle').text(`% Overtime ${res.year || ''} Vs ${res.prev_year || ''}`);
                        $('#s7DetailCurr').text(
                            `AVG. % Overtime MTD ${res.year || ''} = ${fmtPctId(s7.mtd_current || 0, 2)}`);
                        $('#s7DetailPrev').text(
                            `AVG. % Overtime MTD ${res.prev_year || ''} = ${fmtPctId(s7.mtd_prev || 0, 2)}`);
                        const s7Diff = Number(s7.mtd_diff || 0);
                        $('#s7DetailDiff')
                            .text(
                                `*% Overtime MTD ${res.year || ''} Vs ${res.prev_year || ''} = ${(s7Diff > 0 ? '+' : '') + fmtPctId(s7Diff, 2)}`
                            )
                            .css('color', s7Diff <= 0 ? '#15803d' : '#dc2626');

                        // Slide 8
                        const s8 = res.slide8 || {};
                        const s8Kpi = s8.kpi || {};
                        $('#s8UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s8PeriodRange').text(s8.period_label || '-');
                        $('#s8KpiTotalTruk').text(fmtId(s8Kpi.total_vehicles || 0));
                        $('#s8KpiAvgDaily').text(Number(s8Kpi.avg_daily_checkin || 0).toFixed(1).replace('.',
                            ','));
                        $('#s8KpiAvgDurasi')
                            .text(s8Kpi.avg_tat_formatted || '0 mnt')
                            .css('color', Number(s8Kpi.avg_tat_min || 0) > 450 ? '#dc2626' : '#15803d');
                        $('#s8KpiOverSla').text(`${fmtId(s8Kpi.over_sla_count || 0)} Truk`);
                        $('#s8KpiOverSlaRate').text(
                            `${Number(s8Kpi.over_sla_rate || 0).toFixed(1).replace('.', ',')}% dari total truk`
                        );
                        $('#s8BadgeBottleneck').text(`Bottleneck: ${s8.primary_bottleneck || '-'}`);
                        const s8Daily = s8.daily_checkin || {};
                        $('#s8BadgeDailyAvg').text(
                            `Rerata: ${Number(s8Daily.avg_per_day || 0).toFixed(1).replace('.', ',')} / hari`
                        );
                        const s8Hourly = s8.hourly_checkin || {};
                        $('#s8BadgePeakHour').text(
                            `Peak: ${s8Hourly.peak_hour || '-'} (${fmtId(s8Hourly.peak_count || 0)} truk)`);

                        // Slide 9
                        const s9 = res.slide9 || {};
                        $('#s9UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s9NoteText').text(s9.note || '*Belum ada data WPM Inventory.');
                        const s9Zones = s9.zones || [];
                        let s9Html = '';
                        s9Zones.forEach(z => {
                            const pctCls = Number(z.pct || 0) >= 85 ? 'pct-warn' : 'pct-ok';
                            s9Html += `
                                <tr>
                                    <td class="fw-semibold">${z.name}</td>
                                    <td class="text-end">${fmtId(z.kapasitas)}</td>
                                    <td class="text-end">${fmtId(z.actual)}</td>
                                    <td class="diff-ok">${fmtId(z.diff)}</td>
                                    <td class="${pctCls}">${Math.round(Number(z.pct || 0))}%</td>
                                </tr>`;
                        });
                        $('#s9TableTbody').html(s9Html);
                        const s9Tot = s9.total || { kapasitas: 1800, actual: 0, diff: 1800, pct: 0 };
                        const totPctCls = Number(s9Tot.pct || 0) >= 85 ? 'pct-warn' : 'pct-ok';
                        $('#s9TableTfoot').html(`
                            <tr>
                                <td>Total</td>
                                <td class="text-end">${fmtId(s9Tot.kapasitas)}</td>
                                <td class="text-end">${fmtId(s9Tot.actual)}</td>
                                <td class="diff-ok">${fmtId(s9Tot.diff)}</td>
                                <td class="${totPctCls}">${Math.round(Number(s9Tot.pct || 0))}%</td>
                            </tr>`);

                        // Slide 10
                        const s10 = res.slide10 || {};
                        $('#s10UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        const s10Rows = s10.rows || [];
                        let s10Body = '';
                        if (s10Rows.length === 0) {
                            s10Body = '<tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data WRM Total Capacity.</td></tr>';
                        } else {
                            s10Rows.forEach(r => {
                                const cls = r.row_type === 'unusable' ? 's10-row-unusable'
                                    : (r.row_type === 'pas' ? 's10-row-pas'
                                    : (r.row_type === 'unused' ? 's10-row-unused' : ''));
                                s10Body += `<tr class="${cls}">
                                    <td class="font-monospace">${r.mid || ''}</td>
                                    <td class="fw-semibold">${r.description || ''}</td>
                                    <td class="text-end">${fmtId(r.wrm3)}</td>
                                    <td class="text-end">${r.row_type === 'unused' ? '' : fmtId(r.wrm5)}</td>
                                    <td class="text-end">${r.row_type === 'unused' ? '' : fmtId(r.wrm6)}</td>
                                    <td class="text-end fw-semibold">${fmtId(r.aktual_whu)}</td>
                                    <td class="text-end">${r.whu_max_ppic !== null && r.whu_max_ppic !== undefined ? fmtId(r.whu_max_ppic) : ''}</td>
                                </tr>`;
                            });
                        }
                        $('#s10TableTbody').html(s10Body);
                        const s10Sum = s10.summary || {};
                        const akt = s10Sum.aktual_stock || {};
                        const maxC = s10Sum.max_capacity || {};
                        const pctW = s10Sum.pct_whu || {};
                        $('#s10TableTfoot').html(`
                            <tr class="fw-bold">
                                <td colspan="2">AKTUAL STOCK (PALLET)</td>
                                <td class="text-end">${fmtId(akt.wrm3)}</td>
                                <td class="text-end">${fmtId(akt.wrm5)}</td>
                                <td class="text-end">${fmtId(akt.wrm6)}</td>
                                <td class="text-end">${fmtId(akt.total)}</td>
                                <td class="text-end">${fmtId(akt.total)}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td colspan="2">Max Capacity (Pallet)</td>
                                <td class="text-end">${fmtId(maxC.wrm3)}</td>
                                <td class="text-end">${fmtId(maxC.wrm5)}</td>
                                <td class="text-end">${fmtId(maxC.wrm6)}</td>
                                <td class="text-end">${fmtId(maxC.total)}</td>
                                <td class="text-end">${fmtId(maxC.ppic)}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td colspan="2">% WHU</td>
                                <td class="text-end">${fmtPctId(pctW.wrm3, 2)}</td>
                                <td class="text-end">${fmtPctId(pctW.wrm5, 2)}</td>
                                <td class="text-end">${fmtPctId(pctW.wrm6, 2)}</td>
                                <td class="text-end s10-pct-hi">${fmtPctId(pctW.total, 2)}</td>
                                <td class="text-end s10-pct-hi">${fmtPctId(pctW.ppic, 2)}</td>
                            </tr>
                        `);

                        // Slide 11
                        const s11 = res.slide11 || {};
                        $('#s11UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s11Highlights').html((s11.highlights || []).map(h => `<li>${h}</li>`).join(''));

                        // Slide 12
                        const s12 = res.slide12 || {};
                        $('#s12UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s12Highlights').html((s12.highlights || []).map(h => `<li>${h}</li>`).join(''));

                        // Slide 13
                        const s13 = res.slide13 || {};
                        $('#s13UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s13AvgNote').text(`*Average last 26 weeks = ${Number(s13.avg_last_26_weeks || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} Kg /Day`);

                        // Slide 14
                        const s14 = res.slide14 || {};
                        $('#s14UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s14MonthlyTitle').text(`% Susut ${s14.year || res.year}`);
                        $('#s14DetailTitle').text(`Detail Susut ${s14.year || res.year}`);
                        let s14Body = '';
                        (s14.table_rows || []).forEach(r => {
                            s14Body += `<tr>
                                <td>${r.material}</td>
                                <td class="text-end">${fmtId(r.qty_susut)}</td>
                                <td class="text-end">${fmtId(r.qty_transfer)}</td>
                                <td class="text-end">${fmtPctId(r.pct_susut, 3)}</td>
                            </tr>`;
                        });
                        const s14Ytd = s14.ytd || {};
                        const s14Inc = s14.inc_waste || {};
                        s14Body += `
                            <tr class="fw-bold">
                                <td>YTD ${s14.year || res.year}</td>
                                <td class="text-end">${fmtId(s14Ytd.qty_susut)}</td>
                                <td class="text-end">${fmtId(s14Ytd.qty_transfer)}</td>
                                <td class="text-end">${fmtPctId(s14Ytd.pct_susut, 3)}</td>
                            </tr>
                            <tr class="s14-row-spacer"><td colspan="4"></td></tr>
                            <tr>
                                <td>SUSUT WCP</td>
                                <td class="text-end">${fmtId(s14.susut_wcp)}</td>
                                <td class="s14-cell-yellow"></td>
                                <td class="s14-cell-yellow"></td>
                            </tr>
                            <tr>
                                <td>% SUSUT INC WASTE</td>
                                <td class="text-end">${fmtId(s14Inc.qty_susut)}</td>
                                <td class="text-end">${fmtId(s14Inc.qty_transfer)}</td>
                                <td class="text-end">${fmtPctId(s14Inc.pct_susut, 3)}</td>
                            </tr>
                            <tr>
                                <td>SELISIH</td>
                                <td class="s14-cell-yellow"></td>
                                <td class="s14-cell-yellow"></td>
                                <td class="text-end">${fmtPctId(s14.selisih_pct, 3)}</td>
                            </tr>`;
                        $('#s14TableTbody').html(s14Body);

                        // Slide 15
                        const s15 = res.slide15 || {};
                        const g15 = s15.glukosa || {};
                        const f15 = s15.fruktosa || {};
                        $('#s15UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s15GlukTitle').text(`SPACE TANKI GLUKOSA (B008) / MAX ${fmtId(g15.max_ton || 540)} TON`);
                        $('#s15FrukTitle').text(`SPACE TANKI FRUKTOSA (B009) / MAX ${fmtId(f15.max_ton || 1200)} TON`);
                        $('#s15TankTable').html(`
                            <thead>
                                <tr>
                                    <th style="width:38%"></th>
                                    <th class="s15-hdr-gluk">TANKI 400<br>B008<br>GLUKOSA</th>
                                    <th class="s15-hdr-fruk">TANKI 960<br>B009<br>HFCS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>AKTUAL STOCK (KG)</td><td class="text-end">${fmtId(g15.aktual_kg)}</td><td class="text-end">${fmtId(f15.aktual_kg)}</td></tr>
                                <tr><td>STOCK SAP (KG)</td><td class="text-end">${fmtId(g15.sap_kg)}</td><td class="text-end">${fmtId(f15.sap_kg)}</td></tr>
                                <tr><td>STOCK HMI (KG)</td><td class="text-end">${fmtId(g15.hmi_kg)}</td><td class="text-end">${fmtId(f15.hmi_kg)}</td></tr>
                                <tr class="s15-row-diff"><td>DIFF AKTUAL VS SAP</td><td class="text-end">${fmtId(g15.diff_sap)}</td><td class="text-end">${fmtId(f15.diff_sap)}</td></tr>
                            </tbody>`);
                        $('#s15SelisihGlukosa').text(`${Number(g15.pct_diff_sap || 0).toFixed(2)}%`);
                        $('#s15SelisihFruktosa').text(`${Number(f15.pct_diff_sap || 0).toFixed(2)}%`);
                        const s15Notes = s15.notes || [];
                        $('#s15NoteList').html(s15Notes.length ? s15Notes.map(n => `<li>${n}</li>`).join('') : '<li class="text-muted">Belum ada catatan.</li>');

                        if (currentSlide === 2) renderSlide2Donut(res);
                        if (currentSlide === 3) renderSlide3Charts(res);
                        if (currentSlide === 4) renderSlide4Charts(res);
                        if (currentSlide === 5) renderSlide5Charts(res);
                        if (currentSlide === 6) renderSlide6Charts(res);
                        if (currentSlide === 7) renderSlide7Charts(res);
                        if (currentSlide === 8) renderSlide8Charts(res);
                        if (currentSlide === 9) renderSlide9Charts(res);
                        if (currentSlide === 11) renderSlide11Charts(res);
                        if (currentSlide === 12) renderSlide12Charts(res);
                        if (currentSlide === 13) renderSlide13Charts(res);
                        if (currentSlide === 14) renderSlide14Charts(res);
                        if (currentSlide === 15) renderSlide15Charts(res);
                        if (currentSlide === 16) renderSlide16Charts(res);
                        if (currentSlide === 17) renderSlide17Charts(res);

                        // Slide 17 Solar
                        const s17 = res.slide17 || {};
                        $('#s17UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s17Highlights').html((s17.highlights || []).map(h => `<li>${h}</li>`).join(''));

                        // Slide 18 Outstanding PO Import
                        $('#s18UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        renderSlide18(res.slide18 || {});

                        // Slide 19-22
                        $('#s19UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        renderSlide19(res.slide19 || {});
                        renderSlide20(res.slide20 || {});
                        renderSlide21(res.slide21 || {});
                        renderSlide22(res.slide22 || {});

                        // Slide 16 summary
                        const s16 = res.slide16 || {};
                        $('#s16UpdateDate').text((res.slide1 && res.slide1.update_date_label) || '-');
                        $('#s16SummaryTable').html(`
                            <tr>
                                <td style="width:55%">Stock ${s16.stock_date_label || '-'}</td>
                                <td class="text-end s16-soh-cell" style="width:22%">${fmtId(s16.stock_on_hand)}</td>
                                <td style="width:23%">Ton</td>
                            </tr>
                            <tr>
                                <td>Ratarata reservasi</td>
                                <td class="text-end fw-semibold">${fmtId(s16.avg_reservasi)}</td>
                                <td>Ton</td>
                            </tr>
                            <tr>
                                <td>XDays</td>
                                <td class="text-end fw-semibold">${fmtId(s16.xdays)}</td>
                                <td>Hari</td>
                            </tr>
                            <tr>
                                <td>Stok cukup Sampai</td>
                                <td colspan="2" class="text-center fw-semibold">${s16.cukup_sampai || '-'}</td>
                            </tr>
                        `);
                    });
                }

                function renderSlide2Donut(res) {
                    if (chartDonut) {
                        chartDonut.destroy();
                        chartDonut = null;
                    }
                    const d = res.slide2.donut;
                    $('#lblDonutActual').text(`Actual ${res.year}`);
                    chartDonut = new ApexCharts(document.querySelector('#chartSlide2Donut'), {
                        chart: {
                            type: 'donut',
                            width: 155,
                            height: 155,
                            sparkline: {
                                enabled: true
                            },
                            animations: {
                                enabled: true,
                                speed: 450
                            }
                        },
                        series: [Number(d.actual_pct || 0), Number(d.gap_pct || 0)],
                        labels: [`Actual ${res.year}`, 'Gap vs Target'],
                        colors: ['#69a64d', '#ea4335'],
                        legend: {
                            show: false
                        },
                        dataLabels: {
                            enabled: true,
                            formatter: val => val.toFixed(1).replace('.', ',') + '%',
                            style: {
                                fontSize: '11.5px',
                                fontWeight: 'bold'
                            }
                        },
                        plotOptions: {
                            pie: {
                                customScale: 1,
                                offsetY: 0,
                                donut: {
                                    size: '52%'
                                }
                            }
                        },
                        stroke: {
                            width: 0
                        }
                    });
                    chartDonut.render();
                }

                function renderSlide3Charts(res) {
                    // Destroy dulu sebelum mengukur ulang tinggi container agar min-height ApexCharts tidak menumpuk
                    if (chartDaily) {
                        chartDaily.destroy();
                        chartDaily = null;
                    }
                    if (chartTrend) {
                        chartTrend.destroy();
                        chartTrend = null;
                    }

                    const dailyEl = document.getElementById('chartSlide3Daily');
                    const trendEl = document.getElementById('chartSlide3Trend');
                    $(dailyEl).removeAttr('style').empty();
                    $(trendEl).removeAttr('style').empty();

                    const dailyBoxH = Math.max(200, (dailyEl.clientHeight || 280) - 10);
                    const trendBoxH = Math.max(200, (trendEl.clientHeight || 280) - 10);

                    // 1. Monthly Daily Inbound vs Outbound Bar Chart (tgl 1 - now)
                    const daily = res.slide3.daily_chart || [];
                    const isDense = daily.length > 10;
                    chartDaily = new ApexCharts(dailyEl, {
                        chart: {
                            type: 'bar',
                            height: dailyBoxH,
                            toolbar: {
                                show: false
                            }
                        },
                        series: [{
                                name: 'Qty Outbound Pallet',
                                data: daily.map(x => Math.round(x.outbound_pal))
                            },
                            {
                                name: 'Qty Inbound Pallet',
                                data: daily.map(x => Math.round(x.inbound_pal))
                            }
                        ],
                        xaxis: {
                            categories: daily.map(x => x.day_label),
                            labels: {
                                style: {
                                    fontSize: daily.length > 15 ? '10px' : '12px',
                                    fontWeight: 600
                                }
                            }
                        },
                        colors: ['#3b82f6', '#ea4335'],
                        plotOptions: {
                            bar: {
                                columnWidth: daily.length > 12 ? '78%' : '62%',
                                borderRadius: 3,
                                dataLabels: {
                                    position: 'top',
                                    orientation: isDense ? 'vertical' : 'horizontal'
                                }
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            formatter: v => fmtId(v),
                            offsetY: isDense ? 5 : -15,
                            style: {
                                fontSize: daily.length > 12 ? '9px' : '11px',
                                colors: ['#1e3a8a', '#991b1b']
                            }
                        },
                        tooltip: {
                            x: {
                                formatter: function(val, opts) {
                                    const item = daily[opts.dataPointIndex];
                                    return item ? item.full_date : val;
                                }
                            }
                        },
                        legend: {
                            position: 'bottom',
                            fontSize: '12px'
                        },
                        yaxis: {
                            labels: {
                                formatter: v => fmtId(v)
                            }
                        }
                    });
                    chartDaily.render();

                    // 2. Weekly Trend Bar + Trendline
                    const trend = res.slide3.weekly_trend || [];
                    chartTrend = new ApexCharts(trendEl, {
                        chart: {
                            type: 'line',
                            height: trendBoxH,
                            toolbar: {
                                show: false
                            }
                        },
                        series: [{
                                name: 'Outbound Pallet',
                                type: 'column',
                                data: trend.map(x => Math.round(x.outbound_pallet))
                            },
                            {
                                name: 'Trend',
                                type: 'line',
                                data: trend.map(x => Math.round(x.trend))
                            }
                        ],
                        xaxis: {
                            categories: trend.map(x => String(x.week_number)),
                            labels: {
                                style: {
                                    fontSize: '11px',
                                    fontWeight: 600
                                }
                            }
                        },
                        colors: ['#3b82f6', '#93c5fd'],
                        stroke: {
                            width: [0, 3],
                            curve: 'straight'
                        },
                        plotOptions: {
                            bar: {
                                columnWidth: '62%',
                                borderRadius: 2
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            enabledOnSeries: [0],
                            formatter: v => fmtId(v),
                            offsetY: -8,
                            style: {
                                fontSize: '10px',
                                colors: ['#2563eb']
                            },
                            background: {
                                enabled: false
                            }
                        },
                        legend: {
                            show: false
                        },
                        yaxis: {
                            labels: {
                                formatter: v => fmtId(v)
                            }
                        }
                    });
                    if (chartTrend) chartTrend.render();
                }

                function renderSlide4Charts(res) {
                    if (chartSlide4) {
                        chartSlide4.destroy();
                        chartSlide4 = null;
                    }
                    const el = document.getElementById('chartSlide4Outbound');
                    $(el).removeAttr('style').empty();

                    const boxH = Math.max(200, (el.clientHeight || 250) - 10);
                    const rows = (res.slide4 && res.slide4.chart) ? res.slide4.chart : [];
                    const isDense = rows.length > 10;

                    chartSlide4 = new ApexCharts(el, {
                        chart: {
                            type: 'line',
                            height: boxH,
                            toolbar: {
                                show: false
                            }
                        },
                        series: [{
                                name: 'Qty Pal',
                                type: 'column',
                                data: rows.map(x => Math.round(x.qty_pal || 0))
                            },
                            {
                                name: 'Jumlah Mobil',
                                type: 'column',
                                data: rows.map(x => Math.round(x.qty_mobil || 0))
                            },
                            {
                                name: 'Jam Lembur',
                                type: 'line',
                                data: rows.map(x => Number(x.jam_lembur || 0))
                            }
                        ],
                        xaxis: {
                            categories: rows.map(x => x.day_label),
                            labels: {
                                style: {
                                    fontSize: rows.length > 15 ? '10px' : '12px',
                                    fontWeight: 600
                                }
                            }
                        },
                        colors: ['#808080', '#22c55e', '#2563eb'],
                        stroke: {
                            width: [0, 0, 2],
                            curve: 'straight'
                        },
                        markers: {
                            size: [0, 0, 5],
                            strokeWidth: 2,
                            strokeColors: '#ffffff'
                        },
                        plotOptions: {
                            bar: {
                                columnWidth: rows.length > 12 ? '76%' : '58%',
                                borderRadius: 2,
                                dataLabels: {
                                    position: 'top',
                                    orientation: isDense ? 'vertical' : 'horizontal'
                                }
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            formatter: (val, opt) => opt.seriesIndex === 2 ?
                                Number(val || 0).toLocaleString('id-ID', {
                                    maximumFractionDigits: 1
                                }) : fmtId(val),
                            offsetY: isDense ? 3 : -10,
                            style: {
                                fontSize: rows.length > 12 ? '9px' : '10.5px',
                                colors: ['#111827', '#14532d', '#2563eb']
                            },
                            background: {
                                enabled: false
                            }
                        },
                        tooltip: {
                            x: {
                                formatter: (val, opts) => {
                                    const item = rows[opts.dataPointIndex];
                                    return item ? item.full_date : val;
                                }
                            }
                        },
                        legend: {
                            position: 'bottom',
                            fontSize: '12px'
                        },
                        yaxis: [{
                                seriesName: 'Qty Pal',
                                min: 0,
                                labels: {
                                    formatter: v => fmtId(v)
                                }
                            },
                            {
                                seriesName: 'Jumlah Mobil',
                                opposite: true,
                                min: 0,
                                labels: {
                                    formatter: v => fmtId(v)
                                }
                            },
                            {
                                seriesName: 'Jumlah Mobil',
                                opposite: true,
                                show: false
                            }
                        ]
                    });
                    chartSlide4.render();
                }

                function renderSlide5Charts(res) {
                    if (chartSlide5) {
                        chartSlide5.destroy();
                        chartSlide5 = null;
                    }
                    const el = document.getElementById('chartSlide5');
                    if (!el || !res || !res.slide5) return;

                    const c = res.slide5.chart || {};
                    const cats = c.categories || [];
                    const inbound = c.qty_inbound || [];
                    const outbound = c.qty_outbound || [];
                    const boxPerMp = c.box_per_mp || [];

                    chartSlide5 = new ApexCharts(el, {
                        chart: {
                            type: 'line',
                            height: '94%',
                            parentHeightOffset: 0,
                            toolbar: {
                                show: false
                            },
                            animations: {
                                enabled: true,
                                speed: 600
                            }
                        },
                        series: [{
                                name: 'Qty Inbound',
                                type: 'column',
                                data: inbound
                            },
                            {
                                name: 'Qty Outbound',
                                type: 'column',
                                data: outbound
                            },
                            {
                                name: 'Box /Mp',
                                type: 'line',
                                data: boxPerMp
                            }
                        ],
                        colors: ['#2563eb', '#dc2626', '#16a34a'],
                        stroke: {
                            width: [0, 0, 3],
                            curve: 'straight'
                        },
                        plotOptions: {
                            bar: {
                                columnWidth: '62%',
                                borderRadius: 2,
                                dataLabels: {
                                    position: 'top'
                                }
                            }
                        },
                        markers: {
                            size: [0, 0, 5],
                            strokeWidth: 2,
                            hover: {
                                size: 7
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            enabledOnSeries: [0, 1, 2],
                            offsetY: -8,
                            formatter: v => v > 0 ? fmtId(v) : '',
                            style: {
                                fontSize: '10px',
                                fontWeight: 700,
                                colors: ['#2563eb', '#dc2626', '#16a34a']
                            },
                            background: {
                                enabled: true,
                                foreColor: '#ffffff',
                                borderRadius: 3,
                                padding: 3,
                                opacity: 0.95,
                                borderWidth: 0
                            }
                        },
                        xaxis: {
                            categories: cats,
                            labels: {
                                style: {
                                    fontSize: '11px',
                                    colors: '#111827',
                                    fontWeight: 600
                                }
                            }
                        },
                        yaxis: [{
                                min: 0,
                                labels: {
                                    formatter: v => fmtId(v),
                                    style: {
                                        fontSize: '11px',
                                        colors: '#374151'
                                    }
                                }
                            },
                            {
                                min: 0,
                                show: false
                            },
                            {
                                opposite: true,
                                min: 0,
                                labels: {
                                    formatter: v => fmtId(v),
                                    style: {
                                        fontSize: '11px',
                                        colors: '#166534',
                                        fontWeight: 600
                                    }
                                }
                            }
                        ],
                        legend: {
                            position: 'bottom',
                            offsetY: -2,
                            fontSize: '12px',
                            labels: {
                                colors: '#111827'
                            }
                        },
                        grid: {
                            borderColor: '#e5e7eb',
                            padding: {
                                bottom: 8
                            }
                        },
                        tooltip: {
                            shared: true,
                            intersect: false,
                            y: {
                                formatter: v => fmtId(v)
                            }
                        }
                    });
                    chartSlide5.render();
                }

                function renderSlide6Charts(res) {
                    if (chartSlide6) {
                        chartSlide6.destroy();
                        chartSlide6 = null;
                    }
                    const el = document.getElementById('chartSlide6');
                    if (!el || !res || !res.slide6) return;

                    const c = res.slide6.chart || {};
                    const cats = c.categories || [];
                    const vals = c.box_per_mp || [];

                    chartSlide6 = new ApexCharts(el, {
                        chart: {
                            type: 'bar',
                            height: '94%',
                            parentHeightOffset: 0,
                            toolbar: {
                                show: false
                            },
                            animations: {
                                enabled: true,
                                speed: 600
                            }
                        },
                        series: [{
                            name: 'Box/MP',
                            data: vals
                        }],
                        colors: ['#84bd68'],
                        plotOptions: {
                            bar: {
                                columnWidth: '58%',
                                borderRadius: 2,
                                dataLabels: {
                                    position: 'top'
                                }
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            offsetY: -18,
                            formatter: v => v > 0 ? fmtId(v) : '',
                            style: {
                                fontSize: '11px',
                                fontWeight: 700,
                                colors: ['#166534']
                            }
                        },
                        xaxis: {
                            categories: cats,
                            labels: {
                                style: {
                                    fontSize: '11px',
                                    colors: '#111827',
                                    fontWeight: 600
                                }
                            }
                        },
                        yaxis: {
                            min: 0,
                            labels: {
                                formatter: v => fmtId(v),
                                style: {
                                    fontSize: '11px',
                                    colors: '#374151'
                                }
                            }
                        },
                        legend: {
                            position: 'bottom',
                            offsetY: -2,
                            showForSingleSeries: true,
                            fontSize: '12px',
                            labels: {
                                colors: '#111827'
                            }
                        },
                        grid: {
                            borderColor: '#e5e7eb',
                            padding: {
                                bottom: 8
                            }
                        },
                        tooltip: {
                            y: {
                                formatter: v => fmtId(v) + ' Box/MP'
                            }
                        }
                    });
                    chartSlide6.render();
                }

                function renderSlide7Charts(res) {
                    if (chartSlide7) {
                        chartSlide7.destroy();
                        chartSlide7 = null;
                    }
                    const el = document.getElementById('chartSlide7');
                    if (!el || !res || !res.slide7) return;

                    const s7 = res.slide7;
                    const cats = s7.categories || [];
                    const pctCurr = s7.pct_current || [];
                    const pctPrev = s7.pct_prev || [];
                    const pctDiff = s7.pct_diff || [];

                    chartSlide7 = new ApexCharts(el, {
                        chart: {
                            type: 'line',
                            height: '94%',
                            parentHeightOffset: 0,
                            toolbar: {
                                show: false
                            },
                            animations: {
                                enabled: true,
                                speed: 600
                            }
                        },
                        series: [{
                                name: `% Overtime ${res.year || ''}`,
                                type: 'column',
                                data: pctCurr
                            },
                            {
                                name: `% Overtime ${res.prev_year || ''}`,
                                type: 'column',
                                data: pctPrev
                            },
                            {
                                name: 'M1',
                                type: 'line',
                                data: pctDiff
                            }
                        ],
                        colors: ['#2563eb', '#dc2626', '#16a34a'],
                        stroke: {
                            width: [0, 0, 3],
                            curve: 'straight'
                        },
                        plotOptions: {
                            bar: {
                                columnWidth: '62%',
                                borderRadius: 2,
                                dataLabels: {
                                    position: 'top'
                                }
                            }
                        },
                        markers: {
                            size: [0, 0, 5],
                            strokeWidth: 2,
                            hover: {
                                size: 7
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            enabledOnSeries: [0, 1, 2],
                            offsetY: -8,
                            formatter: (v, opts) => {
                                if (v === null || v === undefined) return '';
                                if (opts.seriesIndex < 2 && Number(v) === 0) return '';
                                return fmtPctId(v, 2);
                            },
                            style: {
                                fontSize: '9.5px',
                                fontWeight: 700,
                                colors: ['#2563eb', '#dc2626', '#16a34a']
                            },
                            background: {
                                enabled: true,
                                foreColor: '#ffffff',
                                borderRadius: 3,
                                padding: 2,
                                opacity: 0.95,
                                borderWidth: 0
                            }
                        },
                        xaxis: {
                            categories: cats,
                            labels: {
                                rotate: -35,
                                style: {
                                    fontSize: '11px',
                                    colors: '#111827',
                                    fontWeight: 600
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                formatter: v => fmtPctId(v, 2),
                                style: {
                                    fontSize: '11px',
                                    colors: '#374151'
                                }
                            }
                        },
                        legend: {
                            position: 'bottom',
                            offsetY: -2,
                            fontSize: '12px',
                            labels: {
                                colors: '#111827'
                            }
                        },
                        grid: {
                            borderColor: '#e5e7eb',
                            padding: {
                                bottom: 8
                            }
                        },
                        tooltip: {
                            shared: true,
                            intersect: false,
                            y: {
                                formatter: v => fmtPctId(v, 2)
                            }
                        }
                    });
                    chartSlide7.render();
                }

                function renderSlide8Charts(res) {
                    [chartSlide8Stages, chartSlide8Weekly, chartSlide8Daily, chartSlide8Hourly].forEach(c => {
                        if (c) c.destroy();
                    });
                    chartSlide8Stages = chartSlide8Weekly = chartSlide8Daily = chartSlide8Hourly = null;
                    if (!res || !res.slide8) return;

                    const s8 = res.slide8;

                    // 1. Durasi Tahapan Operasional
                    const elStages = document.getElementById('chartSlide8Stages');
                    const stages = s8.stages || [];
                    if (elStages) {
                        const bottleneck = s8.primary_bottleneck || '';
                        chartSlide8Stages = new ApexCharts(elStages, {
                            chart: {
                                type: 'bar',
                                height: '94%',
                                parentHeightOffset: 0,
                                toolbar: {
                                    show: false
                                },
                                animations: {
                                    enabled: true,
                                    speed: 550
                                }
                            },
                            series: [{
                                name: 'Avg Durasi (Mnt)',
                                data: stages.map(s => Number(s.avg_min || 0))
                            }],
                            colors: stages.map(s => s.name === bottleneck ? '#dc2626' : '#2563eb'),
                            plotOptions: {
                                bar: {
                                    horizontal: true,
                                    distributed: true,
                                    barHeight: '62%',
                                    borderRadius: 3,
                                    dataLabels: {
                                        position: 'top'
                                    }
                                }
                            },
                            legend: {
                                show: false
                            },
                            dataLabels: {
                                enabled: true,
                                offsetX: 6,
                                formatter: (val, opts) => (stages[opts.dataPointIndex] && stages[opts
                                    .dataPointIndex].avg_formatted) || `${val} mnt`,
                                style: {
                                    fontSize: '10.5px',
                                    fontWeight: 700,
                                    colors: ['#111827']
                                }
                            },
                            xaxis: {
                                categories: stages.map(s => s.name),
                                labels: {
                                    style: {
                                        fontSize: '10px',
                                        colors: '#374151'
                                    }
                                }
                            },
                            yaxis: {
                                labels: {
                                    style: {
                                        fontSize: '10.5px',
                                        colors: '#111827',
                                        fontWeight: 600
                                    },
                                    maxWidth: 170
                                }
                            },
                            grid: {
                                borderColor: '#e5e7eb',
                                padding: {
                                    right: 55
                                }
                            },
                            tooltip: {
                                y: {
                                    formatter: (v, opts) => (stages[opts.dataPointIndex] && stages[opts
                                        .dataPointIndex].avg_formatted) || `${v} mnt`
                                }
                            }
                        });
                        chartSlide8Stages.render();
                    }

                    // 2. Trend Truck Factory Duration Weekly
                    const elWeekly = document.getElementById('chartSlide8Weekly');
                    const weekly = s8.weekly_duration || [];
                    if (elWeekly) {
                        chartSlide8Weekly = new ApexCharts(elWeekly, {
                            chart: {
                                type: 'line',
                                height: '90%',
                                parentHeightOffset: 0,
                                toolbar: {
                                    show: false
                                },
                                animations: {
                                    enabled: true,
                                    speed: 550
                                }
                            },
                            series: [{
                                    name: 'Rerata Durasi (Jam)',
                                    type: 'column',
                                    data: weekly.map(w => Number(w.avg_duration_hours || 0))
                                },
                                {
                                    name: 'Total Truk',
                                    type: 'line',
                                    data: weekly.map(w => Number(w.total_trucks || 0))
                                },
                                {
                                    name: 'Truk > 7.5 Jam',
                                    type: 'line',
                                    data: weekly.map(w => Number(w.over_duration_count || 0))
                                }
                            ],
                            colors: ['#0ea5e9', '#10b981', '#ef4444'],
                            stroke: {
                                width: [0, 2.5, 2.5],
                                curve: 'smooth'
                            },
                            plotOptions: {
                                bar: {
                                    columnWidth: '42%',
                                    borderRadius: 3
                                }
                            },
                            markers: {
                                size: [0, 4, 4]
                            },
                            dataLabels: {
                                enabled: true,
                                enabledOnSeries: [0, 1, 2],
                                formatter: (v, opts) => opts.seriesIndex === 0 ? `${Number(v).toFixed(1)}j` :
                                    fmtId(v),
                                style: {
                                    fontSize: '9.5px',
                                    fontWeight: 700,
                                    colors: ['#0369a1', '#047857', '#b91c1c']
                                },
                                background: {
                                    enabled: true,
                                    foreColor: '#ffffff',
                                    borderRadius: 2,
                                    padding: 2,
                                    opacity: 0.9,
                                    borderWidth: 0
                                }
                            },
                            xaxis: {
                                categories: weekly.map(w => w.short_label || w.label),
                                labels: {
                                    style: {
                                        fontSize: '10.5px',
                                        colors: '#111827',
                                        fontWeight: 600
                                    }
                                }
                            },
                            yaxis: [{
                                    min: 0,
                                    labels: {
                                        formatter: v => `${Number(v).toFixed(0)}j`,
                                        style: {
                                            fontSize: '10px',
                                            colors: '#0284c7'
                                        }
                                    }
                                },
                                {
                                    min: 0,
                                    opposite: true,
                                    labels: {
                                        formatter: v => fmtId(v),
                                        style: {
                                            fontSize: '10px',
                                            colors: '#374151'
                                        }
                                    }
                                },
                                {
                                    min: 0,
                                    opposite: true,
                                    show: false
                                }
                            ],
                            legend: {
                                position: 'bottom',
                                offsetY: -4,
                                itemMargin: {
                                    vertical: 2
                                },
                                fontSize: '10.5px',
                                labels: {
                                    colors: '#111827'
                                }
                            },
                            grid: {
                                borderColor: '#e5e7eb',
                                padding: {
                                    bottom: 10
                                }
                            }
                        });
                        chartSlide8Weekly.render();
                    }

                    // 3. Total Kedatangan Truk & Rata Rata (Daily)
                    const elDaily = document.getElementById('chartSlide8Daily');
                    const dailySeries = (s8.daily_checkin && s8.daily_checkin.series) ? s8.daily_checkin.series : [];
                    if (elDaily) {
                        chartSlide8Daily = new ApexCharts(elDaily, {
                            chart: {
                                type: 'bar',
                                stacked: true,
                                height: '90%',
                                parentHeightOffset: 0,
                                toolbar: {
                                    show: false
                                },
                                animations: {
                                    enabled: true,
                                    speed: 550
                                }
                            },
                            series: [{
                                    name: 'Bongkaran',
                                    data: dailySeries.map(d => Number(d.bongkaran || 0))
                                },
                                {
                                    name: 'Muatan',
                                    data: dailySeries.map(d => Number(d.muatan || 0))
                                },
                                {
                                    name: 'Retur',
                                    data: dailySeries.map(d => Number(d.retur || 0))
                                }
                            ],
                            colors: ['#06b6d4', '#10b981', '#f59e0b'],
                            plotOptions: {
                                bar: {
                                    columnWidth: '62%',
                                    borderRadius: 2,
                                    dataLabels: {
                                        total: {
                                            enabled: true,
                                            style: {
                                                fontSize: '9px',
                                                fontWeight: 700,
                                                color: '#111827'
                                            }
                                        }
                                    }
                                }
                            },
                            dataLabels: {
                                enabled: false
                            },
                            xaxis: {
                                categories: dailySeries.map(d => d.label),
                                labels: {
                                    rotate: -45,
                                    style: {
                                        fontSize: '9.5px',
                                        colors: '#111827'
                                    }
                                }
                            },
                            yaxis: {
                                min: 0,
                                labels: {
                                    formatter: v => fmtId(v),
                                    style: {
                                        fontSize: '10px',
                                        colors: '#374151'
                                    }
                                }
                            },
                            legend: {
                                position: 'bottom',
                                offsetY: -4,
                                itemMargin: {
                                    vertical: 2
                                },
                                fontSize: '10.5px',
                                labels: {
                                    colors: '#111827'
                                }
                            },
                            grid: {
                                borderColor: '#e5e7eb',
                                padding: {
                                    bottom: 10
                                }
                            }
                        });
                        chartSlide8Daily.render();
                    }

                    // 4. Trend Kedatangan Truck In Hours
                    const elHourly = document.getElementById('chartSlide8Hourly');
                    const hourlySeries = (s8.hourly_checkin && s8.hourly_checkin.series) ? s8.hourly_checkin.series :
                [];
                    if (elHourly) {
                        chartSlide8Hourly = new ApexCharts(elHourly, {
                            chart: {
                                type: 'bar',
                                stacked: true,
                                height: '90%',
                                parentHeightOffset: 0,
                                toolbar: {
                                    show: false
                                },
                                animations: {
                                    enabled: true,
                                    speed: 550
                                }
                            },
                            series: [{
                                    name: 'Bongkaran',
                                    data: hourlySeries.map(h => Number(h.bongkaran || 0))
                                },
                                {
                                    name: 'Muatan',
                                    data: hourlySeries.map(h => Number(h.muatan || 0))
                                },
                                {
                                    name: 'Retur',
                                    data: hourlySeries.map(h => Number(h.retur || 0))
                                }
                            ],
                            colors: ['#06b6d4', '#10b981', '#f59e0b'],
                            plotOptions: {
                                bar: {
                                    columnWidth: '65%',
                                    borderRadius: 2,
                                    dataLabels: {
                                        total: {
                                            enabled: true,
                                            style: {
                                                fontSize: '9px',
                                                fontWeight: 700,
                                                color: '#111827'
                                            }
                                        }
                                    }
                                }
                            },
                            dataLabels: {
                                enabled: false
                            },
                            xaxis: {
                                categories: hourlySeries.map(h => h.short_label || h.label),
                                labels: {
                                    rotate: -45,
                                    style: {
                                        fontSize: '9.5px',
                                        colors: '#111827'
                                    }
                                }
                            },
                            yaxis: {
                                min: 0,
                                labels: {
                                    formatter: v => fmtId(v),
                                    style: {
                                        fontSize: '10px',
                                        colors: '#374151'
                                    }
                                }
                            },
                            legend: {
                                position: 'bottom',
                                offsetY: -4,
                                itemMargin: {
                                    vertical: 2
                                },
                                fontSize: '10.5px',
                                labels: {
                                    colors: '#111827'
                                }
                            },
                            grid: {
                                borderColor: '#e5e7eb',
                                padding: {
                                    bottom: 10
                                }
                            }
                        });
                        chartSlide8Hourly.render();
                    }
                }

                function renderSlide9Charts(res) {
                    if (chartSlide9Capacity) { chartSlide9Capacity.destroy(); chartSlide9Capacity = null; }
                    if (chartSlide9Soh) { chartSlide9Soh.destroy(); chartSlide9Soh = null; }
                    if (!res || !res.slide9) return;

                    const s9 = res.slide9;
                    const zones = s9.zones || [];
                    const tot = s9.total || { name: 'Total', kapasitas: 1800, actual: 0 };

                    // Order top-to-bottom: Total, Zona Lain-lain, Zona Pouch, Zona Kardus
                    const ordered = [tot, ...[...zones].reverse()];

                    const elCap = document.getElementById('chartSlide9Capacity');
                    if (elCap) {
                        chartSlide9Capacity = new ApexCharts(elCap, {
                            chart: { type: 'bar', height: '92%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 550 } },
                            series: [
                                { name: 'Kapasitas', data: ordered.map(o => Number(o.kapasitas || 0)) },
                                { name: 'Actual', data: ordered.map(o => Number(o.actual || 0)) }
                            ],
                            colors: ['#4f81bd', '#ed7d31'],
                            plotOptions: {
                                bar: { horizontal: true, barHeight: '70%', borderRadius: 2, dataLabels: { position: 'top' } }
                            },
                            dataLabels: {
                                enabled: true,
                                offsetX: -6,
                                formatter: v => fmtId(v),
                                style: { fontSize: '10.5px', fontWeight: 700, colors: ['#ffffff'] }
                            },
                            xaxis: {
                                categories: ordered.map(o => o.name),
                                labels: { formatter: v => fmtId(v), style: { fontSize: '10.5px', colors: '#374151' } }
                            },
                            yaxis: {
                                labels: { style: { fontSize: '11px', colors: '#111827', fontWeight: 700 } }
                            },
                            legend: { position: 'bottom', offsetY: -4, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 8 } }
                        });
                        chartSlide9Capacity.render();
                    }

                    const elSoh = document.getElementById('chartSlide9Soh');
                    const hist = s9.soh_history || [];
                    if (elSoh) {
                        chartSlide9Soh = new ApexCharts(elSoh, {
                            chart: { type: 'line', height: '92%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 550 } },
                            series: [
                                { name: 'SOH (Pallet)', type: 'column', data: hist.map(h => Number(h.total_actual || 0)) },
                                { name: '% Kapasitas', type: 'line', data: hist.map(h => Number(h.pct_kapasitas || 0)) }
                            ],
                            colors: ['#4f81bd', '#dc2626'],
                            stroke: { width: [0, 3], curve: 'smooth' },
                            plotOptions: { bar: { columnWidth: '46%', borderRadius: 3, dataLabels: { position: 'top' } } },
                            markers: { size: [0, 5] },
                            dataLabels: {
                                enabled: true,
                                enabledOnSeries: [0, 1],
                                offsetY: -8,
                                formatter: (v, opts) => opts.seriesIndex === 1 ? `${Math.round(Number(v))}%` : fmtId(v),
                                style: { fontSize: '11px', fontWeight: 800, colors: ['#1e3a8a', '#dc2626'] },
                                background: { enabled: true, foreColor: '#ffffff', borderRadius: 2, padding: 2, opacity: 0.9, borderWidth: 0 }
                            },
                            xaxis: {
                                categories: hist.map(h => h.week_label),
                                labels: { style: { fontSize: '11px', colors: '#111827', fontWeight: 700 } }
                            },
                            yaxis: [
                                { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '11px', colors: '#374151' } } },
                                { min: 0, max: 100, opposite: true, labels: { formatter: v => `${Math.round(v)}%`, style: { fontSize: '11px', colors: '#dc2626', fontWeight: 700 } } }
                            ],
                            legend: { position: 'bottom', offsetY: -4, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 8 } }
                        });
                        chartSlide9Soh.render();
                    }
                }

                function renderSlide11Charts(res) {
                    [chartSlide11Daily, chartSlide11Stacked, chartSlide11ByItem].forEach(c => { if (c) c.destroy(); });
                    chartSlide11Daily = chartSlide11Stacked = chartSlide11ByItem = null;
                    const s11 = res?.slide11;
                    if (!s11) return;

                    const elD = document.getElementById('chartSlide11Daily');
                    if (elD) {
                        chartSlide11Daily = new ApexCharts(elD, {
                            chart: { type: 'bar', height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [{ name: 'Qty (Kg)', data: s11.daily_totals || [] }],
                            colors: ['#4f81bd'],
                            plotOptions: { bar: { columnWidth: '52%', borderRadius: 2, dataLabels: { position: 'top' } } },
                            dataLabels: { enabled: true, offsetY: -18, formatter: v => fmtId(v), style: { fontSize: '11px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s11.date_labels || [], labels: { style: { fontSize: '11px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 6 } }
                        });
                        chartSlide11Daily.render();
                    }

                    const elS = document.getElementById('chartSlide11Stacked');
                    if (elS) {
                        chartSlide11Stacked = new ApexCharts(elS, {
                            chart: { type: 'bar', stacked: true, height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: s11.stacked_series || [],
                            colors: ['#4f81bd', '#ed7d31', '#a5a5a5', '#ffc000', '#5b9bd5'],
                            plotOptions: { bar: { columnWidth: '52%', borderRadius: 2 } },
                            dataLabels: { enabled: true, formatter: v => v > 0 ? fmtId(v) : '', style: { fontSize: '10px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s11.date_labels || [], labels: { style: { fontSize: '10.5px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            legend: { position: 'top', fontSize: '10.5px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 6 } }
                        });
                        chartSlide11Stacked.render();
                    }

                    const elI = document.getElementById('chartSlide11ByItem');
                    if (elI) {
                        chartSlide11ByItem = new ApexCharts(elI, {
                            chart: { type: 'bar', height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [{ name: 'Total (Kg)', data: s11.item_totals || [] }],
                            colors: ['#4f81bd'],
                            plotOptions: { bar: { columnWidth: '48%', borderRadius: 2, dataLabels: { position: 'top' } } },
                            dataLabels: { enabled: true, offsetY: -18, formatter: v => fmtId(v), style: { fontSize: '10.5px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s11.item_labels || [], labels: { style: { fontSize: '10px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 6 } }
                        });
                        chartSlide11ByItem.render();
                    }
                }

                function renderSlide12Charts(res) {
                    [chartSlide12Stacked, chartSlide12Daily, chartSlide12Detail].forEach(c => { if (c) c.destroy(); });
                    chartSlide12Stacked = chartSlide12Daily = chartSlide12Detail = null;
                    const s12 = res?.slide12;
                    if (!s12) return;

                    const elS = document.getElementById('chartSlide12Stacked');
                    if (elS) {
                        chartSlide12Stacked = new ApexCharts(elS, {
                            chart: { type: 'bar', stacked: true, height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: s12.stacked_series || [],
                            colors: ['#4f81bd', '#ed7d31', '#a5a5a5', '#ffc000', '#2563eb', '#70ad47', '#9dc3e6', '#f4b183', '#d9d9d9'],
                            plotOptions: { bar: { columnWidth: '52%', dataLabels: { total: { enabled: true, style: { fontSize: '10px', fontWeight: 700, color: '#111827' } } } } },
                            dataLabels: { enabled: true, formatter: v => v > 0 ? fmtId(v) : '', style: { fontSize: '9.5px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s12.date_labels || [], labels: { style: { fontSize: '10.5px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            legend: { position: 'right', fontSize: '10px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 6 } }
                        });
                        chartSlide12Stacked.render();
                    }

                    const elD = document.getElementById('chartSlide12Daily');
                    if (elD) {
                        chartSlide12Daily = new ApexCharts(elD, {
                            chart: { type: 'bar', height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [{ name: 'Total Pallet', data: s12.daily_totals || [] }],
                            colors: ['#4f81bd'],
                            plotOptions: { bar: { columnWidth: '52%', borderRadius: 2, dataLabels: { position: 'top' } } },
                            dataLabels: { enabled: true, offsetY: -18, formatter: v => fmtId(v), style: { fontSize: '11px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s12.date_labels || [], labels: { style: { fontSize: '10.5px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 6 } }
                        });
                        chartSlide12Daily.render();
                    }

                    const elDet = document.getElementById('chartSlide12Detail');
                    if (elDet) {
                        chartSlide12Detail = new ApexCharts(elDet, {
                            chart: { type: 'bar', height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [{ name: 'Pallet', data: s12.detail_totals || [] }],
                            colors: ['#4f81bd'],
                            plotOptions: { bar: { columnWidth: '56%', borderRadius: 2, dataLabels: { position: 'top' } } },
                            dataLabels: { enabled: true, offsetY: -18, formatter: v => fmtId(v), style: { fontSize: '10px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s12.detail_labels || [], labels: { rotate: -35, style: { fontSize: '9.5px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 8 } }
                        });
                        chartSlide12Detail.render();
                    }
                }

                function renderSlide13Charts(res) {
                    [chartSlide13Weekly, chartSlide13Avg].forEach(c => { if (c) c.destroy(); });
                    chartSlide13Weekly = chartSlide13Avg = null;
                    const s13 = res?.slide13;
                    if (!s13) return;

                    const elW = document.getElementById('chartSlide13Weekly');
                    if (elW) {
                        chartSlide13Weekly = new ApexCharts(elW, {
                            chart: { type: 'bar', height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [
                                { name: 'Gula Kelapa B (Kg)', data: s13.gula_kelapa_b || [] },
                                { name: 'Gula Kelapa (Kg)', data: s13.gula_kelapa || [] },
                                { name: 'Total Transfer (Kg)', data: s13.total_transfer || [] }
                            ],
                            colors: ['#2563eb', '#dc2626', '#70ad47'],
                            plotOptions: { bar: { columnWidth: '68%', dataLabels: { position: 'top' } } },
                            dataLabels: { enabled: false },
                            xaxis: { categories: s13.weeks || [], labels: { style: { fontSize: '10px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            legend: { position: 'bottom', offsetY: -4, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 8 } },
                            tooltip: { shared: true, intersect: false, y: { formatter: v => fmtId(v) + ' Kg' } }
                        });
                        chartSlide13Weekly.render();
                    }

                    const elA = document.getElementById('chartSlide13Avg');
                    if (elA) {
                        chartSlide13Avg = new ApexCharts(elA, {
                            chart: { type: 'line', height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [{ name: 'Rata2 /Hari', data: s13.avg_per_day || [] }],
                            colors: ['#2563eb'],
                            stroke: { width: 2.5, curve: 'straight' },
                            markers: { size: 4 },
                            dataLabels: {
                                enabled: true,
                                offsetY: -8,
                                formatter: v => fmtId(v),
                                style: { fontSize: '9.5px', fontWeight: 700, colors: ['#1e3a8a'] }
                            },
                            xaxis: { categories: s13.weeks || [], labels: { style: { fontSize: '10px', colors: '#111827' } } },
                            yaxis: { min: 0, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            legend: { position: 'bottom', offsetY: -4, showForSingleSeries: true, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 8 } }
                        });
                        chartSlide13Avg.render();
                    }
                }

                function renderSlide14Charts(res) {
                    if (chartSlide14Monthly) { chartSlide14Monthly.destroy(); chartSlide14Monthly = null; }
                    if (chartSlide14Detail) { chartSlide14Detail.destroy(); chartSlide14Detail = null; }
                    const s14 = res.slide14 || {};
                    const mc = s14.monthly_chart || {};
                    const dc = s14.detail_chart || {};

                    const elM = document.getElementById('chartSlide14Monthly');
                    if (elM) {
                        chartSlide14Monthly = new ApexCharts(elM, {
                            chart: { type: 'line', height: '88%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [
                                { name: 'Qty Susut', type: 'column', data: mc.qty_susut || [] },
                                { name: '% Susut', type: 'line', data: mc.pct_susut || [] }
                            ],
                            colors: ['#dc2626', '#2563eb'],
                            stroke: { width: [0, 2.5], curve: 'straight' },
                            plotOptions: { bar: { columnWidth: '58%', borderRadius: 2 } },
                            dataLabels: {
                                enabled: true,
                                formatter: (v, opts) => {
                                    if (v === null || v === undefined) return '';
                                    return opts.seriesIndex === 1 ? fmtPctId(v, 3) : (v > 0 ? fmtId(v) : '');
                                },
                                style: { fontSize: '9px', fontWeight: 700, colors: ['#ffffff', '#2563eb'] },
                                background: { enabled: false }
                            },
                            xaxis: { categories: mc.labels || [], labels: { style: { fontSize: '10px', colors: '#111827' } } },
                            yaxis: [
                                { min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                                { opposite: true, min: 0, tickAmount: 4, labels: { formatter: v => fmtPctId(v, 3), style: { fontSize: '10px', colors: '#2563eb' } } }
                            ],
                            legend: { position: 'bottom', offsetY: -6, itemMargin: { vertical: 4 }, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 10 } }
                        });
                        chartSlide14Monthly.render();
                    }

                    const elD = document.getElementById('chartSlide14Detail');
                    if (elD) {
                        chartSlide14Detail = new ApexCharts(elD, {
                            chart: { type: 'line', height: '88%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [
                                { name: 'Qty Susut', type: 'column', data: dc.qty_susut || [] },
                                { name: '% Susut', type: 'line', data: dc.pct_susut || [] }
                            ],
                            colors: ['#2563eb', '#dc2626'],
                            stroke: { width: [0, 2.5], curve: 'straight' },
                            plotOptions: { bar: { columnWidth: '52%', borderRadius: 2 } },
                            dataLabels: {
                                enabled: true,
                                formatter: (v, opts) => opts.seriesIndex === 1 ? fmtPctId(v, 3) : fmtId(v),
                                style: { fontSize: '9px', fontWeight: 700, colors: ['#ffffff', '#dc2626'] },
                                background: { enabled: false }
                            },
                            xaxis: { categories: dc.labels || [], labels: { rotate: -20, rotateAlways: true, hideOverlappingLabels: false, trim: false, style: { fontSize: '9px', colors: '#111827' } } },
                            yaxis: [
                                { min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                                { opposite: true, min: 0, tickAmount: 4, labels: { formatter: v => fmtPctId(v, 3), style: { fontSize: '10px', colors: '#dc2626' } } }
                            ],
                            legend: { position: 'bottom', offsetY: -6, itemMargin: { vertical: 4 }, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 10 } }
                        });
                        chartSlide14Detail.render();
                    }
                }

                function renderSlide15Charts(res) {
                    if (chartSlide15Glukosa) { chartSlide15Glukosa.destroy(); chartSlide15Glukosa = null; }
                    if (chartSlide15Fruktosa) { chartSlide15Fruktosa.destroy(); chartSlide15Fruktosa = null; }
                    if (chartSlide15Transfer) { chartSlide15Transfer.destroy(); chartSlide15Transfer = null; }
                    if (chartSlide15Incoming) { chartSlide15Incoming.destroy(); chartSlide15Incoming = null; }
                    const s15 = res.slide15 || {};
                    const g = s15.glukosa || {};
                    const f = s15.fruktosa || {};

                    const buildTankPie = (elId, tank) => {
                        const el = document.getElementById(elId);
                        if (!el) return null;
                        const chart = new ApexCharts(el, {
                            chart: { type: 'pie', height: '88%', parentHeightOffset: 0, toolbar: { show: false } },
                            series: [Number(tank.isi_ton || 0), Number(tank.space_ton || 0)],
                            labels: ['TANKI ISI', 'SPACE'],
                            colors: ['#2563eb', '#dc2626'],
                            dataLabels: {
                                enabled: true,
                                formatter: (pct, opts) => {
                                    const val = opts.w.config.series[opts.seriesIndex] || 0;
                                    return `${Number(val).toFixed(1)} T (${pct.toFixed(1)}%)`;
                                },
                                style: { fontSize: '11px', fontWeight: 700, colors: ['#ffffff'] }
                            },
                            legend: { position: 'bottom', offsetY: -6, itemMargin: { vertical: 4 }, fontSize: '11px', labels: { colors: '#111827' } }
                        });
                        chart.render();
                        return chart;
                    };

                    chartSlide15Glukosa = buildTankPie('chartSlide15Glukosa', g);
                    chartSlide15Fruktosa = buildTankPie('chartSlide15Fruktosa', f);

                    const elT = document.getElementById('chartSlide15Transfer');
                    if (elT) {
                        chartSlide15Transfer = new ApexCharts(elT, {
                            chart: { type: 'bar', height: '90%', parentHeightOffset: 0, toolbar: { show: false } },
                            series: [
                                { name: 'SUM of GLUKOSA', data: s15.transfer_glukosa || [] },
                                { name: 'SUM of HFCS', data: s15.transfer_hfcs || [] }
                            ],
                            colors: ['#2563eb', '#dc2626'],
                            plotOptions: { bar: { columnWidth: '58%', borderRadius: 2, dataLabels: { position: 'top' } } },
                            dataLabels: { enabled: true, offsetY: -16, formatter: v => fmtId(v), style: { fontSize: '10px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s15.date_labels || [], labels: { style: { fontSize: '10px', colors: '#111827' } } },
                            yaxis: { min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            legend: { position: 'top', offsetY: 0, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 12 } }
                        });
                        chartSlide15Transfer.render();
                    }

                    const elI = document.getElementById('chartSlide15Incoming');
                    if (elI) {
                        const inSeries = [{ name: 'HFCS', data: s15.incoming_hfcs || [] }];
                        if ((s15.incoming_glukosa || []).some(v => v > 0)) {
                            inSeries.push({ name: 'GLUKOSA', data: s15.incoming_glukosa || [] });
                        }
                        chartSlide15Incoming = new ApexCharts(elI, {
                            chart: { type: 'bar', height: '90%', parentHeightOffset: 0, toolbar: { show: false } },
                            series: inSeries,
                            colors: ['#2563eb', '#16a34a'],
                            plotOptions: { bar: { columnWidth: '52%', borderRadius: 2, dataLabels: { position: 'top' } } },
                            dataLabels: { enabled: true, offsetY: -16, formatter: v => fmtId(v), style: { fontSize: '10px', fontWeight: 700, colors: ['#111827'] } },
                            xaxis: { categories: s15.date_labels || [], labels: { style: { fontSize: '10px', colors: '#111827' } } },
                            yaxis: { min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                            legend: { position: 'top', offsetY: 0, showForSingleSeries: true, fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 12 } }
                        });
                        chartSlide15Incoming.render();
                    }
                }

                function renderSlide16Charts(res) {
                    if (chartSlide16Monthly) { chartSlide16Monthly.destroy(); chartSlide16Monthly = null; }
                    if (chartSlide16Daily) { chartSlide16Daily.destroy(); chartSlide16Daily = null; }
                    const s16 = res.slide16 || {};

                    const elM = document.getElementById('chartSlide16Monthly');
                    if (elM) {
                        chartSlide16Monthly = new ApexCharts(elM, {
                            chart: { type: 'line', height: '94%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [{ name: 'Total Reservasi (Ton)', data: s16.monthly_values || [] }],
                            colors: ['#3b82f6'],
                            stroke: { width: 2.5, curve: 'straight' },
                            markers: { size: 4 },
                            dataLabels: {
                                enabled: true,
                                offsetY: -6,
                                formatter: v => (v !== null && v !== undefined && v > 0) ? fmtId(v) : '',
                                style: { fontSize: '10px', fontWeight: 700, colors: ['#1d4ed8'] }
                            },
                            xaxis: { categories: s16.monthly_labels || [], labels: { style: { fontSize: '11px', colors: '#111827' } } },
                            yaxis: { min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10.5px', colors: '#374151' } } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 6 } }
                        });
                        chartSlide16Monthly.render();
                    }

                    const elD = document.getElementById('chartSlide16Daily');
                    if (elD) {
                        chartSlide16Daily = new ApexCharts(elD, {
                            chart: { type: 'line', height: '94%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [{ name: 'Reservasi Harian (Ton)', data: s16.daily_values || [] }],
                            colors: ['#3b82f6'],
                            stroke: { width: 2.5, curve: 'straight' },
                            markers: { size: 4 },
                            dataLabels: {
                                enabled: true,
                                offsetY: -6,
                                formatter: v => (v !== null && v !== undefined && v > 0) ? fmtId(v) : '',
                                style: { fontSize: '10px', fontWeight: 700, colors: ['#1d4ed8'] }
                            },
                            xaxis: { categories: s16.daily_labels || [], labels: { style: { fontSize: '11px', colors: '#111827' } } },
                            yaxis: { min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10.5px', colors: '#374151' } } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 6 } }
                        });
                        chartSlide16Daily.render();
                    }
                }

                function renderSlide17Charts(res) {
                    if (chartSlide17Weekly) { chartSlide17Weekly.destroy(); chartSlide17Weekly = null; }
                    if (chartSlide17Usage) { chartSlide17Usage.destroy(); chartSlide17Usage = null; }
                    const s17 = res.slide17 || {};

                    const elW = document.getElementById('chartSlide17Weekly');
                    if (elW) {
                        chartSlide17Weekly = new ApexCharts(elW, {
                            chart: { type: 'line', height: '90%', parentHeightOffset: 0, toolbar: { show: false }, animations: { enabled: true, speed: 500 } },
                            series: [
                                { name: 'Liter', type: 'column', data: s17.weekly_liter || [] },
                                { name: 'Transaksi', type: 'line', data: s17.weekly_tx_count || [] }
                            ],
                            colors: ['#3b82f6', '#dc2626'],
                            stroke: { width: [0, 2.5], curve: 'straight' },
                            plotOptions: { bar: { columnWidth: '52%', borderRadius: 2 } },
                            dataLabels: {
                                enabled: true,
                                formatter: v => (v !== null && v !== undefined && v > 0) ? fmtId(v) : '',
                                style: { fontSize: '9.5px', fontWeight: 700, colors: ['#1d4ed8', '#dc2626'] },
                                background: { enabled: false }
                            },
                            xaxis: { categories: s17.weekly_labels || [], labels: { rotate: -28, style: { fontSize: '9px', colors: '#111827' } } },
                            yaxis: [
                                { min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#374151' } } },
                                { opposite: true, min: 0, tickAmount: 4, labels: { formatter: v => fmtId(v), style: { fontSize: '10px', colors: '#dc2626' } } }
                            ],
                            legend: { position: 'top', fontSize: '11px', labels: { colors: '#111827' } },
                            grid: { borderColor: '#e5e7eb', padding: { bottom: 8 } }
                        });
                        chartSlide17Weekly.render();
                    }

                    const elU = document.getElementById('chartSlide17Usage');
                    if (elU) {
                        const uLabels = s17.usage_labels || [];
                        const uVals = s17.usage_values || [];
                        chartSlide17Usage = new ApexCharts(elU, {
                            chart: { type: 'pie', height: '92%', parentHeightOffset: 0, toolbar: { show: false } },
                            series: uVals.length ? uVals : [1],
                            labels: uLabels.length ? uLabels : ['Belum ada data'],
                            colors: ['#3b82f6', '#dc2626', '#f59e0b', '#10b981', '#6366f1'],
                            dataLabels: {
                                enabled: true,
                                formatter: (pct, opts) => {
                                    const lbl = opts.w.config.labels[opts.seriesIndex] || '';
                                    if (!uVals.length) return lbl;
                                    const val = opts.w.config.series[opts.seriesIndex] || 0;
                                    return `${lbl} (${fmtId(val)} L)`;
                                },
                                style: { fontSize: '12px', fontWeight: 700, colors: ['#111827'] }
                            },
                            legend: { position: 'bottom', fontSize: '11px', labels: { colors: '#111827' } }
                        });
                        chartSlide17Usage.render();
                    }
                }

                function s18Esc(str) {
                    return String(str ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                function selectSlide18Point(idx) {
                    if (!s18Items.length) {
                        $('#s18NoteTitle').text('Penjelasan :');
                        $('#s18NoteText').text('Belum ada data Outstanding PO Import berstatus Open.');
                        $('#s18PointCounter').text('0 / 0');
                        $('#s18ImgBox').html('<span class="text-muted fs-12">Tidak ada gambar dokumentasi</span>');
                        return;
                    }
                    s18ActiveIdx = Math.max(0, Math.min(idx, s18Items.length - 1));
                    $('#s18TableBody tr').removeClass('active-point');
                    $('#s18TableBody tr[data-idx="' + s18ActiveIdx + '"]').addClass('active-point');

                    const item = s18Items[s18ActiveIdx];
                    $('#s18NoteTitle').text(`Penjelasan point ${item.no} :`);
                    $('#s18NoteText').text(item.penjelasan || '-');
                    $('#s18PointCounter').text(`Point ${s18ActiveIdx + 1} / ${s18Items.length}`);
                    $('#s18PrevPoint').prop('disabled', s18ActiveIdx === 0);
                    $('#s18NextPoint').prop('disabled', s18ActiveIdx === s18Items.length - 1);
                    updateNavButtons();

                    if (item.image_url) {
                        $('#s18ImgBox').html(`<img src="${s18Esc(item.image_url)}" alt="Dokumentasi SAP Point ${item.no}" class="s18-zoom-img">`);
                    } else {
                        $('#s18ImgBox').html('<span class="text-muted fs-12">Tidak ada gambar dokumentasi</span>');
                    }
                }

                function renderSlide18(s18) {
                    s18Items = Array.isArray(s18.items) ? s18.items : [];
                    if (!s18Items.length) {
                        $('#s18TableBody').html('<tr><td colspan="8" class="text-center text-muted py-3">Belum ada data Outstanding PO Import berstatus Open.</td></tr>');
                        selectSlide18Point(0);
                        return;
                    }
                    const html = s18Items.map((it, idx) => `
                        <tr data-idx="${idx}">
                            <td class="text-center">${it.no}</td>
                            <td class="text-center">${s18Esc(it.no_po)}</td>
                            <td class="text-center">${s18Esc(it.mid)}</td>
                            <td>${s18Esc(it.deskripsi)}</td>
                            <td class="text-center">${fmtId(it.qty)}</td>
                            <td class="text-center">${s18Esc(it.uom)}</td>
                            <td class="text-center">${s18Esc(it.no_pr)}</td>
                            <td class="text-center">${s18Esc(it.pr_date_formatted)}</td>
                        </tr>
                    `).join('');
                    $('#s18TableBody').html(html);
                    selectSlide18Point(0);
                }

                $('#s18PrevPoint').on('click', () => selectSlide18Point(s18ActiveIdx - 1));
                $('#s18NextPoint').on('click', () => selectSlide18Point(s18ActiveIdx + 1));
                $(document).on('click', '.s18-zoom-img', function() {
                    $('#s18LightboxImg').attr('src', $(this).attr('src'));
                    $('#s18Lightbox').addClass('show');
                });
                $('#s18Lightbox').on('click', function() {
                    $(this).removeClass('show');
                });

                // Slide 19 WCP Before-After
                let s19Items = [];
                let s19Idx = 0;
                function showS19Item(idx) {
                    if (!s19Items.length) {
                        $('#s19Title').text('Belum ada data (WCP) Before-After');
                        $('#s19BodyText').text('-');
                        $('#s19BeforeImg').html('<span class="text-muted fs-12">Belum ada foto Before</span>');
                        $('#s19AfterImg').html('<span class="text-muted fs-12">Belum ada foto After</span>');
                        $('#s19NavWrap').addClass('d-none');
                        return;
                    }
                    s19Idx = Math.max(0, Math.min(idx, s19Items.length - 1));
                    const it = s19Items[s19Idx];
                    $('#s19Title').text(it.title || '-');
                    $('#s19BodyText').text(it.after_text || '-');
                    $('#s19BeforeImg').html(it.before_image_url ? `<img src="${s18Esc(it.before_image_url)}" class="s18-zoom-img" alt="Before">` : '<span class="text-muted fs-12">Belum ada foto Before</span>');
                    $('#s19AfterImg').html(it.after_image_url ? `<img src="${s18Esc(it.after_image_url)}" class="s18-zoom-img" alt="After">` : '<span class="text-muted fs-12">Belum ada foto After</span>');
                    if (s19Items.length > 1) {
                        $('#s19NavWrap').removeClass('d-none');
                        $('#s19Counter').text(`${s19Idx + 1}/${s19Items.length}`);
                        $('#s19Prev').prop('disabled', s19Idx === 0);
                        $('#s19Next').prop('disabled', s19Idx === s19Items.length - 1);
                    } else {
                        $('#s19NavWrap').addClass('d-none');
                    }
                }
                function renderSlide19(s19) {
                    s19Items = Array.isArray(s19.items) ? s19.items : [];
                    showS19Item(0);
                }
                $('#s19Prev').on('click', () => showS19Item(s19Idx - 1));
                $('#s19Next').on('click', () => showS19Item(s19Idx + 1));

                // Slide 20 Cost Ratio Warehouse
                function fmtEn(v) {
                    return Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
                }
                function renderSlide20(s20) {
                    const yr = s20.year || new Date().getFullYear();
                    $('#s20HeaderTitle').text(`Cost Ratio Warehouse ${yr}`);
                    $('#s20SubTitle').text(`Actual cost ${yr}`);
                    const rows = Array.isArray(s20.rows) ? s20.rows : [];
                    const tbodyHtml = rows.map(r => {
                        const hasVal = (r.total_cost > 0 || r.cost_pareto > 0 || r.pgi_value > 0);
                        return `<tr>
                            <td class="text-end">${r.period_code ? s18Esc(r.period_code) : ''}</td>
                            <td class="text-end">${r.total_cost > 0 ? fmtEn(r.total_cost) : ''}</td>
                            <td class="text-end">${r.cost_pareto > 0 ? fmtEn(r.cost_pareto) : ''}</td>
                            <td class="text-end">${r.exc_pareto > 0 ? fmtEn(r.exc_pareto) : ''}</td>
                            <td class="text-end">${r.pct_pareto !== null ? Number(r.pct_pareto).toFixed(2) + '%' : ''}</td>
                            <td class="text-end">${r.pgi_value > 0 ? fmtEn(r.pgi_value) : ''}</td>
                            <td class="text-end">${hasVal && r.pct_cost_ratio !== null ? Number(r.pct_cost_ratio).toFixed(2) + '%' : ''}</td>
                        </tr>`;
                    }).join('');
                    $('#s20TableBody').html(tbodyHtml);

                    const tot = s20.totals || {};
                    $('#s20TableFoot').html(`
                        <tr>
                            <td class="fw-semibold">Total</td>
                            <td class="text-end">${fmtEn(tot.total_cost || 0)}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="text-end">${fmtEn(tot.pgi_value || 0)}</td>
                            <td class="s20-ratio-box">${Number(tot.pct_cost_ratio || 0).toFixed(2)}%</td>
                        </tr>
                    `);
                }

                // Slide 21 Improvement
                let s21Items = [];
                let s21Idx = 0;
                function showS21Item(idx) {
                    if (!s21Items.length) {
                        $('#s21Title').text('Belum ada data Improvement');
                        $('#s21BeforeText').text('-');
                        $('#s21AfterText').text('-');
                        $('#s21BeforeImg').html('<span class="text-white-50 fs-12">Belum ada foto sebelum</span>');
                        $('#s21AfterImg').html('<span class="text-white-50 fs-12">Belum ada foto sesudah</span>');
                        $('#s21NavWrap').addClass('d-none');
                        return;
                    }
                    s21Idx = Math.max(0, Math.min(idx, s21Items.length - 1));
                    const it = s21Items[s21Idx];
                    $('#s21Title').text(it.title || '-');
                    $('#s21BeforeText').text(it.before_text || '-');
                    $('#s21AfterText').text(it.after_text || '-');
                    $('#s21BeforeImg').html(it.before_image_url ? `<img src="${s18Esc(it.before_image_url)}" class="s18-zoom-img" alt="Kondisi Sebelum">` : '<span class="text-white-50 fs-12">Belum ada foto sebelum</span>');
                    $('#s21AfterImg').html(it.after_image_url ? `<img src="${s18Esc(it.after_image_url)}" class="s18-zoom-img" alt="Kondisi Sesudah">` : '<span class="text-white-50 fs-12">Belum ada foto sesudah</span>');
                    if (s21Items.length > 1) {
                        $('#s21NavWrap').removeClass('d-none');
                        $('#s21Counter').text(`${s21Idx + 1}/${s21Items.length}`);
                        $('#s21Prev').prop('disabled', s21Idx === 0);
                        $('#s21Next').prop('disabled', s21Idx === s21Items.length - 1);
                    } else {
                        $('#s21NavWrap').addClass('d-none');
                    }
                }
                function renderSlide21(s21) {
                    s21Items = Array.isArray(s21.items) ? s21.items : [];
                    showS21Item(0);
                }
                $('#s21Prev').on('click', () => showS21Item(s21Idx - 1));
                $('#s21Next').on('click', () => showS21Item(s21Idx + 1));

                // Slide 22 Closing
                function renderSlide22(s22) {
                    $('#s22Presenter').text(s22.presenter || 'Warehouse Dept');
                    if (s22.quote) $('#s22Quote').text(s22.quote);
                }

                $('#selYear').on('change', () => loadSlideshowData(false));
                $('#selWeek').on('change', () => loadSlideshowData(true));
                $('#selUpdateDate').on('change', () => loadSlideshowData(true));
                $('#btnRefreshSlide').on('click', () => loadSlideshowData(true));

                saveHiddenSlides();
                if (hiddenSlides.has(currentSlide)) {
                    showSlide(getVisibleSlides()[0]);
                } else {
                    updateNavButtons();
                }
                loadSlideshowData(false);
            });
        </script>
    </body>

</html>
