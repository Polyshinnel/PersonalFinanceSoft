<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Repositories;

use App\Modules\Accounting\Application\DTO\ExpenseCategoryData;
use App\Modules\Accounting\Domain\Entities\ExpenseCategory;

interface ExpenseCategoryRepository
{
    public function exists(int $id): bool;

    public function existsByNormalizedName(string $name, ?int $exceptId = null): bool;

    public function save(ExpenseCategory $category): ExpenseCategory;

    public function delete(int $id): void;

    /** @return list<ExpenseCategoryData> */
    public function list(): array;
}
