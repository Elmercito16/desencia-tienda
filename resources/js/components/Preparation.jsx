import { useEffect, useRef } from 'react'

const STEPS = [
  ['Frasco original', 'Trabajamos solo con perfumes originales, comprados a distribuidores autorizados.'],
  ['Decantado a mano', 'Extraemos la fragancia con jeringa estéril y la pasamos a un atomizador de vidrio nuevo.'],
  ['Sellado y rotulado', 'Cada decant lleva su etiqueta con nombre, casa y mililitros, y va sellado.'],
  ['Empaque seguro', 'Embalamos con protección para que llegue intacto a cualquier parte del Perú.'],
]

/**
 * Video subido a la tienda: empieza solo (sin sonido) cuando el cliente llega a la sección
 * y se pausa al salir. Con los controles puede activar el sonido o verlo en pantalla completa.
 */
function OwnVideo({ src, title }) {
  const ref = useRef(null)

  useEffect(() => {
    const v = ref.current
    if (!v || !('IntersectionObserver' in window)) return
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
    const io = new IntersectionObserver(([e]) => {
      if (e.isIntersecting && !reduce) v.play().catch(() => {})
      else if (!e.isIntersecting) v.pause()
    }, { threshold: 0.4 })
    io.observe(v)
    return () => io.disconnect()
  }, [src])

  // "#t=0.1" muestra el primer cuadro como portada mientras no se reproduce (también en iPhone)
  return <video ref={ref} src={`${src}#t=0.1`} title={title} muted loop playsInline controls preload="metadata" />
}

/**
 * "Así preparamos tu pedido": video a un lado y el texto al otro.
 * El video puede ser uno subido a la tienda o el reproductor de TikTok.
 * Se edita en /admin → Sitio web → Video de preparación.
 */
export default function Preparation({ data }) {
  if (!data) return null
  const account = data.tiktok_url?.match(/tiktok\.com\/(@[\w.]+)/)?.[1]
  const hasVideo = Boolean(data.video || data.player)

  return (
    <section className={`process ${hasVideo ? 'process--video' : ''}`} id="preparacion">
      <div className="wrap process__layout">
        {hasVideo && (
          <div className="process__media">
            <div className="process__video">
              {data.video
                ? <OwnVideo src={data.video} title={data.title} />
                : <iframe src={data.player} title={data.title} loading="lazy" allow="fullscreen; encrypted-media; picture-in-picture" allowFullScreen />}
            </div>
            {/* Solo con TikTok: algunos bloqueadores de anuncios impiden cargarlo dentro de otras páginas */}
            {!data.video && data.tiktok_url && (
              <a href={data.tiktok_url} target="_blank" rel="noopener noreferrer" className="process__fallback">
                ¿No carga el video? Míralo en TikTok
              </a>
            )}
          </div>
        )}

        <div className="process__copy">
          <p className="kicker">{data.kicker}</p>
          <h2>{data.title}</h2>
          {data.paragraphs.map((p, i) => <p key={i} className="process__text">{p}</p>)}

          {data.steps && (
            <div className="process__grid">
              {STEPS.map(([title, text], i) => (
                <article key={title}><span>{String(i + 1).padStart(2, '0')}</span><h3>{title}</h3><p>{text}</p></article>
              ))}
            </div>
          )}

          {data.tiktok_url && (
            <a href={data.tiktok_url} target="_blank" rel="noopener noreferrer" className="link-arrow process__tiktok">
              Ver más videos en TikTok{account ? ` ${account}` : ''}
            </a>
          )}
        </div>
      </div>
    </section>
  )
}
