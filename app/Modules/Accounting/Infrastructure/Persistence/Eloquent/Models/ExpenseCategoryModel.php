<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

final class ExpenseCategoryModel extends Model
{
    protected $table = 'expense_categories';

    protected $fillable = ['name', 'normalized_name'];
}
