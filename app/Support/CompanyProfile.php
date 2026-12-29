<?php

namespace App\Support;

class CompanyProfile
{
    /**
     * Ambil seluruh konfigurasi kontak & profil perusahaan.
     *
     * @return array<string, string>
     */
    public static function all(): array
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

    /**
     * Buat URL WhatsApp resmi dengan pesan pre-filled yang rapi.
     */
    public static function whatsappUrl(?string $message = null): string
    {
        $digits = preg_replace('/\D+/', '', (string) config('company.whatsapp_number', '6281227001945')) ?? '';
        if ($digits === '') {
            $digits = '6281227001945';
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $text = trim((string) $message);
        if ($text === '') {
            $text = 'Halo Tim CV Prasty Mandiri, saya ingin berkonsultasi mengenai pemesanan seragam / produksi garment B2B.';
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
    }

    /**
     * Buat URL mailto resmi untuk permintaan penawaran (RFQ).
     */
    public static function mailtoUrl(?string $subject = null, ?string $body = null): string
    {
        $email = (string) config('company.email', 'kontak@prastymandiri.com');
        $params = [];
        if ($subject !== null && trim($subject) !== '') {
            $params[] = 'subject=' . rawurlencode(trim($subject));
        }
        if ($body !== null && trim($body) !== '') {
            $params[] = 'body=' . rawurlencode(trim($body));
        }

        return 'mailto:' . $email . (! empty($params) ? '?' . implode('&', $params) : '');
    }
}
