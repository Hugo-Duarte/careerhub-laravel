import { PageTitle } from '../../../shared/components/PageTitle'
import { LoginForm } from '../components/LoginForm'

export function LoginPage() {
  return (
    <main className="mx-auto max-w-sm p-6">
      <PageTitle>Sign in</PageTitle>
      <h1 className="mb-1 text-2xl font-semibold">Sign in to CareerHub</h1>
      <p className="mb-6 text-slate-600">Use the account configured for this environment.</p>
      <LoginForm />
    </main>
  )
}
