<?php

namespace Database\Seeders;

use App\Models\Pelanggan;
use Illuminate\Database\Seeder;

class PelangganSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            [
                'kode_instansi' => 'INST-2026-0001',
                'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
                'kategori' => 'Dinas / Pemda',
                'npwp' => '01.345.678.9-541.000',
                'wilayah' => 'Kota Yogyakarta, DIY',
                'alamat' => 'Jl. Babarsari No. 34, Depok, Sleman, D.I. Yogyakarta 55281',
                'nama_kontak_person' => 'Bambang Setyawan, S.IP',
                'jabatan_pic' => 'Kasubag Umum & Kepegawaian',
                'no_hp_wa' => '0812-4439-8812',
                'email' => 'dishub@jogjaprov.go.id',
                'estimasi_anggota' => 280,
                'status_aktif' => 'aktif',
                'catatan_khusus' => 'Pengiriman pakaian dinas gelombang 1 harus disertai faktur pajak rangkap 3 dan konfirmasi ke satpam gerbang barat.',
            ],
            [
                'kode_instansi' => 'INST-2026-0002',
                'nama_instansi' => 'PT Wika Karya Mandiri',
                'kategori' => 'Swasta',
                'npwp' => '02.456.789.1-542.000',
                'wilayah' => 'Kab. Sleman, DIY',
                'alamat' => 'Jl. Ring Road Utara No. 88, Condongcatur, Depok, Sleman, DIY',
                'nama_kontak_person' => 'Rina Wijayanti',
                'jabatan_pic' => 'HRD Operations Manager',
                'no_hp_wa' => '0821-9870-1122',
                'email' => 'procurement@wikamandiri.co.id',
                'estimasi_anggota' => 412,
                'status_aktif' => 'aktif',
                'catatan_khusus' => 'Seragam wearpack lapangan menggunakan bahan American Drill dengan reflektor scotchlite.',
            ],
            [
                'kode_instansi' => 'INST-2026-0003',
                'nama_instansi' => 'RSUD Panembahan Senopati',
                'kategori' => 'Dinas / Pemda',
                'npwp' => '01.789.321.4-543.000',
                'wilayah' => 'Kab. Bantul, DIY',
                'alamat' => 'Jl. Dr. Wahidin Sudiro Husodo, Trirenggo, Bantul, D.I. Yogyakarta',
                'nama_kontak_person' => 'dr. Haryono Sp.A',
                'jabatan_pic' => 'Pejabat Pengadaan Sarpras',
                'no_hp_wa' => '0812-2743-6738',
                'email' => 'sarpras@rsudpanembahan.bantulkab.go.id',
                'estimasi_anggota' => 310,
                'status_aktif' => 'aktif',
                'catatan_khusus' => 'Prioritas pengukuran on-site untuk seragam medis dan jas laboratorium perawat.',
            ],
            [
                'kode_instansi' => 'INST-2026-0004',
                'nama_instansi' => 'Politeknik ATK Yogyakarta',
                'kategori' => 'Pendidikan',
                'npwp' => '00.123.654.8-543.000',
                'wilayah' => 'Kab. Bantul, DIY',
                'alamat' => 'Jl. Prof. Dr. Wirdjono Prodjodikoro, Glugo, Panggungharjo, Sewon, Bantul, DIY',
                'nama_kontak_person' => 'Agus Triantoro, M.T.',
                'jabatan_pic' => 'Ketua Tim Perlengkapan Praktek',
                'no_hp_wa' => '0857-1123-9090',
                'email' => 'perlengkapan@atk.ac.id',
                'estimasi_anggota' => 260,
                'status_aktif' => 'aktif',
                'catatan_khusus' => 'Pengadaan jas laboratorium dan baju bengkel praktek mahasiswa baru setiap semester ganjil.',
            ],
            [
                'kode_instansi' => 'INST-2026-0005',
                'nama_instansi' => 'Bank BPD DIY Cabang Bantul',
                'kategori' => 'Swasta',
                'npwp' => '01.998.776.2-543.000',
                'wilayah' => 'Kab. Bantul, DIY',
                'alamat' => 'Jl. Jenderal Sudirman No. 2A, Bantul, D.I. Yogyakarta 55711',
                'nama_kontak_person' => 'Dewi Anggraini',
                'jabatan_pic' => 'Head of General Affairs',
                'no_hp_wa' => '0813-2743-6811',
                'email' => 'ga.bantul@bpddiy.co.id',
                'estimasi_anggota' => 158,
                'status_aktif' => 'aktif',
                'catatan_khusus' => 'Seragam blazer frontliner dan batik korporat dijahit sesuai ukuran badan per pegawai.',
            ],
        ];

        foreach ($samples as $sample) {
            Pelanggan::updateOrCreate(
                ['kode_instansi' => $sample['kode_instansi']],
                $sample
            );
        }
    }
}
