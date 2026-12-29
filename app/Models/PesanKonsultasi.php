<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesanKonsultasi extends Model
{
    protected $table = 'pesan_konsultasis';

    public const STATUS_OPTIONS = [
        'baru' => 'Pesan Baru',
        'dibalas' => 'Sudah Ditindaklanjuti',
        'selesai' => 'Selesai',
    ];

    protected $fillable = [
        'kode_konsultasi',
        'nama_lengkap',
        'nama_instansi',
        'no_whatsapp',
        'email',
        'kategori_produk',
        'estimasi_jumlah',
        'pesan_spesifikasi',
        'status',
    ];

    protected $casts = [
        'estimasi_jumlah' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $item) {
            if (empty($item->kode_konsultasi)) {
                $item->kode_konsultasi = self::generateNextCode();
            }
        });
    }

    public static function generateNextCode(?int $year = null): string
    {
        $targetYear = $year ?? (int) now()->format('Y');
        $prefix = "KSL-{$targetYear}-";

        $latestCodes = self::query()
            ->where('kode_konsultasi', 'like', $prefix . '%')
            ->pluck('kode_konsultasi');

        $maxNumber = 0;
        foreach ($latestCodes as $code) {
            if (preg_match('/^KSL-\d{4}-(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    public function buildWhatsappSummaryMessage(): string
    {
        return implode("\n", [
            "Halo Tim CV Prasty Mandiri, saya telah mengirim Formulir Konsultasi ({$this->kode_konsultasi}):",
            "- Nama: {$this->nama_lengkap}",
            "- Instansi/Perusahaan: {$this->nama_instansi}",
            "- Kategori Kebutuhan: {$this->kategori_produk}",
            "- Estimasi Kuantitas: {$this->estimasi_jumlah} pcs",
            "- Spesifikasi: {$this->pesan_spesifikasi}",
        ]);
    }
}
