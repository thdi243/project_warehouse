<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>Purchase Requisition Ditolak</title>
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
                background: linear-gradient(135deg, #d9534f, #c9302c);
                color: #ffffff;
                padding: 30px 24px;
                text-align: center;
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
                color: #fff5f5;
                word-break: break-word;
            }

            .content {
                padding: 28px 24px;
            }

            .greeting {
                font-size: 16px;
                margin-bottom: 12px;
                color: #d9534f;
                font-weight: 700;
            }

            .intro-text {
                margin: 0 0 16px;
                font-size: 14px;
                color: #475569;
                line-height: 1.6;
            }

            .info-card {
                background-color: #fdf8f8;
                border: 1px solid #f2dede;
                border-radius: 10px;
                padding: 18px 20px;
                margin: 18px 0 22px;
            }

            .info-card h3 {
                margin: 0 0 12px;
                color: #c9302c;
                font-size: 16px;
                font-weight: 700;
                border-bottom: 2px solid #f2dede;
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
                border-bottom: 1px dashed #f2dede;
                font-size: 13.5px;
                gap: 12px;
            }

            .info-list li:last-child {
                border-bottom: none;
                padding-bottom: 0;
            }

            .info-list strong {
                color: #c9302c;
                font-weight: 600;
                flex-shrink: 0;
                min-width: 130px;
            }

            .info-list span {
                text-align: right;
                word-break: break-word;
                color: #1e293b;
            }

            .action-section {
                text-align: center;
                margin: 28px 0 16px;
            }

            .btn-primary {
                display: inline-block;
                background-color: #d9534f;
                color: #ffffff !important;
                font-weight: 700;
                font-size: 15px;
                padding: 13px 34px;
                border-radius: 8px;
                text-decoration: none;
                box-shadow: 0 4px 14px rgba(217, 83, 79, 0.3);
                text-align: center;
                letter-spacing: 0.3px;
            }

            .closing-text {
                font-size: 13.5px;
                color: #475569;
                margin-top: 24px;
                line-height: 1.5;
            }

            .footer {
                background-color: #fcf8f8;
                padding: 18px 24px;
                text-align: center;
                font-size: 12px;
                color: #64748b;
                border-top: 1px solid #f2dede;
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
                    color: #c9302c !important;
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
        <div class="email-wrapper">
            <div class="container">
                <!-- Header -->
                <div class="header">
                    <h1>Purchase Requisition Ditolak</h1>
                    <p>Pemberitahuan Penolakan Dokumen PR</p>
                </div>

                <!-- Content -->
                <div class="content">
                    <p class="greeting">Yth. Bapak/Ibu {{ $recipientName }},</p>

                    <p class="intro-text">
                        Mohon maaf, pengajuan Purchase Requisition Anda dengan detail di bawah ini telah
                        <strong style="color: #c9302c;">DITOLAK</strong> oleh <strong>{{ $rejectorName ?? 'Approver' }}</strong>:
                    </p>

                    <!-- Info Card -->
                    <div class="info-card">
                        <h3>Detail PR</h3>
                        <ul class="info-list">
                            <li>
                                <strong>PR Number:</strong>
                                <span style="font-family: monospace; font-weight: 700; color: #c9302c; font-size: 14px;">{{ $pr->pr_number }}</span>
                            </li>
                            <li>
                                <strong>Pengaju:</strong>
                                <span style="font-weight: 600;">{{ $pr->requested_by }}</span>
                            </li>
                            <li>
                                <strong>Departemen:</strong>
                                <span style="text-transform: uppercase; font-weight: 600;">{{ $pr->department }}</span>
                            </li>
                            <li>
                                <strong>Tanggal PR:</strong>
                                <span>{{ \Carbon\Carbon::parse($pr->pr_date)->format('d F Y') }}</span>
                            </li>
                            <li>
                                <strong>Jenis / Detail:</strong>
                                <span>{{ $pr->jenis . ' / ' . $pr->detail_jenis }}</span>
                            </li>
                            @if (!empty($reason))
                                <li>
                                    <strong>Alasan Penolakan:</strong>
                                    <span style="color: #c9302c; font-weight: 600;">"{{ $reason }}"</span>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <!-- Action Button -->
                    <div class="action-section">
                        <a href="{{ $url }}" class="btn-primary" target="_blank">
                            Lihat Detail PR di Sistem
                        </a>
                    </div>

                    <p class="closing-text">
                        Silakan login ke portal aplikasi untuk merevisi atau mengecek detail dokumen terkait.<br><br>
                        Hormat kami,<br>
                        <strong>Digitalization Warehouse Management (DWM)</strong>
                    </p>
                </div>

                <!-- Footer -->
                <div class="footer">
                    <p>Email ini dikirim otomatis oleh sistem. Mohon tidak membalas email ini.</p>
                    <p style="margin-top: 4px; opacity: 0.8;">&copy; {{ date('Y') }} PT Bumi Alam Segar (BAS). All rights reserved.</p>
                </div>
            </div>
        </div>
    </body>

</html>