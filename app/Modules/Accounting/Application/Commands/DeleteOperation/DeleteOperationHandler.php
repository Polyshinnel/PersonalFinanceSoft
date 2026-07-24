<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\DeleteOperation;

use App\Modules\Accounting\Domain\Repositories\OperationRepository;

final readonly class DeleteOperationHandler
{
    public function __construct(private OperationRepository $operations) {}

    public function handle(DeleteOperationCommand $command): void
    {
        $this->operations->get($command->id);
        $this->operations->delete($command->id);
    }
}
