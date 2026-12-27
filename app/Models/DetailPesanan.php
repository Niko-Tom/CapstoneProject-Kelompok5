<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanans';

    public const MIN_ORDER_PCS = 12;

    public const METODE_UKUR_OPTIONS = [
        'size_matrix' => 'Size Matrix (S–XXL / Custom)',
        'ukur_individu' => 'Pengukuran Individu',
    ];

    public const KATEGORI_JAHIT_OPTIONS = [
        'Tailoring Standar',
        'Konveksi Reguler',
        'Heavy-Duty Safety',
        'Custom Eksklusif',
    ];

    protected $fillable = [
        'pesanan_id',
        'katalog_produk_id',
        'nama_item',
        'bahan_kain',
        'kategori_jahit',
        'metode_ukur',
        'qty_s',
        'qty_m',
        'qty_l',
        'qty_xl',
        'qty_xxl',
        'qty_custom',
        'jumlah_pesanan',
        'tarif_borongan_pokok',
        'tarif_bonus_lembur',
        'catatan_item',
    ];

    protected $casts = [
        'pesanan_id' => 'integer',
        'katalog_produk_id' => 'integer',
        'qty_s' => 'integer',
        'qty_m' => 'integer',
        'qty_l' => 'integer',
        'qty_xl' => 'integer',
        'qty_xxl' => 'integer',
        'qty_custom' => 'integer',
        'jumlah_pesanan' => 'integer',
        'tarif_borongan_pokok' => 'decimal:2',
        'tarif_bonus_lembur' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $detail) {
            if ($detail->metode_ukur === 'size_matrix') {
                $matrixTotal = (int) $detail->qty_s
                    + (int) $detail->qty_m
                    + (int) $detail->qty_l
                    + (int) $detail->qty_xl
                    + (int) $detail->qty_xxl
                    + (int) $detail->qty_custom;

                if ($matrixTotal > 0) {
                    $detail->jumlah_pesanan = $matrixTotal;
                }
            }
        });
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function katalogProduk(): BelongsTo
    {
        return $this->belongsTo(KatalogProduk::class, 'katalog_produk_id');
    }

    public function getDistribusiUkuranAttribute(): array
    {
        return [
            'S' => (int) $this->qty_s,
            'M' => (int) $this->qty_m,
            'L' => (int) $this->qty_l,
            'XL' => (int) $this->qty_xl,
            'XXL' => (int) $this->qty_xxl,
            'Custom' => (int) $this->qty_custom,
        ];
    }

    public function getEstimasiUpahPokokAttribute(): float
    {
        return (float) $this->jumlah_pesanan * (float) $this->tarif_borongan_pokok;
    }

    public function getTarifBoronganFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->tarif_borongan_pokok, 0, ',', '.');
    }

    public function getTarifBonusFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->tarif_bonus_lembur, 0, ',', '.');
    }

    public function dataPengukurans(): HasMany
    {
        return $this->hasMany(DataPengukuran::class, 'detail_pesanan_id');
    }

    public function targetProduksis(): HasMany
    {
        return $this->hasMany(TargetProduksi::class, 'detail_pesanan_id');
    }

    public function getTotalDiproduksiPcsAttribute(): int
    {
        if ($this->relationLoaded('targetProduksis')) {
            return (int) $this->targetProduksis
                ->where('status_target', '!=', 'dibatalkan')
                ->sum(fn ($tp) => (int) $tp->realisasi_target_pcs + (int) $tp->pcs_tambahan_lembur);
        }

        return (int) $this->targetProduksis()
            ->where('status_target', '!=', 'dibatalkan')
            ->selectRaw('COALESCE(SUM(realisasi_target_pcs + pcs_tambahan_lembur), 0) as total')
            ->value('total');
    }

    public function getSisaKuotaPcsAttribute(): int
    {
        return max(0, (int) $this->jumlah_pesanan - $this->total_diproduksi_pcs);
    }

    /**
     * Hitung sisa kuota per divisi/bagian kerja sesuai urutan alur produksi.
     *
     * @return array<string, int>
     */
    public function sisaKuotaPerBagian(): array
    {
        $kuota = (int) $this->jumlah_pesanan;
        $realisasi = $this->realisasiPerBagian();

        $result = [];
        foreach ($realisasi as $bagian => $terpakai) {
            $result[$bagian] = max(0, $kuota - $terpakai);
        }

        return $result;
    }

    /**
     * Hitung total pcs yang sudah terealisasi per divisi/bagian kerja.
     *
     * @return array<string, int>
     */
    public function realisasiPerBagian(): array
    {
        $records = $this->relationLoaded('targetProduksis')
            ? $this->targetProduksis->where('status_target', '!=', 'dibatalkan')
            : $this->targetProduksis()->with('karyawan')->where('status_target', '!=', 'dibatalkan')->get();

        $result = [];
        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
            $result[$bagian] = (int) $records
                ->filter(fn ($tp) => $tp->karyawan?->bagian === $bagian)
                ->sum(fn ($tp) => (int) $tp->realisasi_target_pcs + (int) $tp->pcs_tambahan_lembur);
        }

        return $result;
    }
}
