<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\DTO;

use App\Modules\Accounting\Domain\Entities\ExpenseCategory;

final readonly class ExpenseCategoryData
{
    public function __construct(public int $id, public string $name) {}

    public static function fromDomain(ExpenseCategory $category): self
    {
        return new self($category->id ?? throw new \LogicException('Category must have an ID.'), $category->name->displayName);
    }
}
