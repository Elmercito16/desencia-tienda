import { useEffect } from 'react'
import { Link, router } from '@inertiajs/react'
import { useCart } from '../context/CartContext'
import Bottle from './Bottle'
import CartSuggestions from './CartSuggestions'
import { CloseIcon, TrashIcon } from './Icons'
import { money, useTienda } from '../lib/utils'

export default function CartDrawer() {
  const { items, open, closeCart, setQty, remove, subtotal, count } = useCart()
  const { envio_gratis_desde: freeFrom } = useTienda()

  // Cierra el carrito al navegar a otra página
  useEffect(() => router.on('navigate', () => closeCart()), []) // eslint-disable-line react-hooks/exhaustive-deps

  const missing = Math.max(0, freeFrom - subtotal)
  const pct = Math.min(100, (subtotal / freeFrom) * 100)

  return (
    <div className={`cart ${open ? 'is-open' : ''}`} aria-hidden={!open}>
      <div className="overlay" onClick={closeCart} />
      <aside className="cart__panel" role="dialog" aria-label="Carrito de compras">
        <div className="cart__head">
          <h2>Tu carrito <span>({count})</span></h2>
          <button className="icon-btn" onClick={closeCart} aria-label="Cerrar carrito"><CloseIcon /></button>
        </div>

        {items.length === 0 ? (
          <div className="cart__empty">
            <Bottle kind="decant" color="#c9a25e" className="cart__empty-img" label="vacío" />
            <p>Tu carrito está vacío.</p>
            <button className="btn" onClick={closeCart}>Seguir comprando</button>
          </div>
        ) : (
          <>
            <div className="ship-meter">
              {missing > 0
                ? <p>Te faltan <strong>{money(missing)}</strong> para el <strong>envío gratis</strong></p>
                : <p><strong>¡Tienes envío gratis!</strong></p>}
              <div className="ship-meter__bar"><span style={{ width: `${pct}%` }} /></div>
            </div>

            <div className="cart__body">
            <ul className="cart__items">
              {items.map((i) => (
                <li key={i.key} className="cart-item">
                  <div className="cart-item__img">
                    {i.type === 'combo' || i.type === 'custom' ? (
                      <div className="mini-vials">{i.colors.slice(0, 5).map((c, k) => (i.images?.[k] ? <img key={k} src={i.images[k]} alt="" /> : <Bottle key={k} kind="decant" color={c} />))}</div>
                    ) : i.image ? (
                      <img src={i.image} alt={i.name} />
                    ) : (
                      <Bottle kind={i.kind} color={i.color} label={i.name.split(' ')[0]} />
                    )}
                  </div>
                  <div className="cart-item__info">
                    <p className="cart-item__name">{(i.type === 'combo' || i.type === 'custom') && <span className="tag">Combo</span>}{i.name}</p>
                    <p className="cart-item__detail">{i.detail}</p>
                    <div className="cart-item__row">
                      <div className="qty">
                        <button onClick={() => setQty(i.key, i.quantity - 1)} aria-label="Restar">−</button>
                        <span>{i.quantity}</span>
                        <button onClick={() => setQty(i.key, i.quantity + 1)} aria-label="Sumar">+</button>
                      </div>
                      <strong>{money(i.unit_price * i.quantity)}</strong>
                    </div>
                  </div>
                  <button className="icon-btn cart-item__rm" onClick={() => remove(i.key)} aria-label="Quitar"><TrashIcon /></button>
                </li>
              ))}
            </ul>

            <CartSuggestions active={open} />
            </div>

            <div className="cart__foot">
              <div className="cart__total"><span>Subtotal</span><strong>{money(subtotal)}</strong></div>
              <p className="muted">Envío y cupones se calculan en el checkout.</p>
              <Link href="/checkout" className="btn btn--block">Finalizar compra</Link>
              <button className="btn btn--ghost btn--block" onClick={closeCart}>Seguir comprando</button>
            </div>
          </>
        )}
      </aside>
    </div>
  )
}
