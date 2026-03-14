<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/docs', function () {
    return view('docs');
});

Route::get('/docs/openapi.json', function () {
    $path = storage_path('api-docs/openapi.json');

    if (! file_exists($path)) {
        Artisan::call('docs:generate');
    }

    return response()->file($path, [
        'Content-Type' => 'application/json',
    ]);
});

Route::get('/health/live', function () {
    return response()->json([
        'status' => 'alive',
    ]);
});

Route::get('/health/ready', function () {
    try {
        DB::connection()->getPdo();
    } catch (\Throwable $exception) {
        return response()->json([
            'status' => 'not_ready',
            'database' => false,
        ], 503);
    }

    return response()->json([
        'status' => 'ready',
        'database' => true,
    ]);
});
