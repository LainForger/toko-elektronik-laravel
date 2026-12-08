<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $fillable = [
        'no_nota',
        'pelanggan_id',
        'subtotal',
        'diskon_tipe',
        'diskon_nilai',
        'diskon_nominal',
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

    /**
     * Format a transaction consistently for SPA / JSON / receipt views.
     */
    public function formatForReceipt(string $dateFormat = 'd/m/Y H:i'): array
    {
        return [
            'id'                 => $this->id,
            'no_nota'            => $this->no_nota,
            'created_at'         => $this->created_at->format($dateFormat),
            'subtotal'           => (int) ($this->subtotal ?: $this->total_harga),
            'diskon_tipe'        => $this->diskon_tipe ?? 'nominal',
            'diskon_nilai'       => (float) ($this->diskon_nilai ?? 0),
            'diskon_nominal'     => (int) ($this->diskon_nominal ?? 0),
            'total_harga'        => (int) $this->total_harga,
            'bayar'              => (int) $this->bayar,
            'kembalian'          => (int) $this->kembalian,
            'metode_bayar'       => $this->metode_bayar ?? 'cash',
            'metode_bayar_label' => $this->metode_bayar_label,
            'no_referensi'       => $this->no_referensi,
            'kasir_nama'         => auth()->user()?->name ?? 'Kasir Swarna',
            'pelanggan_nama'     => $this->pelanggan ? $this->pelanggan->nama_pelanggan : 'Pelanggan Umum',
            'pelanggan'          => $this->pelanggan,
            'items'              => $this->items->map(function ($item) {
                return [
                    'nama'          => $item->nama_produk,
                    'harga'         => $item->harga,
                    'qty'           => $item->qty,
                    'subtotal'      => $item->subtotal,
                    'serial_number' => $item->serial_number,
                    'garansi'       => $item->produk ? $item->produk->garansi : null,
                ];
            })->values(),
        ];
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
