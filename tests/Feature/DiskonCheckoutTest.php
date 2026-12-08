<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiskonCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::create([
            'name'     => 'Admin Test',
            'email'    => 'admin-diskon@majujaya.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]));
    }

    public function test_checkout_with_nominal_discount_updates_total_and_receipt(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Elektronik Rumah Tangga']);
        $produk   = Produk::create([
            'kode_produk' => 'ELK-301',
            'nama_produk' => 'Kulkas 2 Pintu',
            'kategori_id' => $kategori->id,
            'harga'       => 4000000,
            'stok'        => 5,
            'garansi'     => 'Garansi Toko 7 Hari, Resmi 3 Tahun',
        ]);

        // Nominal discount exceeding subtotal should be rejected
        $tooBig = $this->postJson('/api/transaksi', [
            'bayar'        => 4000000,
            'diskon_tipe'  => 'nominal',
            'diskon_nilai' => 4500000,
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-KLK-001'],
            ],
        ]);
        $tooBig->assertStatus(422);

        // Valid nominal discount Rp 250.000
        $res = $this->postJson('/api/transaksi', [
            'bayar'        => 4000000,
            'diskon_tipe'  => 'nominal',
            'diskon_nilai' => 250000,
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-KLK-001'],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('subtotal', 4000000)
            ->assertJsonPath('diskon_tipe', 'nominal')
            ->assertJsonPath('diskon_nominal', 250000)
            ->assertJsonPath('total_harga', 3750000)
            ->assertJsonPath('kembalian', 250000);

        $trxId = $res->json('id');

        $this->get("/transaksi/{$trxId}/struk")
            ->assertStatus(200)
            ->assertSee('Subtotal')
            ->assertSee('Diskon')
            ->assertSee('-Rp250.000')
            ->assertSee('Rp3.750.000');
    }

    public function test_checkout_with_percentage_discount_updates_total_and_receipt(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Televisi & Audio']);
        $produk   = Produk::create([
            'kode_produk' => 'ELK-302',
            'nama_produk' => 'Smart TV 50 Inch',
            'kategori_id' => $kategori->id,
            'harga'       => 5000000,
            'stok'        => 4,
            'garansi'     => 'Garansi Toko 7 Hari, Resmi 1 Tahun',
        ]);

        // Percentage > 100 should be rejected
        $overPct = $this->postJson('/api/transaksi', [
            'bayar'        => 5000000,
            'diskon_tipe'  => 'persen',
            'diskon_nilai' => 120,
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-TV-002'],
            ],
        ]);
        $overPct->assertStatus(422);

        // Valid 10% discount -> 500.000 off -> total 4.500.000
        $res = $this->postJson('/api/transaksi', [
            'bayar'        => 4500000,
            'diskon_tipe'  => 'persen',
            'diskon_nilai' => 10,
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-TV-002'],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('subtotal', 5000000)
            ->assertJsonPath('diskon_tipe', 'persen')
            ->assertJsonPath('diskon_nominal', 500000)
            ->assertJsonPath('total_harga', 4500000)
            ->assertJsonPath('kembalian', 0);

        $trxId = $res->json('id');

        $this->get("/transaksi/{$trxId}/struk")
            ->assertStatus(200)
            ->assertSee('Diskon (10%)')
            ->assertSee('-Rp500.000')
            ->assertSee('Rp4.500.000');

        // Verify POS UI contains discount controls
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('discountValueInput')
            ->assertSee('Diskon Belanja');
    }
}
