<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>Evaluasi Sparepart MRP (Need Review)</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            -webkit-text-size-adjust: 100%;
        }

        table {
            border-collapse: collapse;
        }

        .email-wrapper {
            width: 100%;
            background-color: #f1f5f9;
            padding: 24px 12px;
            box-sizing: border-box;
        }

        .container {
            max-width: 720px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
        }

        .header {
            background: linear-gradient(135deg, #d97706, #dc2626);
            color: #ffffff;
            padding: 28px 24px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 21px;
            font-weight: 700;
            letter-spacing: 0.3px;
            color: #ffffff;
        }

        .header p {
            margin: 6px 0 0;
            font-size: 13.5px;
            opacity: 0.95;
            color: #fef2f2;
        }

        .content {
            padding: 26px 24px;
        }

        .greeting {
            font-size: 16px;
            margin-bottom: 10px;
            color: #b45309;
            font-weight: 700;
        }

        .intro-text {
            margin: 0 0 18px;
            font-size: 14px;
            color: #475569;
            line-height: 1.6;
        }

        .info-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px 18px;
            margin-bottom: 20px;
        }

        .info-table {
            width: 100%;
            font-size: 13.5px;
        }

        .info-table td {
            padding: 6px 4px;
            vertical-align: top;
            border-bottom: 1px dashed #cbd5e1;
        }

        .info-table tr:last-child td {
            border-bottom: none;
        }

        .info-label {
            color: #64748b;
            width: 185px;
            font-weight: 600;
        }

        .info-value {
            color: #0f172a;
            font-weight: 600;
            word-break: break-word;
        }

        .desktop-items-view {
            display: block;
        }

        .mobile-items-view {
            display: none;
        }

        .data-table {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            font-size: 12.5px;
            margin-bottom: 22px;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #1e293b;
            font-weight: 700;
            text-align: left;
            padding: 10px 8px;
            border-bottom: 2px solid #cbd5e1;
            white-space: nowrap;
        }

        .data-table td {
            padding: 9px 8px;
            border-bottom: 1px solid #e2e8f0;
            color: #334155;
            vertical-align: middle;
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .text-center {
            text-align: center !important;
        }

        .text-right {
            text-align: right !important;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 700;
            color: #1d4ed8;
        }

        .usage-pill {
            display: inline-block;
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 999px;
            padding: 2px 9px;
            font-weight: 700;
            font-size: 11.5px;
            white-space: nowrap;
        }

        .mobile-item-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 10px;
        }

        .mobile-item-desc {
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            margin: 6px 0 4px;
            word-break: break-word;
        }

        .mobile-dept-badge {
            display: inline-block;
            background-color: #e2e8f0;
            color: #334155;
            border-radius: 4px;
            padding: 2px 7px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .mobile-qty-table {
            width: 100%;
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px;
        }

        .mobile-qty-table td {
            padding-top: 6px;
            font-size: 12px;
        }

        .cta-wrap {
            text-align: center;
            margin: 24px 0 8px;
        }

        .cta-btn {
            display: inline-block;
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 26px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
        }

        .footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 16px 24px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }

        @media only screen and (max-width: 600px) {
            .email-wrapper {
                padding: 10px 6px !important;
            }

            .header {
                padding: 22px 16px !important;
            }

            .header h1 {
                font-size: 18px !important;
            }

            .content {
                padding: 18px 14px !important;
            }

            .info-card {
                padding: 12px 14px !important;
            }

            .info-label {
                width: 125px !important;
                font-size: 12.5px !important;
            }

            .info-value {
                font-size: 12.5px !important;
            }

            .desktop-items-view {
                display: none !important;
            }

            .mobile-items-view {
                display: block !important;
            }

            .cta-btn {
                display: block !important;
                width: 100% !important;
                box-sizing: border-box !important;
                padding: 13px 16px !important;
            }

            .footer {
                padding: 14px 12px !important;
                font-size: 11.5px !important;
            }
        }

        @media (prefers-color-scheme: dark) {
            body, .email-wrapper {
                background-color: #0f172a !important;
                color: #e2e8f0 !important;
            }

            .container {
                background-color: #1e293b !important;
                border-color: #334155 !important;
            }

            .greeting {
                color: #fbbf24 !important;
            }

            .intro-text {
                color: #cbd5e1 !important;
            }

            .info-card, .mobile-item-card, .footer {
                background-color: #0f172a !important;
                border-color: #334155 !important;
            }

            .info-label {
                color: #94a3b8 !important;
            }

            .info-value, .mobile-item-desc, .data-table td {
                color: #f1f5f9 !important;
            }

            .data-table {
                border-color: #334155 !important;
            }

            .data-table th {
                background-color: #0f172a !important;
                color: #e2e8f0 !important;
                border-bottom-color: #334155 !important;
            }

            .data-table td {
                border-bottom-color: #334155 !important;
            }

            .mono {
                color: #60a5fa !important;
            }

            .mobile-dept-badge {
                background-color: #334155 !important;
                color: #e2e8f0 !important;
            }
        }
    </style>
</head>

