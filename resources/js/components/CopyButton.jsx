import { useEffect, useState } from 'react'

/** Copia un texto al portapapeles (también funciona en celulares y navegadores antiguos) */
async function copyText(text) {
  try {
    await navigator.clipboard.writeText(text)
    return true
  } catch {
    // Sin permiso o sin HTTPS: se copia con un campo de texto temporal
    const ta = document.createElement('textarea')
    ta.value = text
    ta.setAttribute('readonly', '')
    ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0'
    document.body.appendChild(ta)
    ta.select()
    ta.setSelectionRange(0, text.length)
    let ok = false
    try { ok = document.execCommand('copy') } catch { ok = false }
    ta.remove()
    return ok
  }
}

/** Botón "Copiar" → "¡Copiado!" (para el número de Yape, la cuenta, el CCI y el monto) */
export default function CopyButton({ value, label = 'Copiar', className = '' }) {
  const [state, setState] = useState('idle') // idle | ok | error

  useEffect(() => {
    if (state === 'idle') return
    const t = setTimeout(() => setState('idle'), 2200)
    return () => clearTimeout(t)
  }, [state])

  return (
    <button
      type="button"
      className={`copy-btn ${state === 'ok' ? 'is-ok' : ''} ${className}`}
      onClick={async () => setState((await copyText(String(value))) ? 'ok' : 'error')}
      aria-live="polite"
    >
      {state === 'ok' ? (
        <><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true"><path d="m5 12 5 5 9-10" /></svg>¡Copiado!</>
      ) : state === 'error' ? 'Mantén presionado para copiar' : (
        <><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2" /><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3" /></svg>{label}</>
      )}
    </button>
  )
}
