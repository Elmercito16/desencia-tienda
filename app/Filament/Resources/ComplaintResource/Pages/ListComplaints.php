<?php

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Filament\Resources\ComplaintResource;
use App\Services\Negocio;
use Filament\Resources\Pages\ListRecords;

class ListComplaints extends ListRecords
{
    protected static string $resource = ComplaintResource::class;

    public function getSubheading(): ?string
    {
        $faltan = Negocio::faltantes();

        return $faltan
            ? 'Falta completar en Sitio web → Datos legales: '.implode(', ', $faltan).'. La hoja de reclamación debe identificar al proveedor.'
            : 'Plazo legal de respuesta: 15 días hábiles improrrogables, para reclamos y quejas.';
    }
}
