<?php

use App\Http\Controllers\AnamnesisController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin,supervisor,staff'])->group(function (): void {
    Route::get('anamnesis/{anamnesis}/files/{attachment}', [AnamnesisController::class, 'file'])->name('anamnesis.file');
    Route::resource('anamnesis', AnamnesisController::class)->parameters(['anamnesis' => 'anamnesis']);
});
