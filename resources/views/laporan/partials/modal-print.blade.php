@php
    $previewRows = array_slice($activeReport['rows'] ?? [], 0, 4);
    $previewTab = $filters['tab'] ?? 'produksi';
    $printBaseQuery = array_filter([
        'tab' => $previewTab,
        'periode' => ($filters['periode'] ?? '') === 'all' ? 'all' : null,
        'dari' => ($filters['periode'] ?? '') === 'all' ? null : ($filters['dari'] ?? null),
        'sampai' => ($filters['periode'] ?? '') === 'all' ? null : ($filters['sampai'] ?? null),
        'q' => ($filters['q'] ?? '') !== '' ? $filters['q'] : null,
        'bagian' => ($filters['bagian'] ?? '') !== '' ? $filters['bagian'] : null,
        'status' => ($filters['status'] ?? '') !== '' ? $filters['status'] : null,
    ]);
    $cakupanFilterLabel = 'Semua Data';
    $statusLabelFilter = ($filters['status_label'] ?? '') !== '' ? $filters['status_label'] : '';
    if (($filters['bagian'] ?? '') !== '' && $statusLabelFilter !== '') {
        $cakupanFilterLabel = 'Divisi ' . $filters['bagian'] . ' • ' . $statusLabelFilter;
    } elseif (($filters['bagian'] ?? '') !== '') {
        $cakupanFilterLabel = 'Divisi ' . $filters['bagian'];
    } elseif ($statusLabelFilter !== '') {
        $cakupanFilterLabel = $statusLabelFilter;
    }
@endphp

