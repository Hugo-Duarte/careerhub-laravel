import { Link } from 'react-router'
import { PageTitle } from '../shared/components/PageTitle'

export function NotFoundPage() {
  return (
    <main className="mx-auto max-w-2xl p-6">
      <PageTitle>Page not found</PageTitle>
      <h1 className="mb-4 text-2xl font-semibold">Page not found</h1>
      <Link to="/" className="text-blue-700 underline">
        Back to home
      </Link>
    </main>
  )
}
