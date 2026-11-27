<?php

namespace App\Http\Resources;

use App\Services\Families;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variants = $this->whenLoaded('variants');
        $loaded = $this->relationLoaded('variants');
        $min = $loaded ? $this->variants->min(fn ($v) => $v->finalPrice()) : null;
        $isOffer = fn ($v) => $v->sale_price !== null && $v->price > 0 && $v->sale_price < $v->price;
        $onSale = $loaded && $this->variants->contains($isOffer);
        $maxOff = $loaded ? (int) $this->variants->max(fn ($v) => $isOffer($v) ? round(100 - $v->sale_price * 100 / $v->price) : 0) : 0;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'brand' => $this->brand,
            'gender' => $this->gender,
            // Texto de la ficha: la descripción escrita ("Ámbar dulce") o, si no hay, los grupos elegidos
            'family' => $this->family ?: collect(Families::labels($this->family_groups))->pluck('label')->implode(' · '),
            'family_groups' => Families::labels($this->family_groups), // [{key: 'dulce', label: 'Dulce'}, …]
            'notes' => $this->notes,
            'color' => $this->color,
            'description' => $this->description,
            'image' => $this->imageUrl(),
            'gallery' => $this->galleryUrls(), // la principal y las demás fotos (ficha del producto)
            'is_best_seller' => $this->is_best_seller,
            'is_featured' => $this->is_featured,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'variants' => VariantResource::collection($variants),
            'price_from' => $min,
            'on_sale' => $onSale,
            'discount_percent' => $maxOff,
        ];
    }
}
