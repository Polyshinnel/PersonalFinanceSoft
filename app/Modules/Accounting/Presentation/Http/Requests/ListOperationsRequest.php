<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Presentation\Http\Requests;

use App\Modules\Accounting\Domain\Enums\OperationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListOperationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
            'categoryId' => ['nullable', 'integer', 'min:1'],
            'categoryIds' => ['nullable', 'array', 'min:1'],
            'categoryIds.*' => ['integer', 'min:1', 'distinct'],
            'type' => ['nullable', Rule::enum(OperationType::class)],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'between:1,100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('categoryIds'))) {
            $this->merge(['categoryIds' => array_filter(explode(',', $this->input('categoryIds')))]);
        }
    }
}
