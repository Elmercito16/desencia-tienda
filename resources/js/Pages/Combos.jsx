import { useEffect, useMemo, useRef, useState } from 'react'
import { Head, Link } from '@inertiajs/react'
import { useCart } from '../context/CartContext'
import ProductImage from '../components/ProductImage'
import ComboCards from '../components/ComboCards'
import { CloseIcon } from '../components/Icons'
import { GENDER, money } from '../lib/utils'
import { spritz } from '../lib/spritz'

function Builder({ combo, options }) {
  const { addCombo } = useCart()
  const [picks, setPicks] = useState([])
  const [tab, setTab] = useState('')
  const [gender, setGender] = useState('')
  const [q, setQ] = useState('')
  const ref = useRef(null)

  useEffect(() => { ref.current?.scrollIntoView({ behavior: 'smooth', block: 'start' }) }, [])

  const priceAt = (p) => p.variants.find((v) => v.size_ml === combo.size_ml)
  const visible = useMemo(() => options.filter((p) =>
    (!tab || p.category.slug === tab) &&
    (!gender || p.gender === gender || p.gender === 'unisex') &&
    (!q || `${p.brand} ${p.name} ${p.notes}`.toLowerCase().includes(q.toLowerCase()))
  ), [options, tab, gender, q])

  const full = picks.length >= combo.decant_count
  const regular = picks.reduce((s, p) => s + (priceAt(p)?.price || 0), 0)
  const add = (p) => !full && setPicks((x) => [...x, p])
  const removeAt = (i) => setPicks((x) => x.filter((_, k) => k !== i))
  const countOf = (id) => picks.filter((p) => p.id === id).length

  const tabs = combo.category_slugs.length > 1
    ? [['', 'Todos'], ['decants-arabes', 'Árabes'], ['decants-disenador', 'Diseñador']]
    : null

  return (
    <div className="builder" ref={ref}>
      <div className="builder__main">
        <div className="filters">
          {tabs && <div className="seg">{tabs.map(([v, l]) => <button key={v} className={tab === v ? 'is-active' : ''} onClick={() => setTab(v)}>{l}</button>)}</div>}
          <div className="seg">{[['', 'Todos'], ['hombre', 'Hombre'], ['mujer', 'Mujer']].map(([v, l]) => <button key={v} className={gender === v ? 'is-active' : ''} onClick={() => setGender(v)}>{l}</button>)}</div>
          <input className="input" placeholder="Buscar decant…" value={q} onChange={(e) => setQ(e.target.value)} />
        </div>

        <div className="pick-grid">
          {visible.map((p) => {
            const n = countOf(p.id)
            return (
              <button key={p.id} className={`pick ${n ? 'is-picked' : ''}`} onClick={() => add(p)} disabled={full && !n}>
                {n > 0 && <span className="pick__count">×{n}</span>}
                <ProductImage product={p} className="pick__img" />
                <span className="pick__brand">{p.brand}</span>
                <span className="pick__name">{p.name}</span>
                <span className="pick__meta">{GENDER[p.gender]} · {p.family}</span>
                <span className="pick__add">{full ? (n ? 'En tu combo' : 'Combo completo') : '+ Agregar'}</span>
              </button>
            )
          })}
          {visible.length === 0 && <p className="empty">No hay decants con esos filtros.</p>}
        </div>
      </div>

      <aside className="tray">
        <p className="kicker">Tu combo</p>
        <h3>{combo.name}</h3>
        <p className="muted">{combo.decant_count} decants de {combo.size_ml} ml</p>
        <div className="tray__progress"><span style={{ width: `${(picks.length / combo.decant_count) * 100}%` }} /></div>
        <p className="tray__count">{picks.length} de {combo.decant_count} elegidos</p>

        <ol className="slots">
          {Array.from({ length: combo.decant_count }, (_, i) => {
            const p = picks[i]
            return (
              <li key={i} className={`slot ${p ? 'is-filled' : ''}`}>
                {p ? (
                  <>
                    <ProductImage product={p} className="slot__img" />
                    <span><small>{p.brand}</small>{p.name}</span>
                    <button className="icon-btn" onClick={() => removeAt(i)} aria-label={`Quitar ${p.name}`}><CloseIcon /></button>
                  </>
                ) : (
                  <span className="slot__empty">Decant {i + 1}</span>
                )}
              </li>
            )
          })}
        </ol>

        <div className="tray__total">
          {full && regular > combo.price && <p className="tray__save">Por separado: <s>{money(regular)}</s> · Ahorras {money(regular - combo.price)}</p>}
          <div><span>Precio del combo</span><strong>{money(combo.price)}</strong></div>
        </div>
        <button className="btn btn--block" disabled={!full} onClick={(e) => { spritz(e, { count: 26 }); addCombo(combo, picks); setPicks([]) }}>
          {full ? 'Agregar combo al carrito' : `Elige ${combo.decant_count - picks.length} más`}
        </button>
        {picks.length > 0 && <button className="btn btn--ghost btn--block" onClick={() => setPicks([])}>Vaciar selección</button>}
      </aside>
    </div>
  )
}

