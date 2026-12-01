@extends('v2.layouts.app')

@section('title', 'Scan Penerimaan Retur Gudang')

@push('styles')
<style>
    /* ── Scan Retur Station Theme ── */
    .rtr-scan-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        border-radius: 12px;
        color: #ffffff;
        padding: 18px 22px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.15);
    }

    .rtr-card {
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        transition: all 0.25s ease;
    }

    .rtr-card.active-terminal {
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.12);
    }

    .rtr-scan-input {
        font-size: 1.15rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        padding: 13px 16px;
        border-radius: 8px;
        border: 2px solid #cbd5e1;
        transition: all 0.2s ease;
    }

    .rtr-scan-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.18);
        background-color: #ffffff;
    }

    .rtr-input-icon {
        background: #f1f5f9;
        border: 2px solid #cbd5e1;
        border-right: none;
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
        padding: 0 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #475569;
        font-size: 1.25rem;
    }

    /* Channel badges */
    .ch-badge {
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .ch-shopee { background: #fff4f2; color: #ee4d2d; border: 1px solid #ffccb6; }
    .ch-tiktok { background: #111827; color: #ffffff; border: 1px solid #374151; }
    .ch-lazada { background: #eff6ff; color: #0f172a; border: 1px solid #bfdbfe; }
    .ch-other { background: #f3f4f6; color: #4b5563; border: 1px solid #e5e7eb; }

    .rtr-item-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
        transition: all 0.15s ease;
    }
    .rtr-item-box:hover {
        background: #ffffff;
        border-color: #cbd5e1;
    }

    .pulse-new {
        animation: pulse-green 1.5s ease;
    }
    @keyframes pulse-green {
        0% { background-color: #bbf7d0; }
        100% { background-color: transparent; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    {{-- Hero Top Station Header --}}
    <div class="rtr-scan-hero mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-2 py-0.5 fs-11 fw-bold">
                    <i class="bi bi-broadcast me-1"></i> STATION SCAN AKTIF
                </span>
                <span class="text-slate-400 fs-12">Gudang Penerimaan Retur</span>
            </div>
            <h4 class="fw-bold mb-0 text-white d-flex align-items-center gap-2">
                <i class="bi bi-qr-code-scan text-primary"></i> Scan Penerimaan Retur
            </h4>
            <p class="text-slate-300 fs-13 mb-0 mt-1">Scan barcode resi retur / resi pesanan untuk memeriksa barang dan otomatis menambah stok.</p>
        </div>

        <!-- Controls & Navigation -->
        <div class="d-flex flex-wrap align-items-center gap-2 bg-white bg-opacity-10 p-2 rounded-3 border border-white border-opacity-10">
            <div class="form-check form-switch d-flex align-items-center gap-2 mb-0 me-2">
                <input class="form-check-input" type="checkbox" id="soundToggle" checked style="width: 2.3em; height: 1.2em; cursor: pointer;">
                <label class="form-check-label fw-semibold text-white fs-12 mb-0" for="soundToggle" style="cursor: pointer;">
                    <i class="bi bi-volume-up-fill text-info me-1"></i> Suara
                </label>
            </div>
            <button class="btn btn-sm btn-outline-light d-flex align-items-center gap-1.5 fw-semibold" id="btnResetTerminal">
                <i class="bi bi-arrow-clockwise"></i> Reset Terminal
            </button>
            <a href="{{ route('v2.retur.index') }}" class="btn btn-sm btn-secondary d-flex align-items-center gap-1.5 fw-semibold">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar
            </a>
        </div>
    </div>

    {{-- Quick Stat Counters --}}
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-2.5 rounded-3 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fs-11 fw-bold text-uppercase">Retur Diterima Hari Ini</div>
                        <div class="fs-4 fw-bold text-dark mt-0.5" id="statTodayCount">{{ $todayCount }}</div>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-2.5 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-box-seam fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-2.5 rounded-3 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fs-11 fw-bold text-uppercase">Kondisi Bagus (Restock)</div>
                        <div class="fs-4 fw-bold text-success mt-0.5" id="statGoodCount">{{ $todayGoodCount }}</div>
                    </div>
                    <div class="rounded-circle bg-success bg-opacity-10 text-success p-2.5 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-2.5 rounded-3 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fs-11 fw-bold text-uppercase">Kondisi Cacat / Rusak</div>
                        <div class="fs-4 fw-bold text-danger mt-0.5" id="statDefectiveCount">{{ $todayDefectiveCount }}</div>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-2.5 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-x-circle-fill fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-2.5 rounded-3 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fs-11 fw-bold text-uppercase">Antrean Belum QC</div>
                        <div class="fs-4 fw-bold text-warning mt-0.5" id="statPendingQc">{{ $pendingQcCount }}</div>
                    </div>
                    <div class="rounded-circle bg-warning bg-opacity-10 text-warning p-2.5 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-hourglass-split fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Working Grid --}}
    <div class="row g-3">
        {{-- Left Column: Scan Box & Detail / QC Actions --}}
        <div class="col-lg-7">

            {{-- Scan Box Card --}}
            <div class="card rtr-card active-terminal mb-3 shadow-sm">
                <div class="card-header bg-light py-2.5 px-3 d-flex justify-content-between align-items-center border-bottom">
                    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">1</span>
                        <span>Scan Resi / Barcode Paket Retur</span>
                    </h6>
                    <span class="badge bg-primary text-white fw-semibold fs-11" id="scanTerminalStatus">SIAP SCAN</span>
                </div>
                <div class="card-body p-3">
                    <form id="formScanRetur" autocomplete="off" onsubmit="return false;">
                        <label class="form-label fw-semibold text-secondary fs-12 mb-1">
                            Nomor Resi Retur / Resi Pengiriman / Return SN / No. Pesanan
                        </label>
                        <div class="input-group mb-2">
                            <span class="rtr-input-icon"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" class="form-control rtr-scan-input" id="inputScanRetur" placeholder="Arahkan barcode scanner ke sini & scan resi..." autofocus autocomplete="off">
                            <button class="btn btn-outline-secondary" type="button" id="btnClearScan" title="Bersihkan Input">
                                <i class="bi bi-x-lg"></i>
                            </button>
                            <button class="btn btn-primary px-3 fw-bold" type="submit" id="btnSubmitScan">
                                <i class="bi bi-search me-1"></i> Cari
                            </button>
                            <button class="btn btn-outline-primary" type="button" id="btnToggleCamera" title="Buka Kamera HP/Webcam">
                                <i class="bi bi-camera-fill"></i>
                            </button>
                        </div>
                        <div class="d-flex align-items-center justify-content-between text-muted fs-12">
                            <span><i class="bi bi-info-circle me-1"></i>Barcode scanner gun otomatis submit saat scan barcode.</span>
                            <span class="badge bg-light text-dark border">Hotkey: F2 (Fokus)</span>
                        </div>
                    </form>

                    {{-- Camera Scanner Container (Collapsible) --}}
                    <div id="cameraScannerWrapper" class="mt-3 p-3 bg-dark rounded-3 d-none text-center">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-white fw-bold fs-13"><i class="bi bi-camera me-1"></i> Kamera Barcode Scanner</span>
                            <button class="btn btn-sm btn-outline-light py-0 px-2" id="btnCloseCamera">&times; Tutup Kamera</button>
                        </div>
                        <div id="cameraPreview" style="width: 100%; max-width: 400px; margin: 0 auto; border-radius: 8px; overflow: hidden;"></div>
                    </div>
                </div>
            </div>

            {{-- Loaded Return Details Container (Dynamic) --}}
            <div id="returnDetailWrapper">
                {{-- Empty Initial State --}}
                <div class="card rtr-card p-5 text-center shadow-sm" id="emptyStateBox">
                    <div class="py-4">
                        <i class="bi bi-box-arrow-in-down text-muted" style="font-size: 4rem; opacity: 0.4;"></i>
                        <h5 class="fw-bold text-dark mt-3 mb-1">Terminal Scanner Siap</h5>
                        <p class="text-muted fs-13 mb-0">Silakan scan nomor resi paket retur atau masukkan barcode untuk memeriksa rincian produk & melakukan penerimaan gudang.</p>
                    </div>
                </div>

                {{-- Loading Spinner State --}}
                <div class="card rtr-card p-5 text-center shadow-sm d-none" id="loadingStateBox">
                    <div class="py-4">
                        <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
                        <h6 class="fw-bold text-dark">Mencari Data Retur...</h6>
                        <p class="text-muted fs-12 mb-0">Mengecek nomor resi pada sistem marketplace & ERP...</p>
                    </div>
                </div>

                {{-- Order Only Fallback (Not in returns table yet) --}}
                <div class="card rtr-card shadow-sm d-none mb-3 border-warning" id="orderOnlyBox">
                    <div class="card-header bg-warning bg-opacity-10 py-2.5 px-3 border-bottom border-warning border-opacity-25 d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-warning-emphasis d-flex align-items-center gap-1.5 fs-13">
                            <i class="bi bi-exclamation-triangle-fill"></i> Pesanan Ditemukan (Belum Tercatat Retur)
                        </span>
                        <span class="badge bg-warning text-dark fw-bold" id="orderOnlyChannel">MARKETPLACE</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="alert alert-info py-2 px-3 fs-12 mb-3">
                            Paket pesanan ditemukan di sistem ERP, namun data retur belum ditarik otomatis dari marketplace. Anda dapat langsung membuat catatan retur & memasukkan stoknya ke gudang sekarang.
                        </div>
                        <div class="row g-2 mb-3 fs-12">
                            <div class="col-sm-6">
                                <span class="text-muted">Invoice:</span> <strong id="orderOnlyInvoice">-</strong><br>
                                <span class="text-muted">No. Pesanan:</span> <strong id="orderOnlyMarketplaceId">-</strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-muted">Toko:</span> <strong id="orderOnlyStore">-</strong><br>
                                <span class="text-muted">Pembeli:</span> <strong id="orderOnlyBuyer">-</strong>
                            </div>
                        </div>

                        <h6 class="fw-bold fs-12 text-secondary mb-2">Item Produk Pesanan:</h6>
                        <div class="mb-3" id="orderOnlyItemsList"></div>

                        <div class="bg-light p-3 rounded border">
                            <label class="form-label fw-bold fs-12 mb-1">Catatan Penerimaan Retur Manual:</label>
                            <input type="text" class="form-control form-control-sm mb-3" id="orderOnlyNotes" placeholder="Contoh: Paket retur kurir gagal kirim / COD kembali">

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-success flex-fill fw-bold py-2" id="btnOrderOnlyAcceptGood">
                                    <i class="bi bi-check-circle-fill me-1"></i> Terima & Restock (Kondisi Bagus)
                                </button>
                                <button type="button" class="btn btn-danger flex-fill fw-bold py-2" id="btnOrderOnlyAcceptDefective">
                                    <i class="bi bi-x-circle-fill me-1"></i> Terima (Kondisi Cacat/Rusak)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Full Return Order Detail Card --}}
                <div class="card rtr-card shadow-sm d-none" id="returnDetailCard">
                    <!-- Card Header -->
                    <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span id="retChannelBadge" class="ch-badge ch-shopee">SHOPEE</span>
                            <span class="fw-bold text-dark fs-14" id="retStoreName">-</span>
                        </div>
                        <div class="d-flex align-items-center gap-1.5" id="retHeaderBadges">
                            <span class="badge bg-secondary" id="retStatusBadge">REQUESTED</span>
                        </div>
                    </div>

                    <div class="card-body p-3">
                        <!-- Already Inspected Warning Banner -->
                        <div class="alert alert-warning py-2.5 px-3 mb-3 d-none border-warning" id="alertAlreadyInspected">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
                                <div>
                                    <div class="fw-bold fs-13 text-dark">Retur Ini Sudah Diperiksa Sebelumnya!</div>
                                    <div class="fs-12 text-muted" id="alreadyInspectedInfo">
                                        Diperiksa oleh Admin pada waktu tertentu.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Info Grid -->
                        <div class="p-2.5 bg-light rounded-3 border mb-3">
                            <div class="row g-2 fs-12">
                                <div class="col-sm-6">
                                    <div class="text-muted fs-11">Nomor Retur SN:</div>
                                    <div class="fw-bold text-primary fs-13" id="retSn">-</div>
                                    <div class="text-muted fs-11 mt-1.5">No. Resi Pengembalian / Kurir:</div>
                                    <div class="fw-bold text-dark fs-13" id="retTracking">-</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="text-muted fs-11">No. Invoice Asli / Pesanan:</div>
                                    <div class="fw-bold text-dark" id="retInvoice">-</div>
                                    <div class="text-muted fs-11 mt-1.5">Pembeli:</div>
                                    <div class="fw-bold text-dark" id="retBuyer">-</div>
                                </div>
                            </div>
                            <hr class="my-2 border-secondary border-opacity-25">
                            <div class="fs-12 d-flex align-items-center gap-2">
                                <span class="text-muted fs-11 fw-semibold text-nowrap"><i class="bi bi-chat-left-text me-1"></i>Alasan Pembeli:</span>
                                <span class="badge bg-white text-dark border fw-medium text-wrap text-start" id="retReason">-</span>
                            </div>
                        </div>

                        <!-- Product Items List -->
                        <h6 class="fw-bold fs-12 text-secondary mb-2 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-boxes me-1"></i> Rincian Produk Retur</span>
                            <span class="fs-11 text-muted" id="retTotalItemsCount">0 Item</span>
                        </h6>
                        <div class="d-flex flex-column gap-2 mb-3" id="retItemsList"></div>

                        <!-- Inspection / QC Action Area -->
                        <div class="bg-light p-3 rounded-3 border">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold fs-13 text-dark"><i class="bi bi-clipboard2-check-fill text-primary me-1"></i> Tindakan Penerimaan & QC Gudang</span>
                                <button class="btn btn-link btn-sm text-decoration-none fs-12 p-0 text-secondary" type="button" id="btnToggleCustomQc">
                                    <i class="bi bi-sliders me-1"></i> Mode Per-Item
                                </button>
                            </div>

                            <div class="mb-3">
                                <input type="text" class="form-control form-control-sm" id="inputInspectionNotes" placeholder="Catatan opsional (Contoh: Kemasan masih segel, plastik rapi)">
                            </div>

                            <!-- 1-Click Fast Action Buttons -->
                            <div class="row g-2" id="quickQcActionButtons">
                                <div class="col-sm-6">
                                    <button type="button" class="btn btn-success w-100 py-2.5 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2" id="btnAcceptGood">
                                        <i class="bi bi-check-circle-fill fs-5"></i>
                                        <div class="text-start">
                                            <div class="fs-13 lh-1">LAYAK JUAL (BAGUS)</div>
                                            <div class="fs-11 fw-normal opacity-75">Otomatis Tambah Stok Gudang</div>
                                        </div>
                                    </button>
                                </div>
                                <div class="col-sm-6">
                                    <button type="button" class="btn btn-danger w-100 py-2.5 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2" id="btnAcceptDefective">
                                        <i class="bi bi-x-circle-fill fs-5"></i>
                                        <div class="text-start">
                                            <div class="fs-13 lh-1">RUSAK / CACAT</div>
                                            <div class="fs-11 fw-normal opacity-75">Tidak Masuk ke Stok Jual</div>
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <!-- Custom Per-Item QC Form (Initially Hidden) -->
                            <div class="d-none mt-2 pt-2 border-top" id="customQcArea">
                                <p class="fs-11 text-muted mb-2">Tentukan kondisi untuk masing-masing item jika paket berisi barang campur (sebagian bagus, sebagian rusak):</p>
                                <div id="customQcItemsList" class="d-flex flex-column gap-2 mb-3"></div>
                                <button type="button" class="btn btn-primary w-100 fw-bold py-2" id="btnSubmitCustomQc">
                                    <i class="bi bi-save me-1"></i> Simpan Hasil Pemeriksaan Per-Item
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- Right Column: Live Scanned History Today --}}
        <div class="col-lg-5">
            <div class="card rtr-card shadow-sm h-100">
                <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history text-info"></i>
                        <span>Riwayat Scan Retur Hari Ini</span>
                    </h6>
                    <span class="badge bg-light text-dark border" id="historyCounterBadge">{{ count($todayReturns) }} Paket</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 fs-12" id="tableScanHistory">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="py-2 px-3">Jam</th>
                                    <th class="py-2 px-2">No. Retur / Resi</th>
                                    <th class="py-2 px-2">Toko</th>
                                    <th class="py-2 px-3 text-end">Kondisi</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody">
                                @forelse($todayReturns as $ret)
                                    <tr>
                                        <td class="py-2.5 px-3 text-muted text-nowrap">
                                            {{ $ret->updated_at ? $ret->updated_at->format('H:i') : '-' }}
                                        </td>
                                        <td class="py-2.5 px-2">
                                            <div class="fw-bold text-dark">{{ $ret->return_sn }}</div>
                                            <div class="text-muted fs-11">{{ $ret->return_tracking_number ?: ($ret->order->tracking_number ?? '-') }}</div>
                                        </td>
                                        <td class="py-2.5 px-2">
                                            <span class="badge bg-light text-dark border">{{ $ret->store->store_name ?? '-' }}</span>
                                        </td>
                                        <td class="py-2.5 px-3 text-end">
                                            @if($ret->inspection_status === 'GOOD')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Layak Jual
                                                </span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                    <i class="bi bi-x-circle-fill me-1"></i> Cacat/Rusak
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="emptyHistoryRow">
                                        <td colspan="4" class="text-center py-4 text-muted fs-12">
                                            Belum ada paket retur yang di-scan hari ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Include HTML5-QRCode for mobile/webcam barcode scanning --}}
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script>
$(document).ready(function() {
    // -------------------------------------------------------------
    // Audio Synthesizer (Web Audio API)
    // -------------------------------------------------------------
    let audioCtx = null;
    function getAudioContext() {
        if (!audioCtx) {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        return audioCtx;
    }

    function playBeep(freq, type = 'sine', duration = 0.15) {
        if (!$('#soundToggle').is(':checked')) return;
        try {
            const ctx = getAudioContext();
            if (ctx.state === 'suspended') ctx.resume();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, ctx.currentTime);
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + duration);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + duration);
        } catch (e) {
            console.error('Audio error:', e);
        }
    }

    function playSuccessBeep() {
        playBeep(880, 'sine', 0.1);
        setTimeout(() => playBeep(1320, 'sine', 0.15), 90);
    }

    function playFanfare() {
        if (!$('#soundToggle').is(':checked')) return;
        const notes = [523.25, 659.25, 783.99, 1046.50];
        notes.forEach((freq, idx) => {
            setTimeout(() => playBeep(freq, 'triangle', 0.18), idx * 100);
        });
    }

    function playErrorBuzzer() {
        playBeep(220, 'sawtooth', 0.25);
        setTimeout(() => playBeep(180, 'sawtooth', 0.25), 140);
    }

    // -------------------------------------------------------------
    // Input Focus Control
    // -------------------------------------------------------------
    function focusScanInput() {
        const $el = $('#inputScanRetur');
        $el.trigger('focus').select();
        setTimeout(() => $el.trigger('focus').select(), 100);
    }

    focusScanInput();

    // Hotkey F2 to focus
    $(document).on('keydown', function(e) {
        if (e.key === 'F2') {
            e.preventDefault();
            focusScanInput();
        }
    });

    $('#btnClearScan').on('click', function() {
        $('#inputScanRetur').val('');
        focusScanInput();
    });

    $('#btnResetTerminal').on('click', function() {
        resetTerminal();
    });

    function resetTerminal() {
        $('#inputScanRetur').val('');
        $('#emptyStateBox').removeClass('d-none');
        $('#loadingStateBox').addClass('d-none');
        $('#orderOnlyBox').addClass('d-none');
        $('#returnDetailCard').addClass('d-none');
        $('#scanTerminalStatus').text('SIAP SCAN').removeClass('bg-danger bg-warning').addClass('bg-primary');
        currentLoadedData = null;
        currentOrderOnlyData = null;
        focusScanInput();
    }

    // -------------------------------------------------------------
    // State variables
    // -------------------------------------------------------------
    let currentLoadedData = null;
    let currentOrderOnlyData = null;

    // -------------------------------------------------------------
    // Form Submit (Lookup)
    // -------------------------------------------------------------
    $('#formScanRetur').on('submit', function(e) {
        e.preventDefault();
        const code = $.trim($('#inputScanRetur').val());
        if (!code) {
            playErrorBuzzer();
            return;
        }

        executeLookup(code);
    });

    function executeLookup(query) {
        $('#emptyStateBox').addClass('d-none');
        $('#orderOnlyBox').addClass('d-none');
        $('#returnDetailCard').addClass('d-none');
        $('#loadingStateBox').removeClass('d-none');
        $('#scanTerminalStatus').text('MENCARI...').removeClass('bg-primary bg-danger').addClass('bg-warning text-dark');

        $.ajax({
            url: "{{ route('v2.retur.scan_lookup') }}",
            type: "GET",
            data: { q: query },
            dataType: "json",
            success: function(res) {
                $('#loadingStateBox').addClass('d-none');

                if (res.type === 'return_order') {
                    currentLoadedData = res.data;
                    currentOrderOnlyData = null;
                    renderReturnOrder(res.data);
                    playSuccessBeep();
                } else if (res.type === 'order_only') {
                    currentOrderOnlyData = res.data;
                    currentLoadedData = null;
                    renderOrderOnly(res.data);
                    playSuccessBeep();
                }
            },
            error: function(xhr) {
                $('#loadingStateBox').addClass('d-none');
                $('#emptyStateBox').removeClass('d-none');
                $('#scanTerminalStatus').text('TIDAK DITEMUKAN').removeClass('bg-primary bg-warning text-dark').addClass('bg-danger text-white');
                playErrorBuzzer();

                const errMsg = xhr.responseJSON?.message || 'Data tidak ditemukan untuk barcode tersebut.';
                Swal.fire({
                    icon: 'error',
                    title: 'Tidak Ditemukan',
                    text: errMsg,
                    confirmButtonColor: '#2563eb',
                    timer: 4000
                }).then(() => {
                    focusScanInput();
                });
            }
        });
    }

    // -------------------------------------------------------------
    // Render Functions
    // -------------------------------------------------------------
    function renderReturnOrder(data) {
        $('#scanTerminalStatus').text('PAKET RETUR DITEMUKAN').removeClass('bg-warning bg-danger text-dark').addClass('bg-success text-white');

        // Channel Badge
        const $ch = $('#retChannelBadge');
        $ch.removeClass('ch-shopee ch-tiktok ch-lazada ch-other');
        const code = (data.channel_code || '').toLowerCase();
        if (code === 'shopee') {
            $ch.addClass('ch-shopee').text('SHOPEE');
        } else if (code === 'tiktok') {
            $ch.addClass('ch-tiktok').text('TIKTOK');
        } else if (code === 'lazada') {
            $ch.addClass('ch-lazada').text('LAZADA');
        } else {
            $ch.addClass('ch-other').text(data.channel_name || 'MARKETPLACE');
        }

        $('#retStoreName').text(data.store_name);
        $('#retStatusBadge').text(data.status || 'REQUESTED');

        // Check if already inspected
        if (data.is_restocked) {
            $('#alertAlreadyInspected').removeClass('d-none');
            const cond = data.inspection_status === 'GOOD' ? '<strong class="text-success">Layak Jual (Sudah Masuk Stok)</strong>' : '<strong class="text-danger">Cacat/Rusak</strong>';
            $('#alreadyInspectedInfo').html(`Paket retur ini telah di-QC sebagai ${cond} oleh <strong>${data.checked_by_name || 'Admin'}</strong> pada ${data.checked_at || '-'}. Catatan: ${data.inspection_notes || '-'}`);
        } else {
            $('#alertAlreadyInspected').addClass('d-none');
        }

        $('#retSn').text(data.return_sn);
        $('#retTracking').text(data.return_tracking_number + ' (' + data.shipping_provider + ')');
        $('#retInvoice').text(data.invoice_number + ' / ' + data.order_marketplace_id);
        $('#retBuyer').text(data.buyer_name + (data.buyer_phone && data.buyer_phone !== '-' ? ' (' + data.buyer_phone + ')' : ''));
        $('#retReason').text(data.reason);

        // Render Items
        $('#retTotalItemsCount').text(data.items.length + ' Produk');
        let itemsHtml = '';
        let customQcHtml = '';

        data.items.forEach((item, idx) => {
            const stockBadge = item.current_stock !== null 
                ? `<span class="badge bg-light text-dark border">Stok saat ini: <strong>${item.current_stock}</strong></span>` 
                : '';

            itemsHtml += `
                <div class="rtr-item-box d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-2.5">
                        <img src="${item.product_image}" class="rounded border" style="width: 44px; height: 44px; object-fit: cover;" onerror="this.src='/images/no-image.png'">
                        <div>
                            <div class="fw-bold text-dark fs-12">${item.product_name}</div>
                            <div class="text-muted fs-11">SKU: <span class="font-monospace fw-semibold text-primary">${item.sku}</span> &bull; Qty: <strong class="text-dark">${item.quantity} pcs</strong></div>
                        </div>
                    </div>
                    <div>
                        ${stockBadge}
                    </div>
                </div>
            `;

            customQcHtml += `
                <div class="p-2 border rounded bg-white">
                    <div class="fw-bold fs-12 mb-1">${item.product_name} (${item.quantity} pcs)</div>
                    <div class="row g-2">
                        <div class="col-6">
                            <select class="form-select form-select-sm custom-item-status" data-item-id="${item.id}">
                                <option value="GOOD">Layak Jual (Bagus)</option>
                                <option value="DEFECTIVE">Cacat / Rusak</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <input type="text" class="form-control form-control-sm custom-item-notes" data-item-id="${item.id}" placeholder="Catatan item (opsional)">
                        </div>
                    </div>
                </div>
            `;
        });

        $('#retItemsList').html(itemsHtml);
        $('#customQcItemsList').html(customQcHtml);

        $('#customQcArea').addClass('d-none');
        $('#quickQcActionButtons').removeClass('d-none');
        $('#inputInspectionNotes').val('');

        $('#returnDetailCard').removeClass('d-none');
    }

    function renderOrderOnly(data) {
        $('#scanTerminalStatus').text('PESANAN ASLI DITEMUKAN').removeClass('bg-warning bg-danger text-dark').addClass('bg-info text-white');

        $('#orderOnlyChannel').text((data.channel_name || 'MARKETPLACE').toUpperCase());
        $('#orderOnlyInvoice').text(data.invoice_number);
        $('#orderOnlyMarketplaceId').text(data.order_marketplace_id);
        $('#orderOnlyStore').text(data.store_name);
        $('#orderOnlyBuyer').text(data.buyer_name);

        let itemsHtml = '';
        data.items.forEach(item => {
            itemsHtml += `
                <div class="rtr-item-box d-flex align-items-center justify-content-between gap-2 mb-1.5">
                    <div class="d-flex align-items-center gap-2">
                        <img src="${item.product_image}" class="rounded border" style="width: 38px; height: 38px; object-fit: cover;" onerror="this.src='/images/no-image.png'">
                        <div>
                            <div class="fw-bold fs-12 text-dark">${item.product_name}</div>
                            <div class="text-muted fs-11">SKU: <span class="font-monospace text-primary">${item.sku}</span> &bull; Qty: <strong>${item.quantity} pcs</strong></div>
                        </div>
                    </div>
                </div>
            `;
        });
        $('#orderOnlyItemsList').html(itemsHtml);
        $('#orderOnlyNotes').val('');
        $('#orderOnlyBox').removeClass('d-none');
    }

    // -------------------------------------------------------------
    // Process Actions
    // -------------------------------------------------------------
    $('#btnAcceptGood').on('click', function() {
        processReturn('GOOD');
    });

    $('#btnAcceptDefective').on('click', function() {
        processReturn('DEFECTIVE');
    });

    function processReturn(overallStatus) {
        if (!currentLoadedData) return;

        const notes = $.trim($('#inputInspectionNotes').val());
        const items = {};
        currentLoadedData.items.forEach(it => {
            items[it.id] = {
                status: overallStatus,
                notes: notes
            };
        });

        sendProcessAjax({
            return_order_id: currentLoadedData.id,
            overall_status: overallStatus,
            notes: notes,
            items: items
        });
    }

    $('#btnToggleCustomQc').on('click', function() {
        $('#customQcArea').toggleClass('d-none');
    });

    $('#btnSubmitCustomQc').on('click', function() {
        if (!currentLoadedData) return;

        const items = {};
        let hasGood = false;
        let hasDefective = false;

        $('.custom-item-status').each(function() {
            const itemId = $(this).data('item-id');
            const st = $(this).val();
            const nt = $(`.custom-item-notes[data-item-id="${itemId}"]`).val();
            items[itemId] = { status: st, notes: nt };
            if (st === 'GOOD') hasGood = true;
            if (st === 'DEFECTIVE') hasDefective = true;
        });

        const overall = (hasGood && !hasDefective) ? 'GOOD' : ((hasDefective && !hasGood) ? 'DEFECTIVE' : 'MIXED');

        sendProcessAjax({
            return_order_id: currentLoadedData.id,
            overall_status: overall,
            notes: $.trim($('#inputInspectionNotes').val()),
            items: items
        });
    });

    function sendProcessAjax(payload) {
        const btnHtml = $('#btnAcceptGood').html();
        $('#btnAcceptGood, #btnAcceptDefective, #btnSubmitCustomQc').prop('disabled', true);

        $.ajax({
            url: "{{ route('v2.retur.scan_process') }}",
            type: "POST",
            data: Object.assign({}, payload, { _token: "{{ csrf_token() }}" }),
            dataType: "json",
            success: function(res) {
                $('#btnAcceptGood, #btnAcceptDefective, #btnSubmitCustomQc').prop('disabled', false);

                if (res.success) {
                    playFanfare();
                    prependHistoryTable(res.data);
                    updateCounters(res.data.inspection_status);

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Diterima!',
                        text: res.message,
                        timer: 2000,
                        showConfirmButton: false
                    });

                    resetTerminal();
                }
            },
            error: function(xhr) {
                $('#btnAcceptGood, #btnAcceptDefective, #btnSubmitCustomQc').prop('disabled', false);
                playErrorBuzzer();
                const msg = xhr.responseJSON?.message || 'Terjadi kesalahan saat memproses retur.';
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: msg
                });
            }
        });
    }

    // -------------------------------------------------------------
    // Order Only Manual Return Creation
    // -------------------------------------------------------------
    $('#btnOrderOnlyAcceptGood').on('click', function() {
        processOrderOnly('GOOD');
    });

    $('#btnOrderOnlyAcceptDefective').on('click', function() {
        processOrderOnly('DEFECTIVE');
    });

    function processOrderOnly(condition) {
        if (!currentOrderOnlyData) return;

        $('#btnOrderOnlyAcceptGood, #btnOrderOnlyAcceptDefective').prop('disabled', true);

        $.ajax({
            url: "{{ route('v2.retur.scan_create_manual') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                order_id: currentOrderOnlyData.order_id,
                condition: condition,
                notes: $.trim($('#orderOnlyNotes').val()),
                return_tracking_number: currentOrderOnlyData.scanned_tracking
            },
            dataType: "json",
            success: function(res) {
                $('#btnOrderOnlyAcceptGood, #btnOrderOnlyAcceptDefective').prop('disabled', false);

                if (res.success) {
                    playFanfare();
                    prependHistoryTable(res.data);
                    updateCounters(res.data.inspection_status);

                    Swal.fire({
                        icon: 'success',
                        title: 'Retur Manual Dibuat & Diterima!',
                        text: res.message,
                        timer: 2200,
                        showConfirmButton: false
                    });

                    resetTerminal();
                }
            },
            error: function(xhr) {
                $('#btnOrderOnlyAcceptGood, #btnOrderOnlyAcceptDefective').prop('disabled', false);
                playErrorBuzzer();
                const msg = xhr.responseJSON?.message || 'Gagal membuat retur manual.';
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: msg
                });
            }
        });
    }

    // -------------------------------------------------------------
    // Realtime History & Counter Updates
    // -------------------------------------------------------------
    function prependHistoryTable(data) {
        $('#emptyHistoryRow').remove();

        const badge = data.inspection_status === 'GOOD'
            ? `<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i> Layak Jual</span>`
            : `<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-x-circle-fill me-1"></i> Cacat/Rusak</span>`;

        const newRow = `
            <tr class="pulse-new">
                <td class="py-2.5 px-3 text-muted text-nowrap">${data.checked_at}</td>
                <td class="py-2.5 px-2">
                    <div class="fw-bold text-dark">${data.return_sn}</div>
                    <div class="text-muted fs-11">${data.return_tracking_number || '-'}</div>
                </td>
                <td class="py-2.5 px-2">
                    <span class="badge bg-light text-dark border">${data.store_name}</span>
                </td>
                <td class="py-2.5 px-3 text-end">${badge}</td>
            </tr>
        `;

        $('#historyTableBody').prepend(newRow);

        const currentTotal = parseInt($('#historyCounterBadge').text()) || 0;
        $('#historyCounterBadge').text((currentTotal + 1) + ' Paket');
    }

    function updateCounters(status) {
        const todayCount = parseInt($('#statTodayCount').text()) || 0;
        $('#statTodayCount').text(todayCount + 1);

        if (status === 'GOOD') {
            const goodCount = parseInt($('#statGoodCount').text()) || 0;
            $('#statGoodCount').text(goodCount + 1);
        } else {
            const defCount = parseInt($('#statDefectiveCount').text()) || 0;
            $('#statDefectiveCount').text(defCount + 1);
        }

        const pending = parseInt($('#statPendingQc').text()) || 0;
        if (pending > 0) {
            $('#statPendingQc').text(pending - 1);
        }
    }

    // -------------------------------------------------------------
    // Camera Scanner Integration (Html5Qrcode)
    // -------------------------------------------------------------
    let html5QrCode = null;
    let cameraRunning = false;

    $('#btnToggleCamera').on('click', function() {
        if (cameraRunning) {
            stopCamera();
        } else {
            startCamera();
        }
    });

    $('#btnCloseCamera').on('click', function() {
        stopCamera();
    });

    function startCamera() {
        $('#cameraScannerWrapper').removeClass('d-none');
        html5QrCode = new Html5Qrcode("cameraPreview");

        const config = { fps: 10, qrbox: { width: 280, height: 180 } };

        html5QrCode.start(
            { facingMode: "environment" },
            config,
            (decodedText, decodedResult) => {
                // Successfully scanned
                stopCamera();
                $('#inputScanRetur').val(decodedText);
                executeLookup(decodedText);
            },
            (errorMessage) => {
                // scanning...
            }
        ).then(() => {
            cameraRunning = true;
        }).catch(err => {
            console.error('Camera start error:', err);
            $('#cameraScannerWrapper').addClass('d-none');
            Swal.fire({
                icon: 'warning',
                title: 'Kamera Tidak Tersedia',
                text: 'Pastikan izin akses kamera telah diizinkan di browser Anda.'
            });
        });
    }

    function stopCamera() {
        if (html5QrCode && cameraRunning) {
            html5QrCode.stop().then(() => {
                html5QrCode.clear();
                cameraRunning = false;
                $('#cameraScannerWrapper').addClass('d-none');
            }).catch(err => {
                console.error('Camera stop error:', err);
                cameraRunning = false;
                $('#cameraScannerWrapper').addClass('d-none');
            });
        } else {
            $('#cameraScannerWrapper').addClass('d-none');
        }
    }
});
</script>
@endpush

