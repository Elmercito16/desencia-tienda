import { Link, router } from '@inertiajs/react'
import { useCart } from '../context/CartContext'
import ProductImage from './ProductImage'
import { money, GENDER, useTienda, fewLeft } from '../lib/utils'
import { spritz } from '../lib/spritz'
import FavoriteButton from './FavoriteButton'

export default function ProductCard({ product }) {
  const { addProduct } = useCart()
  const isDecant = product.category?.type === 'decant'
  const single = product.variants.length === 1 ? product.variants[0] : null
  const base = single || product.variants.reduce((a, b) => (a.final_price <= b.final_price ? a : b))
  const out = product.variants.every((v) => !v.in_stock)
  // Pocas unidades: con un solo tamaño muestra cuántas quedan; con varios, "Últimas unidades"
  const { stock_urgencia: limit } = useTienda()
  const fewVariants = product.variants.filter((v) => fewLeft(v, limit))
  const few = out || !fewVariants.length ? null
    : single ? `¡Quedan solo ${single.stock}!` : '¡Últimas unidades!'
  const href = `/producto/${product.slug}`

  // Luz dorada que sigue al mouse sobre la tarjeta (como "SpotlightCard" de React Bits)
  const spotlight = (e) => {
    if (e.pointerType !== 'mouse') return
    const r = e.currentTarget.getBoundingClientRect()
    e.currentTarget.style.setProperty('--mx', `${e.clientX - r.left}px`)
    e.currentTarget.style.setProperty('--my', `${e.clientY - r.top}px`)
  }

  return (
    <article className="card" onPointerMove={spotlight}>
      <Link href={href} className={`card__media ${product.image ? 'has-photo' : ''}`} prefetch>
        <ProductImage product={product} className="card__img" />
        <div className="card__badges">
          {product.on_sale && <span className="badge badge--sale">Oferta −{product.discount_percent}%</span>}
          {product.is_best_seller && <span className="badge">Más vendido</span>}
          {out && <span className="badge badge--out">Agotado</span>}
          {few && <span className="badge badge--few">{few}</span>}
        </div>
        <span className="card__gender">{GENDER[product.gender]}</span>
      </Link>
      <FavoriteButton product={product} className="card__fav" />
      <div className="card__body">
        <p className="card__brand">{product.brand}</p>
        <h3 className="card__name"><Link href={href}>{product.name}</Link></h3>
        <p className="card__notes">{product.notes}</p>
        <div className="card__foot">
          <span className="price">
            {!single && <small>Desde </small>}
            <strong className={base.sale_price ? 'is-sale' : ''}>{money(base.final_price)}</strong>
            {base.sale_price && <s>{money(base.price)}</s>}
          </span>
          {single ? (
            <button className="btn btn--sm" disabled={out} onClick={(e) => { spritz(e); addProduct(product, single) }}>Añadir</button>
          ) : (
            <button className="btn btn--sm btn--ghost" disabled={out} onClick={() => router.visit(href)}>Elegir</button>
          )}
        </div>
        {isDecant && <p className="card__sizes">{product.variants.map((v) => `${v.size_ml} ml`).join(' · ')}</p>}
      </div>
    </article>
  )
}
