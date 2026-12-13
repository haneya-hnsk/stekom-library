<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\LoanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BookController::class, 'index']);

Route::resource('books', BookController::class)->except(['show']);

Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
Route::get('/loans/create', [LoanController::class, 'create'])->name('loans.create');
Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
Route::post('/loans/{loan}/return', [LoanController::class, 'markReturned'])->name('loans.return');
