@php
    $k = $r['kpis'];
    $money = fn ($n) => 'S/ '.number_format((float) $n, 2);
    $maxDay = max(1, collect($r['daily'])->max('sales'));
    $maxMonth = max(1, collect($r['trend'])->max('sales'));
    $change = function ($pct) {
        if ($pct === null) return null;
        $up = $pct >= 0;
        return '<span class="sr-change '.($up ? 'is-up' : 'is-down').'">'.($up ? '▲' : '▼').' '.number_format(abs($pct), 1).'%</span>';
    };
@endphp

<x-filament-panels::page>
    @include('filament.partials.report-styles')

    <div class="sr" wire:loading.class="opacity-60">
        {{-- Mes --}}
        <div class="sr-bar">
            <label for="sr-month">Mes</label>
            <div class="sr-select">
                <x-filament::input.wrapper>
                    <x-filament::input.select id="sr-month" wire:model.live="month">
                        @foreach ($months as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            @if ($r['is_current'])
                <x-filament::badge color="info">Mes en curso: datos hasta hoy</x-filament::badge>
            @endif
            <span class="sr-note" wire:loading>Calculando…</span>
        </div>

        {{-- Aviso de costos --}}
        @if ($k['orders'] > 0 && $k['cost_coverage'] < 100)
            <x-filament::callout color="warning" icon="heroicon-o-exclamation-triangle"
                heading="La ganancia está incompleta: solo el {{ $k['cost_coverage'] }}% de lo vendido tiene costo registrado"
                description="Completa el campo «Tu costo» de cada tamaño en Catálogo → Productos. Los productos sin costo están marcados en la tabla de abajo." />
        @elseif ($withoutCost > 0)
            <x-filament::callout color="gray" icon="heroicon-o-information-circle"
                heading="Tip: registra tus costos para ver la ganancia"
                description="Hay {{ $withoutCost }} tamaños sin «Tu costo» en Catálogo → Productos. Es opcional y el cliente nunca lo ve." />
        @endif

        {{-- Totales --}}
        <div class="sr-kpis">
            <div class="sr-kpi">
                <p class="sr-kpi__label">Ventas</p>
                <p class="sr-kpi__value">{{ $money($k['sales']) }}</p>
                <p class="sr-kpi__sub">{!! $change($k['sales_change']) !!} vs {{ $k['prev_label'] }} ({{ $money($k['prev_sales']) }})</p>
            </div>
            <div class="sr-kpi">
                <p class="sr-kpi__label">Pedidos pagados</p>
                <p class="sr-kpi__value">{{ $k['orders'] }}</p>
                <p class="sr-kpi__sub">{!! $change($k['orders_change']) !!} vs {{ $k['prev_orders'] }} el mes anterior</p>
            </div>
            <div class="sr-kpi">
                <p class="sr-kpi__label">Ticket promedio</p>
                <p class="sr-kpi__value">{{ $money($k['avg_ticket']) }}</p>
                <p class="sr-kpi__sub">Lo que gasta cada cliente por pedido</p>
            </div>
            <div class="sr-kpi">
                <p class="sr-kpi__label">Productos vendidos</p>
                <p class="sr-kpi__value">{{ $k['units'] }}</p>
                <p class="sr-kpi__sub">Unidades (cada decant de un combo cuenta)</p>
            </div>
            <div class="sr-kpi sr-kpi--profit">
                <p class="sr-kpi__label">Ganancia aproximada</p>
                <p class="sr-kpi__value">{{ $k['profit'] !== null ? $money($k['profit']) : '—' }}</p>
                <p class="sr-kpi__sub">
                    @if ($k['margin'] !== null) Margen {{ number_format($k['margin'], 1) }}% @else Registra tus costos para calcularla @endif
                </p>
            </div>
            <div class="sr-kpi">
                <p class="sr-kpi__label">Descuentos con cupón</p>
                <p class="sr-kpi__value">{{ $money($k['discount']) }}</p>
                <p class="sr-kpi__sub">{{ $r['coupons']->sum('uses') }} {{ $r['coupons']->sum('uses') === 1 ? 'uso' : 'usos' }} de cupones</p>
            </div>
        </div>

        @if ($k['orders'] === 0)
            <x-filament::section>
                <div class="sr-empty">
                    No hay pedidos pagados en {{ $r['label'] }}.
                    @if ($r['pending']['count'] > 0)
                        <br>Tienes {{ $r['pending']['count'] }} pendientes de pago por {{ $money($r['pending']['amount']) }}: cuando los marques como pagados aparecerán aquí.
                    @endif
                </div>
            </x-filament::section>
        @endif

        <div class="sr-cols">
            {{-- Ventas por día --}}
            <x-filament::section heading="Ventas por día" description="Pasa el mouse por una barra para ver el detalle.">
                <div class="sr-chart" role="img" aria-label="Ventas por día de {{ $r['label'] }}">
                    @foreach ($r['daily'] as $d)
                        <div class="sr-chart__col" title="Día {{ $d['day'] }}: {{ $money($d['sales']) }} · {{ $d['orders'] }} {{ $d['orders'] === 1 ? 'pedido' : 'pedidos' }}">
                            <div class="sr-chart__bar {{ $d['sales'] <= 0 ? 'is-zero' : '' }}" style="height: {{ max(1, round($d['sales'] * 100 / $maxDay)) }}%"></div>
                            <span class="sr-chart__x">{{ $d['day'] % 5 === 0 || $d['day'] === 1 ? $d['day'] : '' }}</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            {{-- De dónde sale la ganancia --}}
            <x-filament::section heading="Cómo se calcula la ganancia">
                <table class="sr-table">
                    <tbody>
                        <tr><td>Productos (precio de lista)</td><td class="num">{{ $money($k['products_gross']) }}</td></tr>
                        <tr class="is-sub"><td>− Descuentos con cupón</td><td class="num">− {{ $money($k['discount']) }}</td></tr>
                        <tr><td><strong>Productos cobrados</strong></td><td class="num"><strong>{{ $money($k['net_products']) }}</strong></td></tr>
                        <tr class="is-sub"><td>− Costo de los productos</td><td class="num">− {{ $money($k['cost']) }}</td></tr>
                        <tr class="is-sub"><td>− Envíos gratis que asumiste <span class="sr-tag">{{ $k['free_shipping_orders'] }} × {{ $money($r['shipping_cost']) }}</span></td><td class="num">− {{ $money($k['assumed_shipping']) }}</td></tr>
                        <tr class="is-total"><td>Ganancia aproximada</td><td class="num">{{ $k['profit'] !== null ? $money($k['profit']) : '— (faltan costos)' }}</td></tr>
                        <tr class="is-sub"><td colspan="2">Envíos cobrados a clientes: {{ $money($k['shipping_charged']) }} (se pagan a Shalom, no son ganancia).</td></tr>
                    </tbody>
                </table>
            </x-filament::section>
        </div>

        {{-- Últimos 12 meses --}}
        <x-filament::section heading="Últimos 12 meses" description="Ventas de cada mes; el más oscuro es el mes elegido.">
            <div class="sr-chart sr-chart--months" role="img" aria-label="Ventas de los últimos 12 meses">
                @foreach ($r['trend'] as $m)
                    <div class="sr-chart__col {{ $m['month'] === $r['month'] ? 'is-current' : '' }}" title="{{ $m['label'] }}: {{ $money($m['sales']) }} · {{ $m['orders'] }} pedidos · ganancia aprox. {{ $m['profit'] !== null ? $money($m['profit']) : '— (faltan costos)' }}">
                        @if ($m['sales'] > 0)<span class="sr-chart__val" style="bottom: calc({{ round($m['sales'] * 100 / $maxMonth) }}% + 1.4rem); top: auto;">{{ number_format($m['sales'], 0) }}</span>@endif
                        <div class="sr-chart__bar {{ $m['sales'] <= 0 ? 'is-zero' : '' }}" style="height: {{ max(1, round($m['sales'] * 100 / $maxMonth)) }}%"></div>
                        <span class="sr-chart__x">{{ $m['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Productos vendidos --}}
        <x-filament::section heading="Productos vendidos" description="Por tamaño. Los decants de un combo cuentan por separado y el precio del combo se reparte entre ellos. El Excel trae la lista completa.">
            @if ($r['products']->isEmpty())
                <p class="sr-muted">Sin ventas en este mes.</p>
            @else
                <div class="sr-scroll">
                    <table class="sr-table">
                        <thead>
                            <tr>
                                <th>#</th><th>Producto</th><th>Tamaño</th>
                                <th class="num">Unidades</th><th class="num">Ventas</th><th class="num">Costo</th><th class="num">Ganancia aprox.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($r['products']->take(15) as $i => $p)
                                <tr>
                                    <td class="sr-muted">{{ $i + 1 }}</td>
                                    <td>{{ $p['name'] }} <span class="sr-tag">{{ $p['type'] }}</span>
                                        @if ($p['in_combo'] > 0)<span class="sr-tag">{{ $p['in_combo'] }} en combos</span>@endif
                                    </td>
                                    <td>{{ $p['size'] }}</td>
                                    <td class="num">{{ $p['units'] }}</td>
                                    <td class="num">{{ $money($p['sales']) }}</td>
                                    <td class="num">@if ($p['missing_cost'])<span class="sr-tag sr-tag--warn">Falta costo</span>@else{{ $money($p['cost']) }}@endif</td>
                                    <td class="num">{{ $p['profit'] !== null ? $money($p['profit']) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($r['products']->count() > 15)
                    <p class="sr-note" style="margin-top:.6rem">y {{ $r['products']->count() - 15 }} productos más en el Excel.</p>
                @endif
            @endif
        </x-filament::section>

        <div class="sr-cols3">
            <x-filament::section heading="Qué se vende">
                <table class="sr-table"><tbody>
                    @foreach ($r['by_type'] as $t)
                        <tr>
                            <td>{{ $t['label'] }}<br><span class="sr-muted" style="font-size:.75rem">{{ $t['units'] }} {{ $t['units'] === 1 ? 'unidad' : 'unidades' }}</span></td>
                            <td class="num">{{ $money($t['sales']) }}
                                <div class="sr-share"><div class="sr-share__track"><div class="sr-share__fill" style="width: {{ $t['share'] }}%"></div></div><span class="sr-muted" style="font-size:.72rem">{{ $t['share'] }}%</span></div>
                            </td>
                        </tr>
                    @endforeach
                </tbody></table>
            </x-filament::section>

            <x-filament::section heading="Cómo pagan">
                <table class="sr-table"><tbody>
                    @forelse ($r['by_payment'] as $p)
                        <tr>
                            <td>{{ $p['label'] }}<br><span class="sr-muted" style="font-size:.75rem">{{ $p['orders'] }} {{ $p['orders'] === 1 ? 'pedido' : 'pedidos' }}</span></td>
                            <td class="num">{{ $money($p['sales']) }}
                                <div class="sr-share"><div class="sr-share__track"><div class="sr-share__fill" style="width: {{ $p['share'] }}%"></div></div><span class="sr-muted" style="font-size:.72rem">{{ $p['share'] }}%</span></div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="sr-muted">Sin ventas.</td></tr>
                    @endforelse
                </tbody></table>
            </x-filament::section>

            <x-filament::section heading="A dónde envías">
                <table class="sr-table"><tbody>
                    @forelse ($r['by_place'] as $p)
                        <tr>
                            <td>{{ $p['label'] }}<br><span class="sr-muted" style="font-size:.75rem">{{ $p['orders'] }} {{ $p['orders'] === 1 ? 'pedido' : 'pedidos' }}</span></td>
                            <td class="num">{{ $money($p['sales']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="sr-muted">Sin ventas.</td></tr>
                    @endforelse
                </tbody></table>
            </x-filament::section>
        </div>

        <div class="sr-cols">
            <x-filament::section heading="Cupones usados">
                @if ($r['coupons']->isEmpty())
                    <p class="sr-muted">Nadie usó cupones este mes.</p>
                @else
                    <table class="sr-table">
                        <thead><tr><th>Cupón</th><th class="num">Usos</th><th class="num">Descuento dado</th><th class="num">Ventas con el cupón</th></tr></thead>
                        <tbody>
                            @foreach ($r['coupons'] as $c)
                                <tr><td><strong>{{ $c['code'] }}</strong></td><td class="num">{{ $c['uses'] }}</td><td class="num">{{ $money($c['discount']) }}</td><td class="num">{{ $money($c['sales']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-filament::section>

            <x-filament::section heading="No cuentan como venta">
                <table class="sr-table"><tbody>
                    <tr>
                        <td>Pendientes de pago<br><span class="sr-muted" style="font-size:.75rem">Pedidos de este mes que aún no pagan</span></td>
                        <td class="num">{{ $r['pending']['count'] }} · {{ $money($r['pending']['amount']) }}</td>
                    </tr>
                    <tr>
                        <td>Cancelados</td>
                        <td class="num">{{ $r['cancelled']['count'] }} · {{ $money($r['cancelled']['amount']) }}</td>
                    </tr>
                </tbody></table>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
