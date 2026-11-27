<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'type' => $this->type,
            'origin' => $this->origin,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'image' => $this->image ? \Illuminate\Support\Facades\Storage::disk(\App\Models\Product::imageDisk())->url($this->image) : null,
            'products_count' => $this->whenCounted('products'),
        ];
    }
}
