<?php

use App\Modules\EventRequests\Http\Controllers\EventRequestController;
use Illuminate\Support\Facades\Route;

// La vitrine relaie les envois : la limite s'applique à son serveur, donc à l'ensemble des visiteurs.
Route::post('event-requests', [EventRequestController::class, 'store'])->middleware('throttle:30,1');

Route::middleware(['auth:sanctum', 'permission:customers.view'])->group(function () {
    Route::get('event-requests', [EventRequestController::class, 'index']);
    Route::patch('event-requests/{eventRequest}', [EventRequestController::class, 'update'])->whereNumber('eventRequest');
});
