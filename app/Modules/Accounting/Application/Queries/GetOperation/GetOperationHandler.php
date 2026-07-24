<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Queries\GetOperation;

use App\Modules\Accounting\Application\DTO\OperationData;

final readonly class GetOperationHandler
{
    public function __construct(private OperationReader $operations) {}

    public function handle(GetOperationQuery $query): OperationData
    {
        return $this->operations->getData($query->id);
    }
}
