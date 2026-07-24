<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Exceptions;

use DomainException;
use Throwable;

final class ExpenseCategoryInUse extends DomainException
{
    public function __construct(int $id, ?Throwable $previous = null)
    {
        parent::__construct("Категория #{$id} используется операциями и не может быть удалена.", previous: $previous);
    }
}
