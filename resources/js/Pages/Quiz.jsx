import { useEffect, useRef, useState } from 'react'
import { Head, Link, router } from '@inertiajs/react'
import ProductCard from '../components/ProductCard'
import GoldDust from '../components/fx/GoldDust'
import { WhatsIcon } from '../components/Icons'
import { api } from '../lib/api'
import { gsap, useGSAP, prefersMotion } from '../lib/gsap'
import { celebrate } from '../lib/spritz'

/**
 * Test "Encuentra tu perfume ideal": 5 preguntas → 3 perfumes recomendados.
 * Las preguntas vienen de App\Services\PerfumeQuiz; cada test se guarda (sin datos personales)
 * para las estadísticas del panel (/admin → Ventas → Estadísticas del test).
 */
export default function Quiz({ questions }) {
  const [step, setStep] = useState(0)
  const [dir, setDir] = useState(1) // 1 = avanzar, -1 = volver (para la animación)
  const [answers, setAnswers] = useState({ aromas: [] })
  const [phase, setPhase] = useState('questions') // questions | loading | results | error
  const [result, setResult] = useState(null)
  const stage = useRef(null)

  const q = questions[step]
  const total = questions.length
  const progress = phase === 'results' ? 100 : Math.round((step / total) * 100)

  // Cada pregunta entra deslizándose (hacia la izquierda al avanzar, a la derecha al volver)
  useGSAP(() => {
    if (!prefersMotion() || !stage.current) return
    gsap.from(stage.current.children, { autoAlpha: 0, x: 36 * dir, duration: 0.5, ease: 'power3.out', stagger: 0.05, clearProps: 'all' })
  }, { scope: stage, dependencies: [step, phase] })

  const go = (next) => {
    setDir(next > step ? 1 : -1)
    setStep(next)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  const submit = async (final) => {
    setPhase('loading')
    try {
      // Una pequeña espera para que se lea "Buscando tu esencia…"
      const [res] = await Promise.all([api.quiz(final), new Promise((r) => setTimeout(r, 900))])
      setResult(res)
      setDir(1)
      setPhase('results')
    } catch {
      setPhase('error')
    }
  }

  const choose = (value) => {
    if (q.multiple) {
      setAnswers((a) => {
        const list = a[q.key] || []
        const next = list.includes(value) ? list.filter((v) => v !== value) : list.length < q.max ? [...list, value] : [...list.slice(1), value]
        return { ...a, [q.key]: next }
      })
      return
    }
    const next = { ...answers, [q.key]: value }
    setAnswers(next)
    // Avanza solo, después de un instante (se alcanza a ver la opción marcada)
    setTimeout(() => (step + 1 < total ? go(step + 1) : submit(next)), 260)
  }

  const restart = () => {
    setAnswers({ aromas: [] })
    setResult(null)
    setPhase('questions')
    setDir(-1)
    setStep(0)
  }

  const selected = (value) => (q?.multiple ? (answers[q.key] || []).includes(value) : answers[q?.key] === value)
  const canContinue = q?.multiple && (answers[q.key] || []).length > 0

  return (
    <div className="quiz-page">
      <Head title="Encuentra tu perfume ideal" />
      <section className={`quiz ${phase === 'results' ? 'quiz--results' : ''}`}>
        <GoldDust density={0.55} />
        <div className="wrap quiz__inner">
          <div className="quiz__top">
            <p className="kicker shine-text">Encuentra tu perfume ideal</p>
            <div className="quiz__progress" role="progressbar" aria-valuenow={progress} aria-valuemin={0} aria-valuemax={100}>
              <span style={{ width: `${progress}%` }} />
            </div>
            {phase === 'questions' && <p className="quiz__count">Pregunta {step + 1} de {total}</p>}
          </div>

          <div className="quiz__stage" ref={stage} key={`${phase}-${step}`}>
            {phase === 'questions' && (
              <>
                <h1 className="quiz__title">{q.title}</h1>
                {q.subtitle && <p className="quiz__subtitle">{q.subtitle}</p>}
                <div className={`quiz__options quiz__options--${q.options.length}`}>
                  {q.options.map((o) => (
                    <button key={o.value} type="button" className={`quiz__opt ${selected(o.value) ? 'is-on' : ''}`} aria-pressed={selected(o.value)} onClick={() => choose(o.value)}>
                      <strong>{o.label}</strong>
                      <span>{o.hint}</span>
                      {q.multiple && <i className="quiz__check" aria-hidden="true" />}
                    </button>
                  ))}
                </div>
                <div className="quiz__nav">
                  {step > 0 ? <button type="button" className="quiz__back" onClick={() => go(step - 1)}>← Volver</button> : <span />}
                  {q.multiple && (
                    <button type="button" className="btn btn--light" disabled={!canContinue} onClick={() => (step + 1 < total ? go(step + 1) : submit(answers))}>
                      Continuar
                    </button>
                  )}
                </div>
              </>
            )}

            {phase === 'loading' && (
              <div className="quiz__loading" role="status">
                <span className="quiz__drop" aria-hidden="true" />
                <p>Buscando tu esencia…</p>
              </div>
            )}

            {phase === 'error' && (
              <div className="quiz__loading">
                <p>No pudimos buscar tus perfumes. Revisa tu conexión e inténtalo otra vez.</p>
                <button className="btn btn--light" onClick={() => submit(answers)}>Reintentar</button>
              </div>
            )}

            {phase === 'results' && result && <Results result={result} onRestart={restart} />}
          </div>
        </div>
      </section>
    </div>
  )
}

function Results({ result, onRestart }) {
  const root = useRef(null)
  const tracked = useRef({})
  const track = (type) => {
    if (tracked.current[type]) return
    tracked.current[type] = true
    api.quizEvent(result.token, type)
  }

  // Los porcentajes suben contando y sale una lluvia dorada (como "CountUp" de React Bits)
  useEffect(() => {
    const t = setTimeout(() => celebrate(root.current?.querySelector('.quiz__title'), { count: 34, delay: 0 }), 250)
    return () => clearTimeout(t)
  }, [])

  useGSAP(() => {
    if (!prefersMotion()) return
    root.current.querySelectorAll('[data-count]').forEach((el) => {
      const counter = { n: 0 }
      gsap.to(counter, { n: +el.dataset.count, duration: 1.4, delay: 0.5, ease: 'power2.out', onUpdate: () => { el.textContent = Math.round(counter.n) } })
    })
    gsap.from(root.current.querySelectorAll('.quiz__result'), { autoAlpha: 0, y: 40, duration: 0.8, ease: 'power3.out', stagger: 0.12, delay: 0.2, clearProps: 'all' })
  }, { scope: root })

  // "Añadir" dentro de una tarjeta = añadió al carrito (para las estadísticas)
  const onCardClick = (e) => {
    if (e.target.closest('.card__foot .btn:not(.btn--ghost)')) track('add')
  }

  return (
    <div className="quiz__results" ref={root}>
      <h1 className="quiz__title">Tu esencia ideal</h1>
      <p className="quiz__summary">{result.summary}</p>

      <div className="quiz__grid" onClickCapture={onCardClick}>
        {result.results.map((r, i) => (
          <div key={r.product.id} className="quiz__result">
            <div className="quiz__match">
              <span className="quiz__rank">#{i + 1}</span>
              <strong><span data-count={r.match}>{r.match}</span>% para ti</strong>
            </div>
            <p className="quiz__reason">{r.reason}</p>
            <ProductCard product={r.product} />
          </div>
        ))}
      </div>

      <div className="quiz__actions">
        {result.combo_url && (
          <button type="button" className="btn btn--light" onClick={() => { track('combo'); router.visit(result.combo_url) }}>
            Pruébalos en un combo libre
          </button>
        )}
        <a className="btn btn--wa" href={result.whatsapp_url} target="_blank" rel="noopener noreferrer" onClick={() => track('whatsapp')}>
          <WhatsIcon /> Pedir consejo por WhatsApp
        </a>
        <button type="button" className="quiz__back" onClick={onRestart}>Volver a empezar</button>
      </div>
      {result.combo_url && <p className="quiz__note">En el combo libre los decants llevan descuento según cuántos elijas.</p>}
      <p className="quiz__note"><Link href="/catalogo">O mira todo el catálogo →</Link></p>
    </div>
  )
}
