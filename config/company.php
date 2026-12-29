<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Profil & Kontak Resmi CV Prasty Mandiri (Pusat Konfigurasi Portal Publik)
    |--------------------------------------------------------------------------
    | Seluruh halaman publik (Beranda, Katalog, Portofolio, Lacak Pesanan,
    | Hubungi Kami, dan Footer) menarik informasi kontak dari file ini agar
    | mudah dikelola dan siap disambungkan ke halaman Pengaturan Profil Admin.
    */
    'name' => env('COMPANY_NAME', 'CV Prasty Mandiri'),
    'tagline' => env('COMPANY_TAGLINE', 'TEXTILE & GARMENT MFG'),
    'owner' => env('COMPANY_OWNER', 'Dimas Tri Nugroho'),
    'description' => env(
        'COMPANY_DESCRIPTION',
        'Mitra manufaktur seragam kerja, kemeja korporat, wearpack K3, dan bordir komputer terstandarisasi untuk instansi pemerintah, perusahaan swasta, dan institusi pendidikan.'
    ),

    'address_title' => env('COMPANY_ADDRESS_TITLE', 'Workshop & Kantor Produksi'),
    'address_short' => env('COMPANY_ADDRESS_SHORT', 'Nanggulan, Kulon Progo, D.I. Yogyakarta'),
    'address_full' => env(
        'COMPANY_ADDRESS_FULL',
        'Kec. Nanggulan, Kabupaten Kulon Progo, Daerah Istimewa Yogyakarta 55671, Indonesia'
    ),

    'hours_weekday' => env('COMPANY_HOURS_WEEKDAY', '08.00 – 17.00 WIB'),
    'hours_saturday' => env('COMPANY_HOURS_SATURDAY', '08.00 – 14.00 WIB'),
    'hours_summary' => env('COMPANY_HOURS_SUMMARY', 'Senin – Sabtu (08.00 – 17.00 WIB)'),

    'whatsapp_number' => env('COMPANY_WHATSAPP_NUMBER', '6281227001945'),
    'whatsapp_display' => env('COMPANY_WHATSAPP_DISPLAY', '+62 812-2700-1945'),
    'email' => env('COMPANY_EMAIL', 'kontak@prastymandiri.com'),

    'maps_lat' => env('COMPANY_MAPS_LAT', '-7.7524'),
    'maps_lng' => env('COMPANY_MAPS_LNG', '110.2058'),
    'maps_url' => env(
        'COMPANY_MAPS_URL',
        'https://www.google.com/maps/search/?api=1&query=Nanggulan+Kulon+Progo+Yogyakarta'
    ),
];
