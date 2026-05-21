<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NotifyController;

Route::post('/notify', [NotifyController::class, 'store']);
Route::post('/webhook/inventory-update', [NotifyController::class, 'handleInventoryUpdate']);

Route::get('/test', function () {
    return response()->json([
        'message' => 'API is working 🚀'
    ]);
});