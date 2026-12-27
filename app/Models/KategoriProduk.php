<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class KategoriProduk extends Model
{
    protected $table = 'kategori_produks';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'slug',
        'jenis_item',
        'deskripsi',
        'urutan_tampil',
        'status_aktif',
    ];

    protected $casts = [
        'urutan_tampil' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $kategori) {
            if (empty($kategori->kode_kategori)) {
                $kategori->kode_kategori = self::generateNextCode();
            }

            if (empty($kategori->slug)) {
                $kategori->slug = self::generateUniqueSlug($kategori->nama_kategori);
            }
        });

        static::updating(function (self $kategori) {
            if ($kategori->isDirty('nama_kategori') && ! $kategori->isDirty('slug')) {
                $kategori->slug = self::generateUniqueSlug($kategori->nama_kategori, $kategori->id);
            }
        });

        static::updated(function (self $kategori) {
            // Sinkronkan nama kategori di seluruh produk terkait jika nama kategori diubah
            if ($kategori->wasChanged('nama_kategori')) {
                KatalogProduk::where('kategori_produk_id', $kategori->id)
                    ->update(['kategori' => $kategori->nama_kategori]);
            }
        });
    }

    public function katalogProduks(): HasMany
    {
        return $this->hasMany(KatalogProduk::class, 'kategori_produk_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', 'aktif');
    }

    public function scopeJenis(Builder $query, ?string $jenis): Builder
    {
        if ($jenis && array_key_exists($jenis, KatalogProduk::JENIS_OPTIONS)) {
            return $query->where('jenis_item', $jenis);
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
            $builder->where('nama_kategori', 'like', "%{$term}%")
                ->orWhere('kode_kategori', 'like', "%{$term}%")
                ->orWhere('deskripsi', 'like', "%{$term}%");
        });
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan_tampil')->orderBy('nama_kategori');
    }

    public function getIsAktifAttribute(): bool
    {
        return $this->status_aktif === 'aktif';
    }

    public function getJenisLabelAttribute(): string
    {
        return KatalogProduk::JENIS_OPTIONS[$this->jenis_item] ?? $this->jenis_item;
    }

    public static function normalizeNama(string $nama): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($nama));

        return mb_strtolower((string) $collapsed, 'UTF-8');
    }

    public static function existsDuplicateName(string $nama, ?int $ignoreId = null): bool
    {
        $target = self::normalizeNama($nama);
        if ($target === '') {
            return false;
        }

        return self::query()
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->get(['id', 'nama_kategori'])
            ->contains(fn (self $item) => self::normalizeNama($item->nama_kategori) === $target);
    }

    public static function generateNextCode(): string
    {
        $codes = self::query()
            ->where('kode_kategori', 'like', 'KAT-%')
            ->pluck('kode_kategori');

        $maxNumber = 0;
        foreach ($codes as $code) {
            if (preg_match('/^KAT-(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return 'KAT-' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }

    public static function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'kategori';
        $slug = $base;
        $counter = 2;

        while (
            self::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
