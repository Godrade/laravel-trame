<?php

use Godrade\Trame\Http\Controllers\AssetController;
use Godrade\Trame\Http\Controllers\ContentController;
use Godrade\Trame\Http\Controllers\DefinitionsController;
use Godrade\Trame\Http\Controllers\EditorController;
use Godrade\Trame\Http\Controllers\LinkController;
use Godrade\Trame\Http\Controllers\MediaController;
use Godrade\Trame\Http\Controllers\PreviewController;
use Godrade\Trame\Http\Controllers\RevisionController;
use Godrade\Trame\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

// Prefix, middleware ("can:trame.edit" included) and "trame." name are applied by the service provider.

Route::get('editor/{content}', [EditorController::class, 'show'])->name('editor');
Route::get('editor/{content}/frame', [EditorController::class, 'frame'])->name('editor.frame')->middleware('throttle:trame-preview');
Route::get('assets/{file}', AssetController::class)->name('assets');

Route::prefix('api')->name('api.')->group(function () {
    Route::get('definitions', DefinitionsController::class)->name('definitions');

    Route::get('contents/{content}', [ContentController::class, 'show'])->name('contents.show');
    Route::put('contents/{content}', [ContentController::class, 'update'])->name('contents.update')->middleware('can:trame.edit');
    Route::post('contents/{content}/publish', [ContentController::class, 'publish'])->name('contents.publish')->middleware('can:trame.edit');
    Route::post('contents/{content}/unpublish', [ContentController::class, 'unpublish'])->name('contents.unpublish')->middleware('can:trame.edit');

    Route::get('contents/{content}/revisions', [RevisionController::class, 'index'])->name('revisions.index');
    Route::post('contents/{content}/revisions/{revision}/restore', [RevisionController::class, 'restore'])->name('revisions.restore')->middleware('can:trame.edit');

    Route::get('links', [LinkController::class, 'index'])->name('links');

    Route::post('preview', PreviewController::class)->name('preview')->middleware('throttle:trame-preview');

    Route::get('media', [MediaController::class, 'index'])->name('media.index');
    Route::post('media', [MediaController::class, 'store'])->name('media.store')->middleware('can:trame.edit');
    Route::get('media/{media}', [MediaController::class, 'show'])->name('media.show');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy')->middleware('can:trame.edit');

    Route::get('templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::post('templates', [TemplateController::class, 'store'])->name('templates.store')->middleware('can:trame.edit');
    Route::put('templates/{template}', [TemplateController::class, 'update'])->name('templates.update')->middleware('can:trame.edit');
    Route::delete('templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy')->middleware('can:trame.edit');
});
