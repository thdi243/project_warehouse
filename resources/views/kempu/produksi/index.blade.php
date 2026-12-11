@extends('layouts.app')

@section('title', '| Kempu Produksi')

@section('content')
    <div class="page-content">
        <div class="container-fluid">

            <!-- Breadcrumb Header -->
            <div class="row mb-2">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">Operasional Kempu Produksi</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="#">Kempu</a></li>
                                <li class="breadcrumb-item active">Produksi</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Header Section -->
            <div class="text-center mb-4">
                <div
                    class="d-inline-flex align-items-center gap-2 px-3 py-1 mb-2 rounded-pill bg-soft-primary text-primary fw-semibold fs-12">
                    <i class="ri-settings-4-line"></i> Departemen Produksi
                </div>
                <h3 class="fw-bold mb-1 text-body">Siklus Pemindaian Kempu Produksi</h3>
                <div class="d-flex align-items-center justify-content-center gap-2 mt-2">
                    <span class="badge bg-soft-primary text-primary px-3 py-2 fs-12 border border-primary-subtle">
                        <i class="ri-building-line me-1"></i> Total Kempu di Area Produksi:
                        <strong>{{ $totalProduksi }}</strong>
                    </span>
                    <a href="{{ route('kempu.produksi.report.index') }}"
                        class="btn btn-sm btn-outline-info rounded-pill px-3">
                        <i class="ri-file-chart-line me-1"></i> Laporan / Report Produksi
                    </a>
                </div>
            </div>

            <!-- Cards Grid (Cards) -->
            <div class="row g-4 justify-content-center mb-4">
                @php
                    $canManualInput = \App\Models\Kempu\MasterKempuModel::canManualInput();
                    $colorMap = [
                        'teal' => 'success',
                        'purple' => 'primary',
                        'primary' => 'primary',
                        'success' => 'success',
                        'warning' => 'warning',
                        'info' => 'info',
                        'secondary' => 'secondary',
                        'danger' => 'danger',
                    ];
                @endphp

                @foreach ($cards as $key => $card)
                    @php
                        $themeColor = $colorMap[$card['badge_color'] ?? 'primary'] ?? 'primary';
                    @endphp
                    <div class="col-xl-3 col-lg-3 col-md-4 col-sm-10">
                        <a href="{{ route('kempu.produksi.scan', $key) }}"
                            class="card card-animate text-decoration-none shadow-sm h-100">
                            <div
                                class="card-body p-4 text-center d-flex flex-column align-items-center justify-content-center">
                                <!-- Circular Icon -->
                                <div class="avatar-md mx-auto mb-3">
                                    <span
                                        class="avatar-title bg-soft-{{ $themeColor }} text-{{ $themeColor }} rounded-circle fs-24">
                                        <i class="{{ $card['icon'] }}"></i>
                                    </span>
                                </div>

                                <!-- Title -->
                                <h5 class="fs-16 fw-bold text-body mb-3">{{ $card['title'] }}</h5>

                                <!-- Counter Badge (Hanya != Operator yang bisa lihat list ID Kempu Pending) -->
                                @if ($canManualInput && is_numeric($card['count']))
                                    <button type="button"
                                        class="btn btn-sm badge bg-soft-{{ $themeColor }} text-{{ $themeColor }} rounded-pill px-3 py-2 fs-12 mb-2 border-0"
                                        onclick="event.preventDefault(); event.stopPropagation(); window.openPendingStationModal(@js($card['title']), @js(route('kempu.produksi.scan', $key)), @js($card['pending_items'] ?? []));"
                                        title="Klik untuk melihat daftar ID Kempu yang pending">
                                        <i class="ri-time-line me-1"></i>
                                        <span>{{ $card['count'] . ' kempu' }}</span>
                                        <i class="ri-list-unordered ms-1"></i>
                                    </button>
                                @else
                                    <div
                                        class="badge bg-soft-{{ $themeColor }} text-{{ $themeColor }} rounded-pill px-3 py-2 fs-12 mb-2">
                                        <i class="ri-time-line me-1"></i>
                                        <span>{{ is_numeric($card['count']) ? $card['count'] . ' kempu' : $card['count'] }}</span>
                                    </div>
                                @endif

                                <!-- Click Hint -->
                                <div class="text-muted fs-11 d-flex align-items-center justify-content-center gap-1">
                                    <span>Klik untuk Buka Scanner</span>
                                    <i class="ri-arrow-right-line"></i>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

        </div>
    </div>

    @if ($canManualInput)
        @include('kempu.partials.pending_station_modal')
    @endif
@endsection
