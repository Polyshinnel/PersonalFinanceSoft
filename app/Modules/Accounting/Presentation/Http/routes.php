<?php

declare(strict_types=1);

use App\Modules\Accounting\Presentation\Http\Controllers\ExpenseCategoryController;
use App\Modules\Accounting\Presentation\Http\Controllers\OperationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:web')->group(function (): void {
    Route::apiResource('expense-categories', ExpenseCategoryController::class)
        ->except('show')
        ->parameters(['expense-categories' => 'id'])
        ->whereNumber('id');

    Route::apiResource('operations', OperationController::class)
        ->parameters(['operations' => 'id'])
        ->whereNumber('id');
});
