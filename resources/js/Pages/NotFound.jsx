import { Head, Link } from '@inertiajs/react'

export default function NotFound() {
  return (
    <div className="wrap page page--center">
      <Head title="Página no encontrada" />
      <h1>No encontramos esta página</h1>
      <p className="page__lead">Puede que el producto ya no esté disponible.</p>
      <Link href="/catalogo" className="btn">Ir al catálogo</Link>
    </div>
  )
}
