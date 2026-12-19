<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'title_ar' => $this->title_ar,
            'author' => $this->author,
            'author_ar' => $this->author_ar,
            'category' => $this->category->key,
            'cover' => $this->cover ? asset('storage/'.$this->cover) : null,
            'desc_en' => $this->desc_en,
            'desc_ar' => $this->desc_ar,
            'price' => $this->price,
            'stock' => $this->stock,
            'rating' => (float) $this->rating,
            'pages' => $this->pages,
            'year' => $this->year,
            'publisher_en' => $this->publisher_en,
            'publisher_ar' => $this->publisher_ar,
            'related' => $this->when($this->relationLoaded('related'), fn () => self::collection($this->related)),
        ];
    }
}
