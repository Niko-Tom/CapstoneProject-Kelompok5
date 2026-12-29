<?php

namespace Tests\Feature;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\DetailPesanan;
use App\Models\DataPengukuran;
use App\Models\Karyawan;
use App\Models\KatalogProduk;
use App\Models\Pelanggan;
use App\Models\Penggajian;
use App\Models\PenggajianDetail;
use App\Models\Pesanan;
use App\Models\TargetProduksi;
use App\Models\User;
use App\Services\AiContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $otherAdmin;
    private Karyawan $penjahit;
    private Karyawan $cutting;
    private Pelanggan $pelanggan;
    private Pesanan $pesanan;
    private DetailPesanan $detail;
    private Penggajian $multiRecordSlip;

    protected function setUp(): void
    {
        parent::setUp();
        Penggajian::clearBobotCache();

        config([
            'ai.ollama.base_url' => 'http://127.0.0.1:11434',
            'ai.ollama.model' => 'llama3.2:3b',
            'ai.max_history_messages' => 6,
        ]);

        $this->admin = User::factory()->create([
            'username' => 'admin_ai',
            'name' => 'Admin AI',
            'email' => 'ai@prastymandiri.com',
            'role' => 'admin',
        ]);

        $this->otherAdmin = User::factory()->create([
            'username' => 'admin_lain',
            'name' => 'Admin Lain',
            'email' => 'lain@prastymandiri.com',
            'role' => 'admin',
        ]);

        $this->penjahit = Karyawan::create([
            'nomor_identitas' => 'KRY-701',
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_hp' => '081234567777',
            'bagian' => 'Penjahit',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-01-10',
        ]);

        $this->cutting = Karyawan::create([
            'nomor_identitas' => 'KRY-702',
            'nama_lengkap' => 'Joko Santoso',
            'no_hp' => '081234567888',
            'bagian' => 'Cutting',
            'status' => 'aktif',
            'tanggal_masuk' => '2024-02-10',
        ]);

        $this->pelanggan = Pelanggan::create([
            'kode_instansi' => 'INST-2026-0701',
            'nama_instansi' => 'Dinas Perhubungan Prov. DIY',
            'kategori' => 'Dinas / Pemda',
            'npwp' => '01.234.567.8-999.000',
            'wilayah' => 'Yogyakarta',
            'alamat' => 'Jl. Babarsari No. 30',
            'nama_kontak_person' => 'Bpk. Hendra',
            'no_hp_wa' => '081234567999',
            'email' => 'dishub@diy.go.id',
            'estimasi_anggota' => 60,
            'status_aktif' => 'aktif',
        ]);

        $produk = KatalogProduk::create([
            'kode_produk' => 'PRD-701',
            'nama_produk' => 'Kemeja PDH Dinas',
            'jenis_item' => 'produk',
            'kategori' => 'Kemeja & Seragam Kerja',
            'deskripsi_spesifikasi' => 'American Drill premium',
            'harga_mulai_dari' => 145000,
            'min_order_pcs' => 12,
            'status_aktif' => 'aktif',
            'tampil_publik' => true,
            'urutan_tampil' => 1,
        ]);

        $this->pesanan = Pesanan::create([
            'kode_pesanan' => 'SPK-2026-0701',
            'pelanggan_id' => $this->pelanggan->id,
            'tanggal_pesanan' => now()->subDays(5)->toDateString(),
            'deadline_produksi' => now()->addDays(4)->toDateString(),
            'metode_penyerahan' => 'kirim_instansi',
            'status_pesanan' => 'dalam_proses',
            'tahap_produksi' => 'jahit_perakitan',
            'progres_persen' => 40,
        ]);

        $this->detail = DetailPesanan::create([
            'pesanan_id' => $this->pesanan->id,
            'katalog_produk_id' => $produk->id,
            'nama_item' => 'Kemeja PDH Katun',
            'metode_ukur' => 'ukur_individu',
            'jumlah_pesanan' => 40,
            'tarif_borongan_pokok' => 25000,
            'tarif_bonus_lembur' => 5000,
        ]);

        DataPengukuran::create([
            'detail_pesanan_id' => $this->detail->id,
            'nama_pemakai' => 'Budi Rahasia',
            'nip_id' => '199001012020',
            'jenis_kelamin' => 'laki_laki',
            'lingkar_bahu' => 46,
            'lebar_dada' => 102,
            'lingkar_pinggang' => 88,
            'panjang_badan' => 72,
            'panjang_lengan' => 60,
            'is_custom' => false,
            'status_fitting' => 'lengkap',
        ]);

        $tp1 = TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detail->id,
            'tanggal_produksi' => now()->subDay()->toDateString(),
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        $tp2 = TargetProduksi::create([
            'karyawan_id' => $this->penjahit->id,
            'detail_pesanan_id' => $this->detail->id,
            'tanggal_produksi' => now()->toDateString(),
            'target_pcs' => 10,
            'realisasi_target_pcs' => 10,
            'pcs_tambahan_lembur' => 2,
        ]);

        TargetProduksi::create([
            'karyawan_id' => $this->cutting->id,
            'detail_pesanan_id' => $this->detail->id,
            'tanggal_produksi' => now()->toDateString(),
            'target_pcs' => 20,
            'realisasi_target_pcs' => 20,
            'pcs_tambahan_lembur' => 0,
        ]);

        // Slip multi-catatan: target_produksi_id = null, relasi wajib via penggajian_details
        $this->multiRecordSlip = Penggajian::create([
            'karyawan_id' => $this->penjahit->id,
            'target_produksi_id' => null,
            'periode_mulai' => now()->subDays(6)->toDateString(),
            'periode_selesai' => now()->toDateString(),
            'tanggal_penggajian' => now()->toDateString(),
            'jumlah_pcs_target_selesai' => 30,
            'tarif_borongan' => 10000,
            'gaji_pokok' => 300000,
            'jumlah_pcs_lembur' => 2,
            'tarif_bonus_lembur' => 2000,
            'bonus_lembur' => 4000,
            'potongan' => 0,
            'total_penghasilan' => 304000,
            'status_pembayaran' => 'dibayar',
            'metode_pembayaran' => 'Transfer Bank',
        ]);

        PenggajianDetail::create([
            'penggajian_id' => $this->multiRecordSlip->id,
            'target_produksi_id' => $tp1->id,
            'tanggal_produksi' => $tp1->tanggal_produksi->toDateString(),
            'kode_pesanan' => $this->pesanan->kode_pesanan,
            'nama_item' => $this->detail->nama_item,
            'target_pcs' => 20,
            'jumlah_pcs_target_selesai' => 20,
            'tarif_borongan' => 10000,
            'gaji_pokok' => 200000,
            'jumlah_pcs_lembur' => 0,
            'tarif_bonus_lembur' => 2000,
            'bonus_lembur' => 0,
            'subtotal_penghasilan' => 200000,
        ]);

        PenggajianDetail::create([
            'penggajian_id' => $this->multiRecordSlip->id,
            'target_produksi_id' => $tp2->id,
            'tanggal_produksi' => $tp2->tanggal_produksi->toDateString(),
            'kode_pesanan' => $this->pesanan->kode_pesanan,
            'nama_item' => $this->detail->nama_item,
            'target_pcs' => 10,
            'jumlah_pcs_target_selesai' => 10,
            'tarif_borongan' => 10000,
            'gaji_pokok' => 100000,
            'jumlah_pcs_lembur' => 2,
            'tarif_bonus_lembur' => 2000,
            'bonus_lembur' => 4000,
            'subtotal_penghasilan' => 104000,
        ]);
    }

    public function test_guest_cannot_access_ai_assistant_routes(): void
    {
        $session = AiChatSession::create([
            'user_id' => $this->admin->id,
            'title' => 'Sesi Admin',
            'model_used' => 'llama3.2:3b',
        ]);

        $this->get(route('ai-assistant.index'))->assertRedirect(route('login'));
        $this->get(route('ai-assistant.status'))->assertRedirect(route('login'));
        $this->post(route('ai-assistant.chat'), ['message' => 'Halo'])->assertRedirect(route('login'));
        $this->delete(route('ai-assistant.sessions.destroy', $session))->assertRedirect(route('login'));
    }

    public function test_index_and_status_reflect_online_ollama(): void
    {
        Http::fake([
            '*/api/tags' => Http::response([
                'models' => [
                    ['name' => 'llama3.2:3b'],
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->get(route('ai-assistant.index'))
            ->assertOk()
            ->assertSee('AI Assistant')
            ->assertSee('Ollama Aktif')
            ->assertSee('llama3.2:3b')
            ->assertSee('Percakapan Baru')
            ->assertSee('Ringkasan Operasional');

        $this->actingAs($this->admin)
            ->getJson(route('ai-assistant.status'))
            ->assertOk()
            ->assertJson([
                'online' => true,
                'model_available' => true,
                'model' => 'llama3.2:3b',
            ]);
    }

    public function test_index_and_status_reflect_missing_model_warning(): void
    {
        Http::fake([
            '*/api/tags' => Http::response([
                'models' => [
                    ['name' => 'qwen2.5-coder:3b'],
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->get(route('ai-assistant.index'))
            ->assertOk()
            ->assertSee('Model llama3.2:3b belum siap');

        $this->actingAs($this->admin)
            ->getJson(route('ai-assistant.status'))
            ->assertOk()
            ->assertJson([
                'online' => true,
                'model_available' => false,
                'model' => 'llama3.2:3b',
            ]);
    }

    public function test_index_and_status_handle_offline_ollama(): void
    {
        Http::fake([
            '*/api/tags' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $this->actingAs($this->admin)
            ->get(route('ai-assistant.index'))
            ->assertOk()
            ->assertSee('Ollama Offline');

        $this->actingAs($this->admin)
            ->getJson(route('ai-assistant.status'))
            ->assertOk()
            ->assertJson([
                'online' => false,
                'model_available' => false,
                'model' => 'llama3.2:3b',
            ]);
    }

    public function test_chat_creates_session_persists_messages_and_injects_live_rag_context(): void
    {
        Http::fake([
            '*/api/chat' => Http::response([
                'model' => 'llama3.2:3b',
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Saat ini terdapat 1 SPK aktif (SPK-2026-0701) dan total gaji borongan tercatat Rp 304.000.',
                ],
            ], 200),
        ]);

        $prompt = 'Berikan ringkasan operasional CV Prasty Mandiri hari ini: pesanan SPK aktif, progres produksi, dan kondisi penggajian.';

        $response = $this->actingAs($this->admin)
            ->postJson(route('ai-assistant.chat'), [
                'message' => $prompt,
            ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('assistant_message.role', 'assistant')
            ->assertJsonPath('assistant_message.status', 'completed')
            ->assertJsonPath('assistant_message.model_name', 'llama3.2:3b')
            ->assertJsonPath('assistant_message.context_sources', [
                'Bobot Divisi & Aturan Sistem',
                'Pesanan (SPK)',
                'Target & Hasil Produksi',
                'Penggajian Borongan',
            ]);

        $session = AiChatSession::firstOrFail();
        $this->assertSame($this->admin->id, $session->user_id);
        $this->assertDatabaseCount('ai_chat_messages', 2);
        $this->assertDatabaseHas('ai_chat_messages', [
            'ai_chat_session_id' => $session->id,
            'role' => 'user',
            'content' => $prompt,
            'status' => 'completed',
        ]);

        Http::assertSent(function (ClientRequest $req): bool {
            $messages = $req['messages'] ?? [];
            $systemContent = $messages[0]['content'] ?? '';

            return str_contains($req->url(), '/api/chat')
                && ($req['model'] ?? '') === 'llama3.2:3b'
                && ($req['stream'] ?? true) === false
                && str_contains($systemContent, 'SPK-2026-0701')
                && str_contains($systemContent, 'Rp 304.000')
                && str_contains($systemContent, 'PENGGAJIAN BORONGAN KARYAWAN')
                && ! str_contains($systemContent, 'Budi Rahasia')
                && ! str_contains($systemContent, '081234567777')
                && ! str_contains($systemContent, '01.234.567.8-999.000');
        });
    }

    public function test_chat_includes_completed_history_and_excludes_failed_messages(): void
    {
        $session = AiChatSession::create([
            'user_id' => $this->admin->id,
            'title' => 'Diskusi SPK',
            'model_used' => 'llama3.2:3b',
        ]);

        AiChatMessage::create([
            'ai_chat_session_id' => $session->id,
            'role' => 'user',
            'content' => 'Pertanyaan lama selesai',
            'status' => 'completed',
        ]);

        AiChatMessage::create([
            'ai_chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Jawaban lama selesai',
            'status' => 'completed',
        ]);

        AiChatMessage::create([
            'ai_chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'PESAN_GAGAL_RAHASIA',
            'status' => 'failed',
        ]);

        Http::fake([
            '*/api/chat' => Http::response([
                'model' => 'llama3.2:3b',
                'message' => ['role' => 'assistant', 'content' => 'Jawaban lanjutan.'],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('ai-assistant.chat'), [
                'session_id' => $session->id,
                'message' => 'Pertanyaan lanjutan',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('session.id', $session->id);

        Http::assertSent(function (ClientRequest $req): bool {
            $contents = collect($req['messages'] ?? [])->pluck('content')->implode("\n");

            return str_contains($contents, 'Pertanyaan lama selesai')
                && str_contains($contents, 'Jawaban lama selesai')
                && str_contains($contents, 'Pertanyaan lanjutan')
                && ! str_contains($contents, 'PESAN_GAGAL_RAHASIA');
        });
    }

    public function test_chat_returns_503_and_logs_failed_status_when_ollama_unreachable(): void
    {
        Http::fake([
            '*/api/chat' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('ai-assistant.chat'), [
                'message' => 'Cek SPK aktif',
            ])
            ->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('assistant_message.status', 'failed');

        $this->assertDatabaseHas('ai_chat_messages', [
            'role' => 'assistant',
            'status' => 'failed',
        ]);
    }

    public function test_chat_validation_rejects_empty_and_oversized_messages(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('ai-assistant.chat'), ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);

        $this->actingAs($this->admin)
            ->postJson(route('ai-assistant.chat'), ['message' => str_repeat('a', 1501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    }

    public function test_session_ownership_and_delete_are_enforced(): void
    {
        $otherSession = AiChatSession::create([
            'user_id' => $this->otherAdmin->id,
            'title' => 'Sesi Milik User Lain',
            'model_used' => 'llama3.2:3b',
        ]);

        $ownSession = AiChatSession::create([
            'user_id' => $this->admin->id,
            'title' => 'Sesi Milik Sendiri',
            'model_used' => 'llama3.2:3b',
        ]);

        Http::fake([
            '*/api/tags' => Http::response(['models' => [['name' => 'llama3.2:3b']]], 200),
        ]);

        $this->actingAs($this->admin)
            ->get(route('ai-assistant.index', ['session' => $otherSession->id]))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson(route('ai-assistant.chat'), [
                'session_id' => $otherSession->id,
                'message' => 'Coba masuk',
            ])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->deleteJson(route('ai-assistant.sessions.destroy', $otherSession))
            ->assertNotFound();

        $this->assertDatabaseHas('ai_chat_sessions', ['id' => $otherSession->id]);

        // Hapus sesi sendiri (JSON)
        $this->actingAs($this->admin)
            ->deleteJson(route('ai-assistant.sessions.destroy', $ownSession))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseMissing('ai_chat_sessions', ['id' => $ownSession->id]);

        // Hapus sesi sendiri (redirect non-JSON)
        $ownSession2 = AiChatSession::create([
            'user_id' => $this->admin->id,
            'title' => 'Sesi Redirect',
            'model_used' => 'llama3.2:3b',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('ai-assistant.sessions.destroy', $ownSession2))
            ->assertRedirect(route('ai-assistant.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('ai_chat_sessions', ['id' => $ownSession2->id]);
    }

    public function test_rag_context_isolates_theory_joins_multi_slip_and_protects_privacy(): void
    {
        $service = app(AiContextService::class);

        // 1) Pertanyaan teori & rumus -> hanya Bobot Divisi & Aturan Sistem
        $theory = $service->build('Jelaskan alur 5 divisi konveksi dan rumus pembagian upah borongan serta bobot divisi aktif.');
        $this->assertSame(['Bobot Divisi & Aturan Sistem'], $theory['sources']);
        $this->assertStringContainsString('Cutting (18%)', $theory['context']);
        $this->assertStringContainsString('Penjahit (40%)', $theory['context']);
        $this->assertStringContainsString('gaji_pokok = pcs_normal x (tarif_borongan_spk x bobot_divisi)', $theory['context']);

        // 2) Detail SPK spesifik
        $spk = $service->build('Cek progres SPK-2026-0701');
        $this->assertContains('Detail SPK', $spk['sources']);
        $this->assertStringContainsString('SPK-2026-0701', $spk['context']);
        $this->assertStringContainsString('Cutting: 20/40', $spk['context']);

        // 3) Slip multi-record (target_produksi_id = null) tetap menemukan SPK via penggajian_details
        $slip = $service->build('Rincian slip ' . $this->multiRecordSlip->kode_slip);
        $this->assertContains('Penggajian Borongan', $slip['sources']);
        $this->assertStringContainsString($this->multiRecordSlip->kode_slip, $slip['context']);
        $this->assertStringContainsString('Rp 304.000', $slip['context']);
        $this->assertStringContainsString('SPK-2026-0701', $slip['context']);

        // 4) Privasi data pengukuran: umum tidak membocorkan nama pemakai, spesifik baru tampil
        $measureGeneral = $service->build('Berapa rekap data pengukuran saat ini?');
        $this->assertContains('Data Pengukuran', $measureGeneral['sources']);
        $this->assertStringContainsString('Lebar Bahu', $measureGeneral['context']);
        $this->assertStringContainsString('Lingkar Dada', $measureGeneral['context']);
        $this->assertStringNotContainsString('Budi Rahasia', $measureGeneral['context']);

        $measureNamed = $service->build('Cek data ukuran atas nama Budi Rahasia');
        $this->assertStringContainsString('Budi Rahasia', $measureNamed['context']);

        // 5) Data sensitif karyawan/pelanggan (no_hp, npwp) tidak ikut terkirim
        $karyawan = $service->build('Daftar karyawan divisi Penjahit');
        $this->assertStringNotContainsString('081234567777', $karyawan['context']);

        $pelanggan = $service->build('Daftar pelanggan Dinas');
        $this->assertStringNotContainsString('01.234.567.8-999.000', $pelanggan['context']);
        $this->assertStringNotContainsString('081234567999', $pelanggan['context']);
    }
}