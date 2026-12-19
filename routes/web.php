<?php

use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ReimbursementController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware('auth')->group(function () {
    Route::prefix('departments')->name('departments.')->controller(DepartmentController::class)->group(function () {
        Route::get('/', 'list')->name('list');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/', 'create')->name('create');
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'delete')->whereNumber('id')->name('delete');
    });

    Route::prefix('reimbursements')->name('reimbursements.')->controller(ReimbursementController::class)->group(function () {
        Route::get('/', 'list')->name('list');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/', 'create')->name('create');
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'delete')->whereNumber('id')->name('delete');
        Route::post('/{id}/submit', 'submit')->whereNumber('id')->name('submit');
        Route::post('/{id}/reprocess', 'reprocess')->whereNumber('id')->name('reprocess');
    });

    Route::prefix('expenses')->name('expenses.')->controller(ExpenseController::class)->group(function () {
        Route::get('/', 'list')->name('list');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/', 'create')->name('create');
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'delete')->whereNumber('id')->name('delete');
    });

    Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'list')->name('list');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/', 'create')->name('create');
        Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'delete')->whereNumber('id')->name('delete');
    });
});

require __DIR__.'/auth.php';
