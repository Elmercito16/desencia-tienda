<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f6f1e8;font-family:Arial,Helvetica,sans-serif;color:#17130f">
<div style="max-width:640px;margin:0 auto;padding:24px 16px">
  <div style="background:#fff;border:1px solid #e4dccf;border-radius:12px;padding:24px">
    <p style="margin:0;color:#a8803f;font-size:12px;letter-spacing:2px;text-transform:uppercase">Libro de Reclamaciones</p>
    <h1 style="margin:6px 0 16px;font-size:22px">Respuesta a tu {{ mb_strtolower($c['type_label']) }} N.º {{ $c['number'] }}</h1>

    <p style="font-size:14px;line-height:1.5">Hola {{ $c['name'] }}:</p>
    <div style="font-size:14px;line-height:1.6;white-space:pre-line;background:#faf6ef;border-left:3px solid #a8803f;padding:12px 14px;border-radius:6px">{{ $c['response'] }}</div>

    <p style="font-size:14px;line-height:1.5;margin:18px 0 0">Fecha de respuesta: {{ $c['responded_at'] }}</p>
    <p style="font-size:14px;line-height:1.5;margin:4px 0 0">{{ $negocio['razon_social'] }}@if($negocio['ruc']) · RUC {{ $negocio['ruc'] }}@endif</p>

    <p style="margin:22px 0 0"><a href="{{ $url }}" style="display:inline-block;background:#17130f;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px">Ver mi hoja de reclamación</a></p>
  </div>
</div>
</body>
</html>
