<?php

namespace App\Filament\Resources\ComplaintResource\Pages;

use App\Filament\Resources\ComplaintResource;
use App\Models\Complaint;
use Filament\Resources\Pages\ViewRecord;

class ViewComplaint extends ViewRecord
{
    protected static string $resource = ComplaintResource::class;

    public function getSubheading(): ?string
    {
        /** @var Complaint $c */
        $c = $this->record;

        return (Complaint::STATUSES[$c->status] ?? $c->status).' · '.ComplaintResource::deadlineLabel($c);
    }

    protected function getHeaderActions(): array
    {
        return [
            ComplaintResource::respondAction(),
            ComplaintResource::inProcessAction(),
            ComplaintResource::whatsappAction(),
        ];
    }
}
