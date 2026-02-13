<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JoinController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/join/{session}', [JoinController::class, 'show'])->name('join');
