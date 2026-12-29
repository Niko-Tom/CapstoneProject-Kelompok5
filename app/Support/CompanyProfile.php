<?php

namespace App\Support;

use App\Models\PengaturanPerusahaan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class CompanyProfile
{
    public const CACHE_KEY = 'pm_company_profile_settings_v1';

    /**
     * Ambil seluruh konfigurasi kontak & profil perusahaan.
     * Menarik data dinamis dari tabel `pengaturan_perusahaans` (jika tersedia),
     * dengan fallback otomatis ke `config/company.php`.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function (): array {
            $defaults = self::defaults();

            try {
                if (! Schema::hasTable('pengaturan_perusahaans')) {
                    return $defaults;
                }

                $record = PengaturanPerusahaan::query()->first();
                if (! $record) {
                    return $defaults;
                }

                return [
                    'name' => $record->nama_perusahaan ?: $defaults['name'],
                    'tagline' => $record->tagline ?: $defaults['tagline'],
                    'owner' => $record->nama_pemilik ?: $defaults['owner'],
                    'description' => $record->deskripsi_singkat ?: $defaults['description'],
                    'address_title' => $record->judul_alamat ?: $defaults['address_title'],
                    'address_short' => $record->alamat_singkat ?: $defaults['address_short'],
                    'address_full' => $record->alamat_lengkap ?: $defaults['address_full'],
                    'hours_weekday' => $record->jam_senin_jumat ?: $defaults['hours_weekday'],
                    'hours_saturday' => $record->jam_sabtu ?: $defaults['hours_saturday'],
                    'hours_summary' => $record->jam_ringkas ?: $defaults['hours_summary'],
                    'whatsapp_number' => $record->no_whatsapp ?: $defaults['whatsapp_number'],
                    'whatsapp_display' => $record->whatsapp_tampil ?: $defaults['whatsapp_display'],
                    'email' => $record->email_resmi ?: $defaults['email'],
                    'maps_lat' => $record->maps_lat ?: $defaults['maps_lat'],
                    'maps_lng' => $record->maps_lng ?: $defaults['maps_lng'],
                    'maps_url' => $record->maps_url ?: $defaults['maps_url'],
                ];
            } catch (\Throwable) {
                return $defaults;
            }
        });
    }

    /**
     * Bersihkan cache profil perusahaan setiap kali admin menyimpan pembaruan.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Buat URL WhatsApp resmi dengan pesan pre-filled yang rapi.
     */
    public static function whatsappUrl(?string $message = null): string
    {
        $profile = self::all();
        $digits = preg_replace('/\D+/', '', (string) ($profile['whatsapp_number'] ?? '6281227001945')) ?? '';
        if ($digits === '') {
            $digits = '6281227001945';
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $text = trim((string) $message);
        if ($text === '') {
            $companyName = $profile['name'] ?? 'CV Prasty Mandiri';
            $text = "Halo Tim {$companyName}, saya ingin berkonsultasi mengenai pemesanan seragam / produksi garment B2B.";
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
    }

    /**
     * Buat URL mailto resmi untuk permintaan penawaran (RFQ).
     */
    public static function mailtoUrl(?string $subject = null, ?string $body = null): string
    {
        $profile = self::all();
        $email = (string) ($profile['email'] ?? 'kontak@prastymandiri.com');
        $params = [];
        if ($subject !== null && trim($subject) !== '') {
            $params[] = 'subject=' . rawurlencode(trim($subject));
        }
        if ($body !== null && trim($body) !== '') {
            $params[] = 'body=' . rawurlencode(trim($body));
        }

        return 'mailto:' . $email . (! empty($params) ? '?' . implode('&', $params) : '');
    }

    /**
     * @return array<string, string>
     */
    private static function defaults(): array
    {
        return [
            'name' => (string) config('company.name', 'CV Prasty Mandiri'),
            'tagline' => (string) config('company.tagline', 'TEXTILE & GARMENT MFG'),
            'owner' => (string) config('company.owner', 'Dimas Tri Nugroho'),
            'description' => (string) config('company.description', ''),
            'address_title' => (string) config('company.address_title', 'Workshop & Kantor Produksi'),
            'address_short' => (string) config('company.address_short', 'Nanggulan, Kulon Progo, D.I. Yogyakarta'),
            'address_full' => (string) config('company.address_full', 'Kec. Nanggulan, Kabupaten Kulon Progo, D.I. Yogyakarta'),
            'hours_weekday' => (string) config('company.hours_weekday', '08.00 – 17.00 WIB'),
            'hours_saturday' => (string) config('company.hours_saturday', '08.00 – 14.00 WIB'),
            'hours_summary' => (string) config('company.hours_summary', 'Senin – Sabtu (08.00 – 17.00 WIB)'),
            'whatsapp_number' => (string) config('company.whatsapp_number', '6281227001945'),
            'whatsapp_display' => (string) config('company.whatsapp_display', '+62 812-2700-1945'),
            'email' => (string) config('company.email', 'kontak@prastymandiri.com'),
            'maps_lat' => (string) config('company.maps_lat', '-7.7524'),
            'maps_lng' => (string) config('company.maps_lng', '110.2058'),
            'maps_url' => (string) config('company.maps_url', 'https://www.google.com/maps/search/?api=1&query=Nanggulan+Kulon+Progo+Yogyakarta'),
        ];
    }
}
