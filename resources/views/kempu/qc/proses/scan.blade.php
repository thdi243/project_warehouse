@extends('layouts.app')

@section('title', '| Scanner ' . $card['title'])

@section('styles')
    <style>
        #kempuReader {
            width: 100%;
            min-height: 360px;
            background-color: #0b0f19;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        #kempuReader video {
            width: 100% !important;
            height: auto !important;
            border-radius: 12px;
            object-fit: cover;
        }

        .scan-target-frame {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: min(88%, 380px);
            height: min(72%, 280px);
            border: 2.5px dashed rgba(255, 255, 255, 0.85);
            border-radius: 16px;
            pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.45);
            transition: all 0.25s ease;
            z-index: 5;
        }

        .scan-target-frame::after {
            content: '';
            position: absolute;
            top: 0;
            left: 6%;
            right: 6%;
            height: 2.5px;
            background: linear-gradient(90deg, transparent, #22c55e, #10b981, transparent);
            box-shadow: 0 0 10px #22c55e;
            border-radius: 2px;
            animation: laserScan 2.4s ease-in-out infinite alternate;
        }

        @keyframes laserScan {
            0% {
                top: 8%;
                opacity: 0.3;
            }

            50% {
                opacity: 1;
            }

            100% {
                top: 92%;
                opacity: 0.3;
            }
        }

        .scan-target-frame.scanned {
            border-color: #22c55e !important;
            border-style: solid !important;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.45), 0 0 16px rgba(34, 197, 94, 0.6) !important;
        }

        .scan-target-frame.scanned::after {
            display: none !important;
        }

        @media (max-width: 991.98px) {
            #kempuReader {
                min-height: 380px;
            }
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">

            <!-- Breadcrumb Header -->
            <div class="row mb-2">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">Scanner {{ $card['title'] }}</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="#">Kempu</a></li>
                                @if ($card['key'] === 'qc-pm')
                                    <li class="breadcrumb-item"><a href="{{ route('kempu.qc.pm.index') }}">QC PM</a></li>
                                @else
                                    <li class="breadcrumb-item"><a href="{{ route('kempu.qc.proses.index') }}">QC Proses</a>
                                    </li>
                                @endif
                                <li class="breadcrumb-item active">{{ $card['title'] }}</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Action Bar -->
            <div class="card shadow-sm mb-4">
                <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <span
                                class="avatar-title rounded-circle fs-20 bg-soft-{{ $card['badge_color'] }} text-{{ $card['badge_color'] }}">
                                <i class="{{ $card['icon'] }}"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-1 fw-bold text-body">{{ $card['title'] }} - {{ $card['subtitle'] }}</h5>
                            <p class="mb-0 text-muted fs-12">{{ $card['description'] }}</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ $card['key'] === 'qc-pm' ? route('kempu.qc.pm.index') : route('kempu.qc.proses.index') }}"
                            class="btn btn-sm btn-outline-secondary">
                            <i class="ri-arrow-left-line me-1"></i>
                            Kembali{{ $card['key'] === 'qc-pm' ? ' ke QC PM' : ' ke QC Proses' }}
                        </a>
                    </div>
                </div>
            </div>

            <!-- Centered Scanner Card -->
            <div class="row justify-content-center">
                <div class="col-xl-7 col-lg-9 col-md-11">
                    <div class="card shadow-sm mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <span class="fw-bold text-body fs-14">
                                        <i class="ri-camera-lens-line text-primary me-1"></i> Pemindai Kamera
                                        {{ $card['title'] }}
                                    </span>
                                    <div class="text-muted fs-12">Arahkan kamera tepat ke kode barcode/QR Kempu</div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnSwitchCamera"
                                        title="Ganti Kamera Depan/Belakang">
                                        <i class="ri-camera-switch-line me-1"></i> Ganti Kamera
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnRestartCamera"
                                        title="Reset Scanner">
                                        <i class="ri-refresh-line me-1"></i> Reset
                                    </button>
                                </div>
                            </div>

                            <!-- Viewport Scanner -->
                            <div id="kempuReader">
                                <div id="cameraPlaceholder" class="text-center p-4 text-white-50">
                                    <div class="spinner-border spinner-border-sm text-light mb-2" role="status"></div>
                                    <div class="fs-13">Mengaktifkan kamera pemindai...</div>
                                </div>
                                <div id="scanTargetFrame" class="scan-target-frame d-none"></div>
                            </div>

                            <!-- Manual Input Box -->
                            <div class="mt-4 pt-2 border-top">
                                @php
                                    $canManualInput =
                                        $canManualInput ?? \App\Models\Kempu\MasterKempuModel::canManualInput();
                                @endphp
                                @if ($canManualInput)
                                    <label
                                        class="form-label fs-13 fw-semibold text-body mb-2 d-flex align-items-center justify-content-between">
                                        <span><i class="ri-keyboard-line text-muted me-1"></i> Masukkan ID Kempu
                                            Manual:</span>
                                        <span class="badge bg-info-subtle text-info fs-11"><i
                                                class="ri-shield-user-line me-1"></i> Otoritas Khusus Aktif</span>
                                    </label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text bg-light text-muted"><i
                                                class="ri-barcode-line"></i></span>
                                        <input type="text" id="inputManualId" class="form-control font-monospace"
                                            placeholder="Contoh: KMP-001 lalu tekan Enter..." autocomplete="off">
                                        <button class="btn btn-primary px-4 fw-semibold" type="button"
                                            id="btnLookupManual">
                                            <i class="ri-search-line me-1"></i> Cari Kempu
                                        </button>
                                    </div>
                                @else
                                    <div class="alert alert-warning d-flex align-items-center gap-2 mb-0 py-2 px-3">
                                        <i class="ri-lock-line fs-20 text-warning flex-shrink-0"></i>
                                        <div class="fs-12 text-muted">
                                            <strong class="text-body">Pengetikan Manual Terkunci:</strong> Operator wajib
                                            memindai kempu via kamera / barcode scanner. Pengetikan ID manual hanya
                                            diperuntukkan bagi Foreman / Leader / Supervisor.
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if (!in_array($card['key'] ?? '', ['qc-force', 'qc-pm-force', 'qc-proses-force']))
                @include('kempu.partials.pending_station_panel', ['pendingItems' => $pendingItems ?? [], 'canManualInput' => $canManualInput])
            @endif

        </div>
    </div>

    <!-- MODAL DECISION QC (OK ATAU TIDAK OK) -->
    <div class="modal fade" id="modalQcDecision" tabindex="-1" aria-labelledby="modalQcDecisionLabel" aria-hidden="true"
        data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered {{ in_array($card['key'], ['qc-after-filling', 'qc-proses-force']) ? 'modal-lg' : '' }}">
            <div class="modal-content border-0 shadow-lg">
                <!-- Modal Header -->
                <div class="modal-header bg-light border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar-xs flex-shrink-0">
                            <span
                                class="avatar-title rounded-circle bg-soft-{{ $card['badge_color'] }} text-{{ $card['badge_color'] }} fs-16">
                                <i class="{{ $card['icon'] }}"></i>
                            </span>
                        </div>
                        <h5 class="modal-title fw-bold text-body fs-16" id="modalQcDecisionLabel">
                            Pemeriksaan {{ $card['title'] }}
                        </h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body p-4">
                    <!-- Barcode Title Banner -->
                    <div
                        class="d-flex align-items-center justify-content-between p-3 rounded-3 mb-3 bg-light border border-dashed">
                        <div>
                            <div class="text-muted fs-11 text-uppercase fw-semibold">ID / Barcode Kempu</div>
                            <div class="fs-22 fw-bold font-monospace text-primary" id="modalKempuId">-</div>
                        </div>
                        <div class="text-end">
                            <span
                                class="badge bg-soft-info text-info border border-info-subtle px-2 py-1 fs-12 mb-1 d-inline-block"
                                id="modalKempuLoc">
                                -
                            </span>
                        </div>
                    </div>

                    <!-- Detail Info -->
                    <div class="bg-light p-3 rounded-3 mb-3 border">
                        <div class="row g-2 fs-13">
                            <div class="col-4 text-center">
                                <span class="text-muted d-block fs-11">RFID:</span>
                                <span class="fw-semibold font-monospace text-body" id="modalKempuRfid">-</span>
                            </div>
                            <div class="col-4 text-center">
                                <span class="text-muted d-block fs-11">Status Saat Ini:</span>
                                <span class="badge bg-light text-body border" id="modalKempuStatus">-</span>
                            </div>
                            <div class="col-4 text-center">
                                <span class="text-muted d-block fs-11">Siklus Reused:</span>
                                <span class="fw-bold text-body" id="modalKempuReused">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Section Foto Filling Kempu (Before & After) -->
                    <div id="sectionQcFillingPhotos" class="card border border-info-subtle mb-3 bg-light shadow-none d-none" style="border-radius: 10px;">
                        <div class="card-header bg-info bg-opacity-10 py-2 px-3 d-flex align-items-center justify-content-between border-bottom border-info-subtle">
                            <span class="fs-12 fw-bold text-dark">
                                <i class="ri-camera-3-line text-info me-1"></i> Dokumentasi Foto Pengisian (Filling)
                            </span>
                            <span class="badge bg-info text-white fs-11" id="badgeTotalQcPhotos">0 Foto</span>
                        </div>
                        <div class="card-body p-2" id="bodyQcFillingPhotos">
                            <!-- Populated dynamically by JS -->
                        </div>
                    </div>

                    <!-- Alert Peringatan Batas Reused Kempu (Pre Cuci) -->
                    <div id="alertMaxReusedNotice" class="alert alert-danger d-none mb-3 py-2 px-3 fs-13 border-danger">
                        <i class="ri-error-warning-fill me-1 align-middle fs-16"></i>
                        <strong>Batas Maksimal Penggunaan Tercapai (21x).</strong> Kempu ini telah mencapai batas pemakaian
                        maksimal dan tidak dapat digunakan lagi. Silakan konfirmasi untuk melakukan <strong>Scrap
                            Kempu</strong>.
                    </div>

                    @if ($card['key'] === 'qc-pre-cuci' || $card['key'] === 'qc-proses')
                        <div id="alertPreCuciIncomingInfo"
                            class="alert alert-info py-2 px-3 mb-3 fs-12 d-flex align-items-center gap-2">
                            <i class="ri-information-line fs-16 flex-shrink-0 text-primary"></i>
                            <div><strong>Cek Incoming & Pre Cuci:</strong> Pemeriksaan fisik incoming kempu sekaligus
                                verifikasi kelayakan pre-cuci. Keputusan <strong>OK (Lolos)</strong> secara normal akan
                                menambah
                                <strong>+1 siklus pemakaian (Reused)</strong> kempu.
                            </div>
                        </div>

                        <!-- Panel Otoritas Koreksi Reused Manual -->
                        <div class="card border border-warning-subtle bg-soft-warning p-3 mb-3" id="wrapperManualReused">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fw-bold text-dark fs-13">
                                        <i class="ri-edit-2-line text-warning me-1"></i> Koreksi Manual Reused (Otoritas
                                        QC)
                                    </span>
                                    <div class="text-muted fs-11" id="labelReusedHelp">
                                        Default: auto <span class="badge bg-primary" id="badgeAutoNextReused">+1</span>.
                                        Centang untuk atur manual.
                                    </div>
                                </div>
                                <div class="form-check form-switch fs-16 mb-0">
                                    <input class="form-check-input" type="checkbox" id="checkManualReused">
                                </div>
                            </div>
                            <div class="mt-2 d-none" id="boxManualReusedInput">
                                <label for="inputManualReused" class="form-label fs-12 fw-semibold text-dark mb-1">
                                    Set Nilai Siklus Reused Baru (0 - 21x):
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control font-monospace fw-bold"
                                        id="inputManualReused" min="0" max="21" placeholder="0 - 21">
                                    <span class="input-group-text fs-12 bg-white fw-semibold">/ 21 kali</span>
                                </div>
                                <small class="text-muted fs-11 mt-1 d-block">
                                    <i class="ri-information-line text-warning"></i> Nilai ini akan menggantikan
                                    auto-increment +1 saat konfirmasi Release (OK).
                                </small>
                            </div>
                        </div>
                    @elseif ($card['key'] === 'qc-after-filling')
                        <div class="alert alert-info py-2 px-3 mb-3 fs-12 d-flex align-items-center gap-2">
                            <i class="ri-flask-line fs-16 flex-shrink-0 text-success"></i>
                            <div><strong>After Filling:</strong> Pemeriksaan kempu setelah pengisian muatan (Filling).
                                Tentukan keputusan: <strong>OK (Lolos)</strong>, <strong>Hold (Tahan)</strong>,
                                <strong>Repro (Produk Reject ke Produksi)</strong>, atau
                                <strong>Tidak OK (Kempu Rusak ke Repair)</strong>.
                            @elseif ($card['key'] === 'qc-retur')
                                <div id="boxReturControls">
                                    <div
                                        class="alert alert-warning py-2 px-3 mb-3 fs-12 d-flex align-items-start gap-2 border-warning-subtle bg-soft-warning text-warning-emphasis">
                                        <i class="ri-reply-all-line fs-18 flex-shrink-0 mt-1"></i>
                                        <div>
                                            <strong>Pemeriksaan Retur PAS (Cek Retur):</strong><br>
                                            Kempu retur dari PAS yang diterima di WFG. Tentukan keputusan: <b>Repro</b>
                                            (Produk Reject dialirkan ke Produksi untuk dikosongkan) atau <b>Reject</b>
                                            (Kempu rusak dikirim ke Workshop Engineering).
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="modalReturTarget" class="form-label fs-12 fw-bold text-dark mb-1">
                                            <i class="ri-git-branch-line me-1"></i> Pilihan Keputusan QC Retur:
                                        </label>
                                        <select class="form-select form-select-lg border-warning fw-semibold fs-14"
                                            id="modalReturTarget">
                                            <option value="REPRO">&#x1F504; Repro (Produk Reject / Kirim ke Produksi)
                                            </option>
                                            <option value="REJECT">&#x1F534; Reject (Kempu Rusak / Kirim ke Workshop
                                                Engineering)</option>
                                        </select>
                                    </div>
                                </div>
                            @elseif (in_array($card['key'], ['qc-force', 'qc-pm-force', 'qc-proses-force']))
                                <div id="boxForceControls">
                                    <div
                                        class="alert alert-danger py-2 px-3 mb-3 fs-12 d-flex align-items-start gap-2 border-danger-subtle bg-danger-subtle text-danger">
                                        <i class="ri-alert-line fs-18 flex-shrink-0 mt-1"></i>
                                        <div>
                                            <strong>Mode Force Scan (Otoritas Khusus):</strong><br>
                                            Fitur ini mengizinkan Anda menentukan status keputusan QC kempu kapanpun &amp;
                                            dimanapun
                                            secara manual tanpa terhalang urutan alur normal.
                                        </div>
                                    </div>

                                    <!-- Dropdown Pilihan Keputusan Force Scan -->
                                    <div class="mb-3">
                                        <label for="modalForceTarget" class="form-label fs-12 fw-bold text-danger mb-1">
                                            <i class="ri-git-branch-line me-1"></i> Pilih Keputusan / Status Target:
                                        </label>
                                        <select class="form-select form-select-lg border-danger fw-semibold fs-14"
                                            id="modalForceTarget">
                                            @if ($card['key'] === 'qc-pm-force')
                                                <option value="RELEASE">&#x1F7E2; Release (Lolos QC PM ke WPM)</option>
                                                <option value="HOLD">&#x1F7E1; Hold (Ditahan di QC PM)</option>
                                                <option value="REPRO" id="optForcePmRepro" class="d-none">&#x1F504;
                                                    Repro (Produk
                                                    Reject ke Produksi)</option>
                                                <option value="REJECT_WORKSHOP">&#x1F534; Reject (Kirim Workshop
                                                    Engineering)</option>
                                                <option value="SCRAP">&#x26AB; Scrap (Rusak Permanen / Afkir)</option>
                                            @elseif ($card['key'] === 'qc-proses-force')
                                                <option value="RELEASE" id="optForceProsesRelease">&#x1F7E2; Release
                                                    (Lolos)</option>
                                                <option value="HOLD">&#x1F7E1; Hold (Ditahan)</option>
                                                <option value="REPRO" id="optForceProsesRepro">&#x1F504; Repro (Produk
                                                    Reject ke
                                                    Produksi)</option>
                                                <option value="REJECT_WORKSHOP">&#x1F534; Reject (Kirim Workshop
                                                    Engineering)</option>
                                                <option value="SCRAP">&#x26AB; Scrap (Rusak Permanen / Afkir)</option>
                                            @else
                                                <option value="RELEASE">&#x1F7E2; Release (Lolos)</option>
                                                <option value="HOLD">&#x1F7E1; Hold (Ditahan)</option>
                                                <option value="REPRO" id="optForceProsesRepro">&#x1F504; Repro (Produk
                                                    Reject ke
                                                    Produksi)</option>
                                                <option value="REJECT_WORKSHOP">&#x1F534; Reject (Kirim Workshop
                                                    Engineering)</option>
                                                <option value="SCRAP">&#x26AB; Scrap (Rusak Permanen / Afkir)</option>
                                            @endif
                                        </select>
                                    </div>

                                    <!-- Panel Otoritas Koreksi Reused Manual di Force Scan (Muncul jika pilih RELEASE_PRE_CUCI di QC Proses) -->
                                    @if ($card['key'] !== 'qc-pm-force')
                                        <div class="card border border-warning-subtle bg-soft-warning p-3 mb-3 d-none"
                                            id="wrapperManualReusedForce">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div>
                                                    <span class="fw-bold text-dark fs-13">
                                                        <i class="ri-edit-2-line text-warning me-1"></i> Koreksi Manual
                                                        Reused (Force
                                                        Pre-Cuci)
                                                    </span>
                                                    <div class="text-muted fs-11" id="labelReusedHelpForce">
                                                        Default: auto <span class="badge bg-primary"
                                                            id="badgeAutoNextReusedForce">+1</span>. Centang untuk atur
                                                        manual.
                                                    </div>
                                                </div>
                                                <div class="form-check form-switch fs-16 mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        id="checkManualReusedForce">
                                                </div>
                                            </div>
                                            <div class="mt-2 d-none" id="boxManualReusedInputForce">
                                                <label for="inputManualReusedForce"
                                                    class="form-label fs-12 fw-semibold text-dark mb-1">
                                                    Set Nilai Siklus Reused Baru (0 - 21x):
                                                </label>
                                                <div class="input-group">
                                                    <input type="number" class="form-control font-monospace fw-bold"
                                                        id="inputManualReusedForce" min="0" max="21"
                                                        placeholder="0 - 21">
                                                    <span class="input-group-text fs-12 bg-white fw-semibold">/ 21
                                                        kali</span>
                                                </div>
                                                <small class="text-muted fs-11 mt-1 d-block">
                                                    <i class="ri-information-line text-warning"></i> Nilai ini akan
                                                    menggantikan
                                                    auto-increment +1 saat eksekusi Force Release Pre-Cuci.
                                                </small>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                    @endif

                    <!-- Notes Input (Opsional) -->
                    <div class="mb-3">
                        <label for="modalInputNotes" class="form-label fs-12 fw-semibold text-body mb-1">
                            Catatan Pemeriksaan (Opsional):
                        </label>
                        <input type="text" class="form-control" id="modalInputNotes"
                            placeholder="Tuliskan keterangan jika ada catatan khusus atau reject/hold..."
                            autocomplete="off">
                    </div>

                    <!-- Action Decision Buttons -->
                    @if (in_array($card['key'], ['qc-force', 'qc-pm-force', 'qc-proses-force']))
                        <div class="pt-2 border-top" id="boxForceButtons">
                            <button type="button" class="btn btn-danger btn-lg w-100 py-3 fw-bold fs-15 shadow-sm"
                                id="btnDecisionForce">
                                <i class="ri-shield-flash-line me-1"></i> Eksekusi Force Decision
                            </button>
                        </div>
                    @elseif ($card['key'] === 'qc-retur')
                        <div class="row g-2 pt-2 border-top" id="boxReturButtons">
                            <div class="col-6">
                                <button type="button"
                                    class="btn btn-warning btn-lg w-100 py-3 fw-bold fs-14 shadow-sm text-dark"
                                    id="btnDecisionReturRepro" title="Produk Reject - Kirim ke Produksi untuk Repro">
                                    <i class="ri-recycle-line me-1"></i> Repro (Produksi)
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="button" class="btn btn-danger btn-lg w-100 py-3 fw-bold fs-14 shadow-sm"
                                    id="btnDecisionReturReject" title="Kempu Rusak - Kirim ke Workshop Engineering">
                                    <i class="ri-close-circle-line me-1"></i> Reject (Workshop)
                                </button>
                            </div>
                        </div>
                    @elseif ($card['key'] === 'qc-after-filling')
                        <div class="row g-2 pt-2 border-top" id="boxNormalButtons">
                            <div class="col-3">
                                <button type="button"
                                    class="btn btn-success btn-lg w-100 py-3 fw-bold fs-13 shadow-sm px-1"
                                    id="btnDecisionOk" title="Produk & Kempu Lolos">
                                    <i class="ri-checkbox-circle-line me-1"></i> Release (OK)
                                </button>
                            </div>
                            <div class="col-3">
                                <button type="button"
                                    class="btn btn-warning btn-lg w-100 py-3 fw-bold fs-13 shadow-sm text-dark px-1"
                                    id="btnDecisionHold" title="Evaluasi Lanjutan">
                                    <i class="ri-pause-circle-line me-1"></i> Hold
                                </button>
                            </div>
                            <div class="col-3">
                                <button type="button"
                                    class="btn btn-info btn-lg w-100 py-3 fw-bold fs-13 shadow-sm text-white px-1"
                                    id="btnDecisionRepro" title="Produk Tidak OK - Kirim ke Produksi untuk Pengosongan">
                                    <i class="ri-recycle-line me-1"></i> Repro
                                </button>
                            </div>
                            <div class="col-3">
                                <button type="button"
                                    class="btn btn-danger btn-lg w-100 py-3 fw-bold fs-13 shadow-sm px-1"
                                    id="btnDecisionNotOk" title="Kempu Rusak / Bocor - Kirim ke Workshop Repair">
                                    <i class="ri-tools-line me-1"></i> Repair
                                </button>
                            </div>
                        </div>
                    @else
                        <div id="boxNormalButtons" class="row g-2 pt-2 border-top">
                            <div class="col-6">
                                <button type="button" class="btn btn-success btn-lg w-100 py-3 fw-bold fs-15 shadow-sm"
                                    id="btnDecisionOk">
                                    <i class="ri-checkbox-circle-line me-1"></i> Release (OK)
                                </button>
                            </div>
                            <div class="col-6">
                                <button type="button" class="btn btn-danger btn-lg w-100 py-3 fw-bold fs-15 shadow-sm"
                                    id="btnDecisionNotOk">
                                    <i class="ri-close-circle-line me-1"></i> Tidak OK
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Tombol Khusus Max Reused: Hanya Konfirmasi Scrap (Tersedia untuk Alur Normal & Force QC Proses jika 21x) -->
                    <div id="boxMaxReusedScrapButton" class="pt-2 border-top d-none">
                        <button type="button" class="btn btn-dark btn-lg w-100 py-3 fw-bold fs-15 shadow-sm text-white"
                            id="btnDecisionScrapPreCuci">
                            <i class="ri-delete-bin-line me-1 text-danger"></i> Konfirmasi Scrap Kempu (Batas Maksimal 21x)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PHOTO VIEWER / LIGHTBOX PREVIEW -->
    <div class="modal fade" id="modalPhotoViewer" tabindex="-1" aria-labelledby="modalPhotoViewerLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title fs-14 fw-bold" id="modalPhotoViewerLabel">
                        <i class="ri-image-line me-1"></i> Dokumentasi Foto Filling Kempu
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 text-center bg-black">
                    <div class="d-flex align-items-center justify-content-center" style="min-height: 380px; max-height: 520px;">
                        <img src="" id="photoViewerMainImg" class="img-fluid rounded" style="max-height: 500px; object-fit: contain;" alt="Foto Filling Kempu">
                    </div>
                </div>
                <div class="modal-footer bg-light d-flex align-items-center justify-content-between py-2">
                    <div class="text-start">
                        <span class="fw-bold text-dark fs-13 d-block" id="photoViewerTitle">Foto</span>
                        <small class="text-muted fs-11" id="photoViewerSubtitle">ID Kempu: - | No PO: -</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="btn-group btn-group-sm" id="photoViewerNavButtons" role="group">
                        </div>
                        <a href="#" target="_blank" id="btnPhotoViewerOpenRaw" class="btn btn-outline-secondary btn-sm" title="Buka Gambar Asli">
                            <i class="ri-external-link-line me-1"></i> Tab Baru
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <!-- html5-qrcode Library CDN -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <script>
        $(document).ready(function() {
                    const QC_TYPE = "{{ $card['key'] }}";
                    let qrScanner = null;
                    let currentFacing = "environment";
                    let availableCameras = [];
                    let currentCameraIndex = 0;
                    let isScannerActive = false;
                    let currentKempu = null;

                    // Foto Labels standard (Before & After 8 Foto, dan Legacy 4 Foto)
                    const PHOTO_TITLES = {
                        'foto_before_1': 'Foto Before 1: Kondisi Luar Kempu (Sebelum Isi)',
                        'foto_before_2': 'Foto Before 2: Valve / Katup / Tutup Bawah (Sebelum Isi)',
                        'foto_before_3': 'Foto Before 3: Plat Identitas / Segel (Sebelum Isi)',
                        'foto_before_4': 'Foto Before 4: Tutup Atas / Indikator (Sebelum Isi)',
                        'foto_after_1': 'Foto After 1: Kondisi Luar Kempu (Setelah Isi)',
                        'foto_after_2': 'Foto After 2: Valve / Katup Tersegel (Setelah Isi)',
                        'foto_after_3': 'Foto After 3: Plat Identitas / Label PO (Setelah Isi)',
                        'foto_after_4': 'Foto After 4: Tutup Atas Tersegel (Setelah Isi)',
                        'foto_1': 'Foto 1: Kondisi Luar Kempu',
                        'foto_2': 'Foto 2: Valve / Katup / Tutup Bawah',
                        'foto_3': 'Foto 3: Plat Identitas / Segel',
                        'foto_4': 'Foto 4: Tutup Atas / Indikator Isi',
                    };

                    function resolvePhotoUrl(rawUrlOrPath) {
                        if (!rawUrlOrPath) return '';
                        if (typeof rawUrlOrPath !== 'string') return '';
                        if (rawUrlOrPath.startsWith('http://') || rawUrlOrPath.startsWith('https://')) {
                            return rawUrlOrPath;
                        }
                        const cleanPath = rawUrlOrPath.replace(/^\/+/, '');
                        return `{{ url('/') }}/${cleanPath}`;
                    }

                    function getCleanPhotoKeys(photos) {
                        if (!photos) return [];
                        const allKeys = Object.keys(photos).filter(k => photos[k]);
                        const hasBeforeOrAfter = allKeys.some(k => k.startsWith('foto_before_') || k.startsWith('foto_after_'));
                        if (hasBeforeOrAfter) {
                            const ordered = [
                                'foto_before_1', 'foto_before_2', 'foto_before_3', 'foto_before_4',
                                'foto_after_1', 'foto_after_2', 'foto_after_3', 'foto_after_4'
                            ];
                            return ordered.filter(k => photos[k]);
                        }
                        return allKeys;
                    }

                    function getPhotoShortLabel(key) {
                        if (key.startsWith('foto_before_')) return 'Before ' + key.replace('foto_before_', '');
                        if (key.startsWith('foto_after_')) return 'After ' + key.replace('foto_after_', '');
                        if (key.startsWith('foto_')) return 'Foto ' + key.replace('foto_', '');
                        return key.toUpperCase();
                    }

                    let activeModalPhotos = {};
                    let activeModalIdKempu = '';
                    let activeModalNoPo = '';

                    window.switchPhotoViewerTab = function(key) {
                        if (!activeModalPhotos || !activeModalPhotos[key]) return;

                        const resolvedUrl = resolvePhotoUrl(activeModalPhotos[key]);
                        $('#photoViewerMainImg').attr('src', resolvedUrl);
                        $('#btnPhotoViewerOpenRaw').attr('href', resolvedUrl);
                        $('#photoViewerTitle').text(PHOTO_TITLES[key] || getPhotoShortLabel(key));

                        $('#photoViewerNavButtons .btn').each(function() {
                            const btnKey = $(this).data('key');
                            const isBefore = btnKey && btnKey.startsWith('foto_before_');
                            const isAfter = btnKey && btnKey.startsWith('foto_after_');
                            const baseClass = isBefore ? 'btn-outline-primary' : (isAfter ? 'btn-outline-success' : 'btn-outline-secondary');
                            const activeClass = isBefore ? 'btn-primary text-white' : (isAfter ? 'btn-success text-white' : 'btn-secondary text-white');

                            if (btnKey === key) {
                                $(this).removeClass('btn-outline-primary btn-outline-success btn-outline-secondary').addClass(activeClass);
                            } else {
                                $(this).removeClass('btn-primary btn-success btn-secondary text-white').addClass(baseClass);
                            }
                        });
                    };

                    window.openPhotoViewer = function(idKempu, noPo, photos, selectedKey) {
                        if (!photos || Object.keys(photos).length === 0) return;

                        const validKeys = getCleanPhotoKeys(photos);
                        if (validKeys.length === 0) return;

                        activeModalPhotos = photos;
                        activeModalIdKempu = idKempu;
                        activeModalNoPo = noPo;

                        const currentKey = selectedKey && photos[selectedKey] ? selectedKey : validKeys[0];
                        const resolvedUrl = resolvePhotoUrl(photos[currentKey]);

                        $('#photoViewerMainImg').attr('src', resolvedUrl);
                        $('#btnPhotoViewerOpenRaw').attr('href', resolvedUrl);
                        $('#photoViewerTitle').text(PHOTO_TITLES[currentKey] || getPhotoShortLabel(currentKey));
                        $('#photoViewerSubtitle').text(`ID Kempu: ${idKempu} | No PO: ${noPo || '-'}`);

                        const navContainer = $('#photoViewerNavButtons');
                        navContainer.empty();

                        validKeys.forEach(key => {
                            const label = getPhotoShortLabel(key);
                            const isBefore = key.startsWith('foto_before_');
                            const isAfter = key.startsWith('foto_after_');
                            const baseClass = isBefore ? 'btn-outline-primary' : (isAfter ? 'btn-outline-success' : 'btn-outline-secondary');
                            const activeClass = isBefore ? 'btn-primary text-white' : (isAfter ? 'btn-success text-white' : 'btn-secondary text-white');
                            const btnClass = (key === currentKey) ? activeClass : baseClass;

                            navContainer.append(`
                                <button type="button" id="photoBtn_${key}" data-key="${key}" class="btn btn-sm ${btnClass} px-2" onclick="switchPhotoViewerTab('${key}')">
                                    ${label}
                                </button>
                            `);
                        });

                        const modalEl = document.getElementById('modalPhotoViewer');
                        let photoModal = bootstrap.Modal.getInstance(modalEl);
                        if (!photoModal) {
                            photoModal = new bootstrap.Modal(modalEl);
                        }
                        photoModal.show();
                    };

                    $('#modalPhotoViewer').on('hidden.bs.modal', function () {
                        if ($('#modalQcDecision').hasClass('show')) {
                            $('body').addClass('modal-open');
                        } else {
                            $('.modal-backdrop').remove();
                            $('body').removeClass('modal-open').css('overflow', '');
                        }
                    });

                    const decisionModal = new bootstrap.Modal(document.getElementById('modalQcDecision'), {
                        backdrop: 'static',
                        keyboard: false
                    });

                    // Inisialisasi Audio Beep (Web Audio API)
                    let audioCtx = null;

                    function playBeep(type = 'beep') {
                        try {
                            if (!audioCtx) {
                                audioCtx = new(window.AudioContext || window.webkitAudioContext)();
                            }
                            if (audioCtx.state === 'suspended') {
                                audioCtx.resume();
                            }
                            const osc = audioCtx.createOscillator();
                            const gain = audioCtx.createGain();
                            osc.connect(gain);
                            gain.connect(audioCtx.destination);

                            if (type === 'success') {
                                osc.frequency.setValueAtTime(880, audioCtx.currentTime);
                                gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
                                gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.18);
                                osc.start();
                                osc.stop(audioCtx.currentTime + 0.18);
                            } else if (type === 'error') {
                                osc.frequency.setValueAtTime(220, audioCtx.currentTime);
                                gain.gain.setValueAtTime(0.4, audioCtx.currentTime);
                                gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.35);
                                osc.start();
                                osc.stop(audioCtx.currentTime + 0.35);
                            } else {
                                osc.frequency.setValueAtTime(600, audioCtx.currentTime);
                                gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
                                gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.1);
                                osc.start();
                                osc.stop(audioCtx.currentTime + 0.1);
                            }
                        } catch (e) {
                            console.warn('AudioContext error:', e);
                        }
                    }

                    // Inisialisasi Scanner Kamera dengan Auto-Filter Kamera Fisik (Abaikan OBS Virtual Camera)
                    function startScanner() {
                        if (qrScanner) {
                            qrScanner.stop().catch(() => {}).finally(() => {
                                initScannerInstance();
                            });
                        } else {
                            initScannerInstance();
                        }
                    }

                    function initScannerInstance() {
                        if (!qrScanner) {
                            qrScanner = new Html5Qrcode("kempuReader");
                        }
                        const config = {
                            fps: 15,
                            qrbox: function(viewfinderWidth, viewfinderHeight) {
                                const w = Math.min(Math.floor(viewfinderWidth * 0.88), 380);
                                const h = Math.min(Math.floor(viewfinderHeight * 0.75), 280);
                                return {
                                    width: Math.max(w, 220),
                                    height: Math.max(h, 180)
                                };
                            },
                            aspectRatio: 1.333333,
                        };

                        Html5Qrcode.getCameras().then(devices => {
                            if (devices && devices.length > 0) {
                                // Filter kamera virtual (OBS Virtual Camera, dsb) agar langsung memilih webcam fisik asli
                                let realCameras = devices.filter(d => {
                                    const lbl = (d.label || '').toLowerCase();
                                    return !lbl.includes('obs') && !lbl.includes('virtual') && !lbl
                                        .includes('fake');
                                });

                                availableCameras = realCameras.length > 0 ? realCameras : devices;

                                // Jika ada kamera belakang (misal di HP), utamakan kamera belakang
                                let backCamIdx = availableCameras.findIndex(d => {
                                    const lbl = (d.label || '').toLowerCase();
                                    return lbl.includes('back') || lbl.includes('rear') || lbl.includes(
                                        'environment') || lbl.includes('belakang');
                                });

                                if (backCamIdx !== -1 && currentCameraIndex === 0) {
                                    currentCameraIndex = backCamIdx;
                                }

                                if (currentCameraIndex >= availableCameras.length) {
                                    currentCameraIndex = 0;
                                }

                                const targetCameraId = availableCameras[currentCameraIndex].id;
                                return qrScanner.start(
                                    targetCameraId,
                                    config,
                                    onScanSuccess,
                                    function(err) {} // silent on continuous frame
                                );
                            } else {
                                // Fallback jika daftar device belum terenumerasi
                                return qrScanner.start({
                                        facingMode: currentFacing
                                    },
                                    config,
                                    onScanSuccess,
                                    function(err) {}
                                );
                            }
                        }).catch(err => {
                            // Fallback ke facingMode
                            return qrScanner.start({
                                    facingMode: currentFacing
                                },
                                config,
                                onScanSuccess,
                                function(err) {}
                            );
                        }).then(() => {
                            isScannerActive = true;
                            $('#cameraPlaceholder').addClass('d-none');
                            $('#scanTargetFrame').removeClass('d-none').removeClass('scanned');
                        }).catch(err => {
                            console.warn("Kamera tidak dapat diakses:", err);
                            $('#cameraPlaceholder').html(`
                        <i class="ri-camera-off-line fs-32 text-warning mb-2 d-block"></i>
                        <div class="fs-13 text-light">Akses kamera tidak aktif atau diblokir.</div>
                        <div class="fs-12 text-muted mt-1">Anda dapat menggunakan input manual barcode di bawah.</div>
                        <button class="btn btn-xs btn-primary mt-2" onclick="location.reload()">Coba Lagi</button>
                    `);
                        });
                    }

                    // Callback Scan Kamera Berhasil
                    function onScanSuccess(decodedText, decodedResult) {
                        if (!decodedText) return;

                        if (currentKempu && currentKempu.id_kempu === decodedText.trim().toUpperCase()) {
                            return;
                        }

                        // playBeep('success');
                        $('#scanTargetFrame').addClass('scanned');

                        if (qrScanner && isScannerActive) {
                            qrScanner.pause();
                        }

                        lookupKempu(decodedText.trim().toUpperCase());
                    }

                    function pauseScanner() {
                        if (qrScanner && isScannerActive) {
                            try {
                                qrScanner.pause();
                            } catch (e) {}
                        }
                    }

                    function resumeScanner() {
                        currentKempu = null;
                        $('#scanTargetFrame').removeClass('scanned');
                        $('#inputManualId').val('').focus();
                        if (qrScanner && isScannerActive) {
                            try {
                                qrScanner.resume();
                            } catch (e) {
                                startScanner();
                            }
                        }
                    }

                    // Ganti Kamera
                    $('#btnSwitchCamera').on('click', function() {
                        if (availableCameras && availableCameras.length > 1) {
                            currentCameraIndex = (currentCameraIndex + 1) % availableCameras.length;
                            startScanner();
                        } else {
                            currentFacing = (currentFacing === "environment") ? "user" : "environment";
                            startScanner();
                        }
                    });

                    // Restart Kamera
                    $('#btnRestartCamera').on('click', function() {
                        resumeScanner();
                        startScanner();
                    });

                    // Callback ketika Barcode terdeteksi
                    let lastScanTime = 0;

                    function onBarcodeDetected(code) {
                        const now = Date.now();
                        if (now - lastScanTime < 2000) return; // Debounce 2 detik
                        lastScanTime = now;

                        $('#scanTargetFrame').addClass('scanned');
                        // playBeep('beep');
                        pauseScanner();
                        lookupKempu(code);
                    }

                    // Manual Input
                    $('#btnLookupManual').on('click', function() {
                        const val = $('#inputManualId').val().trim();
                        if (val) {
                            pauseScanner();
                            lookupKempu(val, true);
                        } else {
                            $('#inputManualId').focus();
                        }
                    });

                    $('#inputManualId').on('keypress', function(e) {
                        if (e.which === 13) {
                            e.preventDefault();
                            $('#btnLookupManual').click();
                        }
                    });

                    // Lookup Kempu ke Server
                    function lookupKempu(code, isManual = false) {
                        Swal.fire({
                            title: 'Memeriksa Kempu...',
                            text: 'ID: ' + code,
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        $.ajax({
                            url: "{{ route('kempu.qc.lookup') }}",
                            method: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                id_kempu: code,
                                qc_type: QC_TYPE,
                                is_manual: isManual ? 1 : 0
                            },
                            success: function(res) {
                                Swal.close();
                                if (res.status && res.data) {
                                    const k = res.data;
                                    currentKempu = res.data;
                                    currentKempu.is_manual = isManual;

                                    // Cek Validasi Alur
                                    if (k.is_flow_valid === false) {
                                        // playBeep('error');
                                        let swalConfig = {
                                            icon: 'error',
                                            title: 'Flow Salah!',
                                            html: k.flow_error,
                                            confirmButtonText: 'Tutup & Scan Lain'
                                        };

                                        if (QC_TYPE === 'qc-pm' && !k.is_pas_blocked && (k.can_force_scan || {{ \App\Http\Controllers\Kempu\KempuQcController::canForceScan() ? 'true' : 'false' }})) {
                                            swalConfig.showCancelButton = true;
                                            swalConfig.cancelButtonText = '<i class="ri-shield-flash-line me-1"></i> Buka Force Scan QC PM';
                                            swalConfig.cancelButtonColor = '#dc3545';
                                        }

                                        Swal.fire(swalConfig).then((result) => {
                                            if (result.dismiss === Swal.DismissReason.cancel) {
                                                window.location.href = "{{ route('kempu.qc.scan', 'qc-pm-force') }}";
                                            } else {
                                                resumeScanner();
                                            }
                                        });
                                        return;
                                    }

                                    // Alur Valid -> Tampilkan Modal Keputusan
                                    // playBeep('success');
                                    currentKempu = k;
                                    showDecisionModal(k);
                                } else {
                                    // playBeep('error');
                                    Swal.fire('Gagal', res.message || 'Kempu tidak ditemukan.', 'error').then(
                                        () => {
                                            resumeScanner();
                                        });
                                }
                            },
                            error: function(xhr) {
                                Swal.close();
                                // playBeep('error');
                                let msg = 'Kempu tidak ditemukan atau terjadi kesalahan server.';
                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    msg = xhr.responseJSON.message;
                                }
                                Swal.fire('Tidak Ditemukan', msg, 'error').then(() => {
                                    resumeScanner();
                                });
                            }
                        });
                    }

                    // Tampilkan Modal Keputusan QC
                    function showDecisionModal(k) {
                        $('#modalKempuId').text(k.id_kempu);
                        $('#modalKempuRfid').text(k.rfid || '-');
                        $('#modalKempuLoc').text(k.current_location || '-');
                        $('#modalKempuStatus').text(normalizeKempuStatus(k.current_status));
                        $('#modalKempuReused').text((k.reused_count || 0) + 'x');
                        $('#modalInputNotes').val('');

                        const isAfter = (k.qc_stage_context === 'after_filling' || Boolean(k.is_in_wfg));
                        const isMaxReusedQcProses = ['qc-pre-cuci', 'qc-proses', 'qc-after-filling', 'qc-retur', 'qc-proses-force', 'qc-force'].includes(
                            QC_TYPE) && (k.is_max_reused || (k.reused_count || 0) >= 21);

                        // Inisialisasi Otoritas Manual Reused (Pre Cuci)
                        if ($('#checkManualReused').length) {
                            $('#checkManualReused').prop('checked', false);
                            $('#boxManualReusedInput').addClass('d-none');
                            const nextReused = k.next_auto_reused !== undefined ? k.next_auto_reused : (k.reused_count ||
                                0);
                            $('#inputManualReused').val(nextReused);
                            $('#badgeAutoNextReused').text(nextReused + '/21');

                            // Tampilkan hanya jika memiliki wewenang otoritas dan belum mencapai batas maksimal
                            if (k.can_manual_reused && !isMaxReusedQcProses) {
                                $('#wrapperManualReused').removeClass('d-none');
                            } else {
                                $('#wrapperManualReused').addClass('d-none');
                            }
                        }

                        // Inisialisasi Force Scan Target & Reused Pre-Cuci
                        if ($('#modalForceTarget').length) {
                            if (QC_TYPE === 'qc-proses-force') {
                                if (isAfter) {
                                    $('#optForceProsesRepro').removeClass('d-none');
                                    $('#optForceProsesRelease').text('Release (Lolos After Filling)');
                                } else {
                                    $('#optForceProsesRepro').addClass('d-none');
                                    $('#optForceProsesRelease').text('Release (Lolos Pre-Cuci)');
                                    if ($('#modalForceTarget').val() === 'REPRO') {
                                        $('#modalForceTarget').val('RELEASE');
                                    }
                                }
                            } else if (QC_TYPE === 'qc-pm-force') {
                                // Khusus Force Scan QC PM: Opsi REPRO hanya muncul jika kempu posisinya di WFG
                                if (k.is_in_wfg) {
                                    $('#optForcePmRepro').removeClass('d-none');
                                } else {
                                    $('#optForcePmRepro').addClass('d-none');
                                    if ($('#modalForceTarget').val() === 'REPRO') {
                                        $('#modalForceTarget').val('RELEASE');
                                    }
                                }
                            }

                            if (QC_TYPE === 'qc-pm-force') {
                                $('#wrapperManualReusedForce').addClass('d-none');
                                $('#checkManualReusedForce').prop('checked', false);
                                $('#boxManualReusedInputForce').addClass('d-none');
                            } else {
                                const nextReusedForce = k.next_auto_reused !== undefined ? k.next_auto_reused : (k
                                    .reused_count || 0);
                                $('#inputManualReusedForce').val(nextReusedForce);
                                $('#badgeAutoNextReusedForce').text(nextReusedForce + '/21');
                                $('#checkManualReusedForce').prop('checked', false);
                                $('#boxManualReusedInputForce').addClass('d-none');
                                checkForceTargetPreCuci();
                            }
                        }

                        // Cek apakah mencapai batas maksimal reused di QC Proses (21x) -> hanya konfirmasi Scrap
                        if (isMaxReusedQcProses) {
                            $('#alertMaxReusedNotice').removeClass('d-none');
                            $('#alertPreCuciIncomingInfo').addClass('d-none');
                            if ($('#boxNormalButtons').length) $('#boxNormalButtons').addClass('d-none');
                            if ($('#boxReturButtons').length) $('#boxReturButtons').addClass('d-none');
                            if ($('#boxForceButtons').length) $('#boxForceButtons').addClass('d-none');
                            if ($('#boxForceControls').length) $('#boxForceControls').addClass('d-none');
                            $('#boxMaxReusedScrapButton').removeClass('d-none');
                            $('#wrapperManualReused').addClass('d-none');
                            $('#wrapperManualReusedForce').addClass('d-none');
                            if ($('#modalForceTarget').length) $('#modalForceTarget').val('SCRAP');
                        } else {
                            $('#alertMaxReusedNotice').addClass('d-none');
                            $('#alertPreCuciIncomingInfo').removeClass('d-none');
                            if ($('#boxNormalButtons').length) $('#boxNormalButtons').removeClass('d-none');
                            if ($('#boxReturButtons').length) $('#boxReturButtons').removeClass('d-none');
                            if ($('#boxForceButtons').length) $('#boxForceButtons').removeClass('d-none');
                            if ($('#boxForceControls').length) $('#boxForceControls').removeClass('d-none');
                            $('#boxMaxReusedScrapButton').addClass('d-none');
                            if (QC_TYPE === 'qc-retur') {
                                if ($('#btnDecisionReturRepro').length) {
                                    $('#btnDecisionReturRepro').prop('disabled', false).html(
                                        '<i class="ri-recycle-line me-1"></i> Repro (Produksi)');
                                }
                                if ($('#btnDecisionReturReject').length) {
                                    $('#btnDecisionReturReject').prop('disabled', false).html(
                                        '<i class="ri-close-circle-line me-1"></i> Reject (Workshop)');
                                }
                                if ($('#modalReturTarget').length) $('#modalReturTarget').val('REPRO');
                            }

                            $('#btnDecisionOk').prop('disabled', false).html(
                                '<i class="ri-checkbox-circle-line me-1"></i> Release (OK)');
                            if ($('#btnDecisionHold').length) {
                                $('#btnDecisionHold').prop('disabled', false).html(
                                    '<i class="ri-pause-circle-line me-1"></i> Hold');
                            }
                            if ($('#btnDecisionRepro').length) {
                                $('#btnDecisionRepro').prop('disabled', false).html(
                                    '<i class="ri-recycle-line me-1"></i> Repro');
                            }
                            $('#btnDecisionNotOk').prop('disabled', false).html(
                                QC_TYPE === 'qc-after-filling' ? '<i class="ri-tools-line me-1"></i> Repair' :
                                '<i class="ri-close-circle-line me-1"></i> Tidak OK');
                            if ($('#btnDecisionForce').length) {
                                $('#btnDecisionForce').prop('disabled', false).html(
                                    '<i class="ri-shield-flash-line me-1"></i> Eksekusi Force Decision');
                            }
                            if ($('#btnDecisionScrapPreCuci').length) {
                                $('#btnDecisionScrapPreCuci').prop('disabled', false).html(
                                    '<i class="ri-delete-bin-line me-1 text-danger"></i> Konfirmasi Scrap Kempu (Batas Maksimal 21x)'
                                );
                            }

                            // Tampilkan foto dokumentasi filling HANYA pada menu Cek After Filling & Cek Retur
                            const photos = k.cycle_photos || k.photo_urls || k.photos || {};
                            const cleanKeys = getCleanPhotoKeys(photos);
                            const shouldShowFillingPhotos = (QC_TYPE === 'qc-after-filling' || QC_TYPE === 'qc-retur');

                            if (shouldShowFillingPhotos) {
                                $('#sectionQcFillingPhotos').removeClass('d-none');
                                $('#badgeTotalQcPhotos').text(`${cleanKeys.length} Foto`);

                                const photosJson = JSON.stringify(photos).replace(/"/g, '&quot;');
                                const body = $('#bodyQcFillingPhotos');
                                body.empty();

                                function renderQcPhotoCard(key, defaultTitle, badgeType = 'info') {
                                    const photoUrl = photos[key];
                                    const title = PHOTO_TITLES[key] || defaultTitle;
                                    const shortLabel = getPhotoShortLabel(key);

                                    if (photoUrl) {
                                        const resolvedUrl = resolvePhotoUrl(photoUrl);
                                        return `
                                            <div class="col-6 col-md-3">
                                                <div class="gallery-photo-card shadow-sm h-100 border rounded bg-white">
                                                    <div class="position-relative">
                                                        <img src="${resolvedUrl}" class="gallery-photo-img rounded-top" onclick="openPhotoViewer('${k.id_kempu}', '${k.no_po || '-'}', ${photosJson}, '${key}')" alt="${title}" style="cursor: pointer; object-fit: cover; height: 100px; width: 100%;">
                                                        <span class="badge bg-dark bg-opacity-75 text-white position-absolute top-0 end-0 m-1" style="font-size: 9px;">
                                                            <i class="ri-zoom-in-line"></i> Zoom
                                                        </span>
                                                        <span class="badge bg-${badgeType} position-absolute bottom-0 start-0 m-1" style="font-size: 9px;">
                                                            ${shortLabel}
                                                        </span>
                                                    </div>
                                                    <div class="p-1 text-center bg-white border-top">
                                                        <small class="fw-semibold text-dark d-block text-truncate" style="font-size: 10px;" title="${title}">${title}</small>
                                                    </div>
                                                </div>
                                            </div>
                                        `;
                                    } else {
                                        return `
                                            <div class="col-6 col-md-3">
                                                <div class="gallery-photo-card h-100 bg-light border border-dashed rounded d-flex flex-column align-items-center justify-content-center p-2 text-muted text-center" style="min-height: 125px;">
                                                    <i class="ri-image-line fs-20 text-muted mb-1"></i>
                                                    <small class="fw-medium text-dark" style="font-size: 10px;">${shortLabel}</small>
                                                    <span class="badge bg-light text-muted border mt-1" style="font-size: 9px;">Belum Ada</span>
                                                </div>
                                            </div>
                                        `;
                                    }
                                }

                                const hasBeforeAfter = Object.keys(photos).some(k => k.startsWith('foto_before_') || k.startsWith('foto_after_'));

                                if (hasBeforeAfter) {
                                    let beforeCards = '';
                                    let afterCards = '';
                                    for (let i = 1; i <= 4; i++) {
                                        beforeCards += renderQcPhotoCard(`foto_before_${i}`, `Before ${i}`, 'primary');
                                        afterCards += renderQcPhotoCard(`foto_after_${i}`, `After ${i}`, 'success');
                                    }

                                    body.append(`
                                        <div class="row g-2">
                                            <div class="col-12">
                                                <div class="card border border-primary-subtle shadow-none bg-light mb-2" style="border-radius: 8px;">
                                                    <div class="card-header bg-primary bg-opacity-10 py-1 px-2 d-flex align-items-center justify-content-between border-bottom border-primary-subtle">
                                                        <span class="fs-11 fw-bold text-primary">
                                                            <i class="ri-camera-line me-1"></i> 1. Foto BEFORE Filling (Sebelum Pengisian)
                                                        </span>
                                                        <span class="badge bg-primary text-white" style="font-size: 9px;">4 Slot</span>
                                                    </div>
                                                    <div class="card-body p-2">
                                                        <div class="row g-2">
                                                            ${beforeCards}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="card border border-success-subtle shadow-none bg-light mb-0" style="border-radius: 8px;">
                                                    <div class="card-header bg-success bg-opacity-10 py-1 px-2 d-flex align-items-center justify-content-between border-bottom border-success-subtle">
                                                        <span class="fs-11 fw-bold text-success">
                                                            <i class="ri-camera-fill me-1"></i> 2. Foto AFTER Filling (Setelah Pengisian Selesai)
                                                        </span>
                                                        <span class="badge bg-success text-white" style="font-size: 9px;">4 Slot</span>
                                                    </div>
                                                    <div class="card-body p-2">
                                                        <div class="row g-2">
                                                            ${afterCards}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    `);
                                } else if (cleanKeys.length > 0) {
                                    let legacyCards = '';
                                    for (let i = 1; i <= 4; i++) {
                                        legacyCards += renderQcPhotoCard(`foto_${i}`, `Foto ${i}`, 'info');
                                    }
                                    body.append(`<div class="row g-2">${legacyCards}</div>`);
                                } else {
                                    body.html('<div class="text-center py-2 text-muted fs-12 fst-italic">Belum ada foto dokumentasi pengisian untuk kempu ini.</div>');
                                }
                            } else {
                                $('#sectionQcFillingPhotos').addClass('d-none');
                                $('#bodyQcFillingPhotos').empty();
                            }

                            decisionModal.show();
                        }

                        // Fungsi cek target Force Scan apakah Pre-Cuci
                        function checkForceTargetPreCuci() {
                            if (QC_TYPE === 'qc-pm-force' || QC_TYPE === 'qc-pm') {
                                $('#wrapperManualReusedForce').addClass('d-none');
                                $('#checkManualReusedForce').prop('checked', false);
                                $('#boxManualReusedInputForce').addClass('d-none');
                                return;
                            }

                            const val = $('#modalForceTarget').val();
                            const isRelease = (val === 'RELEASE' || val === 'RELEASE_PRE_CUCI');
                            const isPreCuci = (currentKempu && currentKempu.qc_stage_context === 'pre_cuci');

                            const isMax = (currentKempu && (currentKempu.is_max_reused || (currentKempu.reused_count ||
                                0) >= 21));
                            if (isMax) {
                                $('#wrapperManualReusedForce').addClass('d-none');
                                $('#checkManualReusedForce').prop('checked', false);
                                $('#boxManualReusedInputForce').addClass('d-none');
                                return;
                            }

                            if ($('#modalForceTarget').length && isRelease && isPreCuci && (currentKempu
                                    .can_manual_reused !==
                                    false)) {
                                $('#wrapperManualReusedForce').removeClass('d-none');
                            } else {
                                $('#wrapperManualReusedForce').addClass('d-none');
                                $('#checkManualReusedForce').prop('checked', false);
                                $('#boxManualReusedInputForce').addClass('d-none');
                            }
                        }

                        $('#modalForceTarget').on('change', checkForceTargetPreCuci);

                        // Toggle switch input manual reused di Force Scan
                        $('#checkManualReusedForce').on('change', function() {
                            if ($(this).is(':checked')) {
                                $('#boxManualReusedInputForce').removeClass('d-none');
                                $('#inputManualReusedForce').focus();
                            } else {
                                $('#boxManualReusedInputForce').addClass('d-none');
                            }
                        });

                        // Toggle switch input manual reused (Alur Normal)
                        $('#checkManualReused').on('change', function() {
                            if ($(this).is(':checked')) {
                                $('#boxManualReusedInput').removeClass('d-none');
                                $('#inputManualReused').focus();
                            } else {
                                $('#boxManualReusedInput').addClass('d-none');
                            }
                        });

                        // Reset saat modal ditutup
                        $('#modalQcDecision').on('hidden.bs.modal', function() {
                            resumeScanner();
                            $('#inputManualId').val('').focus();
                        });

                        // Eksekusi Keputusan QC
                        function submitDecision(decision, forceTarget = null) {
                            if (!currentKempu) return;

                            const btnOk = $('#btnDecisionOk');
                            const btnHold = $('#btnDecisionHold');
                            const btnRepro = $('#btnDecisionRepro');
                            const btnNotOk = $('#btnDecisionNotOk');
                            const btnForce = $('#btnDecisionForce');
                            const btnScrapPreCuci = $('#btnDecisionScrapPreCuci');
                            const btnReturRepro = $('#btnDecisionReturRepro');
                            const btnReturReject = $('#btnDecisionReturReject');

                            btnOk.prop('disabled', true);
                            if (btnHold.length) btnHold.prop('disabled', true);
                            if (btnRepro.length) btnRepro.prop('disabled', true);
                            btnNotOk.prop('disabled', true);
                            if (btnForce.length) btnForce.prop('disabled', true);
                            if (btnScrapPreCuci.length) btnScrapPreCuci.prop('disabled', true);
                            if (btnReturRepro.length) btnReturRepro.prop('disabled', true);
                            if (btnReturReject.length) btnReturReject.prop('disabled', true);

                            if (QC_TYPE === 'qc-retur') {
                                if (decision === 'REPRO') {
                                    if (btnReturRepro.length) btnReturRepro.html(
                                        '<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan Repro...');
                                } else {
                                    if (btnReturReject.length) btnReturReject.html(
                                        '<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan Reject...');
                                }
                            } else if (decision === 'FORCE') {
                                if (btnForce.length) btnForce.html(
                                    '<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan...');
                            } else if (decision === 'SCRAP') {
                                if (btnScrapPreCuci.length) btnScrapPreCuci.html(
                                    '<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan Scrap...');
                            } else if (decision === 'OK') {
                                btnOk.html('<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan...');
                            } else if (decision === 'HOLD') {
                                btnHold.html('<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan...');
                            } else if (decision === 'REPRO') {
                                if (btnRepro.length) btnRepro.html(
                                    '<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan...');
                            } else {
                                btnNotOk.html('<i class="ri-loader-4-line ri-spin me-1"></i> Menyimpan...');
                            }

                            let resolvedTarget = forceTarget;
                            if (!resolvedTarget && decision === 'SCRAP') {
                                resolvedTarget = 'SCRAP';
                            }

                            const postData = {
                                _token: "{{ csrf_token() }}",
                                id_kempu: currentKempu.id_kempu,
                                qc_type: QC_TYPE,
                                decision: (['qc-force', 'qc-pm-force', 'qc-proses-force', 'qc-retur'].includes(
                                    QC_TYPE) ? (
                                    resolvedTarget || decision || (QC_TYPE === 'qc-retur' ? $(
                                        '#modalReturTarget').val() : 'OK')) : decision),
                                notes: $('#modalInputNotes').val().trim(),
                                is_manual: (currentKempu && currentKempu.is_manual) ? 1 : 0
                            };

                            if (['qc-force', 'qc-pm-force', 'qc-proses-force', 'qc-retur'].includes(QC_TYPE)) {
                                postData.force_target = resolvedTarget || decision || (QC_TYPE === 'qc-retur' ? $(
                                    '#modalReturTarget').val() : 'OK');
                            }

                            if ($('#checkManualReused').length && $('#checkManualReused').is(':checked')) {
                                const manualVal = $('#inputManualReused').val();
                                if (manualVal !== '' && !isNaN(manualVal)) {
                                    postData.manual_reused = parseInt(manualVal);
                                }
                            } else if ($('#checkManualReusedForce').length && $('#checkManualReusedForce').is(':checked') &&
                                (
                                    forceTarget === 'RELEASE' || forceTarget === 'RELEASE_PRE_CUCI' || $(
                                        '#modalForceTarget')
                                    .val() === 'RELEASE' || $('#modalForceTarget').val() === 'RELEASE_PRE_CUCI'
                                )) {
                                const manualVal = $('#inputManualReusedForce').val();
                                if (manualVal !== '' && !isNaN(manualVal)) {
                                    postData.manual_reused = parseInt(manualVal);
                                }
                            }

                            $.ajax({
                                url: "{{ route('kempu.qc.decision') }}",
                                method: "POST",
                                data: postData,
                                success: function(res) {
                                    btnOk.prop('disabled', false).html(
                                        '<i class="ri-checkbox-circle-line me-1"></i> Release (OK)');
                                    if (btnHold.length) btnHold.prop('disabled', false).html(
                                        '<i class="ri-pause-circle-line me-1"></i> Hold');
                                    if (btnRepro.length) btnRepro.prop('disabled', false).html(
                                        '<i class="ri-recycle-line me-1"></i> Repro');
                                    btnNotOk.prop('disabled', false).html(
                                        QC_TYPE === 'qc-after-filling' ?
                                        '<i class="ri-tools-line me-1"></i> Repair' :
                                        '<i class="ri-close-circle-line me-1"></i> Tidak OK');
                                    if (btnForce.length) btnForce.prop('disabled', false).html(
                                        '<i class="ri-shield-flash-line me-1"></i> Eksekusi Force Decision');
                                    if (btnScrapPreCuci.length) btnScrapPreCuci.prop('disabled', false).html(
                                        '<i class="ri-delete-bin-line me-1 text-danger"></i> Konfirmasi Scrap Kempu (Batas Maksimal 21x)'
                                    );
                                    if (btnReturRepro.length) btnReturRepro.prop('disabled', false).html(
                                        '<i class="ri-recycle-line me-1"></i> Repro (Produksi)');
                                    if (btnReturReject.length) btnReturReject.prop('disabled', false).html(
                                        '<i class="ri-close-circle-line me-1"></i> Reject (Workshop)');

                                    if (res.status) {
                                        decisionModal.hide();
                                        // playBeep('success');

                                        let badgeColor = 'success';
                                        let label = 'Release (OK)';
                                        let iconType = 'success';

                                        if (QC_TYPE === 'qc-retur') {
                                            if (decision === 'REPRO') {
                                                badgeColor = 'warning text-dark';
                                                label = 'REPRO (Kirim ke Produksi)';
                                                iconType = 'warning';
                                            } else {
                                                badgeColor = 'danger';
                                                label = 'REJECT (Kirim ke Workshop)';
                                                iconType = 'error';
                                            }
                                        } else if (['qc-force', 'qc-pm-force', 'qc-proses-force'].includes(
                                                QC_TYPE)) {
                                            badgeColor = (res.data.new_status === 'SCRAPPED' ? 'dark' :
                                                'primary');
                                            label = 'FORCE SCAN: ' + (res.data.new_status ? normalizeKempuStatus(res.data.new_status) : 'Berhasil');
                                            iconType = (res.data.new_status === 'SCRAPPED' ? 'warning' :
                                                'success');
                                        } else if (decision === 'SCRAP') {
                                            badgeColor = 'dark';
                                            label = 'SCRAP (Batas Reused Maksimal)';
                                            iconType = 'warning';
                                        } else if (decision === 'HOLD') {
                                            badgeColor = 'warning text-dark';
                                            label = 'HOLD (Tahan)';
                                            iconType = 'warning';
                                        } else if (decision === 'REPRO') {
                                            badgeColor = 'info text-white';
                                            label = 'REPRO (Kirim ke Produksi)';
                                            iconType = 'warning';
                                        } else if (decision === 'NOT_OK') {
                                            badgeColor = 'danger';
                                            label = QC_TYPE === 'qc-after-filling' ?
                                                'REPAIR (Kirim ke Workshop)' :
                                                'TIDAK OK (Reject)';
                                            iconType = 'error';
                                        }

                                        let infoReused = '';
                                        if (res.data && res.data.reused_count !== undefined && [
                                                'qc-pre-cuci', 'qc-proses', 'qc-after-filling',
                                                'qc-retur', 'qc-proses-force', 'qc-force'
                                            ].includes(QC_TYPE)) {
                                            infoReused =
                                                `<br><span class="badge bg-primary fs-12 mt-2 px-3 py-1">Siklus Reused: ${res.data.reused_count}/21x</span>`;
                                        }

                                        Swal.fire({
                                            icon: iconType,
                                            title: `Hasil QC: ${label}`,
                                            html: `Kempu <b>${currentKempu.id_kempu}</b> berhasil diperbarui ke status:<br><span class="badge bg-${badgeColor} fs-13 mt-2 px-3 py-2">${normalizeKempuStatus(res.data.new_status)}</span>${infoReused}`,
                                            timer: 2500,
                                            timerProgressBar: true,
                                            showConfirmButton: false
                                        });
                                    } else {
                                        // playBeep('error');
                                        Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
                                    }
                                },
                                error: function(xhr) {
                                    btnOk.prop('disabled', false).html(
                                        '<i class="ri-checkbox-circle-line me-1"></i> Release (OK)');
                                    if (btnHold.length) btnHold.prop('disabled', false).html(
                                        '<i class="ri-pause-circle-line me-1"></i> Hold');
                                    if (btnRepro.length) btnRepro.prop('disabled', false).html(
                                        '<i class="ri-recycle-line me-1"></i> Repro');
                                    btnNotOk.prop('disabled', false).html(
                                        QC_TYPE === 'qc-after-filling' ?
                                        '<i class="ri-tools-line me-1"></i> Repair' :
                                        '<i class="ri-close-circle-line me-1"></i> Tidak OK');
                                    if (btnForce.length) btnForce.prop('disabled', false).html(
                                        '<i class="ri-shield-flash-line me-1"></i> Eksekusi Force Decision');
                                    if (btnScrapPreCuci.length) btnScrapPreCuci.prop('disabled', false).html(
                                        '<i class="ri-delete-bin-line me-1 text-danger"></i> Konfirmasi Scrap Kempu (Batas Maksimal 21x)'
                                    );
                                    // playBeep('error');

                                    let msg = 'Terjadi kesalahan server saat menyimpan hasil QC.';
                                    if (xhr.responseJSON && xhr.responseJSON.message) {
                                        msg = xhr.responseJSON.message;
                                    }
                                    Swal.fire('Gagal', msg, 'error');
                                }
                            });
                        }

                        // Tombol Decision OK
                        $('#btnDecisionOk').on('click', function() {
                            submitDecision('OK');
                        });

                        // Tombol Decision Hold
                        $('#btnDecisionHold').on('click', function() {
                            submitDecision('HOLD');
                        });

                        // Tombol Decision Repro
                        $('#btnDecisionRepro').on('click', function() {
                            submitDecision('REPRO');
                        });

                        // Tombol Decision Tidak OK
                        $('#btnDecisionNotOk').on('click', function() {
                            submitDecision('NOT_OK');
                        });

                        // Tombol Decision Force
                        $('#btnDecisionForce').on('click', function() {
                            const target = $('#modalForceTarget').val();
                            submitDecision('FORCE', target);
                        });

                        // Tombol Decision Cek Retur Repro
                        $('#btnDecisionReturRepro').on('click', function() {
                            submitDecision('REPRO');
                        });

                        // Tombol Decision Cek Retur Reject
                        $('#btnDecisionReturReject').on('click', function() {
                            submitDecision('REJECT');
                        });

                        // Sinkronisasi dropdown Cek Retur jika diganti
                        $('#modalReturTarget').on('change', function() {
                            const val = $(this).val();
                            if (val === 'REPRO') {
                                $('#btnDecisionReturRepro').focus();
                            } else {
                                $('#btnDecisionReturReject').focus();
                            }
                        });

                        // Tombol Decision Scrap (Batas Maksimal Reused Pre-Cuci)
                        $('#btnDecisionScrapPreCuci').on('click', function() {
                            Swal.fire({
                                title: 'Konfirmasi Scrap Kempu?',
                                html: `Kempu <b>${currentKempu.id_kempu}</b> telah mencapai batas maksimal pemakaian (21x).<br><br>Status kempu akan dialihkan menjadi <b>Scrapped</b>.`,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#212529',
                                cancelButtonColor: '#6c757d',
                                confirmButtonText: '<i class="ri-delete-bin-line me-1"></i> Ya, Scrap Kempu',
                                cancelButtonText: 'Batal'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    submitDecision('SCRAP', 'SCRAP');
                                }
                            });
                        });

                        // Inisialisasi awal
                        startScanner();
                    });
    </script>
@endsection
