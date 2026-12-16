<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TargetProduksi extends Model
{
    protected $table = 'target_produksis';

    public const STATUS_OPTIONS = [
        'berjalan' => 'Sedang Berjalan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = [
        'karyawan_id',
        'tanggal_produksi',
        'target_pcs',
        'status_target',
        'catatan',
    ];

    protected $casts = [
        'karyawan_id' => 'integer',
        'tanggal_produksi' => 'date',
        'target_pcs' => 'integer',
    ];

    /**
     * Relasi target produksi dengan karyawan.
     */
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'karyawan_id');
    }
}
