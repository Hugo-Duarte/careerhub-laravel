import { useState, type SubmitEvent } from 'react'
import { ApiError } from '../../../shared/api/client'
import { useLogin } from '../hooks/useAuth'

function firstValidationMessage(body: unknown): string | null {
  if (typeof body !== 'object' || body === null) {
    return null
  }
  const { errors, message } = body as Record<string, unknown>
  if (typeof errors === 'object' && errors !== null) {
    for (const messages of Object.values(errors as Record<string, unknown>)) {
      if (Array.isArray(messages) && typeof messages[0] === 'string') {
        return messages[0]
      }
    }
  }
  return typeof message === 'string' ? message : null
}

function loginErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.isNetworkError) {
      return 'The CareerHub API could not be reached. Please try again.'
    }
    if (error.status === 422) {
      return firstValidationMessage(error.body) ?? 'Please check your email address and password.'
    }
    if (error.status === 429) {
      return 'Too many sign-in attempts. Please wait a minute and try again.'
    }
    if (error.status === 403 || error.status === 419) {
      return 'Your session could not be started. Refresh the page and try again.'
    }
  }
  return 'Sign-in failed. Please try again.'
}

export function LoginForm() {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const login = useLogin()

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    login.mutate(
      { email, password },
      {
        onError: () => {
          setPassword('')
        },
      },
    )
  }

  return (
    <form onSubmit={handleSubmit} className="grid gap-4" aria-label="Sign in">
      {login.isError && (
        <p role="alert" className="rounded border border-red-300 bg-red-50 p-3 text-red-800">
          {loginErrorMessage(login.error)}
        </p>
      )}

      <label className="grid gap-1">
        <span className="font-medium">Email address</span>
        <input
          type="email"
          name="email"
          autoComplete="username"
          required
          value={email}
          onChange={(event) => {
            setEmail(event.target.value)
          }}
          className="rounded border border-slate-300 px-3 py-2"
        />
      </label>

      <label className="grid gap-1">
        <span className="font-medium">Password</span>
        <input
          type="password"
          name="password"
          autoComplete="current-password"
          required
          value={password}
          onChange={(event) => {
            setPassword(event.target.value)
          }}
          className="rounded border border-slate-300 px-3 py-2"
        />
      </label>

      <button
        type="submit"
        disabled={login.isPending}
        className="rounded bg-slate-900 px-4 py-2 font-medium text-white disabled:opacity-50"
      >
        {login.isPending ? 'Signing in…' : 'Sign in'}
      </button>
    </form>
  )
}
