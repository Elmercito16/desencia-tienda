import { useState } from 'react'
import { Head, Link, router } from '@inertiajs/react'
import { api } from '../lib/api'
import { BookIcon } from '../components/Icons'

const EMPTY = {
  type: 'reclamo', name: '', document_type: 'DNI', document_number: '', address: '', phone: '', email: '',
  is_minor: false, guardian_name: '', item_type: 'producto', amount: '', order_code: '', item_description: '',
  detail: '', request: '', response_channel: 'correo',
}

/** Libro de Reclamaciones virtual: hoja de reclamación conforme al Código de Protección y Defensa del Consumidor */
export default function Complaints({ negocio, types, documentTypes, channels, today }) {
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})
  const [sending, setSending] = useState(false)
  const [general, setGeneral] = useState('')

  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))
  const err = (k) => errors[k] && <span className="field__err">{[].concat(errors[k])[0]}</span>

  async function submit(e) {
    e.preventDefault()
    setSending(true); setErrors({}); setGeneral('')
    try {
      const res = await api.createComplaint({ ...form, amount: form.amount === '' ? null : form.amount })
      router.visit(`/libro-de-reclamaciones/${res.token}`)
    } catch (error) {
      setErrors(error.errors || {})
      setGeneral(error.status === 429
        ? 'Enviaste varias hojas seguidas. Espera un minuto e inténtalo otra vez.'
        : 'Revisa los campos marcados para registrar tu hoja.')
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="wrap page lr">
      <Head title="Libro de Reclamaciones">
        <meta head-key="description" name="description" content="Libro de Reclamaciones virtual. Registra tu reclamo o queja y te responderemos en un plazo máximo de 15 días hábiles." />
      </Head>

      <header className="lr__head">
        <BookIcon />
        <div>
          <p className="kicker">Conforme al Código de Protección y Defensa del Consumidor</p>
          <h1>Libro de Reclamaciones</h1>
        </div>
      </header>

      <div className="lr__provider">
        <div><span>Proveedor</span><strong>{negocio.razon_social}</strong></div>
        <div><span>RUC</span><strong>{negocio.ruc || '—'}</strong></div>
        {negocio.direccion && <div><span>Dirección</span><strong>{negocio.direccion}</strong></div>}
        <div><span>Fecha</span><strong>{today}</strong></div>
      </div>

      {general && <div className="alert">{general}</div>}

      <form className="lr__form" onSubmit={submit} noValidate>
        <fieldset>
          <legend>1. Identificación del consumidor reclamante</legend>
          <div className="fields">
            <label className="field field--full">Nombre completo<input className="input" value={form.name} onChange={set('name')} autoComplete="name" />{err('name')}</label>
            <label className="field">Tipo de documento
              <select className="input select" value={form.document_type} onChange={set('document_type')}>
                {Object.entries(documentTypes).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
              </select>
            </label>
            <label className="field">Número de documento<input className="input" value={form.document_number} onChange={set('document_number')} />{err('document_number')}</label>
            <label className="field field--full">Domicilio<input className="input" value={form.address} onChange={set('address')} autoComplete="street-address" placeholder="Dirección, distrito, provincia y departamento" />{err('address')}</label>
            <label className="field">Teléfono / celular<input className="input" inputMode="tel" value={form.phone} onChange={set('phone')} autoComplete="tel" />{err('phone')}</label>
            <label className="field">Correo electrónico<input className="input" type="email" value={form.email} onChange={set('email')} autoComplete="email" />{err('email')}</label>
            <label className="check field--full"><input type="checkbox" checked={form.is_minor} onChange={set('is_minor')} /> Soy menor de edad</label>
            {form.is_minor && (
              <label className="field field--full">Nombre del padre, madre o apoderado<input className="input" value={form.guardian_name} onChange={set('guardian_name')} />{err('guardian_name')}</label>
            )}
          </div>
        </fieldset>

        <fieldset>
          <legend>2. Identificación del bien contratado</legend>
          <div className="radios radios--two">
            {[['producto', 'Producto'], ['servicio', 'Servicio']].map(([v, l]) => (
              <label key={v} className={`radio ${form.item_type === v ? 'is-active' : ''}`}>
                <input type="radio" name="item_type" value={v} checked={form.item_type === v} onChange={set('item_type')} />
                <span><strong>{l}</strong></span>
              </label>
            ))}
          </div>
          <div className="fields">
            <label className="field"><span>N.º de pedido <small>(opcional)</small></span><input className="input" value={form.order_code} onChange={set('order_code')} placeholder="DES-XXXXXX" />{err('order_code')}</label>
            <label className="field"><span>Monto reclamado (S/) <small>(opcional)</small></span><input className="input" inputMode="decimal" value={form.amount} onChange={set('amount')} />{err('amount')}</label>
            <label className="field field--full">Descripción del producto o servicio<input className="input" value={form.item_description} onChange={set('item_description')} placeholder="Ej.: Decant Khamrah 10 ml" />{err('item_description')}</label>
          </div>
        </fieldset>

        <fieldset>
          <legend>3. Detalle de la reclamación y pedido del consumidor</legend>
          <div className="radios radios--two">
            {types.map((t) => (
              <label key={t.value} className={`radio ${form.type === t.value ? 'is-active' : ''}`}>
                <input type="radio" name="type" value={t.value} checked={form.type === t.value} onChange={set('type')} />
                <span><strong>{t.label}</strong><small>{t.help}</small></span>
              </label>
            ))}
          </div>
          {err('type')}
          <div className="fields">
            <label className="field field--full">Detalle<textarea className="input" rows="5" value={form.detail} onChange={set('detail')} placeholder="Cuéntanos qué pasó" />{err('detail')}</label>
            <label className="field field--full">Pedido<textarea className="input" rows="3" value={form.request} onChange={set('request')} placeholder="¿Qué solución esperas?" />{err('request')}</label>
          </div>
        </fieldset>

        <fieldset>
          <legend>4. ¿Cómo quieres recibir la respuesta?</legend>
          <div className="radios radios--two">
            {Object.entries(channels).map(([v, l]) => (
              <label key={v} className={`radio ${form.response_channel === v ? 'is-active' : ''}`}>
                <input type="radio" name="response_channel" value={v} checked={form.response_channel === v} onChange={set('response_channel')} />
                <span><strong>{l}</strong></span>
              </label>
            ))}
          </div>
        </fieldset>

        <div className="lr__notes">
          <p><strong>Reclamo:</strong> disconformidad relacionada a los productos o servicios.</p>
          <p><strong>Queja:</strong> disconformidad no relacionada a los productos o servicios; o malestar o descontento respecto a la atención al público.</p>
          <p>* La formulación del reclamo no impide acudir a otras vías de solución de controversias ni es requisito previo para interponer una denuncia ante el Indecopi.</p>
          <p>* El proveedor deberá dar respuesta al reclamo o queja en un plazo no mayor a quince (15) días hábiles improrrogables.</p>
          <p>Al enviar esta hoja recibirás una copia en tu correo. Tus datos se usan solo para atender tu reclamo, según nuestra <Link href="/politica-de-privacidad">Política de privacidad</Link>.</p>
        </div>

        <button className="btn btn--block" disabled={sending}>{sending ? 'Enviando…' : 'Enviar hoja de reclamación'}</button>
      </form>
    </div>
  )
}
