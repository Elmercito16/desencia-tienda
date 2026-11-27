import { useRef } from 'react'
import { gsap, ScrollTrigger, useGSAP, prefersMotion } from '../../lib/gsap'

/**
 * Cinta de marcas que se desliza sin fin y acelera según la velocidad con que se baja la página
 * (inspirado en "ScrollVelocity" de React Bits). Las marcas salen de los productos de la tienda.
 */
export default function BrandMarquee({ brands }) {
  const root = useRef(null)
  const track = useRef(null)

  useGSAP(() => {
    if (!prefersMotion() || !track.current) return
    // El contenido está duplicado: al mover la mitad, vuelve a empezar sin que se note el salto
    const loop = gsap.to(track.current, { xPercent: -50, ease: 'none', duration: Math.max(28, brands.length * 3.2), repeat: -1 })

    // Al bajar rápido, la cinta acelera un momento y luego vuelve a su ritmo
    let settle = null
    const st = ScrollTrigger.create({
      trigger: root.current,
      start: 'top bottom',
      end: 'bottom top',
      onUpdate: (self) => {
        const boost = Math.min(5, 1 + Math.abs(self.getVelocity()) / 350)
        gsap.to(loop, { timeScale: boost, duration: 0.25, overwrite: true })
        settle?.kill()
        settle = gsap.delayedCall(0.3, () => gsap.to(loop, { timeScale: 1, duration: 1.3, ease: 'power2.out', overwrite: true }))
      },
    })

    // Con el mouse encima se frena (para poder leer)
    const el = root.current
    const slow = () => gsap.to(loop, { timeScale: 0.15, duration: 0.6, overwrite: true })
    const resume = () => gsap.to(loop, { timeScale: 1, duration: 0.8, overwrite: true })
    el.addEventListener('pointerenter', slow)
    el.addEventListener('pointerleave', resume)
    return () => {
      st.kill()
      settle?.kill()
      el.removeEventListener('pointerenter', slow)
      el.removeEventListener('pointerleave', resume)
    }
  }, { scope: root, dependencies: [brands.length] })

  if (!brands?.length) return null
  const list = [...brands, ...brands]

  return (
    <section className="brands" ref={root} aria-label="Marcas que trabajamos">
      <div className="brands__track" ref={track}>
        {list.map((b, i) => (
          <span key={i} className="brands__item" aria-hidden={i >= brands.length}>
            {b}<i aria-hidden="true">✦</i>
          </span>
        ))}
      </div>
    </section>
  )
}
