<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use App\Support\LocalTime;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getSubheading(): ?string
    {
        /** @var Order $o */
        $o = $this->record;

        return (Order::STATUSES[$o->status] ?? $o->status).' · '.LocalTime::format($o->created_at);
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::labelsAction(),
            OrderResource::shippingSheetAction(),
            OrderResource::whatsappSummaryAction(),
            OrderResource::whatsappAction(),
            OrderResource::statusAction(),
            OrderResource::cancelAction(),
        ];
    }
}
