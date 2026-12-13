<?php

use App\Http\Controllers\Auth\MicrosoftAuthController;
use App\Http\Controllers\EvidenceLocalDownloadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('auth/microsoft', [MicrosoftAuthController::class, 'redirect']);
Route::get('auth/microsoft/callback', [MicrosoftAuthController::class, 'callback']);
Route::post('auth/logout', [MicrosoftAuthController::class, 'logout']);

Route::get('evidence/local-download', EvidenceLocalDownloadController::class)
    ->middleware('signed')
    ->name('evidence.local.download');

if (app()->environment('local')) {
    Route::get('auth/local', [\App\Http\Controllers\Auth\LocalAuthController::class, 'login']);
}
