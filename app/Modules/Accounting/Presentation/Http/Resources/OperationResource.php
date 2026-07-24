<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OperationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'operationDate' => $this->resource->operationDate,
            'type' => $this->resource->type,
            'amount' => $this->resource->amount,
            'description' => $this->resource->description,
            'category' => $this->resource->categoryId === null ? null : [
                'id' => $this->resource->categoryId,
                'name' => $this->resource->categoryName,
            ],
            'note' => $this->resource->note,
        ];
    }
}
