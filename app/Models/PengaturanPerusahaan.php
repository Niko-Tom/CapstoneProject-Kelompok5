<?php

namespace App\Models;

use App\Support\CompanyProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanPerusahaan extends Model
{
    protected $table = 'pengaturan_perusahaans';

    protected $fillable = [
        'nama_perusahaan',
        'tagline',
        'nama_pemilik',
        'deskripsi_singkat',
        'judul_alamat',
        'alamat_singkat',
        'alamat_lengkap',
        'jam_senin_jumat',
        'jam_sabtu',
        'jam_ringkas',
        'no_whatsapp',
        'whatsapp_tampil',
        'email_resmi',
        'maps_lat',
        'maps_lng',
        'maps_url',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            CompanyProfile::clearCache();
        });

        static::deleted(function () {
            CompanyProfile::clearCache();
        });
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Ambil baris tunggal pengaturan perusahaan atau buat dari nilai default config/company.php.
     */
    public static function current(): self
    {
        $existing = self::query()->first();
        if ($existing) {
            return $existing;
        }

        return self::create([
            'nama_perusahaan' => (string) config('company.name', 'CV Prasty Mandiri'),
            'tagline' => (string) config('company.tagline', 'TEXTILE & GARMENT MFG'),
            'nama_pemilik' => (string) config('company.owner', 'Dimas Tri Nugroho'),
            'deskripsi_singkat' => (string) config('company.description', 'Mitra manufaktur seragam kerja, kemeja korporat, wearpack K3, dan bordir komputer terstandarisasi.'),
            'judul_alamat' => (string) config('company.address_title', 'Workshop & Kantor Produksi'),
            'alamat_singkat' => (string) config('company.address_short', 'Nanggulan, Kulon Progo, D.I. Yogyakarta'),
            'alamat_lengkap' => (string) config('company.address_full', 'Kec. Nanggulan, Kabupaten Kulon Progo, Daerah Istimewa Yogyakarta 55671, Indonesia'),
            'jam_senin_jumat' => (string) config('company.hours_weekday', '08.00 – 17.00 WIB'),
            'jam_sabtu' => (string) config('company.hours_saturday', '08.00 – 14.00 WIB'),
            'jam_ringkas' => (string) config('company.hours_summary', 'Senin – Sabtu (08.00 – 17.00 WIB)'),
            'no_whatsapp' => (string) config('company.whatsapp_number', '6281227001945'),
            'whatsapp_tampil' => (string) config('company.whatsapp_display', '+62 812-2700-1945'),
            'email_resmi' => (string) config('company.email', 'kontak@prastymandiri.com'),
            'maps_lat' => (string) config('company.maps_lat', '-7.7524'),
            'maps_lng' => (string) config('company.maps_lng', '110.2058'),
            'maps_url' => (string) config('company.maps_url', 'https://www.google.com/maps/search/?api=1&query=Nanggulan+Kulon+Progo+Yogyakarta'),
        ]);
    }

    /**
     * Format nomor WhatsApp digit menjadi format tampilan yang rapi (+62 812-xxxx-xxxx).
     */
    public static function formatWhatsappDisplay(string $digits): string
    {
        $clean = preg_replace('/\D+/', '', $digits) ?? '';
        if ($clean === '') {
            return '+62 812-2700-1945';
        }

        if (str_starts_with($clean, '0')) {
            $local = substr($clean, 1);
        } elseif (str_starts_with($clean, '62')) {
            $local = substr($clean, 2);
        } else {
            $local = $clean;
        }

        if (strlen($local) >= 9) {
            $p1 = substr($local, 0, 3);
            $p2 = substr($local, 3, 4);
            $p3 = substr($local, 7);

            return "+62 {$p1}-{$p2}-{$p3}";
        }

        return '+62 ' . $local;
    }

    /**
     * Normalisasi nomor WhatsApp ke format internasional 62... untuk tautan wa.me.
     */
    public static function normalizeWhatsappInternational(string $digits): string
    {
        $clean = preg_replace('/\D+/', '', $digits) ?? '';
        if ($clean === '') {
            return '6281227001945';
        }

        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        }

        if (str_starts_with($clean, '62')) {
            return $clean;
        }

        return '62' . $clean;
    }
}
