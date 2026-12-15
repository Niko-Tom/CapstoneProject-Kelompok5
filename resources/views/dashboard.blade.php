@extends('layouts.admin')

@section('title', 'Dashboard Operasional')
@section('page_title', 'Dashboard Operasional & Ringkasan Produksi')

@section('content')
<div class="dashboard-stack">

    <section class="welcome-banner">
        <div>
            <div class="welcome-pill">
                <span class="welcome-pill-dot"></span>
                <span>Portal Operasional Internal</span>
            </div>
            <h1 class="welcome-title">Selamat Datang, {{ $user->name }}!</h1>
            <p class="welcome-subtitle">
                Anda masuk sebagai <strong>{{ ucfirst($user->role) }}</strong> pada Sistem Informasi Manajemen CV Prasty Mandiri.
            </p>
        </div>
        <div>
            <span class="status-badge">
                <span class="status-badge-dot"></span>
                <span>Sistem Operasional Aktif</span>
            </span>
        </div>
    </section>

    <section class="metrics-grid">
        <a href="{{ route('pesanan.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Pesanan B2B (SPK)</span>
                <div class="metric-icon metric-icon--blue">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($pesananAktif ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">SPK Aktif</span>
            </div>
            <p class="metric-note">Dari total {{ number_format($totalPesanan ?? 0, 0, ',', '.') }} pesanan terdaftar</p>
        </a>

        <a href="{{ route('karyawan.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Karyawan Aktif</span>
                <div class="metric-icon metric-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($karyawanAktif ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">Orang</span>
            </div>
            <p class="metric-note">Dari total {{ number_format($totalKaryawan ?? 0, 0, ',', '.') }} tenaga kerja terdaftar</p>
        </a>

        <a href="{{ route('pelanggan.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Pelanggan &amp; Instansi</span>
                <div class="metric-icon metric-icon--amber">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($pelangganAktif ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">Mitra Aktif</span>
            </div>
            <p class="metric-note">Dari total {{ number_format($totalPelanggan ?? 0, 0, ',', '.') }} instansi terdaftar</p>
        </a>

        <a href="{{ route('pengukuran.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Data Pengukuran</span>
                <div class="metric-icon metric-icon--purple">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 17h18M6 7v4m4-4v3m4-3v4m4-4v3" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($totalPengukuran ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">Individu</span>
            </div>
            <p class="metric-note">{{ number_format($pengukuranCustom ?? 0, 0, ',', '.') }} profil ukuran khusus / custom</p>
        </a>
    </section>

    <section class="panel-card">
        <div class="panel-header-row">
            <div>
                <h2 class="panel-title">Ringkasan Aktivitas Produksi</h2>
                <p class="panel-subtitle">Pemantauan perkembangan Surat Perintah Kerja terbaru beserta progres data pengukuran.</p>
            </div>
            <a href="{{ route('pesanan.index') }}" class="panel-action-link">
                <span>Kelola Semua Pesanan</span>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>

        @if(isset($recentPesanans) && $recentPesanans->isNotEmpty())
            <div class="dash-table-wrap">
                <table class="dash-orders-table">
                    <thead>
                        <tr>
                            <th>Kode SPK</th>
                            <th>Instansi Pemesan</th>
                            <th>Rincian Busana</th>
                            <th>Total Qty</th>
                            <th>Data Ukuran</th>
                            <th>Tenggat</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentPesanans as $pesanan)
                            @php
                                $itemNames = $pesanan->detailPesanans->pluck('nama_item')->filter()->take(2)->implode(', ');
                                if ($pesanan->detailPesanans->count() > 2) {
                                    $itemNames .= ' (+' . ($pesanan->detailPesanans->count() - 2) . ')';
                                }
                                $measuredCount = (int) $pesanan->detailPesanans->sum('data_pengukurans_count');
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('pesanan.index', ['q' => $pesanan->kode_pesanan]) }}" class="dash-spk-link">
                                        {{ $pesanan->kode_pesanan }}
                                    </a>
                                </td>
                                <td>
                                    <p class="dash-instansi-name">{{ $pesanan->pelanggan?->nama_instansi ?? '-' }}</p>
                                    <p class="dash-instansi-sub">{{ $pesanan->pelanggan?->nama_kontak_person ?? '' }}</p>
                                </td>
                                <td class="dash-items-cell">{{ $itemNames !== '' ? $itemNames : '-' }}</td>
                                <td class="dash-qty-cell">{{ number_format($pesanan->total_qty, 0, ',', '.') }} Pcs</td>
                                <td>
                                    <a href="{{ route('pengukuran.index', ['pesanan_id' => $pesanan->id]) }}" class="dash-measure-link">
                                        {{ number_format($measuredCount, 0, ',', '.') }} Terukur
                                    </a>
                                </td>
                                <td class="dash-date-cell">{{ $pesanan->deadline_produksi ? $pesanan->deadline_produksi->format('d M Y') : '-' }}</td>
                                <td>
                                    <span class="dash-status-pill dash-status-pill--{{ $pesanan->status_pesanan }}">
                                        {{ $pesanan->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                Belum ada data pesanan atau aktivitas produksi yang tercatat saat ini.
            </div>
        @endif
    </section>

</div>
@endsection
