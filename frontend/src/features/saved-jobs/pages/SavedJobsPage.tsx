import { Link, useSearchParams } from 'react-router'
import { buttonClass } from '../../../shared/components/buttonClass'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { PageTitle } from '../../../shared/components/PageTitle'
import { Pagination } from '../../../shared/components/Pagination'
import { SavedJobCard } from '../components/SavedJobCard'
import { useSavedJobs } from '../hooks/useSavedJobs'

function pageFrom(searchParams: URLSearchParams): number {
  const page = Number(searchParams.get('page') ?? '1')
  return Number.isInteger(page) && page >= 1 ? page : 1
}

export function SavedJobsPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const page = pageFrom(searchParams)
  const { data, isPending, isError, refetch, isFetching, isPlaceholderData } = useSavedJobs(page)

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <PageTitle>Saved jobs</PageTitle>
      <div className="flex flex-wrap items-center justify-between gap-4">
        <h1 className="text-2xl font-semibold">Saved jobs</h1>
        <Link to="/saved-jobs/new" className={buttonClass('primary')}>
          Add a job
        </Link>
      </div>
      {isPending ? (
        <LoadingStatus>Loading your saved jobs…</LoadingStatus>
      ) : isError ? (
        <ErrorAlert onRetry={() => void refetch()} isRetrying={isFetching}>
          Your saved jobs could not be loaded.
        </ErrorAlert>
      ) : data.data.length === 0 ? (
        <p className="text-slate-700">
          You have no saved jobs yet. Save a job from{' '}
          <Link to="/jobs" className="underline">
            job search
          </Link>
          , or add one you found elsewhere.
        </p>
      ) : (
        <>
          <p className="text-slate-600">
            {data.meta.total === 1 ? '1 saved job' : `${String(data.meta.total)} saved jobs`}
          </p>
          <div className="grid gap-3" aria-busy={isPlaceholderData}>
            {data.data.map((job) => (
              <SavedJobCard key={job.id} job={job} />
            ))}
          </div>
          <Pagination
            page={data.meta.page}
            totalPages={data.meta.total_pages}
            disabled={isPlaceholderData}
            onPageChange={(next) => {
              setSearchParams({ page: String(next) })
            }}
          />
        </>
      )}
    </main>
  )
}
