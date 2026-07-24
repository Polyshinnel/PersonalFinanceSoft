<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Domain\Enums;

enum OperationType: string
{
    case Income = 'income';
    case Expense = 'expense';
}
