import { gsap, ScrollTrigger, SplitText } from './gsap'

/**
 * Animaciones de entrada de TODAS las páginas de la tienda (las aplica el layout, Layouts/StoreLayout.jsx).
 * Para animar algo nuevo basta con agregar su selector aquí.
 */

/** Títulos que aparecen palabra por palabra (como "SplitText" de React Bits) */
export const TITLES = [
  '.page__head h1', '.success > h1', '.lr__head h1', '.lr__done h1', '.legal h1', '.page > h1', '.pdp__info h1',
  '.section__head h2', '.combo-banner h2', '.quiz-cta h2', '.testimonials h2', '.customers__head h2', '.process h2', '.combos__sub', '.faq__group > h2',
].join(', ')

/**
 * Bloques que entran escalonados al llegar a ellos.
 * Las tarjetas de producto las anima ProductGrid (así también se animan al filtrar).
 */
export const ITEMS = [
  // Inicio
  '.perks__grid > div', '.tiles > .tile', '.steps li', '.review', '.customers__grid > li', '.process__media', '.process__grid article',
  // Encabezados de página (texto pequeño, descripción y botones de sección)
  '.page__head > :not(h1)', '.families', '.filters', '.crumbs',
  // Producto
  '.pdp__media', '.pdp__info > :not(h1)',
  // Arma tu combo
  '.combo-card', '.pick', '.tray',
  // Preguntas frecuentes
  '.faq__nav', '.faq__item', '.faq__cta',
  // Checkout, pedido, reclamos y páginas legales
  '.checkout__form', '.summary', '.success__pay', '.success > .page__lead', '.lr__provider', '.lr__form fieldset', '.lr__sheet', '.legal__body',
].join(', ')

/** Al terminar se quitan los estilos de GSAP: así siguen funcionando los :hover del CSS */
const DONE = { clearProps: 'transform,opacity,visibility' }

/** Divide los títulos en palabras y las hace subir una por una al verlos */
export function revealTitles(elements) {
  elements.forEach((el) => {
    SplitText.create(el, {
      type: 'words',
      mask: 'words',
      autoSplit: true, // se vuelve a dividir si cambia el ancho o cargan las fuentes
      onSplit: (self) => gsap.from(self.words, {
        yPercent: 115,
        duration: 1.1,
        ease: 'expo.out',
        stagger: 0.06,
        scrollTrigger: { trigger: el, start: 'top 90%', once: true },
      }),
    })
  })
}

/** Lo que ya se ve entra de inmediato; lo de más abajo, al llegar a él */
export function revealItems(elements, { y = 30, stagger = 0.08 } = {}) {
  const vh = window.innerHeight
  const inView = elements.filter((el) => { const r = el.getBoundingClientRect(); return r.top < vh && r.bottom > 0 })
  const below = elements.filter((el) => el.getBoundingClientRect().top >= vh)

  if (inView.length) gsap.from(inView, { autoAlpha: 0, y, duration: 0.85, ease: 'power3.out', stagger, delay: 0.1, ...DONE })
  if (below.length) {
    gsap.set(below, { autoAlpha: 0, y: y + 4 })
    ScrollTrigger.batch(below, {
      start: 'top 92%',
      once: true,
      onEnter: (els) => gsap.to(els, { autoAlpha: 1, y: 0, duration: 0.85, ease: 'power3.out', stagger, overwrite: true, ...DONE }),
    })
  }
}
