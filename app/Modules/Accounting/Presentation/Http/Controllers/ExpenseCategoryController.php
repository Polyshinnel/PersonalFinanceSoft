<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Presentation\Http\Controllers;

use App\Modules\Accounting\Application\Commands\CreateExpenseCategory\CreateExpenseCategoryCommand;
use App\Modules\Accounting\Application\Commands\CreateExpenseCategory\CreateExpenseCategoryHandler;
use App\Modules\Accounting\Application\Commands\DeleteExpenseCategory\DeleteExpenseCategoryCommand;
use App\Modules\Accounting\Application\Commands\DeleteExpenseCategory\DeleteExpenseCategoryHandler;
use App\Modules\Accounting\Application\Commands\RenameExpenseCategory\RenameExpenseCategoryCommand;
use App\Modules\Accounting\Application\Commands\RenameExpenseCategory\RenameExpenseCategoryHandler;
use App\Modules\Accounting\Application\Queries\ListExpenseCategories\ListExpenseCategoriesHandler;
use App\Modules\Accounting\Application\Queries\ListExpenseCategories\ListExpenseCategoriesQuery;
use App\Modules\Accounting\Presentation\Http\Requests\StoreExpenseCategoryRequest;
use App\Modules\Accounting\Presentation\Http\Requests\UpdateExpenseCategoryRequest;
use App\Modules\Accounting\Presentation\Http\Resources\ExpenseCategoryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final readonly class ExpenseCategoryController
{
    public function __construct(
        private ListExpenseCategoriesHandler $list,
        private CreateExpenseCategoryHandler $create,
        private RenameExpenseCategoryHandler $rename,
        private DeleteExpenseCategoryHandler $delete,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => ExpenseCategoryResource::collection($this->list->handle(new ListExpenseCategoriesQuery))->resolve()]);
    }

    public function store(StoreExpenseCategoryRequest $request): JsonResponse
    {
        return (new ExpenseCategoryResource($this->create->handle(new CreateExpenseCategoryCommand($request->validated('name')))))
            ->response()->setStatusCode(201);
    }

    public function update(UpdateExpenseCategoryRequest $request, int $id): JsonResponse
    {
        return (new ExpenseCategoryResource($this->rename->handle(new RenameExpenseCategoryCommand($id, $request->validated('name')))))->response();
    }

    public function destroy(int $id): Response
    {
        $this->delete->handle(new DeleteExpenseCategoryCommand($id));

        return response()->noContent();
    }
}
