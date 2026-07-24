<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Queries\GetOperation;

final readonly class GetOperationQuery
{
    public function __construct(public int $id) {}
}
