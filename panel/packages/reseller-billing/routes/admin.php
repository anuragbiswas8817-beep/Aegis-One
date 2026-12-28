<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use AegisOneExtensions\ResellerBilling\Http\Controllers\Api\Admin\Resellers\ResellerController;
use AegisOneExtensions\ResellerBilling\Http\Controllers\Api\Admin\Resellers\SuspensionController;

Route::get('/resellers', [ResellerController::class, 'index'])->name('resellers.index');
Route::post('/resellers', [ResellerController::class, 'store'])->name('resellers.store');
Route::get('/resellers/{reseller:id}', [ResellerController::class, 'show'])->name('resellers.show');
Route::put('/resellers/{reseller:id}', [ResellerController::class, 'update'])->name('resellers.update');
Route::delete('/resellers/{reseller:id}', [ResellerController::class, 'destroy'])->name('resellers.delete');
Route::post('/resellers/{reseller:id}/suspend', [SuspensionController::class, 'suspend'])->name('resellers.suspend');
Route::post('/resellers/{reseller:id}/unsuspend', [SuspensionController::class, 'unsuspend'])->name('resellers.unsuspend');
