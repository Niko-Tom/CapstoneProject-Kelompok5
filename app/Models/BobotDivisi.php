<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class BobotDivisi extends Model
{
    protected $table = 'bobot_divisis';

    public const DEFAULT_ROWS = [
        [
            'bagian' => 'Cutting',
            'persentase' => 18.00,
            'keterangan' => 'Pemotongan pola & gelar kain sesuai ukuran pesanan',
            'urutan' => 1,
        ],
        [
            'bagian' => 'Bordir',
            'persentase' => 18.00,
            'keterangan' => 'Bordir logo instansi, emblem, dan nama pegawai',
            'urutan' => 2,
        ],
        [
            'bagian' => 'Penjahit',
            'persentase' => 40.00,
            'keterangan' => 'Perakitan jahit utama pakaian (porsi pengerjaan terbesar)',
            'urutan' => 3,
        ],
        [
            'bagian' => 'Finishing',
            'persentase' => 12.00,
            'keterangan' => 'Lubang kancing, pasang kancing, buang benang & QC awal',
            'urutan' => 4,
        ],
        [
            'bagian' => 'Tukang Press',
            'persentase' => 12.00,
            'keterangan' => 'Setrika uap, pelipatan rapi, dan pengemasan siap kirim',
            'urutan' => 5,
        ],
    ];

    protected $fillable = [
        'bagian',
        'persentase',
        'keterangan',
        'urutan',
    ];

    protected $casts = [
        'persentase' => 'decimal:2',
        'urutan' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            Penggajian::clearBobotCache();
        });

        static::deleted(function (): void {
            Penggajian::clearBobotCache();
        });
    }

    /**
     * Pastikan 5 baris divisi resmi tersedia di database.
     *
     * @return Collection<int, BobotDivisi>
     */
    public static function ensureDefaultsExist(): Collection
    {
        foreach (self::DEFAULT_ROWS as $row) {
            self::firstOrCreate(
                ['bagian' => $row['bagian']],
                [
                    'persentase' => $row['persentase'],
                    'keterangan' => $row['keterangan'],
                    'urutan' => $row['urutan'],
                ]
            );
        }

        Penggajian::clearBobotCache();

        return self::query()->orderBy('urutan')->orderBy('id')->get();
    }

    /**
     * Format angka persentase agar tampil bersih (10.00 -> "10", 12.50 -> "12,5").
     */
    public static function formatPersen(float $value): string
    {
        $rounded = round($value, 2);
        if (abs($rounded - round($rounded)) < 0.001) {
            return (string) (int) round($rounded);
        }

        return rtrim(rtrim(number_format($rounded, 2, ',', '.'), '0'), ',');
    }

    public function getPersentaseLabelAttribute(): string
    {
        return self::formatPersen((float) $this->persentase);
    }
}
