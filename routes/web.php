<?php

use App\Http\Controllers\AccountingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('accounting.index'));

Route::prefix('accounting')->name('accounting.')->group(function () {
    Route::get('/', [AccountingController::class, 'index'])->name('index');
    Route::post('/entries', [AccountingController::class, 'store'])->name('entries.store');
    Route::patch('/entries/{journalEntry}/void', [AccountingController::class, 'void'])->name('entries.void');
});