<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class OperationModel extends Model
{
    protected $table = 'operations';

    protected $fillable = ['operation_date', 'type', 'amount', 'description', 'expense_category_id', 'note'];

    protected function casts(): array
    {
        return ['operation_date' => 'datetime:Y-m-d', 'amount' => 'decimal:2'];
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategoryModel::class, 'expense_category_id');
    }
}
