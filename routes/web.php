<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopifyController;

Route::get('/', function () {
    return view('welcome');
});

//Route::get('/', [HomeController::class, 'index']);

Route::get('/install', [ShopifyController::class, 'install']);
Route::get('/auth/callback', [ShopifyController::class, 'callback']);
Route::get('/home', [ShopifyController::class, 'home']);

Route::get('/auth', function (\Illuminate\Http\Request $request) {
    return redirect()->route('shopify.authenticate', ['shop' => $request->shop]);
});