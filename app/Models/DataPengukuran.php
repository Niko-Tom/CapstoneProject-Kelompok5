<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPengukuran extends Model
{
    protected $table = 'data_pengukurans';

    public const GENDER_OPTIONS = [
        'laki_laki' => 'Laki-laki (Pria)',
        'perempuan' => 'Perempuan (Wanita)',
    ];

    public const STATUS_FITTING_OPTIONS = [
        'lengkap' => 'Lengkap / Terverifikasi',
        'draf' => 'Draf / Perlu Lengkapi',
    ];

    public const PARAMETER_LABELS = [
        'lingkar_bahu' => 'Lebar Bahu',
        'lebar_dada' => 'Lingkar Dada',
        'lingkar_pinggang' => 'Lingkar Pinggang',
        'panjang_badan' => 'Panjang Badan',
        'panjang_lengan' => 'Panjang Lengan',
    ];

    protected $fillable = [
        'detail_pesanan_id',
        'nama_pemakai',
        'nip_id',
        'jenis_kelamin',
        'lingkar_bahu',
        'lebar_dada',
        'lingkar_pinggang',
        'panjang_badan',
        'panjang_lengan',
        'kategori_size',
        'is_custom',
        'status_fitting',
        'catatan_khusus',
    ];

    protected $casts = [
        'detail_pesanan_id' => 'integer',
        'lingkar_bahu' => 'decimal:2',
        'lebar_dada' => 'decimal:2',
        'lingkar_pinggang' => 'decimal:2',
        'panjang_badan' => 'decimal:2',
        'panjang_lengan' => 'decimal:2',
        'is_custom' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $record) {
            $record->kategori_size = self::estimateSize(
                $record->lebar_dada !== null ? (float) $record->lebar_dada : null,
                $record->lingkar_pinggang !== null ? (float) $record->lingkar_pinggang : null,
                $record->lingkar_bahu !== null ? (float) $record->lingkar_bahu : null,
                (bool) $record->is_custom
            );
        });
    }

    public function detailPesanan(): BelongsTo
    {
        return $this->belongsTo(DetailPesanan::class, 'detail_pesanan_id');
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $term = trim((string) $keyword);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('nama_pemakai', 'like', "%{$term}%")
                ->orWhere('nip_id', 'like', "%{$term}%")
                ->orWhere('catatan_khusus', 'like', "%{$term}%")
                ->orWhereHas('detailPesanan', function (Builder $detailQuery) use ($term) {
                    $detailQuery->where('nama_item', 'like', "%{$term}%")
                        ->orWhereHas('pesanan', function (Builder $pesananQuery) use ($term) {
                            $pesananQuery->where('kode_pesanan', 'like', "%{$term}%")
                                ->orWhereHas('pelanggan', function (Builder $pelangganQuery) use ($term) {
                                    $pelangganQuery->where('nama_instansi', 'like', "%{$term}%");
                                });
                        });
                });
        });
    }

    public function scopeGender(Builder $query, ?string $gender): Builder
    {
        if ($gender && array_key_exists($gender, self::GENDER_OPTIONS)) {
            return $query->where('jenis_kelamin', $gender);
        }

        return $query;
    }

    public function scopeStatusFitting(Builder $query, ?string $status): Builder
    {
        if ($status === 'custom') {
            return $query->where('is_custom', true);
        }

        if ($status && array_key_exists($status, self::STATUS_FITTING_OPTIONS)) {
            return $query->where('status_fitting', $status);
        }

        return $query;
    }

    public function getIsLengkapAttribute(): bool
    {
        return $this->status_fitting === 'lengkap'
            && $this->lingkar_bahu !== null
            && $this->lebar_dada !== null
            && $this->lingkar_pinggang !== null
            && $this->panjang_badan !== null
            && $this->panjang_lengan !== null;
    }

    public function getGenderSingkatAttribute(): string
    {
        return $this->jenis_kelamin === 'perempuan' ? 'Wanita' : 'Pria';
    }

    public function getInisialAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->nama_pemakai)) ?: [];
        $first = mb_strtoupper(mb_substr($parts[0] ?? 'P', 0, 1));
        $second = mb_strtoupper(mb_substr($parts[1] ?? mb_substr($parts[0] ?? 'G', 1, 1), 0, 1));

        return $first . $second;
    }

    public function getKategoriSizeLabelAttribute(): string
    {
        if ($this->is_custom) {
            return "Custom ({$this->kategori_size})";
        }

        return "{$this->kategori_size} Standar";
    }

    public static function estimateSize(?float $dada, ?float $pinggang, ?float $bahu, bool $isCustom = false): string
    {
        if ($dada === null && $pinggang === null && $bahu === null) {
            return $isCustom ? 'Custom' : 'M';
        }

        $chest = $dada ?? 0.0;
        $waist = $pinggang ?? 0.0;

        if ($chest >= 116 || $waist >= 104) {
            return 'XXL+';
        }
        if ($chest >= 108 || $waist >= 96) {
            return 'XL';
        }
        if ($chest >= 100 || $waist >= 86) {
            return 'L';
        }
        if ($chest >= 92 || $waist >= 76) {
            return 'M';
        }

        return 'S';
    }
}
