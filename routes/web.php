<?php

use App\Http\Controllers\It\AuthController;
use App\Http\Controllers\It\DashboardController;
use App\Http\Controllers\It\SettingController;
use App\Http\Controllers\It\SubmissionController;
use App\Http\Controllers\It\TemplateController;
use App\Http\Controllers\It\UserController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// Public Hospital Onepage Routes
Route::get('/', [PublicController::class, 'studio'])->name('public.studio');
Route::get('/track', [PublicController::class, 'track'])->name('public.track');
Route::get('/news', [PublicController::class, 'news'])->name('public.news');

// IT Staff Authentication
Route::prefix('it')->name('it.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware('it.auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Submissions approval & queue
        Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
        Route::post('/submissions/{submission}/approve', [SubmissionController::class, 'approve'])->name('submissions.approve');
        Route::post('/submissions/{submission}/reject', [SubmissionController::class, 'reject'])->name('submissions.reject');
        Route::post('/submissions/{submission}/retry', [SubmissionController::class, 'retry'])->name('submissions.retry');
        Route::delete('/submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');

        // Templates CRUD
        Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
        Route::get('/templates/create', [TemplateController::class, 'create'])->name('templates.create');
        Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
        Route::get('/templates/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
        Route::put('/templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

        // IT Users Management CRUD
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Settings & Connection tests
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-facebook', [SettingController::class, 'testFacebook'])->name('settings.test-facebook');
        Route::post('/settings/test-website', [SettingController::class, 'testWebsite'])->name('settings.test-website');
        Route::post('/settings/test-moph-notify', [SettingController::class, 'testMophNotify'])->name('settings.test-moph-notify');
    });
});
