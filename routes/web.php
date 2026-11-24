<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MasterController;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', fn () => view('login'))->middleware('guest')->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('guest');
Route::middleware('auth')->group(function () {
    Route::get('/', [InventoryController::class, 'stock'])->name('stock');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/barang', [MasterController::class, 'index'])->name('masters');
    Route::post('/barang', [MasterController::class, 'save']);
    Route::get('/resep', [MasterController::class, 'recipes'])->name('recipes');
    Route::post('/resep', [MasterController::class, 'saveRecipe']);
    Route::get('/transaksi/{type}', [InventoryController::class, 'form'])->name('transaction.form');
    Route::post('/periksa', [InventoryController::class, 'preview'])->name('transaction.preview');
    Route::post('/konfirmasi', [InventoryController::class, 'post'])->name('transaction.post');
    Route::get('/catatan/{id}', [InventoryController::class, 'show'])->name('transaction.show');
    Route::get('/rencana', [InventoryController::class, 'plan'])->name('plan');
    Route::get('/prediksi', [InventoryController::class, 'forecast'])->name('forecast');
    Route::get('/riwayat', [InventoryController::class, 'history'])->name('history');
});
