import { Head, Link } from '@inertiajs/react'
import ProductGrid from '../components/ProductGrid'
import { RecentlyViewed, useProductsByIds } from '../components/ProductsByIds'
import { HeartIcon } from '../components/FavoriteButton'
import { WhatsIcon } from '../components/Icons'
import { useFavorites } from '../context/FavoritesContext'
import { money, useTienda, whatsappLink } from '../lib/utils'

/**
 * Mis favoritos: lo que el cliente guardó con el corazón (se guarda en su navegador, sin cuenta).
 * Puede enviarte la lista por WhatsApp para pedirte precio o consejo.
 */
export default function Favorites() {
  const { favorites, seen, clearFavorites } = useFavorites()
  const { whatsapp, nombre } = useTienda()
  const products = useProductsByIds(favorites)

  const message = () => {
    const origin = window.location.origin
    const lines = (products || []).map((p) => `• ${p.brand} ${p.name}${p.category?.type === 'decant' ? ' (decant)' : ''} — desde ${money(p.price_from)}\n  ${origin}/producto/${p.slug}`)
    return `Hola ${nombre}, estos son mis perfumes favoritos de la tienda:\n\n${lines.join('\n')}\n\n¿Me ayudas a elegir?`
  }

  return (
    <div className="wrap page favorites">
      <Head title="Mis favoritos" />
      <header className="page__head">
        <p className="kicker">Guardados en este equipo</p>
        <h1>Mis favoritos</h1>
        <p className="page__lead">Toca el corazón de cualquier perfume para guardarlo aquí. Luego puedes enviarnos tu lista por WhatsApp y te ayudamos a elegir.</p>
      </header>

      {favorites.length === 0 ? (
        <div className="favorites__empty">
          <span className="favorites__heart"><HeartIcon size={34} /></span>
          <p>Aún no guardaste ningún perfume.</p>
          <div className="favorites__actions">
            <Link href="/catalogo" className="btn">Ver el catálogo</Link>
            <Link href="/encuentra-tu-perfume" className="btn btn--ghost">Hacer el test de perfumes</Link>
          </div>
        </div>
      ) : (
        <>
          <div className="favorites__bar">
            <span className="muted">{favorites.length} {favorites.length === 1 ? 'perfume guardado' : 'perfumes guardados'}</span>
            <div className="favorites__actions">
              <a className="btn btn--wa" href={products?.length ? whatsappLink(whatsapp, message()) : undefined} target="_blank" rel="noopener noreferrer" aria-disabled={!products?.length}>
                <WhatsIcon /> Enviar mi lista por WhatsApp
              </a>
              <button type="button" className="btn btn--ghost" onClick={() => { if (window.confirm('¿Vaciar tu lista de favoritos?')) clearFavorites() }}>Vaciar lista</button>
            </div>
          </div>
          <ProductGrid products={products} loading={products === null} empty="Los perfumes que guardaste ya no están disponibles." />
        </>
      )}

      <RecentlyViewed ids={seen} limit={8} />
    </div>
  )
}
