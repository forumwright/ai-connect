<?php

use Forumwright\AiConnect\Pages\ConnectController;
use Forumwright\AiConnect\Pages\FilesController;
use Forumwright\AiConnect\Pages\NotMeController;
use Forumwright\AiConnect\Pages\OwnController;
use Illuminate\Support\Facades\Route;

// The pages for people. What apps use is in apps.php: no session, no cookie.
Route::get('/forumwright-mcp/connect', [ConnectController::class, 'ask'])->middleware(['auth', 'verified', 'throttle:60,1,forumwright-ai-connect-ask'])->name('ai-connect.connect');
Route::post('/forumwright-mcp/connect', [ConnectController::class, 'answer'])->middleware(['auth', 'verified', 'throttle:6,1,password-check', 'throttle:20,1,forumwright-ai-connect-answer'])->name('ai-connect.answer');
Route::middleware('throttle:30,1,forumwright-ai-connect-not-me')->whereNumber('id')->where(['proof' => '[0-9a-f]{40}'])->group(function () {
    Route::get('/forumwright-mcp/not-me/{id}/{proof}', [NotMeController::class, 'show'])->name('ai-connect.not-me');
    Route::post('/forumwright-mcp/not-me/{id}/{proof}', [NotMeController::class, 'end']);
});
Route::get('/settings/ai-connect/files/{what}/{mark}', FilesController::class)->whereIn('what', ['look', 'script'])->where('mark', '[0-9a-f]+')->withoutMiddleware('web')->name('ai-connect.file');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/settings/ai-connect', [OwnController::class, 'show'])->name('ai-connect.own');
    Route::middleware('throttle:60,1,forumwright-ai-connect-own')->whereNumber('id')->group(function () {
        Route::post('/settings/ai-connect/my-posts', [OwnController::class, 'myPosts'])->name('ai-connect.my-posts');
        Route::post('/settings/ai-connect/{id}/pause', [OwnController::class, 'pause'])->name('ai-connect.pause');
        Route::post('/settings/ai-connect/{id}/disconnect', [OwnController::class, 'disconnect'])->name('ai-connect.disconnect');
        Route::post('/settings/ai-connect/{id}/try', [OwnController::class, 'tryIt'])->name('ai-connect.try');
    });
});
