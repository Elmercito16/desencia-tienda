<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'size_ml' => $this->size_ml,
            'price' => $this->price,
            'sale_price' => $this->sale_price,
            'final_price' => $this->finalPrice(),
            'in_stock' => $this->stock > 0,
            'stock' => $this->stock,
        ];
    }
}
