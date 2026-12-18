import { useEffect, useState } from 'react'
import { api, downloadDocument } from './api.js'

function Pagination({ meta, onChange, disabled }) {
  if (!meta || meta.last_page <= 1) return null
  return <nav aria-label="Pagination" className="mt-4 flex flex-wrap items-center gap-3">
    <button className="secondary" disabled={disabled || meta.current_page <= 1} onClick={() => onChange(meta.current_page - 1)}>Précédent</button>
    <span className="text-sm">Page {meta.current_page} sur {meta.last_page}</span>
    <button className="secondary" disabled={disabled || meta.current_page >= meta.last_page} onClick={() => onChange(meta.current_page + 1)}>Suivant</button>
  </nav>
}

export default function Admin({ token, onSessionError }) {
  const [stats, setStats] = useState(null)
  const [users, setUsers] = useState(null)
  const [documents, setDocuments] = useState(null)
  const [usersPage, setUsersPage] = useState(1)
  const [documentsPage, setDocumentsPage] = useState(1)
  const [revision, setRevision] = useState(0)
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [confirmation, setConfirmation] = useState(null)
  const [detail, setDetail] = useState(null)

  useEffect(() => {
    const controller = new AbortController()
    async function load() {
      setLoading(true)
      setError('')
      try {
        const options = { token, signal: controller.signal }
        const [stats, users, documents] = await Promise.all([
          api('/admin/stats', options),
          api(`/admin/users?page=${usersPage}`, options),
          api(`/admin/documents?page=${documentsPage}`, options),
        ])
        setStats(stats.data)
        setUsers(users)
        setDocuments(documents)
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
  }, [token, usersPage, documentsPage, revision, onSessionError])

  async function perform(action) {
    setBusy(true)
    setError('')
    setMessage('')
    try {
      await api(action.path, { token, method: action.method, body: action.body })
      setMessage(action.success)
      setConfirmation(null)
      setDetail(null)
      setUsersPage(1)
      setDocumentsPage(1)
      setRevision((value) => value + 1)
    } catch (error) {
      setError(error.message)
      onSessionError(error)
    } finally {
      setBusy(false)
    }
  }

  async function showDetail(type, id) {
    setBusy(true)
    setError('')
    try {
      const result = await api(`/admin/${type}/${id}`, { token })
      setDetail({ type, data: result.data })
    } catch (error) {
      setError(error.message)
      onSessionError(error)
    } finally {
      setBusy(false)
    }
  }

  async function download(document) {
    setBusy(true)
    setError('')
    try {
      await downloadDocument(document, token, '/admin/documents')
    } catch (error) {
      setError(error.message)
      onSessionError(error)
    } finally {
      setBusy(false)
    }
  }

  const disabled = busy || loading
  const counters = stats && [
    ['Comptes', stats.users_total], ['Actifs', stats.users_active],
    ['Désactivés', stats.users_inactive], ['Emails vérifiés', stats.users_verified],
    ['Administrateurs', stats.administrators_total], ['Documents', stats.documents_total],
    ['Stockage', `${(stats.storage_bytes / 1024).toFixed(1)} Ko`],
  ]

  return <section aria-labelledby="admin-title" className="grid gap-5">
    <div className="flex items-center justify-between gap-3">
      <h2 id="admin-title" className="mb-0">Administration</h2>
      <button className="secondary" disabled={disabled} onClick={() => setRevision((value) => value + 1)}>Actualiser</button>
    </div>
    {error && <p role="alert" className="error">{error}</p>}
    {message && <p role="status" className="success">{message}</p>}
    {loading && <p role="status">Chargement…</p>}
    {counters && <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3">
      {counters.map(([label, value]) => <div key={label} className="panel">
        <dt className="muted">{label}</dt><dd className="mt-1 text-xl font-semibold">{value}</dd>
      </div>)}
    </dl>}
    {confirmation && <section className="panel border-amber-300" aria-labelledby="confirmation-title">
      <h3 id="confirmation-title" className="mb-2">Confirmer cette action</h3>
      <p className="mb-4 break-words">{confirmation.text}</p>
      <div className="flex flex-wrap gap-3">
        <button disabled={disabled} onClick={() => perform(confirmation)}>{busy ? 'En cours…' : 'Confirmer'}</button>
        <button className="secondary" disabled={disabled} onClick={() => setConfirmation(null)}>Annuler</button>
      </div>
    </section>}
    {detail && <section className="panel" aria-labelledby="detail-title">
      <h3 id="detail-title" className="mb-3">{detail.type === 'users' ? 'Détail du compte' : 'Détail du document'}</h3>
      {detail.type === 'users' ? <div className="grid gap-1 break-words text-sm">
        <p>{detail.data.name} · {detail.data.email}</p>
        <p>Rôle : {detail.data.role === 'admin' ? 'Administrateur' : 'Utilisateur'}</p>
        <p>{detail.data.is_active ? 'Actif' : 'Désactivé'} · {detail.data.email_verified_at ? 'Email vérifié' : 'Email non vérifié'}</p>
        <p>{detail.data.documents_count} document(s)</p>
        <p>Inscription : {new Date(detail.data.created_at).toLocaleString('fr-FR')}</p>
      </div> : <div className="grid gap-1 break-words text-sm">
        <p className="font-medium">{detail.data.title}</p>
        <p>{detail.data.description || 'Aucune description.'}</p>
        <p>Fichier : {detail.data.original_name} · {detail.data.mime_type}</p>
        <p>Propriétaire : {detail.data.owner.name} · {detail.data.owner.email}</p>
        <p>Statut : {detail.data.status} · {(detail.data.size_bytes / 1024).toFixed(1)} Ko</p>
        <p>Ajout : {new Date(detail.data.created_at).toLocaleString('fr-FR')}</p>
      </div>}
      <button className="secondary mt-3" onClick={() => setDetail(null)}>Fermer le détail</button>
    </section>}
    <section className="panel" aria-labelledby="users-title">
      <h3 id="users-title">Utilisateurs</h3>
      <p className="muted mt-2">Les comptes administrateurs sont protégés de la désactivation et de la suppression.</p>
      <ul className="mt-3 divide-y divide-slate-200">
        {users?.data.map((user) => <li key={user.id} className="py-3">
          <p className="break-words font-medium">{user.name} {user.role === 'admin' && <span className="muted">· Administrateur</span>}</p>
          <p className="muted break-all">{user.email}</p>
          <p className="muted">{user.is_active ? 'Actif' : 'Désactivé'} · {user.email_verified_at ? 'Email vérifié' : 'Email non vérifié'} · {user.documents_count} document(s)</p>
          <div className="mt-2 flex flex-wrap gap-2">
            <button className="secondary" disabled={disabled} onClick={() => showDetail('users', user.id)}>Consulter</button>
            {user.role !== 'admin' && <>
              <button className="secondary" disabled={disabled} onClick={() => setConfirmation({
                path: `/admin/users/${user.id}`, method: 'PATCH', body: { is_active: !user.is_active },
                text: `${user.is_active ? 'Désactiver' : 'Réactiver'} le compte de ${user.name} (${user.email}) ?`,
                success: user.is_active ? 'Compte désactivé et sessions révoquées.' : 'Compte réactivé. Une nouvelle connexion est nécessaire.',
              })}>{user.is_active ? 'Désactiver' : 'Réactiver'}</button>
              <button className="secondary" disabled={disabled} onClick={() => setConfirmation({
                path: `/admin/users/${user.id}`, method: 'DELETE',
                text: `Supprimer définitivement ${user.name} (${user.email}), son compte et ses ${user.documents_count} document(s) ?`,
                success: 'Compte et documents supprimés.',
              })}>Supprimer</button>
            </>}
          </div>
        </li>)}
      </ul>
      {users?.data.length === 0 && <p className="muted mt-3">Aucun compte.</p>}
      <Pagination meta={users?.meta} onChange={setUsersPage} disabled={disabled} />
    </section>
    <section className="panel" aria-labelledby="all-documents-title">
      <h3 id="all-documents-title">Tous les documents</h3>
      <ul className="mt-3 divide-y divide-slate-200">
        {documents?.data.map((document) => <li key={document.id} className="py-3">
          <p className="break-words font-medium">{document.title}</p>
          <p className="muted break-all">{document.original_name} · {document.owner.email}</p>
          <div className="mt-2 flex flex-wrap gap-2">
            <button className="secondary" disabled={disabled} onClick={() => showDetail('documents', document.id)}>Consulter</button>
            <button className="secondary" disabled={disabled} onClick={() => download(document)}>Télécharger</button>
            <button className="secondary" disabled={disabled} onClick={() => setConfirmation({
              path: `/admin/documents/${document.id}`, method: 'DELETE',
              text: `Supprimer définitivement le document « ${document.title} » de ${document.owner.email} ?`,
              success: 'Document supprimé.',
            })}>Supprimer</button>
          </div>
        </li>)}
      </ul>
      {documents?.data.length === 0 && <p className="muted mt-3">Aucun document.</p>}
      <Pagination meta={documents?.meta} onChange={setDocumentsPage} disabled={disabled} />
    </section>
  </section>
}
