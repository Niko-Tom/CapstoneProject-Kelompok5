<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KatalogProduk extends Model
{
    protected $table = 'katalog_produks';

    public const JENIS_OPTIONS = [
        'produk' => 'Produk Garment',
        'material_kain' => 'Material Kain',
    ];

    protected $fillable = [
        'kode_produk',
        'slug',
        'jenis_item',
        'kategori_produk_id',
        'nama_produk',
        'kategori',
        'label_seri',
        'badge_unggulan',
        'deskripsi_spesifikasi',
        'rekomendasi_bahan',
        'karakteristik_fisik',
        'cocok_untuk',
        'opsi_kustomisasi',
        'harga_mulai_dari',
        'min_order_pcs',
        'foto_produk',
        'urutan_tampil',
        'tampil_publik',
        'status_aktif',
    ];

    protected $casts = [
        'kategori_produk_id' => 'integer',
        'harga_mulai_dari' => 'decimal:2',
        'min_order_pcs' => 'integer',
        'urutan_tampil' => 'integer',
        'tampil_publik' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $produk) {
            if (empty($produk->kode_produk)) {
                $produk->kode_produk = self::generateNextCode($produk->jenis_item ?? 'produk');
            }

            if (empty($produk->slug)) {
                $produk->slug = self::generateUniqueSlug($produk->nama_produk);
            }
        });

        static::saving(function (self $produk) {
            if (! empty($produk->kategori_produk_id)) {
                $kat = KategoriProduk::find($produk->kategori_produk_id);
                if ($kat) {
                    $produk->kategori = $kat->nama_kategori;
                }
            } elseif (! empty($produk->kategori)) {
                $kat = KategoriProduk::query()
                    ->whereRaw('LOWER(nama_kategori) = ?', [KategoriProduk::normalizeNama($produk->kategori)])
                    ->first();
                if ($kat) {
                    $produk->kategori_produk_id = $kat->id;
                    $produk->kategori = $kat->nama_kategori;
                }
            }
        });
    }

    public function kategoriProduk(): BelongsTo
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_produk_id');
    }

    public function detailPesanans(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'katalog_produk_id');
    }

    public function scopeProduk(Builder $query): Builder
    {
        return $query->where('jenis_item', 'produk');
    }

    public function scopeMaterialKain(Builder $query): Builder
    {
        return $query->where('jenis_item', 'material_kain');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', 'aktif');
    }

    public function scopePublik(Builder $query): Builder
    {
        return $query->where('status_aktif', 'aktif')
            ->where('tampil_publik', true);
    }

    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        $val = trim((string) $kategori);
        if ($val === '') {
            return $query;
        }

        if (ctype_digit($val)) {
            return $query->where('kategori_produk_id', (int) $val);
        }

        return $query->where(function (Builder $builder) use ($val) {
            $builder->where('kategori', $val)
                ->orWhereHas('kategoriProduk', fn (Builder $kq) => $kq->where('nama_kategori', $val));
        });
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $term = trim((string) $keyword);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('nama_produk', 'like', "%{$term}%")
                ->orWhere('kode_produk', 'like', "%{$term}%")
                ->orWhere('kategori', 'like', "%{$term}%")
                ->orWhere('deskripsi_spesifikasi', 'like', "%{$term}%")
                ->orWhere('rekomendasi_bahan', 'like', "%{$term}%");
        });
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan_tampil')->orderBy('kode_produk');
    }

    public function getIsAktifAttribute(): bool
    {
        return $this->status_aktif === 'aktif';
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (empty($this->foto_produk)) {
            return null;
        }

        if (Str::startsWith($this->foto_produk, ['http://', 'https://', '/'])) {
            return $this->foto_produk;
        }

        return Storage::url($this->foto_produk);
    }

    public function getHargaFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->harga_mulai_dari, 0, ',', '.');
    }

    public function getNomorSeriAttribute(): string
    {
        return '#' . str_pad((string) max(1, $this->urutan_tampil), 2, '0', STR_PAD_LEFT);
    }

    public static function generateNextCode(string $jenisItem = 'produk'): string
    {
        $prefix = $jenisItem === 'material_kain' ? 'KAI-' : 'PRD-';

        $latestCodes = self::query()
            ->where('kode_produk', 'like', $prefix . '%')
            ->pluck('kode_produk');

        $maxNumber = 0;
        foreach ($latestCodes as $code) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }

    public static function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'produk';
        $slug = $base;
        $counter = 2;

        while (
            self::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
