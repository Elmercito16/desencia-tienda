import { useEffect, useRef, useState } from 'react'
import { Head, Link, router } from '@inertiajs/react'
import ProductGrid from '../components/ProductGrid'

export default function Category({ category, categories, products, filters, families = [] }) {
  const [q, setQ] = useState(filters.q || '')
  const first = useRef(true)

  // Cambia filtros en la URL (?gender=&sort=&q=) y recarga solo los productos
  const apply = (changes) =>
    router.get(`/catalogo/${category.slug}`, { ...filters, ...changes }, {
      only: ['products', 'filters'],
      preserveState: true,
      preserveScroll: true,
      replace: true,
    })

  useEffect(() => {
    if (first.current) return void (first.current = false)
    const t = setTimeout(() => apply({ q }), 300)
    return () => clearTimeout(t)
  }, [q]) // eslint-disable-line react-hooks/exhaustive-deps

  return (
    <div className="wrap page">
      <Head title={category.name}>
        <meta head-key="description" name="description" content={category.description} />
      </Head>
      <nav className="crumbs"><Link href="/">Inicio</Link> / <Link href="/catalogo">Catálogo</Link> / <span>{category.name}</span></nav>
      <header className="page__head">
        <p className="kicker">{category.type === 'decant' ? 'Decants · 3, 5 y 10 ml' : 'Frasco completo'}</p>
        <h1>{category.name}</h1>
        <p className="page__lead">{category.description}</p>
        <nav className="chips">
          {categories.map((c) => <Link key={c.slug} href={`/catalogo/${c.slug}`} className={`chip ${c.slug === category.slug ? 'is-active' : ''}`}>{c.name}</Link>)}
        </nav>
      </header>

      {families.length > 1 && (
        <div className="families" role="group" aria-label="Familia olfativa">
          <span className="families__label">Familia olfativa</span>
          <div className="families__list">
            <button className={`fam ${!filters.family ? 'is-active' : ''}`} onClick={() => apply({ family: '' })}>Todas</button>
            {families.map((f) => (
              <button
                key={f.key}
                className={`fam fam--${f.key} ${filters.family === f.key ? 'is-active' : ''}`}
                onClick={() => apply({ family: filters.family === f.key ? '' : f.key })}
                aria-pressed={filters.family === f.key}
              >
                {f.label} <span>{f.count}</span>
              </button>
            ))}
          </div>
        </div>
      )}

      <div className="filters">
        <input className="input" placeholder="Buscar en esta sección…" value={q} onChange={(e) => setQ(e.target.value)} />
        <div className="seg">
          {[['', 'Todos'], ['hombre', 'Hombre'], ['mujer', 'Mujer']].map(([v, l]) => (
            <button key={v} className={(filters.gender || '') === v ? 'is-active' : ''} onClick={() => apply({ gender: v })}>{l}</button>
          ))}
        </div>
        <select className="input select" value={filters.sort || 'relevance'} onChange={(e) => apply({ sort: e.target.value })} aria-label="Ordenar">
          <option value="relevance">Destacados</option>
          <option value="price_asc">Precio: menor a mayor</option>
          <option value="price_desc">Precio: mayor a menor</option>
          <option value="name">Marca A–Z</option>
        </select>
        <span className="muted">{products.length} productos</span>
      </div>

      {products.length > 0 ? <ProductGrid products={products} /> : (
        <div className="empty-filter">
          <p>No encontramos perfumes con estos filtros.</p>
          <button className="btn btn--ghost" onClick={() => { setQ(''); apply({ family: '', gender: '', q: '' }) }}>Quitar filtros</button>
          <p className="empty-filter__quiz">¿No sabes cuál elegir? <Link href="/encuentra-tu-perfume">Haz el test y te recomendamos →</Link></p>
        </div>
      )}
    </div>
  )
}
