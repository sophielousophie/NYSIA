import { useState } from 'react'
import { api } from './api.js'

export default function AuthForm({ onLogin }) {
  const [register, setRegister] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  async function submit(event) {
    event.preventDefault()
    if (busy) return
    const form = event.currentTarget
    const fields = Object.fromEntries(new FormData(form))
    setBusy(true)
    setError('')
    setMessage('')
    try {
      if (register) {
        await api('/auth/register', { method: 'POST', body: fields })
        setRegister(false)
        setMessage('Compte créé. Connecte-toi, puis vérifie ton adresse email pour déposer un document.')
        form.reset()
      } else {
        const result = await api('/auth/login', { method: 'POST', body: fields })
        const profile = await api('/me', { token: result.data.token })
        onLogin({ token: result.data.token, user: profile.data })
      }
    } catch (error) {
      setError(error.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <section className="panel" aria-labelledby="auth-title">
      <h1 id="auth-title">{register ? 'Créer un compte' : 'Connexion'}</h1>
      {message && <p role="status" className="success">{message}</p>}
      {error && <p role="alert" className="error">{error}</p>}
      <form onSubmit={submit}>
        <fieldset disabled={busy} className="form-fields">
          {register && <label>Nom<input name="name" autoComplete="name" required maxLength={100} /></label>}
          <label>Email<input name="email" type="email" autoComplete="username" required maxLength={255} /></label>
          <label>Mot de passe
            <input name="password" type="password" autoComplete={register ? 'new-password' : 'current-password'} required minLength={register ? 12 : undefined} />
          </label>
          {register && <>
            <p className="muted">Au moins 12 caractères, au maximum 72 octets.</p>
            <label>Confirmer le mot de passe<input name="password_confirmation" type="password" autoComplete="new-password" required minLength={12} /></label>
          </>}
          <button type="submit">{busy ? 'En cours…' : register ? 'Créer mon compte' : 'Me connecter'}</button>
        </fieldset>
      </form>
      <button className="secondary mt-4" disabled={busy} onClick={() => {
        setRegister(!register)
        setError('')
        setMessage('')
      }}>{register ? 'J’ai déjà un compte' : 'Créer un compte'}</button>
    </section>
  )
}
