<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\SupabaseAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->controller(SupabaseAuthController::class)->group(function (): void {
    Route::post('register', 'register')->middleware('throttle:5,1')->name('register');
    Route::post('login', 'login')->middleware('throttle:10,1')->name('login');
    Route::middleware('supabase.auth')->group(function (): void {
        Route::get('me', 'me')->name('me');
        Route::post('logout', 'logout')->name('logout');
    });
});

Route::apiResource('contacts', ContactController::class)
    ->middleware('supabase.auth')
    ->whereNumber('contact');
