import { useEffect, useRef, useState } from 'react'
import { Head, Link } from '@inertiajs/react'
import ProductGrid from '../components/ProductGrid'
import Bottle from '../components/Bottle'
import Testimonials from '../components/Testimonials'
import CustomerPhotos from '../components/CustomerPhotos'
import Preparation from '../components/Preparation'
import GoldDust from '../components/fx/GoldDust'
import Magnet from '../components/fx/Magnet'
import BrandMarquee from '../components/fx/BrandMarquee'
import { RecentlyViewed } from '../components/ProductsByIds'
import { useFavorites } from '../context/FavoritesContext'
// Las animaciones de entrada (títulos y bloques) las aplica el layout en todas las páginas: lib/motion.js

// Banners de ejemplo: se muestran solo mientras no haya banners creados en el panel (/admin → Banners del inicio)
const DEFAULT_SLIDES = [
  {
    kicker: 'Nuevo · Arma tu combo',
    title: 'Tres esencias,',
    title_accent: 'un solo precio.',
    text: 'Elige tus decants favoritos y llévalos en combo desde S/ 45. Prueba antes de comprar el frasco.',
    cta: { href: '/arma-tu-combo', label: 'Armar mi combo' },
    bottles: [['decant', '#8a3b1e'], ['decant', '#2b3f63'], ['decant', '#c9a24a']],
    layout: 'producto',
    tone: 'dark',
  },
  {
    kicker: 'Perfumes Árabes',
    title: 'Intensos, dulces',
    title_accent: 'y de larga duración.',
    text: 'Lattafa, Armaf, Afnan y Rasasi en frasco original o en decant de 3, 5 y 10 ml.',
    cta: { href: '/catalogo/perfumes-arabes', label: 'Comprar ahora' },
    bottles: [['perfume', '#111111'], ['perfume', '#7c1d2e']],
    layout: 'producto',
    tone: 'oud',
  },
]

// Frascos dibujados para un banner del panel que aún no tiene foto
const FALLBACK_BOTTLES = [['perfume', '#111111'], ['perfume', '#7c1d2e']]

function HeroButton({ cta, active }) {
  if (!cta) return null
  const props = { className: 'btn btn--light', tabIndex: active ? 0 : -1 }
  // Enlaces a otra web (https://…) se abren con <a>; las páginas de la tienda con Link de Inertia
  return (
    <Magnet>
      {/^https?:\/\//.test(cta.href)
        ? <a href={cta.href} target="_blank" rel="noopener noreferrer" {...props}>{cta.label}</a>
        : <Link href={cta.href} {...props}>{cta.label}</Link>}
    </Magnet>
  )
}


function HeroArt({ slide }) {
  if (slide.image) {
    return (
      <div className="hero__art hero__art--photo">
        <div className="hero__photo-wrap">
          <img src={slide.image} alt={slide.title} className="hero__photo" />
          {/* Destello dorado: recorre solo la silueta del frasco (máscara con la misma foto) */}
          {slide.animation === 'brillo' && <span className="hero__shine" style={{ '--shine-mask': `url("${slide.image}")` }} aria-hidden="true" />}
        </div>
      </div>
    )
  }
  const bottles = slide.bottles || FALLBACK_BOTTLES
  return (
    <div className={`hero__art hero__art--${bottles.length}`}>
      {bottles.map(([kind, color], n) => <Bottle key={n} kind={kind} color={color} label="D'esencia" className="hero__bottle" />)}
    </div>
  )
}

/** Video de fondo: solo se reproduce mientras su banner está a la vista */
function HeroVideo({ src, poster, active }) {
  const ref = useRef(null)
  useEffect(() => {
    const v = ref.current
    if (!v) return
    if (active) v.play().catch(() => { /* el navegador no permite reproducir: queda la imagen */ })
    else v.pause()
  }, [active])
  return <video ref={ref} className="hero__bg hero__video" src={src} poster={poster || undefined} muted loop playsInline preload="metadata" aria-hidden="true" />
}

const TILES = [
  { slug: 'perfumes-disenador', label: 'Perfumes de Diseñador', kind: 'perfume', color: '#1d2436' },
  { slug: 'perfumes-arabes', label: 'Perfumes Árabes', kind: 'perfume', color: '#8a3b1e' },
  { slug: 'decants-arabes', label: 'Decants Árabes', kind: 'decant', color: '#c79a3b' },
  { slug: 'decants-disenador', label: 'Decants Diseñador', kind: 'decant', color: '#2b3f63' },
]

