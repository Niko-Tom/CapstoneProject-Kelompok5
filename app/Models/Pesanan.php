<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanans';

    protected $fillable = [
        'nomor_spk',
        'tanggal_spk',
        'pelanggan_instansi',
        'pic',
        'lokasi_pengiriman',
        'tenggat',
        'status',
        'catatan',
    ];

    protected $casts = [
        'tanggal_spk' => 'date',
        'tenggat' => 'date',
    ];

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }
}
