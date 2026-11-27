import { useEffect, useState } from 'react'
import { useFavorites } from '../context/FavoritesContext'
import FavoriteButton from '../components/FavoriteButton'
import { RecentlyViewed } from '../components/ProductsByIds'
import { Head, Link } from '@inertiajs/react'
import { useCart } from '../context/CartContext'
import ProductGrid from '../components/ProductGrid'
import Price from '../components/Price'
import StockAlertForm from '../components/StockAlertForm'
import { spritz } from '../lib/spritz'
import ProductGallery from '../components/ProductGallery'
import { GENDER, money, useTienda, fewLeft } from '../lib/utils'

export default function Product({ product: p, related, twin }) {
  const { addProduct } = useCart()
  const initial = p.variants.find((v) => v.size_ml === 5 && v.in_stock) || p.variants.find((v) => v.in_stock) || p.variants[0]
  const [variantId, setVariantId] = useState(initial.id)
  const [qty, setQty] = useState(1)

  const v = p.variants.find((x) => x.id === variantId) || p.variants[0]
  const { stock_urgencia: limit } = useTienda() // "¡Quedan solo N!" con esta cantidad o menos
  const isDecant = p.category.type === 'decant'

  // Se guarda como "visto recientemente" (en el navegador del cliente)
  const { seen, markSeen } = useFavorites()
  useEffect(() => { markSeen(p.id) }, [p.id]) // eslint-disable-line react-hooks/exhaustive-deps

  return (
    <div className="wrap page">
      <Head title={`${p.brand} ${p.name}${isDecant ? ' (decant)' : ''}`}>
        <meta head-key="description" name="description" content={`${p.brand} ${p.name}: ${p.notes}. ${p.description}`} />
      </Head>
      <nav className="crumbs">
        <Link href="/">Inicio</Link> / <Link href="/catalogo">Catálogo</Link> / <Link href={`/catalogo/${p.category.slug}`}>{p.category.name}</Link> / <span>{p.name}</span>
      </nav>

      <div className="pdp">
        {/* Fotos: la grande se inclina en 3D con el mouse; miniaturas para ver la galería */}
        <ProductGallery
          key={p.id}
          product={p}
          badge={p.on_sale && <span className="badge badge--sale pdp__badge">Oferta −{p.discount_percent}%</span>}
        />

        <div className="pdp__info">
          <p className="kicker">{p.brand}</p>
          <h1>{p.name}</h1>
          <div className="pdp__meta-row">
            <p className="pdp__meta">{GENDER[p.gender]} · {p.family}</p>
            <FavoriteButton product={p} withLabel />
          </div>
          <Price price={v.price} sale={v.sale_price} size="lg" />
          <p className="muted">{money(v.final_price / v.size_ml)} por ml</p>

          <div className="pdp__block">
            <p className="label">{isDecant ? 'Tamaño del decant' : 'Presentación'}</p>
            <div className="sizes">
              {p.variants.map((x) => (
                <button key={x.id} className={`size ${x.id === v.id ? 'is-active' : ''} ${x.in_stock ? '' : 'is-out'}`} onClick={() => { setVariantId(x.id); setQty(1) }}>
                  <strong>{x.size_ml} ml</strong>
                  <span>{x.in_stock ? money(x.final_price) : 'Agotado'}</span>
                  {fewLeft(x, limit) && <span className="size__few">Quedan {x.stock}</span>}
                </button>
              ))}
            </div>
            {fewLeft(v, limit) && (
              <p className="few-left">
                {v.stock === 1 ? '¡Queda solo 1' : `¡Quedan solo ${v.stock}`}{p.variants.length > 1 ? ` de ${v.size_ml} ml` : ''}! Pídelo antes de que se agote.
              </p>
            )}
          </div>

          {v.in_stock ? (
            <div className="pdp__buy">
              <div className="qty qty--lg">
                <button onClick={() => setQty((n) => Math.max(1, n - 1))} aria-label="Restar">−</button>
                <span>{qty}</span>
                <button onClick={() => setQty((n) => Math.min(v.stock || 20, n + 1))} aria-label="Sumar">+</button>
              </div>
              <button className="btn btn--grow" onClick={(e) => { spritz(e); addProduct(p, v, qty) }}>
                {`Añadir al carrito · ${money(v.final_price * qty)}`}
              </button>
            </div>
          ) : (
            <StockAlertForm variant={v} label={`${isDecant ? 'el decant' : 'el frasco'} de ${v.size_ml} ml`} />
          )}

          <dl className="pdp__notes">
            <div><dt>Notas principales</dt><dd>{p.notes}</dd></div>
            <div>
              <dt>Familia olfativa</dt>
              <dd>
                {p.family}
                {p.family_groups?.length > 0 && (
                  <span className="pdp__fams">
                    {p.family_groups.map((g) => (
                      <Link key={g.key} href={`/catalogo/${p.category.slug}?family=${g.key}`} className="fam fam--sm">Ver más {g.label.toLowerCase()}</Link>
                    ))}
                  </span>
                )}
              </dd>
            </div>
          </dl>
          <p className="pdp__desc">{p.description}</p>

          {twin && (
            <Link href={`/producto/${twin.slug}`} className="twin">
              <span>{isDecant ? '¿Ya te enamoraste? Llévate el frasco completo' : '¿Quieres probarlo primero? Pídelo en decant'}</span>
              <strong>{twin.category.name} · desde {money(twin.price_from)} →</strong>
            </Link>
          )}
          {isDecant && <Link href="/arma-tu-combo" className="link-arrow">Inclúyelo en un combo y ahorra</Link>}
        </div>
      </div>

      {related.length > 0 && (
        <section className="section">
          <div className="section__head"><h2>También te puede gustar</h2></div>
          <ProductGrid products={related} />
        </section>
      )}

      <RecentlyViewed ids={seen} exclude={p.id} />
    </div>
  )
}
