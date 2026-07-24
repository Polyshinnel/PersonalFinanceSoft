<?php

use App\Modules\Accounting\Infrastructure\Providers\AccountingServiceProvider;
use App\Modules\Identity\Infrastructure\Providers\IdentityServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\DatabaseSafetyServiceProvider;

return [
    AppServiceProvider::class,
    DatabaseSafetyServiceProvider::class,
    IdentityServiceProvider::class,
    AccountingServiceProvider::class,
];
