@extends('print.layout')

@section('title', 'Hoja de envío · Pedido '.$order->code)

@php
    $o = $order;
    // Distrito · ciudad · departamento, sin repetir (aunque el cliente escriba "casma" y "Casma")
    $place = collect([$o->district, $o->city, $o->department])->map(fn ($x) => trim((string) $x))->filter()
        ->unique(fn ($x) => mb_strtolower($x))->map(fn ($x) => mb_convert_case($x, MB_CASE_TITLE))->implode(' · ');
    $wa = config('tienda.whatsapp');
    $phone = strlen($wa) === 11 && str_starts_with($wa, '51') ? implode(' ', str_split(substr($wa, 2), 3)) : $wa;
    $status = \App\Models\Order::STATUSES[$o->status] ?? $o->status;
    $paid = in_array($o->status, \App\Services\SalesReport::PAID, true);
@endphp

@push('styles')
<style>
    .page { width: 210mm; min-height: 297mm; margin: 1.2rem auto; background: #fff; box-shadow: 0 10px 30px -12px rgba(0, 0, 0, .35); padding: 12mm 14mm; }
    .h { font-size: 8pt; letter-spacing: .16em; text-transform: uppercase; color: var(--muted); font-weight: 600; margin: 0 0 2mm; }
    /* Rótulo para pegar en la caja */
    .rotulo { border: .6mm solid var(--ink); border-radius: 3mm; overflow: hidden; }
    .rotulo__top { display: flex; justify-content: space-between; align-items: center; padding: 3mm 5mm; background: var(--ink); color: #fff; }
    .rotulo__top .serif { font-size: 17pt; color: #e6c98f; }
    .rotulo__top span { font-size: 9pt; letter-spacing: .08em; }
    .rotulo__body { display: grid; grid-template-columns: 1fr; }
    .box { padding: 4mm 5mm; border-top: .3mm solid var(--line); }
    .box:first-child { border-top: 0; }
    .dest-name { font-size: 22pt; font-weight: 600; line-height: 1.1; margin: 0; }
    .big { font-size: 15pt; font-weight: 600; margin: 1mm 0 0; line-height: 1.2; }
    .row { display: grid; grid-template-columns: repeat(2, 1fr); gap: 3mm 6mm; margin-top: 2mm; font-size: 12pt; }
    .row b { display: block; font-size: 7.5pt; letter-spacing: .12em; text-transform: uppercase; color: var(--muted); font-weight: 600; }
    .remit { font-size: 10pt; display: flex; justify-content: space-between; gap: 4mm; flex-wrap: wrap; }
    .remit b { margin-right: 2mm !important; }
    .fragil { display: flex; justify-content: space-between; align-items: center; padding: 3mm 5mm; background: #f6efe2; border-top: .3mm solid var(--line); font-weight: 600; font-size: 11pt; letter-spacing: .04em; }
    .fragil i { font-style: normal; font-size: 15pt; }
    /* Línea de corte */
    .cut { margin: 7mm 0; border-top: .4mm dashed #9b9086; position: relative; text-align: center; }
    .cut span { position: relative; top: -2.6mm; background: #fff; padding: 0 3mm; font-size: 8pt; color: var(--muted); }
    /* Lista de empaque */
    .pack-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 4mm; flex-wrap: wrap; }
    .pack-head h2 { margin: 0; font-size: 18pt; }
    .tag { display: inline-block; padding: .6mm 2.4mm; border-radius: 99px; font-size: 8.5pt; font-weight: 600; border: .3mm solid var(--line); }
    .tag--ok { background: #e7f3ea; border-color: #9cc8a8; color: #24563a; }
    .tag--warn { background: #fdf1e2; border-color: #e7c28d; color: #8a5a17; }
    .items { list-style: none; margin: 4mm 0 0; padding: 0; }
    .items > li { display: grid; grid-template-columns: 6mm 1fr auto; gap: 3mm; align-items: start; padding: 2.4mm 0; border-bottom: .25mm solid var(--line); font-size: 11pt; }
    .check { width: 4.6mm; height: 4.6mm; border: .35mm solid var(--ink); border-radius: .8mm; margin-top: .6mm; }
    .items small { color: var(--muted); font-size: 9pt; }
    .contents { list-style: none; margin: 1.5mm 0 0; padding: 0; display: grid; gap: 1.2mm; }
    .contents li { display: grid; grid-template-columns: 5mm 1fr; gap: 2mm; font-size: 10pt; }
    .contents .check { width: 3.6mm; height: 3.6mm; }
    .totals { display: flex; justify-content: space-between; gap: 4mm; margin-top: 4mm; font-size: 10.5pt; flex-wrap: wrap; }
    .notes { margin-top: 3mm; padding: 2.5mm 3.5mm; background: #faf6ef; border-radius: 2mm; font-size: 10pt; }
    .sign { margin-top: 8mm; display: grid; grid-template-columns: 1fr 1fr; gap: 10mm; font-size: 9pt; color: var(--muted); }
    .sign div { border-top: .3mm solid var(--ink); padding-top: 1.5mm; }
    @media print { .page { margin: 0; box-shadow: none; } }
</style>
@endpush

@section('content')
    <div class="toolbar">
        <a href="/admin/pedidos/{{ $o->id }}">← Volver al pedido</a>
        <strong>Hoja de envío · Pedido {{ $o->code }}</strong>
        <span class="spacer"></span>
        <a href="{{ route('orders.labels', $o) }}">Etiquetas de los decants</a>
        <button class="btn" onclick="window.print()">Imprimir</button>
        <p class="tip">Arriba va el <strong>rótulo para pegar en la caja</strong>; abajo, la <strong>lista de empaque</strong> para revisar que no falte nada. Corta por la línea punteada.</p>
    </div>

    <div class="page">
        {{-- 1. Rótulo para la caja --}}
        <p class="h">Rótulo para pegar en la caja</p>
        <div class="rotulo">
            <div class="rotulo__top">
                <span class="serif">D'esencia</span>
                <span>ENVÍO POR SHALOM · PEDIDO {{ $o->code }}</span>
            </div>
            <div class="rotulo__body">
                <div class="box">
                    <b class="h">Destinatario</b>
                    <p class="dest-name">{{ $o->customer_name }}</p>
                    <div class="row">
                        <div><b>DNI / CE</b>{{ $o->document ?: '—' }}</div>
                        <div><b>Celular</b>{{ $o->phone }}</div>
                    </div>
                </div>
                <div class="box">
                    <b class="h">Destino</b>
                    <p class="big">{{ $o->address }}</p>
                    @if ($place)<p style="margin:1mm 0 0;font-size:12.5pt">{{ $place }}</p>@endif
                    @if ($o->reference)<p style="margin:1.5mm 0 0;font-size:10.5pt"><b style="font-size:7.5pt;letter-spacing:.12em;color:var(--muted)">REFERENCIA</b> {{ $o->reference }}</p>@endif
                </div>
                <div class="box remit">
                    <div><b class="h" style="margin:0">Remitente</b>{{ $negocio['razon_social'] ?? config('tienda.nombre') }}@if (! empty($negocio['ruc'])) · RUC {{ $negocio['ruc'] }}@endif</div>
                    <div><b class="h" style="margin:0">Celular</b>{{ $phone }}</div>
                </div>
                <div class="fragil"><span><i>⚠</i> FRÁGIL · CONTIENE VIDRIO</span><span><i>↑</i> ESTE LADO ARRIBA</span></div>
            </div>
        </div>

        <div class="cut"><span>✂ Corta aquí</span></div>

        {{-- 2. Lista de empaque --}}
        <div class="pack-head">
            <div>
                <p class="h">Lista de empaque (para ti)</p>
                <h2 class="serif">Pedido {{ $o->code }}</h2>
            </div>
            <div style="text-align:right;font-size:10pt">
                {{ \Carbon\CarbonImmutable::parse($o->created_at)->setTimezone(\App\Services\SalesReport::TZ)->format('d/m/Y H:i') }}<br>
                <span class="tag {{ $paid ? 'tag--ok' : 'tag--warn' }}">{{ $status }}</span>
            </div>
        </div>

        <ul class="items">
            @foreach ($packing as $p)
                <li>
                    <span class="check"></span>
                    <div>
                        <strong>{{ $p['qty'] }} × {{ $p['name'] }}</strong>
                        @if ($p['detail'])<br><small>{{ $p['detail'] }}</small>@endif
                        @if ($p['contents'])
                            <ul class="contents">
                                @foreach ($p['contents'] as $c)
                                    <li><span class="check"></span><span>{{ $c }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <span></span>
                </li>
            @endforeach
        </ul>

        <div class="totals">
            <span>Pago: <strong>{{ config("tienda.metodos_pago.{$o->payment_method}", $o->payment_method) }}</strong></span>
            <span>Envío: <strong>{{ $o->shipping > 0 ? 'S/ '.number_format($o->shipping, 2) : 'Gratis' }}</strong></span>
            <span>Total: <strong>S/ {{ number_format($o->total, 2) }}</strong></span>
        </div>
        @if ($o->notes)
            <div class="notes"><strong>Notas del cliente:</strong> {{ $o->notes }}</div>
        @endif
        <div class="sign">
            <div>Empacado por</div>
            <div>N.º de orden Shalom</div>
        </div>
    </div>
@endsection