/* ---------- Combo libre: el cliente elige perfume y tamaño; descuento según la cantidad ---------- */

const round2 = (n) => Math.round(n * 100) / 100
const pctLabel = (n) => `${Number(n)} %`

/** Descuento que corresponde a una cantidad de decants (el escalón más alto alcanzado) */
const percentFor = (count, tiers) => tiers.reduce((pct, t) => (count >= t.desde ? t.porcentaje : pct), 0)

/** Mismo cálculo que el servidor: el menor entre el precio con descuento del combo y el de oferta */
const itemPrice = (variant, pct) => round2(Math.min(variant.final_price, variant.price * (1 - pct / 100)))

function LibreCard({ libre, active }) {
  const best = libre.descuentos.length ? Math.max(...libre.descuentos.map((t) => t.porcentaje)) : 0
  return (
    <Link
      href="/arma-tu-combo/libre"
      preserveScroll
      className={`combo-card combo-card--libre ${libre.imagen_url ? 'has-image' : ''} ${active ? 'is-active' : ''}`}
    >
      <span className="badge">Nuevo</span>
      {libre.imagen_url && <img className="combo-card__image" src={libre.imagen_url} alt="Combo libre de decants" loading="lazy" />}
      <div className="combo-card__body">
        {!libre.imagen_url && <div className="combo-card__vials">{[34, 46, 28, 46, 34].map((h, k) => <i key={k} style={{ height: h }} />)}</div>}
        <h3>Crea tu combo libre</h3>
        <p>Elige de {libre.minimo} a {libre.maximo} decants árabes o de diseñador, en 3, 5 o 10 ml, y mézclalos como quieras.</p>
        {best > 0 && <strong className="combo-card__price">Hasta −{pctLabel(best)}</strong>}
        <span className="combo-card__cta">{active ? 'Seleccionado' : 'Armar mi combo libre'}</span>
      </div>
    </Link>
  )
}

/**
 * Decants que llegan elegidos desde el test de perfumes (?decants=12,15,20):
 * se agrega cada uno en 5 ml (o en el tamaño con stock más cercano).
 */
function initialPicks(options, maximo) {
  if (typeof window === 'undefined') return []
  const ids = (new URLSearchParams(window.location.search).get('decants') || '').split(',').map(Number).filter(Boolean)
  const picks = []
  for (const id of ids) {
    const product = options.find((p) => p.id === id)
    const sizes = product?.variants.filter((v) => v.in_stock) || []
    const variant = sizes.find((v) => v.size_ml === 5) || sizes.sort((a, b) => Math.abs(a.size_ml - 5) - Math.abs(b.size_ml - 5))[0]
    if (variant && picks.length < maximo) picks.push({ product, variant })
  }
  return picks
}

