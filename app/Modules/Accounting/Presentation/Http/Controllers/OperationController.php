<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Presentation\Http\Controllers;

use App\Modules\Accounting\Application\Commands\CreateOperation\CreateOperationCommand;
use App\Modules\Accounting\Application\Commands\CreateOperation\CreateOperationHandler;
use App\Modules\Accounting\Application\Commands\DeleteOperation\DeleteOperationCommand;
use App\Modules\Accounting\Application\Commands\DeleteOperation\DeleteOperationHandler;
use App\Modules\Accounting\Application\Commands\UpdateOperation\UpdateOperationCommand;
use App\Modules\Accounting\Application\Commands\UpdateOperation\UpdateOperationHandler;
use App\Modules\Accounting\Application\DTO\OperationFilter;
use App\Modules\Accounting\Application\Queries\GetOperation\GetOperationHandler;
use App\Modules\Accounting\Application\Queries\GetOperation\GetOperationQuery;
use App\Modules\Accounting\Application\Queries\ListOperations\ListOperationsHandler;
use App\Modules\Accounting\Application\Queries\ListOperations\ListOperationsQuery;
use App\Modules\Accounting\Domain\Enums\OperationType;
use App\Modules\Accounting\Domain\ValueObjects\OperationDate;
use App\Modules\Accounting\Presentation\Http\Requests\ListOperationsRequest;
use App\Modules\Accounting\Presentation\Http\Requests\StoreOperationRequest;
use App\Modules\Accounting\Presentation\Http\Requests\UpdateOperationRequest;
use App\Modules\Accounting\Presentation\Http\Resources\OperationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final readonly class OperationController
{
    public function __construct(
        private ListOperationsHandler $list,
        private GetOperationHandler $get,
        private CreateOperationHandler $create,
        private UpdateOperationHandler $update,
        private DeleteOperationHandler $delete,
    ) {}

    public function index(ListOperationsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $page = $this->list->handle(new ListOperationsQuery(new OperationFilter(
            isset($data['dateFrom']) ? new OperationDate($data['dateFrom']) : null,
            isset($data['dateTo']) ? new OperationDate($data['dateTo']) : null,
            isset($data['categoryId']) ? (int) $data['categoryId'] : null,
            array_map(static fn (mixed $id): int => (int) $id, $data['categoryIds'] ?? []),
            isset($data['type']) ? OperationType::from($data['type']) : null,
            isset($data['page']) ? (int) $data['page'] : 1,
            isset($data['perPage']) ? (int) $data['perPage'] : 30,
        )));

        return response()->json([
            'data' => OperationResource::collection($page->items)->resolve(),
            'meta' => ['currentPage' => $page->page, 'perPage' => $page->perPage, 'lastPage' => $page->lastPage(), 'total' => $page->total],
        ]);
    }

    public function store(StoreOperationRequest $request): JsonResponse
    {
        $operation = $this->create->handle($this->createCommand($request->validated()));

        return (new OperationResource($this->get->handle(new GetOperationQuery($operation->id))))->response()->setStatusCode(201);
    }

    public function show(int $id): JsonResponse
    {
        return (new OperationResource($this->get->handle(new GetOperationQuery($id))))->response();
    }

    public function update(UpdateOperationRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();
        $operation = $this->update->handle(new UpdateOperationCommand($id, $data['operationDate'], $data['type'], $data['amount'], $data['description'], $data['categoryId'] ?? null, $data['note'] ?? null));

        return (new OperationResource($this->get->handle(new GetOperationQuery($operation->id))))->response();
    }

    public function destroy(int $id): Response
    {
        $this->delete->handle(new DeleteOperationCommand($id));

        return response()->noContent();
    }

    private function createCommand(array $data): CreateOperationCommand
    {
        return new CreateOperationCommand($data['operationDate'], $data['type'], $data['amount'], $data['description'], $data['categoryId'] ?? null, $data['note'] ?? null);
    }
}
