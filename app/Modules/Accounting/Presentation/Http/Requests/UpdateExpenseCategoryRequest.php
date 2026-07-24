<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120']];
    }
}
