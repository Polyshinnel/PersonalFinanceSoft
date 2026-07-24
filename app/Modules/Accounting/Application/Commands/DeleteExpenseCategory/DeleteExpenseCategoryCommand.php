<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\DeleteExpenseCategory;

final readonly class DeleteExpenseCategoryCommand
{
    public function __construct(public int $id) {}
}
