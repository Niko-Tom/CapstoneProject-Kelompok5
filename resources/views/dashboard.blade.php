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
        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Pesanan B2B (SPK)</span>
                <div class="metric-icon metric-icon--blue">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">0</span>
                <span class="metric-unit">SPK Aktif</span>
            </div>
            <p class="metric-note">Total pesanan dalam proses pengerjaan</p>
        </article>

        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Karyawan Aktif</span>
                <div class="metric-icon metric-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ $karyawanAktif ?? 0 }}</span>
                <span class="metric-unit">Orang</span>
            </div>
            <p class="metric-note">Dari total {{ $totalKaryawan ?? 0 }} tenaga kerja terdaftar</p>
        </article>

        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Target Produksi Hari Ini</span>
                <div class="metric-icon metric-icon--amber">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">0</span>
                <span class="metric-unit">Pcs</span>
            </div>
            <p class="metric-note">Akumulasi target produksi harian</p>
        </article>

        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">AI Assistant</span>
                <div class="metric-icon metric-icon--purple">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value metric-value--purple">Siap Digunakan</span>
            </div>
            <p class="metric-note">Asisten pencarian data SPK &amp; produksi</p>
        </article>
    </section>

    <section class="panel-card">
        <h2 class="panel-title">Ringkasan Aktivitas Produksi</h2>
        <p class="panel-subtitle">Pemantauan perkembangan Surat Perintah Kerja dan realisasi jahit harian.</p>

        <div class="empty-state">
            Belum ada data pesanan atau aktivitas produksi yang tercatat saat ini.
        </div>
    </section>

</div>
@endsection
