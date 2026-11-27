import { useRef } from 'react'
import { gsap, useGSAP, prefersMotion, hasFinePointer } from '../../lib/gsap'

/**
 * Botón magnético: se acerca un poco al cursor cuando pasa cerca (inspirado en "Magnet" de React Bits).
 * Solo con mouse; en celular o con "reducir movimiento" no hace nada.
 */
export default function Magnet({ children, strength = 0.28, padding = 40, className = '' }) {
  const ref = useRef(null)

  useGSAP(() => {
    const el = ref.current
    if (!el || !prefersMotion() || !hasFinePointer()) return
    const xTo = gsap.quickTo(el, 'x', { duration: 0.5, ease: 'power3.out' })
    const yTo = gsap.quickTo(el, 'y', { duration: 0.5, ease: 'power3.out' })

    const onMove = (e) => {
      const r = el.getBoundingClientRect()
      const cx = r.left + r.width / 2
      const cy = r.top + r.height / 2
      const near = Math.abs(e.clientX - cx) < r.width / 2 + padding && Math.abs(e.clientY - cy) < r.height / 2 + padding
      xTo(near ? (e.clientX - cx) * strength : 0)
      yTo(near ? (e.clientY - cy) * strength : 0)
    }
    window.addEventListener('pointermove', onMove, { passive: true })
    return () => window.removeEventListener('pointermove', onMove)
  }, { scope: ref })

  return <span ref={ref} className={`magnet ${className}`}>{children}</span>
}
