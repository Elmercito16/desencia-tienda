@extends('print.layout')

@section('title', 'Etiquetas · Pedido '.$order->code)

@php
    // Celdas de las hojas: primero las vacías (si se empieza en otra etiqueta) y luego las etiquetas
    $cells = array_merge(array_fill(0, $start - 1, null), $labels);
    $pages = array_chunk($cells, $perSheet);
    $big = $size === 'grande';
    $border = request()->boolean('borde');
@endphp

@push('styles')
<style>
    .sheet { width: 210mm; height: 297mm; margin: 1.2rem auto; background: #fff; box-shadow: 0 10px 30px -12px rgba(0, 0, 0, .35); position: relative; overflow: hidden;
        padding: {{ $sheet['top'] }}mm 0 0 {{ $sheet['left'] }}mm; display: grid; align-content: start;
        grid-template-columns: repeat({{ $sheet['cols'] }}, {{ $sheet['w'] }}mm); grid-auto-rows: {{ $sheet['h'] }}mm; column-gap: {{ $sheet['gap'] }}mm; }
    .label { height: {{ $sheet['h'] }}mm; padding: {{ $big ? '3.2mm 4mm' : '1.4mm 2mm' }}; display: flex; flex-direction: column; justify-content: center; overflow: hidden; text-align: center; }
    .label--empty { opacity: 0; }
    /* En pantalla se ve el contorno de cada etiqueta (no se imprime, salvo que elijas "borde de corte") */
    @media screen { .label { outline: 1px dashed #d8cfc2; outline-offset: -1px; } }
    .label.has-border { border: .2mm solid #b9ad9c; border-radius: 1.5mm; }
    .label__brand { font-size: {{ $big ? '7.5pt' : '5pt' }}; letter-spacing: .14em; text-transform: uppercase; color: var(--gold); font-weight: 600; line-height: 1.1; }
    .label__name { font-family: 'Cormorant Garamond', Georgia, serif; font-weight: 700; font-size: {{ $big ? '13.5pt' : '8.6pt' }}; line-height: 1.02; margin: {{ $big ? '1.2mm 0' : '.4mm 0' }};
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .label__ml { font-weight: 600; font-size: {{ $big ? '9pt' : '6.2pt' }}; letter-spacing: .02em; }
    .label__foot { margin-top: {{ $big ? '1.6mm' : '.5mm' }}; display: flex; justify-content: center; gap: {{ $big ? '2.5mm' : '1.2mm' }}; font-size: {{ $big ? '6.5pt' : '4.4pt' }}; color: var(--muted); letter-spacing: .03em; }
    .label__foot b { font-family: 'Cormorant Garamond', Georgia, serif; font-size: {{ $big ? '8.5pt' : '5.6pt' }}; color: var(--ink); letter-spacing: 0; }
    .label__line { width: {{ $big ? '10mm' : '6mm' }}; height: .25mm; background: var(--gold); margin: {{ $big ? '1.2mm' : '.5mm' }} auto 0; }
    .empty-state { max-width: 560px; margin: 3rem auto; background: #fff; border-radius: 14px; padding: 2rem; text-align: center; }
    @media print {
        .sheet { margin: 0; box-shadow: none; page-break-after: always; break-after: page; }
        .sheet:last-child { page-break-after: auto; break-after: auto; }
    }
</style>
@endpush

@section('content')
    <div class="toolbar">
        <a href="/admin/pedidos/{{ $order->id }}">← Volver al pedido</a>
        <strong>Etiquetas · Pedido {{ $order->code }}</strong>
        <span>{{ count($labels) }} {{ count($labels) === 1 ? 'decant' : 'decants' }} · {{ count($pages) }} {{ count($pages) === 1 ? 'hoja' : 'hojas' }}</span>
        <span class="spacer"></span>
        <form method="get">
            <label>Tamaño
                <select name="tamano" onchange="this.form.submit()">
                    @foreach ($sheets as $key => $s)
                        <option value="{{ $key }}" @selected($key === $size)>{{ $s['nombre'] }}</option>
                    @endforeach
                </select>
            </label>
            <label title="Para aprovechar una hoja que ya usaste en parte">Empezar en la etiqueta
                <input type="number" name="desde" min="1" max="{{ $perSheet }}" value="{{ $start }}" onchange="this.form.submit()">
            </label>
            <label><input type="checkbox" name="borde" value="1" @checked($border) onchange="this.form.submit()"> Borde de corte (papel normal)</label>
        </form>
        <button class="btn" onclick="window.print()">Imprimir</button>
        <p class="tip">Imprime al <strong>100 %</strong> (sin "Ajustar a la página") y sin márgenes. Con hojas de etiquetas adhesivas A4 cada una cae en su lugar; con papel normal activa "Borde de corte" y recórtalas.</p>
    </div>

    @if (empty($labels))
        <div class="empty-state">
            <h2 class="serif">Este pedido no tiene decants</h2>
            <p>Los frascos completos ya vienen con su etiqueta original. Para el envío usa la <a href="{{ route('orders.shipping', $order) }}">hoja de envío</a>.</p>
        </div>
    @else
        @foreach ($pages as $page)
            <section class="sheet">
                @foreach ($page as $l)
                    @if ($l === null)
                        <div class="label label--empty"></div>
                    @else
                        <div class="label {{ $border ? 'has-border' : '' }}">
                            <div class="label__brand">{{ $l['brand'] }}</div>
                            <div class="label__name">{{ $l['name'] }}</div>
                            <div class="label__ml">Decant · {{ $l['ml'] }} ml</div>
                            <div class="label__line"></div>
                            <div class="label__foot"><b>D'esencia</b><span>{{ $date }}</span></div>
                        </div>
                    @endif
                @endforeach
            </section>
        @endforeach
    @endif
@endsection
