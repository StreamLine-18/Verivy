<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/validate/{project_number}', [\App\Http\Controllers\ValidationController::class, 'verify'])->name('validate.verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [\App\Http\Controllers\WebAuthController::class, 'create'])->name('login');
    Route::post('/login', [\App\Http\Controllers\WebAuthController::class, 'store']);
});

Route::post('/logout', [\App\Http\Controllers\WebAuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/users', [\App\Http\Controllers\UserController::class, 'index'])->name('users.index');
    Route::post('/users', [\App\Http\Controllers\UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('users.destroy');
    Route::post('projects/{project}/submit', [\App\Http\Controllers\ProjectController::class, 'submit'])->name('projects.submit');
    Route::get('/projects/export', [\App\Http\Controllers\ProjectController::class, 'export'])->name('projects.export');
    Route::resource('projects', \App\Http\Controllers\ProjectController::class)->except(['create', 'edit']);
    
    // Review Routes
    Route::get('/projects/{project}/stamp', [\App\Http\Controllers\ProjectController::class, 'stamp'])->name('projects.stamp');
    Route::post('/projects/{project}/approve', [\App\Http\Controllers\ReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('/projects/{project}/approve-stamp', [\App\Http\Controllers\ReviewController::class, 'approveStamp'])->name('reviews.approveStamp');
    Route::post('/projects/{project}/reject', [\App\Http\Controllers\ReviewController::class, 'reject'])->name('reviews.reject');
    Route::post('/projects/{project}/revision', [\App\Http\Controllers\ReviewController::class, 'revision'])->name('reviews.revision');
    
    // Document Routes
    Route::post('/projects/{project}/documents', [\App\Http\Controllers\DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/download', [\App\Http\Controllers\DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [\App\Http\Controllers\DocumentController::class, 'destroy'])->name('documents.destroy');
    
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

