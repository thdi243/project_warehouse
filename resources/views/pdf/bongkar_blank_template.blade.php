<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <title>Template Form Kosong Bongkar Muat {{ $warehouse ?? 'WFG' }}</title>
        <style>
            @page {
                margin: 18px 22px;
            }

            body {
                font-family: Arial, Helvetica, sans-serif;
                font-size: 9px;
                color: #000;
                margin: 0;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            .bordered td,
            .bordered th {
                border: 1px solid #000;
                padding: 2px 4px;
            }

            .no-border td {
                border: none;
                padding: 1.5px 3px;
            }

            .text-center {
                text-align: center;
            }

            .text-right {
                text-align: right;
            }

            .fw-bold {
                font-weight: bold;
            }

            .blank-row td {
                height: 14px;
            }
        </style>
    </head>

    <body>
        @php
            $wh = strtoupper($warehouse ?? 'WPM');
            $frm = $formCode ?? 'FRM/' . $wh . '/01/000/004-01';
            $rows = (int) ($rowCount ?? 18);
            $summaryRows = 3;
        @endphp

        {{-- HEADER BOX --}}
        <table class="bordered">
            <tr>
                <td rowspan="4" class="text-center" style="width: 22%;">
                    <img src="{{ public_path('assets/images/logo/logo.png') }}" width="105">
                </td>
                <td class="text-center fw-bold" style="width: 46%; font-size: 11.5px;">PT. BUMI ALAM SEGAR</td>
                <td style="width: 10%; border-right: none;">No. Dok.</td>
                <td style="width: 22%; border-left: none;">: </td>
            </tr>
            <tr>
                <td class="text-center fw-bold" style="font-size: 10px;">WAREHOUSE</td>
                <td style="border-right: none;">Rev.</td>
                <td style="border-left: none;">: 00</td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold" style="font-size: 10px; line-height: 1.25;">
                    FORM PERINTAH DAN PEMERIKSAAN<br>BONGKAR MUAT
                </td>
                <td style="border-right: none;">Tanggal</td>
                <td style="border-left: none;">: .... . .... . ....</td>
            </tr>
            <tr>
                <td style="border-right: none;">Halaman</td>
                <td style="border-left: none;">: 1 / 1</td>
            </tr>
        </table>

        {{-- METADATA 2 KOLOM KOSONGAN --}}
        <table class="no-border" style="margin-top: 4px;">
            <tr>
                <td width="48%" valign="top">
                    <table class="no-border">
                        <tr>
                            <td width="110">No. SPKB / SPB</td>
                            <td width="8">:</td>
                            <td>....................................................</td>
                        </tr>
                        <tr>
                            <td>No. ECP</td>
                            <td>:</td>
                            <td>....................................................</td>
                        </tr>
                        <tr>
                            <td>Sloc</td>
                            <td>:</td>
                            <td>....................................................</td>
                        </tr>
                        <tr>
                            <td>Supplier / Vendor</td>
                            <td>:</td>
                            <td>....................................................</td>
                        </tr>
                        <tr>
                            <td>Gate</td>
                            <td>:</td>
                            <td>....................................................</td>
                        </tr>
                        <tr>
                            <td>No. Kontainer</td>
                            <td>:</td>
                            <td>....................................................</td>
                        </tr>
                        <tr>
                            <td>No. Segel BAS</td>
                            <td>:</td>
                            <td>....................................................</td>
                        </tr>
                        <tr>
                            <td>Jumlah TKBM</td>
                            <td>:</td>
                            <td>..................... Orang</td>
                        </tr>
                    </table>
                </td>
                <td width="52%" valign="top">
                    <table class="no-border">
                        <tr>
                            <td width="155">Jenis Pengiriman</td>
                            <td width="8">:</td>
                            <td>Import / Lokal</td>
                            <td class="text-right" style="font-size: 8.5px; font-style: italic;">
                                Bongkar / Muat
                            </td>
                        </tr>
                        <tr>
                            <td>No. Polisi / Mobil</td>
                            <td>:</td>
                            <td colspan="2">.......................................................</td>
                        </tr>
                        <tr>
                            <td>Nama Supir</td>
                            <td>:</td>
                            <td colspan="2">.......................................................</td>
                        </tr>
                        <tr>
                            <td>Jam Serah Terima ke QC</td>
                            <td>:</td>
                            <td colspan="2">.......................................................</td>
                        </tr>
                        <tr>
                            <td>Jam Release QC</td>
                            <td>:</td>
                            <td colspan="2">.......................................................</td>
                        </tr>
                        <tr>
                            <td>Jam Mulai Bongkar</td>
                            <td>:</td>
                            <td colspan="2">.......................................................</td>
                        </tr>
                        <tr>
                            <td>Jam Selesai Bongkar</td>
                            <td>:</td>
                            <td colspan="2">.......................................................</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- TABEL 1: RINCIAN ITEM MATERIAL (KOSONG) --}}
        <table class="bordered" style="margin-top: 4px;">
            <thead>
                <tr style="background: #f2f2f2;">
                    <th width="5%">No</th>
                    <th width="14%">MID</th>
                    <th width="28%">Nama Barang</th>
                    <th width="14%">No. Batch / Lot</th>
                    <th width="7%">Jenis</th>
                    <th width="7%">UoM</th>
                    <th width="11%">Jumlah</th>
                    <th width="14%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @for ($i = 1; $i <= $rows; $i++)
                    <tr class="blank-row">
                        <td class="text-center">{{ $i }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        {{-- TOTAL FULL PALLET & RECEH --}}
        <table cellspacing="0" cellpadding="2" style="width: 100%; border: none; margin-top: 2px; margin-bottom: 3px;">
            <tr>
                <td style="border: none; text-align: left; font-size: 9px;">
                    <strong>Total Full Pallet:</strong> _________ Pallet
                    &nbsp;&nbsp;&nbsp;
                    <strong>Total Receh:</strong> _________ Receh
                    &nbsp;&nbsp;&nbsp;
                    <strong>Total Keseluruhan Qty:</strong> ______________
                </td>
            </tr>
        </table>

        {{-- TABEL 2: SUMMARY / RINGKASAN REKAP BONGKAR (KOSONG) --}}
        <table class="bordered" style="margin-top: 2px;">
            <thead>
                <tr style="background: #f2f2f2;">
                    <th width="5%">No</th>
                    <th width="14%">MID</th>
                    <th width="28%">Ringkasan Nama Barang</th>
                    <th width="7%">UoM</th>
                    <th width="13%">Total Qty</th>
                    <th width="12%">Total Pallet</th>
                    <th width="21%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @for ($j = 1; $j <= $summaryRows; $j++)
                    <tr class="blank-row">
                        <td class="text-center">{{ $j }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            </tbody>
            <tfoot>
                <tr class="fw-bold" style="background: #f9f9f9;">
                    <td colspan="4" class="text-right">Total Keseluruhan:</td>
                    <td></td>
                    <td class="text-center">_______ Pallet</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        {{-- KELENGKAPAN DOKUMEN, KONDISI KENDARAAN, KELENGKAPAN FOTO --}}
        <table class="bordered" style="margin-top: 5px;">
            <tr>
                <td width="30%" valign="top">
                    <div class="fw-bold"
                        style="border-bottom: 1px solid #000; padding-bottom: 2px; margin-bottom: 3px;">
                        Kelengkapan Dokumen :
                    </div>
                    <table class="no-border" style="width: 100%;">
                        <tr>
                            <td width="55%">COA</td>
                            <td>: Ada / Tidak ada</td>
                        </tr>
                        <tr>
                            <td>Kartu Checkpoint</td>
                            <td>: Ada / Tidak ada</td>
                        </tr>
                    </table>
                    <div style="font-size: 8px; margin-top: 10px; font-style: italic;">* Diisi oleh Pengawas</div>
                </td>
                <td width="38%" valign="top">
                    <div class="fw-bold"
                        style="border-bottom: 1px solid #000; padding-bottom: 2px; margin-bottom: 3px;">
                        Kondisi Kendaraan :
                    </div>
                    <table class="no-border" style="width: 100%;">
                        <tr>
                            <td>Lantai Container</td>
                            <td>: Baik / Rusak</td>
                        </tr>
                        <tr>
                            <td>Dinding Container Luar &amp; Dalam</td>
                            <td>: Baik / Rusak</td>
                        </tr>
                        <tr>
                            <td>Sealed Container</td>
                            <td>: Baik / Rusak</td>
                        </tr>
                        <tr>
                            <td>Pintu Container</td>
                            <td>: Baik / Rusak</td>
                        </tr>
                        <tr>
                            <td>Kebersihan Kendaraan</td>
                            <td>: Bersih / Tidak Bersih</td>
                        </tr>
                        <tr>
                            <td>Berbau Tajam</td>
                            <td>: Ada / Tidak</td>
                        </tr>
                    </table>
                </td>
                <td width="32%" valign="top">
                    <div class="fw-bold"
                        style="border-bottom: 1px solid #000; padding-bottom: 2px; margin-bottom: 3px;">
                        Kelengkapan Foto* :
                    </div>
                    <table class="no-border" style="width: 100%;">
                        <tr>
                            <td>( &nbsp; ) Foto Plat Nomor</td>
                        </tr>
                        <tr>
                            <td>( &nbsp; ) Foto No Container</td>
                        </tr>
                        <tr>
                            <td>( &nbsp; ) Foto Sealed Container</td>
                        </tr>
                        <tr>
                            <td>( &nbsp; ) Foto Absorber/ Fumigan</td>
                        </tr>
                        <tr>
                            <td>( &nbsp; ) Foto Material Bermasalah</td>
                        </tr>
                        <tr>
                            <td>( &nbsp; ) Foto Container Berlubang</td>
                        </tr>
                        <tr>
                            <td>Jumlah Absorber: ___________</td>
                        </tr>
                        <tr>
                            <td>Jumlah Fumigan: ___________</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- BOX CATATAN PENYIMPANGAN --}}
        <table class="bordered" style="margin-top: 4px;">
            <tr>
                <td style="font-size: 8px; font-style: italic; background: #fafafa;" colspan="2">
                    Mohon dicatat bila ditemukan penyimpangan:
                </td>
            </tr>
            <tr>
                <td colspan="2" style="height: 20px;">&nbsp;</td>
            </tr>
        </table>

        {{-- TANDA TANGAN (4 KOLOM) + CATATAN --}}
        <table class="bordered" style="margin-top: 4px;">
            <tr class="text-center" style="background: #f2f2f2; font-weight: bold;">
                <td width="18%">Quality Control</td>
                <td width="18%">Pengawas</td>
                <td width="18%">Sopir</td>
                <td width="18%">Foreman/ SPV</td>
                <td width="28%">Catatan :</td>
            </tr>
            <tr>
                <td style="height: 40px;">&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td>&nbsp;</td>
                <td valign="top" style="font-size: 8px;">
                    <div style="font-style: italic;">Proses muat tidak perlu tanda tangan QC</div>
                    <div style="margin-top: 6px;">TKBM: _______ orang</div>
                </td>
            </tr>
            <tr style="font-size: 8px;">
                <td class="text-center">
                    ( .......................... )<br>
                    Tgl / Jam: ................
                </td>
                <td class="text-center">
                    ( .......................... )<br>
                    Tgl / Jam: ................
                </td>
                <td class="text-center">
                    ( .......................... )<br>
                    Tgl / Jam: ................
                </td>
                <td class="text-center">
                    ( .......................... )<br>
                    Tgl / Jam: ................
                </td>
                <td class="text-right" style="vertical-align: bottom; font-weight: bold; font-size: 8px;">
                    {{ $frm }}
                </td>
            </tr>
        </table>
    </body>

</html>
