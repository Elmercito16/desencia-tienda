<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pregunta frecuente de /preguntas-frecuentes (se administra en /admin → Sitio web → Preguntas frecuentes).
 * En la respuesta se pueden usar {envio}, {envio_gratis} y {whatsapp}: se reemplazan por los datos actuales de la tienda.
 */
class Faq extends Model
{
    /** Grupos en el orden en que se muestran en la página */
    public const GROUPS = [
        'decants' => 'Decants',
        'originalidad' => 'Originalidad',
        'envios' => 'Envíos por Shalom',
        'pagos' => 'Pagos y pedidos',
    ];

    protected $fillable = ['group', 'question', 'answer', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Respuesta con los datos de la tienda ya puestos (costo de envío, envío gratis y WhatsApp) */
    public function answerText(): string
    {
        $t = config('tienda');
        $costo = collect($t['envio']['zonas'])->first()['costo'] ?? 0;
        $wa = preg_replace('/^51(\d{3})(\d{3})(\d{3})$/', '$1 $2 $3', $t['whatsapp']);

        return strtr($this->answer, [
            '{envio}' => 'S/ '.rtrim(rtrim(number_format($costo, 2, '.', ''), '0'), '.'),
            '{envio_gratis}' => 'S/ '.rtrim(rtrim(number_format($t['envio']['gratis_desde'], 2, '.', ''), '0'), '.'),
            '{whatsapp}' => $wa,
        ]);
    }

    /** Preguntas con las que empieza la página (se cargan al crear la tabla; luego se editan en el panel) */
    public static function defaults(): array
    {
        return [
            ['decants', '¿Qué es un decant?',
                "Es una porción de un perfume original que pasamos de su frasco a un atomizador de vidrio más pequeño, de 3, 5 o 10 ml.\n\n"
                .'Sirve para probar una fragancia varios días en tu piel antes de comprar el frasco completo, o para tener varias fragancias sin gastar de más.'],
            ['decants', '¿Cómo preparan los decants?',
                "Extraemos la fragancia del frasco original con una jeringa estéril y la pasamos a un atomizador de vidrio nuevo.\n\n"
                .'Cada decant lleva su etiqueta con el nombre del perfume, la casa y los mililitros, y va sellado.'],
            ['decants', '¿Cuánto me dura un decant?',
                "Depende de cuánto uses. Como referencia, con 3 o 4 atomizaciones al día:\n"
                ."• 3 ml: alrededor de una semana.\n• 5 ml: unas dos semanas.\n• 10 ml: cerca de un mes.\n\n"
                .'El de 3 ml es ideal para probar; el de 10 ml, para llevar en la mochila o de viaje.'],
            ['decants', '¿Puedo armar mi propio combo de decants?',
                'Sí. En "Arma tu combo" puedes elegir uno de nuestros combos de precio fijo o crear tu combo libre: mezclas decants árabes y de diseñador, de 3, 5 o 10 ml, y mientras más lleves, mayor es el descuento.'],
            ['originalidad', '¿Los perfumes son originales?',
                "Sí. Trabajamos solo con perfumes originales, comprados a distribuidores autorizados. Los frascos se venden sellados.\n\n"
                .'Los decants salen de esos mismos frascos originales: no vendemos réplicas ni imitaciones.'],
            ['originalidad', '¿Qué diferencia hay entre perfumes árabes y de diseñador?',
                "Los de diseñador son de casas de moda internacionales. Los árabes son de casas de Medio Oriente como Lattafa, Armaf, Afnan o Rasasi.\n\n"
                .'Los árabes suelen ser intensos, dulces y de larga duración, a un precio más accesible.'],
            ['envios', '¿Cómo funciona el envío por Shalom?',
                "Enviamos todos los pedidos por agencia Shalom a todo el Perú.\n\n"
                ."1. Al hacer tu pedido indicas tu departamento, ciudad y distrito.\n"
                ."2. Cuando confirmamos tu pago, lo empacamos y lo dejamos en Shalom.\n"
                ."3. Te enviamos por WhatsApp los datos del envío para que lo recojas.\n"
                .'4. Lo recoges en la agencia Shalom de tu ciudad presentando tu DNI.'],
            ['envios', '¿Cuánto cuesta el envío?',
                'El envío por Shalom cuesta {envio} a cualquier parte del Perú, y es gratis en compras desde {envio_gratis}.'],
            ['envios', '¿Cuánto demora en llegar mi pedido?',
                'Despachamos tu pedido cuando confirmamos el pago. El tiempo de llegada depende de Shalom y de tu ciudad; normalmente demora entre 1 y 3 días hábiles.'],
            ['envios', '¿Mi pedido llega bien protegido?',
                'Sí. Embalamos cada pedido con protección para que los frascos y decants lleguen intactos a cualquier parte del Perú.'],
            ['pagos', '¿Cómo puedo pagar?',
                "Aceptamos Yape y transferencia a nuestra cuenta BCP.\n\n"
                .'Al terminar tu pedido verás los datos de pago. Después de pagar, envíanos la constancia con el botón de WhatsApp de esa misma página y confirmamos tu pedido.'],
            ['pagos', '¿Tienen alguna otra duda?',
                'Escríbenos por WhatsApp al {whatsapp} y te ayudamos a elegir tu perfume o a resolver cualquier consulta sobre tu pedido.'],
        ];
    }
}
