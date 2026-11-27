<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f6f1e8;font-family:Arial,Helvetica,sans-serif;color:#17130f">
<div style="max-width:640px;margin:0 auto;padding:24px 16px">
  <div style="background:#fff;border:1px solid #e4dccf;border-radius:12px;padding:24px">
    <p style="margin:0;color:#a8803f;font-size:12px;letter-spacing:2px;text-transform:uppercase">Libro de Reclamaciones</p>
    <h1 style="margin:6px 0 4px;font-size:22px">Hoja de {{ mb_strtolower($c['type_label']) }} N.º {{ $c['number'] }}</h1>
    <p style="margin:0 0 16px;color:#8a7f73;font-size:14px">Registrada el {{ $c['created_at'] }}</p>

    <p style="font-size:14px;line-height:1.5">Hola {{ $c['name'] }}, registramos tu {{ mb_strtolower($c['type_label']) }}. Esta es tu copia de la hoja. Te responderemos por {{ mb_strtolower($c['response_channel']) }} a más tardar el <strong>{{ $c['due_at'] }}</strong> (15 días hábiles).</p>

    @php($row = 'padding:6px 0;border-bottom:1px solid #f0e9dd;font-size:14px;vertical-align:top')
    <h2 style="font-size:15px;margin:20px 0 6px">Proveedor</h2>
    <table style="width:100%;border-collapse:collapse">
      <tr><td style="{{ $row }};color:#8a7f73;width:38%">Razón social</td><td style="{{ $row }}">{{ $negocio['razon_social'] }}</td></tr>
      <tr><td style="{{ $row }};color:#8a7f73">RUC</td><td style="{{ $row }}">{{ $negocio['ruc'] ?? '—' }}</td></tr>
      @if (filled($negocio['direccion'] ?? null))
      <tr><td style="{{ $row }};color:#8a7f73">Dirección</td><td style="{{ $row }}">{{ $negocio['direccion'] }}</td></tr>
      @endif
    </table>

    <h2 style="font-size:15px;margin:20px 0 6px">1. Consumidor</h2>
    <table style="width:100%;border-collapse:collapse">
      <tr><td style="{{ $row }};color:#8a7f73;width:38%">Nombre</td><td style="{{ $row }}">{{ $c['name'] }}</td></tr>
      <tr><td style="{{ $row }};color:#8a7f73">Documento</td><td style="{{ $row }}">{{ $c['document'] }}</td></tr>
      <tr><td style="{{ $row }};color:#8a7f73">Domicilio</td><td style="{{ $row }}">{{ $c['address'] }}</td></tr>
      <tr><td style="{{ $row }};color:#8a7f73">Teléfono</td><td style="{{ $row }}">{{ $c['phone'] }}</td></tr>
      <tr><td style="{{ $row }};color:#8a7f73">Correo</td><td style="{{ $row }}">{{ $c['email'] }}</td></tr>
      @if($c['is_minor'])
      <tr><td style="{{ $row }};color:#8a7f73">Padre, madre o apoderado</td><td style="{{ $row }}">{{ $c['guardian_name'] }}</td></tr>
      @endif
    </table>

    <h2 style="font-size:15px;margin:20px 0 6px">2. Bien contratado</h2>
    <table style="width:100%;border-collapse:collapse">
      <tr><td style="{{ $row }};color:#8a7f73;width:38%">Tipo</td><td style="{{ $row }}">{{ $c['item_type'] }}</td></tr>
      @if($c['order_code'])<tr><td style="{{ $row }};color:#8a7f73">N.º de pedido</td><td style="{{ $row }}">{{ $c['order_code'] }}</td></tr>@endif
      <tr><td style="{{ $row }};color:#8a7f73">Monto reclamado</td><td style="{{ $row }}">{{ $c['amount'] !== null ? 'S/ '.number_format($c['amount'], 2) : '—' }}</td></tr>
      <tr><td style="{{ $row }};color:#8a7f73">Descripción</td><td style="{{ $row }}">{{ $c['item_description'] }}</td></tr>
    </table>

    <h2 style="font-size:15px;margin:20px 0 6px">3. Detalle de la {{ mb_strtolower($c['type_label']) }}</h2>
    <p style="font-size:14px;line-height:1.5;white-space:pre-line;margin:0 0 10px"><strong>Detalle:</strong> {{ $c['detail'] }}</p>
    <p style="font-size:14px;line-height:1.5;white-space:pre-line;margin:0"><strong>Pedido del consumidor:</strong> {{ $c['request'] }}</p>

    <p style="margin:22px 0 0"><a href="{{ $url }}" style="display:inline-block;background:#17130f;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px">Ver mi hoja de reclamación</a></p>

    <p style="font-size:12px;color:#8a7f73;line-height:1.5;margin:22px 0 0">
      * La formulación del reclamo no impide acudir a otras vías de solución de controversias ni es requisito previo para interponer una denuncia ante el Indecopi.<br>
      * El proveedor deberá dar respuesta al reclamo o queja en un plazo no mayor a quince (15) días hábiles improrrogables.
    </p>
  </div>
</div>
</body>
</html>
