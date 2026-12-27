<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TargetProduksi extends Model
{
    protected $table = 'target_produksis';

    public const STATUS_OPTIONS = [
        'berjalan' => 'Menunggu Realisasi',
        'kurang_dari_target' => 'Kurang dari Target',
        'tercapai' => 'Tercapai',
        'melebihi_target' => 'Melebihi Target',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = [
        'kode_produksi',
        'karyawan_id',
        'detail_pesanan_id',
        'tanggal_produksi',
        'target_pcs',
        'realisasi_target_pcs',
        'pcs_tambahan_lembur',
        'status_target',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'karyawan_id' => 'integer',
        'detail_pesanan_id' => 'integer',
        'tanggal_produksi' => 'date',
        'target_pcs' => 'integer',
        'realisasi_target_pcs' => 'integer',
        'pcs_tambahan_lembur' => 'integer',
        'created_by' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $record) {
            if (empty($record->kode_produksi)) {
                $tanggal = $record->tanggal_produksi instanceof Carbon
                    ? $record->tanggal_produksi->toDateString()
                    : ($record->tanggal_produksi ?: now()->toDateString());
                $record->kode_produksi = self::generateNextCode($tanggal);
            }
        });

        static::saving(function (self $record) {
            $record->realisasi_target_pcs = max(0, (int) ($record->realisasi_target_pcs ?? 0));
            $record->pcs_tambahan_lembur = max(0, (int) ($record->pcs_tambahan_lembur ?? 0));

            if ($record->status_target !== 'dibatalkan') {
                $record->status_target = self::computeStatus(
                    (int) $record->target_pcs,
                    (int) $record->realisasi_target_pcs,
                    (int) $record->pcs_tambahan_lembur
                );
            }
        });

        static::saved(function (self $record) {
            $record->syncRelatedPesananProgress();
        });

        static::deleted(function (self $record) {
            $record->syncRelatedPesananProgress();
        });
    }

    public function syncRelatedPesananProgress(): void
    {
        $pesanan = $this->detailPesanan()->with('pesanan')->first()?->pesanan;
        $pesanan?->syncProductionProgress();
    }

    public static function computeStatus(int $targetPcs, int $realisasiNormal, int $pcsLembur): string
    {
        $totalHasil = $realisasiNormal + $pcsLembur;

        if ($totalHasil === 0) {
            return 'berjalan';
        }

        if ($pcsLembur > 0 || $totalHasil > $targetPcs) {
            return 'melebihi_target';
        }

        if ($realisasiNormal >= $targetPcs) {
            return 'tercapai';
        }

        return 'kurang_dari_target';
    }

    public static function generateNextCode(?string $tanggal = null): string
    {
        $dateStamp = $tanggal
            ? Carbon::parse($tanggal)->format('Ymd')
            : now()->format('Ymd');
        $prefix = "PRD-{$dateStamp}-";

        $latestCodes = self::query()
            ->where('kode_produksi', 'like', $prefix . '%')
            ->pluck('kode_produksi');

        $maxNumber = 0;
        foreach ($latestCodes as $code) {
            if (preg_match('/^PRD-\d{8}-(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Hitung sisa kuota pcs yang belum terealisasi pada suatu item detail pesanan.
     * Jika $bagian diberikan (Cutting, Penjahit, Bordir, Finishing, Tukang Press),
     * kuota dihitung terpisah khusus untuk divisi/tahap kerja tersebut.
     */
    public static function sisaKuotaDetail(int $detailPesananId, ?string $bagian = null, ?int $ignoreTargetId = null): int
    {
        $detail = DetailPesanan::find($detailPesananId);
        if (! $detail) {
            return 0;
        }

        $query = self::query()
            ->where('detail_pesanan_id', $detailPesananId)
            ->where('status_target', '!=', 'dibatalkan');

        if (! empty($bagian)) {
            $query->whereHas('karyawan', fn (Builder $kq) => $kq->where('bagian', $bagian));
        }

        if ($ignoreTargetId !== null) {
            $query->where('id', '!=', $ignoreTargetId);
        }

        $terpakai = (int) $query
            ->selectRaw('COALESCE(SUM(realisasi_target_pcs + pcs_tambahan_lembur), 0) as total')
            ->value('total');

        return max(0, (int) $detail->jumlah_pesanan - $terpakai);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function detailPesanan(): BelongsTo
    {
        return $this->belongsTo(DetailPesanan::class, 'detail_pesanan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function penggajianDetail(): HasOne
    {
        return $this->hasOne(PenggajianDetail::class, 'target_produksi_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_target', '!=', 'dibatalkan');
    }

    public function scopeBelumDigaji(Builder $query): Builder
    {
        return $query->whereDoesntHave('penggajianDetail');
    }

    public function scopeSiapDigaji(Builder $query): Builder
    {
        return $query
            ->aktif()
            ->belumDigaji()
            ->whereRaw('(realisasi_target_pcs + pcs_tambahan_lembur) > 0');
    }

    public function scopeTanggal(Builder $query, ?string $tanggal): Builder
    {
        if (! empty($tanggal)) {
            return $query->whereDate('tanggal_produksi', $tanggal);
        }

        return $query;
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if ($status && array_key_exists($status, self::STATUS_OPTIONS)) {
            return $query->where('status_target', $status);
        }

        return $query;
    }

    public function scopePesanan(Builder $query, ?string $pesananId): Builder
    {
        if (! empty($pesananId)) {
            return $query->whereHas('detailPesanan', function (Builder $dq) use ($pesananId) {
                $dq->where('pesanan_id', $pesananId);
            });
        }

        return $query;
    }

    public function scopeBagian(Builder $query, ?string $bagian): Builder
    {
        if (! empty($bagian) && array_key_exists($bagian, Karyawan::BAGIAN_OPTIONS)) {
            return $query->whereHas('karyawan', function (Builder $kq) use ($bagian) {
                $kq->where('bagian', $bagian);
            });
        }

        return $query;
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $term = trim((string) $keyword);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('kode_produksi', 'like', "%{$term}%")
                ->orWhere('catatan', 'like', "%{$term}%")
                ->orWhereHas('karyawan', function (Builder $kQuery) use ($term) {
                    $kQuery->where('nama_lengkap', 'like', "%{$term}%")
                        ->orWhere('nomor_identitas', 'like', "%{$term}%")
                        ->orWhere('bagian', 'like', "%{$term}%");
                })
                ->orWhereHas('detailPesanan', function (Builder $dQuery) use ($term) {
                    $dQuery->where('nama_item', 'like', "%{$term}%")
                        ->orWhereHas('pesanan', function (Builder $pQuery) use ($term) {
                            $pQuery->where('kode_pesanan', 'like', "%{$term}%")
                                ->orWhereHas('pelanggan', function (Builder $cQuery) use ($term) {
                                    $cQuery->where('nama_instansi', 'like', "%{$term}%");
                                });
                        });
                });
        });
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_OPTIONS[$this->status_target] ?? ucfirst((string) $this->status_target);
    }

    public function getTotalHasilPcsAttribute(): int
    {
        return (int) $this->realisasi_target_pcs + (int) $this->pcs_tambahan_lembur;
    }

    public function getPersenCapaianAttribute(): float
    {
        if ((int) $this->target_pcs <= 0) {
            return 0.0;
        }

        return round(($this->total_hasil_pcs / (int) $this->target_pcs) * 100, 1);
    }

    public function getEstimasiGajiPokokAttribute(): float
    {
        $tarifSpk = (float) ($this->detailPesanan?->tarif_borongan_pokok ?? 0);
        $tarifDivisi = Penggajian::tarifUntukDivisi($tarifSpk, $this->karyawan?->bagian);

        return round((int) $this->realisasi_target_pcs * $tarifDivisi, 2);
    }

    public function getEstimasiBonusLemburAttribute(): float
    {
        $tarifBonusSpk = (float) ($this->detailPesanan?->tarif_bonus_lembur ?? 0);
        $tarifBonusDivisi = Penggajian::tarifUntukDivisi($tarifBonusSpk, $this->karyawan?->bagian);

        return round((int) $this->pcs_tambahan_lembur * $tarifBonusDivisi, 2);
    }

    public function getEstimasiTotalUpahAttribute(): float
    {
        return $this->estimasi_gaji_pokok + $this->estimasi_bonus_lembur;
    }

    public function getSudahDigajiAttribute(): bool
    {
        if ($this->relationLoaded('penggajianDetail')) {
            return $this->penggajianDetail !== null;
        }

        return $this->penggajianDetail()->exists();
    }
}
