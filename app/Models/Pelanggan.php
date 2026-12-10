<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    protected $table = 'pelanggans';

    public const KATEGORI_OPTIONS = [
        'Dinas / Pemda' => 'Dinas',
        'Swasta' => 'Swasta',
        'Pendidikan' => 'Pendidikan',
        'Lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'kode_instansi',
        'nama_instansi',
        'kategori',
        'npwp',
        'wilayah',
        'alamat',
        'nama_kontak_person',
        'jabatan_pic',
        'no_hp_wa',
        'email',
        'estimasi_anggota',
        'status_aktif',
        'catatan_khusus',
    ];

    protected $casts = [
        'estimasi_anggota' => 'integer',
    ];

    public function pesanans(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'pelanggan_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', 'aktif');
    }

    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        if ($kategori && array_key_exists($kategori, self::KATEGORI_OPTIONS)) {
            return $query->where('kategori', $kategori);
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
            $builder->where('nama_instansi', 'like', "%{$term}%")
                ->orWhere('kode_instansi', 'like', "%{$term}%")
                ->orWhere('nama_kontak_person', 'like', "%{$term}%")
                ->orWhere('no_hp_wa', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('wilayah', 'like', "%{$term}%");
        });
    }

    public function getIsAktifAttribute(): bool
    {
        return $this->status_aktif === 'aktif';
    }

    public function getKategoriSingkatAttribute(): string
    {
        return self::KATEGORI_OPTIONS[$this->kategori] ?? $this->kategori;
    }

    public function getInisialAttribute(): string
    {
        $cleaned = preg_replace('/^(PT\.?|CV\.?|RSUD|Bank)\s+/i', '', trim($this->nama_instansi));
        $parts = preg_split('/\s+/', trim($cleaned ?: $this->nama_instansi)) ?: [];
        $first = strtoupper(substr($parts[0] ?? 'P', 0, 1));
        $second = strtoupper(substr($parts[1] ?? substr($parts[0] ?? 'L', 1, 1), 0, 1));

        return $first . $second;
    }

    public static function normalizeNamaInstansi(string $nama): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($nama));

        return mb_strtolower((string) $collapsed, 'UTF-8');
    }

    public static function existsDuplicateName(string $nama, ?int $ignoreId = null): bool
    {
        $normalized = self::normalizeNamaInstansi($nama);

        return self::query()
            ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->pluck('nama_instansi')
            ->contains(fn (string $existing) => self::normalizeNamaInstansi($existing) === $normalized);
    }

    public static function generateNextCode(): string
    {
        $year = now()->format('Y');
        $prefix = "INST-{$year}-";

        $latestCodes = self::query()
            ->where('kode_instansi', 'like', $prefix . '%')
            ->pluck('kode_instansi');

        $maxNumber = 0;
        foreach ($latestCodes as $code) {
            if (preg_match('/^INST-\d{4}-(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}
