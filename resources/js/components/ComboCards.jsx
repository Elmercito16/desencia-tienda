import { Link } from '@inertiajs/react'
import { money } from '../lib/utils'

/** Tarjetas de combos. Cada una lleva a /arma-tu-combo/{slug} */
export default function ComboCards({ combos, active }) {
  return (
    <div className="combo-cards">
      {combos.map((c) => (
        <Link
          key={c.slug}
          href={`/arma-tu-combo/${c.slug}`}
          preserveScroll
          className={`combo-card ${active === c.slug ? 'is-active' : ''}`}
        >
          {c.badge && <span className="badge">{c.badge}</span>}
          <div className="combo-card__vials">{Array.from({ length: c.decant_count }, (_, k) => <i key={k} style={{ height: c.size_ml === 10 ? 46 : 34 }} />)}</div>
          <h3>{c.name}</h3>
          <p>{c.description}</p>
          <strong className="combo-card__price">{money(c.price)}</strong>
          <span className="combo-card__cta">{active === c.slug ? 'Seleccionado' : 'Elegir este combo'}</span>
        </Link>
      ))}
    </div>
  )
}
