<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanans';

    public const STATUS_OPTIONS = [
        'pending' => 'Menunggu Produksi',
        'dalam_proses' => 'Dalam Proses Jahit',
        'selesai' => 'Selesai',
        'dikirim' => 'Dikirim',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const TAHAP_PRODUKSI_OPTIONS = [
        'menunggu_ukur' => 'Menunggu Pengukuran',
        'potong_kain' => 'Potong Kain (Cutting)',
        'jahit_perakitan' => 'Jahit & Perakitan',
        'finishing_qc' => 'Finishing & QC',
        'siap_kirim' => 'Siap Kirim',
        'terkirim' => 'Terkirim',
    ];

    public const METODE_PENYERAHAN_OPTIONS = [
        'kirim_instansi' => 'Kirim Instansi (Ekspedisi Logistik)',
        'ambil_workshop' => 'Ambil di Workshop (Mandiri)',
    ];

    protected $fillable = [
        'kode_pesanan',
        'pelanggan_id',
        'tanggal_pesanan',
        'deadline_produksi',
        'metode_penyerahan',
        'alamat_pengiriman',
        'status_pesanan',
        'tahap_produksi',
        'progres_persen',
        'catatan',
        'catatan_revisi',
        'created_by',
    ];

    protected $casts = [
        'pelanggan_id' => 'integer',
        'tanggal_pesanan' => 'date',
        'deadline_produksi' => 'date',
        'progres_persen' => 'integer',
        'created_by' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $pesanan) {
            if (empty($pesanan->kode_pesanan)) {
                $pesanan->kode_pesanan = self::generateNextCode();
            }
        });
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function detailPesanans(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }

    public function detailPesanan(): HasMany
    {
        return $this->detailPesanans();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if ($status && array_key_exists($status, self::STATUS_OPTIONS)) {
            return $query->where('status_pesanan', $status);
        }

        return $query;
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status_pesanan', ['pending', 'dalam_proses']);
    }

    public function scopeDeadlineMingguIni(Builder $query): Builder
    {
        return $query->aktif()
            ->whereBetween('deadline_produksi', [
                now()->startOfDay()->toDateString(),
                now()->addDays(7)->endOfDay()->toDateString(),
            ]);
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $term = trim((string) $keyword);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('kode_pesanan', 'like', "%{$term}%")
                ->orWhere('catatan', 'like', "%{$term}%")
                ->orWhereHas('pelanggan', function (Builder $pelangganQuery) use ($term) {
                    $pelangganQuery->where('nama_instansi', 'like', "%{$term}%")
                        ->orWhere('nama_kontak_person', 'like', "%{$term}%")
                        ->orWhere('kode_instansi', 'like', "%{$term}%");
                })
                ->orWhereHas('detailPesanans', function (Builder $detailQuery) use ($term) {
                    $detailQuery->where('nama_item', 'like', "%{$term}%")
                        ->orWhere('bahan_kain', 'like', "%{$term}%");
                });
        });
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_OPTIONS[$this->status_pesanan] ?? $this->status_pesanan;
    }

    public function getTahapLabelAttribute(): string
    {
        return self::TAHAP_PRODUKSI_OPTIONS[$this->tahap_produksi] ?? $this->tahap_produksi;
    }

    public function getMetodePenyerahanLabelAttribute(): string
    {
        return self::METODE_PENYERAHAN_OPTIONS[$this->metode_penyerahan] ?? $this->metode_penyerahan;
    }

    public function getTotalQtyAttribute(): int
    {
        if ($this->relationLoaded('detailPesanans')) {
            return (int) $this->detailPesanans->sum('jumlah_pesanan');
        }

        return (int) $this->detailPesanans()->sum('jumlah_pesanan');
    }

    public function getTotalItemAttribute(): int
    {
        if ($this->relationLoaded('detailPesanans')) {
            return $this->detailPesanans->count();
        }

        return $this->detailPesanans()->count();
    }

    public function getLeadTimeHariAttribute(): int
    {
        if (! $this->tanggal_pesanan || ! $this->deadline_produksi) {
            return 0;
        }

        return max(0, (int) $this->tanggal_pesanan->diffInDays($this->deadline_produksi, false));
    }

    public function getSisaHariDeadlineAttribute(): int
    {
        if (! $this->deadline_produksi) {
            return 0;
        }

        return (int) now()->startOfDay()->diffInDays($this->deadline_produksi->startOfDay(), false);
    }

    public static function generateNextCode(?int $year = null): string
    {
        $targetYear = $year ?? (int) now()->format('Y');
        $prefix = "SPK-{$targetYear}-";

        $latestCodes = self::query()
            ->where('kode_pesanan', 'like', $prefix . '%')
            ->pluck('kode_pesanan');

        $maxNumber = 0;
        foreach ($latestCodes as $code) {
            if (preg_match('/^SPK-\d{4}-(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Sinkronkan progres_persen & tahap_produksi pesanan dari realisasi TargetProduksi.
     */
    public function syncProductionProgress(): void
    {
        if ($this->status_pesanan === 'dibatalkan') {
            return;
        }

        $totalQty = (int) $this->detailPesanans()->sum('jumlah_pesanan');
        if ($totalQty <= 0) {
            return;
        }

        $records = TargetProduksi::query()
            ->with('karyawan:id,bagian')
            ->aktif()
            ->pesanan((string) $this->id)
            ->get();

        if ($records->isEmpty()) {
            return;
        }

        $divisiDone = [];
        $divisiPct = [];
        foreach (array_keys(Karyawan::BAGIAN_OPTIONS) as $bagian) {
            $done = (int) $records
                ->filter(fn (TargetProduksi $tp) => $tp->karyawan?->bagian === $bagian)
                ->sum(fn (TargetProduksi $tp) => $tp->total_hasil_pcs);
            $divisiDone[$bagian] = $done;
            $divisiPct[$bagian] = min(100, (int) round(($done / $totalQty) * 100));
        }

        $avgPct = (int) round(array_sum($divisiPct) / count($divisiPct));

        if ($this->status_pesanan === 'dikirim') {
            $tahap = 'terkirim';
        } elseif ($avgPct >= 100) {
            $tahap = 'siap_kirim';
        } elseif (($divisiDone['Finishing'] ?? 0) > 0 || ($divisiDone['Tukang Press'] ?? 0) > 0) {
            $tahap = 'finishing_qc';
        } elseif (($divisiDone['Penjahit'] ?? 0) > 0) {
            $tahap = 'jahit_perakitan';
        } elseif (($divisiDone['Cutting'] ?? 0) > 0 || ($divisiDone['Bordir'] ?? 0) > 0) {
            $tahap = 'potong_kain';
        } else {
            $tahap = $this->tahap_produksi ?: 'menunggu_ukur';
        }

        $updates = [
            'progres_persen' => $avgPct,
            'tahap_produksi' => $tahap,
        ];

        if ($this->status_pesanan === 'pending' && array_sum($divisiDone) > 0) {
            $updates['status_pesanan'] = 'dalam_proses';
        }

        $this->updateQuietly($updates);
    }
}
