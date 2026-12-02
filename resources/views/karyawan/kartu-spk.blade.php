<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu SPK Operator - {{ $karyawan->nomor_identitas }} {{ $karyawan->nama_lengkap }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/kartu-spk.css') }}">
</head>
<body class="spk-body">

    <div class="spk-toolbar">
        <span class="spk-toolbar-info">Pratinjau Cetak Kartu Kerja / Surat Perintah Kerja (A4)</span>
        <div class="spk-toolbar-actions">
            <a href="{{ route('karyawan.index') }}" class="spk-btn spk-btn--outline">
                &larr; Kembali ke Karyawan
            </a>
            <button type="button" id="btnPrintKartuSpk" class="spk-btn spk-btn--primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <main class="spk-sheet">
        <div>
            <!-- Kop Perusahaan -->
            <header class="spk-header">
                <div class="spk-company">
                    <div class="spk-logo-oval">PM</div>
                    <div>
                        <h1 class="spk-company-name">CV PRASTY MANDIRI</h1>
                        <p class="spk-company-sub">Konveksi B2B &amp; Manufaktur Seragam Instansi</p>
                        <p class="spk-company-addr">Kabupaten Kulon Progo, Daerah Istimewa Yogyakarta</p>
                    </div>
                </div>

                <div class="spk-doc-box">
                    <h2 class="spk-doc-title">Kartu Kerja / SPK Operator</h2>
                    <p class="spk-doc-num">No: {{ $nomorDokumen }}</p>
                    <p class="spk-doc-date">Tanggal Cetak: {{ $tanggalCetak }}</p>
                </div>
            </header>

            <!-- Identitas Karyawan -->
            <h3 class="spk-section-title">A. Identitas Operator &amp; Penugasan Stasiun Kerja</h3>
            <div class="spk-identity-grid">
                <div class="spk-id-row">
                    <span class="spk-id-label">ID Karyawan</span>
                    <span>:</span>
                    <span class="spk-id-val">{{ $karyawan->nomor_identitas }}</span>
                </div>
                <div class="spk-id-row">
                    <span class="spk-id-label">Tanggal Bergabung</span>
                    <span>:</span>
                    <span class="spk-id-val">{{ $karyawan->tanggal_masuk?->translatedFormat('d F Y') }}</span>
                </div>
                <div class="spk-id-row">
                    <span class="spk-id-label">Nama Lengkap</span>
                    <span>:</span>
                    <span class="spk-id-val">{{ $karyawan->nama_lengkap }}</span>
                </div>
                <div class="spk-id-row">
                    <span class="spk-id-label">Nomor Telepon / WA</span>
                    <span>:</span>
                    <span class="spk-id-val">{{ $karyawan->no_hp }}</span>
                </div>
                <div class="spk-id-row">
                    <span class="spk-id-label">Bagian / Divisi</span>
                    <span>:</span>
                    <span class="spk-id-val">{{ $karyawan->bagian }} ({{ $karyawan->sub_divisi }})</span>
                </div>
                <div class="spk-id-row">
                    <span class="spk-id-label">Status Kepegawaian</span>
                    <span>:</span>
                    <span>
                        <span class="spk-status-tag {{ $karyawan->is_aktif ? 'spk-status-tag--aktif' : 'spk-status-tag--nonaktif' }}">
                            {{ $karyawan->is_aktif ? 'AKTIF BEKERJA' : 'NON-AKTIF' }}
                        </span>
                    </span>
                </div>
            </div>

            <div class="spk-note-box">
                <strong>Catatan Penugasan / Keahlian Mesin:</strong>
                {{ $karyawan->catatan_khusus ?: 'Standar penugasan divisi produksi CV Prasty Mandiri.' }}
            </div>

            <!-- Lembar Target & Realisasi SPK Harian -->
            <h3 class="spk-section-title">B. Lembar Pencatatan Target &amp; Realisasi Produksi Harian (SPK)</h3>
            <table class="spk-table">
                <thead>
                    <tr>
                        <th class="spk-col-no">No</th>
                        <th class="spk-col-tgl">Tanggal</th>
                        <th class="spk-col-kode">Kode SPK / Order</th>
                        <th>Nama Produk &amp; Keterangan Item</th>
                        <th class="spk-col-target">Target (Pcs)</th>
                        <th class="spk-col-selesai">Selesai (Pcs)</th>
                        <th class="spk-col-lembur">Lembur (Pcs)</th>
                        <th class="spk-col-qc">Paraf QC</th>
                    </tr>
                </thead>
                <tbody>
                    @for($i = 1; $i <= 10; $i++)
                        <tr>
                            <td class="col-center">{{ $i }}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="spk-total-label">TOTAL AKUMULASI PERIODE</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Ketentuan Penggajian -->
            <div class="spk-rules">
                <strong>Ketentuan Pencatatan Produksi &amp; Penggajian Borongan CV Prasty Mandiri:</strong>
                <ul>
                    <li>Perhitungan gaji pokok borongan dihitung berdasarkan jumlah potongan (<strong>Pcs</strong>) yang benar-benar selesai dan lulus pemeriksaan kualitas (QC).</li>
                    <li><strong>Gaji Pokok</strong> = Jumlah Pcs Target Selesai &times; Tarif Borongan Pokok; <strong>Bonus Lembur</strong> = Jumlah Pcs Tambahan Lembur &times; Tarif Bonus Lembur.</li>
                    <li>Kartu SPK ini wajib diserahkan kepada Admin Produksi pada akhir periode untuk verifikasi input sistem dan penerbitan slip gaji resmi.</li>
                </ul>
            </div>

            <!-- Tanda Tangan -->
            <div class="spk-signatures">
                <div>
                    <p class="spk-sign-role">Operator / Penjahit,</p>
                    <div class="spk-sign-space"></div>
                    <p class="spk-sign-name">{{ $karyawan->nama_lengkap }}</p>
                    <p class="spk-sign-sub">{{ $karyawan->nomor_identitas }}</p>
                </div>
                <div>
                    <p class="spk-sign-role">Admin Produksi / QC,</p>
                    <div class="spk-sign-space"></div>
                    <p class="spk-sign-name">{{ Auth::user()->name ?? 'Admin Produksi' }}</p>
                    <p class="spk-sign-sub">Verifikasi Hasil Jahit</p>
                </div>
                <div>
                    <p class="spk-sign-role">Mengetahui, Pemilik Usaha</p>
                    <div class="spk-sign-space"></div>
                    <p class="spk-sign-name spk-sign-blank"><span>(</span><span>)</span></p>
                    <p class="spk-sign-sub">Owner CV Prasty Mandiri</p>
                </div>
            </div>
        </div>

        <footer class="spk-footer-note">
            <span>Dokumen Operasional Internal — CV Prasty Mandiri</span>
            <span>Dicetak melalui Sistem Informasi Manajemen Produksi &amp; Penggajian</span>
        </footer>
    </main>

    <script src="{{ asset('js/kartu-spk.js') }}"></script>
</body>
</html>
