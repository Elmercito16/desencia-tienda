import { useEffect, useRef, useState } from 'react'
import { Link } from '@inertiajs/react'
import { api } from '../lib/api'
import ProductImage from './ProductImage'
import { CloseIcon, SearchIcon } from './Icons'
import { money } from '../lib/utils'

export default function SearchOverlay({ onClose }) {
  const [q, setQ] = useState('')
  const [results, setResults] = useState([])
  const input = useRef(null)

  useEffect(() => {
    input.current?.focus()
    const esc = (e) => e.key === 'Escape' && onClose()
    window.addEventListener('keydown', esc)
    return () => window.removeEventListener('keydown', esc)
  }, [onClose])

  useEffect(() => {
    if (q.trim().length < 2) return setResults([])
    const t = setTimeout(() => api.products({ q, per_page: 6 }).then((r) => setResults(r.data)).catch(() => setResults([])), 220)
    return () => clearTimeout(t)
  }, [q])

  return (
    <div className="search" role="dialog" aria-label="Buscar productos">
      <div className="overlay" onClick={onClose} />
      <div className="search__panel">
        <div className="search__bar wrap">
          <SearchIcon />
          <input ref={input} value={q} onChange={(e) => setQ(e.target.value)} placeholder="Busca por perfume, marca o nota (vainilla, oud…)" />
          <button className="icon-btn" onClick={onClose} aria-label="Cerrar búsqueda"><CloseIcon /></button>
        </div>
        {results.length > 0 && (
          <ul className="search__results wrap">
            {results.map((p) => (
              <li key={p.id}>
                <Link href={`/producto/${p.slug}`}>
                  <ProductImage product={p} className="search__thumb" />
                  <span><small>{p.brand} · {p.category.name}</small>{p.name}</span>
                  <strong>{money(p.price_from)}</strong>
                </Link>
              </li>
            ))}
          </ul>
        )}
        {q.trim().length >= 2 && results.length === 0 && <p className="search__empty wrap">Sin resultados para “{q}”.</p>}
      </div>
    </div>
  )
}
