import { useEffect, useState } from 'react'
import ProductGrid from './ProductGrid'
import { api } from '../lib/api'

/**
 * Productos guardados en el navegador (favoritos o vistos), pedidos al servidor con sus datos actuales.
 * Mantiene el orden de la lista (el más reciente primero) y omite los que ya no están a la venta.
 */
export function useProductsByIds(ids) {
  const key = ids.join(',')
  const [products, setProducts] = useState(null) // null = cargando

  useEffect(() => {
    if (!ids.length) { setProducts([]); return }
    let cancelled = false
    api.products({ ids: key, per_page: 60 })
      .then((res) => {
        if (cancelled) return
        const byId = new Map(res.data.map((p) => [p.id, p]))
        setProducts(ids.map((id) => byId.get(id)).filter(Boolean))
      })
      .catch(() => { if (!cancelled) setProducts([]) })
    return () => { cancelled = true }
  }, [key]) // eslint-disable-line react-hooks/exhaustive-deps

  return products
}

/** Sección "Vistos recientemente" (no aparece si no hay ninguno) */
export function RecentlyViewed({ ids, exclude, limit = 4, title = 'Vistos recientemente' }) {
  const list = ids.filter((id) => id !== exclude).slice(0, limit)
  const products = useProductsByIds(list)
  if (!list.length || (products && !products.length)) return null

  return (
    <section className="section recent">
      <div className="section__head"><div><p className="kicker">Sigue explorando</p><h2>{title}</h2></div></div>
      <ProductGrid products={products} loading={products === null} />
    </section>
  )
}
