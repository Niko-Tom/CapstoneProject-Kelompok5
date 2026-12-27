<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Gaji {{ $penggajian->kode_slip }} - CV Prasty Mandiri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/penggajian.css') }}">
</head>
<body class="slip-print-body">
    <div class="slip-toolbar no-print">
        <a href="{{ route('penggajian.show', $penggajian) }}" class="btn btn-outline btn-sm">&larr; Kembali ke Rincian</a>
        <button type="button" class="btn btn-primary btn-sm" id="btnPrintSlipNow">Cetak / Simpan PDF</button>
    </div>

    <main class="slip-sheet">
        <header class="slip-header">
            <div class="slip-company">
                <span class="slip-brand-badge">PM</span>
                <div>
                    <h1 class="slip-company-name">CV PRASTY MANDIRI</h1>
                    <p class="slip-company-sub">Konveksi B2B &amp; Pengadaan Seragam Instansi &bull; Kulon Progo, D.I. Yogyakarta</p>
                </div>
            </div>
            <div class="slip-doc-meta">
                <h2>SLIP GAJI KARYAWAN BORONGAN</h2>
                <p>No. Slip: <strong>{{ $penggajian->kode_slip }}</strong></p>
                <p>Tanggal: <strong>{{ $penggajian->tanggal_penggajian?->translatedFormat('d F Y') ?? '-' }}</strong></p>
            </div>
        </header>

        <section class="slip-info-grid">
            <div class="slip-info-box">
                <p><span>Nama Karyawan</span><strong>{{ $penggajian->karyawan?->nama_lengkap ?? '-' }}</strong></p>
                <p><span>ID Karyawan</span><strong>{{ $penggajian->karyawan?->nomor_identitas ?? '-' }}</strong></p>
                <p><span>Bagian / Divisi</span><strong>{{ $penggajian->karyawan?->bagian ?? '-' }} (Bobot {{ $bobotPersen ?? 100 }}%)</strong></p>
            </div>
            <div class="slip-info-box">
                <p><span>Periode Kerja</span><strong>{{ $penggajian->periode_label }}</strong></p>
                <p><span>Status Pembayaran</span><strong>{{ $penggajian->status_label }}</strong></p>
                <p><span>Metode Pembayaran</span><strong>{{ $penggajian->metode_pembayaran ?? '-' }}</strong></p>
            </div>
        </section>

        <section class="slip-section">
            <h3 class="slip-section-title">Rincian Catatan Produksi Harian</h3>
            <table class="slip-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode SPK &amp; Model Pakaian</th>
                        <th class="col-num">Normal</th>
                        <th class="col-num">Tarif Pokok</th>
                        <th class="col-num">Ekstra</th>
                        <th class="col-num">Tarif Bonus</th>
                        <th class="col-num">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penggajian->details as $det)
                        <tr>
                            <td>{{ $det->tanggal_produksi?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td><strong>{{ $det->kode_pesanan }}</strong> &mdash; {{ $det->nama_item }}</td>
                            <td class="col-num">{{ number_format($det->jumlah_pcs_target_selesai, 0, ',', '.') }} Pcs</td>
                            <td class="col-num">Rp {{ number_format((float) $det->tarif_borongan, 0, ',', '.') }}</td>
                            <td class="col-num">{{ $det->jumlah_pcs_lembur > 0 ? '+' . number_format($det->jumlah_pcs_lembur, 0, ',', '.') . ' Pcs' : '0' }}</td>
                            <td class="col-num">Rp {{ number_format((float) $det->tarif_bonus_lembur, 0, ',', '.') }}</td>
                            <td class="col-num"><strong>Rp {{ number_format((float) $det->subtotal_penghasilan, 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="slip-totals-box">
            <div class="slip-total-row">
                <span>Gaji Pokok Borongan ({{ number_format($penggajian->jumlah_pcs_target_selesai, 0, ',', '.') }} Pcs Normal)</span>
                <strong>{{ $penggajian->gaji_pokok_formatted }}</strong>
            </div>
            <div class="slip-total-row">
                <span>Bonus Ekstra / Lembur ({{ number_format($penggajian->jumlah_pcs_lembur, 0, ',', '.') }} Pcs Ekstra)</span>
                <strong>+ {{ $penggajian->bonus_lembur_formatted }}</strong>
            </div>
            @if((float) $penggajian->potongan > 0)
                <div class="slip-total-row">
                    <span>Potongan / Kasbon</span>
                    <strong>- {{ $penggajian->potongan_formatted }}</strong>
                </div>
            @endif
            <div class="slip-total-row slip-total-row--grand">
                <span>TOTAL GAJI DITERIMA (TAKE HOME PAY)</span>
                <strong>{{ $penggajian->total_penghasilan_formatted }}</strong>
            </div>
        </section>

        @if($penggajian->catatan)
            <p class="slip-note"><strong>Catatan:</strong> {{ $penggajian->catatan }}</p>
        @endif

        <footer class="slip-signatures">
            <div class="slip-sign-col">
                <p>Penerima,</p>
                <div class="slip-sign-space"></div>
                <strong>{{ $penggajian->karyawan?->nama_lengkap ?? '-' }}</strong>
                <span>{{ $penggajian->karyawan?->bagian ?? 'Karyawan' }}</span>
            </div>
            <div class="slip-sign-col">
                <p>Disetujui oleh,</p>
                <div class="slip-sign-space"></div>
                <strong>Dimas Tri Nugroho</strong>
                <span>Pemilik CV Prasty Mandiri</span>
            </div>
        </footer>
    </main>

    <script src="{{ asset('js/penggajian.js') }}"></script>
</body>
</html>
