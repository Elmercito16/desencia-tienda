import { gsap, prefersMotion } from './gsap'

/**
 * "Spray" dorado: al tocar "Añadir" sale una pequeña rociada de gotitas doradas desde el botón,
 * como un atomizador de perfume (inspirado en "ClickSpark" de React Bits).
 *
 *   <button onClick={(e) => { spritz(e); addProduct(...) }}>
 */
export function spritz(event, { count = 18 } = {}) {
  if (!prefersMotion() || typeof document === 'undefined') return
  const target = event?.currentTarget
  const rect = target?.getBoundingClientRect?.()
  // Desde el punto donde se tocó (o el centro del botón si fue con el teclado)
  const x = event?.clientX || (rect ? rect.left + rect.width / 2 : 0)
  const y = event?.clientY || (rect ? rect.top + rect.height / 2 : 0)

  const layer = document.createElement('div')
  layer.className = 'spritz'
  layer.style.left = `${x}px`
  layer.style.top = `${y}px`
  document.body.appendChild(layer)

  const drops = Array.from({ length: count }, () => {
    const d = document.createElement('i')
    const size = gsap.utils.random(4, 9)
    d.style.width = d.style.height = `${size}px`
    layer.appendChild(d)
    return d
  })

  // La rociada sale hacia arriba en abanico (como un spray), no en círculo completo
  gsap.fromTo(drops, { x: 0, y: 0, scale: 1, opacity: 1 }, {
    x: () => gsap.utils.random(-70, 70),
    y: () => gsap.utils.random(-95, -25),
    scale: () => gsap.utils.random(0.2, 0.6),
    opacity: 0,
    duration: () => gsap.utils.random(0.55, 0.9),
    ease: 'power2.out',
    stagger: 0.012,
    onComplete: () => layer.remove(),
  })
}

/**
 * Celebración: lluvia de gotitas doradas que sale desde un elemento (pedido confirmado).
 * Suben en abanico y caen despacio, como un perfume rociado al aire.
 */
export function celebrate(element, { count = 46, delay = 0.5 } = {}) {
  if (!prefersMotion() || !element) return
  const r = element.getBoundingClientRect()
  const layer = document.createElement('div')
  layer.className = 'spritz spritz--celebrate'
  layer.style.left = `${r.left + r.width / 2}px`
  layer.style.top = `${r.top + r.height / 2}px`
  document.body.appendChild(layer)

  const drops = Array.from({ length: count }, () => {
    const d = document.createElement('i')
    const size = gsap.utils.random(4, 11)
    d.style.width = d.style.height = `${size}px`
    layer.appendChild(d)
    return d
  })

  const tl = gsap.timeline({ delay, onComplete: () => layer.remove() })
  drops.forEach((d, i) => {
    const angle = gsap.utils.random(-160, -20) * (Math.PI / 180) // hacia arriba, en abanico
    const dist = gsap.utils.random(90, 260)
    const x = Math.cos(angle) * dist
    const y = Math.sin(angle) * dist
    tl.fromTo(d, { x: 0, y: 0, opacity: 1, scale: 1 }, { x, y, duration: gsap.utils.random(0.6, 0.9), ease: 'power3.out' }, i * 0.008)
      .to(d, { y: y + gsap.utils.random(120, 220), x: x + gsap.utils.random(-30, 30), opacity: 0, scale: 0.3, duration: gsap.utils.random(1.2, 1.8), ease: 'power1.in' }, '>-0.05')
  })
}

/** El ícono del carrito da un pequeño salto (cuando se agrega algo) */
export function bumpCart() {
  if (!prefersMotion()) return
  const btn = document.querySelector('.cart-btn:not(.fav-link)')
  if (!btn) return
  gsap.fromTo(btn, { scale: 1 }, { scale: 1.22, duration: 0.16, ease: 'power2.out', yoyo: true, repeat: 1, transformOrigin: '50% 50%' })
  const count = btn.querySelector('.cart-btn__count')
  if (count) gsap.fromTo(count, { scale: 0.4 }, { scale: 1, duration: 0.5, ease: 'back.out(3)' })
}
