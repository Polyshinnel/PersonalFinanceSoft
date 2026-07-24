<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Presentation\Http\Requests;

use App\Modules\Accounting\Domain\Enums\OperationType;
use Illuminate\Validation\Rule;

trait OperationRequestRules
{
    public function rules(): array
    {
        return [
            'operationDate' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::enum(OperationType::class)],
            'amount' => ['required', 'string', 'regex:/^(?:0|[1-9]\\d{0,12})(?:\\.\\d{1,2})?$/', 'not_in:0,0.0,0.00'],
            'description' => ['required', 'string', 'max:255'],
            'categoryId' => [Rule::requiredIf(fn (): bool => $this->input('type') === 'expense'), 'nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string'],
        ];
    }
}
