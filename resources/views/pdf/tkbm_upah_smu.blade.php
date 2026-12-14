<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Upah Bongkar SMU - {{ $batch->no_dok ?: ('Batch ' . $batch->id) }}</title>
    <style>
        @page {
            margin: 22px 24px;
        }

        body {
            font-family: 'Calibri', Arial, sans-serif;
            font-size: 11px;
            color: #000;
            margin: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 3px 5px;
            vertical-align: middle;
        }

        thead {
            display: table-header-group;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .fw-bold {
            font-weight: bold;
        }

        .header-table td {
            padding: 3px 6px;
        }

        .grup-row {
            margin-top: 10px;
            margin-bottom: 4px;
            font-weight: bold;
            font-size: 11.5px;
        }

        .data-table th {
            background-color: #ffffff;
            font-weight: bold;
            text-align: center;
            padding: 5px 4px;
        }

        .rp-cell {
            width: 100%;
            border: none;
            border-collapse: collapse;
        }

        .rp-cell td {
            border: none !important;
            padding: 0 !important;
        }

        .summary-row td {
            font-weight: bold;
            padding: 5px 6px;
        }

        .ttd-table {
            margin-top: 16px;
            page-break-inside: avoid;
        }

        .ttd-table td {
            border: none !important;
            text-align: center;
            padding: 2px 4px;
        }

        .ttd-space {
            height: 62px;
        }
    </style>
</head>

<body>
    @php
        $fmtPct = function ($val) {
            $s = number_format((float) $val, 2, ',', '.');
            $s = rtrim(rtrim($s, '0'), ',');
            return $s === '' ? '0' : $s;
        };
        $fmtInt = function ($val) {
            return number_format((float) round($val), 0, '.', ',');
        };
        $tanggalDokFormatted = $batch->tanggal_dokumen
            ? \Carbon\Carbon::parse($batch->tanggal_dokumen)->format('d-M-Y')
            : now()->format('d-M-Y');
        $feePctLabel = $fmtPct($batch->fee_percent);
        $ppnPctLabel = $fmtPct($batch->ppn_percent);
        $pphPctLabel = $fmtPct($batch->pph_percent);
    @endphp

    <!-- HEADER DOKUMEN -->
    <table class="header-table">
        <tr>
            <td rowspan="4" class="text-center" style="width: 28%;">
                @if (file_exists(public_path('assets/images/logo/logo.png')))
                    <img src="{{ public_path('assets/images/logo/logo.png') }}" style="max-height: 58px; max-width: 180px;">
                @else
                    <div class="fw-bold" style="font-size: 16px;">BAS</div>
                    <div style="font-size: 9px;">PT. Bumi Alam Segar</div>
                @endif
            </td>
            <td rowspan="3" class="text-center fw-bold" style="width: 42%; font-size: 16px;">
                PT. BUMI ALAM SEGAR
            </td>
            <td style="width: 10%;">No Dok</td>
            <td class="text-right" style="width: 20%;">{{ $batch->no_dok ?: '-' }}</td>
        </tr>
        <tr>
            <td>Rev</td>
            <td class="text-right">{{ $batch->rev ?? '0' }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td class="text-right">{{ $tanggalDokFormatted }}</td>
        </tr>
        <tr>
            <td class="text-center fw-bold" style="font-size: 12px;">
                UPAH BONGKAR SMU
            </td>
            <td>Periode</td>
            <td class="text-right">{{ $batch->periode_label ?: '-' }}</td>
        </tr>
    </table>

    <div class="grup-row">
        Grup : {{ $batch->grup }}
    </div>

    <!-- TABEL DETAIL & SUMMARY -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 10%;">No Truk</th>
                <th style="width: 11%;">No PO</th>
                <th style="width: 11%;">No Ref</th>
                <th style="width: 10%;">No Matdoc</th>
                <th style="width: 9%;">Net<br>Weight</th>
                <th style="width: 8%;">Rp / Kg</th>
                <th style="width: 14%;">Total</th>
                <th style="width: 13%;">Fee ({{ $feePctLabel }}%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($batch->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">
                        {{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d M Y') : '-' }}
                    </td>
                    <td class="text-center">{{ $item->no_truk ?: '' }}</td>
                    <td class="text-center">{{ $item->no_po ?: '' }}</td>
                    <td class="text-center">{{ $item->no_ref ?: '' }}</td>
                    <td class="text-center">{{ $item->no_matdoc ?: '' }}</td>
                    <td class="text-right">{{ $fmtInt($item->net_weight) }}</td>
                    <td>
                        <table class="rp-cell">
                            <tr>
                                <td class="text-left fw-bold">Rp</td>
                                <td class="text-right fw-bold">{{ $fmtInt($item->rp_per_kg) }}</td>
                            </tr>
                        </table>
                    </td>
                    <td>
                        <table class="rp-cell">
                            <tr>
                                <td class="text-left fw-bold">Rp</td>
                                <td class="text-right fw-bold">{{ $fmtInt($item->total) }}</td>
                            </tr>
                        </table>
                    </td>
                    <td>
                        <table class="rp-cell">
                            <tr>
                                <td class="text-left fw-bold">Rp</td>
                                <td class="text-right fw-bold">{{ $fmtInt($item->fee) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="10" style="border-left: none; border-right: none; height: 8px; padding: 0;"></td>
            </tr>
            <tr class="summary-row">
                <td colspan="6" class="text-left">Total</td>
                <td class="text-right" colspan="2">{{ $fmtInt($batch->total_net_weight) }}</td>
                <td>
                    <table class="rp-cell">
                        <tr>
                            <td class="text-left fw-bold">Rp</td>
                            <td class="text-right fw-bold">{{ $fmtInt($batch->total_upah) }}</td>
                        </tr>
                    </table>
                </td>
                <td>
                    <table class="rp-cell">
                        <tr>
                            <td class="text-left fw-bold">Rp</td>
                            <td class="text-right fw-bold">{{ $fmtInt($batch->total_fee) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="summary-row">
                <td colspan="8" class="text-left">PPN {{ $ppnPctLabel }}%</td>
                <td colspan="2">
                    <table class="rp-cell">
                        <tr>
                            <td class="text-left fw-bold">Rp</td>
                            <td class="text-right fw-bold">{{ $fmtInt($batch->ppn_amount) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="summary-row">
                <td colspan="8" class="text-left">PPH {{ $pphPctLabel }}%</td>
                <td colspan="2">
                    <table class="rp-cell">
                        <tr>
                            <td class="text-left fw-bold">Rp</td>
                            <td class="text-right fw-bold">({{ $fmtInt(abs($batch->pph_amount)) }})</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="summary-row">
                <td colspan="8" class="text-left">Grand Total</td>
                <td colspan="2">
                    <table class="rp-cell">
                        <tr>
                            <td class="text-left fw-bold">Rp</td>
                            <td class="text-right fw-bold">{{ $fmtInt($batch->grand_total) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- BLOK TANDA TANGAN -->
    <table class="ttd-table">
        <tr>
            <td style="width: 25%;" class="fw-bold">Dibuat Oleh,</td>
            <td style="width: 25%;" class="fw-bold">Diketahui Oleh,</td>
            <td style="width: 50%;" colspan="2" class="fw-bold">Disetujui Oleh,</td>
        </tr>
        <tr>
            <td class="ttd-space"></td>
            <td class="ttd-space"></td>
            <td class="ttd-space"></td>
            <td class="ttd-space"></td>
        </tr>
        <tr>
            <td class="fw-bold">Foreman</td>
            <td class="fw-bold">SPV</td>
            <td class="fw-bold">WRH Manager</td>
            <td class="fw-bold">Factory Manager</td>
        </tr>
    </table>
</body>

</html>
