<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EggProductionController;
use App\Http\Controllers\EggSaleController;
use App\Http\Controllers\EggStockController;
use App\Http\Controllers\FeedReceiptController;
use App\Http\Controllers\FeedUsageController;
use App\Http\Controllers\FlockCycleController;
use App\Http\Controllers\FlockMovementController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\EggPriceController;
use App\Http\Controllers\Master\FeedFormulationController;
use App\Http\Controllers\Master\FeedItemController;
use App\Http\Controllers\Master\HouseController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\Master\VendorController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'app.user'])->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('beranda');
    Route::get('/menu', fn () => Inertia::render('Menu'))->name('menu');

    // Populasi
    Route::middleware('can:lihat-populasi')->group(function () {
        Route::get('/siklus', [FlockCycleController::class, 'index'])->name('siklus.index');
        Route::get('/siklus/baru', [FlockCycleController::class, 'create'])->middleware('can:kelola-siklus')->name('siklus.create');
        Route::post('/siklus', [FlockCycleController::class, 'store'])->middleware('can:kelola-siklus')->name('siklus.store');
        Route::get('/siklus/{cycle}', [FlockCycleController::class, 'show'])->name('siklus.show');
        Route::get('/siklus/{cycle}/ubah', [FlockCycleController::class, 'edit'])->middleware('can:kelola-siklus')->name('siklus.edit');
        Route::put('/siklus/{cycle}', [FlockCycleController::class, 'update'])->middleware('can:kelola-siklus')->name('siklus.update');
        Route::post('/siklus/{cycle}/mutasi', [FlockCycleController::class, 'recordMovement'])->middleware('can:catat-mutasi')->name('siklus.mutasi');
        Route::post('/siklus/{cycle}/pindah', [FlockCycleController::class, 'transfer'])->middleware('can:catat-mutasi')->name('siklus.pindah');
        Route::post('/siklus/{cycle}/selesai', [FlockCycleController::class, 'close'])->middleware('can:tutup-siklus')->name('siklus.selesai');
        Route::get('/mutasi', [FlockMovementController::class, 'index'])->name('mutasi.index');
    });

    // Pemakaian pakan
    Route::middleware('can:lihat-pemakaian')->group(function () {
        Route::get('/pemakaian', [FeedUsageController::class, 'index'])->name('pemakaian.index');
        Route::get('/pemakaian/target', [FeedUsageController::class, 'target'])->name('pemakaian.target');
        Route::get('/pemakaian/baru', [FeedUsageController::class, 'create'])->middleware('can:kelola-pemakaian')->name('pemakaian.create');
        Route::post('/pemakaian', [FeedUsageController::class, 'store'])->middleware('can:kelola-pemakaian')->name('pemakaian.store');
        Route::get('/pemakaian/{usage}', [FeedUsageController::class, 'show'])->name('pemakaian.show');
        Route::get('/pemakaian/{usage}/ubah', [FeedUsageController::class, 'edit'])->middleware('can:kelola-pemakaian')->name('pemakaian.edit');
        Route::put('/pemakaian/{usage}', [FeedUsageController::class, 'update'])->middleware('can:kelola-pemakaian')->name('pemakaian.update');
        Route::post('/pemakaian/{usage}/posting', [FeedUsageController::class, 'post'])->middleware('can:posting-pemakaian')->name('pemakaian.posting');
        Route::post('/pemakaian/{usage}/batal', [FeedUsageController::class, 'cancel'])->name('pemakaian.batal');
    });

    // Penerimaan pakan
    Route::middleware('can:lihat-penerimaan')->group(function () {
        Route::get('/penerimaan', [FeedReceiptController::class, 'index'])->name('penerimaan.index');
        Route::get('/penerimaan/baru', [FeedReceiptController::class, 'create'])->middleware('can:kelola-penerimaan')->name('penerimaan.create');
        Route::post('/penerimaan', [FeedReceiptController::class, 'store'])->middleware('can:kelola-penerimaan')->name('penerimaan.store');
        Route::get('/penerimaan/{receipt}', [FeedReceiptController::class, 'show'])->name('penerimaan.show');
        Route::get('/penerimaan/{receipt}/ubah', [FeedReceiptController::class, 'edit'])->middleware('can:kelola-penerimaan')->name('penerimaan.edit');
        Route::put('/penerimaan/{receipt}', [FeedReceiptController::class, 'update'])->middleware('can:kelola-penerimaan')->name('penerimaan.update');
        Route::post('/penerimaan/{receipt}/posting', [FeedReceiptController::class, 'post'])->middleware('can:kelola-penerimaan')->name('penerimaan.posting');
        Route::post('/penerimaan/{receipt}/batal', [FeedReceiptController::class, 'cancel'])->name('penerimaan.batal');
    });

    // Stok
    Route::middleware('can:lihat-stok')->group(function () {
        Route::get('/stok', [StockController::class, 'index'])->name('stok.index');
        Route::get('/stok/{item}', [StockController::class, 'show'])->name('stok.show');
    });

    // Produksi telur harian
    Route::middleware('can:lihat-produksi-telur')->group(function () {
        Route::get('/produksi-telur', [EggProductionController::class, 'index'])->name('produksi-telur.index');
        Route::get('/produksi-telur/baru', [EggProductionController::class, 'create'])->middleware('can:kelola-produksi-telur')->name('produksi-telur.create');
        Route::post('/produksi-telur', [EggProductionController::class, 'store'])->middleware('can:kelola-produksi-telur')->name('produksi-telur.store');
        Route::get('/produksi-telur/{production}', [EggProductionController::class, 'show'])->name('produksi-telur.show');
        Route::get('/produksi-telur/{production}/ubah', [EggProductionController::class, 'edit'])->middleware('can:kelola-produksi-telur')->name('produksi-telur.edit');
        Route::put('/produksi-telur/{production}', [EggProductionController::class, 'update'])->middleware('can:kelola-produksi-telur')->name('produksi-telur.update');
        Route::post('/produksi-telur/{production}/posting', [EggProductionController::class, 'post'])->middleware('can:posting-produksi-telur')->name('produksi-telur.posting');
        Route::post('/produksi-telur/{production}/batal', [EggProductionController::class, 'cancel'])->name('produksi-telur.batal');
    });

    // Stok telur
    Route::middleware('can:lihat-stok-telur')->group(function () {
        Route::get('/stok-telur', [EggStockController::class, 'index'])->name('stok-telur.index');
        Route::get('/stok-telur/catat', [EggStockController::class, 'create'])->middleware('can:catat-stok-telur')->name('stok-telur.create');
        Route::post('/stok-telur', [EggStockController::class, 'store'])->middleware('can:catat-stok-telur')->name('stok-telur.store');
    });

    // Penjualan telur
    Route::middleware('can:lihat-penjualan')->group(function () {
        Route::get('/penjualan', [EggSaleController::class, 'index'])->name('penjualan.index');
        Route::get('/penjualan/baru', [EggSaleController::class, 'create'])->middleware('can:kelola-penjualan')->name('penjualan.create');
        Route::post('/penjualan', [EggSaleController::class, 'store'])->middleware('can:kelola-penjualan')->name('penjualan.store');
        Route::get('/penjualan/{sale}', [EggSaleController::class, 'show'])->name('penjualan.show');
        Route::get('/penjualan/{sale}/ubah', [EggSaleController::class, 'edit'])->middleware('can:kelola-penjualan')->name('penjualan.edit');
        Route::put('/penjualan/{sale}', [EggSaleController::class, 'update'])->middleware('can:kelola-penjualan')->name('penjualan.update');
        Route::post('/penjualan/{sale}/posting', [EggSaleController::class, 'post'])->middleware('can:kelola-penjualan')->name('penjualan.posting');
        Route::post('/penjualan/{sale}/batal', [EggSaleController::class, 'cancel'])->name('penjualan.batal');
        Route::post('/penjualan/{sale}/bayar', [EggSaleController::class, 'pay'])->middleware('can:catat-pembayaran')->name('penjualan.bayar');
        Route::post('/penjualan/{sale}/serahkan', [EggSaleController::class, 'deliver'])->middleware('can:kelola-penjualan')->name('penjualan.serahkan');
    });

    // Master data
    Route::prefix('master')->name('master.')->group(function () {
        Route::middleware('can:lihat-master')->group(function () {
            Route::get('/kandang', [HouseController::class, 'index'])->name('kandang.index');
            Route::get('/bahan', [FeedItemController::class, 'index'])->name('bahan.index');
            Route::get('/formulasi', [FeedFormulationController::class, 'index'])->name('formulasi.index');
            Route::get('/vendor', [VendorController::class, 'index'])->name('vendor.index');
        });

        Route::middleware('can:kelola-master')->group(function () {
            Route::get('/kandang/baru', [HouseController::class, 'create'])->name('kandang.create');
            Route::post('/kandang', [HouseController::class, 'store'])->name('kandang.store');
            Route::get('/kandang/{house}/ubah', [HouseController::class, 'edit'])->name('kandang.edit');
            Route::put('/kandang/{house}', [HouseController::class, 'update'])->name('kandang.update');

            Route::get('/bahan/baru', [FeedItemController::class, 'create'])->name('bahan.create');
            Route::post('/bahan', [FeedItemController::class, 'store'])->name('bahan.store');
            Route::get('/bahan/{item}/ubah', [FeedItemController::class, 'edit'])->name('bahan.edit');
            Route::put('/bahan/{item}', [FeedItemController::class, 'update'])->name('bahan.update');

            Route::get('/formulasi/baru', [FeedFormulationController::class, 'create'])->name('formulasi.create');
            Route::post('/formulasi', [FeedFormulationController::class, 'store'])->name('formulasi.store');
            Route::get('/formulasi/{formulation}/ubah', [FeedFormulationController::class, 'edit'])->name('formulasi.edit');
            Route::put('/formulasi/{formulation}', [FeedFormulationController::class, 'update'])->name('formulasi.update');
        });

        Route::middleware('can:kelola-vendor')->group(function () {
            Route::get('/vendor/baru', [VendorController::class, 'create'])->name('vendor.create');
            Route::post('/vendor', [VendorController::class, 'store'])->name('vendor.store');
            Route::get('/vendor/{vendor}/ubah', [VendorController::class, 'edit'])->name('vendor.edit');
            Route::put('/vendor/{vendor}', [VendorController::class, 'update'])->name('vendor.update');
        });

        Route::get('/pelanggan', [CustomerController::class, 'index'])->middleware('can:lihat-pelanggan')->name('pelanggan.index');
        Route::middleware('can:kelola-pelanggan')->group(function () {
            Route::get('/pelanggan/baru', [CustomerController::class, 'create'])->name('pelanggan.create');
            Route::post('/pelanggan', [CustomerController::class, 'store'])->name('pelanggan.store');
            Route::get('/pelanggan/{customer}/ubah', [CustomerController::class, 'edit'])->name('pelanggan.edit');
            Route::put('/pelanggan/{customer}', [CustomerController::class, 'update'])->name('pelanggan.update');
        });

        Route::get('/harga-telur', [EggPriceController::class, 'index'])->middleware('can:lihat-harga-telur')->name('harga-telur.index');
        Route::post('/harga-telur', [EggPriceController::class, 'store'])->middleware('can:kelola-harga-telur')->name('harga-telur.store');

        Route::middleware('can:kelola-pengguna')->group(function () {
            Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
            Route::get('/pengguna/baru', [UserController::class, 'create'])->name('pengguna.create');
            Route::post('/pengguna', [UserController::class, 'store'])->name('pengguna.store');
            Route::get('/pengguna/{user}/ubah', [UserController::class, 'edit'])->name('pengguna.edit');
            Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('pengguna.update');
        });
    });
});
