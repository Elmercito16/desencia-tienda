import { Link, usePage } from '@inertiajs/react'
import { BookIcon, WhatsIcon } from './Icons'
import { useTienda, whatsappLink } from '../lib/utils'
import GoldDust from './fx/GoldDust'

export default function Footer() {
  const { whatsapp, nombre } = useTienda()
  const negocio = usePage().props.negocio || {}
  return (
    <>
      <footer className="footer">
        <GoldDust density={0.45} />
        <div className="wrap footer__grid">
          <div>
            <Link href="/" className="footer__logo" aria-label="D'esencia, ir al inicio">
              <img src="/img/logo-dorado.png?v=2" alt="D'esencia" width="406" height="349" />
            </Link>
            <p className="footer__claim">Perfumes originales y decants preparados a mano, para que encuentres tu esencia sin comprar a ciegas.</p>
          </div>
          <div>
            <h4>Catálogo</h4>
            <Link href="/catalogo/perfumes-disenador">Perfumes de Diseñador</Link>
            <Link href="/catalogo/perfumes-arabes">Perfumes Árabes</Link>
            <Link href="/catalogo/decants-arabes">Decants Árabes</Link>
            <Link href="/catalogo/decants-disenador">Decants Diseñador</Link>
          </div>
          <div>
            <h4>Tienda</h4>
            <Link href="/promociones">Promociones</Link>
            <Link href="/arma-tu-combo">Arma tu combo</Link>
            <Link href="/preguntas-frecuentes">Preguntas frecuentes</Link>
            <a href={whatsappLink(whatsapp, 'Hola, tengo una consulta')} target="_blank" rel="noreferrer">Atención por WhatsApp</a>
          </div>
          <div>
            <h4>Pagos y envíos</h4>
            <p>Yape · Transferencia BCP</p>
            <p>Envíos por agencia Shalom a todo el Perú.</p>
            <Link href="/preguntas-frecuentes#envios">¿Cómo funciona el envío?</Link>
            {/* Aviso obligatorio del Libro de Reclamaciones virtual */}
            <Link href="/libro-de-reclamaciones" className="footer__book"><BookIcon size={30} /> Libro de Reclamaciones</Link>
          </div>
        </div>
        <div className="wrap footer__legal">
          <p>
            © {new Date().getFullYear()} {negocio.razon_social || nombre}
            {negocio.ruc && ` · RUC ${negocio.ruc}`}
            {negocio.direccion && ` · ${negocio.direccion}`}
          </p>
          <nav className="footer__legal-links" aria-label="Información legal">
            <Link href="/terminos-y-condiciones">Términos y condiciones</Link>
            <Link href="/politica-de-privacidad">Política de privacidad</Link>
            <Link href="/libro-de-reclamaciones">Libro de Reclamaciones</Link>
          </nav>
        </div>
      </footer>
      <a className="wa-float" href={whatsappLink(whatsapp, `Hola ${nombre}, quiero hacer una consulta`)} target="_blank" rel="noreferrer" aria-label="Escríbenos por WhatsApp">
        <WhatsIcon />
      </a>
    </>
  )
}