<div class="modal-overlay" id="modalPrintLaporan" role="dialog" aria-modal="true" aria-labelledby="printLaporanTitle">
    <div class="modal-dialog modal-dialog--print">
        <div class="modal-header">
            <div>
                <h2 class="modal-title" id="printLaporanTitle">Cetak {{ $activeReport['title'] }}</h2>
                <p class="modal-subtitle">Pilih orientasi kertas A4 dan komponen dokumen sebelum mencetak atau menyimpan sebagai PDF.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal="modalPrintLaporan" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('laporan.print') }}" method="GET" target="_blank" class="modal-form" id="printLaporanForm">
            @foreach($printBaseQuery as $qKey => $qVal)
                <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
            @endforeach

            <div class="modal-body">
                <div class="print-modal-grid">
                    <!-- Kolom Kiri: Pengaturan Kertas & Opsi -->
                    <div class="print-options-col">
                        <div class="print-opt-section">
                            <p class="print-opt-label">Format Kertas</p>
                            <div class="paper-radio-grid">
                                <label class="paper-radio-card is-selected" data-paper-card="landscape">
                                    <input type="radio" name="orientasi" value="landscape" checked class="js-paper-orient">
                                    <span class="paper-radio-head">
                                        <strong>A4 Lanskap</strong>
                                        <span class="paper-radio-dot"></span>
                                    </span>
                                    <span class="paper-radio-sub">Orientasi horizontal (297 &times; 210 mm)</span>
                                </label>

                                <label class="paper-radio-card" data-paper-card="portrait">
                                    <input type="radio" name="orientasi" value="portrait" class="js-paper-orient">
                                    <span class="paper-radio-head">
                                        <strong>A4 Potret</strong>
                                        <span class="paper-radio-dot"></span>
                                    </span>
                                    <span class="paper-radio-sub">Orientasi vertikal (210 &times; 297 mm)</span>
                                </label>
                            </div>
                        </div>

                        <div class="print-opt-section">
                            <p class="print-opt-label">Cakupan Data Aktif</p>
                            <div class="scope-grid-2">
                                <div class="scope-box">
                                    <span class="scope-box-label">Periode Tanggal</span>
                                    <strong class="scope-box-val">{{ $filters['periode_label'] }}</strong>
                                </div>
                                <div class="scope-box">
                                    <span class="scope-box-label">Filter Cakupan</span>
                                    <strong class="scope-box-val">{{ $cakupanFilterLabel }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="print-opt-section">
                            <p class="print-opt-label">Opsi Isi Dokumen</p>
                            <div class="print-check-list">
                                <label class="print-check-item">
                                    <input type="hidden" name="show_detail" value="0">
                                    <input type="checkbox" name="show_detail" value="1" checked class="js-print-toggle" data-preview-target="detail">
                                    <span>Sertakan rincian kolom ekstra / detail</span>
                                </label>
                                <label class="print-check-item">
                                    <input type="hidden" name="show_total" value="0">
                                    <input type="checkbox" name="show_total" value="1" checked class="js-print-toggle" data-preview-target="total">
                                    <span>Sertakan baris ringkasan total akumulasi</span>
                                </label>
                            </div>
                        </div>

                        <div class="print-opt-section">
                            <p class="print-opt-label">Tanda Tangan &amp; Pengesahan</p>
                            <div class="print-check-list">
                                <label class="print-check-item">
                                    <input type="hidden" name="show_ttd" value="0">
                                    <input type="checkbox" name="show_ttd" value="1" checked class="js-print-toggle" data-preview-target="ttd">
                                    <span>Sertakan kolom tanda tangan (Admin &amp; Pemilik CV Prasty Mandiri)</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Pratinjau Mini Dinamis -->
                    <div class="print-preview-col">
                        <div class="preview-header-bar">
                            <span>Pratinjau Cetak</span>
                            <span id="previewOrientLabel">A4 Lanskap &bull; {{ count($activeReport['rows'] ?? []) }} Baris Data</span>
                        </div>

                        <div class="preview-stage">
                            <div class="preview-sheet is-landscape" id="previewSheetFrame">
                                <div class="preview-kop">
                                    <div class="preview-kop-left">
                                        <span class="preview-brand-box">PM</span>
                                        <div>
                                            <strong>CV PRASTY MANDIRI</strong>
                                            <span>Konveksi B2B &bull; Kulon Progo, D.I. Yogyakarta</span>
                                        </div>
                                    </div>
                                    <div class="preview-kop-right">
                                        <span>{{ now()->translatedFormat('d M Y') }}</span>
                                    </div>
                                </div>

                                <p class="preview-doc-title">{{ strtoupper($activeReport['title']) }}</p>
                                <p class="preview-doc-sub">Periode: {{ $filters['periode_label'] }}</p>

                                <table class="preview-mini-table">
                                    <thead>
                                        @if($previewTab === 'produksi')
                                            <tr>
                                                <th>No</th>
                                                <th>Karyawan</th>
                                                <th>Divisi</th>
                                                <th class="col-num">Target</th>
                                                <th class="col-num">Total</th>
                                                <th class="col-num js-preview-detail">Ekstra</th>
                                            </tr>
                                        @elseif($previewTab === 'pesanan')
                                            <tr>
                                                <th>No</th>
                                                <th>SPK</th>
                                                <th>Instansi</th>
                                                <th class="col-num">Qty</th>
                                                <th class="col-num js-preview-detail">Progres</th>
                                            </tr>
                                        @else
                                            <tr>
                                                <th>No</th>
                                                <th>Karyawan</th>
                                                <th>Divisi</th>
                                                <th class="col-num js-preview-detail">Bonus</th>
                                                <th class="col-num">Total</th>
                                            </tr>
                                        @endif
                                    </thead>
                                    <tbody>
                                        @forelse($previewRows as $pIdx => $pRow)
                                            @if($previewTab === 'produksi')
                                                <tr>
                                                    <td>0{{ $pIdx + 1 }}</td>
                                                    <td>{{ $pRow['nama_karyawan'] }}</td>
                                                    <td>{{ $pRow['bagian'] }}</td>
                                                    <td class="col-num">{{ number_format($pRow['target_pcs'], 0, ',', '.') }}</td>
                                                    <td class="col-num">{{ number_format($pRow['total_output'], 0, ',', '.') }}</td>
                                                    <td class="col-num js-preview-detail">+{{ number_format($pRow['ekstra_pcs'], 0, ',', '.') }}</td>
                                                </tr>
                                            @elseif($previewTab === 'pesanan')
                                                <tr>
                                                    <td>0{{ $pIdx + 1 }}</td>
                                                    <td>{{ $pRow['kode_pesanan'] }}</td>
                                                    <td>{{ \Illuminate\Support\Str::limit($pRow['nama_instansi'], 18) }}</td>
                                                    <td class="col-num">{{ number_format($pRow['total_qty'], 0, ',', '.') }}</td>
                                                    <td class="col-num js-preview-detail">{{ $pRow['progres_persen'] }}%</td>
                                                </tr>
                                            @else
                                                <tr>
                                                    <td>0{{ $pIdx + 1 }}</td>
                                                    <td>{{ $pRow['nama_karyawan'] }}</td>
                                                    <td>{{ $pRow['bagian'] }}</td>
                                                    <td class="col-num js-preview-detail">Rp {{ number_format($pRow['bonus_lembur'], 0, ',', '.') }}</td>
                                                    <td class="col-num">Rp {{ number_format($pRow['total_penghasilan'], 0, ',', '.') }}</td>
                                                </tr>
                                            @endif
                                        @empty
                                            <tr>
                                                <td colspan="6" class="preview-empty-cell">Belum ada baris data pada filter ini</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    @if(! empty($previewRows))
                                        <tfoot id="previewTotalRow">
                                            @if($previewTab === 'produksi')
                                                <tr>
                                                    <td colspan="3"><strong>TOTAL AKUMULASI</strong></td>
                                                    <td class="col-num"><strong>{{ number_format($totals['total_target'] ?? 0, 0, ',', '.') }}</strong></td>
                                                    <td class="col-num"><strong>{{ number_format($totals['total_output'] ?? 0, 0, ',', '.') }}</strong></td>
                                                    <td class="col-num js-preview-detail"><strong>+{{ number_format($totals['total_ekstra'] ?? 0, 0, ',', '.') }}</strong></td>
                                                </tr>
                                            @elseif($previewTab === 'pesanan')
                                                <tr>
                                                    <td colspan="3"><strong>TOTAL ({{ $totals['total_pesanan'] ?? 0 }} SPK)</strong></td>
                                                    <td class="col-num"><strong>{{ number_format($totals['total_qty'] ?? 0, 0, ',', '.') }}</strong></td>
                                                    <td class="col-num js-preview-detail"><strong>{{ $totals['avg_progres'] ?? 0 }}%</strong></td>
                                                </tr>
                                            @else
                                                <tr>
                                                    <td colspan="3"><strong>TOTAL ({{ $totals['total_slip'] ?? 0 }} Slip)</strong></td>
                                                    <td class="col-num js-preview-detail"><strong>Rp {{ number_format((float) ($totals['total_bonus'] ?? 0), 0, ',', '.') }}</strong></td>
                                                    <td class="col-num"><strong>Rp {{ number_format((float) ($totals['total_penghasilan'] ?? 0), 0, ',', '.') }}</strong></td>
                                                </tr>
                                            @endif
                                        </tfoot>
                                    @endif
                                </table>

                                <div class="preview-sign-grid" id="previewSignBlock">
                                    <div>
                                        <span>Dibuat oleh,</span>
                                        <div class="preview-sign-line"></div>
                                        <strong>{{ $userName ?? 'Admin' }}</strong>
                                    </div>
                                    <div>
                                        <span>Disetujui oleh,</span>
                                        <div class="preview-sign-line"></div>
                                        <strong>Dimas Tri Nugroho</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="preview-caption" id="previewBottomCaption">Pratinjau A4 Lanskap &bull; Dokumen resmi siap cetak / Simpan PDF</p>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <span class="modal-footer-note">Format: Dokumen A4 resmi siap cetak &amp; simpan PDF</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalPrintLaporan">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        <span>Cetak Laporan (PDF)</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
