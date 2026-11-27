import { Head } from '@inertiajs/react'

/** Política de privacidad y Términos y condiciones (el texto se edita en /admin → Sitio web → Datos legales) */
export default function Legal({ title, html, negocio }) {
  return (
    <div className="wrap page legal">
      <Head title={title} />
      <p className="kicker">{negocio.razon_social}{negocio.ruc && ` · RUC ${negocio.ruc}`}</p>
      <h1>{title}</h1>
      {/* El HTML viene del panel de administración (solo lo editan los administradores) */}
      <div className="legal__body" dangerouslySetInnerHTML={{ __html: html }} />
    </div>
  )
}
