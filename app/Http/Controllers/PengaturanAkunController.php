<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateKontakPublikRequest;
use App\Http\Requests\UpdatePasswordAkunRequest;
use App\Http\Requests\UpdateProfilAkunRequest;
use App\Models\PengaturanPerusahaan;
use App\Models\PesanKonsultasi;
use App\Support\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanAkunController extends Controller
{
    public function index(Request $request): View
    {
        $allowedTabs = ['profil', 'kontak', 'konsultasi'];
        $activeTab = (string) $request->query('tab', 'profil');
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'profil';
        }

        $user = $request->user();
        $pengaturan = PengaturanPerusahaan::current();
        $company = CompanyProfile::all();

        $konsultasiList = PesanKonsultasi::query()
            ->latest('created_at')
            ->take(25)
            ->get();

        $konsultasiBaruCount = PesanKonsultasi::query()
            ->where('status', 'baru')
            ->count();

        return view('pengaturan.index', [
            'activeTab' => $activeTab,
            'user' => $user,
            'pengaturan' => $pengaturan,
            'company' => $company,
            'konsultasiList' => $konsultasiList,
            'konsultasiBaruCount' => $konsultasiBaruCount,
            'waPreviewUrl' => CompanyProfile::whatsappUrl(),
            'emailPreviewUrl' => CompanyProfile::mailtoUrl('Permintaan Penawaran Produksi'),
        ]);
    }

    public function updateProfil(UpdateProfilAkunRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return redirect()
            ->route('pengaturan.index', ['tab' => 'profil'])
            ->with('success', 'Profil akun Anda berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordAkunRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update([
            'password' => Hash::make((string) $request->input('password')),
        ]);

        return redirect()
            ->route('pengaturan.index', ['tab' => 'profil'])
            ->with('success', 'Kata sandi akun berhasil diperbarui.');
    }

    public function updateKontakPublik(UpdateKontakPublikRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $normalizedWa = PengaturanPerusahaan::normalizeWhatsappInternational($data['no_whatsapp']);
        $displayWa = trim((string) ($data['whatsapp_tampil'] ?? '')) !== ''
            ? trim((string) $data['whatsapp_tampil'])
            : PengaturanPerusahaan::formatWhatsappDisplay($normalizedWa);

        $pengaturan = PengaturanPerusahaan::current();
        $pengaturan->update([
            'nama_perusahaan' => $data['nama_perusahaan'],
            'tagline' => $data['tagline'],
            'nama_pemilik' => $data['nama_pemilik'],
            'deskripsi_singkat' => $data['deskripsi_singkat'],
            'judul_alamat' => $data['judul_alamat'],
            'alamat_singkat' => $data['alamat_singkat'],
            'alamat_lengkap' => $data['alamat_lengkap'],
            'jam_senin_jumat' => $data['jam_senin_jumat'],
            'jam_sabtu' => $data['jam_sabtu'],
            'jam_ringkas' => $data['jam_ringkas'],
            'no_whatsapp' => $normalizedWa,
            'whatsapp_tampil' => $displayWa,
            'email_resmi' => $data['email_resmi'],
            'maps_lat' => (string) $data['maps_lat'],
            'maps_lng' => (string) $data['maps_lng'],
            'maps_url' => $data['maps_url'],
            'updated_by' => $request->user()?->id,
        ]);

        CompanyProfile::clearCache();

        return redirect()
            ->route('pengaturan.index', ['tab' => 'kontak'])
            ->with('success', 'Data kontak & profil website publik berhasil disimpan dan langsung tersinkron ke seluruh halaman publik.');
    }

    public function updateStatusKonsultasi(Request $request, PesanKonsultasi $konsultasi): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(PesanKonsultasi::STATUS_OPTIONS))],
        ]);

        $konsultasi->update(['status' => $validated['status']]);

        return redirect()
            ->route('pengaturan.index', ['tab' => 'konsultasi'])
            ->with('success', "Status pesan konsultasi {$konsultasi->kode_konsultasi} berhasil diperbarui.");
    }

    public function destroyKonsultasi(PesanKonsultasi $konsultasi): RedirectResponse
    {
        $kode = $konsultasi->kode_konsultasi;
        $konsultasi->delete();

        return redirect()
            ->route('pengaturan.index', ['tab' => 'konsultasi'])
            ->with('success', "Pesan konsultasi {$kode} telah dihapus.");
    }
}