function LibreBuilder({ libre, options }) {
  const { addCustom } = useCart()
  const [picks, setPicks] = useState(() => initialPicks(options, libre.maximo)) // [{ product, variant }]
  const [origin, setOrigin] = useState('')
  const [gender, setGender] = useState('')
  const [q, setQ] = useState('')
  const ref = useRef(null)

  useEffect(() => { ref.current?.scrollIntoView({ behavior: 'smooth', block: 'start' }) }, [])

  const visible = useMemo(() => options.filter((p) =>
    (!origin || p.category?.origin === origin) &&
    (!gender || p.gender === gender || p.gender === 'unisex') &&
    (!q || `${p.brand} ${p.name} ${p.notes}`.toLowerCase().includes(q.toLowerCase()))
  ), [options, origin, gender, q])

  const count = picks.length
  const full = count >= libre.maximo
  const ready = count >= libre.minimo
  const pct = percentFor(count, libre.descuentos)
  const regular = round2(picks.reduce((s, p) => s + p.variant.final_price, 0))
  const total = round2(picks.reduce((s, p) => s + itemPrice(p.variant, pct), 0))
  const next = libre.descuentos.find((t) => t.desde > count && t.porcentaje > pct)

  const timesOf = (variantId) => picks.filter((p) => p.variant.id === variantId).length
  const countOfProduct = (productId) => picks.filter((p) => p.product.id === productId).length
  const add = (product, variant) => {
    if (full || timesOf(variant.id) >= variant.stock) return
    setPicks((x) => [...x, { product, variant }])
  }
  const removeAt = (i) => setPicks((x) => x.filter((_, k) => k !== i))

  return (
    <div className="builder" ref={ref}>
      <div className="builder__main">
        <div className="filters">
          <div className="seg">{[['', 'Todos'], ['arabe', 'Árabes'], ['disenador', 'Diseñador']].map(([v, l]) => <button key={v} className={origin === v ? 'is-active' : ''} onClick={() => setOrigin(v)}>{l}</button>)}</div>
          <div className="seg">{[['', 'Todos'], ['hombre', 'Hombre'], ['mujer', 'Mujer']].map(([v, l]) => <button key={v} className={gender === v ? 'is-active' : ''} onClick={() => setGender(v)}>{l}</button>)}</div>
          <input className="input" placeholder="Buscar decant…" value={q} onChange={(e) => setQ(e.target.value)} />
        </div>

        <div className="pick-grid">
          {visible.map((p) => {
            const n = countOfProduct(p.id)
            const sizes = p.variants.filter((v) => v.in_stock)
            return (
              <div key={p.id} className={`pick ${n ? 'is-picked' : ''}`}>
                {n > 0 && <span className="pick__count">×{n}</span>}
                <ProductImage product={p} className="pick__img" />
                <span className="pick__brand">{p.brand}</span>
                <span className="pick__name">{p.name}</span>
                <span className="pick__meta">{GENDER[p.gender]} · {p.category?.origin === 'arabe' ? 'Árabe' : 'Diseñador'}</span>
                <div className="pick__sizes">
                  {sizes.map((v) => {
                    const disabled = full || timesOf(v.id) >= v.stock
                    return (
                      <button key={v.id} type="button" className="size-btn" disabled={disabled} onClick={() => add(p, v)} aria-label={`Agregar ${p.name} ${v.size_ml} ml`}>
                        <span>{v.size_ml} ml</span>
                        <small>{money(v.final_price)}</small>
                      </button>
                    )
                  })}
                </div>
              </div>
            )
          })}
          {visible.length === 0 && <p className="empty">No hay decants con esos filtros.</p>}
        </div>
      </div>

      <aside className="tray">
        <p className="kicker">Tu combo libre</p>
        <h3>{count} {count === 1 ? 'decant' : 'decants'}</h3>
        <p className="muted">Elige de {libre.minimo} a {libre.maximo}. Mezcla tamaños y casas.</p>

        <ul className="tiers">
          {libre.descuentos.map((t) => (
            <li key={t.desde} className={pct === t.porcentaje && count >= t.desde ? 'is-active' : count >= t.desde ? 'is-done' : ''}>
              <strong>−{pctLabel(t.porcentaje)}</strong><span>{t.desde}+</span>
            </li>
          ))}
        </ul>
        <p className="tray__count">
          {!ready
            ? `Agrega ${libre.minimo - count} más para armar tu combo`
            : next
              ? `Agrega ${next.desde - count} más y tu descuento sube a ${pctLabel(next.porcentaje)}`
              : full ? 'Combo completo' : `Tienes el máximo descuento: −${pctLabel(pct)}`}
        </p>

        <ol className="slots">
          {picks.map(({ product: p, variant: v }, i) => (
            <li key={i} className="slot is-filled">
              <ProductImage product={p} className="slot__img" />
              <span><small>{p.brand} · {v.size_ml} ml</small>{p.name}</span>
              <span className="slot__price">
                {itemPrice(v, pct) < v.final_price && <s>{money(v.final_price)}</s>}
                {money(itemPrice(v, pct))}
              </span>
              <button className="icon-btn" onClick={() => removeAt(i)} aria-label={`Quitar ${p.name}`}><CloseIcon /></button>
            </li>
          ))}
          {count === 0 && <li className="slot"><span className="slot__empty">Toca un tamaño (3, 5 o 10 ml) para agregar un decant</span></li>}
        </ol>

        <div className="tray__total">
          {count > 0 && total < regular && <p className="tray__save">Por separado: <s>{money(regular)}</s> · Ahorras {money(regular - total)}</p>}
          <div><span>Total del combo</span><strong>{money(total)}</strong></div>
        </div>
        <button className="btn btn--block" disabled={!ready} onClick={(e) => { spritz(e, { count: 26 }); addCustom(picks, total); setPicks([]) }}>
          {ready ? 'Agregar combo al carrito' : `Elige ${libre.minimo - count} más`}
        </button>
        {count > 0 && <button className="btn btn--ghost btn--block" onClick={() => setPicks([])}>Vaciar selección</button>}
      </aside>
    </div>
  )
}

export default function Combos({ combos, combo, libre, mode, options }) {
  const title = mode === 'libre' ? 'Arma tu combo · Combo libre' : combo ? `Arma tu combo · ${combo.name}` : 'Arma tu combo decant'
  return (
    <div className="wrap page">
      <Head title={title} />
      <header className="page__head">
        <p className="kicker">Arma tu combo decant</p>
        <h1>Crea tu set de fragancias</h1>
        <p className="page__lead">1. Elige un combo · 2. Selecciona tus decants (puedes repetir) · 3. Agrégalo al carrito.</p>
      </header>
      {libre && (
        <div className="combo-cards combo-cards--libre">
          <LibreCard libre={libre} active={mode === 'libre'} />
        </div>
      )}
      {combos.length > 0 && <h2 className="combos__sub">{libre ? 'O elige un combo de precio fijo' : 'Combos'}</h2>}
      <ComboCards combos={combos} active={combo?.slug} />
      {mode === 'libre' && <LibreBuilder libre={libre} options={options} />}
      {mode === 'fijo' && <Builder key={combo.slug} combo={combo} options={options} />}
      {!mode && <p className="hint">Selecciona un combo para empezar a elegir tus decants.</p>}
    </div>
  )
}
