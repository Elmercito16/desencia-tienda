<?php

namespace App\Filament\Resources\InventoryResource\Pages;

use App\Filament\Resources\InventoryResource;
use Filament\Resources\Pages\ListRecords;

class ListInventory extends ListRecords
{
    protected static string $resource = InventoryResource::class;

    protected ?string $subheading = 'Cada fila es un tamaño. El stock baja solo con cada venta y vuelve si cancelas el pedido.';
}
