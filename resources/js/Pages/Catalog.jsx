import { Head, Link } from '@inertiajs/react'
import ProductGrid from '../components/ProductGrid'

export default function Catalog({ sections }) {
  return (
    <div className="wrap page">
      <Head title="Catálogo" />
      <header className="page__head">
        <p className="kicker">Catálogo</p>
        <h1>Encuentra tu esencia</h1>
        <nav className="chips">
          {sections.map(({ category: c }) => (
            <a key={c.slug} href={`#${c.slug}`} className="chip" onClick={(e) => { e.preventDefault(); document.getElementById(c.slug)?.scrollIntoView({ behavior: 'smooth' }) }}>{c.name}</a>
          ))}
        </nav>
      </header>
      {sections.map(({ category: c, products }) => (
        <section key={c.slug} className="section" id={c.slug}>
          <div className="section__head">
            <div>
              <p className="kicker">{c.type === 'decant' ? 'Decants · 3, 5 y 10 ml' : 'Frasco completo'}</p>
              <h2>{c.name}</h2>
              <p className="section__sub">{c.tagline}</p>
            </div>
            <Link href={`/catalogo/${c.slug}`} className="link-arrow">Ver los {c.products_count}</Link>
          </div>
          <ProductGrid products={products} />
        </section>
      ))}
    </div>
  )
}
