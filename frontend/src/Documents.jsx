import { useEffect, useState } from 'react'
import { api, downloadDocument } from './api.js'

export default function Documents({ token, onSessionError }) {
  const [documents, setDocuments] = useState([])
  const [meta, setMeta] = useState(null)
  const [page, setPage] = useState(1)
  const [revision, setRevision] = useState(0)
  const [loading, setLoading] = useState(true)
  const [uploading, setUploading] = useState(false)
  const [downloading, setDownloading] = useState(null)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  useEffect(() => {
    const controller = new AbortController()
    async function load() {
      setLoading(true)
      setError('')
      try {
        const result = await api(`/documents?page=${page}`, { token, signal: controller.signal })
        setDocuments(result.data)
        setMeta(result.meta)
      } catch (error) {
        if (error.name !== 'AbortError') {
          setError(error.message)
          onSessionError(error)
        }
      } finally {
        if (!controller.signal.aborted) setLoading(false)
      }
    }
    load()
    return () => controller.abort()
  }, [token, page, revision, onSessionError])

  async function upload(event) {
    event.preventDefault()
    if (uploading) return
    const form = event.currentTarget
    const body = new FormData(form)
    const file = body.get('file')
    setError('')
    setMessage('')
    if (!file?.size || file.size > 10 * 1024 * 1024) {
      setError('Choisis un fichier non vide de 10 Mio maximum.')
      return
    }
    setUploading(true)
    try {
      await api('/documents', { method: 'POST', token, body })
      form.reset()
      setMessage('Document déposé. Tu peux maintenant le télécharger.')
      setPage(1)
      setRevision((value) => value + 1)
    } catch (error) {
      setError(error.message)
      onSessionError(error)
    } finally {
      setUploading(false)
    }
  }

  async function download(document) {
    setDownloading(document.id)
    setError('')
    try {
      await downloadDocument(document, token)
    } catch (error) {
      setError(error.message)
      onSessionError(error)
    } finally {
      setDownloading(null)
    }
  }

  return (
    <section className="panel" aria-labelledby="documents-title">
      <h2 id="documents-title">Mes documents</h2>
      {error && <p role="alert" className="error">{error}</p>}
      {message && <p role="status" className="success">{message}</p>}
      <form onSubmit={upload}>
        <fieldset disabled={uploading} className="form-fields">
          <label>Titre<input name="title" required maxLength={255} /></label>
          <label>Fichier<input name="file" type="file" accept=".txt,.pdf,.docx" required /></label>
          <p className="muted">TXT UTF-8, PDF ou DOCX · 10 Mio maximum.</p>
          <button type="submit">{uploading ? 'Dépôt en cours…' : 'Déposer le document'}</button>
        </fieldset>
      </form>
      <div className="mt-6 flex items-center justify-between gap-3">
        <h3>Fichiers déposés</h3>
        <button className="secondary" disabled={loading} onClick={() => setRevision((value) => value + 1)}>Actualiser</button>
      </div>
      {loading ? <p role="status" className="mt-3">Chargement…</p> : <>
        {!documents.length && !error && <p className="mt-3 muted">Aucun document pour le moment.</p>}
        <ul className="mt-3 divide-y divide-slate-200">
          {documents.map((document) => <li key={document.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
            <div className="min-w-0 flex-1 break-words">
              <p className="font-medium">{document.title}</p>
              <p className="muted">{document.original_name} · {(document.size_bytes / 1024).toFixed(1)} Ko</p>
            </div>
            <button type="button" className="secondary" disabled={downloading !== null} onClick={() => download(document)}>
              {downloading === document.id ? 'Téléchargement…' : 'Télécharger'}
            </button>
          </li>)}
        </ul>
        {meta?.last_page > 1 && <nav aria-label="Pagination des documents" className="mt-4 flex flex-wrap items-center gap-3">
          <button className="secondary" disabled={page === 1} onClick={() => setPage(page - 1)}>Précédent</button>
          <span>Page {meta.current_page} sur {meta.last_page}</span>
          <button className="secondary" disabled={page === meta.last_page} onClick={() => setPage(page + 1)}>Suivant</button>
        </nav>}
      </>}
    </section>
  )
}
