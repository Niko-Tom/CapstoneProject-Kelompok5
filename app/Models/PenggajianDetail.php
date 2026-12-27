<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenggajianDetail extends Model
{
    protected $table = 'penggajian_details';

    protected $fillable = [
        'penggajian_id',
        'target_produksi_id',
        'tanggal_produksi',
        'kode_pesanan',
        'nama_item',
        'target_pcs',
        'jumlah_pcs_target_selesai',
        'tarif_borongan',
        'gaji_pokok',
        'jumlah_pcs_lembur',
        'tarif_bonus_lembur',
        'bonus_lembur',
        'subtotal_penghasilan',
    ];

    protected $casts = [
        'penggajian_id' => 'integer',
        'target_produksi_id' => 'integer',
        'tanggal_produksi' => 'date',
        'target_pcs' => 'integer',
        'jumlah_pcs_target_selesai' => 'integer',
        'tarif_borongan' => 'decimal:2',
        'gaji_pokok' => 'decimal:2',
        'jumlah_pcs_lembur' => 'integer',
        'tarif_bonus_lembur' => 'decimal:2',
        'bonus_lembur' => 'decimal:2',
        'subtotal_penghasilan' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $detail) {
            $calc = Penggajian::hitungKompensasi(
                (int) ($detail->jumlah_pcs_target_selesai ?? 0),
                (float) ($detail->tarif_borongan ?? 0),
                (int) ($detail->jumlah_pcs_lembur ?? 0),
                (float) ($detail->tarif_bonus_lembur ?? 0)
            );

            $detail->gaji_pokok = $calc['gaji_pokok'];
            $detail->bonus_lembur = $calc['bonus_lembur'];
            $detail->subtotal_penghasilan = $calc['total_penghasilan'];
        });
    }

    public function penggajian(): BelongsTo
    {
        return $this->belongsTo(Penggajian::class, 'penggajian_id');
    }

    public function targetProduksi(): BelongsTo
    {
        return $this->belongsTo(TargetProduksi::class, 'target_produksi_id');
    }
}
