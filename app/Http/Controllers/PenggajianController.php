<?php

namespace App\Http\Controllers;

use App\Http\Requests\GeneratePenggajianRequest;
use App\Http\Requests\UpdateBobotDivisiRequest;
use App\Http\Requests\UpdatePenggajianRequest;
use App\Models\BobotDivisi;
use App\Models\Karyawan;
use App\Models\Penggajian;
use App\Models\PenggajianDetail;
use App\Models\TargetProduksi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenggajianController extends Controller
{
    public function index(Request $request): View
    {
        // Daftar seluruh periode penggajian yang tersedia (terbaru dulu)
        $periodRows = Penggajian::query()
            ->select('periode_mulai', 'periode_selesai')
            ->distinct()
            ->orderByDesc('periode_selesai')
            ->orderByDesc('periode_mulai')
            ->get();

        $availablePeriods = [];
        foreach ($periodRows as $pr) {
            if (! $pr->periode_mulai || ! $pr->periode_selesai) {
                continue;
            }
            $start = $pr->periode_mulai instanceof Carbon ? $pr->periode_mulai : Carbon::parse($pr->periode_mulai);
            $end = $pr->periode_selesai instanceof Carbon ? $pr->periode_selesai : Carbon::parse($pr->periode_selesai);
            $key = $start->toDateString() . '|' . $end->toDateString();
            if (! array_key_exists($key, $availablePeriods)) {
                $availablePeriods[$key] = $start->isSameDay($end)
                    ? $start->translatedFormat('d M Y')
                    : $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y');
            }
        }

        // Default otomatis ke periode terbaru agar 1 karyawan = 1 baris (tidak duplikat lintas pekan)
        $rawPeriode = $request->query('periode');
        if ($rawPeriode === null) {
            $selectedPeriode = array_key_first($availablePeriods) ?? 'all';
        } else {
            $selectedPeriode = trim((string) $rawPeriode);
            if ($selectedPeriode === '') {
                $selectedPeriode = 'all';
            }
        }

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'periode' => $selectedPeriode,
            'bulan' => trim((string) $request->query('bulan', '')),
            'bagian' => trim((string) $request->query('bagian', '')),
            'status' => trim((string) $request->query('status', '')),
            'karyawan_id' => trim((string) $request->query('karyawan_id', '')),
        ];

        $query = Penggajian::query()
            ->with(['karyawan'])
            ->withCount('details');

        $this->applyFilters($query, $filters);

        $penggajians = $query
            ->orderByDesc('periode_selesai')
            ->orderBy('karyawan_id')
            ->paginate(10)
            ->withQueryString();

        // Hitung KPI periode/filter terpilih
        $statsQuery = Penggajian::query();
        $this->applyFilters($statsQuery, $filters);
        $inScope = $statsQuery->get();

        $totalNormal = (int) $inScope->sum('jumlah_pcs_target_selesai');
        $totalLembur = (int) $inScope->sum('jumlah_pcs_lembur');
        $totalPcs = $totalNormal + $totalLembur;
        $totalGajiPokok = (float) $inScope->sum('gaji_pokok');
        $totalBonus = (float) $inScope->sum('bonus_lembur');
        $totalPenghasilan = (float) $inScope->sum('total_penghasilan');
        $totalKaryawanTerhitung = $inScope->pluck('karyawan_id')->unique()->count();

        // Daftar periode slip eksisting beserta daftar karyawan di tiap periode (untuk validasi overlap live di modal)
        $existingPeriodsMeta = [];
        $allSlipPeriodRows = Penggajian::query()
            ->select('periode_mulai', 'periode_selesai', 'karyawan_id')
            ->whereNotNull('periode_mulai')
            ->whereNotNull('periode_selesai')
            ->orderByDesc('periode_selesai')
            ->orderByDesc('periode_mulai')
            ->get();

        foreach ($allSlipPeriodRows as $row) {
            $pStart = $row->periode_mulai instanceof Carbon ? $row->periode_mulai : Carbon::parse($row->periode_mulai);
            $pEnd = $row->periode_selesai instanceof Carbon ? $row->periode_selesai : Carbon::parse($row->periode_selesai);
            $pKey = $pStart->toDateString() . '|' . $pEnd->toDateString();

            if (! array_key_exists($pKey, $existingPeriodsMeta)) {
                $existingPeriodsMeta[$pKey] = [
                    'start' => $pStart->toDateString(),
                    'end' => $pEnd->toDateString(),
                    'label' => $pStart->isSameDay($pEnd)
                        ? $pStart->translatedFormat('d M Y')
                        : $pStart->translatedFormat('d M') . ' – ' . $pEnd->translatedFormat('d M Y'),
                    'karyawan_ids' => [],
                ];
            }

            $kryId = (int) $row->karyawan_id;
            if (! in_array($kryId, $existingPeriodsMeta[$pKey]['karyawan_ids'], true)) {
                $existingPeriodsMeta[$pKey]['karyawan_ids'][] = $kryId;
            }
        }
        $existingPeriodsMeta = array_values($existingPeriodsMeta);

        // Informasi catatan produksi siap digaji (belum masuk slip mana pun)
        $siapDigajiRecords = TargetProduksi::query()
            ->siapDigaji()
            ->select('id', 'karyawan_id', 'tanggal_produksi')
            ->orderBy('tanggal_produksi')
            ->get();

        $unpaidRecordsMeta = $siapDigajiRecords
            ->map(function (TargetProduksi $tp): array {
                $dt = $tp->tanggal_produksi instanceof Carbon
                    ? $tp->tanggal_produksi->toDateString()
                    : Carbon::parse($tp->tanggal_produksi)->toDateString();

                return [
                    'karyawan_id' => (int) $tp->karyawan_id,
                    'date' => $dt,
                ];
            })
            ->values()
            ->all();

        $siapDigajiCount = count($unpaidRecordsMeta);
        $siapDigajiKaryawanIds = collect($unpaidRecordsMeta)
            ->pluck('karyawan_id')
            ->unique()
            ->values()
            ->all();
        $siapDigajiKaryawanCount = count($siapDigajiKaryawanIds);
        $earliestUnpaid = collect($unpaidRecordsMeta)->min('date');
        $latestUnpaid = collect($unpaidRecordsMeta)->max('date');
        $latestExistingPeriodEnd = Penggajian::query()->max('periode_selesai');

        // Default Periode Baru: mulai 1 hari setelah periode sebelumnya selesai (tanpa overlap!)
        $nextSafeStart = $latestExistingPeriodEnd
            ? Carbon::parse($latestExistingPeriodEnd)->addDay()
            : ($earliestUnpaid ? Carbon::parse($earliestUnpaid) : now()->subDays(6));

        $defaultNewStartStr = $nextSafeStart->toDateString();
        $defaultNewEndCarbon = ($latestUnpaid && $latestUnpaid >= $defaultNewStartStr)
            ? Carbon::parse($latestUnpaid)
            : $nextSafeStart->copy()->addDays(6);
        $defaultNewEndStr = $defaultNewEndCarbon->toDateString();
        $defaultNewPayDateStr = $defaultNewEndCarbon->copy()->addDay()->toDateString();

        $earliestDateStr = $earliestUnpaid ? Carbon::parse($earliestUnpaid)->toDateString() : $defaultNewStartStr;
        $latestDateStr = $latestUnpaid ? Carbon::parse($latestUnpaid)->toDateString() : $defaultNewEndStr;
        $earliestCarbon = Carbon::parse($earliestDateStr);
        $latestCarbon = Carbon::parse($latestDateStr);
        $unpaidRangeLabel = $earliestCarbon->isSameDay($latestCarbon)
            ? $earliestCarbon->translatedFormat('d M Y')
            : $earliestCarbon->translatedFormat('d M') . ' – ' . $latestCarbon->translatedFormat('d M Y');
        $latestPeriodLabel = $existingPeriodsMeta[0]['label'] ?? null;
        $latestPeriodEndStr = $latestExistingPeriodEnd ? Carbon::parse($latestExistingPeriodEnd)->toDateString() : null;

        // Metadata periode yang sedang aktif di tabel (untuk tombol "+ Tambah Karyawan" pada periode eksisting)
        $selectedPeriodMeta = null;
        if ($selectedPeriode !== 'all' && str_contains($selectedPeriode, '|')) {
            [$selStart, $selEnd] = explode('|', $selectedPeriode, 2);
            $matchedPeriod = collect($existingPeriodsMeta)->first(
                fn (array $p) => $p['start'] === $selStart && $p['end'] === $selEnd
            );

            if ($matchedPeriod !== null) {
                $registeredIds = $matchedPeriod['karyawan_ids'];
                $missingRecords = collect($unpaidRecordsMeta)->filter(
                    fn (array $r) => $r['date'] >= $selStart
                        && $r['date'] <= $selEnd
                        && ! in_array($r['karyawan_id'], $registeredIds, true)
                );
                $missingKaryawanIds = $missingRecords->pluck('karyawan_id')->unique()->values()->all();

                $selectedPeriodMeta = [
                    'start' => $selStart,
                    'end' => $selEnd,
                    'pay_date' => Carbon::parse($selEnd)->addDay()->toDateString(),
                    'label' => $matchedPeriod['label'],
                    'registered_karyawan_ids' => $registeredIds,
                    'missing_karyawan_ids' => $missingKaryawanIds,
                    'missing_karyawan_count' => count($missingKaryawanIds),
                    'missing_record_count' => $missingRecords->count(),
                    'can_add_karyawan' => count($missingKaryawanIds) > 0,
                ];
            }
        }

        $bagianOrder = array_keys(Karyawan::BAGIAN_OPTIONS);
        $karyawans = Karyawan::query()
            ->orderBy('nama_lengkap')
            ->get()
            ->sortBy(fn (Karyawan $k) => [
                array_search($k->bagian, $bagianOrder, true) === false ? 99 : array_search($k->bagian, $bagianOrder, true),
                $k->nama_lengkap,
            ])
            ->values();

        $bobotDivisiRows = BobotDivisi::ensureDefaultsExist();

        return view('penggajian.index', [
            'penggajians' => $penggajians,
            'filters' => $filters,
            'availablePeriods' => $availablePeriods,
            'selectedPeriodeLabel' => $availablePeriods[$selectedPeriode] ?? 'Semua Periode',
            'bagianOptions' => Karyawan::BAGIAN_OPTIONS,
            'bobotDivisiRows' => $bobotDivisiRows,
            'bobotDivisiDefaults' => collect(BobotDivisi::DEFAULT_ROWS)->pluck('persentase', 'bagian')->all(),
            'statusOptions' => Penggajian::STATUS_OPTIONS,
            'metodeOptions' => Penggajian::METODE_PEMBAYARAN_OPTIONS,
            'karyawans' => $karyawans,
            'stats' => [
                'total_karyawan' => $totalKaryawanTerhitung,
                'total_slip' => $inScope->count(),
                'total_normal' => $totalNormal,
                'total_lembur' => $totalLembur,
                'total_pcs' => $totalPcs,
                'total_gaji_pokok' => $totalGajiPokok,
                'total_bonus' => $totalBonus,
                'total_penghasilan' => $totalPenghasilan,
                'count_pending' => $inScope->where('status_pembayaran', 'pending')->count(),
                'count_dibayar' => $inScope->where('status_pembayaran', 'dibayar')->count(),
            ],
            'existingPeriodsMeta' => $existingPeriodsMeta,
            'unpaidRecordsMeta' => $unpaidRecordsMeta,
            'selectedPeriodMeta' => $selectedPeriodMeta,
            'unpaidInfo' => [
                'count' => $siapDigajiCount,
                'karyawan_count' => $siapDigajiKaryawanCount,
                'karyawan_ids' => $siapDigajiKaryawanIds,
                'earliest' => $earliestDateStr,
                'latest' => $latestDateStr,
                'range_label' => $unpaidRangeLabel,
                'next_safe_start' => $defaultNewStartStr,
                'default_new_start' => $defaultNewStartStr,
                'default_new_end' => $defaultNewEndStr,
                'default_new_pay_date' => $defaultNewPayDateStr,
                'latest_period_label' => $latestPeriodLabel,
                'latest_period_end' => $latestPeriodEndStr,
            ],
        ]);
    }

    public function generate(GeneratePenggajianRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $reqStart = $validated['periode_mulai'];
        $reqEnd = $validated['periode_selesai'];
        $targetKaryawanId = ! empty($validated['karyawan_id']) ? (int) $validated['karyawan_id'] : null;

        // 1) Tolak tegas jika rentang tanggal tumpang tindih (overlap) secara parsial dengan periode slip yang sudah ada
        $overlappingSlips = Penggajian::query()
            ->select('periode_mulai', 'periode_selesai', 'karyawan_id')
            ->whereNotNull('periode_mulai')
            ->whereNotNull('periode_selesai')
            ->whereDate('periode_mulai', '<=', $reqEnd)
            ->whereDate('periode_selesai', '>=', $reqStart)
            ->orderBy('periode_mulai')
            ->get();

        $partialConflicts = [];
        $exactPeriodKaryawanIds = [];
        $latestConflictEnd = null;

        foreach ($overlappingSlips as $slipRow) {
            $sStart = $slipRow->periode_mulai instanceof Carbon ? $slipRow->periode_mulai : Carbon::parse($slipRow->periode_mulai);
            $sEnd = $slipRow->periode_selesai instanceof Carbon ? $slipRow->periode_selesai : Carbon::parse($slipRow->periode_selesai);
            $sStartStr = $sStart->toDateString();
            $sEndStr = $sEnd->toDateString();

            if ($sStartStr === $reqStart && $sEndStr === $reqEnd) {
                $exactPeriodKaryawanIds[] = (int) $slipRow->karyawan_id;
                continue;
            }

            $label = $sStart->isSameDay($sEnd)
                ? $sStart->translatedFormat('d M Y')
                : $sStart->translatedFormat('d M') . ' – ' . $sEnd->translatedFormat('d M Y');
            $partialConflicts[$sStartStr . '|' . $sEndStr] = $label;

            if ($latestConflictEnd === null || $sEnd->gt($latestConflictEnd)) {
                $latestConflictEnd = $sEnd->copy();
            }
        }

        if (! empty($partialConflicts)) {
            $conflictText = implode(', ', array_values($partialConflicts));
            $suggestion = $latestConflictEnd
                ? ' Pilih tanggal mulai setelah ' . $latestConflictEnd->translatedFormat('d M Y') . ' atau sesuaikan dengan rentang catatan yang belum digaji.'
                : '';

            return redirect()
                ->route('penggajian.index')
                ->withInput(array_merge($request->all(), ['_form_type' => 'generate']))
                ->withErrors([
                    'periode_mulai' => "Rentang periode bertabrakan (overlap) dengan periode slip yang sudah ada: {$conflictText}.{$suggestion}",
                ]);
        }

        $recordsQuery = TargetProduksi::query()
            ->with(['karyawan', 'detailPesanan.pesanan'])
            ->siapDigaji()
            ->whereDate('tanggal_produksi', '>=', $reqStart)
            ->whereDate('tanggal_produksi', '<=', $reqEnd)
            ->orderBy('karyawan_id')
            ->orderBy('tanggal_produksi')
            ->orderBy('id');

        if ($targetKaryawanId !== null) {
            $recordsQuery->where('karyawan_id', $targetKaryawanId);
        }

        $records = $recordsQuery->get();

        if ($records->isEmpty()) {
            return redirect()
                ->route('penggajian.index')
                ->with('error', 'Tidak ada catatan produksi siap digaji pada periode yang dipilih (seluruh catatan sudah masuk slip gaji atau belum ada realisasi hasil).');
        }

        // 2) Untuk periode persis sama yang sudah ada: cegah duplikasi slip bagi karyawan yang sudah terdaftar di periode tersebut
        $exactPeriodKaryawanIds = array_values(array_unique($exactPeriodKaryawanIds));
        if (! empty($exactPeriodKaryawanIds)) {
            $reqStartCarbon = Carbon::parse($reqStart);
            $reqEndCarbon = Carbon::parse($reqEnd);
            $reqPeriodLabel = $reqStartCarbon->isSameDay($reqEndCarbon)
                ? $reqStartCarbon->translatedFormat('d M Y')
                : $reqStartCarbon->translatedFormat('d M') . ' – ' . $reqEndCarbon->translatedFormat('d M Y');

            if ($targetKaryawanId !== null && in_array($targetKaryawanId, $exactPeriodKaryawanIds, true)) {
                return redirect()
                    ->route('penggajian.index')
                    ->withInput(array_merge($request->all(), ['_form_type' => 'generate']))
                    ->withErrors([
                        'periode_mulai' => "Karyawan tersebut sudah memiliki slip gaji pada periode {$reqPeriodLabel}. Gunakan tombol Hitung Ulang Data di halaman Rincian Slip jika ada catatan produksi susulan.",
                    ]);
            }

            $records = $records->reject(fn (TargetProduksi $tp) => in_array((int) $tp->karyawan_id, $exactPeriodKaryawanIds, true))->values();

            if ($records->isEmpty()) {
                return redirect()
                    ->route('penggajian.index')
                    ->withInput(array_merge($request->all(), ['_form_type' => 'generate']))
                    ->withErrors([
                        'periode_mulai' => "Seluruh karyawan pada periode {$reqPeriodLabel} sudah memiliki slip gaji. Buka Rincian Slip terkait lalu klik Hitung Ulang Data untuk memasukkan catatan produksi susulan.",
                    ]);
            }
        }

        $createdCount = 0;
        $totalNominal = 0.0;
        $adminId = Auth::id();

        DB::transaction(function () use ($records, $validated, $reqStart, $reqEnd, $adminId, &$createdCount, &$totalNominal): void {
            foreach ($records->groupBy('karyawan_id') as $karyawanId => $group) {
                $totalPcsNormal = 0;
                $totalPcsLembur = 0;
                $totalGajiPokok = 0.0;
                $totalBonusLembur = 0.0;
                $detailPayloads = [];

                foreach ($group as $tp) {
                    $detail = $tp->detailPesanan;
                    $bagian = $tp->karyawan?->bagian;
                    $pcsNormal = (int) $tp->realisasi_target_pcs;
                    $pcsLembur = (int) $tp->pcs_tambahan_lembur;
                    $tarifPokok = Penggajian::tarifUntukDivisi((float) ($detail?->tarif_borongan_pokok ?? 0), $bagian);
                    $tarifBonus = Penggajian::tarifUntukDivisi((float) ($detail?->tarif_bonus_lembur ?? 0), $bagian);

                    $calc = Penggajian::hitungKompensasi($pcsNormal, $tarifPokok, $pcsLembur, $tarifBonus);

                    $totalPcsNormal += $pcsNormal;
                    $totalPcsLembur += $pcsLembur;
                    $totalGajiPokok += $calc['gaji_pokok'];
                    $totalBonusLembur += $calc['bonus_lembur'];

                    $detailPayloads[] = [
                        'target_produksi_id' => $tp->id,
                        'tanggal_produksi' => $tp->tanggal_produksi->toDateString(),
                        'kode_pesanan' => $detail?->pesanan?->kode_pesanan ?? '-',
                        'nama_item' => $detail?->nama_item ?? '-',
                        'target_pcs' => (int) $tp->target_pcs,
                        'jumlah_pcs_target_selesai' => $pcsNormal,
                        'tarif_borongan' => $tarifPokok,
                        'gaji_pokok' => $calc['gaji_pokok'],
                        'jumlah_pcs_lembur' => $pcsLembur,
                        'tarif_bonus_lembur' => $tarifBonus,
                        'bonus_lembur' => $calc['bonus_lembur'],
                        'subtotal_penghasilan' => $calc['total_penghasilan'],
                    ];
                }

                $avgTarifPokok = $totalPcsNormal > 0 ? round($totalGajiPokok / $totalPcsNormal, 2) : 0.0;
                $avgTarifBonus = $totalPcsLembur > 0 ? round($totalBonusLembur / $totalPcsLembur, 2) : 0.0;
                $totalSlip = round($totalGajiPokok + $totalBonusLembur, 2);

                $slip = Penggajian::create([
                    'karyawan_id' => (int) $karyawanId,
                    'target_produksi_id' => count($detailPayloads) === 1 ? $detailPayloads[0]['target_produksi_id'] : null,
                    'periode_mulai' => $reqStart,
                    'periode_selesai' => $reqEnd,
                    'tanggal_penggajian' => $validated['tanggal_penggajian'],
                    'jumlah_pcs_target_selesai' => $totalPcsNormal,
                    'tarif_borongan' => $avgTarifPokok,
                    'gaji_pokok' => round($totalGajiPokok, 2),
                    'jumlah_pcs_lembur' => $totalPcsLembur,
                    'tarif_bonus_lembur' => $avgTarifBonus,
                    'bonus_lembur' => round($totalBonusLembur, 2),
                    'potongan' => 0,
                    'total_penghasilan' => $totalSlip,
                    'status_pembayaran' => 'pending',
                    'metode_pembayaran' => $validated['metode_pembayaran'] ?? 'Transfer Bank',
                    'catatan' => $validated['catatan'] ?? null,
                    'created_by' => $adminId,
                ]);

                foreach ($detailPayloads as $row) {
                    PenggajianDetail::create(array_merge($row, [
                        'penggajian_id' => $slip->id,
                    ]));
                }

                $createdCount++;
                $totalNominal += $totalSlip;
            }
        });

        $nominalText = 'Rp ' . number_format($totalNominal, 0, ',', '.');
        $periodeParam = $reqStart . '|' . $reqEnd;

        return redirect()
            ->route('penggajian.index', ['periode' => $periodeParam])
            ->with('success', "Berhasil menghitung {$createdCount} slip gaji karyawan dari {$records->count()} catatan produksi (Total {$nominalText}).");
    }

    public function show(Penggajian $penggajian): View
    {
        $penggajian->load([
            'karyawan',
            'creator',
            'details.targetProduksi.detailPesanan.pesanan.pelanggan',
        ]);

        // Navigasi Karyawan Sebelumnya / Berikutnya di dalam periode yang sama
        $orderedQuery = Penggajian::query()->orderBy('karyawan_id')->orderBy('id');
        if ($penggajian->periode_mulai && $penggajian->periode_selesai) {
            $orderedQuery
                ->whereDate('periode_mulai', $penggajian->periode_mulai->toDateString())
                ->whereDate('periode_selesai', $penggajian->periode_selesai->toDateString());
        }
        $orderedIds = $orderedQuery->pluck('id')->values();

        $currentIndex = $orderedIds->search($penggajian->id);
        $prevSlipId = ($currentIndex !== false && $currentIndex > 0) ? $orderedIds[$currentIndex - 1] : null;
        $nextSlipId = ($currentIndex !== false && $currentIndex < $orderedIds->count() - 1) ? $orderedIds[$currentIndex + 1] : null;

        $extraUnpaidCount = 0;
        if ($penggajian->status_pembayaran === 'pending' && $penggajian->periode_mulai && $penggajian->periode_selesai) {
            $extraUnpaidCount = TargetProduksi::query()
                ->siapDigaji()
                ->where('karyawan_id', $penggajian->karyawan_id)
                ->whereDate('tanggal_produksi', '>=', $penggajian->periode_mulai->toDateString())
                ->whereDate('tanggal_produksi', '<=', $penggajian->periode_selesai->toDateString())
                ->count();
        }

        $bobotPersen = Penggajian::persenBobotLabel($penggajian->karyawan?->bagian);

        return view('penggajian.show', [
            'penggajian' => $penggajian,
            'prevSlipId' => $prevSlipId,
            'nextSlipId' => $nextSlipId,
            'extraUnpaidCount' => $extraUnpaidCount,
            'bobotPersen' => $bobotPersen,
            'metodeOptions' => Penggajian::METODE_PEMBAYARAN_OPTIONS,
        ]);
    }

    public function printSlip(Penggajian $penggajian): View
    {
        $penggajian->load([
            'karyawan',
            'creator',
            'details.targetProduksi.detailPesanan.pesanan.pelanggan',
        ]);

        return view('penggajian.slip', [
            'penggajian' => $penggajian,
            'bobotPersen' => Penggajian::persenBobotLabel($penggajian->karyawan?->bagian),
        ]);
    }

    public function updateBobotDivisi(UpdateBobotDivisiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $bobotInput = $validated['bobot'];

        DB::transaction(function () use ($bobotInput): void {
            BobotDivisi::ensureDefaultsExist();

            foreach (BobotDivisi::DEFAULT_ROWS as $defaultRow) {
                $bagian = $defaultRow['bagian'];
                if (! array_key_exists($bagian, $bobotInput)) {
                    continue;
                }

                BobotDivisi::where('bagian', $bagian)->update([
                    'persentase' => round((float) $bobotInput[$bagian], 2),
                ]);
            }
        });

        Penggajian::clearBobotCache();

        return redirect()
            ->route('penggajian.index')
            ->with('success', 'Bobot penggajian per divisi berhasil diperbarui! Slip lama yang sudah dibayar tetap aman terkunci, sedangkan slip baru (dan slip Menunggu setelah Hitung Ulang) otomatis memakai bobot terbaru.');
    }

    public function update(UpdatePenggajianRequest $request, Penggajian $penggajian): RedirectResponse
    {
        if ($penggajian->status_pembayaran === 'dibayar') {
            return redirect()
                ->route('penggajian.show', $penggajian)
                ->with('error', "Slip gaji {$penggajian->kode_slip} sudah berstatus Dibayar sehingga nominalnya terkunci.");
        }

        $validated = $request->validated();

        $penggajian->update([
            'tanggal_penggajian' => $validated['tanggal_penggajian'],
            'potongan' => round((float) ($validated['potongan'] ?? 0), 2),
            'metode_pembayaran' => $validated['metode_pembayaran'] ?? $penggajian->metode_pembayaran,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()
            ->route('penggajian.show', $penggajian)
            ->with('success', "Perubahan slip gaji {$penggajian->kode_slip} berhasil disimpan.");
    }

    public function recalculate(Penggajian $penggajian): RedirectResponse
    {
        if ($penggajian->status_pembayaran === 'dibayar') {
            return redirect()
                ->route('penggajian.show', $penggajian)
                ->with('error', "Slip gaji {$penggajian->kode_slip} sudah dibayar dan tidak dapat dihitung ulang.");
        }

        $addedCount = 0;

        DB::transaction(function () use ($penggajian, &$addedCount): void {
            $bagian = $penggajian->karyawan?->bagian;

            // Segarkan tarif rincian eksisting pada slip Menunggu agar selaras dengan bobot divisi terbaru
            $existingDetails = $penggajian->details()->with(['targetProduksi.detailPesanan'])->get();
            foreach ($existingDetails as $existingDet) {
                $detailSpk = $existingDet->targetProduksi?->detailPesanan;
                if (! $detailSpk) {
                    continue;
                }

                $newTarifPokok = Penggajian::tarifUntukDivisi((float) $detailSpk->tarif_borongan_pokok, $bagian);
                $newTarifBonus = Penggajian::tarifUntukDivisi((float) $detailSpk->tarif_bonus_lembur, $bagian);

                if ((float) $existingDet->tarif_borongan !== $newTarifPokok || (float) $existingDet->tarif_bonus_lembur !== $newTarifBonus) {
                    $existingDet->tarif_borongan = $newTarifPokok;
                    $existingDet->tarif_bonus_lembur = $newTarifBonus;
                    $existingDet->save();
                }
            }

            if ($penggajian->periode_mulai && $penggajian->periode_selesai) {
                $newRecords = TargetProduksi::query()
                    ->with(['detailPesanan.pesanan'])
                    ->siapDigaji()
                    ->where('karyawan_id', $penggajian->karyawan_id)
                    ->whereDate('tanggal_produksi', '>=', $penggajian->periode_mulai->toDateString())
                    ->whereDate('tanggal_produksi', '<=', $penggajian->periode_selesai->toDateString())
                    ->orderBy('tanggal_produksi')
                    ->get();

                foreach ($newRecords as $tp) {
                    $detail = $tp->detailPesanan;
                    PenggajianDetail::create([
                        'penggajian_id' => $penggajian->id,
                        'target_produksi_id' => $tp->id,
                        'tanggal_produksi' => $tp->tanggal_produksi->toDateString(),
                        'kode_pesanan' => $detail?->pesanan?->kode_pesanan ?? '-',
                        'nama_item' => $detail?->nama_item ?? '-',
                        'target_pcs' => (int) $tp->target_pcs,
                        'jumlah_pcs_target_selesai' => (int) $tp->realisasi_target_pcs,
                        'tarif_borongan' => Penggajian::tarifUntukDivisi((float) ($detail?->tarif_borongan_pokok ?? 0), $bagian),
                        'jumlah_pcs_lembur' => (int) $tp->pcs_tambahan_lembur,
                        'tarif_bonus_lembur' => Penggajian::tarifUntukDivisi((float) ($detail?->tarif_bonus_lembur ?? 0), $bagian),
                    ]);
                    $addedCount++;
                }
            }

            $penggajian->recalculateFromDetails();
        });

        $suffix = $addedCount > 0
            ? " ({$addedCount} catatan produksi baru ikut dimasukkan)."
            : ' — seluruh angka sudah sinkron.';

        return redirect()
            ->route('penggajian.show', $penggajian)
            ->with('success', "Slip gaji {$penggajian->kode_slip} berhasil dihitung ulang{$suffix}");
    }

    public function markPaid(Request $request, Penggajian $penggajian): RedirectResponse
    {
        if ($penggajian->status_pembayaran === 'dibayar') {
            return redirect()
                ->route('penggajian.show', $penggajian)
                ->with('success', "Slip gaji {$penggajian->kode_slip} sudah berstatus Dibayar.");
        }

        $validated = $request->validate([
            'metode_pembayaran' => ['nullable', 'string', Rule::in(array_keys(Penggajian::METODE_PEMBAYARAN_OPTIONS))],
        ]);

        $penggajian->update([
            'status_pembayaran' => 'dibayar',
            'metode_pembayaran' => $validated['metode_pembayaran'] ?? ($penggajian->metode_pembayaran ?: 'Transfer Bank'),
            'tanggal_dibayar' => now(),
        ]);

        return redirect()
            ->route('penggajian.show', $penggajian)
            ->with('success', "Slip gaji {$penggajian->kode_slip} untuk {$penggajian->karyawan?->nama_lengkap} berhasil ditandai Sudah Dibayar.");
    }

    public function destroy(Penggajian $penggajian): RedirectResponse
    {
        if ($penggajian->status_pembayaran === 'dibayar') {
            return redirect()
                ->route('penggajian.show', $penggajian)
                ->with('error', "Slip gaji {$penggajian->kode_slip} sudah berstatus Dibayar sehingga tidak dapat dihapus demi integritas arsip keuangan.");
        }

        $kode = $penggajian->kode_slip;
        $penggajian->delete();

        return redirect()
            ->route('penggajian.index')
            ->with('success', "Slip gaji {$kode} berhasil dihapus. Catatan produksi terkait kini tersedia kembali untuk dihitung ulang.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:mark_paid,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:penggajians,id'],
        ], [
            'ids.required' => 'Pilih minimal satu slip gaji terlebih dahulu.',
        ]);

        $ids = $validated['ids'];

        if ($validated['action'] === 'mark_paid') {
            $updated = Penggajian::whereIn('id', $ids)
                ->where('status_pembayaran', 'pending')
                ->update([
                    'status_pembayaran' => 'dibayar',
                    'tanggal_dibayar' => now(),
                ]);

            return redirect()
                ->route('penggajian.index')
                ->with('success', "{$updated} slip gaji berhasil ditandai Sudah Dibayar.");
        }

        $paidCount = Penggajian::whereIn('id', $ids)
            ->where('status_pembayaran', 'dibayar')
            ->count();

        $deletableIds = Penggajian::whereIn('id', $ids)
            ->where('status_pembayaran', 'pending')
            ->pluck('id')
            ->all();

        if (empty($deletableIds)) {
            return redirect()
                ->route('penggajian.index')
                ->with('error', 'Slip gaji terpilih sudah berstatus Dibayar sehingga tidak dapat dihapus.');
        }

        Penggajian::whereIn('id', $deletableIds)->delete();
        $deletedCount = count($deletableIds);

        $msg = $paidCount > 0
            ? "{$deletedCount} slip berstatus Menunggu berhasil dihapus, sedangkan {$paidCount} slip yang sudah Dibayar dilewati."
            : "{$deletedCount} slip gaji terpilih berhasil dihapus.";

        return redirect()
            ->route('penggajian.index')
            ->with('success', $msg);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'periode' => trim((string) $request->query('periode', '')),
            'bulan' => trim((string) $request->query('bulan', '')),
            'bagian' => trim((string) $request->query('bagian', '')),
            'status' => trim((string) $request->query('status', '')),
            'karyawan_id' => trim((string) $request->query('karyawan_id', '')),
        ];

        $query = Penggajian::query()->with(['karyawan']);
        $this->applyFilters($query, $filters);

        $rows = $query->orderByDesc('periode_selesai')->orderBy('karyawan_id')->get();
        $filename = 'rekap-penggajian-cv-prasty-mandiri-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Slip',
                'ID Karyawan',
                'Nama Karyawan',
                'Bagian',
                'Bobot Divisi (%)',
                'Periode Mulai',
                'Periode Selesai',
                'Tanggal Penggajian',
                'Pcs Normal',
                'Pcs Ekstra / Lembur',
                'Total Produksi (Pcs)',
                'Gaji Pokok (Rp)',
                'Bonus Lembur (Rp)',
                'Potongan (Rp)',
                'Total Diterima (Rp)',
                'Status Pembayaran',
                'Metode Pembayaran',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->kode_slip,
                    $row->karyawan?->nomor_identitas ?? '-',
                    $row->karyawan?->nama_lengkap ?? '-',
                    $row->karyawan?->bagian ?? '-',
                    Penggajian::persenBobotLabel($row->karyawan?->bagian) . '%',
                    $row->periode_mulai?->format('Y-m-d') ?? '-',
                    $row->periode_selesai?->format('Y-m-d') ?? '-',
                    $row->tanggal_penggajian?->format('Y-m-d') ?? '-',
                    $row->jumlah_pcs_target_selesai,
                    $row->jumlah_pcs_lembur,
                    $row->total_pcs_dikerjakan,
                    (int) round((float) $row->gaji_pokok),
                    (int) round((float) $row->bonus_lembur),
                    (int) round((float) $row->potongan),
                    (int) round((float) $row->total_penghasilan),
                    $row->status_label,
                    $row->metode_pembayaran ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['q'] !== '') {
            $query->search($filters['q']);
        }

        if (($filters['periode'] ?? '') !== '' && $filters['periode'] !== 'all') {
            $query->periode($filters['periode']);
        }

        if ($filters['bulan'] !== '') {
            $query->bulan($filters['bulan']);
        }

        if ($filters['bagian'] !== '') {
            $query->bagian($filters['bagian']);
        }

        if ($filters['status'] !== '') {
            $query->status($filters['status']);
        }

        if ($filters['karyawan_id'] !== '') {
            $query->karyawan($filters['karyawan_id']);
        }
    }
}
