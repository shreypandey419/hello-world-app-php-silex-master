<?php

use App\Http\Controllers\BigCommerceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('app');
});

Route::get('/load', [BigCommerceController::class, 'handleLoad']);

Route::get('/auth/callback', [BigCommerceController::class, 'handleCallback']);

Route::get('/remove-user', [BigCommerceController::class, 'handleRemoveUser']);

Route::get('/storefront/{storeHash}/customers/{jwtToken}/recently_purchased.html', [BigCommerceController::class, 'handleStorefront']);

Route::get('/api/products', [BigCommerceController::class, 'getProducts']);
Route::get('/api/orders', [BigCommerceController::class, 'getOrders']);

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
