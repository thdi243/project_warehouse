/**
 * Weekly Warehouse Presentation - PT BAS WCO Theme PPTX Exporter
 * Exports Cover, Section Divider, and Content slides (KPIs, Charts, Tables, Insights, Action Plans, Photos)
 * into a 16:9 PowerPoint (.pptx) matching Presentation WCO 2026 styling.
 */
(function (window) {
    'use strict';

    const THEME = {
        crimson: '8B0D0D',
        crimsonBright: 'C81E1E',
        basRed: '990000',
        basRedBright: 'B80000',
        cream: 'F4F3EB',
        footerGrey: '6B7280',
        crimsonSoft: 'FEF2F2',
        crimsonBorder: 'FECACA',
        slateDark: '0F172A',
        slateBody: '334155',
        slateMuted: '64748B',
        surface: 'F8FAFC',
        border: 'E2E8F0',
        white: 'FFFFFF',
        green: '15803D',
        greenSoft: 'ECFDF5',
        greenBorder: 'A7F3D0',
        amber: 'B45309',
        amberSoft: 'FFFBEB'
    };

    function layoutWidgetsIntoRows(widgets) {
        const rows = [];
        let currentRow = [];
        let acc = 0;

        (widgets || []).forEach((w) => {
            const cols = Math.min(12, Math.max(3, Number(w.cols) || 6));
            if (acc + cols > 12 && currentRow.length) {
                rows.push(currentRow);
                currentRow = [];
                acc = 0;
            }
            currentRow.push({ widget: w, cols });
            acc += cols;
        });

        if (currentRow.length) rows.push(currentRow);
        return rows;
    }

    function addSlideHeaderFooter(slide, pptx, slideObj, idx, total, periodLabel) {
        // Top left white logo box
        slide.addShape(pptx.ShapeType.rect, {
            x: 0, y: 0, w: 2.55, h: 0.92,
            fill: { color: THEME.white },
            line: { color: THEME.white, pt: 0 }
        });

        slide.addText('PT. BUMI ALAM SEGAR', {
            x: 0.25, y: 0.18, w: 2.15, h: 0.56,
            fontSize: 12, bold: true, color: THEME.basRed, valign: 'middle',
            fontFace: 'Segoe UI'
        });

        // Top right red banner
        slide.addShape(pptx.ShapeType.rect, {
            x: 2.45, y: 0, w: 10.883, h: 0.92,
            fill: { color: THEME.basRedBright },
            line: { color: THEME.basRedBright, pt: 0 }
        });

        // Main Title in banner
        slide.addText(slideObj.title || 'Slide Presentasi', {
            x: 2.75, y: 0.1, w: 10.3, h: 0.44,
            fontSize: 19, bold: true, color: THEME.white,
            fontFace: 'Segoe UI'
        });

        // Update / Subtitle in banner
        slide.addText(slideObj.subtitle || ('Periode : ' + (periodLabel || '')), {
            x: 2.75, y: 0.52, w: 10.3, h: 0.28,
            fontSize: 11, bold: true, color: THEME.white,
            fontFace: 'Segoe UI'
        });

        // Bottom 2-tone bar (82% red, 18% grey)
        slide.addShape(pptx.ShapeType.rect, {
            x: 0, y: 7.34, w: 10.933, h: 0.16,
            fill: { color: THEME.basRedBright },
            line: { color: THEME.basRedBright, pt: 0 }
        });
        slide.addShape(pptx.ShapeType.rect, {
            x: 10.933, y: 7.34, w: 2.4, h: 0.16,
            fill: { color: THEME.footerGrey },
            line: { color: THEME.footerGrey, pt: 0 }
        });
    }

    function addCoverSlide(pptx, slideObj, periodLabel) {
        const slide = pptx.addSlide();
        slide.background = { color: THEME.basRed };

        // Top white band
        slide.addShape(pptx.ShapeType.rect, {
            x: 0, y: 0, w: 13.333, h: 1.65,
            fill: { color: THEME.white },
            line: { color: THEME.white, pt: 0 }
        });

        slide.addText('BAS  |  PT. Bumi Alam Segar', {
            x: 0.75, y: 0.55, w: 8.5, h: 0.55,
            fontSize: 20, bold: true, color: THEME.basRed, fontFace: 'Segoe UI'
        });

        // Cover main title
        slide.addText(slideObj.title || 'WAREHOUSE DEPT', {
            x: 0.85, y: 2.25, w: 11.6, h: 0.95,
            fontSize: 42, bold: true, color: THEME.white, fontFace: 'Segoe UI'
        });

        // Cover subtitle
        slide.addText(slideObj.subtitle || 'WFG, WRM, WPM, WCP, WSP & BATU BARA', {
            x: 0.85, y: 3.2, w: 11.6, h: 0.5,
            fontSize: 18, color: THEME.white, fontFace: 'Segoe UI'
        });

        // Weekly Report + period
        slide.addText('Weekly Report\n' + (periodLabel || ''), {
            x: 0.85, y: 4.1, w: 11.6, h: 0.95,
            fontSize: 17, color: THEME.white, fontFace: 'Segoe UI'
        });

        // Presenter
        slide.addText('PRESENTED BY:\n' + (slideObj.presenter || 'Warehouse Dept.'), {
            x: 0.85, y: 5.95, w: 11.6, h: 0.85,
            fontSize: 12, bold: true, color: THEME.white, fontFace: 'Segoe UI'
        });
    }

    function addDividerSlide(pptx, slideObj, periodLabel) {
        const slide = pptx.addSlide();
        slide.background = { color: THEME.crimson };

        slide.addShape(pptx.ShapeType.rect, {
            x: 0, y: 0, w: 0.28, h: 7.5,
            fill: { color: THEME.crimsonBright },
            line: { color: THEME.crimsonBright, pt: 0 }
        });

        slide.addShape(pptx.ShapeType.roundRect, {
            x: 0.95, y: 2.05, w: 1.85, h: 0.42,
            fill: { color: THEME.white },
            rectRadius: 0.08
        });
        slide.addText((slideObj.kicker || 'BAGIAN 01').toUpperCase(), {
            x: 0.95, y: 2.05, w: 1.85, h: 0.42,
            fontSize: 11, bold: true, color: THEME.crimson, align: 'center', valign: 'middle',
            fontFace: 'Segoe UI'
        });

        slide.addText((slideObj.title || 'BAGIAN PRESENTASI').toUpperCase(), {
            x: 0.95, y: 2.7, w: 11.2, h: 1.15,
            fontSize: 36, bold: true, color: THEME.white, fontFace: 'Segoe UI'
        });

        slide.addShape(pptx.ShapeType.rect, {
            x: 0.95, y: 3.95, w: 1.35, h: 0.06,
            fill: { color: THEME.white },
            line: { color: THEME.white, pt: 0 }
        });

        slide.addText(slideObj.subtitle || '', {
            x: 0.95, y: 4.25, w: 10.5, h: 0.85,
            fontSize: 14, color: 'FEE2E2', fontFace: 'Segoe UI'
        });

        slide.addText('WEEKLY WAREHOUSE PRESENTATION (' + (periodLabel || '') + ')  |  PT BUMI ALAM SEGAR', {
            x: 0.95, y: 6.75, w: 11.2, h: 0.3,
            fontSize: 9.5, color: 'FCA5A5', fontFace: 'Segoe UI'
        });
    }

    function addClosingSlide(pptx, slideObj) {
        const slide = pptx.addSlide();
        slide.background = { color: THEME.basRed };

        slide.addShape(pptx.ShapeType.rect, {
            x: 0, y: 0, w: 13.333, h: 1.65,
            fill: { color: THEME.white },
            line: { color: THEME.white, pt: 0 }
        });

        slide.addText('BAS  |  PT. Bumi Alam Segar', {
            x: 0.75, y: 0.55, w: 8.5, h: 0.55,
            fontSize: 20, bold: true, color: THEME.basRed, fontFace: 'Segoe UI'
        });

        slide.addText(slideObj.title || 'THE END', {
            x: 0.85, y: 2.7, w: 4.1, h: 0.9,
            fontSize: 44, bold: true, color: THEME.white, fontFace: 'Segoe UI'
        });
        slide.addText(slideObj.subtitle || 'Thank you very much.', {
            x: 0.85, y: 3.6, w: 4.1, h: 0.45,
            fontSize: 18, color: THEME.white, fontFace: 'Segoe UI'
        });

        slide.addShape(pptx.ShapeType.rect, {
            x: 5.15, y: 2.75, w: 0.04, h: 1.35,
            fill: { color: THEME.white },
            line: { color: THEME.white, pt: 0 }
        });

        slide.addText('“ ' + (slideObj.quote || 'Success is the result of perfection, hard work, learning from failure, loyalty, and persistence.') + ' ”', {
            x: 5.45, y: 2.85, w: 6.9, h: 1.2,
            fontSize: 16, color: THEME.white, valign: 'middle', fontFace: 'Segoe UI'
        });

        slide.addText('PRESENTED BY:\n' + (slideObj.presenter || 'Warehouse Dept'), {
            x: 0.85, y: 5.95, w: 11.6, h: 0.85,
            fontSize: 12, bold: true, color: THEME.white, fontFace: 'Segoe UI'
        });
    }

    async function exportDeckToPptx(deckState, renderSlideForCapture) {
        if (typeof window.PptxGenJS === 'undefined') {
            throw new Error('Library PptxGenJS belum termuat. Periksa koneksi internet.');
        }

        const pptx = new window.PptxGenJS();
        pptx.layout = 'LAYOUT_WIDE';
        pptx.author = 'PT Bumi Alam Segar - Warehouse';
        pptx.title = deckState.deckTitle || 'Presentasi Weekly Warehouse';

        const slides = deckState.slides || [];
        const periodLabel = deckState.periodLabel || '';

        for (let i = 0; i < slides.length; i++) {
            const s = slides[i];
            if (s.layout === 'cover') {
                addCoverSlide(pptx, s, periodLabel);
                continue;
            }
            if (s.layout === 'divider') {
                addDividerSlide(pptx, s, periodLabel);
                continue;
            }
            if (s.layout === 'closing') {
                addClosingSlide(pptx, s);
                continue;
            }

            if (typeof renderSlideForCapture === 'function') {
                await renderSlideForCapture(i);
            }

            // Hybrid Option 1: expand Outstanding PO Import into 1 PPTX slide per open point
            const poWidget = (s.widgets || []).find((w) => w.type === 'wsp_po_import_master_detail');
            const poPayload = poWidget ? window.WHWidgets.renderedPayloads[poWidget.id] : null;
            if (poPayload && poPayload.kind === 'po_import_master_detail' && Array.isArray(poPayload.items) && poPayload.items.length > 0) {
                const items = poPayload.items;
                for (let pIdx = 0; pIdx < items.length; pIdx++) {
                    const poSlide = pptx.addSlide();
                    poSlide.background = { color: THEME.cream };
                    addSlideHeaderFooter(poSlide, pptx, s, i, slides.length, periodLabel);

                    const tblRows = [[
                        { text: 'No', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } },
                        { text: 'No PO', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } },
                        { text: 'MID', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } },
                        { text: 'Deskripsi', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } },
                        { text: 'Qty', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } },
                        { text: 'UoM', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } },
                        { text: 'No PR', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } },
                        { text: 'PR Date', options: { bold: true, color: THEME.slateDark, fill: { color: '5B9BD5' }, fontSize: 9, align: 'center' } }
                    ]];

                    items.forEach((it, rIdx) => {
                        const rowBg = rIdx === pIdx ? 'FFF2CC' : THEME.white;
                        const isBold = rIdx === pIdx;
                        tblRows.push([
                            { text: String(it.no), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'center', color: THEME.slateDark } },
                            { text: String(it.no_po || ''), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'center', color: THEME.slateDark } },
                            { text: String(it.mid || ''), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'center', color: THEME.slateDark } },
                            { text: String(it.deskripsi || ''), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'left', color: THEME.slateDark } },
                            { text: String(it.qty ?? 0), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'center', color: THEME.slateDark } },
                            { text: String(it.uom || 'PCS'), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'center', color: THEME.slateDark } },
                            { text: String(it.no_pr || '-'), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'center', color: THEME.slateDark } },
                            { text: String(it.pr_date_formatted || '-'), options: { fill: { color: rowBg }, bold: isBold, fontSize: 8.5, align: 'center', color: THEME.slateDark } }
                        ]);
                    });

                    const tableH = Math.min(2.6, 0.32 * tblRows.length);
                    poSlide.addTable(tblRows, {
                        x: 0.5, y: 1.08, w: 12.33,
                        colW: [0.55, 1.45, 1.25, 4.38, 0.75, 0.75, 1.55, 1.65],
                        border: { type: 'solid', color: '1F2937', pt: 0.75 },
                        fontFace: 'Segoe UI',
                        rowH: 0.3
                    });

                    const activeItem = items[pIdx];
                    const detailY = 1.15 + tableH + 0.18;
                    const detailH = Math.max(2.0, 7.15 - detailY);

                    poSlide.addText(`Penjelasan point ${activeItem.no} :`, {
                        x: 0.55, y: detailY, w: 5.5, h: 0.35,
                        fontSize: 13, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
                    });
                    poSlide.addText(String(activeItem.penjelasan || '-'), {
                        x: 0.55, y: detailY + 0.38, w: 5.5, h: detailH - 0.4,
                        fontSize: 11.5, color: THEME.slateDark, valign: 'top', fontFace: 'Segoe UI'
                    });

                    if (activeItem.image_url) {
                        poSlide.addImage({
                            path: activeItem.image_url,
                            x: 6.25, y: detailY, w: 6.55, h: detailH,
                            sizing: { type: 'contain', w: 6.55, h: detailH }
                        });
                    }
                }
                continue;
            }

            const slide = pptx.addSlide();
            slide.background = { color: THEME.cream };
            addSlideHeaderFooter(slide, pptx, s, i, slides.length, periodLabel);

            const rows = layoutWidgetsIntoRows(s.widgets || []);
            if (!rows.length) {
                slide.addText('Slide ini belum memiliki widget data.', {
                    x: 0.55, y: 3.2, w: 12.23, h: 0.5,
                    fontSize: 13, color: THEME.slateMuted, align: 'center', fontFace: 'Segoe UI'
                });
                continue;
            }

            const startY = 1.08;
            const totalAvailH = 6.08;
            const rowGap = 0.16;
            const colGap = 0.18;
            const contentX = 0.55;
            const contentW = 12.23;

            const weights = rows.map((row) => {
                const isAllKpi = row.every((r) => {
                    const p = window.WHWidgets.renderedPayloads[r.widget.id];
                    return (p && p.kind === 'kpi') || r.widget.height === 'compact';
                });
                if (isAllKpi) return 1.0;
                const isMini = row.every((r) => r.widget.height === 'mini');
                if (isMini) return 1.45;
                const isTall = row.some((r) => r.widget.height === 'tall');
                if (isTall) return 2.6;
                return 2.15;
            });
            const sumWeights = weights.reduce((a, b) => a + b, 0) || 1;
            const usableH = totalAvailH - rowGap * (rows.length - 1);

            let cursorY = startY;
            for (let rIdx = 0; rIdx < rows.length; rIdx++) {
                const row = rows[rIdx];
                const rowH = Math.max(0.95, (weights[rIdx] / sumWeights) * usableH);
                const totalCols = row.reduce((a, b) => a + b.cols, 0) || 12;
                let cursorX = contentX;

                for (let cIdx = 0; cIdx < row.length; cIdx++) {
                    const cell = row[cIdx];
                    const w = cell.widget;
                    const boxW = ((cell.cols / totalCols) * (contentW - colGap * (row.length - 1)));
                    const payload = window.WHWidgets.renderedPayloads[w.id];

                    slide.addShape(pptx.ShapeType.roundRect, {
                        x: cursorX, y: cursorY, w: boxW, h: rowH,
                        fill: { color: THEME.white },
                        line: { color: THEME.border, pt: 0.85 },
                        rectRadius: 0.08
                    });

                    slide.addText(w.title || 'Widget', {
                        x: cursorX + 0.14, y: cursorY + 0.08, w: boxW - 0.28, h: 0.28,
                        fontSize: 10.5, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
                    });

                    const innerX = cursorX + 0.14;
                    const innerY = cursorY + 0.38;
                    const innerW = boxW - 0.28;
                    const innerH = rowH - 0.48;

                    if (payload && payload.kind === 'kpi' && payload.items && payload.items.length) {
                        const items = payload.items;
                        const kpiCols = items.length >= 6 ? 3 : items.length;
                        const kpiRows = Math.ceil(items.length / kpiCols);
                        const gap = 0.1;
                        const kw = (innerW - gap * (kpiCols - 1)) / kpiCols;
                        const kh = (innerH - gap * (kpiRows - 1)) / kpiRows;

                        items.forEach((it, kIdx) => {
                            const kr = Math.floor(kIdx / kpiCols);
                            const kc = kIdx % kpiCols;
                            const kx = innerX + kc * (kw + gap);
                            const ky = innerY + kr * (kh + gap);

                            const isCrimson = it.tone === 'crimson';
                            const fill = isCrimson ? THEME.crimson : it.tone === 'ok' ? THEME.greenSoft : it.tone === 'danger' ? THEME.crimsonSoft : it.tone === 'warn' ? THEME.amberSoft : THEME.surface;
                            const border = isCrimson ? THEME.crimson : it.tone === 'ok' ? THEME.greenBorder : it.tone === 'danger' ? THEME.crimsonBorder : THEME.border;
                            const valColor = isCrimson ? THEME.white : it.tone === 'ok' ? THEME.green : it.tone === 'danger' ? THEME.crimson : it.tone === 'warn' ? THEME.amber : THEME.slateDark;
                            const lblColor = isCrimson ? 'FEE2E2' : THEME.slateMuted;

                            slide.addShape(pptx.ShapeType.roundRect, {
                                x: kx, y: ky, w: kw, h: kh,
                                fill: { color: fill },
                                line: { color: border, pt: 0.75 },
                                rectRadius: 0.06
                            });
                            slide.addText((it.label || '').toUpperCase(), {
                                x: kx + 0.1, y: ky + 0.07, w: kw - 0.2, h: 0.2,
                                fontSize: 7.5, bold: true, color: lblColor, fontFace: 'Segoe UI'
                            });
                            slide.addText(String(it.value || '-'), {
                                x: kx + 0.1, y: ky + 0.28, w: kw - 0.2, h: 0.36,
                                fontSize: 15, bold: true, color: valColor, fontFace: 'Segoe UI'
                            });
                            if (it.sub) {
                                slide.addText(String(it.sub), {
                                    x: kx + 0.1, y: ky + kh - 0.24, w: kw - 0.2, h: 0.2,
                                    fontSize: 7.2, color: lblColor, fontFace: 'Segoe UI'
                                });
                            }
                        });
                    } else if (payload && payload.kind === 'chart') {
                        const png = await window.WHWidgets.captureChartPng(w.id);
                        if (png) {
                            slide.addImage({
                                data: png,
                                x: innerX, y: innerY, w: innerW, h: innerH,
                                sizing: { type: 'contain', w: innerW, h: innerH }
                            });
                        } else {
                            slide.addText('Grafik tidak tersedia untuk periode ini.', {
                                x: innerX, y: innerY + innerH / 2 - 0.15, w: innerW, h: 0.3,
                                fontSize: 9.5, color: THEME.slateMuted, align: 'center', fontFace: 'Segoe UI'
                            });
                        }
                    } else if (payload && payload.kind === 'table' && payload.headers) {
                        const tblRows = [];
                        tblRows.push(payload.headers.map((h) => ({
                            text: h.label,
                            options: { bold: true, color: THEME.white, fill: { color: THEME.slateDark }, fontSize: 8.5, align: h.align || 'left' }
                        })));
                        (payload.rows || []).slice(0, 8).forEach((r, idxRow) => {
                            tblRows.push(r.map((cellVal, ci) => ({
                                text: typeof cellVal === 'object' && cellVal !== null ? String(cellVal.text || '') : String(cellVal ?? ''),
                                options: {
                                    color: THEME.slateBody,
                                    fill: { color: idxRow % 2 === 0 ? THEME.white : THEME.surface },
                                    fontSize: 8.2,
                                    align: (payload.headers[ci] && payload.headers[ci].align) || 'left'
                                }
                            })));
                        });
                        slide.addTable(tblRows, {
                            x: innerX, y: innerY, w: innerW,
                            border: { type: 'solid', color: THEME.border, pt: 0.5 },
                            fontFace: 'Segoe UI',
                            rowH: Math.min(0.32, innerH / Math.max(2, tblRows.length))
                        });
                    } else if (payload && payload.kind === 'insight') {
                        const lines = (payload.bullets || []).map((b) => ({ text: b, options: { bullet: true, breakLine: true } }));
                        if (lines.length) {
                            slide.addText(lines, {
                                x: innerX, y: innerY, w: innerW, h: innerH,
                                fontSize: 10, color: THEME.slateBody, valign: 'top', fontFace: 'Segoe UI'
                            });
                        }
                    } else if (payload && payload.kind === 'action_plan' && payload.items) {
                        const list = payload.items.slice(0, 4);
                        const itemH = Math.min(0.75, (innerH - 0.08 * (list.length - 1)) / Math.max(1, list.length));
                        list.forEach((it, aIdx) => {
                            const ay = innerY + aIdx * (itemH + 0.08);
                            slide.addShape(pptx.ShapeType.roundRect, {
                                x: innerX, y: ay, w: 0.36, h: 0.36,
                                fill: { color: THEME.crimson }, rectRadius: 0.06
                            });
                            slide.addText(String(aIdx + 1).padStart(2, '0'), {
                                x: innerX, y: ay, w: 0.36, h: 0.36,
                                fontSize: 9.5, bold: true, color: THEME.white, align: 'center', valign: 'middle', fontFace: 'Segoe UI'
                            });
                            slide.addText(it.title || '', {
                                x: innerX + 0.46, y: ay, w: innerW - 1.5, h: 0.22,
                                fontSize: 9.5, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
                            });
                            slide.addText(it.desc || '', {
                                x: innerX + 0.46, y: ay + 0.22, w: innerW - 0.5, h: Math.max(0.24, itemH - 0.22),
                                fontSize: 8.2, color: THEME.slateMuted, fontFace: 'Segoe UI'
                            });
                        });
                    } else if (payload && payload.kind === 'photo' && payload.photos && payload.photos.length) {
                        const list = payload.photos.slice(0, 4);
                        const pCols = list.length <= 1 ? 1 : 2;
                        const pRows = Math.ceil(list.length / pCols);
                        const pGap = 0.12;
                        const pw = (innerW - pGap * (pCols - 1)) / pCols;
                        const ph = (innerH - pGap * (pRows - 1)) / pRows;

                        list.forEach((p, pIdx) => {
                            const pr = Math.floor(pIdx / pCols);
                            const pc = pIdx % pCols;
                            const px = innerX + pc * (pw + pGap);
                            const py = innerY + pr * (ph + pGap);
                            const imgH = Math.max(0.6, ph - 0.28);

                            if (p.url) {
                                slide.addImage({
                                    path: p.url,
                                    x: px, y: py, w: pw, h: imgH,
                                    sizing: { type: 'contain', w: pw, h: imgH }
                                });
                            }
                            if (p.caption) {
                                slide.addText(String(p.caption), {
                                    x: px, y: py + imgH + 0.03, w: pw, h: 0.24,
                                    fontSize: 8.2, bold: true, color: THEME.slateBody, align: 'center', fontFace: 'Segoe UI'
                                });
                            }
                        });
                    } else if (payload && payload.kind === 'wcp_before_after' && payload.item) {
                        const it = payload.item;
                        const colW = (innerW - 0.3) / 3;
                        if (it.before_image_url) {
                            slide.addImage({ path: it.before_image_url, x: innerX, y: innerY, w: colW, h: innerH - 0.35, sizing: { type: 'contain', w: colW, h: innerH - 0.35 } });
                        }
                        slide.addText('Before', { x: innerX, y: innerY + innerH - 0.3, w: colW, h: 0.28, fontSize: 12, bold: true, align: 'center', color: THEME.slateDark, fontFace: 'Segoe UI' });
                        if (it.after_image_url) {
                            slide.addImage({ path: it.after_image_url, x: innerX + colW + 0.15, y: innerY, w: colW, h: innerH - 0.35, sizing: { type: 'contain', w: colW, h: innerH - 0.35 } });
                        }
                        slide.addText('After', { x: innerX + colW + 0.15, y: innerY + innerH - 0.3, w: colW, h: 0.28, fontSize: 12, bold: true, align: 'center', color: THEME.slateDark, fontFace: 'Segoe UI' });
                        const textX = innerX + (colW + 0.15) * 2;
                        slide.addText(String(it.title || '-'), { x: textX, y: innerY, w: colW, h: 0.35, fontSize: 12, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI' });
                        slide.addText(String(it.after_text || '-'), { x: textX, y: innerY + 0.42, w: colW, h: innerH - 0.45, fontSize: 10.5, color: THEME.slateBody, valign: 'top', fontFace: 'Segoe UI' });
                    } else if (payload && payload.kind === 'cost_ratio_table' && payload.rows) {
                        const fmtEn = (v) => Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
                        const tblRows = [[
                            { text: 'Per', options: { bold: true, fontSize: 8.5, align: 'left', fill: { color: THEME.surface } } },
                            { text: 'Total Cost', options: { bold: true, fontSize: 8.5, align: 'center', fill: { color: THEME.surface } } },
                            { text: 'Cost Pareto', options: { bold: true, fontSize: 8.5, align: 'center', fill: { color: THEME.surface } } },
                            { text: 'Value Cost EXC pareto', options: { bold: true, fontSize: 8.5, align: 'center', fill: { color: THEME.surface }, color: THEME.crimsonBright } },
                            { text: '% Pareto Vs Total', options: { bold: true, fontSize: 8.5, align: 'center', fill: { color: THEME.surface } } },
                            { text: 'PGI Value', options: { bold: true, fontSize: 8.5, align: 'center', fill: { color: THEME.surface } } },
                            { text: '% Cost ratio', options: { bold: true, fontSize: 8.5, align: 'center', fill: { color: THEME.surface } } }
                        ]];
                        payload.rows.forEach((r) => {
                            const hasVal = (r.total_cost > 0 || r.cost_pareto > 0 || r.pgi_value > 0);
                            tblRows.push([
                                { text: r.period_code || '', options: { fontSize: 8, align: 'right' } },
                                { text: r.total_cost > 0 ? fmtEn(r.total_cost) : '', options: { fontSize: 8, align: 'right' } },
                                { text: r.cost_pareto > 0 ? fmtEn(r.cost_pareto) : '', options: { fontSize: 8, align: 'right' } },
                                { text: r.exc_pareto > 0 ? fmtEn(r.exc_pareto) : '', options: { fontSize: 8, align: 'right' } },
                                { text: r.pct_pareto !== null ? Number(r.pct_pareto).toFixed(2) + '%' : '', options: { fontSize: 8, align: 'right' } },
                                { text: r.pgi_value > 0 ? fmtEn(r.pgi_value) : '', options: { fontSize: 8, align: 'right' } },
                                { text: hasVal && r.pct_cost_ratio !== null ? Number(r.pct_cost_ratio).toFixed(2) + '%' : '', options: { fontSize: 8, align: 'right' } }
                            ]);
                        });
                        const tot = payload.totals || {};
                        tblRows.push([
                            { text: 'Total', options: { bold: true, fontSize: 8.5 } },
                            { text: fmtEn(tot.total_cost || 0), options: { bold: true, fontSize: 8.5, align: 'right' } },
                            { text: '', options: { fontSize: 8.5 } },
                            { text: '', options: { fontSize: 8.5 } },
                            { text: '', options: { fontSize: 8.5 } },
                            { text: fmtEn(tot.pgi_value || 0), options: { bold: true, fontSize: 8.5, align: 'right' } },
                            { text: Number(tot.pct_cost_ratio || 0).toFixed(2) + '%', options: { bold: true, fontSize: 8.5, align: 'right', color: THEME.crimsonBright } }
                        ]);
                        slide.addTable(tblRows, {
                            x: innerX, y: innerY, w: innerW,
                            border: { type: 'solid', color: '1F2937', pt: 0.5 },
                            fontFace: 'Segoe UI',
                            rowH: Math.min(0.28, innerH / Math.max(2, tblRows.length))
                        });
                    } else if (payload && payload.kind === 'improvement_before_after' && payload.item) {
                        const it = payload.item;
                        const colW = (innerW - 0.25) / 2;
                        slide.addText(String(it.title || '-'), { x: innerX, y: innerY, w: innerW, h: 0.3, fontSize: 12, bold: true, underline: true, color: THEME.slateDark, fontFace: 'Segoe UI' });
                        const imgY = innerY + 0.35;
                        const imgH = Math.min(2.5, (innerH - 0.4) * 0.55);
                        if (it.before_image_url) {
                            slide.addImage({ path: it.before_image_url, x: innerX, y: imgY, w: colW, h: imgH, sizing: { type: 'contain', w: colW, h: imgH } });
                        }
                        if (it.after_image_url) {
                            slide.addImage({ path: it.after_image_url, x: innerX + colW + 0.25, y: imgY, w: colW, h: imgH, sizing: { type: 'contain', w: colW, h: imgH } });
                        }
                        const txtY = imgY + imgH + 0.12;
                        const txtH = Math.max(1.0, innerY + innerH - txtY);
                        slide.addText('Kondisi sebelum:\n' + String(it.before_text || '-'), { x: innerX, y: txtY, w: colW, h: txtH, fontSize: 9.5, color: THEME.slateBody, valign: 'top', fontFace: 'Segoe UI' });
                        slide.addText('Kondisi sesudah:\n' + String(it.after_text || '-'), { x: innerX + colW + 0.25, y: txtY, w: colW, h: txtH, fontSize: 9.5, color: THEME.slateBody, valign: 'top', fontFace: 'Segoe UI' });
                    }

                    cursorX += boxW + colGap;
                }

                cursorY += rowH + rowGap;
            }
        }

        const safeName = (deckState.deckTitle || 'Presentasi_Weekly_Warehouse')
            .replace(/[^a-zA-Z0-9_-]+/g, '_');
        await pptx.writeFile({ fileName: `${safeName}.pptx` });
    }

    window.WHPptxExporter = {
        exportDeckToPptx
    };
})(window);