<body>
    <div class="email-wrapper">
        <div class="container">
            <div class="header">
                <h1>Evaluasi Sparepart MRP (Need Review)</h1>
                <p>Item Master MRP Tanpa Pemakaian Reservasi 3 Bulan</p>
            </div>

            <div class="content">
                <div class="greeting">Halo, {{ $recipientName }}</div>
                <p class="intro-text">
                    Berdasarkan hasil evaluasi data <strong>Master MRP Sparepart</strong> terhadap data
                    <strong>Reservasi 3 Bulan (SAP GI)</strong>, ditemukan daftar item sparepart berikut memiliki
                    <strong>0 pemakaian reservasi</strong> pada periode evaluasi. Mohon dilakukan review apakah kuota
                    MRP item berikut masih perlu dipertahankan, direvisi, atau dihapus melalui menu Pengajuan MRP.
                </p>

                <div class="info-card">
                    <table class="info-table">
                        <tr>
                            <td class="info-label">Departemen</td>
                            <td class="info-value">{{ $departemenLabel }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Periode Data Reservasi</td>
                            <td class="info-value">{{ $periodeLabel }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Total Item Need Review</td>
                            <td class="info-value">{{ count($items) }} Item</td>
                        </tr>
                        <tr>
                            <td class="info-label">Dikirim Oleh</td>
                            <td class="info-value">{{ $senderName }}</td>
                        </tr>
                        @if (!empty($catatan))
                            <tr>
                                <td class="info-label">Catatan Admin WSP</td>
                                <td class="info-value">{{ $catatan }}</td>
                            </tr>
                        @endif
                    </table>
                </div>

                <!-- 1. Tampilan Desktop & Tablet -->
                <div class="desktop-items-view">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 36px;">No</th>
                                <th>MID</th>
                                <th>Material Description</th>
                                <th>Dept / Bagian</th>
                                <th class="text-right">MRP/Bln</th>
                                <th class="text-right">MRP/3 Bln</th>
                                <th class="text-center">Usage 3 Bln</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $idx => $item)
                                @php
                                    $qtyBln = (float) ($item['qty_mrp'] ?? 0);
                                    $qty3Bln = (float) ($item['qty_mrp_3m'] ?? $qtyBln * 3);
                                    $usage = (float) ($item['usage_3m'] ?? 0);
                                    $uom = $item['uom'] ?? 'PCS';
                                    $dept = strtoupper($item['departemen'] ?? '-');
                                    $bagian = !empty($item['bagian'])
                                        ? ' (' . ucwords(strtolower(str_replace('_', ' ', $item['bagian']))) . ')'
                                        : '';
                                    $fmtBln = rtrim(rtrim(number_format($qtyBln, 2, ',', '.'), '0'), ',');
                                    $fmt3Bln = rtrim(rtrim(number_format($qty3Bln, 2, ',', '.'), '0'), ',');
                                    $fmtUsage = rtrim(rtrim(number_format($usage, 2, ',', '.'), '0'), ',');
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="mono">{{ $item['mid'] }}</td>
                                    <td>{{ $item['deskripsi'] ?? '-' }}</td>
                                    <td>{{ $dept }}{{ $bagian }}</td>
                                    <td class="text-right">{{ $fmtBln }} {{ $uom }}</td>
                                    <td class="text-right">{{ $fmt3Bln }} {{ $uom }}</td>
                                    <td class="text-center">
                                        <span class="usage-pill">{{ $fmtUsage }} {{ $uom }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- 2. Tampilan Mobile (Stacked Cards agar tidak terpotong di layar HP) -->
                <div class="mobile-items-view">
                    @foreach ($items as $idx => $item)
                        @php
                            $qtyBln = (float) ($item['qty_mrp'] ?? 0);
                            $qty3Bln = (float) ($item['qty_mrp_3m'] ?? $qtyBln * 3);
                            $usage = (float) ($item['usage_3m'] ?? 0);
                            $uom = $item['uom'] ?? 'PCS';
                            $dept = strtoupper($item['departemen'] ?? '-');
                            $bagian = !empty($item['bagian'])
                                ? ' (' . ucwords(strtolower(str_replace('_', ' ', $item['bagian']))) . ')'
                                : '';
                            $fmtBln = rtrim(rtrim(number_format($qtyBln, 2, ',', '.'), '0'), ',');
                            $fmt3Bln = rtrim(rtrim(number_format($qty3Bln, 2, ',', '.'), '0'), ',');
                            $fmtUsage = rtrim(rtrim(number_format($usage, 2, ',', '.'), '0'), ',');
                        @endphp
                        <div class="mobile-item-card">
                            <table style="width: 100%;">
                                <tr>
                                    <td>
                                        <span style="font-size: 12px; color: #64748b;">#{{ $idx + 1 }}</span>
                                        <span class="mono" style="font-size: 14px; margin-left: 4px;">{{ $item['mid'] }}</span>
                                    </td>
                                    <td class="text-right">
                                        <span class="usage-pill">Usage: {{ $fmtUsage }} {{ $uom }}</span>
                                    </td>
                                </tr>
                            </table>
                            <div class="mobile-item-desc">{{ $item['deskripsi'] ?? '-' }}</div>
                            <div>
                                <span class="mobile-dept-badge">{{ $dept }}{{ $bagian }}</span>
                            </div>
                            <table class="mobile-qty-table">
                                <tr>
                                    <td style="color: #64748b;">MRP / Bln: <strong style="color: inherit;">{{ $fmtBln }} {{ $uom }}</strong></td>
                                    <td class="text-right" style="color: #64748b;">MRP / 3 Bln: <strong style="color: inherit;">{{ $fmt3Bln }} {{ $uom }}</strong></td>
                                </tr>
                            </table>
                        </div>
                    @endforeach
                </div>

                <div class="cta-wrap">
                    <a href="{{ $actionUrl }}" class="cta-btn">Ajukan Revisi / Hapus MRP</a>
                </div>
            </div>

            <div class="footer">
                Email ini dikirim secara otomatis oleh sistem <strong>Digitalization Warehouse Management (WSP)</strong>.<br>
                Mohon tidak membalas email ini secara langsung.
            </div>
        </div>
    </div>
</body>

</html>
