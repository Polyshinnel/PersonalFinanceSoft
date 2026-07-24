<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Repositories;

use App\Modules\Accounting\Application\DTO\OperationData;
use App\Modules\Accounting\Application\DTO\OperationFilter;
use App\Modules\Accounting\Application\DTO\OperationPage;
use App\Modules\Accounting\Application\Queries\GetOperation\OperationReader;
use App\Modules\Accounting\Domain\Entities\Operation;
use App\Modules\Accounting\Domain\Enums\OperationType;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryNotFound;
use App\Modules\Accounting\Domain\Exceptions\OperationNotFound;
use App\Modules\Accounting\Domain\Repositories\OperationRepository;
use App\Modules\Accounting\Domain\ValueObjects\Money;
use App\Modules\Accounting\Domain\ValueObjects\OperationDate;
use App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Models\OperationModel;
use Illuminate\Database\QueryException;

final class EloquentOperationRepository implements OperationReader, OperationRepository
{
    public function get(int $id): Operation
    {
        $model = OperationModel::query()->find($id);
        if ($model === null) {
            throw new OperationNotFound($id);
        }

        return $this->toDomain($model);
    }

    public function getData(int $id): OperationData
    {
        $model = OperationModel::query()->with('expenseCategory:id,name')->find($id);
        if ($model === null) {
            throw new OperationNotFound($id);
        }

        return $this->toData($model);
    }

    public function save(Operation $operation): Operation
    {
        $attributes = [
            'operation_date' => $operation->date->value,
            'type' => $operation->type->value,
            'amount' => $operation->amount->value,
            'description' => $operation->description,
            'expense_category_id' => $operation->categoryId,
            'note' => $operation->note,
        ];
        try {
            $model = $operation->id === null
                ? OperationModel::query()->create($attributes)
                : tap(OperationModel::query()->findOrFail($operation->id), fn (OperationModel $model) => $model->update($attributes));
        } catch (QueryException $exception) {
            if ($this->isForeignKeyViolation($exception) && $operation->categoryId !== null) {
                throw new ExpenseCategoryNotFound($operation->categoryId);
            }
            throw $exception;
        }

        return $this->toDomain($model->fresh());
    }

    public function delete(int $id): void
    {
        OperationModel::query()->whereKey($id)->delete();
    }

    public function categoryIsUsed(int $categoryId): bool
    {
        return OperationModel::query()->where('expense_category_id', $categoryId)->exists();
    }

    public function paginate(OperationFilter $filter): OperationPage
    {
        $query = OperationModel::query()->select(['id', 'operation_date', 'type', 'amount', 'description', 'expense_category_id', 'note'])
            ->with('expenseCategory:id,name')
            ->when($filter->dateFrom !== null, fn ($query) => $query->whereDate('operation_date', '>=', $filter->dateFrom->value))
            ->when($filter->dateTo !== null, fn ($query) => $query->whereDate('operation_date', '<=', $filter->dateTo->value))
            ->when($filter->categoryId !== null, fn ($query) => $query->where('expense_category_id', $filter->categoryId))
            ->when($filter->categoryIds !== [], fn ($query) => $query->whereIn('expense_category_id', $filter->categoryIds))
            ->when($filter->type !== null, fn ($query) => $query->where('type', $filter->type->value));
        $total = (clone $query)->count();
        $items = $query->orderByDesc('operation_date')->orderByDesc('id')->forPage($filter->page, $filter->perPage)->get()
            ->map(fn (OperationModel $model): OperationData => $this->toData($model))->all();

        return new OperationPage($items, $total, $filter->page, $filter->perPage);
    }

    private function toDomain(OperationModel $model): Operation
    {
        return new Operation($model->getKey(), new OperationDate($model->operation_date->format('Y-m-d')), OperationType::from($model->type), new Money($model->amount), $model->description, $model->expense_category_id === null ? null : (int) $model->expense_category_id, $model->note);
    }

    private function toData(OperationModel $model): OperationData
    {
        $operation = OperationData::fromDomain($this->toDomain($model));

        return new OperationData(
            $operation->id,
            $operation->operationDate,
            $operation->type,
            $operation->amount,
            $operation->description,
            $operation->categoryId,
            $operation->note,
            $model->expenseCategory?->name,
        );
    }

    private function isForeignKeyViolation(QueryException $exception): bool
    {
        $message = mb_strtolower($exception->getMessage());

        return (string) $exception->getCode() === '23000' && (str_contains($message, 'foreign key') || str_contains($message, 'expense_category_id'));
    }
}
