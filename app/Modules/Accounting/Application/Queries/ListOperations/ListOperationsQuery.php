<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Queries\ListOperations;

use App\Modules\Accounting\Application\DTO\OperationFilter;

final readonly class ListOperationsQuery
{
    public function __construct(public OperationFilter $filter) {}
}
