<?php

use App\Http\Controllers\DropController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DropController::class, 'index'])->name('home');

Route::post('/drops', [DropController::class, 'store'])->name('drops.store');
Route::get('/drops/{token}/success', [DropController::class, 'success'])->name('drops.success');

Route::get('/my-drops', [DropController::class, 'mine'])->name('drops.mine');
Route::delete('/my-drops/{token}', [DropController::class, 'destroy'])->name('drops.destroy');

Route::get('/d/{token}', [DropController::class, 'landing'])->name('drops.landing');
Route::post('/d/{token}/download', [DropController::class, 'download'])->name('drops.download');
