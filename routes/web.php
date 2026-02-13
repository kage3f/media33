<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JoinController;

Route::get('/', function () {
    return view('index');
});

Route::get('/join/{session}', [JoinController::class, 'show'])->name('join');

Route::get('/app', function () {
    return view('app');
})->name('app');
