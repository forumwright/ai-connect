<?php

use Forumwright\AiConnect\Pages\KeysController;
use Forumwright\AiConnect\Pages\ServerController;
use Forumwright\AiConnect\Pages\WaysController;
use Illuminate\Support\Facades\Route;

// What apps use. No session and no cookie: a key says who's asking, or nobody is.
Route::post('/forumwright-mcp', [ServerController::class, 'ask'])->middleware('throttle:600,1,forumwright-ai-connect-server')->name('ai-connect.server');
Route::match(['get', 'delete'], '/forumwright-mcp', [ServerController::class, 'other'])->name('ai-connect.server.other');

// Where an app finds the way. Some hosts answer at /.well-known by themselves, and a community in a folder doesn't own it:
// the ones below our own address are there in every case.
Route::middleware('throttle:300,1,forumwright-ai-connect-ways')->group(function () {
    Route::get('/.well-known/oauth-protected-resource/{path?}', [WaysController::class, 'place'])->where('path', '.*')->name('ai-connect.place');
    Route::get('/forumwright-mcp/.well-known/oauth-protected-resource', [WaysController::class, 'place'])->name('ai-connect.place.own');
    Route::get('/.well-known/oauth-authorization-server/{path?}', [WaysController::class, 'signIn'])->where('path', '.*')->name('ai-connect.sign-in');
    Route::get('/.well-known/openid-configuration/{path?}', [WaysController::class, 'signIn'])->where('path', '.*')->name('ai-connect.sign-in.other');
    Route::get('/forumwright-mcp/.well-known/{which}', [WaysController::class, 'signIn'])->whereIn('which', ['openid-configuration', 'oauth-authorization-server'])->name('ai-connect.sign-in.own');
});

// Many members' apps call from the same few addresses of their company, so these allow more than a person needs.
Route::post('/forumwright-mcp/token', [KeysController::class, 'token'])->middleware('throttle:300,1,forumwright-ai-connect-token')->name('ai-connect.token');
Route::post('/forumwright-mcp/register', [KeysController::class, 'register'])->middleware('throttle:120,1,forumwright-ai-connect-register')->name('ai-connect.register');
Route::post('/forumwright-mcp/revoke', [KeysController::class, 'revoke'])->middleware('throttle:300,1,forumwright-ai-connect-revoke')->name('ai-connect.revoke');
