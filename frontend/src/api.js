const baseUrl = import.meta.env.VITE_API_URL?.replace(/\/$/, '')

export class ApiError extends Error {
  constructor(message, status = 0, code = '') {
    super(message)
    this.status = status
    this.code = code
  }
}

export async function api(path, { token, body, download = false, ...options } = {}) {
  if (!baseUrl) throw new ApiError('L’adresse du serveur n’est pas configurée.')

  const headers = { Accept: 'application/json' }
  if (token) headers.Authorization = `Bearer ${token}`
  if (body && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json'
    body = JSON.stringify(body)
  }

  let response
  try {
    response = await fetch(`${baseUrl}${path}`, { ...options, headers, body })
  } catch (error) {
    if (error.name === 'AbortError') throw error
    throw new ApiError('Impossible de joindre le serveur. Réessaie dans quelques instants.')
  }

  if (!response.ok) {
    const data = await response.json().catch(() => null)
    const messages = data?.errors ? Object.values(data.errors).flat().join(' ') : data?.message
    throw new ApiError(messages || 'La demande a échoué. Réessaie plus tard.', response.status, data?.code)
  }
  if (response.status === 204) return null
  if (download) return response
  return response.json()
}

export async function downloadDocument(document, token, prefix = '/documents') {
  const response = await api(`${prefix}/${document.id}/download`, { token, download: true })
  const blob = await response.blob()
  let filename = document.original_name
  const disposition = response.headers.get('Content-Disposition') || ''
  const encoded = disposition.match(/filename\*=UTF-8''([^;]+)/i)
  const plain = disposition.match(/filename="([^"]+)"/i)
  try {
    filename = encoded ? decodeURIComponent(encoded[1]) : plain?.[1] || filename
  } catch {
    // Le nom d'origine reste disponible si l'en-tête est mal encodé.
  }
  const url = URL.createObjectURL(blob)
  const link = window.document.createElement('a')
  link.href = url
  link.download = filename
  window.document.body.append(link)
  link.click()
  link.remove()
  // Laisser au navigateur le temps de démarrer le téléchargement.
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
