<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Providers;

use App\Modules\Accounting\Application\Queries\GetOperation\OperationReader;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\Repositories\OperationRepository;
use App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Repositories\EloquentExpenseCategoryRepository;
use App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Repositories\EloquentOperationRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AccountingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ExpenseCategoryRepository::class, EloquentExpenseCategoryRepository::class);
        $this->app->bind(OperationRepository::class, EloquentOperationRepository::class);
        $this->app->bind(OperationReader::class, EloquentOperationRepository::class);
    }

    public function boot(): void
    {
        Route::middleware('web')
            ->prefix('api')
            ->group(__DIR__.'/../../Presentation/Http/routes.php');
    }
}
