import { useEffect, useState } from 'react'

const apiUrl = import.meta.env.VITE_API_URL?.replace(/\/$/, '')

function App() {
  const [apiStatus, setApiStatus] = useState('loading')

  useEffect(() => {
    const controller = new AbortController()

    async function checkApi() {
      try {
        if (!apiUrl) throw new Error('Missing API URL')

        const response = await fetch(`${apiUrl}/health`, {
          headers: { Accept: 'application/json' },
          signal: controller.signal,
        })

        if (!response.ok) throw new Error('API unavailable')

        const data = await response.json()
        if (data.status !== 'ok') throw new Error('Invalid API response')

        if (!controller.signal.aborted) setApiStatus('connected')
      } catch {
        if (!controller.signal.aborted) setApiStatus('error')
      }
    }

    checkApi()
    return () => controller.abort()
  }, [])

  const statusMessages = {
    loading: 'Connexion au serveur en cours…',
    connected: 'Le serveur est disponible.',
    error: 'Le serveur est indisponible. Réessaie dans quelques instants.',
  }

  return (
    <main className="flex min-h-screen items-center bg-slate-50 px-6 py-16 font-sans text-slate-900 antialiased">
      <section className="mx-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:p-12" aria-labelledby="page-title">
        <p className="text-sm font-semibold tracking-wide text-indigo-600">ProjetWEB</p>
        <h1 id="page-title" className="mt-4 text-3xl font-bold tracking-tight sm:text-4xl">
          Assistant documentaire pour PME
        </h1>
        <p className="mt-5 text-lg leading-8 text-slate-600">
          Le projet démarre ici. La gestion des documents et l’assistant IA seront ajoutés progressivement.
        </p>
        <p role="status" className={`mt-8 rounded-lg px-4 py-3 text-sm ${apiStatus === 'error' ? 'bg-amber-50 text-amber-900' : 'bg-slate-100 text-slate-700'}`}>
          {statusMessages[apiStatus]}
        </p>
      </section>
    </main>
  )
}

export default App
