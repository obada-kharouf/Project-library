<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrendingBookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'book' => new BookResource($this->resource['book']),
            'count' => $this->resource['count'],
        ];
    }
}
