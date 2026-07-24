<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AccountingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bindings добавляются на шаге 4.
    }

    public function boot(): void
    {
        Route::middleware('web')
            ->prefix('api')
            ->group(__DIR__.'/../../Presentation/Http/routes.php');
    }
}
