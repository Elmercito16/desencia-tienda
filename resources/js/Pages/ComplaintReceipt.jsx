import { Head, Link } from '@inertiajs/react'
import { BookIcon } from '../components/Icons'
import { money } from '../lib/utils'

function Row({ label, children }) {
  if (children === null || children === undefined || children === '') return null
  return <div><dt>{label}</dt><dd>{children}</dd></div>
}

/** Constancia de la hoja de reclamación (se puede imprimir o guardar como PDF) */
export default function ComplaintReceipt({ complaint: c, negocio }) {
  const tipo = c.type_label.toLowerCase()

  return (
    <div className="wrap page lr lr--receipt">
      <Head title={`Hoja de reclamación ${c.number}`}>
        <meta head-key="robots" name="robots" content="noindex" />
      </Head>

      <div className="lr__done no-print">
        <p className="kicker">{c.type_label} registrado</p>
        <h1>Recibimos tu {tipo}</h1>
        <p className="page__lead">
          Tu hoja N.º <strong>{c.number}</strong> quedó registrada y te enviamos una copia a <strong>{c.email}</strong>.
          Te responderemos por {c.response_channel.toLowerCase()} a más tardar el <strong>{c.due_at}</strong>.
        </p>
        <div className="lr__actions">
          <button type="button" className="btn" onClick={() => window.print()}>Imprimir o guardar en PDF</button>
          <Link href="/" className="link-arrow">Volver a la tienda</Link>
        </div>
      </div>

      <article className="lr__sheet">
        <header className="lr__head">
          <BookIcon />
          <div>
            <p className="kicker">Libro de Reclamaciones</p>
            <h2>Hoja de reclamación N.º {c.number}</h2>
            <p className="muted">Fecha: {c.created_at} · Estado: {c.status_label}</p>
          </div>
        </header>

        <dl className="lr__dl">
          <Row label="Proveedor">{negocio.razon_social}</Row>
          <Row label="RUC">{negocio.ruc || '—'}</Row>
          {negocio.direccion && <Row label="Dirección">{negocio.direccion}</Row>}
        </dl>

        <h3>1. Consumidor reclamante</h3>
        <dl className="lr__dl">
          <Row label="Nombre">{c.name}</Row>
          <Row label="Documento">{c.document}</Row>
          <Row label="Domicilio">{c.address}</Row>
          <Row label="Teléfono">{c.phone}</Row>
          <Row label="Correo">{c.email}</Row>
          {c.is_minor && <Row label="Padre, madre o apoderado">{c.guardian_name}</Row>}
        </dl>

        <h3>2. Bien contratado</h3>
        <dl className="lr__dl">
          <Row label="Tipo">{c.item_type}</Row>
          <Row label="N.º de pedido">{c.order_code}</Row>
          <Row label="Monto reclamado">{c.amount !== null ? money(c.amount) : '—'}</Row>
          <Row label="Descripción">{c.item_description}</Row>
        </dl>

        <h3>3. Detalle de la {tipo}</h3>
        <dl className="lr__dl lr__dl--block">
          <Row label="Tipo">{c.type_label}</Row>
          <Row label="Detalle">{c.detail}</Row>
          <Row label="Pedido del consumidor">{c.request}</Row>
          <Row label="Respuesta por">{c.response_channel}</Row>
        </dl>

        <h3>4. Observaciones y acciones adoptadas por el proveedor</h3>
        {c.response
          ? <dl className="lr__dl lr__dl--block"><Row label="Fecha de respuesta">{c.responded_at}</Row><Row label="Respuesta">{c.response}</Row></dl>
          : <p className="muted">Pendiente. Plazo de respuesta: hasta el {c.due_at}.</p>}

        <div className="lr__notes">
          <p>* La formulación del reclamo no impide acudir a otras vías de solución de controversias ni es requisito previo para interponer una denuncia ante el Indecopi.</p>
          <p>* El proveedor deberá dar respuesta al reclamo o queja en un plazo no mayor a quince (15) días hábiles improrrogables.</p>
        </div>
      </article>
    </div>
  )
}
