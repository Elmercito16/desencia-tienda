import { useRef } from 'react'
import ProductCard from './ProductCard'
import { gsap, useGSAP } from '../lib/gsap'
import { revealItems } from '../lib/motion'

/**
 * Lista de productos. Las tarjetas entran escalonadas al verlas, y otra vez cuando
 * cambian los productos (por ejemplo al filtrar por familia o género).
 */
export default function ProductGrid({ products, loading, empty = 'No encontramos productos.' }) {
  const grid = useRef(null)
  const ids = (products || []).map((p) => p.id).join(',')

  useGSAP(() => {
    if (!grid.current) return
    const mm = gsap.matchMedia()
    mm.add('(prefers-reduced-motion: no-preference)', () => {
      revealItems(gsap.utils.toArray(grid.current.children), { y: 26, stagger: 0.07 })
    })
    return () => mm.revert()
  }, { scope: grid, dependencies: [ids], revertOnUpdate: true })

  if (loading) return <div className="grid">{Array.from({ length: 4 }, (_, i) => <div key={i} className="card card--skeleton" />)}</div>
  if (!products?.length) return <p className="empty">{empty}</p>
  return <div className="grid" ref={grid}>{products.map((p) => <ProductCard key={p.id} product={p} />)}</div>
}
