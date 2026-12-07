<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>Penerimaan Material</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                background-color: #f1f5f9;
                color: #334155;
                margin: 0;
                padding: 0;
                line-height: 1.5;
                -webkit-font-smoothing: antialiased;
            }

            .email-wrapper {
                width: 100%;
                background-color: #f1f5f9;
                padding: 24px 12px;
                box-sizing: border-box;
            }

            .container {
                max-width: 650px;
                margin: 0 auto;
            }

            .card {
                background: #ffffff;
                border-radius: 12px;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
                border: 1px solid #e2e8f0;
                padding: 24px 28px;
                margin-bottom: 18px;
            }

            .header {
                text-align: center;
                background: linear-gradient(135deg, #1e293b, #0f172a);
                color: #ffffff;
                border: none;
            }

            .header h1 {
                color: #ffffff;
                margin: 0;
                font-size: 22px;
                font-weight: 700;
            }

            .header p {
                color: #cbd5e1;
                margin: 8px 0 0;
                font-size: 14px;
                word-break: break-word;
            }

            .info-card {
                background: #f0f9ff;
                border-left: 5px solid #0284c7;
                border-radius: 8px;
                padding: 16px 20px;
                font-size: 14px;
                line-height: 1.6;
            }

            .info-card p {
                margin: 0;
                color: #0369a1;
            }

            /* Desktop Table View */
            .desktop-items-view {
                display: block;
                width: 100%;
                margin-top: 14px;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                overflow: hidden;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                font-size: 13px;
            }

            th {
                background-color: #f1f5f9;
                color: #334155;
                padding: 10px 12px;
                text-align: left;
                font-weight: 600;
                border-bottom: 2px solid #cbd5e1;
                font-size: 12px;
                text-transform: uppercase;
            }

            td {
                padding: 10px 12px;
                border-bottom: 1px solid #e2e8f0;
                color: #334155;
            }

            tr:nth-child(even) td {
                background-color: #f8fafc;
            }

            /* Mobile Cards View */
            .mobile-items-view {
                display: none;
                mso-hide: all;
            }

            .footer {
                text-align: center;
                margin-top: 25px;
                color: #64748b;
                font-size: 12px;
                line-height: 1.5;
            }

            .footer p {
                margin: 4px 0;
            }

            /* Responsive Tablet & Mobile */
            @media screen and (max-width: 600px) {
                .email-wrapper {
                    padding: 10px 4px;
                }

                .card {
                    padding: 18px 14px;
                    border-radius: 8px;
                    margin-bottom: 12px;
                }

                .header h1 {
                    font-size: 18px;
                }

                .desktop-items-view {
                    display: none !important;
                }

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

                .mobile-item-po {
                    font-family: monospace;
                    font-size: 12px;
                    color: #64748b;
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
                    color: #0284c7;
                    font-size: 14px;
                }
            }
        </style>
    </head>

    <body>
        <div class="email-wrapper">
            <div class="container">
                <div class="card header">
                    <h1>Penerimaan Material Berhasil</h1>
                    <p>Material Document: <strong style="color: #38bdf8; font-family: monospace;">{{ $data['material_doc'] }}</strong></p>
                </div>

                <div class="card info-card">
                    <p><strong>Selamat!</strong> Data material dengan Material Document
                        <strong>{{ $data['material_doc'] }}</strong> telah diterima dan sudah tersimpan di gudang.</p>
                </div>

                <div class="card">
                    <h3 style="color: #0f172a; margin: 0; font-size: 16px;">Daftar Barang Diterima</h3>

                    <!-- Desktop View Table -->
                    <div class="desktop-items-view">
                        <table>
                            <thead>
                                <tr>
                                    <th width="25%">MID</th>
                                    <th>Nama Barang</th>
                                    <th width="25%">PO Number</th>
                                    <th width="15%" style="text-align: right;">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($data['list'] as $item)
                                    <tr>
                                        <td style="font-family: monospace; font-weight: 700; white-space: nowrap;">{{ $item['mid'] }}</td>
                                        <td style="word-break: break-word;">{{ $item['nama_barang'] }}</td>
                                        <td style="font-family: monospace; white-space: nowrap;">{{ $item['po_number'] }}</td>
                                        <td style="text-align: right; font-weight: 700; white-space: nowrap;">{{ $item['gr_qty'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile View Cards (Tanpa Perlu Scroll Horizontal) -->
                    <div class="mobile-items-view">
                        @foreach ($data['list'] as $item)
                            <div class="mobile-item-card">
                                <div class="mobile-item-top">
                                    <span class="mobile-item-mid">{{ $item['mid'] }}</span>
                                    <span class="mobile-item-po">PO: {{ $item['po_number'] }}</span>
                                </div>
                                <div class="mobile-item-desc">{{ $item['nama_barang'] }}</div>
                                <div class="mobile-item-bottom">
                                    <span class="mobile-item-qty-label">Qty Diterima:</span>
                                    <span class="mobile-item-qty-val">{{ $item['gr_qty'] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="footer">
                    <p>Terima kasih atas kerjasamanya.</p>
                    <p>Email ini dikirim otomatis oleh sistem Warehouse Management.</p>
                </div>
            </div>
        </div>
    </body>

</html>