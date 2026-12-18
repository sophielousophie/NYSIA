import { useCallback, useEffect, useState } from 'react'
import AuthForm from './AuthForm.jsx'
import Admin from './Admin.jsx'
import Documents from './Documents.jsx'
import VerifyEmail from './VerifyEmail.jsx'
import { api } from './api.js'

function verificationFromUrl() {
  if (window.location.pathname !== '/verifier-email') return null
  const params = new URLSearchParams(window.location.search)
  return { email: params.get('email'), token: params.get('token') }
}

function App() {
  const [session, setSession] = useState(null)
  const [screen, setScreen] = useState('documents')
  const [verification, setVerification] = useState(verificationFromUrl)
  const [busy, setBusy] = useState(false)
  const [notice, setNotice] = useState('')
  const [error, setError] = useState('')

  useEffect(() => {
    if (verification) window.history.replaceState(null, '', '/verifier-email')
  }, [verification])

  const onSessionError = useCallback((error) => {
    if (error.status === 401 || error.code === 'account_disabled') {
      setSession(null)
      setScreen('documents')
      setError(error.message)
    }
  }, [])

  async function refreshProfile() {
    setBusy(true)
    setError('')
    try {
      const result = await api('/me', { token: session.token })
      setSession((current) => current && { ...current, user: result.data })
      setNotice(result.data.email_verified_at ? 'Adresse vérifiée. Tu peux déposer un document.' : 'Ton adresse n’est pas encore vérifiée.')
    } catch (error) {
      setError(error.message)
      onSessionError(error)
    } finally {
      setBusy(false)
    }
  }

  async function resendVerification() {
    setBusy(true)
    setError('')
    setNotice('')
    try {
      const result = await api('/auth/email/resend', { method: 'POST', token: session.token })
      setNotice(result.message)
    } catch (error) {
      setError(error.message)
      onSessionError(error)
    } finally {
      setBusy(false)
    }
  }

  async function logout() {
    setBusy(true)
    setError('')
    setNotice('')
    try {
      await api('/auth/logout', { method: 'POST', token: session.token })
      setNotice('Tu es déconnecté.')
    } catch (error) {
      setError(`Session fermée sur cette page. ${error.message}`)
    } finally {
      setSession(null)
      setScreen('documents')
      setBusy(false)
    }
  }

  function closeVerification() {
    setVerification(null)
    window.history.replaceState(null, '', '/')
    if (session) refreshProfile()
  }

  return (
    <main className="mx-auto min-h-screen max-w-2xl px-4 py-8">
      <p className="mb-5 text-sm text-slate-500">ProjetWEB · Test des comptes et documents</p>
      {notice && <p role="status" className="success mb-4">{notice}</p>}
      {error && <p role="alert" className="error mb-4">{error}</p>}
      {verification ? <VerifyEmail {...verification} onClose={closeVerification} />
        : !session ? <AuthForm onLogin={(next) => {
          setSession(next)
          setScreen('documents')
          setError('')
          setNotice('')
        }} /> : <>
          <header className="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1>Bonjour {session.user.name} !</h1>
              <p className="muted break-all">{session.user.email}</p>
            </div>
            <button className="secondary" disabled={busy} onClick={logout}>Me déconnecter</button>
          </header>
          {session.user.role === 'admin' && session.user.email_verified_at && <nav aria-label="Espace utilisateur" className="mb-5 flex flex-wrap gap-3">
            <button className={screen === 'documents' ? '' : 'secondary'} aria-pressed={screen === 'documents'} onClick={() => setScreen('documents')}>Mes documents</button>
            <button className={screen === 'admin' ? '' : 'secondary'} aria-pressed={screen === 'admin'} onClick={() => setScreen('admin')}>Administration</button>
          </nav>}
          {!session.user.email_verified_at ? <section className="panel" aria-labelledby="email-title">
            <h2 id="email-title">Vérifie ton adresse email</h2>
            <p className="mb-4">Ouvre le lien reçu lors de l’inscription, puis actualise ton profil pour accéder aux documents.</p>
            <div className="flex flex-wrap gap-3">
              <button disabled={busy} onClick={refreshProfile}>J’ai vérifié mon email</button>
              <button className="secondary" disabled={busy} onClick={resendVerification}>Renvoyer le lien</button>
            </div>
          </section> : screen === 'admin' && session.user.role === 'admin'
            ? <Admin token={session.token} onSessionError={onSessionError} />
            : <Documents token={session.token} onSessionError={onSessionError} />}
        </>}
    </main>
  )
}

export default App
