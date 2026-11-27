import { useEffect, useState } from 'react'
import { useCart } from '../context/CartContext'
import { api } from '../lib/api'
import { money, useTienda } from '../lib/utils'
import Bottle from './Bottle'
import { PlusIcon } from './Icons'
import { spritz } from '../lib/spritz'

/**
 * "Combina con…": hasta 3 decants que el cliente aún no lleva.
 * Si le falta poco para el envío gratis, primero los que lo completan.
 */
export default function CartSuggestions({ active = true }) {
  const { items, toPayload, addProduct, subtotal } = useCart()
  const { envio_gratis_desde: freeFrom } = useTienda()
  const [data, setData] = useState(null)
  // Lo que falta ahora mismo (se actualiza al instante; la respuesta del servidor llega después)
  const missingNow = Math.max(0, freeFrom - subtotal)

  // Se piden de nuevo cuando cambia el carrito (con una pequeña espera para no repetir peticiones)
  const signature = items.map((i) => `${i.key}x${i.quantity}`).join(',')
  useEffect(() => {
    if (!active || items.length === 0) return
    let cancelled = false
    const t = setTimeout(() => {
      api.cartSuggestions({ items: toPayload() })
        .then((res) => { if (!cancelled) setData(res) })
        .catch(() => { if (!cancelled) setData(null) })
    }, 350)
    return () => { cancelled = true; clearTimeout(t) }
  }, [signature, active]) // eslint-disable-line react-hooks/exhaustive-deps

  // Lo que se acaba de agregar desaparece al instante de las sugerencias
  const inCartVariants = new Set(items.flatMap((i) => (i.variant_id ? [i.variant_id] : i.variant_ids || [])))
  const inCartProducts = new Set(items.flatMap((i) => i.product_ids || []))
  const list = (data?.suggestions || []).filter((s) =>
    !inCartProducts.has(s.product.id) && !s.product.variants.some((x) => inCartVariants.has(x.id)))
  if (!active || items.length === 0 || list.length === 0) return null

  const priceOf = (s) => s.product.variants.find((x) => x.id === s.variant_id)?.final_price || 0
  const completesNow = (s) => missingNow > 0 && data.missing > 0 && priceOf(s) >= missingNow
  const completes = list.some(completesNow)

  return (
    <section className="suggest" aria-label="Combina con">
      <p className="suggest__title">
        {completes
          ? <>Agrega un decant y <strong>llévate el envío gratis</strong></>
          : <>Combina con…</>}
      </p>
      <ul className="suggest__list">
        {list.map((s) => {
          const { product: p, variant_id } = s
          const v = p.variants.find((x) => x.id === variant_id)
          if (!v) return null
          return (
            <li key={p.id} className="suggest__item">
              <div className="suggest__img">
                {p.image ? <img src={p.image} alt="" loading="lazy" /> : <Bottle kind="decant" color={p.color} />}
              </div>
              <div className="suggest__info">
                <p className="suggest__name">{p.brand} {p.name}</p>
                <p className="suggest__meta">
                  Decant {v.size_ml} ml · <strong>{money(v.final_price)}</strong>
                  {completesNow(s) && <span className="suggest__tag">Envío gratis</span>}
                </p>
              </div>
              <button className="btn btn--sm suggest__add" onClick={(e) => { spritz(e); addProduct(p, v, 1) }} aria-label={`Agregar ${p.brand} ${p.name} ${v.size_ml} ml`}>
                <PlusIcon /> Agregar
              </button>
            </li>
          )
        })}
      </ul>
    </section>
  )
}
