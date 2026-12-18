<?php

use Illuminate\Support\Facades\Route;
use Modules\Salons\Http\Controllers\BranchController;
use Modules\Salons\Http\Controllers\SalonController;
use Modules\Salons\Http\Controllers\TeamController;

Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('salons', SalonController::class)->except('show');
        Route::post('salons/{salon}/select', [SalonController::class, 'select'])->name('salons.select');
        Route::resource('branches', BranchController::class)->except('show');
        Route::resource('team', TeamController::class)
            ->except('show')
            ->parameters(['team' => 'member']);
    });
