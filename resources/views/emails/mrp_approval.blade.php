<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>Persetujuan Pengajuan MRP Sparepart</title>
        <style>
            /* Base Reset */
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
                mso-table-lspace: 0pt;
                mso-table-rspace: 0pt;
            }

            .email-wrapper {
                width: 100%;
                background-color: #f1f5f9;
                padding: 24px 12px;
                box-sizing: border-box;
            }

            .container {
                max-width: 620px;
                margin: 0 auto;
                background-color: #ffffff;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
                border: 1px solid #e2e8f0;
            }

            .header {
                background: linear-gradient(135deg, #1f6feb, #0947a7);
                color: #ffffff;
                padding: 30px 24px;
                text-align: center;
            }

            .header h1 {
                margin: 0;
                font-size: 22px;
                font-weight: 700;
                letter-spacing: 0.5px;
                color: #ffffff;
            }

            .header p {
                margin: 8px 0 0;
                font-size: 14px;
                opacity: 0.95;
                color: #f0f6fc;
                word-break: break-word;
            }

            .content {
                padding: 28px 24px;
            }

            .greeting {
                font-size: 16px;
                margin-bottom: 12px;
                color: #1f6feb;
                font-weight: 700;
            }

            .intro-text {
                margin: 0 0 16px;
                font-size: 14px;
                color: #475569;
                line-height: 1.6;
            }

            .info-card {
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 18px 20px;
                margin: 18px 0 22px;
            }

            .info-card h3 {
                margin: 0 0 12px;
                color: #0f172a;
                font-size: 16px;
                font-weight: 700;
                border-bottom: 2px solid #e2e8f0;
                padding-bottom: 8px;
            }

            .info-list {
                list-style: none;
                padding: 0;
                margin: 0;
            }

            .info-list li {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                padding: 9px 0;
                border-bottom: 1px dashed #cbd5e1;
                font-size: 13.5px;
                gap: 12px;
            }

            .info-list li:last-child {
                border-bottom: none;
                padding-bottom: 0;
            }

            .info-list strong {
                color: #475569;
                font-weight: 600;
                flex-shrink: 0;
                min-width: 130px;
            }

            .info-list span {
                text-align: right;
                word-break: break-word;
                color: #1e293b;
            }

            /* Desktop Table View */
            .desktop-items-view {
                display: block;
                width: 100%;
                margin: 12px 0;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                overflow: hidden;
            }

            .table-items {
                width: 100%;
                border-collapse: collapse;
                font-size: 13px;
                background-color: #ffffff;
            }

            .table-items th {
                background-color: #f1f5f9;
                color: #334155;
                font-weight: 600;
                padding: 10px 12px;
                border-bottom: 2px solid #cbd5e1;
                text-align: left;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            .table-items td {
                padding: 10px 12px;
                border-bottom: 1px solid #e2e8f0;
                color: #334155;
                vertical-align: middle;
            }

            .table-items tbody tr:last-child td {
                border-bottom: none;
            }

            /* Mobile Cards View (Default Hidden di Desktop) */
            .mobile-items-view {
                display: none;
                mso-hide: all;
            }

            .badge {
                display: inline-block;
                padding: 3px 8px;
                border-radius: 4px;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .badge-add {
                background-color: #dcfce7;
                color: #15803d;
            }

            .badge-revise {
                background-color: #fef9c3;
                color: #854d0e;
            }

            .badge-delete {
                background-color: #fee2e2;
                color: #b91c1c;
            }

            .action-section {
                text-align: center;
                margin: 28px 0 16px;
            }

            .btn-primary {
                display: inline-block;
                background: linear-gradient(135deg, #1f6feb, #0947a7);
                color: #ffffff !important;
                padding: 13px 32px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 700;
                font-size: 15px;
                box-shadow: 0 4px 12px rgba(31, 111, 235, 0.3);
                letter-spacing: 0.3px;
                text-align: center;
            }

            .helper-text {
                font-size: 12.5px;
                color: #64748b;
                text-align: center;
                margin: 16px 0 0;
                line-height: 1.5;
            }

            .footer {
                background-color: #f8fafc;
                padding: 18px 24px;
                text-align: center;
                font-size: 12px;
                color: #64748b;
                border-top: 1px solid #e2e8f0;
            }

            .footer p {
                margin: 0;
                line-height: 1.5;
            }

            /* Responsive Tablet (Max 680px) */
            @media screen and (max-width: 680px) {
                .email-wrapper {
                    padding: 16px 8px;
                }

                .container {
                    border-radius: 10px;
                }

                .header {
                    padding: 24px 18px;
                }

                .header h1 {
                    font-size: 20px;
                }

                .content {
                    padding: 22px 18px;
                }
            }

            /* Responsive Mobile (Max 520px) */
            @media screen and (max-width: 520px) {
                .email-wrapper {
                    padding: 10px 4px;
                }

                .container {
                    border-radius: 8px;
                    box-shadow: none;
                }

                .header {
                    padding: 20px 14px;
                }

                .header h1 {
                    font-size: 18px;
                }

                .header p {
                    font-size: 13px;
                }

                .content {
                    padding: 18px 14px;
                }

                .info-card {
                    padding: 14px;
                    border-radius: 8px;
                    margin: 15px 0;
                }

                /* Layout Vertikal: Label di atas, Value di bawah */
                .info-list li {
                    display: block !important;
                    padding: 8px 0 !important;
                }

                .info-list strong {
                    display: block !important;
                    font-size: 11.5px !important;
                    color: #64748b !important;
                    text-transform: uppercase !important;
                    letter-spacing: 0.5px !important;
                    margin-bottom: 3px !important;
                    min-width: auto !important;
                }

                .info-list span {
                    display: block !important;
                    text-align: left !important;
                    font-size: 14px !important;
                    font-weight: 500 !important;
                }

                /* Sembunyikan Tabel di Mobile agar Tidak Butuh Gesture Swipe Horizontal */
                .desktop-items-view {
                    display: none !important;
                }

                /* Tampilkan Card View 100% Pas di Layar HP */
                .mobile-items-view {
                    display: block !important;
                    width: 100% !important;
                    margin-top: 10px !important;
                }

                .mobile-item-card {
                    background-color: #f8fafc;
                    border: 1px solid #e2e8f0;
                    border-radius: 8px;
                    padding: 12px;
                    margin-bottom: 10px;
                    box-sizing: border-box;
                }

                .mobile-item-top {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 6px;
                }

                .mobile-item-mid {
                    font-family: monospace;
                    font-weight: 700;
                    font-size: 14px;
                    color: #0f172a;
                }

                .mobile-item-desc {
                    font-size: 13px;
                    color: #334155;
                    line-height: 1.45;
                    margin-bottom: 8px;
                    word-break: break-word;
                }

                .mobile-item-bottom {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    border-top: 1px dashed #cbd5e1;
                    padding-top: 6px;
                    font-size: 12.5px;
                }

                .mobile-item-qty-label {
                    color: #64748b;
                    font-size: 12px;
                }

                .mobile-item-qty-val {
                    font-weight: 700;
                    color: #0f172a;
                    font-size: 13.5px;
                }

                .mobile-more-items {
                    text-align: center;
                    color: #64748b;
                    font-style: italic;
                    font-size: 12px;
                    padding: 10px;
                    background-color: #f8fafc;
                    border-radius: 6px;
                    border: 1px dashed #cbd5e1;
                    margin-bottom: 10px;
                }

                .btn-primary {
                    display: block !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                    padding: 14px 16px !important;
                    font-size: 15px !important;
                }

                .footer {
                    padding: 16px 14px;
                    font-size: 11.5px;
                }
            }
        </style>
    </head>

    <body>
        <div class="email-wrapper">
            <div class="container">
                <!-- Header -->
                <div class="header">
                    <h1>MRP SPAREPART NOTIFICATION</h1>
                    <p>{{ $customTitle }}</p>
                </div>

                <!-- Content -->
                <div class="content">
                    <div class="greeting">Halo, {{ $recipientName }}</div>
                    <p class="intro-text">
                        Terdapat dokumen pengajuan kuota <strong>MRP Sparepart</strong> yang membutuhkan peninjauan dan
                        persetujuan Anda:
                    </p>

                    <!-- Info Card -->
                    <div class="info-card">
                        <h3>Rincian Pengajuan</h3>
                        <ul class="info-list">
                            <li>
                                <strong>No Dokumen:</strong>
                                <span style="font-family: monospace; font-weight: 700; color: #1f6feb; font-size: 14px;">{{ $mrpRequest->no_doc }}</span>
                            </li>
                            <li>
                                <strong>Tanggal Pengajuan:</strong>
                                <span>{{ $mrpRequest->request_date }}</span>
                            </li>
                            <li>
                                <strong>Pemohon:</strong>
                                <span style="font-weight: 600;">{{ $mrpRequest->user ? ($mrpRequest->user->nama_lengkap ?: $mrpRequest->user->username) : '-' }}</span>
                            </li>
                            <li>
                                <strong>Departemen:</strong>
                                <span style="text-transform: uppercase; font-weight: 600;">{{ $mrpRequest->departemen }}</span>
                            </li>
                            @if ($approval)
                                <li>
                                    <strong>Tahap Approval:</strong>
                                    <span style="font-weight: 700; color: #0f766e;">{{ $approval->role_name }}</span>
                                </li>
                            @endif
                            <li>
                                <strong>Total Item:</strong>
                                <span>{{ count($mrpRequest->items) }} Sparepart</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Items Section -->
                    @if (count($mrpRequest->items) > 0)
                        <div style="margin-top: 20px;">
                            <strong style="color: #0f172a; font-size: 14px;">Ringkasan Sparepart:</strong>

                            <!-- 1. Tampilan Desktop & Tablet (Tabel Lengkap) -->
                            <div class="desktop-items-view">
                                <table class="table-items">
                                    <thead>
                                        <tr>
                                            <th width="24%">MID</th>
                                            <th>Deskripsi Sparepart</th>
                                            <th width="15%" style="text-align: center;">Aksi</th>
                                            <th width="20%" style="text-align: right;">Qty Usulan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($mrpRequest->items->take(5) as $it)
                                            @php
                                                $badgeClass =
                                                    $it->tipe_aksi === 'add'
                                                        ? 'badge-add'
                                                        : ($it->tipe_aksi === 'delete'
                                                            ? 'badge-delete'
                                                            : 'badge-revise');
                                            @endphp
                                            <tr>
                                                <td style="font-family: monospace; font-weight: 700; white-space: nowrap; color: #0f172a;">{{ $it->mid }}</td>
                                                <td style="font-size: 12.5px; line-height: 1.4;">{{ $it->deskripsi }}</td>
                                                <td style="text-align: center; white-space: nowrap;">
                                                    <span class="badge {{ $badgeClass }}">{{ $it->tipe_aksi }}</span>
                                                </td>
                                                <td style="text-align: right; font-weight: 700; white-space: nowrap; color: #0f172a;">
                                                    {{ number_format($it->qty_requirement, 0, ',', '.') }} {{ $it->uom }}
                                                </td>
                                            </tr>
                                        @endforeach
                                        @if (count($mrpRequest->items) > 5)
                                            <tr>
                                                <td colspan="4" style="text-align: center; color: #64748b; font-style: italic; padding: 8px 12px; background-color: #f8fafc;">
                                                    ... dan {{ count($mrpRequest->items) - 5 }} sparepart lainnya.
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>

                            <!-- 2. Tampilan Mobile HP (Card List 100% Pas, Tanpa Scroll Horizontal) -->
                            <div class="mobile-items-view">
                                @foreach ($mrpRequest->items->take(5) as $it)
                                    @php
                                        $badgeClass =
                                            $it->tipe_aksi === 'add'
                                                ? 'badge-add'
                                                : ($it->tipe_aksi === 'delete'
                                                    ? 'badge-delete'
                                                    : 'badge-revise');
                                    @endphp
                                    <div class="mobile-item-card">
                                        <div class="mobile-item-top">
                                            <span class="mobile-item-mid">{{ $it->mid }}</span>
                                            <span class="badge {{ $badgeClass }}">{{ $it->tipe_aksi }}</span>
                                        </div>
                                        <div class="mobile-item-desc">{{ $it->deskripsi }}</div>
                                        <div class="mobile-item-bottom">
                                            <span class="mobile-item-qty-label">Qty Usulan:</span>
                                            <span class="mobile-item-qty-val">{{ number_format($it->qty_requirement, 0, ',', '.') }} {{ $it->uom }}</span>
                                        </div>
                                    </div>
                                @endforeach
                                @if (count($mrpRequest->items) > 5)
                                    <div class="mobile-more-items">
                                        ... dan {{ count($mrpRequest->items) - 5 }} sparepart lainnya.
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Action Button -->
                    <div class="action-section">
                        <a href="{{ $url }}" class="btn-primary" target="_blank">
                            Buka & Proses Persetujuan
                        </a>
                    </div>

                    <p class="helper-text">
                        Silakan login ke portal aplikasi untuk melakukan peninjauan dan memberikan persetujuan dokumen di atas.
                    </p>
                </div>

                <!-- Footer -->
                <div class="footer">
                    <p>Email otomatis dari <strong>Warehouse Management System (WSP MRP)</strong>.</p>
                    <p style="margin-top: 4px; opacity: 0.8;">&copy; {{ date('Y') }} PT Bumi Alam Segar (BAS). All rights reserved.</p>
                </div>
            </div>
        </div>
    </body>

</html>