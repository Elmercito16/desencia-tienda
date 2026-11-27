import { useEffect, useRef } from 'react'
import { Head, Link } from '@inertiajs/react'
import GoldDust from '../components/fx/GoldDust'
import Magnet from '../components/fx/Magnet'
import { celebrate } from '../lib/spritz'
import CopyButton from '../components/CopyButton'
import { WhatsIcon } from '../components/Icons'
import { money } from '../lib/utils'

/** Una fila del recuadro de pago: dato + botón Copiar */
function PayRow({ label, value, copy, big = false }) {
  return (
    <div className={`pay-row ${big ? 'pay-row--big' : ''}`}>
      <div>
        <span className="pay-row__label">{label}</span>
        <strong className="pay-row__value">{value}</strong>
      </div>
      {copy && <CopyButton value={copy} />}
    </div>
  )
}

/**
 * Cómo pagar: QR y número de Yape, o cuenta y CCI. Los datos se editan en /admin → Ventas → Datos de pago.
 */
function PaymentDetails({ p }) {
  if (!p) return null
  if (p.type === 'yape') {
    return (
      <div className={`pay ${p.qr ? 'pay--qr' : ''}`}>
        {p.qr && (
          <figure className="pay-qr">
            <img src={p.qr} alt={`Código QR de Yape de ${p.titular}`} />
            <figcaption>Escanéalo desde tu app Yape</figcaption>
          </figure>
        )}
        <div className="pay-rows">
          <PayRow label="Número de Yape" value={p.numero} copy={p.numero_copia} big />
          <PayRow label="A nombre de" value={p.titular} />
        </div>
      </div>
    )
  }
  return (
    <div className="pay-rows">
      <PayRow label={`Cuenta ${p.banco}`} value={p.cuenta} copy={p.cuenta_copia} big />
      <PayRow label="CCI (desde otros bancos)" value={p.cci} copy={p.cci_copia} />
      <PayRow label="A nombre de" value={p.titular} />
    </div>
  )
}

export default function Order({ order: o }) {
  // Al llegar a la página del pedido: lluvia de gotitas doradas desde el monto (solo la primera vez)
  const amount = useRef(null)
  useEffect(() => {
    const key = `desencia_celebrado_${o.code}`
    try {
      if (sessionStorage.getItem(key)) return
      sessionStorage.setItem(key, '1')
    } catch { /* sin almacenamiento: se celebra igual */ }
    celebrate(amount.current)
  }, [o.code])

  return (
    <div className="wrap page success">
      <Head title={`Pedido ${o.code}`} />
      <p className="kicker">Pedido recibido</p>
      <h1>¡Gracias, {o.customer_name.split(' ')[0]}!</h1>
      <p className="page__lead">Tu pedido <strong>{o.code}</strong> quedó registrado. Para confirmarlo, realiza el pago y envíanos tu pedido con la constancia por WhatsApp.</p>

      <div className="success__grid">
        <div>
          <div className="success__pay">
            <GoldDust density={0.35} />
            <h3>Cómo pagar · {o.payment_label}</h3>
            <div className="pay-amount">
              <div>
                <span className="pay-row__label">Monto a pagar</span>
                <p className="success__amount" ref={amount}>{money(o.total)}</p>
              </div>
              <CopyButton value={Number(o.total).toFixed(2)} label="Copiar monto" />
            </div>
            <PaymentDetails p={o.payment} />
            <ol className="pay-steps">
              <li>Paga <strong>{money(o.total)}</strong> {o.payment_method === 'yape' ? 'por Yape' : 'por transferencia'} y toma una captura.</li>
              <li>Envíanos tu pedido por WhatsApp con la captura.</li>
            </ol>
            <Magnet><a className="btn btn--wa" href={o.whatsapp_url} target="_blank" rel="noreferrer"><WhatsIcon /> Enviar mi pedido por WhatsApp</a></Magnet>
            <p className="success__hint">Se abrirá WhatsApp con el resumen de tu pedido y tus datos de entrega. Revísalo, envíalo y adjunta la captura de tu pago. Así también te queda guardado en tu chat.</p>
          </div>

          {o.delivery && (
            <div className="summary success__delivery">
              <h3>Datos de entrega</h3>
              <p className="muted">Revisa que estén correctos. Si algo está mal, avísanos en el mismo mensaje de WhatsApp.</p>
              <dl>
                <div><dt>Nombre</dt><dd>{o.delivery.name}{o.delivery.document && ` · DNI/CE ${o.delivery.document}`}</dd></div>
                <div><dt>Celular</dt><dd>{o.delivery.phone}</dd></div>
                {o.delivery.place && <div><dt>Destino</dt><dd>{o.delivery.place}</dd></div>}
                {o.delivery.address && <div><dt>Agencia Shalom / dirección</dt><dd>{o.delivery.address}</dd></div>}
                {o.delivery.reference && <div><dt>Referencia</dt><dd>{o.delivery.reference}</dd></div>}
              </dl>
            </div>
          )}
        </div>
        <div className="summary">
          <h3>Detalle</h3>
          <ul className="summary__lines">
            {o.items.map((l, i) => <li key={i}><span><strong>{l.quantity} × {l.name}</strong><small>{l.detail}</small></span><span>{money(l.total)}</span></li>)}
          </ul>
          <dl className="summary__totals">
            <div><dt>Subtotal</dt><dd>{money(o.subtotal)}</dd></div>
            {o.discount > 0 && <div><dt>Descuento</dt><dd>− {money(o.discount)}</dd></div>}
            <div><dt>Envío</dt><dd>{o.shipping ? money(o.shipping) : 'Gratis'}</dd></div>
            <div className="summary__grand"><dt>Total</dt><dd>{money(o.total)}</dd></div>
          </dl>
        </div>
      </div>
      <Link href="/catalogo" className="link-arrow">Seguir comprando</Link>
    </div>
  )
}
