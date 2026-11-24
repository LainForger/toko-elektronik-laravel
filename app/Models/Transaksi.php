<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $fillable = [
        'no_nota',
        'pelanggan_id',
        'total_harga',
        'bayar',
        'kembalian',
        'metode_bayar',
        'no_referensi',
    ];

    public function getMetodeBayarLabelAttribute(): string
    {
        return match ($this->metode_bayar) {
            'qris'     => 'QRIS',
            'transfer' => 'Transfer Bank',
            'debit'    => 'Kartu Debit',
            default    => 'Tunai (Cash)',
        };
    }

    public function items()
    {
        return $this->hasMany(TransaksiItem::class);
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }
}
