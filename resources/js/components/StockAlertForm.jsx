import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import { BellIcon } from './Icons'

const SAVED_KEY = 'desencia_avisos_v1'

const readSaved = () => {
  try { return JSON.parse(localStorage.getItem(SAVED_KEY) || '{}') } catch { return {} }
}

/** "Avísame cuando llegue": el cliente deja su WhatsApp para un tamaño agotado */
export default function StockAlertForm({ variant, label }) {
  const [phone, setPhone] = useState('')
  const [name, setName] = useState('')
  const [sending, setSending] = useState(false)
  const [error, setError] = useState('')
  const [done, setDone] = useState(null) // número al que avisaremos

  // Si ya lo pidió antes en este navegador, se lo recordamos
  useEffect(() => {
    setError('')
    setDone(readSaved()[variant.id] || null)
  }, [variant.id])

  const submit = async (e) => {
    e.preventDefault()
    setSending(true)
    setError('')
    try {
      await api.createStockAlert({ variant_id: variant.id, phone, name })
      const digits = phone.replace(/\D/g, '').slice(-9)
      setDone(digits)
      try { localStorage.setItem(SAVED_KEY, JSON.stringify({ ...readSaved(), [variant.id]: digits })) } catch { /* sin almacenamiento */ }
    } catch (err) {
      setError(err.errors?.phone?.[0] || err.errors?.variant_id?.[0] || err.errors?.name?.[0]
        || (err.status === 429 ? 'Espera un momento e inténtalo otra vez.' : 'No pudimos guardar tu aviso. Inténtalo otra vez.'))
    } finally {
      setSending(false)
    }
  }

  if (done) {
    return (
      <div className="notify notify--done" role="status">
        <BellIcon />
        <p><strong>¡Listo! Te avisaremos.</strong> Apenas llegue {label}, te escribimos por WhatsApp al {done.replace(/(\d{3})(\d{3})(\d{3})/, '$1 $2 $3')}.</p>
      </div>
    )
  }

  return (
    <form className="notify" onSubmit={submit}>
      <p className="notify__title"><BellIcon /> <strong>Avísame cuando llegue</strong></p>
      <p className="notify__text">{label.charAt(0).toUpperCase() + label.slice(1)} está agotado. Déjanos tu WhatsApp y te escribimos apenas tengamos stock.</p>
      <div className="notify__fields">
        <input className="input" type="tel" inputMode="numeric" autoComplete="tel" placeholder="Tu WhatsApp (9 dígitos)" value={phone} onChange={(e) => setPhone(e.target.value)} required aria-label="Tu número de WhatsApp" />
        <input className="input" type="text" autoComplete="given-name" placeholder="Tu nombre (opcional)" value={name} onChange={(e) => setName(e.target.value)} maxLength={80} aria-label="Tu nombre" />
        <button className="btn" disabled={sending}>{sending ? 'Guardando…' : 'Avísame'}</button>
      </div>
      {error && <p className="field__err">{error}</p>}
      <p className="notify__fine">Solo te escribiremos para avisarte de este producto.</p>
    </form>
  )
}
