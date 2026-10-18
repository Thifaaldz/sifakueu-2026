<?php

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use App\Http\Controllers\LetterDocumentController;
use App\Http\Controllers\LetterVerificationController;

/* NOTE: Do Not Remove
/ Livewire asset handling if using sub folder in domain
*/

Livewire::setUpdateRoute(function ($handle) {
    return Route::post(config('app.asset_prefix') . '/livewire/update', $handle);
});

Livewire::setScriptRoute(function ($handle) {
    return Route::get(config('app.asset_prefix') . '/livewire/livewire.js', $handle);
});
/*
/ END
*/
// Landing page + registrasi fakultas hanya di host pusat; host tenant langsung ke login.
Route::get('/', function () {
    if (app(\App\Support\Tenancy\TenantContext::class)->get()) {
        return redirect()->to(\App\Support\Access\PanelAccess::gatewayLoginUrl());
    }

    return view('landing');
})->name('landing');

// Pintu login bersama semua role; diarahkan ke panel gateway sesuai host (pusat/tenant).
Route::get('/login', fn () => redirect()->to(\App\Support\Access\PanelAccess::gatewayLoginUrl()))->name('login');

Route::get('/verify/letter/{token}', [LetterVerificationController::class, 'show'])->name('letters.verify');
Route::get('/letters/{surat}/download', [LetterDocumentController::class, 'download'])->middleware('auth')->name('letters.download');
