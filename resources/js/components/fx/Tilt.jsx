import { useRef } from 'react'
import { gsap, useGSAP, prefersMotion, hasFinePointer } from '../../lib/gsap'

/**
 * La foto se inclina en 3D siguiendo el mouse y aparece un reflejo de luz
 * (inspirado en "TiltedCard" de React Bits). Solo con mouse; en celular queda quieta.
 */
export default function Tilt({ children, className = '', max = 7 }) {
  const ref = useRef(null)

  useGSAP(() => {
    const el = ref.current
    if (!el || !prefersMotion() || !hasFinePointer()) return
    gsap.set(el, { transformPerspective: 1000, transformStyle: 'preserve-3d' })
    const rx = gsap.quickTo(el, 'rotationX', { duration: 0.6, ease: 'power3.out' })
    const ry = gsap.quickTo(el, 'rotationY', { duration: 0.6, ease: 'power3.out' })

    const onMove = (e) => {
      const r = el.getBoundingClientRect()
      const px = (e.clientX - r.left) / r.width // 0 a 1
      const py = (e.clientY - r.top) / r.height
      ry((px - 0.5) * max * 2)
      rx((0.5 - py) * max * 2)
      el.style.setProperty('--glare-x', `${px * 100}%`)
      el.style.setProperty('--glare-y', `${py * 100}%`)
    }
    const onLeave = () => { rx(0); ry(0) }
    el.addEventListener('pointermove', onMove)
    el.addEventListener('pointerleave', onLeave)
    return () => {
      el.removeEventListener('pointermove', onMove)
      el.removeEventListener('pointerleave', onLeave)
    }
  }, { scope: ref })

  return <div ref={ref} className={`tilt ${className}`}>{children}<span className="tilt__glare" aria-hidden="true" /></div>
}
