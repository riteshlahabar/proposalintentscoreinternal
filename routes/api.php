<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\ProposalController;
use App\Http\Middleware\EnsureApiToken;
use Illuminate\Support\Facades\Route;

/*
 * Private API for our own apps (docs/private-api.md): no session and no cookies. The
 * limit comes before the token check, so guessing tokens is limited too.
 */
Route::prefix('v1')->name('api.v1.')->middleware(['throttle:120,1,private-api', EnsureApiToken::class])->group(function () {
    Route::post('proposals', [ProposalController::class, 'store'])->name('proposals.store');
    Route::get('proposals/{externalId}', [ProposalController::class, 'show'])->name('proposals.show');
    Route::get('events', EventController::class)->name('events.index');
});
