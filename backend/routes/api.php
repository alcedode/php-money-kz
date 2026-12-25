<?php

declare(strict_types=1);

use Alcedo\MoneyApi\Http\Controllers\MoneyApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/money')->group(static function (): void {
    Route::post('/calculate', [MoneyApiController::class, 'calculate'])->name('money.api.calculate');
    Route::post('/convert', [MoneyApiController::class, 'convert'])->name('money.api.convert');
});
