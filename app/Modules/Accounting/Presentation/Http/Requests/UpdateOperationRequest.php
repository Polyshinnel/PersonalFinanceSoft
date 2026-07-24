<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateOperationRequest extends FormRequest
{
    use OperationRequestRules;

    public function authorize(): bool
    {
        return true;
    }
}
