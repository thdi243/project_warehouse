{{-- Panel Daftar Kempu Gantung / Pending di Halaman Scanner Stasiun --}}
@php
    $pendingItems = $pendingItems ?? [];
    $pendingCount = is_array($pendingItems) ? count($pendingItems) : 0;
    $canManualInput = $canManualInput ?? false;
@endphp

@if ($canManualInput)
<div class="row justify-content-center mt-3">
    <div class="col-xl-6 col-lg-8 col-md-10">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-light border-bottom py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-list-check-2 text-primary fs-16"></i>
                    <span class="fw-bold fs-13 text-body">Daftar Kempu Pending di Stasiun Ini</span>
                    <span class="badge bg-primary rounded-pill fs-11" id="stationPendingCountBadge">{{ $pendingCount }} kempu</span>
                </div>
                <button class="btn btn-xs btn-outline-secondary" type="button" data-bs-toggle="collapse"
                    data-bs-target="#collapseStationPendingList" aria-expanded="{{ $pendingCount > 0 ? 'true' : 'false' }}">
                    <i class="ri-eye-line me-1"></i> Tampilkan / Sembunyikan
                </button>
            </div>
            <div class="collapse {{ $pendingCount > 0 ? 'show' : '' }}" id="collapseStationPendingList">
                <div class="card-body p-3">
                    @if ($pendingCount > 0)
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-light"><i class="ri-search-line"></i></span>
                            <input type="text" id="stationPendingSearch" class="form-control"
                                placeholder="Cari ID Kempu, No. PO, atau status...">
                        </div>
                        <div class="table-responsive border rounded" style="max-height: 280px;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light sticky-top fs-11">
                                    <tr>
                                        <th class="ps-2" style="width: 38px;">No</th>
                                        <th>ID Kempu</th>
                                        <th>Status</th>
                                        <th class="text-center">Reused</th>
                                        <th>No. PO</th>
                                        <th>Update</th>
                                        <th class="text-end pe-2">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="stationPendingTbody" class="fs-12">
                                    @foreach ($pendingItems as $idx => $item)
                                        @php
                                            $reused = (int) ($item['reused_count'] ?? 0);
                                            $reusedClass = $reused >= 21 ? 'bg-danger' : ($reused >= 18 ? 'bg-warning text-dark' : 'bg-secondary-subtle text-body');
                                        @endphp
                                        <tr class="station-pending-row"
                                            data-search="{{ strtolower(($item['id_kempu'] ?? '') . ' ' . ($item['rfid'] ?? '') . ' ' . ($item['no_po'] ?? '') . ' ' . ($item['status_label'] ?? $item['current_status'] ?? '')) }}">
                                            <td class="ps-2 text-muted">{{ $idx + 1 }}</td>
                                            <td>
                                                <span class="fw-bold font-monospace text-primary">{{ $item['id_kempu'] }}</span>
                                                @if (!empty($item['rfid']))
                                                    <div class="text-muted fs-10 font-monospace">{{ $item['rfid'] }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-info-subtle text-info">{{ $item['status_label'] ?? ($item['current_status'] ?? '-') }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge {{ $reusedClass }}">{{ $reused }}/21x</span>
                                            </td>
                                            <td class="font-monospace">{{ $item['no_po'] ?? '-' }}</td>
                                            <td>
                                                <div class="fs-11">{{ $item['updated_at'] ?? '-' }}</div>
                                                <small class="text-muted fs-10">{{ $item['updated_ago'] ?? '' }}</small>
                                            </td>
                                            <td class="text-end pe-2 text-nowrap">
                                                @if ($canManualInput)
                                                    <button type="button" class="btn btn-xs btn-primary btn-use-pending-id"
                                                        data-id="{{ $item['id_kempu'] }}" title="Isi ke input manual & cari">
                                                        <i class="ri-qr-scan-line"></i> Pilih
                                                    </button>
                                                @endif
                                                <button type="button" class="btn btn-xs btn-outline-secondary btn-copy-pending-id"
                                                    data-id="{{ $item['id_kempu'] }}" title="Salin ID Kempu">
                                                    <i class="ri-file-copy-line"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-3 text-muted fs-12">
                            <i class="ri-checkbox-circle-line text-success fs-18 d-block mb-1"></i>
                            Tidak ada kempu pending / menggantung di stasiun ini.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        document.addEventListener('input', function(e) {
            if (e.target && e.target.id === 'stationPendingSearch') {
                const q = e.target.value.trim().toLowerCase();
                document.querySelectorAll('#stationPendingTbody .station-pending-row').forEach(function(row) {
                    const hay = row.getAttribute('data-search') || '';
                    row.style.display = (!q || hay.includes(q)) ? '' : 'none';
                });
            }
        });

        document.addEventListener('click', function(e) {
            const useBtn = e.target.closest('.btn-use-pending-id');
            if (useBtn) {
                const id = useBtn.getAttribute('data-id') || '';
                const input = document.getElementById('inputManualId');
                const lookupBtn = document.getElementById('btnLookupManual');
                if (input && id) {
                    input.value = id;
                    input.focus();
                    if (lookupBtn) lookupBtn.click();
                }
                return;
            }

            const copyBtn = e.target.closest('.btn-copy-pending-id');
            if (copyBtn) {
                const id = copyBtn.getAttribute('data-id') || '';
                if (!id) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(id);
                }
                const orig = copyBtn.innerHTML;
                copyBtn.innerHTML = '<i class="ri-check-line text-success"></i>';
                setTimeout(() => { copyBtn.innerHTML = orig; }, 1200);
            }
        });
    })();
</script>
@endif
