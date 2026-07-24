<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Queries\GetOperation;

use App\Modules\Accounting\Application\DTO\OperationData;

interface OperationReader
{
    public function getData(int $id): OperationData;
}
