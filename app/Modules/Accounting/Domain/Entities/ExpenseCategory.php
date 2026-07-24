<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Entities;

use App\Modules\Accounting\Domain\ValueObjects\CategoryName;

final readonly class ExpenseCategory
{
    public function __construct(public ?int $id, public CategoryName $name) {}
}
