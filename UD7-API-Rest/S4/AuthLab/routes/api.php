<?php

use App\Http\Controllers\AuthController;
use App\Http\Middleware\AuthenticateOnceBasic;
use App\Http\Middleware\CheckApiKey;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::post('/create', [AuthController::class, 'store'])->middleware('throttle:5,1');

Route::post('/credentials', [AuthController::class, 'checkCredentials'])
    ->middleware('throttle:5,1');

Route::get('/basic/profile', fn () => new UserResource(Auth::guard('web')->user()))
    ->middleware(['throttle:10,1', AuthenticateOnceBasic::class]);

Route::post('/login', [AuthController::class, 'loginUser'])
    ->middleware('throttle:5,1');

Route::get('/user', function (Request $request) {
    return new UserResource($request->user());
})->middleware('auth:sanctum');

Route::get('/reports', fn () => ['reports' => ['Report A', 'Report B']])
    ->middleware(['auth:sanctum', 'abilities:reports:read']);

Route::get('/profile', fn (Request $request) => new UserResource($request->user()))
    ->middleware(['auth:sanctum', 'abilities:profile:read']);

Route::get('/private/ping', fn () => ['pong' => true])
    ->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('/logout', [AuthController::class, 'logout']);
    Route::delete('/logout-all', [AuthController::class, 'logoutAll']);
});

Route::get('/integration/status', fn () => ['status' => 'online'])
    ->middleware(['throttle:30,1', CheckApiKey::class]);
