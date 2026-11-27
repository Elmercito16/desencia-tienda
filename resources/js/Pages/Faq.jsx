import { Head } from '@inertiajs/react'
import { WhatsIcon } from '../components/Icons'
import { useTienda, whatsappLink } from '../lib/utils'
import GoldDust from '../components/fx/GoldDust'

/** Preguntas frecuentes (se editan en /admin → Sitio web → Preguntas frecuentes) */
export default function Faq({ groups }) {
  const { whatsapp, nombre } = useTienda()

  // Datos estructurados para que Google pueda mostrar las preguntas en sus resultados
  const schema = {
    '@context': 'https://schema.org',
    '@type': 'FAQPage',
    mainEntity: groups.flatMap((g) => g.items.map((f) => ({
      '@type': 'Question',
      name: f.question,
      acceptedAnswer: { '@type': 'Answer', text: f.answer },
    }))),
  }

  return (
    <div className="wrap page faq">
      <Head title="Preguntas frecuentes">
        <meta head-key="description" name="description" content="Qué es un decant, cómo funciona el envío por Shalom, cómo pagar y por qué nuestros perfumes son originales." />
      </Head>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(schema).replace(/</g, '\\u003c') }} />

      <p className="kicker">Ayuda</p>
      <h1>Preguntas frecuentes</h1>
      <p className="page__lead">Todo sobre nuestros decants, los envíos por Shalom y cómo comprar en {nombre}.</p>

      {groups.length > 1 && (
        <nav className="faq__nav" aria-label="Temas">
          {groups.map((g) => <a key={g.key} href={`#${g.key}`} className="chip">{g.title}</a>)}
        </nav>
      )}

      {groups.map((g) => (
        <section key={g.key} id={g.key} className="faq__group">
          <h2>{g.title}</h2>
          {g.items.map((f) => (
            <details key={f.id} className="faq__item">
              <summary>{f.question}</summary>
              <div className="faq__answer">{f.answer}</div>
            </details>
          ))}
        </section>
      ))}

      <div className="faq__cta">
        <GoldDust density={0.3} />
        <div>
          <h3>¿No encontraste tu respuesta?</h3>
          <p>Escríbenos y te ayudamos a elegir tu perfume o con tu pedido.</p>
        </div>
        <a className="btn btn--wa" href={whatsappLink(whatsapp, `Hola ${nombre}, tengo una consulta`)} target="_blank" rel="noreferrer">
          <WhatsIcon /> Escríbenos por WhatsApp
        </a>
      </div>
    </div>
  )
}
