<?php

use App\Http\Controllers\PatternController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\WordController;
use Illuminate\Support\Facades\Route;

// API: JSON only, served under /api and called from page scripts.
// Success responses carry "ok": true; every failure is {"ok": false, "error": "..."}
// (validation failures add "errors"), rendered in bootstrap/app.php.

// Targets
Route::get('/targets/{target}', [TargetController::class, 'apiShow'])->name('api.targets.show');
Route::delete('/targets/{target}', [TargetController::class, 'apiDestroy'])->name('api.targets.destroy');
Route::post('/targets/bulk-destroy', [TargetController::class, 'apiBulkDestroy'])->name('api.targets.bulk-destroy');
Route::post('/targets/{target}/process-new-matches', [TargetController::class, 'fillNewMatches'])->name('api.targets.process-new-matches');
Route::post('/targets/{target}/mark-matches-seen', [TargetController::class, 'markMatchesSeen'])->name('api.targets.mark-matches-seen');
Route::post('/targets/{target}/add-word', [TargetController::class, 'addWord'])->name('api.targets.add-word');
Route::post('/targets/{target}/star', [TargetController::class, 'star'])->name('api.targets.star');
Route::post('/targets/{target}/unstar', [TargetController::class, 'unstar'])->name('api.targets.unstar');
Route::post('/target-patterns/{pattern}/search', [TargetController::class, 'searchTargetPattern'])->name('api.target-patterns.search');

// Pattern catalog
Route::post('/patterns/{pattern}/type', [PatternController::class, 'updateType'])->name('api.patterns.update-type');
Route::post('/patterns/reorder', [PatternController::class, 'reorder'])->name('api.patterns.reorder');
Route::post('/patterns/export', [PatternController::class, 'export'])->name('api.patterns.export');

// Word catalog
Route::post('/words/{word}/promote', [WordController::class, 'promote'])->name('api.words.promote');
Route::post('/words/{word}/demote', [WordController::class, 'demote'])->name('api.words.demote');
Route::post('/words/commit-resources', [WordController::class, 'commitResources'])->name('api.words.commit-resources');

// System
Route::get('/system/heartbeat', [SystemController::class, 'heartbeat'])->name('api.system.heartbeat');
