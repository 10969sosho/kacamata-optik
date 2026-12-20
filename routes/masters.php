<?php

use App\Http\Controllers\MasterController;
use Illuminate\Support\Facades\Route;

foreach (['outlets', 'sales', 'supervisors', 'refractionists', 'products'] as $section) {
    Route::prefix($section)->name($section.'.')->middleware('auth')->group(function () use ($section): void {
        Route::get('/', [MasterController::class, 'index'])->middleware($section === 'products' ? 'role:admin,supervisor,staff' : 'role:admin,supervisor')->name('index');
        Route::middleware('role:admin,supervisor')->group(function (): void {
            Route::get('/create', [MasterController::class, 'form'])->name('create');
            Route::get('/{id}/edit', [MasterController::class, 'form'])->name('edit');
            Route::post('/', [MasterController::class, 'save'])->name('store');
            Route::put('/{id}', [MasterController::class, 'save'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'destroy'])->name('destroy');
        });
    });
}
