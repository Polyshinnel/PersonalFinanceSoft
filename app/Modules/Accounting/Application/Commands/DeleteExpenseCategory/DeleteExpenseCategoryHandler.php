<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\DeleteExpenseCategory;

use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryInUse;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryNotFound;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\Repositories\OperationRepository;

final readonly class DeleteExpenseCategoryHandler
{
    public function __construct(private ExpenseCategoryRepository $categories, private OperationRepository $operations) {}

    public function handle(DeleteExpenseCategoryCommand $command): void
    {
        if (! $this->categories->exists($command->id)) {
            throw new ExpenseCategoryNotFound($command->id);
        }
        if ($this->operations->categoryIsUsed($command->id)) {
            throw new ExpenseCategoryInUse($command->id);
        }
        $this->categories->delete($command->id);
    }
}
