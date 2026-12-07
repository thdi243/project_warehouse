<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>SO WFG Report</title>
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
                background: #ffffff;
                border-radius: 12px;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
                border: 1px solid #e2e8f0;
                overflow: hidden;
            }

            .header {
                background: linear-gradient(135deg, #3b82f6, #2563eb);
                color: white;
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
                opacity: 0.95;
                font-size: 14px;
                color: #f0fdf9;
            }

            .content {
                padding: 28px 24px;
            }

            .greeting {
                font-size: 16px;
                margin-bottom: 16px;
                font-weight: 700;
                color: #0f172a;
            }

            .highlight-box {
                background: #eff6ff;
                border-left: 5px solid #3b82f6;
                padding: 16px 20px;
                border-radius: 8px;
                margin: 20px 0;
                font-size: 14.5px;
                line-height: 1.6;
            }

            .highlight-box strong {
                color: #1e40af;
            }

            .closing {
                margin-top: 25px;
                font-size: 14px;
                color: #475569;
                line-height: 1.6;
            }

            .signature {
                margin-top: 20px;
                color: #64748b;
                font-size: 13.5px;
            }

            .signature strong {
                color: #1e293b;
                font-size: 15px;
            }

            .footer {
                background-color: #f8fafc;
                padding: 18px 24px;
                text-align: center;
                font-size: 12px;
                color: #64748b;
                border-top: 1px solid #e2e8f0;
            }

            /* Responsive Tablet & Mobile */
            @media screen and (max-width: 600px) {
                .email-wrapper {
                    padding: 10px 4px;
                }

                .container {
                    border-radius: 8px;
                }

                .header {
                    padding: 20px 14px;
                }

                .header h1 {
                    font-size: 18px;
                }

                .content {
                    padding: 18px 14px;
                }

                .highlight-box {
                    padding: 14px;
                    font-size: 13.5px;
                }
            }
        </style>
    </head>

    <body>
        <div class="email-wrapper">
            <div class="container">
                <div class="header">
                    <h1>Laporan Stock Opname WFG</h1>
                    <p>Periode: {{ $period }}</p>
                </div>
                <div class="content">
                    <div class="greeting">Halo Tim,</div>
                    <p style="margin-top: 0;">Berikut terlampir laporan hasil Stock Opname Warehouse Finished Goods (WFG) untuk periode <strong>{{ $period }}</strong>.</p>
                    
                    <div class="highlight-box">
                        Mohon untuk memeriksa file PDF dan Excel yang terlampir pada email ini sebagai dokumen validasi fisik dan sistem.
                    </div>

                    <div class="closing">
                        Jika terdapat perbedaan data atau pertanyaan lebih lanjut, silakan segera menghubungi tim Administrasi WFG.
                    </div>

                    <div class="signature">
                        Hormat kami,<br>
                        <strong>Tim Warehouse Finished Goods (WFG)</strong><br>
                        PT Bumi Alam Segar
                    </div>
                </div>
                <div class="footer">
                    <p style="margin: 0;">Email ini dibuat dan dikirim secara otomatis oleh Digitalization Warehouse Management System.</p>
                </div>
            </div>
        </div>
    </body>

</html>