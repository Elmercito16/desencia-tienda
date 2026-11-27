import { useEffect, useRef } from 'react'
import { prefersMotion } from '../../lib/gsap'

/**
 * Polvo dorado: partículas de luz que suben despacio, como el aroma de un perfume.
 * (Inspirado en "Particles" de React Bits, hecho con canvas 2D para que pese poco.)
 *
 * - Solo se anima mientras está a la vista y la pestaña está abierta.
 * - En celular usa menos partículas. Con "reducir movimiento" no se dibuja.
 */
export default function GoldDust({ density = 1, className = '' }) {
  const ref = useRef(null)

  useEffect(() => {
    const canvas = ref.current
    if (!canvas || !prefersMotion()) return
    const ctx = canvas.getContext('2d')
    const small = window.innerWidth < 700
    const count = Math.round((small ? 16 : 40) * density)
    const particles = []
    let w = 0
    let h = 0
    let raf = 0
    let running = false
    let visible = false

    const resize = () => {
      const dpr = Math.min(window.devicePixelRatio || 1, 2)
      w = canvas.clientWidth
      h = canvas.clientHeight
      canvas.width = Math.round(w * dpr)
      canvas.height = Math.round(h * dpr)
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
    }

    const spawn = (p, anywhere) => {
      p.x = Math.random() * w
      p.y = anywhere ? Math.random() * h : h + 12
      p.r = Math.random() * 1.6 + 0.5 // tamaño
      p.vy = Math.random() * 0.32 + 0.1 // velocidad de subida
      p.drift = (Math.random() - 0.5) * 0.12
      p.alpha = Math.random() * 0.45 + 0.25
      p.phase = Math.random() * Math.PI * 2
      p.sway = Math.random() * 0.6 + 0.25
      return p
    }

    resize()
    for (let i = 0; i < count; i++) particles.push(spawn({}, true))

    const draw = (t) => {
      ctx.clearRect(0, 0, w, h)
      ctx.globalCompositeOperation = 'lighter'
      for (const p of particles) {
        p.y -= p.vy
        p.x += p.drift + Math.sin(t / 1400 * p.sway + p.phase) * 0.18
        if (p.y < -12 || p.x < -12 || p.x > w + 12) spawn(p, false)
        // titila suave y se apaga al acercarse arriba
        const fade = Math.min(1, p.y / (h * 0.35))
        const a = p.alpha * (0.65 + 0.35 * Math.sin(t / 700 + p.phase)) * fade
        const glow = p.r * 4.5
        const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, glow)
        g.addColorStop(0, `rgba(246, 216, 150, ${a})`)
        g.addColorStop(0.35, `rgba(201, 162, 94, ${a * 0.45})`)
        g.addColorStop(1, 'rgba(201, 162, 94, 0)')
        ctx.fillStyle = g
        ctx.beginPath()
        ctx.arc(p.x, p.y, glow, 0, Math.PI * 2)
        ctx.fill()
      }
      raf = requestAnimationFrame(draw)
    }

    const start = () => { if (!running && visible && !document.hidden) { running = true; raf = requestAnimationFrame(draw) } }
    const stop = () => { running = false; cancelAnimationFrame(raf) }

    const io = new IntersectionObserver(([e]) => { visible = e.isIntersecting; visible ? start() : stop() })
    io.observe(canvas)
    const onVisibility = () => (document.hidden ? stop() : start())
    document.addEventListener('visibilitychange', onVisibility)
    const ro = new ResizeObserver(resize)
    ro.observe(canvas)

    return () => {
      stop()
      io.disconnect()
      ro.disconnect()
      document.removeEventListener('visibilitychange', onVisibility)
    }
  }, [density])

  return <canvas ref={ref} className={`gold-dust ${className}`} aria-hidden="true" />
}
