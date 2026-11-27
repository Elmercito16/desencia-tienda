import { useEffect, useState } from 'react'
import { Head, Link, router } from '@inertiajs/react'
import { api } from '../lib/api'
import { useCart } from '../context/CartContext'
import { money, useTienda } from '../lib/utils'

const ZONE_TEXT = {
  provincia: ['Provincias', 'Envío por agencia Shalom'],
}
const DEPARTMENTS = ['Amazonas', 'Áncash', 'Apurímac', 'Arequipa', 'Ayacucho', 'Cajamarca', 'Callao', 'Cusco', 'Huancavelica', 'Huánuco', 'Ica', 'Junín', 'La Libertad', 'Lambayeque', 'Lima (provincias)', 'Loreto', 'Madre de Dios', 'Moquegua', 'Pasco', 'Piura', 'Puno', 'San Martín', 'Tacna', 'Tumbes', 'Ucayali']

export default function Checkout() {
  const cart = useCart()
  const tienda = useTienda()
  const ZONES = Object.entries(tienda.zonas).map(([k, z]) => [k, ZONE_TEXT[k]?.[0] || z.nombre, `${ZONE_TEXT[k]?.[1] || z.nombre} · ${z.costo > 0 ? money(z.costo) : 'Gratis'}`])
  const PAYMENTS = Object.entries(tienda.metodos_pago)
  const [form, setForm] = useState({
    customer_name: '', email: '', phone: '', document: '', shipping_zone: 'provincia',
    department: '', city: '', district: '', address: '', reference: '', payment_method: 'yape', notes: '',
  })
  const [couponInput, setCouponInput] = useState('')
  const [coupon, setCoupon] = useState('')
  const [quote, setQuote] = useState(null)
  const [errors, setErrors] = useState({})
  const [sending, setSending] = useState(false)
  const [general, setGeneral] = useState('')

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }))
  const payload = cart.toPayload()
  const payloadKey = JSON.stringify(payload)

  useEffect(() => {
    if (!payload.length) return setQuote(null)
    api.quote({ items: payload, coupon: coupon || null, shipping_zone: form.shipping_zone }).then(setQuote).catch(() => setQuote(null))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [payloadKey, coupon, form.shipping_zone])

  if (!cart.items.length) {
    return (
      <div className="wrap page page--center">
        <Head title="Checkout" />
        <h1>Tu carrito está vacío</h1>
        <p className="page__lead">Agrega perfumes o arma un combo para continuar.</p>
        <Link href="/catalogo" className="btn">Ver catálogo</Link>
      </div>
    )
  }

  async function submit(e) {
    e.preventDefault()
    setSending(true); setErrors({}); setGeneral('')
    try {
      const order = await api.createOrder({ ...form, coupon: quote?.coupon?.valid ? coupon : null, items: payload })
      // Vacía el carrito cuando ya se muestra la confirmación (evita ver "carrito vacío" un instante)
      router.visit(`/pedido/${order.code}`, { onSuccess: () => cart.clear() })
    } catch (err) {
      setErrors(err.errors || {})
      setGeneral(err.message || 'No pudimos registrar tu pedido. Inténtalo otra vez.')
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } finally {
      setSending(false)
    }
  }

  const err = (k) => errors[k] && <span className="field__err">{[].concat(errors[k])[0]}</span>
  const itemErrors = Object.entries(errors).filter(([k]) => k.startsWith('items')).map(([, v]) => [].concat(v)[0])
  const quoteErrors = quote ? Object.values(quote.errors || {}) : []
  const z = form.shipping_zone

  return (
    <div className="wrap page">
      <Head title="Finaliza tu compra" />
      <header className="page__head"><p className="kicker">Checkout</p><h1>Finaliza tu compra</h1></header>
      {general && <div className="alert">{general}{itemErrors.map((m, i) => <div key={i}>{m}</div>)}</div>}

      <form className="checkout" onSubmit={submit} noValidate>
        <div className="checkout__form">
          <fieldset>
            <legend>1. Tus datos</legend>
            <div className="fields">
              <label className="field field--full">Nombre y apellidos<input className="input" value={form.customer_name} onChange={set('customer_name')} required />{err('customer_name')}</label>
              <label className="field">Correo<input className="input" type="email" value={form.email} onChange={set('email')} required />{err('email')}</label>
              <label className="field">Celular / WhatsApp<input className="input" inputMode="tel" value={form.phone} onChange={set('phone')} placeholder="987 654 321" required />{err('phone')}</label>
              <label className="field"><span>DNI / CE <small>(opcional)</small></span><input className="input" value={form.document} onChange={set('document')} />{err('document')}</label>
            </div>
          </fieldset>

          <fieldset>
            <legend>2. Entrega</legend>
            <div className={`radios ${ZONES.length === 1 ? 'radios--solo' : ''}`}>
              {ZONES.map(([v, l, d]) => (
                <label key={v} className={`radio ${z === v ? 'is-active' : ''}`}>
                  <input type="radio" name="zone" value={v} checked={z === v} onChange={set('shipping_zone')} />
                  <span><strong>{l}</strong><small>{d}</small></span>
                </label>
              ))}
            </div>
            <p className="checkout__help">
              {/* Se abre en otra pestaña para no perder lo que el cliente ya escribió */}
              <a href="/preguntas-frecuentes#envios" target="_blank" rel="noopener">¿Cómo funciona el envío por Shalom?</a>
            </p>
            <div className="fields">
              <label className="field">Departamento
                <select className="input select" value={form.department} onChange={set('department')}>
                  <option value="">Selecciona…</option>{DEPARTMENTS.map((d) => <option key={d}>{d}</option>)}
                </select>{err('department')}
              </label>
              <label className="field">Provincia / ciudad<input className="input" value={form.city} onChange={set('city')} />{err('city')}</label>
              <label className="field">Distrito<input className="input" value={form.district} onChange={set('district')} />{err('district')}</label>
              <label className="field">Agencia Shalom o dirección<input className="input" value={form.address} onChange={set('address')} />{err('address')}</label>
              <label className="field field--full"><span>Referencia <small>(opcional)</small></span><input className="input" value={form.reference} onChange={set('reference')} /></label>
            </div>
          </fieldset>

          <fieldset>
            <legend>3. Pago</legend>
            <div className="radios radios--pay">
              {PAYMENTS.map(([v, l]) => (
                <label key={v} className={`radio ${form.payment_method === v ? 'is-active' : ''}`}>
                  <input type="radio" name="pay" value={v} checked={form.payment_method === v} onChange={set('payment_method')} />
                  <span><strong>{l}</strong></span>
                </label>
              ))}
            </div>
            {err('payment_method')}
            <p className="muted">Al confirmar te mostraremos los datos para pagar y podrás enviarnos la constancia por WhatsApp.</p>
            <label className="field field--full"><span>Notas del pedido <small>(opcional)</small></span><textarea className="input" rows="2" value={form.notes} onChange={set('notes')} /></label>
            <p className="checkout__help">
              Al confirmar tu pedido aceptas nuestros{' '}
              <a href="/terminos-y-condiciones" target="_blank" rel="noopener">Términos y condiciones</a> y la{' '}
              <a href="/politica-de-privacidad" target="_blank" rel="noopener">Política de privacidad</a>.
            </p>
          </fieldset>
        </div>

        <aside className="summary">
          <h3>Resumen</h3>
          <ul className="summary__lines">
            {(quote?.lines || []).map((l) => (
              <li key={l.index}>
                <span><strong>{l.quantity} × {l.name}</strong><small>{l.detail}</small></span>
                <span>{money(l.total)}</span>
              </li>
            ))}
          </ul>
          {quoteErrors.length > 0 && <div className="alert alert--sm">{quoteErrors.map((m, i) => <div key={i}>{m}</div>)}</div>}

          <div className="coupon">
            <input className="input" placeholder="Cupón de descuento" value={couponInput} onChange={(e) => setCouponInput(e.target.value.toUpperCase())} />
            <button type="button" className="btn btn--ghost" onClick={() => setCoupon(couponInput.trim())}>Aplicar</button>
          </div>
          {quote?.coupon && <p className={quote.coupon.valid ? 'ok' : 'field__err'}>{quote.coupon.message}</p>}

          <dl className="summary__totals">
            <div><dt>Subtotal</dt><dd>{money(quote?.subtotal)}</dd></div>
            {quote?.discount > 0 && <div><dt>Descuento</dt><dd>− {money(quote.discount)}</dd></div>}
            <div><dt>Envío</dt><dd>{quote?.shipping === 0 ? 'Gratis' : money(quote?.shipping)}</dd></div>
            <div className="summary__grand"><dt>Total</dt><dd>{money(quote?.total)}</dd></div>
          </dl>
          {quote?.missing_for_free_shipping > 0 && <p className="muted">Agrega {money(quote.missing_for_free_shipping)} más y el envío es gratis.</p>}
          <button className="btn btn--block" disabled={sending || !quote || quoteErrors.length > 0}>{sending ? 'Enviando…' : 'Confirmar pedido'}</button>
        </aside>
      </form>
    </div>
  )
}
