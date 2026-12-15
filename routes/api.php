<?php

use App\Http\Controllers\Api\StudioApiController;
use Illuminate\Support\Facades\Route;

// Public Studio APIs
Route::get('/templates', [StudioApiController::class, 'templates'])->name('api.templates');
Route::post('/submissions', [StudioApiController::class, 'storeSubmission'])->name('api.submissions.store');
Route::get('/submissions/track/{code}', [StudioApiController::class, 'trackSubmission'])->name('api.submissions.track');

// External Hospital Website Integration Feed
Route::get('/v1/announcements', [StudioApiController::class, 'announcements'])->name('api.v1.announcements');
