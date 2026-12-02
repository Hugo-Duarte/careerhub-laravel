import { Link } from 'react-router'
import { PageTitle } from '../shared/components/PageTitle'

export function RouteErrorPage() {
  return (
    <main className="mx-auto max-w-2xl p-6">
      <PageTitle>Something went wrong</PageTitle>
      <h1 className="mb-4 text-2xl font-semibold">Something went wrong</h1>
      <p className="mb-4">This page could not be displayed. Please try again.</p>
      <Link to="/" className="text-blue-700 underline">
        Back to home
      </Link>
    </main>
  )
}