function Hero({ banners }) {
  const slides = banners?.length ? banners : DEFAULT_SLIDES
  const [i, setI] = useState(0)
  const current = i < slides.length ? i : 0

  useEffect(() => {
    if (slides.length < 2) return
    const t = setInterval(() => setI((n) => (n + 1) % slides.length), 6500)
    return () => clearInterval(t)
  }, [slides.length])

  return (
    <section className="hero">
      {slides.map((s, k) => {
        const isBg = s.layout === 'fondo' && (s.image || s.video)
        const active = k === current
        return (
          <div
            key={s.id ?? k}
            className={`hero__slide hero__slide--${isBg ? 'fondo' : s.tone || 'oud'} hero--anim-${s.animation || 'flotar'} ${active ? 'is-active' : ''}`}
            aria-hidden={!active}
          >
            {/* Foto o video de fondo en su propia capa, para poder moverla sin mover los textos */}
            {isBg && s.image && <div className="hero__bg" style={{ backgroundImage: `url("${s.image}")` }} />}
            {isBg && s.video && <HeroVideo src={s.video} poster={s.image} active={active} />}
            {isBg && s.animation === 'brillo' && <span className="hero__shine hero__shine--full" aria-hidden="true" />}
            <div className={`wrap hero__inner ${isBg ? 'hero__inner--solo' : ''}`}>
              <div className="hero__copy">
                {s.kicker && <p className="kicker shine-text">{s.kicker}</p>}
                <h1>{s.title}{s.title_accent && <><br /><em>{s.title_accent}</em></>}</h1>
                {s.text && <p className="hero__text">{s.text}</p>}
                <HeroButton cta={s.cta} active={active} />
              </div>
              {!isBg && <HeroArt slide={s} />}
            </div>
          </div>
        )
      })}
      {/* Polvo dorado que sube, como el aroma del perfume */}
      <GoldDust />
      {slides.length > 1 && (
        <div className="hero__dots">
          {slides.map((_, k) => <button key={k} className={k === current ? 'is-active' : ''} onClick={() => setI(k)} aria-label={`Ver banner ${k + 1}`} />)}
        </div>
      )}
    </section>
  )
}

export default function Home({ banners, bestSellers, topDecants, testimonials, customers, preparation, quizCta, brands = [] }) {
  const { seen } = useFavorites()

  return (
    <div>
      <Head title="" />
      <Hero banners={banners} />

      <section className="perks">
        <div className="wrap perks__grid">
          <div><strong>100% originales</strong><span>Frascos sellados con garantía</span></div>
          <div><strong>Decants a mano</strong><span>Atomizadores de vidrio sellados</span></div>
          <div><strong>Envíos a todo el Perú</strong><span>Gratis desde S/ 150</span></div>
          <div><strong>Paga como prefieras</strong><span>Yape o transferencia BCP</span></div>
        </div>
      </section>

      <BrandMarquee brands={brands} />

      <section className="section wrap">
        <div className="section__head">
          <div><p className="kicker">Lo que todos piden</p><h2>Más vendidos</h2></div>
          <Link href="/catalogo" className="link-arrow">Ver catálogo</Link>
        </div>
        <ProductGrid products={bestSellers} />
      </section>

      <section className="section wrap">
        <div className="section__head"><div><p className="kicker">Explora</p><h2>Catálogo</h2></div></div>
        <div className="tiles">
          {TILES.map((t) => (
            <Link key={t.slug} href={`/catalogo/${t.slug}`} className={`tile tile--${t.kind}`}>
              <Bottle kind={t.kind} color={t.color} label={t.kind === 'decant' ? 'Decant' : 'Parfum'} className="tile__img" />
              <span className="tile__label">{t.label}</span>
            </Link>
          ))}
        </div>
      </section>

      {/* Invitación al test "Encuentra tu perfume ideal" (imagen y textos: /admin → Sitio web → Test de perfumes) */}
      {quizCta && (
        <section className="wrap">
          <div className="quiz-cta">
            <GoldDust density={0.5} />
            <div>
              {quizCta.kicker && <p className="kicker shine-text">{quizCta.kicker}</p>}
              <h2>{quizCta.title}{quizCta.accent && <><br /><em>{quizCta.accent}</em></>}</h2>
              {quizCta.text && <p>{quizCta.text}</p>}
              <Magnet><Link href="/encuentra-tu-perfume" className="btn btn--light">{quizCta.button}</Link></Magnet>
            </div>
            {quizCta.image ? (
              <div className="quiz-cta__media">
                <img src={quizCta.image} alt="" className="quiz-cta__img" loading="lazy" />
              </div>
            ) : (
              <div className="quiz-cta__bottles" aria-hidden="true">
                <Bottle kind="decant" color="#c79a3b" label="Dulce" />
                <Bottle kind="perfume" color="#7c1d2e" label="Oriental" />
                <Bottle kind="decant" color="#2b3f63" label="Fresco" />
              </div>
            )}
          </div>
        </section>
      )}

      <section className="combo-banner">
        <GoldDust density={0.7} />
        <div className="wrap combo-banner__inner">
          <div>
            <p className="kicker shine-text">Arma tu combo decant</p>
            <h2>Tu armario de fragancias,<br /><em>a tu medida.</em></h2>
            <p>Escoge 3, 4 o 5 decants árabes o de diseñador y ahorra hasta S/ 70 frente a comprarlos por separado.</p>
            <Magnet><Link href="/arma-tu-combo" className="btn btn--light">Empezar mi combo</Link></Magnet>
          </div>
          <ol className="steps">
            <li><span>1</span>Elige el tipo de combo</li>
            <li><span>2</span>Selecciona tus decants</li>
            <li><span>3</span>Lo preparamos y te lo enviamos</li>
          </ol>
        </div>
      </section>

      <section className="section wrap">
        <div className="section__head">
          <div><p className="kicker">Prueba antes de comprar</p><h2>Decants más pedidos</h2></div>
          <Link href="/catalogo/decants-arabes" className="link-arrow">Ver decants</Link>
        </div>
        <ProductGrid products={topDecants} />
      </section>

      {/* Lo que el cliente vio en otras visitas (si vio algo) */}
      <div className="wrap"><RecentlyViewed ids={seen} /></div>

      <Testimonials items={testimonials} />

      <CustomerPhotos data={customers} />

      {/* Video de TikTok + texto (/admin → Sitio web → Video de preparación) */}
      <Preparation data={preparation} />
    </div>
  )
}
