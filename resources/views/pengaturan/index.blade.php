@extends('layouts.admin')

@section('title', 'Pengaturan Akun & Kontak Publik')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pengaturan.css') }}">
@endpush

@section('content')
<div class="pengaturan-page">
    <!-- Header Halaman (Seragam dengan seluruh menu operasional) -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">AKUN &amp; PORTAL PUBLIK</p>
            <h1 class="page-title">Pengaturan Akun &amp; Kontak Publik</h1>
            <p class="page-subtitle">
                Kelola profil login Anda, kata sandi, serta data kontak resmi CV Prasty Mandiri yang tampil di halaman website publik.
            </p>
        </div>

        <div class="page-actions">
            <a href="{{ route('public.home') }}" target="_blank" rel="noopener" class="pgt-btn pgt-btn--outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                </svg>
                <span>Lihat Website Publik</span>
            </a>
        </div>
    </header>

    <!-- Navigasi Tab Pengaturan -->
    <nav class="pgt-tabs" aria-label="Kategori Pengaturan">
        <a href="{{ route('pengaturan.index', ['tab' => 'profil']) }}" class="pgt-tab {{ $activeTab === 'profil' ? 'is-active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            <span>Profil &amp; Keamanan Akun</span>
        </a>

        <a href="{{ route('pengaturan.index', ['tab' => 'kontak']) }}" class="pgt-tab {{ $activeTab === 'kontak' ? 'is-active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
            </svg>
            <span>Kontak &amp; Profil Website Publik</span>
        </a>

        <a href="{{ route('pengaturan.index', ['tab' => 'konsultasi']) }}" class="pgt-tab {{ $activeTab === 'konsultasi' ? 'is-active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <span>Pesan Konsultasi Masuk</span>
            @if($konsultasiBaruCount > 0)
                <span class="pgt-tab-badge">{{ $konsultasiBaruCount }}</span>
            @endif
        </a>
    </nav>

    @if($errors->any())
        <div class="alert-banner alert-banner--error">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <strong>Perubahan belum tersimpan.</strong> Mohon periksa isian yang ditandai merah di bawah.
            </div>
        </div>
    @endif

    @if($activeTab === 'profil')
        <!-- ===== TAB 1: PROFIL & KEAMANAN AKUN ===== -->
        <section class="pgt-session-card">
            <div class="pgt-session-user">
                <div class="pgt-avatar-lg">
                    {{ strtoupper(substr($user->name ?? 'A', 0, 2)) }}
                </div>
                <div>
                    <div class="pgt-session-name-row">
                        <h2>{{ $user->name }}</h2>
                        <span class="pgt-role-pill">{{ ucfirst($user->role ?? 'admin') }}</span>
                    </div>
                    <p>{{ $user->email }} &bull; Username: <strong>{{ $user->username }}</strong></p>
                </div>
            </div>

            <div class="pgt-session-meta">
                <div>
                    <span>Zona Waktu Sistem</span>
                    <strong>{{ config('app.timezone', 'Asia/Jakarta') }} (WIB)</strong>
                </div>
                <div>
                    <span>Tanggal Aktif</span>
                    <strong>{{ now()->translatedFormat('l, d F Y') }}</strong>
                </div>
            </div>
        </section>

        <div class="pgt-grid-2">
            <!-- Kartu Perbarui Profil -->
            <section class="pgt-card">
                <div class="pgt-card-head">
                    <div>
                        <h3>Informasi Profil Akun</h3>
                        <p>Nama, username login, dan email yang digunakan pada sesi internal.</p>
                    </div>
                </div>

                <form action="{{ route('pengaturan.profil.update') }}" method="POST" class="pgt-form">
                    @csrf
                    @method('PUT')

                    <div class="pgt-field">
                        <label for="inputProfileName">Nama Lengkap <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="inputProfileName"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            maxlength="100"
                            required
                            class="@error('name') is-invalid @enderror"
                        >
                        @error('name')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="inputProfileUsername">Username Login <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="inputProfileUsername"
                            name="username"
                            value="{{ old('username', $user->username) }}"
                            maxlength="50"
                            required
                            class="@error('username') is-invalid @enderror"
                        >
                        @error('username')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="inputProfileEmail">Alamat Email <span class="pgt-req">*</span></label>
                        <input
                            type="email"
                            id="inputProfileEmail"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            maxlength="100"
                            required
                            class="@error('email') is-invalid @enderror"
                        >
                        @error('email')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="inputProfileRole">Peran Akses</label>
                        <input type="text" id="inputProfileRole" value="{{ ucfirst($user->role ?? 'admin') }}" disabled>
                        <span class="pgt-help">Peran akses akun ditetapkan oleh sistem untuk menjaga keamanan otorisasi.</span>
                    </div>

                    <div class="pgt-form-actions">
                        <button type="submit" class="pgt-btn pgt-btn--primary">Simpan Perubahan Profil</button>
                    </div>
                </form>
            </section>

            <!-- Kartu Ganti Kata Sandi -->
            <section class="pgt-card">
                <div class="pgt-card-head">
                    <div>
                        <h3>Keamanan &amp; Kata Sandi</h3>
                        <p>Gunakan kombinasi kata sandi minimal 8 karakter untuk menjaga keamanan data operasional.</p>
                    </div>
                </div>

                <form action="{{ route('pengaturan.password.update') }}" method="POST" class="pgt-form">
                    @csrf
                    @method('PUT')

                    <div class="pgt-field">
                        <label for="inputCurrentPassword">Kata Sandi Saat Ini <span class="pgt-req">*</span></label>
                        <input
                            type="password"
                            id="inputCurrentPassword"
                            name="current_password"
                            autocomplete="current-password"
                            required
                            class="@error('current_password') is-invalid @enderror"
                        >
                        @error('current_password')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="inputNewPassword">Kata Sandi Baru <span class="pgt-req">*</span></label>
                        <input
                            type="password"
                            id="inputNewPassword"
                            name="password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                            class="@error('password') is-invalid @enderror"
                        >
                        @error('password')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="inputConfirmPassword">Konfirmasi Kata Sandi Baru <span class="pgt-req">*</span></label>
                        <input
                            type="password"
                            id="inputConfirmPassword"
                            name="password_confirmation"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >
                    </div>

                    <div class="pgt-form-actions">
                        <button type="submit" class="pgt-btn pgt-btn--primary">Perbarui Kata Sandi</button>
                    </div>
                </form>
            </section>
        </div>

    @elseif($activeTab === 'kontak')
        <!-- ===== TAB 2: KONTAK & PROFIL WEBSITE PUBLIK ===== -->
        <section class="pgt-preview-strip">
            <div class="pgt-preview-item">
                <span>WHATSAPP PUBLIK AKTIF</span>
                <a href="{{ $waPreviewUrl }}" target="_blank" rel="noopener">{{ $company['whatsapp_display'] }} &#8599;</a>
            </div>
            <div class="pgt-preview-item">
                <span>EMAIL RFQ &amp; NOTIFIKASI</span>
                <a href="{{ $emailPreviewUrl }}">{{ $company['email'] }}</a>
            </div>
            <div class="pgt-preview-item">
                <span>LOKASI WORKSHOP</span>
                <strong>{{ $company['address_short'] }}</strong>
            </div>
            <div class="pgt-preview-item">
                <span>JAM OPERASIONAL</span>
                <strong>{{ $company['hours_summary'] }}</strong>
            </div>
        </section>

        <form action="{{ route('pengaturan.kontak.update') }}" method="POST" class="pgt-stack">
            @csrf
            @method('PUT')

            <!-- Bagian 1: Identitas Usaha -->
            <section class="pgt-card">
                <div class="pgt-card-head">
                    <div>
                        <h3>1. Identitas Usaha di Website Publik</h3>
                        <p>Ditampilkan pada Navbar publik, Footer, Beranda, dan halaman Hubungi Kami.</p>
                    </div>
                </div>

                <div class="pgt-form-grid-3">
                    <div class="pgt-field">
                        <label for="nama_perusahaan">Nama Perusahaan <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="nama_perusahaan"
                            name="nama_perusahaan"
                            value="{{ old('nama_perusahaan', $pengaturan->nama_perusahaan) }}"
                            maxlength="120"
                            required
                            class="@error('nama_perusahaan') is-invalid @enderror"
                        >
                        @error('nama_perusahaan')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="tagline">Tagline Singkat <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="tagline"
                            name="tagline"
                            value="{{ old('tagline', $pengaturan->tagline) }}"
                            maxlength="120"
                            required
                            class="@error('tagline') is-invalid @enderror"
                        >
                        @error('tagline')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="nama_pemilik">Nama Pemilik / Pimpinan <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="nama_pemilik"
                            name="nama_pemilik"
                            value="{{ old('nama_pemilik', $pengaturan->nama_pemilik) }}"
                            maxlength="100"
                            required
                            class="@error('nama_pemilik') is-invalid @enderror"
                        >
                        @error('nama_pemilik')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="pgt-field pgt-mt-1">
                    <label for="deskripsi_singkat">Deskripsi Singkat Usaha <span class="pgt-req">*</span></label>
                    <textarea
                        id="deskripsi_singkat"
                        name="deskripsi_singkat"
                        rows="3"
                        maxlength="600"
                        required
                        class="@error('deskripsi_singkat') is-invalid @enderror"
                    >{{ old('deskripsi_singkat', $pengaturan->deskripsi_singkat) }}</textarea>
                    @error('deskripsi_singkat')
                        <span class="pgt-error">{{ $message }}</span>
                    @enderror
                </div>
            </section>

            <!-- Bagian 2: Kontak Resmi WhatsApp & Email -->
            <section class="pgt-card">
                <div class="pgt-card-head">
                    <div>
                        <h3>2. Saluran Kontak Resmi (WhatsApp &amp; Email)</h3>
                        <p>Digunakan otomatis oleh seluruh tombol konsultasi WhatsApp, tombol RFQ Email, Footer, serta tujuan notifikasi Formulir Konsultasi.</p>
                    </div>
                </div>

                <div class="pgt-form-grid-3">
                    <div class="pgt-field">
                        <label for="no_whatsapp">Nomor WhatsApp Resmi (Angka) <span class="pgt-req">*</span></label>
                        <input
                            type="tel"
                            id="no_whatsapp"
                            name="no_whatsapp"
                            value="{{ old('no_whatsapp', $pengaturan->no_whatsapp) }}"
                            placeholder="6281227001945 atau 081227001945"
                            maxlength="15"
                            required
                            class="js-pgt-digits @error('no_whatsapp') is-invalid @enderror"
                        >
                        <span class="pgt-help">Otomatis dinormalisasi ke format <code>62...</code> untuk tautan <code>wa.me</code>.</span>
                        @error('no_whatsapp')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="whatsapp_tampil">Tampilan Nomor WhatsApp</label>
                        <input
                            type="text"
                            id="whatsapp_tampil"
                            name="whatsapp_tampil"
                            value="{{ old('whatsapp_tampil', $pengaturan->whatsapp_tampil) }}"
                            placeholder="+62 812-2700-1945"
                            maxlength="30"
                            class="@error('whatsapp_tampil') is-invalid @enderror"
                        >
                        <span class="pgt-help">Kosongkan agar diformat rapi otomatis dari nomor di samping.</span>
                        @error('whatsapp_tampil')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="email_resmi">Email Resmi Perusahaan <span class="pgt-req">*</span></label>
                        <input
                            type="email"
                            id="email_resmi"
                            name="email_resmi"
                            value="{{ old('email_resmi', $pengaturan->email_resmi) }}"
                            maxlength="120"
                            required
                            class="@error('email_resmi') is-invalid @enderror"
                        >
                        @error('email_resmi')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </section>

            <!-- Bagian 3: Alamat Workshop, Jam Operasional & Peta -->
            <section class="pgt-card">
                <div class="pgt-card-head">
                    <div>
                        <h3>3. Alamat Workshop, Jam Operasional &amp; Koordinat Peta</h3>
                        <p>Tampil pada halaman Hubungi Kami, Lacak Pesanan, Beranda, dan Footer website publik.</p>
                    </div>
                </div>

                <div class="pgt-form-grid-2">
                    <div class="pgt-field">
                        <label for="judul_alamat">Judul Lokasi Workshop <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="judul_alamat"
                            name="judul_alamat"
                            value="{{ old('judul_alamat', $pengaturan->judul_alamat) }}"
                            maxlength="120"
                            required
                            class="@error('judul_alamat') is-invalid @enderror"
                        >
                        @error('judul_alamat')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="alamat_singkat">Alamat Singkat (Kota / Kabupaten) <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="alamat_singkat"
                            name="alamat_singkat"
                            value="{{ old('alamat_singkat', $pengaturan->alamat_singkat) }}"
                            maxlength="180"
                            required
                            class="@error('alamat_singkat') is-invalid @enderror"
                        >
                        @error('alamat_singkat')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="pgt-field pgt-mt-1">
                    <label for="alamat_lengkap">Alamat Lengkap Workshop <span class="pgt-req">*</span></label>
                    <textarea
                        id="alamat_lengkap"
                        name="alamat_lengkap"
                        rows="2"
                        maxlength="400"
                        required
                        class="@error('alamat_lengkap') is-invalid @enderror"
                    >{{ old('alamat_lengkap', $pengaturan->alamat_lengkap) }}</textarea>
                    @error('alamat_lengkap')
                        <span class="pgt-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="pgt-form-grid-3 pgt-mt-1">
                    <div class="pgt-field">
                        <label for="jam_senin_jumat">Jam Operasional Senin – Jumat <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="jam_senin_jumat"
                            name="jam_senin_jumat"
                            value="{{ old('jam_senin_jumat', $pengaturan->jam_senin_jumat) }}"
                            maxlength="60"
                            required
                            class="@error('jam_senin_jumat') is-invalid @enderror"
                        >
                        @error('jam_senin_jumat')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="jam_sabtu">Jam Operasional Sabtu <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="jam_sabtu"
                            name="jam_sabtu"
                            value="{{ old('jam_sabtu', $pengaturan->jam_sabtu) }}"
                            maxlength="60"
                            required
                            class="@error('jam_sabtu') is-invalid @enderror"
                        >
                        @error('jam_sabtu')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="jam_ringkas">Ringkasan Jam Footer <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="jam_ringkas"
                            name="jam_ringkas"
                            value="{{ old('jam_ringkas', $pengaturan->jam_ringkas) }}"
                            maxlength="100"
                            required
                            class="@error('jam_ringkas') is-invalid @enderror"
                        >
                        @error('jam_ringkas')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="pgt-form-grid-3 pgt-mt-1">
                    <div class="pgt-field">
                        <label for="maps_lat">Latitude Peta <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="maps_lat"
                            name="maps_lat"
                            value="{{ old('maps_lat', $pengaturan->maps_lat) }}"
                            placeholder="-7.7524"
                            required
                            class="@error('maps_lat') is-invalid @enderror"
                        >
                        @error('maps_lat')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="maps_lng">Longitude Peta <span class="pgt-req">*</span></label>
                        <input
                            type="text"
                            id="maps_lng"
                            name="maps_lng"
                            value="{{ old('maps_lng', $pengaturan->maps_lng) }}"
                            placeholder="110.2058"
                            required
                            class="@error('maps_lng') is-invalid @enderror"
                        >
                        @error('maps_lng')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pgt-field">
                        <label for="maps_url">Tautan Google Maps <span class="pgt-req">*</span></label>
                        <input
                            type="url"
                            id="maps_url"
                            name="maps_url"
                            value="{{ old('maps_url', $pengaturan->maps_url) }}"
                            maxlength="500"
                            required
                            class="@error('maps_url') is-invalid @enderror"
                        >
                        @error('maps_url')
                            <span class="pgt-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="pgt-form-actions pgt-form-actions--between">
                    <span class="pgt-updated-note">
                        Terakhir diperbarui:
                        <strong>{{ $pengaturan->updated_at?->translatedFormat('d M Y, H:i') ?? 'Default Sistem' }} WIB</strong>
                    </span>
                    <button type="submit" class="pgt-btn pgt-btn--primary">Simpan Data Kontak Publik</button>
                </div>
            </section>
        </form>

    @else
        <!-- ===== TAB 3: PESAN KONSULTASI PUBLIK MASUK ===== -->
        <section class="pgt-card">
            <div class="pgt-card-head">
                <div>
                    <h3>Daftar Pesan Konsultasi dari Website Publik</h3>
                    <p>Permintaan penawaran &amp; konsultasi produksi yang dikirim calon klien melalui halaman Hubungi Kami.</p>
                </div>
                <a href="{{ route('public.kontak') }}" target="_blank" rel="noopener" class="pgt-btn pgt-btn--outline pgt-btn--sm">
                    Buka Halaman Hubungi Kami &#8599;
                </a>
            </div>

            @if($konsultasiList->isEmpty())
                <div class="pgt-empty">
                    Belum ada pesan konsultasi yang masuk dari website publik.
                </div>
            @else
                <div class="pgt-table-wrap">
                    <table class="pgt-table">
                        <thead>
                            <tr>
                                <th>Kode &amp; Tanggal</th>
                                <th>Pengirim &amp; Instansi</th>
                                <th>Kebutuhan &amp; Spesifikasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($konsultasiList as $item)
                                @php
                                    $clientWaDigits = \App\Models\PengaturanPerusahaan::normalizeWhatsappInternational($item->no_whatsapp);
                                    $replyText = "Halo Bapak/Ibu {$item->nama_lengkap} dari {$item->nama_instansi}, kami dari {$company['name']} menindaklanjuti permintaan konsultasi {$item->kode_konsultasi} ({$item->kategori_produk}, estimasi {$item->estimasi_jumlah} pcs).";
                                    $replyWaUrl = 'https://wa.me/' . $clientWaDigits . '?text=' . rawurlencode($replyText);
                                @endphp
                                <tr>
                                    <td>
                                        <strong class="pgt-code">{{ $item->kode_konsultasi }}</strong>
                                        <span class="pgt-cell-sub">{{ $item->created_at?->translatedFormat('d M Y, H:i') }}</span>
                                    </td>
                                    <td>
                                        <strong>{{ $item->nama_lengkap }}</strong>
                                        <span class="pgt-cell-sub">{{ $item->nama_instansi }}</span>
                                        <span class="pgt-cell-sub">{{ $item->no_whatsapp }} &bull; {{ $item->email }}</span>
                                    </td>
                                    <td>
                                        <span class="pgt-cat-pill">{{ $item->kategori_produk }} &bull; {{ number_format($item->estimasi_jumlah, 0, ',', '.') }} pcs</span>
                                        <p class="pgt-spec-text">{{ $item->pesan_spesifikasi }}</p>
                                    </td>
                                    <td>
                                        <form action="{{ route('pengaturan.konsultasi.status', $item) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <select
                                                name="status"
                                                aria-label="Ubah status konsultasi {{ $item->kode_konsultasi }}"
                                                class="pgt-status-select is-{{ $item->status }} js-auto-submit"
                                            >
                                                @foreach(\App\Models\PesanKonsultasi::STATUS_OPTIONS as $val => $label)
                                                    <option value="{{ $val }}" {{ $item->status === $val ? 'selected' : '' }}>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="pgt-row-actions">
                                            <a href="{{ $replyWaUrl }}" target="_blank" rel="noopener" class="pgt-btn pgt-btn--emerald pgt-btn--xs">
                                                Balas WA
                                            </a>
                                            <form action="{{ route('pengaturan.konsultasi.destroy', $item) }}" method="POST" class="js-confirm-delete-konsultasi" data-kode="{{ $item->kode_konsultasi }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="pgt-btn pgt-btn--danger pgt-btn--xs">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pengaturan.js') }}"></script>
@endpush
