import { useRef } from 'react'
import { usePage } from '@inertiajs/react'
import { CartProvider } from '../context/CartContext'
import { FavoritesProvider } from '../context/FavoritesContext'
import Header from '../components/Header'
import Footer from '../components/Footer'
import CartDrawer from '../components/CartDrawer'
import { gsap, ScrollTrigger, useGSAP } from '../lib/gsap'
import { TITLES, ITEMS, revealTitles, revealItems } from '../lib/motion'

/**
 * Animaciones de entrada de cada página (títulos palabra por palabra y bloques escalonados).
 * Se vuelven a aplicar cada vez que se cambia de página. Ver resources/js/lib/motion.js
 */
function usePageMotion(scope) {
  const { url } = usePage()
  const path = url.split('?')[0] // al filtrar (cambia solo ?gender=…) no se repite la entrada de la página

  useGSAP(() => {
    const mm = gsap.matchMedia()
    mm.add('(prefers-reduced-motion: no-preference)', () => {
      const q = gsap.utils.selector(scope)
      revealTitles(q(TITLES))
      revealItems(q(ITEMS))
      // Las fotos que cargan tarde cambian la altura de la página: se recalculan los puntos de inicio
      ScrollTrigger.refresh()
    })
    return () => mm.revert()
  }, { scope, dependencies: [path], revertOnUpdate: true })
}

/** Layout persistente: se monta una vez y conserva el carrito entre páginas */
export default function StoreLayout({ children }) {
  const main = useRef(null)
  usePageMotion(main)

  return (
    <CartProvider>
      <FavoritesProvider>
        <Header />
        <main ref={main}>{children}</main>
        <Footer />
        <CartDrawer />
      </FavoritesProvider>
    </CartProvider>
  )
}
