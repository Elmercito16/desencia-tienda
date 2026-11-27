@php
    $maxDay = max(1, collect($s['daily'])->max('count'));
    $every = count($s['daily']) > 31 ? 10 : (count($s['daily']) > 10 ? 5 : 1); // cada cuántos días se escribe la fecha
@endphp

<x-filament-panels::page>
    @include('filament.partials.report-styles')
    <style>
        .qs-warn { color: #b45309; font-weight: 600; font-size: .78rem; }
        .dark .qs-warn { color: #fbbf24; }
        .qs-ok { color: var(--gray-500); font-size: .78rem; }
        .qs-icons span { display: inline-block; margin-right: .35rem; font-size: .75rem; padding: .05rem .45rem; border-radius: 999px; background: var(--gray-100); color: var(--gray-400); }
        .qs-icons span.is-on { background: #dcfce7; color: #166534; }
        .dark .qs-icons span { background: var(--gray-800); }
        .dark .qs-icons span.is-on { background: #14532d; color: #bbf7d0; }
        .qs-grid4 { display: grid; gap: 1.5rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        @media (max-width: 1100px) { .qs-grid4 { grid-template-columns: minmax(0, 1fr); } }
    </style>

    <div class="sr" wire:loading.class="opacity-60">
        <div class="sr-bar">
            <label for="qs-days">Período</label>
            <div class="sr-select">
                <x-filament::input.wrapper>
                    <x-filament::input.select id="qs-days" wire:model.live="days">
                        @foreach ($periods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <span class="sr-note" wire:loading>Calculando…</span>
        </div>

        @if ($s['total'] === 0)
            <x-filament::section>
                <div class="sr-empty">
                    Aún nadie hizo el test en este período.<br>
                    Compártelo en tus redes o por WhatsApp: <a href="{{ route('quiz') }}" target="_blank" style="color: var(--primary-600); font-weight: 600">{{ route('quiz') }}</a>
                </div>
            </x-filament::section>
        @else
            {{-- Totales --}}
            <div class="sr-kpis">
                <div class="sr-kpi">
                    <p class="sr-kpi__label">Tests completados</p>
                    <p class="sr-kpi__value">{{ $s['total'] }}</p>
                    <p class="sr-kpi__sub">{{ $s['any'] }}% hizo algo con su resultado</p>
                </div>
                <div class="sr-kpi sr-kpi--profit">
                    <p class="sr-kpi__label">Añadieron al carrito</p>
                    <p class="sr-kpi__value">{{ $s['added']['pct'] }}%</p>
                    <p class="sr-kpi__sub">{{ $s['added']['count'] }} {{ $s['added']['count'] === 1 ? 'persona' : 'personas' }}</p>
                </div>
                <div class="sr-kpi">
                    <p class="sr-kpi__label">Fueron a armar el combo</p>
                    <p class="sr-kpi__value">{{ $s['combo']['pct'] }}%</p>
                    <p class="sr-kpi__sub">{{ $s['combo']['count'] }} con sus 3 recomendados</p>
                </div>
                <div class="sr-kpi">
                    <p class="sr-kpi__label">Pidieron consejo por WhatsApp</p>
                    <p class="sr-kpi__value">{{ $s['whatsapp']['pct'] }}%</p>
                    <p class="sr-kpi__sub">{{ $s['whatsapp']['count'] }} {{ $s['whatsapp']['count'] === 1 ? 'mensaje' : 'mensajes' }}</p>
                </div>
            </div>

            <div class="sr-cols">
                {{-- Aromas vs stock --}}
                <x-filament::section heading="Aromas más buscados frente a tu stock"
                    description="Qué familias eligen los clientes y cuántos perfumes con stock tienes de cada una. Si un aroma se pide mucho y tienes pocas opciones, conviene comprar más de esa familia.">
                    <table class="sr-table">
                        <thead><tr><th>Aroma</th><th>Lo buscan</th><th class="num">Perfumes con stock</th></tr></thead>
                        <tbody>
                            @foreach ($s['demand'] as $d)
                                <tr>
                                    <td><strong>{{ $d['label'] }}</strong></td>
                                    <td style="min-width: 9rem">
                                        <div class="sr-share"><div class="sr-share__track"><div class="sr-share__fill" style="width: {{ $d['pct'] }}%"></div></div><span class="sr-muted" style="font-size:.75rem">{{ $d['pct'] }}%</span></div>
                                    </td>
                                    <td class="num">
                                        {{ $d['available'] }}
                                        @if ($d['short'])<br><span class="qs-warn">Te faltan opciones</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-filament::section>

                {{-- Tests por día --}}
                <x-filament::section heading="Tests por día" description="Pasa el mouse por una barra para ver el detalle.">
                    <div class="sr-chart" role="img" aria-label="Tests por día">
                        @foreach ($s['daily'] as $i => $d)
                            <div class="sr-chart__col" title="{{ $d['label'] }}: {{ $d['count'] }} {{ $d['count'] === 1 ? 'test' : 'tests' }}">
                                <div class="sr-chart__bar {{ $d['count'] === 0 ? 'is-zero' : '' }}" style="height: {{ max(1, round($d['count'] * 100 / $maxDay)) }}%"></div>
                                <span class="sr-chart__x">{{ $i % $every === 0 ? $d['label'] : '' }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            </div>

            {{-- Respuestas --}}
            <div class="qs-grid4">
                @foreach (['para', 'momento', 'intensidad', 'formato'] as $key)
                    <x-filament::section :heading="$s['answers'][$key]['title']">
                        <table class="sr-table"><tbody>
                            @foreach ($s['answers'][$key]['options'] as $o)
                                <tr>
                                    <td style="width: 45%">{{ $o['label'] }}</td>
                                    <td>
                                        <div class="sr-share"><div class="sr-share__track"><div class="sr-share__fill" style="width: {{ $o['pct'] }}%"></div></div><span class="sr-muted" style="font-size:.75rem">{{ $o['pct'] }}% · {{ $o['count'] }}</span></div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody></table>
                    </x-filament::section>
                @endforeach
            </div>

            <div class="sr-cols">
                {{-- Más recomendados --}}
                <x-filament::section heading="Perfumes que más se recomiendan" description="Cuántas veces salió en los resultados y cuántas en primer lugar. Asegúrate de tener stock de estos.">
                    @if (empty($s['products']))
                        <p class="sr-muted">Sin datos.</p>
                    @else
                        <table class="sr-table">
                            <thead><tr><th>Perfume</th><th class="num">Veces</th><th class="num">En 1er lugar</th></tr></thead>
                            <tbody>
                                @foreach ($s['products'] as $p)
                                    <tr><td>{{ $p['name'] }} <span class="sr-tag">{{ $p['type'] }}</span></td><td class="num">{{ $p['times'] }}</td><td class="num">{{ $p['first'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </x-filament::section>

                {{-- Últimos tests --}}
                <x-filament::section heading="Últimos tests">
                    <div class="sr-scroll">
                        <table class="sr-table">
                            <thead><tr><th>Fecha</th><th>Respuestas</th><th>Qué hizo</th></tr></thead>
                            <tbody>
                                @foreach ($s['recent'] as $r)
                                    <tr>
                                        <td style="white-space: nowrap">{{ $r['date'] }}</td>
                                        <td>
                                            {{ $r['summary'] }}
                                            @if ($r['first'] && isset($s['names'][$r['first']]))
                                                <br><span class="sr-muted" style="font-size:.78rem">1º: {{ $s['names'][$r['first']] }}</span>
                                            @endif
                                        </td>
                                        <td class="qs-icons" style="white-space: nowrap">
                                            <span class="{{ $r['add'] ? 'is-on' : '' }}" title="Añadió al carrito">Carrito</span>
                                            <span class="{{ $r['combo'] ? 'is-on' : '' }}" title="Fue a armar el combo">Combo</span>
                                            <span class="{{ $r['whatsapp'] ? 'is-on' : '' }}" title="Pidió consejo por WhatsApp">WhatsApp</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
