<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Exceptions;

use DomainException;
use Throwable;

final class ExpenseCategoryAlreadyExists extends DomainException
{
    public function __construct(string $name, ?Throwable $previous = null)
    {
        parent::__construct("Категория «{$name}» уже существует.", previous: $previous);
    }
}
