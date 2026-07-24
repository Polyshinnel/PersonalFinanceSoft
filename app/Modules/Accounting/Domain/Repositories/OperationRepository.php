<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Repositories;

use App\Modules\Accounting\Application\DTO\OperationFilter;
use App\Modules\Accounting\Application\DTO\OperationPage;
use App\Modules\Accounting\Domain\Entities\Operation;

interface OperationRepository
{
    public function get(int $id): Operation;

    public function save(Operation $operation): Operation;

    public function delete(int $id): void;

    public function categoryIsUsed(int $categoryId): bool;

    public function paginate(OperationFilter $filter): OperationPage;
}
