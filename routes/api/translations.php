<?php

use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\LanguageController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TranslationController;
use Illuminate\Support\Facades\Route;

Route::get('export/{locale}', [ExportController::class, 'show'])->name('export.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('languages', [LanguageController::class, 'index'])->name('languages.index');
    Route::post('languages', [LanguageController::class, 'store'])->name('languages.store');

    Route::get('tags', [TagController::class, 'index'])->name('tags.index');
    Route::post('tags', [TagController::class, 'store'])->name('tags.store');

    Route::get('translations', [TranslationController::class, 'index'])->name('translations.index');
    Route::post('translations', [TranslationController::class, 'store'])->name('translations.store');

    Route::get('translations/{key}', [TranslationController::class, 'show'])
        ->where('key', '.*')->name('translations.show');
    Route::match(['put', 'patch'], 'translations/{key}', [TranslationController::class, 'update'])
        ->where('key', '.*')->name('translations.update');
    Route::delete('translations/{key}', [TranslationController::class, 'destroy'])
        ->where('key', '.*')->name('translations.destroy');
});
