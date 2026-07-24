<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Application\Commands\DeleteOperation;

final readonly class DeleteOperationCommand
{
    public function __construct(public int $id) {}
}
