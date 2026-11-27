import { createContext, useContext, useEffect, useMemo, useReducer, useState } from 'react'

const CartContext = createContext(null)
const STORAGE_KEY = 'desencia_cart_v1'

function readStorage() {
  try {
    return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]')
  } catch {
    return []
  }
}

function reducer(items, action) {
  switch (action.type) {
    case 'add': {
      const found = items.find((i) => i.key === action.item.key)
      if (found) return items.map((i) => (i.key === found.key ? { ...i, quantity: Math.min(20, i.quantity + action.item.quantity) } : i))
      return [...items, action.item]
    }
    case 'qty':
      return items.map((i) => (i.key === action.key ? { ...i, quantity: Math.max(1, Math.min(20, action.quantity)) } : i))
    case 'remove':
      return items.filter((i) => i.key !== action.key)
    case 'clear':
      return []
    default:
      return items
  }
}

export function CartProvider({ children }) {
  const [items, dispatch] = useReducer(reducer, [], readStorage)
  const [open, setOpen] = useState(false)

  useEffect(() => {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(items)) } catch { /* sin almacenamiento */ }
  }, [items])

  const value = useMemo(() => {
    const count = items.reduce((s, i) => s + i.quantity, 0)
    const subtotal = items.reduce((s, i) => s + i.unit_price * i.quantity, 0)

    return {
      items, count, subtotal, open,
      openCart: () => setOpen(true),
      closeCart: () => setOpen(false),

      /** Agrega una presentación (variante) de un producto */
      addProduct(product, variant, quantity = 1) {
        dispatch({
          type: 'add',
          item: {
            key: `v${variant.id}`,
            type: 'product',
            variant_id: variant.id,
            product_slug: product.slug,
            name: `${product.brand} ${product.name}`,
            detail: `${product.category?.type === 'decant' ? 'Decant' : 'Frasco'} ${variant.size_ml} ml`,
            color: product.color,
            image: product.image,
            kind: product.category?.type,
            unit_price: variant.final_price,
            regular_price: variant.price,
            quantity,
          },
        })
        setOpen(true)
      },

      /** Agrega un combo con los decants elegidos */
      addCombo(combo, picks) {
        const ids = picks.map((p) => p.id)
        dispatch({
          type: 'add',
          item: {
            key: `c${combo.id}-${[...ids].sort((a, b) => a - b).join('.')}`,
            type: 'combo',
            combo_id: combo.id,
            product_ids: ids,
            name: combo.name,
            detail: picks.map((p) => p.name).join(' · '),
            colors: picks.map((p) => p.color),
            images: picks.map((p) => p.image),
            unit_price: combo.price,
            quantity: 1,
          },
        })
        setOpen(true)
      },

      /**
       * Agrega un combo libre. picks = [{ product, variant }]; unitPrice es el precio estimado
       * (el precio final siempre lo calcula el servidor al cotizar el carrito).
       */
      addCustom(picks, unitPrice) {
        const ids = picks.map((p) => p.variant.id)
        dispatch({
          type: 'add',
          item: {
            key: `l${[...ids].sort((a, b) => a - b).join('.')}`,
            type: 'custom',
            variant_ids: ids,
            name: `Combo libre · ${ids.length} decants`,
            detail: picks.map((p) => `${p.product.name} ${p.variant.size_ml} ml`).join(' · '),
            colors: picks.map((p) => p.product.color),
            images: picks.map((p) => p.product.image),
            unit_price: unitPrice,
            quantity: 1,
          },
        })
        setOpen(true)
      },

      setQty: (key, quantity) => dispatch({ type: 'qty', key, quantity }),
      remove: (key) => dispatch({ type: 'remove', key }),
      clear: () => dispatch({ type: 'clear' }),

      /** Formato que espera la API de Laravel */
      toPayload: () =>
        items.map((i) => {
          if (i.type === 'combo') return { type: 'combo', combo_id: i.combo_id, product_ids: i.product_ids, quantity: i.quantity }
          if (i.type === 'custom') return { type: 'custom', variant_ids: i.variant_ids, quantity: i.quantity }
          return { type: 'product', variant_id: i.variant_id, quantity: i.quantity }
        }),
    }
  }, [items, open])

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}

export const useCart = () => useContext(CartContext)
