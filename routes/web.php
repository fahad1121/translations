<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/docs', function () {
    return view('swagger');
})->name('docs');

Route::get('/openapi.yaml', function () {
    return response()->file(base_path('openapi.yaml'), ['Content-Type' => 'application/yaml']);
})->name('openapi.yaml');
