<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppNotaDigitalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::create([
            'name'     => 'Admin Test',
            'email'    => 'admin-wa@majujaya.com',
            'password' => bcrypt('password'),
            'role'     => 'admin',
        ]));
    }

    public function test_receipt_modal_and_struk_page_provide_whatsapp_digital_receipt(): void
    {
        $kategori  = Kategori::create(['nama_kategori' => 'Televisi & Audio']);
        $produk    = Produk::create([
            'kode_produk' => 'ELK-401',
            'nama_produk' => 'Smart TV OLED 48"',
            'kategori_id' => $kategori->id,
            'harga'       => 6000000,
            'stok'        => 3,
            'garansi'     => 'Garansi Toko 7 Hari, Resmi 2 Tahun',
        ]);
        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Andi Wijaya',
            'no_hp'          => '081234567899',
            'alamat'         => 'Jl. Kartini No. 10, Jepara',
        ]);

        $res = $this->postJson('/api/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'bayar'        => 6000000,
            'items'        => [
                [
                    'produk_id'     => $produk->id,
                    'qty'           => 1,
                    'serial_number' => 'SN-OLED-40199',
                ],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('pelanggan.no_hp', '081234567899');

        $trxId  = $res->json('id');
        $noNota = $res->json('no_nota');

        // Verify POS modal includes WhatsApp digital receipt controls
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Kirim Nota Digital (WhatsApp)')
            ->assertSee('sendWhatsAppReceipt')
            ->assertSee('buildWhatsAppReceiptText');

        // Verify standalone receipt page includes formatted wa.me/62... link & invoice details
        $struk = $this->get("/transaksi/{$trxId}/struk");
        $struk->assertStatus(200)
            ->assertSee('Kirim Nota Digital (WhatsApp)')
            ->assertSee('https://wa.me/6281234567899?text=', false)
            ->assertSee(rawurlencode($noNota), false)
            ->assertSee(rawurlencode('SN-OLED-40199'), false)
            ->assertSee(rawurlencode('Info Garansi Toko'), false);
    }
}
