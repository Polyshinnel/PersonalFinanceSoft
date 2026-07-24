<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Queries\ListExpenseCategories;

use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;

final readonly class ListExpenseCategoriesHandler
{
    public function __construct(private ExpenseCategoryRepository $categories) {}

    public function handle(ListExpenseCategoriesQuery $query): array
    {
        return $this->categories->list();
    }
}
