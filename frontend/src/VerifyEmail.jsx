import { useState } from 'react'
import { api } from './api.js'

export default function VerifyEmail({ email, token, onClose }) {
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(false)
  const [error, setError] = useState('')
  const validLink = Boolean(email && token)

  async function verify() {
    setBusy(true)
    setError('')
    try {
      await api('/auth/email/verify', { method: 'POST', body: { email, token } })
      setDone(true)
    } catch (error) {
      setError(error.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <section className="panel" aria-labelledby="verify-title">
      <h1 id="verify-title">Vérifier mon adresse email</h1>
      {!validLink && <p role="alert" className="error">Ce lien est incomplet. Connecte-toi pour demander un nouveau lien.</p>}
      {error && <p role="alert" className="error">{error}</p>}
      {done ? <p role="status" className="success">Adresse email vérifiée. Tu peux accéder à tes documents après connexion.</p>
        : validLink && <>
          <p className="mb-4">Confirmer l’adresse {email} ?</p>
          <button disabled={busy} onClick={verify}>{busy ? 'Vérification…' : 'Confirmer mon email'}</button>
        </>}
      <button className="secondary mt-4" disabled={busy} onClick={onClose}>Retour à l’application</button>
    </section>
  )
}
