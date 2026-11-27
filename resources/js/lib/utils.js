import { usePage } from '@inertiajs/react'

export const money = (n) => 'S/ ' + Number(n || 0).toFixed(2)

export const GENDER = { hombre: 'Hombre', mujer: 'Mujer', unisex: 'Unisex' }

const DEFAULTS = {
  nombre: "D'esencia",
  whatsapp: '51915183103',
  envio_gratis_desde: 150,
  zonas: {},
  metodos_pago: {},
  stock_urgencia: 3,
}

/**
 * "¡Quedan solo N!": cuántas unidades quedan si son pocas (y no está agotado).
 * Devuelve null si hay suficientes. El límite viene de config/tienda.php → stock_urgencia.
 */
export const fewLeft = (variant, limit) =>
  variant?.in_stock && variant.stock > 0 && variant.stock <= limit ? variant.stock : null

/** Configuración de la tienda que comparte Laravel (config/tienda.php) */
export function useTienda() {
  const { props } = usePage()
  return { ...DEFAULTS, ...(props.tienda || {}) }
}

export const whatsappLink = (number, text) => `https://wa.me/${number}?text=${encodeURIComponent(text)}`

/** ¿El enlace corresponde a la página actual? */
export function useIsActive() {
  const { url } = usePage()
  const path = url.split('?')[0]
  return (href, exact = false) => (exact ? path === href : path === href || path.startsWith(href + '/'))
}
