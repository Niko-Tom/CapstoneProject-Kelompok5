<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Penggajian extends Model
{
    protected $table = 'penggajians';

    public const STATUS_OPTIONS = [
        'pending' => 'Menunggu Pembayaran',
        'dibayar' => 'Sudah Dibayar',
    ];

    public const METODE_PEMBAYARAN_OPTIONS = [
        'Transfer Bank' => 'Transfer Bank',
        'Tunai' => 'Tunai (Cash Workshop)',
    ];

    /**
     * Proporsi bawaan pembagian tarif borongan per 1 pcs baju ke 5 divisi kerja (total = 100%).
     * Nilai aktif dibaca secara dinamis dari tabel `bobot_divisis` di database;
     * konstanta ini hanya sebagai nilai default & fallback jika tabel belum terisi.
     */
    public const BOBOT_DIVISI = [
        'Cutting' => 0.18,
        'Bordir' => 0.18,
        'Penjahit' => 0.40,
        'Finishing' => 0.12,
        'Tukang Press' => 0.12,
    ];

    private const BOBOT_CACHE_KEY = 'penggajian.bobot_divisi_map';

    public static function clearBobotCache(): void
    {
        if (function_exists('app') && app()->bound(self::BOBOT_CACHE_KEY)) {
            app()->forgetInstance(self::BOBOT_CACHE_KEY);
        }
    }

    /**
     * Ambil peta bobot aktif per divisi dalam bentuk desimal (misal 0.60 untuk 60%)
     * dari tabel `bobot_divisis` secara dinamis dengan cache per-request container.
     *
     * @return array<string, float>
     */
    public static function bobotDivisiMap(): array
    {
        if (function_exists('app') && app()->bound(self::BOBOT_CACHE_KEY)) {
            /** @var array<string, float> $cached */
            $cached = app()->make(self::BOBOT_CACHE_KEY);

            return $cached;
        }

        $resolved = self::BOBOT_DIVISI;

        try {
            if (Schema::hasTable('bobot_divisis')) {
                $rows = BobotDivisi::query()
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->pluck('persentase', 'bagian');

                if ($rows->isNotEmpty()) {
                    $resolved = [];
                    foreach ($rows as $bagian => $persen) {
                        $resolved[(string) $bagian] = round(((float) $persen) / 100, 4);
                    }
                    foreach (self::BOBOT_DIVISI as $bagian => $defaultRatio) {
                        if (! array_key_exists($bagian, $resolved)) {
                            $resolved[$bagian] = $defaultRatio;
                        }
                    }
                }
            }
        } catch (\Throwable) {
            $resolved = self::BOBOT_DIVISI;
        }

        if (function_exists('app')) {
            app()->instance(self::BOBOT_CACHE_KEY, $resolved);
        }

        return $resolved;
    }

    public static function bobotDivisi(?string $bagian): float
    {
        $map = self::bobotDivisiMap();

        if ($bagian && array_key_exists($bagian, $map)) {
            return $map[$bagian];
        }

        return 1.0;
    }

    public static function persenBobotDivisi(?string $bagian): float
    {
        return round(self::bobotDivisi($bagian) * 100, 2);
    }

    public static function persenBobotLabel(?string $bagian): string
    {
        return BobotDivisi::formatPersen(self::persenBobotDivisi($bagian));
    }

    public static function tarifUntukDivisi(float $tarifSpk, ?string $bagian): float
    {
        return round(max(0, $tarifSpk) * self::bobotDivisi($bagian), 2);
    }

    protected $fillable = [
        'kode_slip',
        'karyawan_id',
        'target_produksi_id',
        'periode_mulai',
        'periode_selesai',
        'tanggal_penggajian',
        'jumlah_pcs_target_selesai',
        'tarif_borongan',
        'gaji_pokok',
        'jumlah_pcs_lembur',
        'tarif_bonus_lembur',
        'bonus_lembur',
        'potongan',
        'total_penghasilan',
        'status_pembayaran',
        'metode_pembayaran',
        'tanggal_dibayar',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'karyawan_id' => 'integer',
        'target_produksi_id' => 'integer',
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'tanggal_penggajian' => 'date',
        'jumlah_pcs_target_selesai' => 'integer',
        'tarif_borongan' => 'decimal:2',
        'gaji_pokok' => 'decimal:2',
        'jumlah_pcs_lembur' => 'integer',
        'tarif_bonus_lembur' => 'decimal:2',
        'bonus_lembur' => 'decimal:2',
        'potongan' => 'decimal:2',
        'total_penghasilan' => 'decimal:2',
        'tanggal_dibayar' => 'datetime',
        'created_by' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $record) {
            if (empty($record->kode_slip)) {
                $tanggal = $record->tanggal_penggajian instanceof Carbon
                    ? $record->tanggal_penggajian->toDateString()
                    : ($record->tanggal_penggajian ?: now()->toDateString());
                $record->kode_slip = self::generateNextCode($tanggal);
            }
        });

        static::saving(function (self $record) {
            $record->jumlah_pcs_target_selesai = max(0, (int) ($record->jumlah_pcs_target_selesai ?? 0));
            $record->jumlah_pcs_lembur = max(0, (int) ($record->jumlah_pcs_lembur ?? 0));
            $record->potongan = max(0, round((float) ($record->potongan ?? 0), 2));

            $gajiPokok = round((float) ($record->gaji_pokok ?? 0), 2);
            $bonusLembur = round((float) ($record->bonus_lembur ?? 0), 2);
            $record->gaji_pokok = $gajiPokok;
            $record->bonus_lembur = $bonusLembur;
            $record->total_penghasilan = max(0, round(($gajiPokok + $bonusLembur) - (float) $record->potongan, 2));

            if ($record->status_pembayaran === 'dibayar' && $record->tanggal_dibayar === null) {
                $record->tanggal_dibayar = now();
            } elseif ($record->status_pembayaran !== 'dibayar') {
                $record->tanggal_dibayar = null;
            }
        });
    }

    /**
     * Rumus kompensasi borongan (SRS Subbab 3.4.2):
     * - gaji_pokok = jumlah_pcs_target_selesai * tarif_borongan
     * - bonus_lembur = jumlah_pcs_lembur * tarif_bonus_lembur
     * - total_penghasilan = (gaji_pokok + bonus_lembur) - potongan
     *
     * @return array{gaji_pokok: float, bonus_lembur: float, potongan: float, total_penghasilan: float}
     */
    public static function hitungKompensasi(
        int $pcsNormal,
        float $tarifBorongan,
        int $pcsLembur,
        float $tarifBonusLembur,
        float $potongan = 0.0
    ): array {
        $pcsNormal = max(0, $pcsNormal);
        $pcsLembur = max(0, $pcsLembur);
        $tarifBorongan = max(0, $tarifBorongan);
        $tarifBonusLembur = max(0, $tarifBonusLembur);
        $potongan = max(0, round($potongan, 2));

        $gajiPokok = round($pcsNormal * $tarifBorongan, 2);
        $bonusLembur = round($pcsLembur * $tarifBonusLembur, 2);
        $total = max(0, round(($gajiPokok + $bonusLembur) - $potongan, 2));

        return [
            'gaji_pokok' => $gajiPokok,
            'bonus_lembur' => $bonusLembur,
            'potongan' => $potongan,
            'total_penghasilan' => $total,
        ];
    }

    public static function generateNextCode(?string $tanggal = null): string
    {
        $monthStamp = $tanggal
            ? Carbon::parse($tanggal)->format('Ym')
            : now()->format('Ym');
        $prefix = "SLIP-{$monthStamp}-";

        $latestCodes = self::query()
            ->where('kode_slip', 'like', $prefix . '%')
            ->pluck('kode_slip');

        $maxNumber = 0;
        foreach ($latestCodes as $code) {
            if (preg_match('/^SLIP-\d{6}-(\d+)$/', $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        return $prefix . str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Hitung ulang total header penggajian dari seluruh rincian produksi di penggajian_details.
     */
    public function recalculateFromDetails(): void
    {
        $details = $this->details()->get();
        if ($details->isEmpty()) {
            return;
        }

        $pcsNormal = (int) $details->sum('jumlah_pcs_target_selesai');
        $pcsLembur = (int) $details->sum('jumlah_pcs_lembur');
        $gajiPokok = round((float) $details->sum('gaji_pokok'), 2);
        $bonusLembur = round((float) $details->sum('bonus_lembur'), 2);

        $tarifBorongan = $pcsNormal > 0 ? round($gajiPokok / $pcsNormal, 2) : 0.0;
        $tarifBonus = $pcsLembur > 0 ? round($bonusLembur / $pcsLembur, 2) : 0.0;

        $this->update([
            'target_produksi_id' => $details->count() === 1 ? $details->first()->target_produksi_id : null,
            'jumlah_pcs_target_selesai' => $pcsNormal,
            'tarif_borongan' => $tarifBorongan,
            'gaji_pokok' => $gajiPokok,
            'jumlah_pcs_lembur' => $pcsLembur,
            'tarif_bonus_lembur' => $tarifBonus,
            'bonus_lembur' => $bonusLembur,
            'total_penghasilan' => max(0, round(($gajiPokok + $bonusLembur) - (float) $this->potongan, 2)),
        ]);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }

    public function targetProduksi(): BelongsTo
    {
        return $this->belongsTo(TargetProduksi::class, 'target_produksi_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PenggajianDetail::class, 'penggajian_id')->orderBy('tanggal_produksi')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        if ($status && array_key_exists($status, self::STATUS_OPTIONS)) {
            return $query->where('status_pembayaran', $status);
        }

        return $query;
    }

    public function scopeKaryawan(Builder $query, ?string $karyawanId): Builder
    {
        if (! empty($karyawanId)) {
            return $query->where('karyawan_id', $karyawanId);
        }

        return $query;
    }

    public function scopeBagian(Builder $query, ?string $bagian): Builder
    {
        if (! empty($bagian) && array_key_exists($bagian, Karyawan::BAGIAN_OPTIONS)) {
            return $query->whereHas('karyawan', fn (Builder $kq) => $kq->where('bagian', $bagian));
        }

        return $query;
    }

    public function scopePeriode(Builder $query, ?string $periodeKey): Builder
    {
        if (! empty($periodeKey) && $periodeKey !== 'all' && str_contains($periodeKey, '|')) {
            [$start, $end] = explode('|', $periodeKey, 2);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
                return $query->whereDate('periode_mulai', $start)
                    ->whereDate('periode_selesai', $end);
            }
        }

        return $query;
    }

    public function scopeBulan(Builder $query, ?string $yearMonth): Builder
    {
        if (! empty($yearMonth) && preg_match('/^\d{4}-\d{2}$/', $yearMonth)) {
            [$year, $month] = explode('-', $yearMonth);
            return $query->whereYear('tanggal_penggajian', (int) $year)
                ->whereMonth('tanggal_penggajian', (int) $month);
        }

        return $query;
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $term = trim((string) $keyword);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($term) {
            $builder->where('kode_slip', 'like', "%{$term}%")
                ->orWhere('catatan', 'like', "%{$term}%")
                ->orWhereHas('karyawan', function (Builder $kq) use ($term) {
                    $kq->where('nama_lengkap', 'like', "%{$term}%")
                        ->orWhere('nomor_identitas', 'like', "%{$term}%")
                        ->orWhere('bagian', 'like', "%{$term}%");
                })
                ->orWhereHas('details', function (Builder $dq) use ($term) {
                    $dq->where('kode_pesanan', 'like', "%{$term}%")
                        ->orWhere('nama_item', 'like', "%{$term}%");
                });
        });
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_OPTIONS[$this->status_pembayaran] ?? ucfirst((string) $this->status_pembayaran);
    }

    public function getTotalPcsDikerjakanAttribute(): int
    {
        return (int) $this->jumlah_pcs_target_selesai + (int) $this->jumlah_pcs_lembur;
    }

    public function getGajiPokokFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->gaji_pokok, 0, ',', '.');
    }

    public function getBonusLemburFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->bonus_lembur, 0, ',', '.');
    }

    public function getPotonganFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->potongan, 0, ',', '.');
    }

    public function getTotalPenghasilanFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->total_penghasilan, 0, ',', '.');
    }

    public function getPeriodeLabelAttribute(): string
    {
        if (! $this->periode_mulai || ! $this->periode_selesai) {
            return $this->tanggal_penggajian?->translatedFormat('d M Y') ?? '-';
        }

        if ($this->periode_mulai->isSameDay($this->periode_selesai)) {
            return $this->periode_mulai->translatedFormat('d M Y');
        }

        return $this->periode_mulai->translatedFormat('d M') . ' – ' . $this->periode_selesai->translatedFormat('d M Y');
    }
}
