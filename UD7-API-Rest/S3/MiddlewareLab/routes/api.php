<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\{CheckAge, CheckRequiredHeader};

Route::get('/ping', fn () => ['ok' => true]);
Route::match(['get', 'post'], '/admin/ping', fn () => ['message' => 'You are admin'])
    ->middleware('admin.name');
Route::get('/adult', fn () => ['message' => 'Acceso permitido'])
    ->middleware(CheckAge::class);
Route::middleware(CheckRequiredHeader::class)->prefix('client')
    ->group(function () {
        Route::get('/status', fn () => ['status' => 'online']);
        Route::get('/catalog', fn () => ['items' => ['Keyboard', 'Mouse']]);
    });
Route::get('/environment', fn () => ['ok' => true])
    ->middleware('environment.check:dev,test');
Route::get('/combined', fn () => ['ok' => true])->middleware(['admin.name', CheckAge::class, CheckRequiredHeader::class]);
