<?php

use App\Http\Controllers\PatternController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\WordController;
use Illuminate\Support\Facades\Route;

// Web: HTML pages and the HTML forms they submit (session, CSRF, redirects with flash).
// JSON endpoints called from page scripts live in routes/api.php.

Route::redirect('/', '/targets');

// Targets
Route::resource('targets', TargetController::class)->only(['index', 'show', 'store']);
Route::post('/targets/bulk-destroy', [TargetController::class, 'bulkDestroy'])->name('targets.bulk-destroy');

// Pattern catalog
Route::get('/patterns', [PatternController::class, 'index'])->name('patterns.index');
Route::get('/patterns/{pattern}/edit', [PatternController::class, 'edit'])->name('patterns.edit');
Route::put('/patterns/{pattern}', [PatternController::class, 'update'])->name('patterns.update');

// Word catalog
Route::get('/words', [WordController::class, 'index'])->name('words.index');
Route::get('/words/create', [WordController::class, 'create'])->name('words.create');
Route::post('/words', [WordController::class, 'store'])->name('words.store');
Route::get('/words/{word}/edit', [WordController::class, 'edit'])->name('words.edit');
Route::put('/words/{word}', [WordController::class, 'update'])->name('words.update');
Route::delete('/words/{word}', [WordController::class, 'destroy'])->name('words.destroy');
