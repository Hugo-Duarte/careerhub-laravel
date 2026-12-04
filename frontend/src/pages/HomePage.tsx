import { HealthStatus } from '../features/health/components/HealthStatus'
import { PageTitle } from '../shared/components/PageTitle'

export function HomePage() {
  return (
    <main className="mx-auto max-w-2xl p-6">
      <PageTitle>Home</PageTitle>
      <h1 className="mb-4 text-2xl font-semibold">CareerHub</h1>
      <HealthStatus />
    </main>
  )
}
