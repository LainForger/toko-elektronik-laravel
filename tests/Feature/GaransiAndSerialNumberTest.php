<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GaransiAndSerialNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::create([
            'name'     => 'Admin Test',
            'email'    => 'admin-garansi@majujaya.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]));
    }

    public function test_produk_requires_garansi_and_persists_it(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Televisi & Audio']);

        $invalidResponse = $this->post('/produk', [
            'kode_produk' => 'ELK-101',
            'nama_produk' => 'Smart TV 55"',
            'kategori_id' => $kategori->id,
            'harga'       => 5500000,
            'stok'        => 5,
        ]);
        $invalidResponse->assertSessionHasErrors('garansi');

        $validResponse = $this->post('/produk', [
            'kode_produk' => 'ELK-101',
            'nama_produk' => 'Smart TV 55"',
            'kategori_id' => $kategori->id,
            'harga'       => 5500000,
            'stok'        => 5,
            'garansi'     => 'Garansi Toko 7 Hari, Resmi 2 Tahun',
        ]);
        $validResponse->assertRedirect(route('kasir.index'));

        $this->assertDatabaseHas('produks', [
            'kode_produk' => 'ELK-101',
            'garansi'     => 'Garansi Toko 7 Hari, Resmi 2 Tahun',
        ]);
    }

    public function test_checkout_requires_serial_number_and_returns_garansi_and_sn(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Pendingin Ruangan']);
        $produk   = Produk::create([
            'kode_produk' => 'ELK-202',
            'nama_produk' => 'AC Split 1 PK Inverter',
            'kategori_id' => $kategori->id,
            'harga'       => 3500000,
            'stok'        => 4,
            'garansi'     => 'Garansi Toko 7 Hari, Resmi Kompresor 5 Tahun',
        ]);

        // Missing serial_number should be rejected
        $missingSn = $this->postJson('/api/transaksi', [
            'bayar' => 3500000,
            'items' => [
                ['produk_id' => $produk->id, 'qty' => 1],
            ],
        ]);
        $missingSn->assertStatus(422);

        // Blank serial_number should be rejected
        $blankSn = $this->postJson('/api/transaksi', [
            'bayar' => 3500000,
            'items' => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => '   '],
            ],
        ]);
        $blankSn->assertStatus(422);

        // Valid checkout with serial_number
        $ok = $this->postJson('/api/transaksi', [
            'bayar' => 4000000,
            'items' => [
                [
                    'produk_id'     => $produk->id,
                    'qty'           => 1,
                    'serial_number' => 'SN-AC202-998877',
                ],
            ],
        ]);

        $ok->assertStatus(201)
            ->assertJsonPath('items.0.serial_number', 'SN-AC202-998877')
            ->assertJsonPath('items.0.garansi', 'Garansi Toko 7 Hari, Resmi Kompresor 5 Tahun');

        $this->assertDatabaseHas('transaksi_items', [
            'produk_id'     => $produk->id,
            'serial_number' => 'SN-AC202-998877',
        ]);

        $trxId = $ok->json('id');

        // Verify single transaction API includes serial_number and garansi
        $this->getJson("/api/transaksis/{$trxId}")
            ->assertStatus(200)
            ->assertJsonPath('items.0.serial_number', 'SN-AC202-998877')
            ->assertJsonPath('items.0.garansi', 'Garansi Toko 7 Hari, Resmi Kompresor 5 Tahun');

        // Verify thermal receipt page renders SN and garansi
        $this->get("/transaksi/{$trxId}/struk")
            ->assertStatus(200)
            ->assertSee('SN-AC202-998877')
            ->assertSee('Garansi Toko 7 Hari, Resmi Kompresor 5 Tahun');

        // Verify main POS page renders SN, garansi, and barcode scanner UI controls
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Nomor Seri / SN')
            ->assertSee('Masa Garansi Resmi')
            ->assertSee('barcodeScannerInput')
            ->assertSee('handleBarcodeScan');
    }
}
