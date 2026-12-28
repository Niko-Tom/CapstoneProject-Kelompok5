<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $report['title'] }} - CV Prasty Mandiri</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/laporan.css') }}">
</head>
<body class="print-doc-body">
@php
    $tab = $filters['tab'] ?? 'produksi';
    $rows = $report['rows'] ?? [];
    $totals = $report['totals'] ?? [];
    $sheetClass = $orientasi === 'portrait' ? 'print-sheet--portrait' : 'print-sheet--landscape';
@endphp

    <div class="print-toolbar no-print">
        <a href="{{ route('laporan.index', ['tab' => $tab]) }}" class="btn btn-outline btn-sm">&larr; Kembali ke Laporan</a>
        <div class="print-toolbar-right">
            <span class="orient-badge">{{ $orientasi === 'portrait' ? 'A4 Potret (210 × 297 mm)' : 'A4 Lanskap (297 × 210 mm)' }}</span>
            <button type="button" class="btn btn-primary btn-sm" id="btnTriggerPrintDoc">Cetak / Simpan PDF</button>
        </div>
    </div>

    <main class="print-sheet {{ $sheetClass }}">
        <header class="print-kop">
            <div class="print-kop-brand">
                <span class="print-brand-badge">PM</span>
                <div>
                    <h1 class="print-company-name">CV PRASTY MANDIRI</h1>
                    <p class="print-company-sub">Konveksi B2B &amp; Pengadaan Seragam Instansi</p>
                    <p class="print-company-addr">Jl. Werkudara No. 3 RT 062/022, Jatisarono, Nanggulan, Kab. Kulon Progo, D.I. Yogyakarta</p>
                </div>
            </div>
            <div class="print-doc-meta">
                <p>No. Dokumen: <strong>{{ $docNumber }}</strong></p>
                <p>Dicetak: <strong>{{ $printedAt }}</strong></p>
                <p>Periode: <strong>{{ $filters['periode_label'] }}</strong></p>
            </div>
        </header>

        <section class="print-title-block">
            <h2>{{ strtoupper($report['title']) }}</h2>
            <p>
                Cakupan: Periode {{ $filters['periode_label'] }}
                @if(($filters['bagian'] ?? '') !== '')
                    &bull; Divisi {{ $filters['bagian'] }}
                @endif
                @if(($filters['status_label'] ?? '') !== '')
                    &bull; Status {{ $filters['status_label'] }}
                @endif
                &bull; Total {{ count($rows) }} baris data
            </p>
        </section>

        @if($tab === 'produksi')
            <table class="print-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th>Nama Karyawan</th>
                        <th>Divisi</th>
                        @if($showDetail)
                            <th>SPK Terkait</th>
                            <th class="col-num">Hari</th>
                        @endif
                        <th class="col-num">Target</th>
                        <th class="col-num">Normal</th>
                        @if($showDetail)
                            <th class="col-num">Lembur</th>
                        @endif
                        <th class="col-num">Total Output</th>
                        <th class="col-num">Capaian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $idx => $item)
                        <tr>
                            <td class="col-no">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <strong>{{ $item['nama_karyawan'] }}</strong>
                                <span class="print-sub-code">{{ $item['nomor_identitas'] }}</span>
                            </td>
                            <td>{{ $item['bagian'] }}</td>
                            @if($showDetail)
                                <td>{{ $item['spk_summary'] }}</td>
                                <td class="col-num">{{ $item['hari_kerja'] }}</td>
                            @endif
                            <td class="col-num">{{ number_format($item['target_pcs'], 0, ',', '.') }} Pcs</td>
                            <td class="col-num">{{ number_format($item['normal_pcs'], 0, ',', '.') }} Pcs</td>
                            @if($showDetail)
                                <td class="col-num">{{ $item['ekstra_pcs'] > 0 ? '+' . number_format($item['ekstra_pcs'], 0, ',', '.') . ' Pcs' : '0' }}</td>
                            @endif
                            <td class="col-num"><strong>{{ number_format($item['total_output'], 0, ',', '.') }} Pcs</strong></td>
                            <td class="col-num">{{ number_format($item['persentase'], 1, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showDetail ? 10 : 7 }}" class="print-empty">Tidak ada data produksi pada periode yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($showTotal && ! empty($rows))
                    <tfoot>
                        <tr>
                            <td colspan="{{ $showDetail ? 5 : 3 }}"><strong>TOTAL AKUMULASI ({{ $totals['total_karyawan'] ?? 0 }} Karyawan)</strong></td>
                            <td class="col-num"><strong>{{ number_format($totals['total_target'] ?? 0, 0, ',', '.') }} Pcs</strong></td>
                            <td class="col-num"><strong>{{ number_format($totals['total_normal'] ?? 0, 0, ',', '.') }} Pcs</strong></td>
                            @if($showDetail)
                                <td class="col-num"><strong>+{{ number_format($totals['total_ekstra'] ?? 0, 0, ',', '.') }} Pcs</strong></td>
                            @endif
                            <td class="col-num"><strong>{{ number_format($totals['total_output'] ?? 0, 0, ',', '.') }} Pcs</strong></td>
                            <td class="col-num"><strong>{{ number_format($totals['persentase'] ?? 0, 1, ',', '.') }}%</strong></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @elseif($tab === 'pesanan')
            <table class="print-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th>Kode SPK</th>
                        <th>Pelanggan / Instansi</th>
                        @if($showDetail)
                            <th>Rincian Item</th>
                            <th class="col-num">Ukuran</th>
                        @endif
                        <th class="col-num">Total Qty</th>
                        <th class="col-num">Progres</th>
                        @if($showDetail)
                            <th class="col-num">Est. Borongan</th>
                        @endif
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $idx => $item)
                        <tr>
                            <td class="col-no">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <strong>{{ $item['kode_pesanan'] }}</strong>
                                <span class="print-sub-code">Tenggat: {{ $item['deadline_label'] }}</span>
                            </td>
                            <td>{{ $item['nama_instansi'] }}</td>
                            @if($showDetail)
                                <td>{{ $item['ringkasan_item'] }}</td>
                                <td class="col-num">{{ number_format($item['jumlah_pengukuran'], 0, ',', '.') }} org</td>
                            @endif
                            <td class="col-num"><strong>{{ number_format($item['total_qty'], 0, ',', '.') }} Pcs</strong></td>
                            <td class="col-num">{{ $item['progres_persen'] }}%</td>
                            @if($showDetail)
                                <td class="col-num">Rp {{ number_format($item['estimasi_borongan'], 0, ',', '.') }}</td>
                            @endif
                            <td>{{ $item['status_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showDetail ? 9 : 6 }}" class="print-empty">Tidak ada data pesanan B2B pada periode yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($showTotal && ! empty($rows))
                    <tfoot>
                        <tr>
                            <td colspan="{{ $showDetail ? 5 : 3 }}"><strong>TOTAL AKUMULASI ({{ $totals['total_pesanan'] ?? 0 }} SPK)</strong></td>
                            <td class="col-num"><strong>{{ number_format($totals['total_qty'] ?? 0, 0, ',', '.') }} Pcs</strong></td>
                            <td class="col-num"><strong>{{ number_format($totals['avg_progres'] ?? 0, 1, ',', '.') }}%</strong></td>
                            @if($showDetail)
                                <td class="col-num"><strong>Rp {{ number_format((float) ($totals['total_estimasi_borongan'] ?? 0), 0, ',', '.') }}</strong></td>
                            @endif
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @else
            <table class="print-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th>Kode Slip</th>
                        <th>Nama Karyawan</th>
                        <th>Divisi</th>
                        @if($showDetail)
                            <th>Periode Kerja</th>
                            <th class="col-num">Output</th>
                        @endif
                        <th class="col-num">Gaji Pokok</th>
                        @if($showDetail)
                            <th class="col-num">Bonus Lembur</th>
                            <th class="col-num">Potongan</th>
                        @endif
                        <th class="col-num">Total Diterima</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $idx => $item)
                        <tr>
                            <td class="col-no">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                            <td><strong>{{ $item['kode_slip'] }}</strong></td>
                            <td>
                                <strong>{{ $item['nama_karyawan'] }}</strong>
                                <span class="print-sub-code">{{ $item['nomor_identitas'] }}</span>
                            </td>
                            <td>{{ $item['bagian'] }} ({{ $item['bobot_label'] }}%)</td>
                            @if($showDetail)
                                <td>{{ $item['periode_label'] }}</td>
                                <td class="col-num">{{ number_format($item['total_pcs'], 0, ',', '.') }} Pcs</td>
                            @endif
                            <td class="col-num">Rp {{ number_format($item['gaji_pokok'], 0, ',', '.') }}</td>
                            @if($showDetail)
                                <td class="col-num">Rp {{ number_format($item['bonus_lembur'], 0, ',', '.') }}</td>
                                <td class="col-num">Rp {{ number_format($item['potongan'], 0, ',', '.') }}</td>
                            @endif
                            <td class="col-num"><strong>Rp {{ number_format($item['total_penghasilan'], 0, ',', '.') }}</strong></td>
                            <td>{{ $item['status_label'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showDetail ? 11 : 7 }}" class="print-empty">Tidak ada data slip penggajian pada periode yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($showTotal && ! empty($rows))
                    <tfoot>
                        <tr>
                            <td colspan="{{ $showDetail ? 5 : 4 }}"><strong>TOTAL AKUMULASI ({{ $totals['total_slip'] ?? 0 }} Slip)</strong></td>
                            @if($showDetail)
                                <td class="col-num"><strong>{{ number_format($totals['total_pcs'] ?? 0, 0, ',', '.') }} Pcs</strong></td>
                            @endif
                            <td class="col-num"><strong>Rp {{ number_format((float) ($totals['total_gaji_pokok'] ?? 0), 0, ',', '.') }}</strong></td>
                            @if($showDetail)
                                <td class="col-num"><strong>Rp {{ number_format((float) ($totals['total_bonus'] ?? 0), 0, ',', '.') }}</strong></td>
                                <td class="col-num"><strong>Rp {{ number_format((float) ($totals['total_potongan'] ?? 0), 0, ',', '.') }}</strong></td>
                            @endif
                            <td class="col-num"><strong>Rp {{ number_format((float) ($totals['total_penghasilan'] ?? 0), 0, ',', '.') }}</strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @endif

        @if($showTtd)
            <footer class="print-signatures">
                <div class="print-sign-col">
                    <p>Dibuat oleh,</p>
                    <div class="print-sign-space"></div>
                    <strong>{{ $userName }}</strong>
                    <span>{{ $userRole }} CV Prasty Mandiri</span>
                </div>
                <div class="print-sign-col">
                    <p>Disetujui oleh,</p>
                    <div class="print-sign-space"></div>
                    <strong>Dimas Tri Nugroho</strong>
                    <span>Pemilik CV Prasty Mandiri</span>
                </div>
            </footer>
        @endif
    </main>

    <script src="{{ asset('js/laporan.js') }}"></script>
</body>
</html>
