import { useEffect, useRef, useState } from 'react'
import { CloseIcon, ChevronIcon } from './Icons'

const INITIAL = 8

/**
 * Galería "Nuestros clientes" del inicio.
 * Se administra en /admin → Sitio web → Nuestros clientes (fotos, título y texto).
 */
export default function CustomerPhotos({ data }) {
  const [showAll, setShowAll] = useState(false)
  const [open, setOpen] = useState(null) // índice de la foto abierta en grande

  if (!data?.photos?.length) return null

  const photos = data.photos
  const visible = showAll ? photos : photos.slice(0, INITIAL)

  return (
    <section className="section wrap customers" id="nuestros-clientes">
      <div className="customers__head">
        <p className="kicker">{data.kicker}</p>
        <h2>{data.title}</h2>
        {data.text && <p className="customers__text">{data.text}</p>}
      </div>

      <ul className="customers__grid">
        {visible.map((p, i) => (
          <li key={p.id}>
            <button className="customers__item" onClick={() => setOpen(i)} aria-label={p.caption ? `Ver foto: ${p.caption}` : `Ver foto ${i + 1} de ${photos.length}`}>
              <img src={p.url} alt={p.caption || 'Cliente de D’esencia'} loading="lazy" decoding="async" />
              {p.caption && <span className="customers__caption">{p.caption}</span>}
            </button>
          </li>
        ))}
      </ul>

      {photos.length > INITIAL && !showAll && (
        <div className="customers__more">
          <button className="btn btn--ghost" onClick={() => setShowAll(true)}>Ver las {photos.length} fotos</button>
        </div>
      )}

      {open !== null && <Lightbox photos={photos} index={open} onChange={setOpen} onClose={() => setOpen(null)} />}
    </section>
  )
}

/**
 * Foto en grande: flechas, teclado (← → Esc) y deslizar con el dedo.
 * Se usa en "Nuestros clientes" y en la galería de la ficha del producto.
 */
export function Lightbox({ photos, index, onChange, onClose, label = 'Foto de cliente', alt = 'Cliente de D’esencia' }) {
  const touch = useRef(null)
  const count = photos.length
  const go = (d) => onChange((index + d + count) % count)
  const p = photos[index]

  useEffect(() => {
    const onKey = (e) => {
      if (e.key === 'Escape') onClose()
      if (e.key === 'ArrowRight') go(1)
      if (e.key === 'ArrowLeft') go(-1)
    }
    document.addEventListener('keydown', onKey)
    const prevOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => { document.removeEventListener('keydown', onKey); document.body.style.overflow = prevOverflow }
  }) // se vuelve a registrar con el índice actual

  return (
    <div
      className="lightbox"
      role="dialog"
      aria-modal="true"
      aria-label={label}
      onClick={(e) => e.target === e.currentTarget && onClose()}
      onTouchStart={(e) => { touch.current = e.touches[0].clientX }}
      onTouchEnd={(e) => {
        if (touch.current === null) return
        const dx = e.changedTouches[0].clientX - touch.current
        if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1)
        touch.current = null
      }}
    >
      <button className="lightbox__close" onClick={onClose} aria-label="Cerrar"><CloseIcon /></button>
      {count > 1 && <button className="lightbox__nav lightbox__nav--prev" onClick={() => go(-1)} aria-label="Foto anterior"><ChevronIcon /></button>}
      <figure className="lightbox__figure">
        <img src={p.url} alt={p.caption || alt} />
        <figcaption>
          {p.caption && <span>{p.caption}</span>}
          {count > 1 && <small>{index + 1} / {count}</small>}
        </figcaption>
      </figure>
      {count > 1 && <button className="lightbox__nav lightbox__nav--next" onClick={() => go(1)} aria-label="Foto siguiente"><ChevronIcon /></button>}
    </div>
  )
}
