<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPengukuran extends Model
{
    protected $table = 'data_pengukurans';

    protected $fillable = [
        'detail_pesanan_id',
        'nama_pemakai',
        'jenis_kelamin',
        'lingkar_dada',
        'lingkar_pinggang',
        'lingkar_pinggul',
        'panjang_lengan',
        'panjang_baju',
        'catatan',
    ];

    protected $casts = [
        'detail_pesanan_id' => 'integer',
        'lingkar_dada' => 'decimal:2',
        'lingkar_pinggang' => 'decimal:2',
        'lingkar_pinggul' => 'decimal:2',
        'panjang_lengan' => 'decimal:2',
        'panjang_baju' => 'decimal:2',
    ];

    public function detailPesanan(): BelongsTo
    {
        return $this->belongsTo(
            DetailPesanan::class,
            'detail_pesanan_id'
        );
    }
}
