<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Queries\ListOperations;

use App\Modules\Accounting\Application\DTO\OperationPage;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryNotFound;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\Repositories\OperationRepository;

final readonly class ListOperationsHandler
{
    public function __construct(private OperationRepository $operations, private ExpenseCategoryRepository $categories) {}

    public function handle(ListOperationsQuery $query): OperationPage
    {
        foreach (array_filter([$query->filter->categoryId, ...$query->filter->categoryIds]) as $categoryId) {
            if (! $this->categories->exists($categoryId)) {
                throw new ExpenseCategoryNotFound($categoryId);
            }
        }

        return $this->operations->paginate($query->filter);
    }
}
