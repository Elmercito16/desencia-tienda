// Peticiones JSON a la API del mismo proyecto (buscador, cotización del carrito y pedidos)
async function request(path, options = {}) {
  const res = await fetch('/api' + path, {
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...options,
  })
  if (res.status === 204) return {}
  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    const err = new Error(data.message || 'Error de conexión')
    err.status = res.status
    err.errors = data.errors || {}
    throw err
  }
  return data
}

const qs = (params = {}) => {
  const s = new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null && v !== false)).toString()
  return s ? `?${s}` : ''
}

export const api = {
  products: (params) => request('/products' + qs(params)),
  quote: (payload) => request('/cart/quote', { method: 'POST', body: JSON.stringify(payload) }),
  createOrder: (payload) => request('/orders', { method: 'POST', body: JSON.stringify(payload) }),
  createComplaint: (payload) => request('/complaints', { method: 'POST', body: JSON.stringify(payload) }),
  createStockAlert: (payload) => request('/stock-alerts', { method: 'POST', body: JSON.stringify(payload) }),
  cartSuggestions: (payload) => request('/cart/suggestions', { method: 'POST', body: JSON.stringify(payload) }),
  quiz: (answers) => request('/quiz', { method: 'POST', body: JSON.stringify(answers) }),
  // Lo que hizo después del test (para las estadísticas). Si falla no importa.
  quizEvent: (token, type) => request(`/quiz/${token}/event`, { method: 'POST', body: JSON.stringify({ type }), keepalive: true }).catch(() => {}),
}
