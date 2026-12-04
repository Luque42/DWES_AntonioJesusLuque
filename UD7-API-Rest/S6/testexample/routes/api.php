<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['status' => 'ok']));
Route::get('/users', [UserController::class, 'index']);
Route::get('/users/{id}', [UserController::class, 'detail']);
