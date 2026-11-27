<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComboResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'decant_count' => $this->decant_count,
            'size_ml' => $this->size_ml,
            'price' => $this->price,
            'badge' => $this->badge,
            'category_slugs' => $this->category_slugs,
        ];
    }
}
