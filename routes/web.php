<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductImportController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/uploads', function () {
    return view('uploads'); // resources/views/uploads.blade.php
})->name('uploads');


Route::get('/products/import', [ProductImportController::class, 'index']);
Route::post('/products/import', [ProductImportController::class, 'upload']);
Route::get('/products/import/{import}/progress', [ProductImportController::class, 'progress']);
