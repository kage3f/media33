<?php

use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\FileController;

Route::post('/sessions', [SessionController::class, 'store']);
Route::post('/join/{session}', [DeviceController::class, 'join']);

Route::middleware('auth:sanctum')->group(function () {
    //
});

Route::get('/devices', [DeviceController::class, 'index']);
Route::get('/files', [FileController::class, 'index']);
Route::get('/files/{file}/download', [FileController::class, 'download']);
Route::post('/files/chunk', [FileController::class, 'uploadChunk']);
