import { createContext, useContext, useEffect, useMemo, useState } from 'react'

/**
 * Favoritos (corazón) y vistos recientemente, guardados en el navegador del cliente (sin cuenta).
 * Solo se guardan los números de los productos; los datos (precio, stock) se piden frescos al mostrarlos.
 */
const FavoritesContext = createContext(null)
const FAVS_KEY = 'desencia_favoritos_v1'
const SEEN_KEY = 'desencia_vistos_v1'
const MAX_SEEN = 12

const read = (key) => {
  try {
    const v = JSON.parse(localStorage.getItem(key) || '[]')
    return Array.isArray(v) ? v.filter(Number.isInteger) : []
  } catch {
    return []
  }
}
const write = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)) } catch { /* sin almacenamiento */ } }

export function FavoritesProvider({ children }) {
  const [favorites, setFavorites] = useState(() => (typeof window === 'undefined' ? [] : read(FAVS_KEY)))
  const [seen, setSeen] = useState(() => (typeof window === 'undefined' ? [] : read(SEEN_KEY)))

  useEffect(() => write(FAVS_KEY, favorites), [favorites])
  useEffect(() => write(SEEN_KEY, seen), [seen])

  // Si el cliente tiene la tienda abierta en otra pestaña, se mantienen sincronizadas
  useEffect(() => {
    const onStorage = (e) => {
      if (e.key === FAVS_KEY) setFavorites(read(FAVS_KEY))
      if (e.key === SEEN_KEY) setSeen(read(SEEN_KEY))
    }
    window.addEventListener('storage', onStorage)
    return () => window.removeEventListener('storage', onStorage)
  }, [])

  const value = useMemo(() => ({
    favorites,
    seen,
    isFavorite: (id) => favorites.includes(id),
    /** Agrega o quita; devuelve true si quedó en favoritos */
    toggleFavorite: (id) => {
      const on = !favorites.includes(id)
      setFavorites((list) => (on ? [id, ...list.filter((x) => x !== id)] : list.filter((x) => x !== id)))
      return on
    },
    clearFavorites: () => setFavorites([]),
    /** Marca un producto como visto (el más reciente primero) */
    markSeen: (id) => setSeen((list) => (list[0] === id ? list : [id, ...list.filter((x) => x !== id)].slice(0, MAX_SEEN))),
  }), [favorites, seen])

  return <FavoritesContext.Provider value={value}>{children}</FavoritesContext.Provider>
}

export const useFavorites = () => useContext(FavoritesContext)
