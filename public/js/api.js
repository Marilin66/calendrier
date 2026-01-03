// wrapper JS pour appels API
// Modifie API_BASE si ton backend est ailleurs.
const API_BASE = 'http://127.0.0.1:8000/api'

async function handleJsonResponse(resp) {
  const text = await resp.text()
  try {
    return { ok: resp.ok, data: JSON.parse(text) }
  } catch {
    return { ok: resp.ok, data: text }
  }
}

async function adminFetch(path, options = {}) {
  const token = localStorage.getItem('admin_token')
  const headers = Object.assign({ 'Content-Type': 'application/json' }, options.headers || {})
  if (token) headers['Authorization'] = `Bearer ${token}`
  const resp = await fetch(API_BASE + path, Object.assign({}, options, { headers }))
  return handleJsonResponse(resp)
}

async function publicFetch(path, options = {}) {
  const headers = Object.assign({ 'Content-Type': 'application/json' }, options.headers || {})
  const resp = await fetch(API_BASE + path, Object.assign({}, options, { headers }))
  return handleJsonResponse(resp)
}

// export for other modules (when used as script tag, attach to window)
window.API = {
  adminFetch,
  publicFetch,
  API_BASE
}