import { useRef } from 'react'
import { useFavorites } from '../context/FavoritesContext'
import { gsap, prefersMotion } from '../lib/gsap'
import { spritz } from '../lib/spritz'

export const HeartIcon = ({ filled = false, size = 20 }) => (
  <svg viewBox="0 0 24 24" width={size} height={size} aria-hidden="true" fill={filled ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="1.7" strokeLinejoin="round">
    <path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2Z" />
  </svg>
)

/** Corazón para guardar en favoritos (late y suelta gotitas doradas al marcarlo) */
export default function FavoriteButton({ product, className = '', withLabel = false }) {
  const { isFavorite, toggleFavorite } = useFavorites()
  const ref = useRef(null)
  const on = isFavorite(product.id)
  const name = `${product.brand} ${product.name}`

  const onClick = (e) => {
    e.preventDefault()
    e.stopPropagation()
    const added = toggleFavorite(product.id)
    if (added) {
      spritz(e, { count: 10 })
      if (prefersMotion()) gsap.fromTo(ref.current, { scale: 0.7 }, { scale: 1, duration: 0.55, ease: 'back.out(4)' })
    }
  }

  return (
    <button
      ref={ref}
      type="button"
      className={`fav-btn ${on ? 'is-on' : ''} ${withLabel ? 'fav-btn--label' : ''} ${className}`}
      onClick={onClick}
      aria-pressed={on}
      aria-label={on ? `Quitar ${name} de favoritos` : `Guardar ${name} en favoritos`}
      title={on ? 'Quitar de favoritos' : 'Guardar en favoritos'}
    >
      <HeartIcon filled={on} />
      {withLabel && <span>{on ? 'En tus favoritos' : 'Guardar en favoritos'}</span>}
    </button>
  )
}
