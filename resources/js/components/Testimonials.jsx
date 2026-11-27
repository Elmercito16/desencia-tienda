/** Frasco o decant pequeño que reemplaza a la estrella en la valoración */
function RatingIcon({ kind, filled }) {
  const cls = `rating__icon ${filled ? 'is-on' : ''}`
  if (kind === 'decant') {
    return (
      <svg viewBox="0 0 12 24" className={cls} aria-hidden="true">
        <rect x="4" y="0.8" width="4" height="3.6" rx="1" />
        <rect x="3.2" y="4.2" width="5.6" height="1.6" rx=".6" />
        <rect x="2.6" y="6.2" width="6.8" height="17" rx="2.4" />
      </svg>
    )
  }
  return (
    <svg viewBox="0 0 20 24" className={cls} aria-hidden="true">
      <rect x="6.5" y="0.8" width="7" height="4.2" rx="1" />
      <rect x="8.4" y="5" width="3.2" height="2.6" />
      <rect x="2" y="7.6" width="16" height="15.6" rx="2.6" />
      <rect x="6" y="12.4" width="8" height="6" rx=".6" className="rating__label" />
    </svg>
  )
}

export function Rating({ value, kind = 'perfume' }) {
  return (
    <div className={`rating rating--${kind}`} role="img" aria-label={`Valoración: ${value} de 5`}>
      {[1, 2, 3, 4, 5].map((n) => <RatingIcon key={n} kind={kind} filled={n <= value} />)}
    </div>
  )
}

const initials = (name) => name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase()

/** Reseñas de clientes (se administran en /admin → Sitio web → Reseñas de clientes) */
export default function Testimonials({ items }) {
  if (!items?.length) return null

  return (
    <section className="section wrap testimonials">
      <div className="section__head">
        <div><p className="kicker">Clientes D’esencia</p><h2>Lo que dicen nuestros clientes</h2></div>
      </div>
      <div className="testimonials__track">
        {items.map((t) => (
          <article key={t.id} className="review">
            <Rating value={t.rating} kind={t.rating_icon} />
            <blockquote className="review__text">“{t.comment}”</blockquote>
            {t.purchase && <p className="review__purchase">Compró: {t.purchase}</p>}
            <footer className="review__author">
              {t.photo
                ? <img src={t.photo} alt="" className="review__avatar" loading="lazy" />
                : <span className="review__avatar review__avatar--initials" aria-hidden="true">{initials(t.name)}</span>}
              <span><strong>{t.name}</strong>{t.city && <small>{t.city}</small>}</span>
            </footer>
          </article>
        ))}
      </div>
    </section>
  )
}
