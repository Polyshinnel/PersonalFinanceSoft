<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\RenameExpenseCategory;

final readonly class RenameExpenseCategoryCommand
{
    public function __construct(public int $id, public string $name) {}
}
