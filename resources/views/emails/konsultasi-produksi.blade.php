<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konsultasi Produksi {{ $konsultasi->kode_konsultasi }}</title>
</head>
<body>
    <h2>Permintaan Konsultasi Produksi Baru</h2>
    <p>Kode Referensi: <strong>{{ $konsultasi->kode_konsultasi }}</strong></p>

    <table cellpadding="6" cellspacing="0" border="1">
        <tr>
            <td><strong>Nama Lengkap</strong></td>
            <td>{{ $konsultasi->nama_lengkap }}</td>
        </tr>
        <tr>
            <td><strong>Perusahaan / Instansi</strong></td>
            <td>{{ $konsultasi->nama_instansi }}</td>
        </tr>
        <tr>
            <td><strong>Nomor WhatsApp</strong></td>
            <td>{{ $konsultasi->no_whatsapp }}</td>
        </tr>
        <tr>
            <td><strong>Email</strong></td>
            <td>{{ $konsultasi->email }}</td>
        </tr>
        <tr>
            <td><strong>Jenis Kebutuhan Garmen</strong></td>
            <td>{{ $konsultasi->kategori_produk }}</td>
        </tr>
        <tr>
            <td><strong>Estimasi Jumlah</strong></td>
            <td>{{ number_format($konsultasi->estimasi_jumlah, 0, ',', '.') }} pcs</td>
        </tr>
    </table>

    <h3>Pesan &amp; Rincian Spesifikasi</h3>
    <p>{{ $konsultasi->pesan_spesifikasi }}</p>
</body>
</html>
