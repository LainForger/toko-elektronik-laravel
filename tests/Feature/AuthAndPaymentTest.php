<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->getJson('/api/produks')->assertStatus(401);

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke Akun Anda')
            ->assertSee('admin@majujaya.com')
            ->assertSee('kasir@majujaya.com');
    }

    public function test_user_seeder_creates_default_admin_and_kasir_and_login_logout_works(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@majujaya.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'kasir@majujaya.com', 'role' => 'kasir']);

        // Wrong password fails
        $this->post('/login', [
            'email'    => 'admin@majujaya.com',
            'password' => 'salah-password',
        ])->assertSessionHasErrors('email');

        // Correct admin login succeeds
        $this->post('/login', [
            'email'    => 'admin@majujaya.com',
            'password' => 'password',
        ])->assertRedirect(route('kasir.index'));

        $this->assertAuthenticated();
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Admin Maju Jaya')
            ->assertSee('Produk &amp; Kategori', false)
            ->assertSee('Riwayat &amp; Laporan', false)
            ->assertSee('Logout');

        // Logout works
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_kasir_role_can_only_access_kasir_and_cannot_modify_produk(): void
    {
        $this->seed(UserSeeder::class);
        $kasir = User::where('email', 'kasir@majujaya.com')->firstOrFail();

        $kategori = Kategori::create(['nama_kategori' => 'Televisi & Audio']);
        $produk   = Produk::create([
            'kode_produk' => 'ELK-501',
            'nama_produk' => 'Smart TV 43"',
            'kategori_id' => $kategori->id,
            'harga'       => 3850000,
            'stok'        => 10,
            'garansi'     => 'Garansi Toko 7 Hari, Resmi 1 Tahun',
        ]);

        $this->actingAs($kasir);

        // Kasir sees Tab Kasir & user info, but NOT admin-only navbar tabs
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Kasir Maju Jaya')
            ->assertSee('Kasir &amp; Transaksi', false)
            ->assertDontSee('id="nav-produk"', false)
            ->assertDontSee('id="nav-riwayat"', false);

        // Kasir cannot create, update, or delete produk / kategori
        $this->post('/produk', [
            'kode_produk' => 'ELK-999',
            'nama_produk' => 'Blocked Product',
            'kategori_id' => $kategori->id,
            'harga'       => 1000000,
            'stok'        => 2,
            'garansi'     => 'Garansi 1 Tahun',
        ])->assertRedirect(route('kasir.index'));

        $this->assertDatabaseMissing('produks', ['kode_produk' => 'ELK-999']);

        $this->delete("/produk/{$produk->id}")
            ->assertRedirect(route('kasir.index'));

        $this->assertDatabaseHas('produks', ['id' => $produk->id]);

        $this->post('/kategori', ['nama_kategori' => 'Blocked Cat'])
            ->assertRedirect(route('kasir.index'));

        $this->assertDatabaseMissing('kategoris', ['nama_kategori' => 'Blocked Cat']);
    }

    public function test_multi_payment_methods_save_and_appear_on_receipt(): void
    {
        $this->seed(UserSeeder::class);
        $kasir = User::where('email', 'kasir@majujaya.com')->firstOrFail();
        $this->actingAs($kasir);

        $kategori = Kategori::create(['nama_kategori' => 'Elektronik Rumah Tangga']);
        $produk   = Produk::create([
            'kode_produk' => 'ELK-601',
            'nama_produk' => 'Mesin Cuci Inverter',
            'kategori_id' => $kategori->id,
            'harga'       => 3000000,
            'stok'        => 10,
            'garansi'     => 'Garansi Toko 7 Hari, Resmi 2 Tahun',
        ]);

        // 1. QRIS with 10% discount -> Rp 2.700.000
        $qrisRes = $this->postJson('/api/transaksi', [
            'metode_bayar' => 'qris',
            'no_referensi' => 'QRIS-20261208',
            'diskon_tipe'  => 'persen',
            'diskon_nilai' => 10,
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-MC-001'],
            ],
        ]);

        $qrisRes->assertStatus(201)
            ->assertJsonPath('metode_bayar', 'qris')
            ->assertJsonPath('no_referensi', 'QRIS-20261208')
            ->assertJsonPath('total_harga', 2700000)
            ->assertJsonPath('bayar', 2700000)
            ->assertJsonPath('kembalian', 0);

        $this->get('/transaksi/' . $qrisRes->json('id') . '/struk')
            ->assertStatus(200)
            ->assertSee('QRIS')
            ->assertSee('QRIS-20261208')
            ->assertSee('Kasir Maju Jaya');

        // 2. Transfer Bank requires reference number
        $this->postJson('/api/transaksi', [
            'metode_bayar' => 'transfer',
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-MC-002'],
            ],
        ])->assertStatus(422);

        $transferRes = $this->postJson('/api/transaksi', [
            'metode_bayar' => 'transfer',
            'no_referensi' => 'BCA - TRF998877',
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-MC-002'],
            ],
        ]);

        $transferRes->assertStatus(201)
            ->assertJsonPath('metode_bayar', 'transfer')
            ->assertJsonPath('no_referensi', 'BCA - TRF998877');

        $this->get('/transaksi/' . $transferRes->json('id') . '/struk')
            ->assertStatus(200)
            ->assertSee('Transfer Bank')
            ->assertSee('BCA - TRF998877');

        // 3. Kartu Debit EDC requires approval/card code
        $this->postJson('/api/transaksi', [
            'metode_bayar' => 'debit',
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-MC-003'],
            ],
        ])->assertStatus(422);

        $debitRes = $this->postJson('/api/transaksi', [
            'metode_bayar' => 'debit',
            'no_referensi' => 'EDC: 4589 / APPR-8821',
            'items'        => [
                ['produk_id' => $produk->id, 'qty' => 1, 'serial_number' => 'SN-MC-003'],
            ],
        ]);

        $debitRes->assertStatus(201)
            ->assertJsonPath('metode_bayar', 'debit')
            ->assertJsonPath('no_referensi', 'EDC: 4589 / APPR-8821');

        $this->get('/transaksi/' . $debitRes->json('id') . '/struk')
            ->assertStatus(200)
            ->assertSee('Kartu Debit')
            ->assertSee('EDC: 4589 / APPR-8821');
    }
}
