@extends('layouts.app')

@section('title', 'Form & Olah Data Upah Bongkar SMU')

@section('styles')
    <style>
        .smu-hero-card {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: #fff;
            border-radius: 12px;
        }

        .tarif-pill {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 10px;
            padding: 10px 14px;
        }

        .status-chip {
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .status-chip.active {
            box-shadow: 0 0 0 2px #2563eb;
            font-weight: 700;
        }

        .table-preview th {
            white-space: nowrap;
            font-size: 12px;
        }

        .table-preview td {
            font-size: 12.5px;
            vertical-align: middle;
        }

        .row-excluded {
            opacity: 0.55;
            background-color: #f8fafc;
        }

        .summary-row td {
            font-weight: 700;
            background-color: #f1f5f9;
        }

        .grand-total-row td {
            font-weight: 800;
            font-size: 14px;
            background-color: #dbeafe;
            color: #1e3a8a;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <!-- Header & Master Tarif Aktif -->
            <div class="card smu-hero-card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                        <div>
                            <h4 class="text-white fw-bold mb-1">
                                <i class="ri-truck-line me-1"></i> Upah Bongkar SMU (Olah Data Excel)
                            </h4>
                            <p class="text-white-50 mb-0 fs-13">
                                Upload file <strong>ECP</strong> (Kolom C, F, BI) dan file <strong>SAP</strong> (Kolom D, G,
                                H, I) — dicocokkan otomatis melalui <strong>Form Bongkar WFG</strong> (No ECP &amp; No SPB +
                                Jumlah TKBM).
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal"
                                data-bs-target="#modalMasterTarif">
                                <i class="ri-settings-3-line me-1"></i> Master Tarif &amp; Riwayat
                            </button>
                            <a href="{{ route('tkbm.upah-smu.report') }}" class="btn btn-outline-light btn-sm fw-semibold">
                                <i class="ri-file-list-3-line me-1"></i> Report Upah SMU
                            </a>
                        </div>
                    </div>

                    <div class="row g-2" id="activeMasterBanner">
                        <div class="col-6 col-md-3">
                            <div class="tarif-pill">
                                <div class="fs-11 text-white-50">Master Rp / Kg</div>
                                <div class="fs-16 fw-bold" id="dispRpPerKg">
                                    Rp {{ number_format($activeMaster->rp_per_kg ?? 8, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="tarif-pill">
                                <div class="fs-11 text-white-50">Master Fee (%)</div>
                                <div class="fs-16 fw-bold" id="dispFeePercent">
                                    {{ rtrim(rtrim(number_format($activeMaster->fee_percent ?? 6.5, 2, ',', '.'), '0'), ',') }}%
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="tarif-pill">
                                <div class="fs-11 text-white-50">Master PPN (%)</div>
                                <div class="fs-16 fw-bold" id="dispPpnPercent">
                                    {{ rtrim(rtrim(number_format($activeMaster->ppn_percent ?? 11, 2, ',', '.'), '0'), ',') }}%
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="tarif-pill">
                                <div class="fs-11 text-white-50">Master PPH (%)</div>
                                <div class="fs-16 fw-bold" id="dispPphPercent">
                                    -{{ rtrim(rtrim(number_format($activeMaster->pph_percent ?? 2, 2, ',', '.'), '0'), ',') }}%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Upload 2 File Excel & Metadata Dokumen -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header border-bottom py-3">
                    <h5 class="card-title mb-0 fw-bold fs-15">
                        <i class="ri-upload-cloud-2-line text-primary me-1"></i> 1. Upload File ECP &amp; SAP + Informasi
                        Dokumen
                    </h5>
                </div>
                <div class="card-body">
                    <form id="formUploadCompare" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    File Excel ECP <span class="text-danger">*</span>
                                </label>
                                <input type="file" name="file_ecp" id="fileEcp" class="form-control"
                                    accept=".xlsx,.xls,.csv" required>
                                <div class="form-text">
                                    Otomatis hanya membaca 3 kolom: <strong>C</strong> (No ECP), <strong>F</strong> (No
                                    Truk/Nopol), dan <strong>BI</strong> (Berat Netto Kg).
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    File Excel SAP <span class="text-danger">*</span>
                                </label>
                                <input type="file" name="file_sap" id="fileSap" class="form-control"
                                    accept=".xlsx,.xls,.csv" required>
                                <div class="form-text">
                                    Otomatis hanya membaca 4 kolom: <strong>D</strong> (Tanggal), <strong>G</strong>
                                    (Purchase Order), <strong>H</strong> (Reference/SPB), dan <strong>I</strong> (Matdoc).
                                </div>
                            </div>
                        </div>

                        <hr class="my-3">

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">No Dokumen</label>
                                <input type="text" id="inputNoDok" class="form-control"
                                    placeholder="Contoh: 003/WFG/X/2026">
                            </div>
                            <div class="col-md-1">
                                <label class="form-label fw-semibold">Rev</label>
                                <input type="text" id="inputRev" class="form-control" value="0">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Tanggal Dok <span class="text-danger">*</span></label>
                                <input type="date" id="inputTanggalDok" class="form-control"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Grup <span class="text-danger">*</span></label>
                                <input type="text" id="inputGrup" class="form-control" value="Alvi Yana Jaya" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Label Periode (Cetak PDF)</label>
                                <input type="text" id="inputPeriodeLabel" class="form-control"
                                    placeholder="Contoh: 1-31 Oktober 2026">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Periode Mulai</label>
                                <input type="date" id="inputPeriodeStart" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Periode Selesai</label>
                                <input type="date" id="inputPeriodeEnd" class="form-control">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Catatan (Opsional)</label>
                                <input type="text" id="inputCatatan" class="form-control"
                                    placeholder="Keterangan tambahan batch ini...">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" id="btnCompare" class="btn btn-primary w-100 fw-semibold">
                                    <i class="ri-git-merge-line me-1"></i> Proses &amp; Compare Data
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Hasil Compare & Preview Summary -->
            <div class="card border-0 shadow-sm d-none" id="cardPreviewResult">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h5 class="card-title mb-0 fw-bold fs-15">
                                <i class="ri-table-line text-success me-1"></i> 2. Hasil Compare ECP &amp; SAP vs Form
                                Bongkar WFG
                            </h5>
                            <div class="fs-12 text-muted mt-1" id="previewFileInfo">-</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <span class="badge bg-secondary-subtle text-dark px-3 py-2 status-chip active"
                                data-filter="all">
                                Semua: <span id="statAll">0</span>
                            </span>
                            <span class="badge bg-success-subtle text-success px-3 py-2 status-chip"
                                data-filter="matched">
                                Match &amp; TKBM &gt; 0: <span id="statMatched">0</span>
                            </span>
                            <span class="badge bg-warning-subtle text-warning px-3 py-2 status-chip" data-filter="no_sap">
                                TKBM &gt; 0 (Belum Match SAP): <span id="statNoSap">0</span>
                            </span>
                            <span class="badge bg-info-subtle text-info px-3 py-2 status-chip" data-filter="no_tkbm">
                                Tanpa TKBM (0): <span id="statNoTkbm">0</span>
                            </span>
                            <span class="badge bg-danger-subtle text-danger px-3 py-2 status-chip" data-filter="no_wfg">
                                Tidak Ada di WFG: <span id="statNoWfg">0</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success" id="btnSelectTkbmOnly">
                                <i class="ri-checkbox-multiple-line me-1"></i> Pilih Hanya TKBM &gt; 0
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectMatchedOnly">
                                <i class="ri-check-double-line me-1"></i> Pilih Hanya Match Lengkap
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnUnselectAll">
                                <i class="ri-checkbox-blank-line me-1"></i> Kosongkan Centang
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary fs-12 py-2 px-3">
                                Terpilih: <span id="selectedCountBadge">0</span> baris
                            </span>
                            <button type="button" class="btn btn-success fw-semibold" id="btnSaveBatch">
                                <i class="ri-save-3-line me-1"></i> Simpan Transaksi Upah SMU
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                        <table class="table table-bordered table-hover table-sm table-preview mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="text-center" style="width: 38px;">
                                        <input type="checkbox" class="form-check-input" id="checkAllVisible">
                                    </th>
                                    <th class="text-center" style="width: 42px;">No</th>
                                    <th>Status &amp; TKBM WFG</th>
                                    <th>No ECP</th>
                                    <th>Tanggal</th>
                                    <th>No Truk</th>
                                    <th>No PO</th>
                                    <th>No Ref (SPB)</th>
                                    <th>No Matdoc</th>
                                    <th class="text-end">Net Weight (Kg)</th>
                                    <th class="text-end">Rp / Kg</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end" id="thFeeHeader">Fee
                                        ({{ rtrim(rtrim(number_format($activeMaster->fee_percent ?? 6.5, 2, ',', '.'), '0'), ',') }}%)
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPreview"></tbody>
                            <tfoot>
                                <tr class="summary-row">
                                    <td colspan="9" class="text-end">Total (Baris Terpilih)</td>
                                    <td class="text-end" id="sumNetWeight">0</td>
                                    <td></td>
                                    <td class="text-end" id="sumTotalUpah">Rp 0</td>
                                    <td class="text-end" id="sumTotalFee">Rp 0</td>
                                </tr>
                                <tr class="summary-row">
                                    <td colspan="11" class="text-end" id="labelPpnRow">PPN 11%</td>
                                    <td colspan="2" class="text-end" id="sumPpn">Rp 0</td>
                                </tr>
                                <tr class="summary-row">
                                    <td colspan="11" class="text-end" id="labelPphRow">PPH 2%</td>
                                    <td colspan="2" class="text-end text-danger" id="sumPph">Rp (0)</td>
                                </tr>
                                <tr class="grand-total-row">
                                    <td colspan="11" class="text-end">Grand Total</td>
                                    <td colspan="2" class="text-end" id="sumGrandTotal">Rp 0</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Kelola Master Tarif & Riwayat -->
    <div class="modal fade" id="modalMasterTarif" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white fw-bold">
                        <i class="ri-settings-3-line me-1"></i> Master Tarif Upah Bongkar SMU
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info fs-12 py-2 mb-3">
                        <i class="ri-information-line me-1"></i>
                        Perubahan master tarif hanya berlaku untuk <strong>transaksi baru</strong>. Transaksi yang sudah
                        disimpan sebelumnya tetap mempertahankan nilai tarif historisnya.
                    </div>
                    <form id="formMasterTarif" class="mb-4">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Rp / Kg <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="rp_per_kg" id="mRpPerKg"
                                    class="form-control" value="{{ $activeMaster->rp_per_kg ?? 8 }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Fee (%) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" max="100" name="fee_percent"
                                    id="mFeePercent" class="form-control" value="{{ $activeMaster->fee_percent ?? 6.5 }}"
                                    required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">PPN (%) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" max="100" name="ppn_percent"
                                    id="mPpnPercent" class="form-control" value="{{ $activeMaster->ppn_percent ?? 11 }}"
                                    required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">PPH (%) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" max="100" name="pph_percent"
                                    id="mPphPercent" class="form-control" value="{{ $activeMaster->pph_percent ?? 2 }}"
                                    required>
                            </div>
                            <div class="col-md-9">
                                <label class="form-label fw-semibold">Keterangan Perubahan</label>
                                <input type="text" name="keterangan" id="mKeterangan" class="form-control"
                                    placeholder="Misal: Penyesuaian tarif Q4 2026">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100 fw-semibold" id="btnSaveMaster">
                                    <i class="ri-save-line me-1"></i> Simpan Tarif
                                </button>
                            </div>
                        </div>
                    </form>

                    <h6 class="fw-bold mb-2">Riwayat Master Tarif</h6>
                    <div class="table-responsive" style="max-height: 240px; overflow-y: auto;">
                        <table class="table table-sm table-bordered mb-0 fs-12">
                            <thead class="table-light">
                                <tr>
                                    <th>Status</th>
                                    <th class="text-end">Rp / Kg</th>
                                    <th class="text-end">Fee</th>
                                    <th class="text-end">PPN</th>
                                    <th class="text-end">PPH</th>
                                    <th>Keterangan</th>
                                    <th>Diubah Oleh / Tanggal</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyMasterHistory">
                                @foreach ($masterHistory as $mh)
                                    <tr>
                                        <td>
                                            @if ($mh->is_active)
                                                <span class="badge bg-success">Aktif</span>
                                            @else
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td class="text-end">Rp {{ number_format($mh->rp_per_kg, 0, ',', '.') }}</td>
                                        <td class="text-end">
                                            {{ rtrim(rtrim(number_format($mh->fee_percent, 2, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td class="text-end">
                                            {{ rtrim(rtrim(number_format($mh->ppn_percent, 2, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td class="text-end">
                                            -{{ rtrim(rtrim(number_format($mh->pph_percent, 2, ',', '.'), '0'), ',') }}%
                                        </td>
                                        <td>{{ $mh->keterangan ?: '-' }}</td>
                                        <td>
                                            {{ $mh->user?->nama_lengkap ?? ($mh->user?->username ?? 'System') }}<br>
                                            <span
                                                class="text-muted fs-11">{{ $mh->created_at?->format('d/m/Y H:i') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let previewRows = [];
            let activeFilter = 'all';
            let lastEcpFilename = '';
            let lastSapFilename = '';
            let activeMaster = {
                rp_per_kg: {{ (float) ($activeMaster->rp_per_kg ?? 8) }},
                fee_percent: {{ (float) ($activeMaster->fee_percent ?? 6.5) }},
                ppn_percent: {{ (float) ($activeMaster->ppn_percent ?? 11) }},
                pph_percent: {{ (float) ($activeMaster->pph_percent ?? 2) }}
            };

            function esc(str) {
                return $('<div>').text(str ?? '').html();
            }

            function fmtNum(val) {
                return Math.round(Number(val || 0)).toLocaleString('en-US');
            }

            function fmtPercent(val) {
                return Number(val || 0).toString().replace('.', ',');
            }

            function fmtDateShort(dateStr) {
                if (!dateStr) return '-';
                const d = new Date(dateStr + 'T00:00:00');
                if (isNaN(d.getTime())) return dateStr;
                return d.toLocaleDateString('en-GB', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            }

            function renderStatusBadge(row) {
                if (row.match_status === 'matched') {
                    return `<span class="badge bg-success-subtle text-success">Match</span> <span class="badge bg-primary-subtle text-primary">TKBM: ${row.jumlah_tkbm}</span>`;
                }
                if (row.match_status === 'no_sap') {
                    return `<span class="badge bg-warning-subtle text-warning">Belum Match SAP</span> <span class="badge bg-primary-subtle text-primary">TKBM: ${row.jumlah_tkbm}</span>`;
                }
                if (row.match_status === 'no_tkbm') {
                    return `<span class="badge bg-info-subtle text-info">Tanpa TKBM (0)</span>`;
                }
                return `<span class="badge bg-danger-subtle text-danger">Tidak Ada di WFG</span>`;
            }

            function renderPreviewTable() {
                const tbody = $('#tbodyPreview');
                let html = '';
                let visibleNo = 0;

                previewRows.forEach((row, idx) => {
                    if (activeFilter !== 'all' && row.match_status !== activeFilter) {
                        return;
                    }
                    visibleNo++;
                    const rowClass = row.selected ? '' : 'row-excluded';
                    const total = row.net_weight * activeMaster.rp_per_kg;
                    const fee = total * (activeMaster.fee_percent / 100);

                    html += `
                        <tr class="${rowClass}" data-idx="${idx}">
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input row-check" data-idx="${idx}" ${row.selected ? 'checked' : ''}>
                            </td>
                            <td class="text-center text-muted">${visibleNo}</td>
                            <td>${renderStatusBadge(row)}</td>
                            <td class="font-monospace fw-semibold">${esc(row.no_ecp || '-')}</td>
                            <td>${fmtDateShort(row.tanggal)}</td>
                            <td class="fw-semibold">${esc(row.no_truk || '-')}</td>
                            <td class="font-monospace">${esc(row.no_po || '-')}</td>
                            <td class="font-monospace">${esc(row.no_ref || '-')}</td>
                            <td class="font-monospace">${esc(row.no_matdoc || '-')}</td>
                            <td class="text-end fw-semibold">${fmtNum(row.net_weight)}</td>
                            <td class="text-end">Rp ${fmtNum(activeMaster.rp_per_kg)}</td>
                            <td class="text-end">Rp ${fmtNum(total)}</td>
                            <td class="text-end">Rp ${fmtNum(fee)}</td>
                        </tr>
                    `;
                });

                if (visibleNo === 0) {
                    html =
                        '<tr><td colspan="13" class="text-center py-4 text-muted">Tidak ada data pada filter status ini.</td></tr>';
                }

                tbody.html(html);
                recalcSummary();
            }

            function recalcSummary() {
                let selectedCount = 0;
                let sumWeight = 0;
                let sumUpah = 0;
                let sumFee = 0;

                previewRows.forEach(row => {
                    if (!row.selected) return;
                    selectedCount++;
                    const w = Number(row.net_weight || 0);
                    const t = w * activeMaster.rp_per_kg;
                    const f = t * (activeMaster.fee_percent / 100);
                    sumWeight += w;
                    sumUpah += t;
                    sumFee += f;
                });

                const ppn = sumFee * (activeMaster.ppn_percent / 100);
                const pph = sumFee * -(activeMaster.pph_percent / 100);
                const grandTotal = sumUpah + sumFee + ppn + pph;

                $('#selectedCountBadge').text(selectedCount);
                $('#sumNetWeight').text(fmtNum(sumWeight));
                $('#sumTotalUpah').text('Rp ' + fmtNum(sumUpah));
                $('#sumTotalFee').text('Rp ' + fmtNum(sumFee));
                $('#thFeeHeader').text(`Fee (${fmtPercent(activeMaster.fee_percent)}%)`);
                $('#labelPpnRow').text(`PPN ${fmtPercent(activeMaster.ppn_percent)}%`);
                $('#labelPphRow').text(`PPH ${fmtPercent(activeMaster.pph_percent)}%`);
                $('#sumPpn').text('Rp ' + fmtNum(ppn));
                $('#sumPph').text(`Rp (${fmtNum(Math.abs(pph))})`);
                $('#sumGrandTotal').text('Rp ' + fmtNum(grandTotal));
            }

            // Upload & Compare
            $('#formUploadCompare').on('submit', function(e) {
                e.preventDefault();
                const fd = new FormData(this);
                const btn = $('#btnCompare');
                btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Memproses Excel...');

                $.ajax({
                    url: "{{ route('tkbm.upah-smu.preview') }}",
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (!res.status) {
                            Swal.fire('Gagal', res.message || 'Gagal memproses file.', 'error');
                            return;
                        }
                        activeMaster = res.master;
                        lastEcpFilename = res.ecp_filename || '';
                        lastSapFilename = res.sap_filename || '';
                        previewRows = (res.rows || []).map(r => ({
                            ...r,
                            selected: Boolean(r.default_selected)
                        }));

                        $('#statAll').text(res.stats.total_ecp || 0);
                        $('#statMatched').text(res.stats.matched || 0);
                        $('#statNoSap').text(res.stats.no_sap || 0);
                        $('#statNoTkbm').text(res.stats.no_tkbm || 0);
                        $('#statNoWfg').text(res.stats.no_wfg || 0);
                        $('#previewFileInfo').html(
                            `File ECP: <strong>${esc(lastEcpFilename)}</strong> | File SAP: <strong>${esc(lastSapFilename)}</strong>`
                        );

                        activeFilter = 'all';
                        $('.status-chip').removeClass('active');
                        $('.status-chip[data-filter="all"]').addClass('active');

                        $('#cardPreviewResult').removeClass('d-none');
                        renderPreviewTable();

                        Swal.fire({
                            icon: 'success',
                            title: 'Compare Selesai',
                            text: `${res.stats.total_ecp} baris ECP diproses. ${res.stats.matched + res.stats.no_sap} baris dengan TKBM > 0 otomatis dicentang.`,
                            timer: 2500,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message ||
                            'Terjadi kesalahan saat memproses file Excel.';
                        Swal.fire('Gagal', msg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(
                            '<i class="ri-git-merge-line me-1"></i> Proses &amp; Compare Data'
                            );
                    }
                });
            });

            // Filter chips
            $(document).on('click', '.status-chip', function() {
                activeFilter = $(this).data('filter');
                $('.status-chip').removeClass('active');
                $(this).addClass('active');
                $('#checkAllVisible').prop('checked', false);
                renderPreviewTable();
            });

            // Row checkbox toggle
            $(document).on('change', '.row-check', function() {
                const idx = Number($(this).data('idx'));
                if (previewRows[idx]) {
                    previewRows[idx].selected = $(this).is(':checked');
                    $(this).closest('tr').toggleClass('row-excluded', !previewRows[idx].selected);
                    recalcSummary();
                }
            });

            // Check all visible
            $('#checkAllVisible').on('change', function() {
                const checked = $(this).is(':checked');
                $('#tbodyPreview .row-check').each(function() {
                    const idx = Number($(this).data('idx'));
                    $(this).prop('checked', checked);
                    if (previewRows[idx]) {
                        previewRows[idx].selected = checked;
                        $(this).closest('tr').toggleClass('row-excluded', !checked);
                    }
                });
                recalcSummary();
            });

            $('#btnSelectTkbmOnly').on('click', function() {
                previewRows.forEach(r => {
                    r.selected = (Number(r.jumlah_tkbm || 0) > 0);
                });
                renderPreviewTable();
            });

            $('#btnSelectMatchedOnly').on('click', function() {
                previewRows.forEach(r => {
                    r.selected = (r.match_status === 'matched');
                });
                renderPreviewTable();
            });

            $('#btnUnselectAll').on('click', function() {
                previewRows.forEach(r => {
                    r.selected = false;
                });
                renderPreviewTable();
            });

            // Simpan Transaksi Batch
            $('#btnSaveBatch').on('click', function() {
                const selectedItems = previewRows.filter(r => r.selected);
                if (selectedItems.length === 0) {
                    Swal.fire('Perhatian', 'Pilih minimal 1 baris data sebelum menyimpan.', 'warning');
                    return;
                }
                const tanggalDok = $('#inputTanggalDok').val();
                const grup = $('#inputGrup').val().trim();
                if (!tanggalDok || !grup) {
                    Swal.fire('Perhatian', 'Tanggal Dokumen dan Grup wajib diisi.', 'warning');
                    return;
                }

                Swal.fire({
                    title: 'Simpan Transaksi Upah SMU?',
                    html: `Sebanyak <b>${selectedItems.length}</b> baris akan disimpan dengan snapshot Master Tarif aktif (Rp ${fmtNum(activeMaster.rp_per_kg)}/Kg, Fee ${fmtPercent(activeMaster.fee_percent)}%, PPN ${fmtPercent(activeMaster.ppn_percent)}%, PPH -${fmtPercent(activeMaster.pph_percent)}%).`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Simpan',
                    cancelButtonText: 'Batal'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const btn = $('#btnSaveBatch');
                    btn.prop('disabled', true).html(
                        '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...'
                        );

                    $.ajax({
                        url: "{{ route('tkbm.upah-smu.store') }}",
                        method: 'POST',
                        contentType: 'application/json',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        data: JSON.stringify({
                            no_dok: $('#inputNoDok').val().trim(),
                            rev: $('#inputRev').val().trim() || '0',
                            tanggal_dokumen: tanggalDok,
                            periode_start: $('#inputPeriodeStart').val() || null,
                            periode_end: $('#inputPeriodeEnd').val() || null,
                            periode_label: $('#inputPeriodeLabel').val().trim(),
                            grup: grup,
                            ecp_filename: lastEcpFilename,
                            sap_filename: lastSapFilename,
                            catatan: $('#inputCatatan').val().trim(),
                            items: selectedItems
                        }),
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Disimpan',
                                text: res.message,
                                showCancelButton: true,
                                confirmButtonText: 'Buka Export PDF',
                                cancelButtonText: 'Lihat Report'
                            }).then(r => {
                                if (r.isConfirmed && res.pdf_url) {
                                    window.open(res.pdf_url, '_blank');
                                }
                                window.location.href =
                                    "{{ route('tkbm.upah-smu.report') }}";
                            });
                        },
                        error: function(xhr) {
                            Swal.fire('Gagal', xhr.responseJSON?.message ||
                                'Gagal menyimpan transaksi.', 'error');
                        },
                        complete: function() {
                            btn.prop('disabled', false).html(
                                '<i class="ri-save-3-line me-1"></i> Simpan Transaksi Upah SMU'
                                );
                        }
                    });
                });
            });

            // Simpan Master Tarif
            $('#formMasterTarif').on('submit', function(e) {
                e.preventDefault();
                const btn = $('#btnSaveMaster');
                btn.prop('disabled', true).text('Menyimpan...');

                $.post("{{ route('tkbm.upah-smu.master.store') }}", $(this).serialize())
                    .done(function(res) {
                        if (res.status && res.data) {
                            activeMaster = {
                                rp_per_kg: Number(res.data.rp_per_kg),
                                fee_percent: Number(res.data.fee_percent),
                                ppn_percent: Number(res.data.ppn_percent),
                                pph_percent: Number(res.data.pph_percent)
                            };
                            $('#dispRpPerKg').text('Rp ' + fmtNum(activeMaster.rp_per_kg));
                            $('#dispFeePercent').text(fmtPercent(activeMaster.fee_percent) + '%');
                            $('#dispPpnPercent').text(fmtPercent(activeMaster.ppn_percent) + '%');
                            $('#dispPphPercent').text('-' + fmtPercent(activeMaster.pph_percent) + '%');
                            $('#mKeterangan').val('');

                            if (previewRows.length > 0) {
                                renderPreviewTable();
                            }

                            loadMasterHistory();
                            Swal.fire({
                                icon: 'success',
                                title: 'Master Tarif Diperbarui',
                                text: res.message,
                                timer: 1800,
                                showConfirmButton: false
                            });
                        }
                    })
                    .fail(function(xhr) {
                        Swal.fire('Gagal', xhr.responseJSON?.message || 'Gagal menyimpan master tarif.',
                            'error');
                    })
                    .always(function() {
                        btn.prop('disabled', false).html(
                            '<i class="ri-save-line me-1"></i> Simpan Tarif');
                    });
            });

            function loadMasterHistory() {
                $.get("{{ route('tkbm.upah-smu.master.history') }}").done(function(res) {
                    if (!res.status) return;
                    let html = '';
                    (res.data || []).forEach(mh => {
                        const statusBadge = mh.is_active ?
                            '<span class="badge bg-success">Aktif</span>' :
                            '<span class="badge bg-secondary">Nonaktif</span>';
                        const by = mh.user ? (mh.user.nama_lengkap || mh.user.username) : 'System';
                        const dt = mh.created_at ? new Date(mh.created_at).toLocaleString('id-ID') :
                            '-';
                        html += `
                            <tr>
                                <td>${statusBadge}</td>
                                <td class="text-end">Rp ${fmtNum(mh.rp_per_kg)}</td>
                                <td class="text-end">${fmtPercent(mh.fee_percent)}%</td>
                                <td class="text-end">${fmtPercent(mh.ppn_percent)}%</td>
                                <td class="text-end">-${fmtPercent(mh.pph_percent)}%</td>
                                <td>${esc(mh.keterangan || '-')}</td>
                                <td>${esc(by)}<br><span class="text-muted fs-11">${dt}</span></td>
                            </tr>
                        `;
                    });
                    $('#tbodyMasterHistory').html(html);
                });
            }
        });
    </script>
@endsection
