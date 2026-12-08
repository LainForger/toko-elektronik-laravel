<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class ApiController extends Controller
{
    /**
     * GET /api/produks
     * Returns all products with their kategori relation.
     */
    public function produks(): JsonResponse
    {
        $produks = Produk::with('kategori')->orderBy('nama_produk')->get();
        return response()->json($produks);
    }

    /**
     * GET /api/pelanggans
     * Returns all customers.
     */
    public function pelanggans(): JsonResponse
    {
        $pelanggans = Pelanggan::orderBy('nama_pelanggan')->get();
        return response()->json($pelanggans);
    }

    /**
     * GET /api/transaksis
     * Returns all transactions with pelanggan and multi-item list.
     */
    public function transaksis(): JsonResponse
    {
        $transaksis = Transaksi::with(['pelanggan', 'items.produk'])
            ->latest()
            ->get()
            ->map(fn (Transaksi $t) => $t->formatForReceipt());

        return response()->json($transaksis);
    }

    /**
     * GET /api/transaksis/{id}
     * Returns a single transaction (for reprint struk).
     */
    public function transaksiShow(int $id): JsonResponse
    {
        $t = Transaksi::with(['pelanggan', 'items.produk'])->findOrFail($id);

        return response()->json($t->formatForReceipt('d/m/Y H:i:s'));
    }

    /**
     * POST /api/transaksi
     * Multi-item checkout endpoint.
     *
     * Body: { pelanggan_id, bayar, metode_bayar, no_referensi, diskon_tipe, diskon_nilai, items: [{ produk_id, qty, serial_number }] }
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pelanggan_id'          => 'nullable|exists:pelanggans,id',
            'bayar'                 => 'nullable|numeric|min:0',
            'metode_bayar'          => 'nullable|in:cash,qris,transfer,debit',
            'no_referensi'          => 'nullable|string|max:150',
            'diskon_tipe'           => 'nullable|in:nominal,persen',
            'diskon_nilai'          => 'nullable|numeric|min:0',
            'items'                 => 'required|array|min:1',
            'items.*.produk_id'     => 'required|exists:produks,id',
            'items.*.qty'           => 'required|integer|min:1',
            'items.*.serial_number' => 'required|string|max:255',
        ]);

        $items       = $validated['items'];
        $pelangganId = $validated['pelanggan_id'] ?? null;
        $metodeBayar = $validated['metode_bayar'] ?? 'cash';
        $noReferensi = isset($validated['no_referensi']) ? trim($validated['no_referensi']) : null;
        $diskonTipe  = $validated['diskon_tipe'] ?? 'nominal';
        $diskonNilai = (float) ($validated['diskon_nilai'] ?? 0);

        if ($metodeBayar === 'transfer' && empty($noReferensi)) {
            return response()->json([
                'message' => 'Pilih bank dan masukkan nomor referensi bukti transfer!'
            ], 422);
        }

        if ($metodeBayar === 'debit' && empty($noReferensi)) {
            return response()->json([
                'message' => 'Masukkan nomor kartu atau approval code EDC!'
            ], 422);
        }

        // Calculate subtotal & validate stock
        $subtotalHarga = 0;
        $produks       = [];
        foreach ($items as $item) {
            $produk = Produk::findOrFail($item['produk_id']);
            if ($produk->stok < $item['qty']) {
                return response()->json([
                    'message' => "Stok {$produk->nama_produk} tidak mencukupi! (tersisa {$produk->stok} unit)"
                ], 422);
            }
            $serialNumber = trim($item['serial_number']);
            if ($serialNumber === '') {
                return response()->json([
                    'message' => "Nomor Seri / SN untuk {$produk->nama_produk} wajib diisi!"
                ], 422);
            }
            $produks[] = [
                'model'         => $produk,
                'qty'           => $item['qty'],
                'serial_number' => $serialNumber,
            ];
            $subtotalHarga += $produk->harga * $item['qty'];
        }

        // Calculate discount & final total
        if ($diskonTipe === 'persen') {
            if ($diskonNilai > 100) {
                return response()->json([
                    'message' => 'Diskon persentase maksimal 100%!'
                ], 422);
            }
            $diskonNominal = (int) round($subtotalHarga * ($diskonNilai / 100));
        } else {
            if ($diskonNilai > $subtotalHarga) {
                return response()->json([
                    'message' => 'Nominal diskon tidak boleh melebihi subtotal belanja!'
                ], 422);
            }
            $diskonNominal = (int) round($diskonNilai);
        }

        $totalHarga = max(0, $subtotalHarga - $diskonNominal);

        if ($metodeBayar === 'cash') {
            $bayar = (float) ($validated['bayar'] ?? 0);
            if ($bayar < $totalHarga) {
                return response()->json([
                    'message' => 'Uang pembayaran kurang dari total belanja!'
                ], 422);
            }
            $kembalian = $bayar - $totalHarga;
        } else {
            $bayar     = (float) $totalHarga;
            $kembalian = 0;
            if ($metodeBayar === 'qris' && empty($noReferensi)) {
                $noReferensi = 'QRIS-' . now()->format('YmdHis');
            }
        }

        $noNota = 'TRX-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

        $trx = null;

        DB::transaction(function () use (
            $produks,
            $pelangganId,
            $subtotalHarga,
            $diskonTipe,
            $diskonNilai,
            $diskonNominal,
            $totalHarga,
            $bayar,
            $kembalian,
            $metodeBayar,
            $noReferensi,
            $noNota,
            &$trx
        ) {
            // 1. Create main transaction record
            $trx = Transaksi::create([
                'no_nota'        => $noNota,
                'pelanggan_id'   => $pelangganId,
                'subtotal'       => $subtotalHarga,
                'diskon_tipe'    => $diskonTipe,
                'diskon_nilai'   => $diskonNilai,
                'diskon_nominal' => $diskonNominal,
                'total_harga'    => $totalHarga,
                'bayar'          => $bayar,
                'kembalian'      => $kembalian,
                'metode_bayar'   => $metodeBayar,
                'no_referensi'   => $noReferensi,
            ]);

            // 2. Decrement stock and insert transaction items
            foreach ($produks as $entry) {
                $produk   = $entry['model'];
                $qty      = $entry['qty'];
                $subtotal = $produk->harga * $qty;

                $produk->decrement('stok', $qty);

                $trx->items()->create([
                    'produk_id'     => $produk->id,
                    'nama_produk'   => $produk->nama_produk,
                    'harga'         => $produk->harga,
                    'qty'           => $qty,
                    'subtotal'      => $subtotal,
                    'serial_number' => $entry['serial_number'],
                ]);
            }
        });

        $trx->load(['pelanggan', 'items.produk']);

        return response()->json($trx->formatForReceipt(), 201);
    }

    /**
     * POST /api/pelanggan
     * Quick-add customer from the cart modal.
     */
    public function storePelanggan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pelanggan' => 'required|string|max:255',
            'no_hp'          => 'nullable|string|max:20',
            'alamat'         => 'nullable|string',
        ]);

        $pelanggan = Pelanggan::create($validated);
        return response()->json($pelanggan, 201);
    }

    /**
     * DELETE /api/pelanggan/{id}
     */
    public function deletePelanggan(int $id): JsonResponse
    {
        $pelanggan = Pelanggan::findOrFail($id);
        $pelanggan->delete();
        return response()->json(['message' => 'Pelanggan berhasil dihapus.']);
    }
}
