<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Exceptions;

use DomainException;

final class ExpenseCategoryNotFound extends DomainException
{
    public function __construct(int $id)
    {
        parent::__construct("Категория #{$id} не найдена.");
    }
}
