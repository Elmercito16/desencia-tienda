import { useEffect, useRef, useState } from 'react'
import { bumpCart } from '../lib/spritz'
import { Link, router } from '@inertiajs/react'
import { useCart } from '../context/CartContext'
import { useIsActive, useTienda, money } from '../lib/utils'
import { BagIcon, SearchIcon, MenuIcon, CloseIcon, ChevronIcon } from './Icons'
import SearchOverlay from './SearchOverlay'
import { HeartIcon } from './FavoriteButton'
import { useFavorites } from '../context/FavoritesContext'

const CATALOG = [
  { href: '/catalogo/perfumes-disenador', label: 'Perfumes de Diseñador' },
  { href: '/catalogo/perfumes-arabes', label: 'Perfumes Árabes' },
  { href: '/catalogo/decants-arabes', label: 'Decants Árabes' },
  { href: '/catalogo/decants-disenador', label: 'Decants Diseñador' },
  { href: '/encuentra-tu-perfume', label: '✦ Encuentra tu perfume', highlight: true },
]

/** Menú superior: frasco del logo (public/img/logo-icono.png) + nombre */
export function Logo() {
  return (
    <Link href="/" className="logo" aria-label="D'esencia, ir al inicio">
      <img src="/img/logo-icono.png?v=2" alt="" className="logo__icon" width="40" height="40" />
      <span>D<span className="logo__apos">’</span>esencia</span>
    </Link>
  )
}

function NavLink({ href, exact, className = '', children }) {
  const isActive = useIsActive()
  return <Link href={href} className={`${className} ${isActive(href, exact) ? 'active' : ''}`.trim()}>{children}</Link>
}

export default function Header() {
  const { count, openCart } = useCart()
  const { favorites } = useFavorites()
  const { envio_gratis_desde } = useTienda()
  const [menu, setMenu] = useState(false)
  const [search, setSearch] = useState(false)

  useEffect(() => router.on('navigate', () => { setMenu(false); setSearch(false) }), [])

  // Cuando se agrega algo al carrito, el ícono da un pequeño salto
  const prevCount = useRef(count)
  useEffect(() => {
    if (count > prevCount.current) bumpCart()
    prevCount.current = count
  }, [count])

  const msgs = ['Envíos a todo el Perú', `Envío gratis por compras desde ${money(envio_gratis_desde)}`, 'Perfumes 100% originales', 'Decants sellados y preparados a mano']

  return (
    <>
      <div className="topbar" role="note">
        <div className="topbar__track">
          {[...msgs, ...msgs].map((m, i) => <span key={i}>{m}</span>)}
        </div>
      </div>
      <header className="header">
        <div className="header__inner wrap">
          <button className="icon-btn header__burger" onClick={() => setMenu(true)} aria-label="Abrir menú"><MenuIcon /></button>
          <Logo />
          <nav className="nav" aria-label="Principal">
            <NavLink href="/" exact>Inicio</NavLink>
            <div className="nav__drop">
              <NavLink href="/catalogo">Catálogo <ChevronIcon /></NavLink>
              <div className="nav__menu">
                {CATALOG.map((c) => <Link key={c.href} href={c.href} className={c.highlight ? 'nav__quiz' : undefined}>{c.label}</Link>)}
              </div>
            </div>
            <NavLink href="/promociones">Promociones</NavLink>
            <NavLink href="/arma-tu-combo" className="nav__combo">Arma tu combo</NavLink>
          </nav>
          <div className="header__actions">
            <button className="icon-btn" onClick={() => setSearch(true)} aria-label="Buscar"><SearchIcon /></button>
            <Link href="/favoritos" className="icon-btn cart-btn fav-link" aria-label={`Favoritos, ${favorites.length} guardados`}>
              <HeartIcon size={21} />
              {favorites.length > 0 && <span className="cart-btn__count fav-link__count">{favorites.length}</span>}
            </Link>
            <button className="icon-btn cart-btn" onClick={openCart} aria-label={`Carrito, ${count} artículos`}>
              <BagIcon />
              {count > 0 && <span className="cart-btn__count">{count}</span>}
            </button>
          </div>
        </div>
      </header>

      <div className={`drawer-left ${menu ? 'is-open' : ''}`} aria-hidden={!menu}>
        <div className="overlay" onClick={() => setMenu(false)} />
        <aside className="mobile-nav">
          <div className="mobile-nav__head"><Logo /><button className="icon-btn" onClick={() => setMenu(false)} aria-label="Cerrar"><CloseIcon /></button></div>
          <NavLink href="/" exact>Inicio</NavLink>
          <NavLink href="/catalogo" exact>Catálogo</NavLink>
          {CATALOG.map((c) => <NavLink key={c.href} href={c.href} className={`sub ${c.highlight ? 'nav__quiz' : ''}`}>{c.label}</NavLink>)}
          <NavLink href="/promociones">Promociones</NavLink>
          <NavLink href="/arma-tu-combo">Arma tu combo decant</NavLink>
        </aside>
      </div>

      {search && <SearchOverlay onClose={() => setSearch(false)} />}
    </>
  )
}
