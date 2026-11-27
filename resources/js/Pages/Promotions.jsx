import { Head, Link } from '@inertiajs/react'
import ProductGrid from '../components/ProductGrid'
import ComboCards from '../components/ComboCards'

export default function Promotions({ products, combos }) {
  const perfumes = products.filter((p) => p.category.type === 'perfume')
  const decants = products.filter((p) => p.category.type === 'decant')

  return (
    <div className="wrap page">
      <Head title="Promociones" />
      <header className="page__head">
        <p className="kicker">Promociones</p>
        <h1>Ofertas de la temporada</h1>
        <p className="page__lead">Precios especiales por tiempo limitado y combos de decants con descuento. Usa el cupón <strong>BIENVENIDA10</strong> en tu primera compra.</p>
      </header>

      <section className="section">
        <div className="section__head"><div><h2>Combos de decants</h2><p className="section__sub">Ahorra armando tu propio set</p></div></div>
        <ComboCards combos={combos} />
      </section>

      <section className="section">
        <div className="section__head"><h2>Frascos en oferta</h2></div>
        <ProductGrid products={perfumes} empty="No hay frascos en oferta por ahora." />
      </section>

      <section className="section">
        <div className="section__head"><h2>Decants en oferta</h2><Link href="/catalogo/decants-arabes" className="link-arrow">Ver todos los decants</Link></div>
        <ProductGrid products={decants} empty="No hay decants en oferta por ahora." />
      </section>
    </div>
  )
}
