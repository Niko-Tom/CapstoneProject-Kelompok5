<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Karyawan extends Model
{
    protected $table = 'karyawans';

    public const BAGIAN_OPTIONS = [
        'Cutting' => 'Pemotongan Pola & Kain',
        'Bordir' => 'Bordir Komputer & Logo',
        'Penjahit' => 'Produksi Jahit (Sewing)',
        'Finishing' => 'Quality Control & Kemas',
        'Tukang Press' => 'Setrika Uap & Press',
    ];

    protected $fillable = [
        'nomor_identitas',
        'nama_lengkap',
        'no_hp',
        'bagian',
        'status',
        'tanggal_masuk',
        'catatan_khusus',
    ];

    protected $casts = [
        'tanggal_masuk' => 'date',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function getInisialAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->nama_lengkap)) ?: [];
        $first = strtoupper(substr($parts[0] ?? 'K', 0, 1));
        $second = strtoupper(substr($parts[1] ?? substr($parts[0] ?? 'R', 1, 1), 0, 1));

        return $first . $second;
    }

    public function getSubDivisiAttribute(): string
    {
        return self::BAGIAN_OPTIONS[$this->bagian] ?? 'Operasional Produksi';
    }

    public function getIsAktifAttribute(): bool
    {
        return $this->status === 'aktif';
    }

    public static function generateNextCode(): string
    {
        $latestCodes = self::query()
            ->where('nomor_identitas', 'like', 'KRY-%')
            ->pluck('nomor_identitas');

        $maxNumber = 0;
        foreach ($latestCodes as $code) {
            if (preg_match('/^KRY-(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return 'KRY-' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }

    public function targetProduksis(): HasMany
    {
        return $this->hasMany(TargetProduksi::class, 'karyawan_id');
    }

    public function penggajians(): HasMany
    {
        return $this->hasMany(Penggajian::class, 'karyawan_id');
    }
}
