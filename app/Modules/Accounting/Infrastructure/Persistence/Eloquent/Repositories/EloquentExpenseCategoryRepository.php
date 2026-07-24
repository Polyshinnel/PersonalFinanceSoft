<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Repositories;

use App\Modules\Accounting\Application\DTO\ExpenseCategoryData;
use App\Modules\Accounting\Domain\Entities\ExpenseCategory;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryAlreadyExists;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryInUse;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\ValueObjects\CategoryName;
use App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Models\ExpenseCategoryModel;
use Illuminate\Database\QueryException;

final class EloquentExpenseCategoryRepository implements ExpenseCategoryRepository
{
    public function exists(int $id): bool
    {
        return ExpenseCategoryModel::query()->whereKey($id)->exists();
    }

    public function existsByNormalizedName(string $name, ?int $exceptId = null): bool
    {
        return ExpenseCategoryModel::query()->where('normalized_name', $name)->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))->exists();
    }

    public function save(ExpenseCategory $category): ExpenseCategory
    {
        try {
            $model = $category->id === null
                ? ExpenseCategoryModel::query()->create(['name' => $category->name->displayName, 'normalized_name' => $category->name->normalizedName])
                : tap(ExpenseCategoryModel::query()->findOrFail($category->id), fn (ExpenseCategoryModel $model) => $model->update(['name' => $category->name->displayName, 'normalized_name' => $category->name->normalizedName]));
        } catch (QueryException $exception) {
            if ($this->isUniqueNameViolation($exception)) {
                throw new ExpenseCategoryAlreadyExists($category->name->displayName, $exception);
            }
            throw $exception;
        }

        return new ExpenseCategory($model->getKey(), new CategoryName($model->name));
    }

    public function delete(int $id): void
    {
        try {
            ExpenseCategoryModel::query()->whereKey($id)->delete();
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception)) {
                throw new ExpenseCategoryInUse($id, $exception);
            }
            throw $exception;
        }
    }

    public function list(): array
    {
        return ExpenseCategoryModel::query()->select(['id', 'name'])->orderBy('name')->orderBy('id')->get()
            ->map(static fn (ExpenseCategoryModel $model): ExpenseCategoryData => new ExpenseCategoryData($model->getKey(), $model->name))->all();
    }

    private function isUniqueNameViolation(QueryException $exception): bool
    {
        $message = mb_strtolower($exception->getMessage());

        return (string) $exception->getCode() === '23000' && (str_contains($message, 'expense_categories_normalized_name_unique') || str_contains($message, 'normalized_name'));
    }

    private function isForeignKeyViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23000'
            && str_contains(mb_strtolower($exception->getMessage()), 'foreign key');
    }
}
