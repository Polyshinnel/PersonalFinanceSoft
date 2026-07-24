<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\UpdateOperation;

use App\Modules\Accounting\Application\DTO\OperationData;
use App\Modules\Accounting\Domain\Entities\Operation;
use App\Modules\Accounting\Domain\Enums\OperationType;
use App\Modules\Accounting\Domain\Exceptions\ExpenseCategoryNotFound;
use App\Modules\Accounting\Domain\Repositories\ExpenseCategoryRepository;
use App\Modules\Accounting\Domain\Repositories\OperationRepository;
use App\Modules\Accounting\Domain\ValueObjects\Money;
use App\Modules\Accounting\Domain\ValueObjects\OperationDate;

final readonly class UpdateOperationHandler
{
    public function __construct(private OperationRepository $operations, private ExpenseCategoryRepository $categories) {}

    public function handle(UpdateOperationCommand $command): OperationData
    {
        $this->operations->get($command->id);
        $type = OperationType::from($command->type);
        if ($command->categoryId !== null && ! $this->categories->exists($command->categoryId)) {
            throw new ExpenseCategoryNotFound($command->categoryId);
        }

        return OperationData::fromDomain($this->operations->save(new Operation($command->id, new OperationDate($command->operationDate), $type, new Money($command->amount), $command->description, $command->categoryId, $command->note)));
    }
}
