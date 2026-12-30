<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>Status Pengajuan MRP Sparepart</title>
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
            }

            .email-wrapper {
                width: 100%;
                background-color: #f1f5f9;
                padding: 24px 12px;
                box-sizing: border-box;
            }

            .container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
                border: 1px solid #e2e8f0;
            }

            .header {
                color: #ffffff;
                padding: 30px 24px;
                text-align: center;
            }

            .header-approved {
                background: linear-gradient(135deg, #10b981, #047857);
            }

            .header-rejected {
                background: linear-gradient(135deg, #ef4444, #b91c1c);
            }

            .header-finished {
                background: linear-gradient(135deg, #0284c7, #0369a1);
            }

            .header h1 {
                margin: 0;
                font-size: 22px;
                font-weight: 700;
                color: #ffffff;
            }

            .header p {
                margin: 8px 0 0;
                font-size: 14px;
                opacity: 0.95;
                color: #f8fafc;
                word-break: break-word;
            }

            .content {
                padding: 28px 24px;
            }

            .greeting {
                font-size: 16px;
                margin-bottom: 14px;
                font-weight: 700;
                color: #0f172a;
            }

            .info-card {
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 18px 20px;
                margin: 18px 0;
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

            .alert-box {
                padding: 16px;
                border-radius: 8px;
                margin: 18px 0;
                font-size: 14px;
                line-height: 1.6;
            }

            .alert-rejected {
                background-color: #fef2f2;
                border: 1px solid #fecaca;
                color: #991b1b;
            }

            .alert-approved {
                background-color: #f0fdf4;
                border: 1px solid #bbf7d0;
                color: #166534;
            }

            .alert-finished {
                background-color: #f0f9ff;
                border: 1px solid #bae6fd;
                color: #075985;
            }

            .action-section {
                text-align: center;
                margin: 26px 0 14px;
            }

            .btn-primary {
                display: inline-block;
                background: linear-gradient(135deg, #1f6feb, #0947a7);
                color: #ffffff !important;
                padding: 13px 32px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 700;
                font-size: 14.5px;
                text-align: center;
            }

            .footer {
                background-color: #f8fafc;
                padding: 18px 24px;
                text-align: center;
                font-size: 12px;
                color: #64748b;
                border-top: 1px solid #e2e8f0;
            }

            /* Responsive Tablet (Max 680px) */
            @media screen and (max-width: 680px) {
                .email-wrapper {
                    padding: 16px 8px;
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

            /* Responsive Mobile (Max 480px) */
            @media screen and (max-width: 480px) {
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
                }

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
        @php
            $headerClass =
                $statusType === 'rejected'
                    ? 'header-rejected'
                    : ($statusType === 'finished'
                        ? 'header-finished'
                        : 'header-approved');
            $statusTitle =
                $statusType === 'rejected'
                    ? 'PENGAJUAN DITOLAK'
                    : ($statusType === 'finished'
                        ? 'SELESAI DIEKSEKUSI SAP'
                        : 'PENGAJUAN DISETUJUI');
        @endphp

        <div class="email-wrapper">
            <div class="container">
                <div class="header {{ $headerClass }}">
                    <h1>{{ $statusTitle }}</h1>
                    <p>MRP Sparepart: {{ $mrpRequest->no_doc }}</p>
                </div>

                <div class="content">
                    <div class="greeting">Halo, {{ $recipientName }}</div>

                    @if ($statusType === 'rejected')
                        <div class="alert-box alert-rejected">
                            <strong>Pemberitahuan Penolakan:</strong><br>
                            Pengajuan MRP Sparepart Anda dengan nomor dokumen <strong>{{ $mrpRequest->no_doc }}</strong>
                            telah <strong>ditolak</strong> oleh <strong>{{ $actorName }}</strong>.
                            @if ($reason)
                                <div style="margin-top: 8px; padding-top: 8px; border-top: 1px dashed #fca5a5;">
                                    <em>"{{ $reason }}"</em>
                                </div>
                            @endif
                        </div>
                    @elseif($statusType === 'finished')
                        <div class="alert-box alert-finished">
                            <strong>Pemberitahuan Selesai SAP:</strong><br>
                            Seluruh item sparepart pada pengajuan <strong>{{ $mrpRequest->no_doc }}</strong> telah
                            <strong>selesai diupdate ke SAP</strong> oleh Admin WSP dan Data Master MRP telah disinkronkan.
                        </div>
                    @else
                        <div class="alert-box alert-approved">
                            <strong>Pemberitahuan Persetujuan:</strong><br>
                            Pengajuan MRP Sparepart Anda dengan nomor dokumen <strong>{{ $mrpRequest->no_doc }}</strong>
                            telah <strong>disetujui</strong> oleh <strong>{{ $actorName }}</strong> dan diteruskan ke
                            tahap berikutnya / siap dieksekusi ke SAP.
                        </div>
                    @endif

                    <div class="info-card">
                        <h3>Rincian Pengajuan</h3>
                        <ul class="info-list">
                            <li>
                                <strong>No Dokumen:</strong>
                                <span style="font-family: monospace; font-weight: 700; color: #1f6feb;">{{ $mrpRequest->no_doc }}</span>
                            </li>
                            <li>
                                <strong>Tanggal:</strong>
                                <span>{{ $mrpRequest->request_date }}</span>
                            </li>
                            <li>
                                <strong>Departemen:</strong>
                                <span style="text-transform: uppercase;">{{ $mrpRequest->departemen }}</span>
                            </li>
                            <li>
                                <strong>Total Item:</strong>
                                <span>{{ count($mrpRequest->items) }} Sparepart</span>
                            </li>
                        </ul>
                    </div>

                    <div class="action-section">
                        <a href="{{ $url }}" class="btn-primary" target="_blank">
                            Lihat Riwayat Pengajuan
                        </a>
                    </div>
                </div>

                <div class="footer">
                    <p style="margin: 0;">Email otomatis dari <strong>Warehouse Management System (WSP MRP)</strong>.</p>
                    <p style="margin: 4px 0 0; opacity: 0.8;">&copy; {{ date('Y') }} PT Bumi Alam Segar (BAS). All rights reserved.</p>
                </div>
            </div>
        </div>
    </body>

</html>