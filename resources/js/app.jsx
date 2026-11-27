import { createInertiaApp } from '@inertiajs/react'
import StoreLayout from './Layouts/StoreLayout'
import '../css/app.css'

const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true })

createInertiaApp({
  // Busca el componente en resources/js/Pages (por ejemplo "Home" → Pages/Home.jsx)
  resolve: (name) => {
    const page = pages[`./Pages/${name}.jsx`]
    if (!page) throw new Error(`No existe la página ${name}`)
    return page
  },
  // Layout persistente: el carrito y el menú no se reinician al cambiar de página
  layout: () => StoreLayout,
  title: (title) => (title ? `${title} · D’esencia` : 'D’esencia · Perfumes y decants originales'),
  progress: { color: '#a8803f' },
})
