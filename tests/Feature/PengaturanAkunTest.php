<?php

namespace Tests\Feature;

use App\Models\PengaturanPerusahaan;
use App\Models\PesanKonsultasi;
use App\Models\User;
use App\Support\CompanyProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengaturanAkunTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Admin Produksi',
            'username' => 'admin_pengaturan',
            'email' => 'admin.pengaturan@prastymandiri.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ], $overrides));
    }

    public function test_tamu_tidak_dapat_mengakses_halaman_pengaturan_akun(): void
    {
        $this->get(route('pengaturan.index'))->assertRedirect(route('login'));
        $this->put(route('pengaturan.profil.update'), [])->assertRedirect(route('login'));
        $this->put(route('pengaturan.kontak.update'), [])->assertRedirect(route('login'));
    }

    public function test_admin_melihat_halaman_pengaturan_dan_tombol_lihat_website_di_sidebar(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('pengaturan.index'))
            ->assertOk()
            ->assertSee('Pengaturan Akun &amp; Kontak Publik', false)
            ->assertSee('Lihat Website')
            ->assertSee('Pengaturan Akun')
            ->assertDontSee('modalAccountInfo');

        $this->actingAs($admin)
            ->get(route('pengaturan.index', ['tab' => 'kontak']))
            ->assertOk()
            ->assertSee('Saluran Kontak Resmi');

        $this->actingAs($admin)
            ->get(route('pengaturan.index', ['tab' => 'konsultasi']))
            ->assertOk()
            ->assertSee('Daftar Pesan Konsultasi dari Website Publik');
    }

    public function test_admin_dapat_memperbarui_profil_dan_kata_sandi(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('pengaturan.profil.update'), [
                'name' => 'Dimas Tri Nugroho',
                'username' => 'dimas_owner',
                'email' => 'dimas@prastymandiri.com',
            ])
            ->assertRedirect(route('pengaturan.index', ['tab' => 'profil']))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Dimas Tri Nugroho', $admin->name);
        $this->assertSame('dimas_owner', $admin->username);
        $this->assertSame('dimas@prastymandiri.com', $admin->email);

        // Password lama salah harus ditolak
        $this->actingAs($admin)
            ->from(route('pengaturan.index', ['tab' => 'profil']))
            ->put(route('pengaturan.password.update'), [
                'current_password' => 'salah_banget',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertSessionHasErrors('current_password');

        // Password lama benar harus tersimpan
        $this->actingAs($admin)
            ->put(route('pengaturan.password.update'), [
                'current_password' => 'password123',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertRedirect(route('pengaturan.index', ['tab' => 'profil']))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('PasswordBaru123!', $admin->password));
    }

    public function test_perubahan_kontak_publik_langsung_tersinkron_ke_semua_halaman_website_publik(): void
    {
        CompanyProfile::clearCache();
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('pengaturan.kontak.update'), [
                'nama_perusahaan' => 'CV Prasty Mandiri Garment',
                'tagline' => 'INDUSTRIAL WORKWEAR MFG',
                'nama_pemilik' => 'Dimas Tri Nugroho',
                'deskripsi_singkat' => 'Konveksi seragam kerja dan kemeja korporat terpercaya di Kulon Progo, Yogyakarta.',
                'judul_alamat' => 'Workshop Utama Nanggulan',
                'alamat_singkat' => 'Wates, Kulon Progo, D.I. Yogyakarta',
                'alamat_lengkap' => 'Jl. Raya Nanggulan KM 5, Kulon Progo, D.I. Yogyakarta 55671',
                'jam_senin_jumat' => '08.30 – 17.00 WIB',
                'jam_sabtu' => '08.30 – 14.30 WIB',
                'jam_ringkas' => 'Senin – Sabtu (08.30 – 17.00 WIB)',
                'no_whatsapp' => '081399887766',
                'whatsapp_tampil' => '',
                'email_resmi' => 'halo@prastybaru.co.id',
                'maps_lat' => '-7.7550',
                'maps_lng' => '110.2100',
                'maps_url' => 'https://www.google.com/maps/search/?api=1&query=-7.7550,110.2100',
            ])
            ->assertRedirect(route('pengaturan.index', ['tab' => 'kontak']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pengaturan_perusahaans', [
            'no_whatsapp' => '6281399887766',
            'whatsapp_tampil' => '+62 813-9988-7766',
            'email_resmi' => 'halo@prastybaru.co.id',
            'alamat_singkat' => 'Wates, Kulon Progo, D.I. Yogyakarta',
        ]);

        // Cek sinkronisasi langsung pada Beranda & Hubungi Kami (tanpa login)
        auth()->logout();

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('+62 813-9988-7766')
            ->assertSee('halo@prastybaru.co.id')
            ->assertSee('Wates, Kulon Progo, D.I. Yogyakarta');

        $this->get(route('public.kontak'))
            ->assertOk()
            ->assertSee('https://wa.me/6281399887766', false)
            ->assertSee('halo@prastybaru.co.id')
            ->assertSee('Workshop Utama Nanggulan')
            ->assertSee('08.30 – 17.00 WIB');
    }

    public function test_validasi_kontak_publik_menolak_nomor_wa_dan_koordinat_tidak_valid(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->from(route('pengaturan.index', ['tab' => 'kontak']))
            ->put(route('pengaturan.kontak.update'), [
                'nama_perusahaan' => 'CV Prasty Mandiri',
                'tagline' => 'TEXTILE',
                'nama_pemilik' => 'Dimas',
                'deskripsi_singkat' => 'Deskripsi cukup panjang untuk uji validasi.',
                'judul_alamat' => 'Workshop',
                'alamat_singkat' => 'Kulon Progo',
                'alamat_lengkap' => 'Kecamatan Nanggulan Kulon Progo DIY',
                'jam_senin_jumat' => '08.00 - 17.00',
                'jam_sabtu' => '08.00 - 14.00',
                'jam_ringkas' => 'Senin - Sabtu',
                'no_whatsapp' => '12345',
                'email_resmi' => 'bukan-email',
                'maps_lat' => '250',
                'maps_lng' => '110.2',
                'maps_url' => 'bukan-url',
            ])
            ->assertSessionHasErrors(['no_whatsapp', 'email_resmi', 'maps_lat', 'maps_url']);
    }

    public function test_admin_dapat_mengubah_status_dan_menghapus_pesan_konsultasi_masuk(): void
    {
        $admin = $this->createAdmin();

        $pesan = PesanKonsultasi::create([
            'nama_lengkap' => 'Rudi Hartono',
            'nama_instansi' => 'SMK Negeri 1 Nanggulan',
            'no_whatsapp' => '081234567891',
            'email' => 'rudi@smkn1nanggulan.sch.id',
            'kategori_produk' => 'Seragam Pabrik',
            'estimasi_jumlah' => 36,
            'pesan_spesifikasi' => 'Seragam praktek bengkel siswa bahan American Drill.',
        ]);

        // Notifikasi pesan konsultasi baru muncul di lonceng navbar
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 Pesan Konsultasi Publik Baru');

        $this->actingAs($admin)
            ->patch(route('pengaturan.konsultasi.status', $pesan), ['status' => 'dibalas'])
            ->assertRedirect(route('pengaturan.index', ['tab' => 'konsultasi']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pesan_konsultasis', [
            'id' => $pesan->id,
            'status' => 'dibalas',
        ]);

        $this->actingAs($admin)
            ->delete(route('pengaturan.konsultasi.destroy', $pesan))
            ->assertRedirect(route('pengaturan.index', ['tab' => 'konsultasi']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('pesan_konsultasis', ['id' => $pesan->id]);
    }
}
