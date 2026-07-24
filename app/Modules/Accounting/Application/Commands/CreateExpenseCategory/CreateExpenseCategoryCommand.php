<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\CreateExpenseCategory;

final readonly class CreateExpenseCategoryCommand
{
    public function __construct(public string $name) {}
}
