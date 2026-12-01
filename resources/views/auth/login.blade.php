<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Sistem Informasi - CV Prasty Mandiri</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body class="auth-page">

    <main class="auth-wrapper">
        <div class="auth-card">

            <!-- Panel Kiri: Formulir Login -->
            <section class="auth-form-panel">
                <div>
                    <div class="auth-brand">
                        <div class="auth-brand-logo">
                            <span class="auth-brand-oval">PM</span>
                        </div>
                        <div>
                            <h2 class="auth-brand-name">CV PRASTY MANDIRI</h2>
                            <p class="auth-brand-sub">Enterprise Management Portal</p>
                        </div>
                    </div>

                    <div class="auth-header">
                        <h1 class="auth-title">Masuk ke Sistem Informasi</h1>
                        <p class="auth-subtitle">CV Prasty Mandiri — Sistem Informasi Produksi &amp; Penggajian</p>
                    </div>

                    @if(session('success'))
                        <div class="auth-alert auth-alert--success">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if(session('info'))
                        <div class="auth-alert auth-alert--info">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ session('info') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="auth-alert auth-alert--error">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('login.post') }}" method="POST" class="auth-form">
                        @csrf

                        <div class="form-group">
                            <div class="form-label-row">
                                <label for="login" class="form-label">Email atau Nama Pengguna</label>
                            </div>
                            <div class="input-wrapper">
                                <span class="input-icon">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    id="login"
                                    name="login"
                                    value="{{ old('login') }}"
                                    required
                                    autofocus
                                    placeholder="admin@prastymandiri.com"
                                    class="form-input"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-label-row">
                                <label for="password" class="form-label">Kata Sandi</label>
                                <a href="#" id="forgotPasswordLink" class="form-link">Lupa kata sandi?</a>
                            </div>
                            <div class="input-wrapper">
                                <span class="input-icon">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </span>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    required
                                    placeholder="••••••••••••"
                                    class="form-input"
                                >
                                <button
                                    type="button"
                                    id="togglePasswordBtn"
                                    class="password-toggle"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                >
                                    <svg id="eyeIcon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-checkbox-row">
                            <input type="checkbox" id="remember" name="remember" class="form-checkbox">
                            <label for="remember" class="form-checkbox-label">Ingat sesi saya di perangkat ini</label>
                        </div>

                        <button type="submit" class="btn-submit">
                            <span>Masuk ke Dashboard Operasional</span>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </button>
                    </form>
                </div>

                <div class="auth-security">
                    <div class="auth-security-line">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>Koneksi terenkripsi SSL 256-bit • Akses terbatas staf &amp; admin CV Prasty Mandiri</span>
                    </div>
                    <span class="auth-iso-badge">ISO 27001 Enforced</span>
                </div>
            </section>

            <!-- Panel Kanan: Ringkasan Platform -->
            <aside class="auth-info-panel">
                <div class="auth-info-content">
                    <div class="status-pill">
                        <span class="status-dot"></span>
                        <span>Sistem Aktif • Terhubung</span>
                    </div>

                    <h2 class="info-heading">
                        Sistem Informasi Manajemen Produksi, Penggajian &amp; Data Pengukuran Terintegrasi
                    </h2>
                    <p class="info-desc">
                        Platform tata kelola manufaktur konveksi terpadu untuk monitoring lini kerja pesanan bertingkat, verifikasi performa tukang jahit, dan akurasi kompensasi upah.
                    </p>

                    <div class="feature-list">
                        <div class="feature-card">
                            <div class="feature-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="feature-title">1. Manajemen Pesanan &amp; SPK Konveksi B2B</h3>
                                <p class="feature-text">Pelacakan alur kerja bertingkat cutting, sewing, packing dengan penomoran SPK terstandarisasi.</p>
                            </div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="feature-title">2. Pencatatan Produksi Harian &amp; Payroll Terverifikasi</h3>
                                <p class="feature-text">Rekapitulasi target harian borongan terintegrasi ke slip penggajian secara transparan.</p>
                            </div>
                        </div>

                        <div class="feature-card">
                            <div class="feature-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="feature-title">3. Asistensi Cerdas AI Assistant Berbasis Data Riil</h3>
                                <p class="feature-text">Analisis pengukuran pakaian, monitoring progres pesanan, dan insight operasional konveksi real-time.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="auth-info-footer">
                    <span>Arsitektur Produksi B2B</span>
                    <span class="version-pill">Versi 1.0 (Laravel 12 / PHP 8.2)</span>
                </div>
            </aside>

        </div>

        <footer class="auth-copyright">
            &copy; {{ date('Y') }} CV Prasty Mandiri. Hak Cipta Dilindungi Undang-Undang.
        </footer>
    </main>

    <script src="{{ asset('js/auth.js') }}"></script>
</body>
</html>
