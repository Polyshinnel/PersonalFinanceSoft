<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\RenameExpenseCategory;

use App\Modules\Accounting\Application\DTO\ExpenseCategoryData;
use App\Modules\Accounting\Domain\Entities\ExpenseCategory;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryAlreadyExists;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryNotFound;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\ValueObjects\CategoryName;

final readonly class RenameExpenseCategoryHandler
{
    public function __construct(private ExpenseCategoryRepository $categories) {}

    public function handle(RenameExpenseCategoryCommand $command): ExpenseCategoryData
    {
        if (! $this->categories->exists($command->id)) {
            throw new ExpenseCategoryNotFound($command->id);
        }
        $name = new CategoryName($command->name);
        if ($this->categories->existsByNormalizedName($name->normalizedName, $command->id)) {
            throw new ExpenseCategoryAlreadyExists($name->displayName);
        }

        return ExpenseCategoryData::fromDomain($this->categories->save(new ExpenseCategory($command->id, $name)));
    }
}
