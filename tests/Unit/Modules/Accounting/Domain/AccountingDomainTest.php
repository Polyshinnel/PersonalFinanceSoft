<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Accounting\Domain;

use App\Modules\Accounting\Application\Commands\CreateOperation\CreateOperationCommand;
use App\Modules\Accounting\Application\Commands\CreateOperation\CreateOperationHandler;
use App\Modules\Accounting\Application\Commands\DeleteExpenseCategory\DeleteExpenseCategoryCommand;
use App\Modules\Accounting\Application\Commands\DeleteExpenseCategory\DeleteExpenseCategoryHandler;
use App\Modules\Accounting\Application\DTO\OperationFilter;
use App\Modules\Accounting\Application\DTO\OperationPage;
use App\Modules\Accounting\Domain\Entities\ExpenseCategory;
use App\Modules\Accounting\Domain\Entities\Operation;
use App\Modules\Accounting\Domain\Enums\OperationType;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryInUse;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryNotFound;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\Repositories\OperationRepository;
use App\Modules\Accounting\Domain\ValueObjects\CategoryName;
use App\Modules\Accounting\Domain\ValueObjects\Money;
use App\Modules\Accounting\Domain\ValueObjects\OperationDate;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AccountingDomainTest extends TestCase
{
    public function test_money_normalizes_and_rejects_invalid_values(): void
    {
        self::assertSame('1.00', (new Money(' 1 '))->value);

        foreach (['0', '-1', '1.234', '10000000000000'] as $value) {
            try {
                new Money($value);
                self::fail("{$value} must be rejected.");
            } catch (InvalidArgumentException) {
            }
        }
    }

    public function test_date_and_category_name_are_strictly_normalized(): void
    {
        self::assertSame('Продукты и дом', (new CategoryName("  Продукты\u{00A0}\u{00A0}и\tдом  "))->displayName);
        self::assertSame('продукты', (new CategoryName('Продукты'))->normalizedName);

        $this->expectException(InvalidArgumentException::class);
        new OperationDate('2026-02-30');
    }

    public function test_operation_enforces_rules_and_normalizes_text(): void
    {
        $income = new Operation(null, new OperationDate('2026-07-24'), OperationType::Income, new Money('1'), '  Salary  ', null, '   ');
        self::assertSame('Salary', $income->description);
        self::assertNull($income->note);

        $this->expectException(InvalidArgumentException::class);
        new Operation(null, new OperationDate('2026-07-24'), OperationType::Expense, new Money('1'), 'Food', null, null);
    }

    public function test_handlers_check_category_existence_and_usage_without_laravel(): void
    {
        $categories = new AccountingFakeCategories;
        $operations = new AccountingFakeOperations;
        $create = new CreateOperationHandler($operations, $categories);

        $this->expectException(ExpenseCategoryNotFound::class);
        $create->handle(new CreateOperationCommand('2026-07-24', 'expense', '10', 'Food', 9));
    }

    public function test_used_category_cannot_be_deleted_and_filter_is_validated(): void
    {
        $categories = new AccountingFakeCategories(exists: true);
        $operations = new AccountingFakeOperations(used: true);
        $handler = new DeleteExpenseCategoryHandler($categories, $operations);

        try {
            $handler->handle(new DeleteExpenseCategoryCommand(1));
            self::fail('Used category must not be deleted.');
        } catch (ExpenseCategoryInUse) {
            self::assertFalse($categories->deleted);
        }

        $this->expectException(InvalidArgumentException::class);
        new OperationFilter(new OperationDate('2026-07-25'), new OperationDate('2026-07-24'));
    }
}

final class AccountingFakeCategories implements ExpenseCategoryRepository
{
    public bool $deleted = false;

    public function __construct(private readonly bool $exists = false) {}

    public function exists(int $id): bool
    {
        return $this->exists;
    }

    public function existsByNormalizedName(string $name, ?int $exceptId = null): bool
    {
        return false;
    }

    public function save(ExpenseCategory $category): ExpenseCategory
    {
        return new ExpenseCategory(1, $category->name);
    }

    public function delete(int $id): void
    {
        $this->deleted = true;
    }

    public function list(): array
    {
        return [];
    }
}

final class AccountingFakeOperations implements OperationRepository
{
    public function __construct(private readonly bool $used = false) {}

    public function get(int $id): Operation
    {
        throw new \LogicException('Not used.');
    }

    public function save(Operation $operation): Operation
    {
        return new Operation(1, $operation->date, $operation->type, $operation->amount, $operation->description, $operation->categoryId, $operation->note);
    }

    public function delete(int $id): void {}

    public function categoryIsUsed(int $categoryId): bool
    {
        return $this->used;
    }

    public function paginate(OperationFilter $filter): OperationPage
    {
        return new OperationPage([], 0, 1, 20);
    }
}
