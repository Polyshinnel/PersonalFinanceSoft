<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\CreateExpenseCategory;

use App\Modules\Accounting\Application\DTO\ExpenseCategoryData;
use App\Modules\Accounting\Domain\Entities\ExpenseCategory;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryAlreadyExists;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\ValueObjects\CategoryName;

final readonly class CreateExpenseCategoryHandler
{
    public function __construct(private ExpenseCategoryRepository $categories) {}

    public function handle(CreateExpenseCategoryCommand $command): ExpenseCategoryData
    {
        $name = new CategoryName($command->name);
        if ($this->categories->existsByNormalizedName($name->normalizedName)) {
            throw new ExpenseCategoryAlreadyExists($name->displayName);
        }

        return ExpenseCategoryData::fromDomain($this->categories->save(new ExpenseCategory(null, $name)));
    }
}
