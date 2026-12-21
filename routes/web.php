<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PartnerController;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', fn () => view('login'))->middleware('guest')->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware('guest');
Route::middleware('auth')->group(function () {
    Route::get('/', [InventoryController::class, 'stock'])->name('stock');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/barang', [MasterController::class, 'index'])->name('masters');
    Route::post('/barang', [MasterController::class, 'save']);
    Route::delete('/barang/{id}', [MasterController::class, 'destroy'])->whereNumber('id')->name('masters.destroy');
    Route::get('/resep', [MasterController::class, 'recipes'])->name('recipes');
    Route::post('/resep', [MasterController::class, 'saveRecipe']);
    Route::get('/transaksi/{type}', [InventoryController::class, 'form'])->name('transaction.form');
    Route::post('/periksa', [InventoryController::class, 'preview'])->name('transaction.preview');
    Route::post('/konfirmasi', [InventoryController::class, 'post'])->name('transaction.post');
    Route::get('/catatan/{id}', [InventoryController::class, 'show'])->name('transaction.show');
    Route::get('/rencana', [InventoryController::class, 'plan'])->name('plan');
    Route::get('/prediksi', [InventoryController::class, 'forecast'])->name('forecast');
    Route::get('/riwayat', [InventoryController::class, 'history'])->name('history');
    Route::get('/keuangan', [DebtController::class, 'index'])->name('debts.index');
    Route::get('/keuangan/tambah', [DebtController::class, 'create'])->name('debts.create');
    Route::get('/keuangan/rekan/tambah', [PartnerController::class, 'create'])->name('debts.partners.create');
    Route::post('/keuangan/rekan', [PartnerController::class, 'store'])->name('debts.partners.store');
    Route::get('/keuangan/rekan/{id}', [PartnerController::class, 'show'])->whereNumber('id')->name('debts.partners.show');
    Route::get('/keuangan/rekan/{id}/ubah', [PartnerController::class, 'edit'])->whereNumber('id')->name('debts.partners.edit');
    Route::put('/keuangan/rekan/{id}', [PartnerController::class, 'update'])->whereNumber('id')->name('debts.partners.update');
    Route::delete('/keuangan/rekan/{id}', [PartnerController::class, 'destroy'])->whereNumber('id')->name('debts.partners.destroy');
    Route::post('/keuangan', [DebtController::class, 'store'])->name('debts.store');
    Route::get('/keuangan/{id}/ubah', [DebtController::class, 'edit'])->whereNumber('id')->name('debts.edit');
    Route::put('/keuangan/{id}', [DebtController::class, 'update'])->whereNumber('id')->name('debts.update');
    Route::delete('/keuangan/{id}', [DebtController::class, 'destroy'])->whereNumber('id')->name('debts.destroy');
});
