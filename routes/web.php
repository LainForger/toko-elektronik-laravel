<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\ApiController;

// ==================== AUTH ROUTES ====================
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ==================== PROTECTED ROUTES ====================
Route::middleware('auth')->group(function () {

    // Main SPA page (Tab Kasir tersedia untuk semua user login; tab lain dikontrol role)
    Route::get('/', [TransaksiController::class, 'index'])->name('kasir.index');

    // Legacy single-product checkout (keep for compatibility)
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('kasir.store');

    // Struk view (bisa diakses Admin & Kasir)
    Route::get('/transaksi/{transaksi}/struk', [TransaksiController::class, 'struk'])->name('kasir.struk');

    // Pelanggan store (traditional form submit)
    Route::post('/pelanggan', [TransaksiController::class, 'storePelanggan'])->name('pelanggan.store');

    // Read-only produk index fallback
    Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');

    // ==================== ADMIN-ONLY ROUTES ====================
    Route::middleware('role:admin')->group(function () {
        // Produk CRUD & Kategori (diproteksi khusus Admin)
        Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
        Route::put('/produk/{produk}', [ProdukController::class, 'update'])->name('produk.update');
        Route::delete('/produk/{produk}', [ProdukController::class, 'destroy'])->name('produk.destroy');
        Route::post('/kategori', [ProdukController::class, 'storeKategori'])->name('kategori.store');
    });

    // ==================== API ROUTES ====================
    // Digunakan oleh SPA JavaScript (AJAX)
    Route::prefix('api')->group(function () {

        // GET lists
        Route::get('/produks',    [ApiController::class, 'produks']);
        Route::get('/pelanggans', [ApiController::class, 'pelanggans']);
        Route::get('/transaksis', [ApiController::class, 'transaksis']);

        // GET single transaksi for reprint
        Route::get('/transaksis/{id}', [ApiController::class, 'transaksiShow']);

        // POST multi-item checkout
        Route::post('/transaksi', [ApiController::class, 'checkout']);

        // POST pelanggan (quick add from modal di kasir)
        Route::post('/pelanggan', [ApiController::class, 'storePelanggan']);

        // DELETE pelanggan (Admin only)
        Route::delete('/pelanggan/{id}', [ApiController::class, 'deletePelanggan'])->middleware('role:admin');
    });
});
