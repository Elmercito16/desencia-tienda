import { useRef, useState } from 'react'
import ProductImage from './ProductImage'
import Tilt from './fx/Tilt'
import { Lightbox } from './CustomerPhotos'

/**
 * Fotos de la ficha del producto: la grande (se inclina en 3D con el mouse) y miniaturas debajo.
 * Tocar la grande la abre en pantalla completa; en celular se pasa de foto deslizando el dedo.
 * Las fotos se suben en /admin → Catálogo → Productos ("Imagen del producto" y "Más fotos").
 */
export default function ProductGallery({ product: p, badge }) {
  const photos = p.gallery?.length ? p.gallery : []
  const [active, setActive] = useState(0)
  const [zoom, setZoom] = useState(null)
  const touch = useRef(null)
  const count = photos.length
  const current = Math.min(active, Math.max(0, count - 1))
  const go = (d) => setActive((i) => (i + d + count) % count)

  return (
    <div className="gallery">
      <Tilt className="pdp__tilt">
        <div
          className={`pdp__media ${count ? 'has-photo is-zoomable' : ''}`}
          onTouchStart={(e) => { touch.current = e.touches[0].clientX }}
          onTouchEnd={(e) => {
            if (touch.current === null || count < 2) return
            const dx = e.changedTouches[0].clientX - touch.current
            if (Math.abs(dx) > 45) go(dx < 0 ? 1 : -1)
            touch.current = null
          }}
        >
          {count ? (
            <button type="button" className="gallery__main" onClick={() => setZoom(current)} aria-label="Ver la foto en grande">
              <img key={photos[current]} src={photos[current]} alt={`${p.brand} ${p.name}${count > 1 ? ` · foto ${current + 1} de ${count}` : ''}`} className="pdp__img gallery__img" />
            </button>
          ) : (
            <ProductImage product={p} className="pdp__img" />
          )}
          {badge}
          {count > 1 && (
            <>
              <button type="button" className="gallery__nav gallery__nav--prev" onClick={() => go(-1)} aria-label="Foto anterior">‹</button>
              <button type="button" className="gallery__nav gallery__nav--next" onClick={() => go(1)} aria-label="Foto siguiente">›</button>
              <span className="gallery__dots" aria-hidden="true">{photos.map((_, i) => <i key={i} className={i === current ? 'is-on' : ''} />)}</span>
            </>
          )}
        </div>
      </Tilt>

      {count > 1 && (
        <div className="gallery__thumbs" role="list">
          {photos.map((url, i) => (
            <button key={url} type="button" role="listitem" className={`gallery__thumb ${i === current ? 'is-on' : ''}`} onClick={() => setActive(i)} aria-label={`Ver foto ${i + 1}`}>
              <img src={url} alt="" loading="lazy" />
            </button>
          ))}
        </div>
      )}

      {zoom !== null && (
        <Lightbox
          photos={photos.map((url) => ({ url }))}
          index={zoom}
          onChange={(i) => { setZoom(i); setActive(i) }}
          onClose={() => setZoom(null)}
          label={`Fotos de ${p.brand} ${p.name}`}
          alt={`${p.brand} ${p.name}`}
        />
      )}
    </div>
  )
}
