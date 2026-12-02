import { useMemo } from 'react'
import { useSearchParams } from 'react-router'
import { ApiError } from '../../../shared/api/client'
import { validationErrors } from '../../../shared/api/validationErrors'
import { JobCard } from '../components/JobCard'
import { jobErrorMessage } from '../components/jobFormatters'
import { JobSearchForm } from '../components/JobSearchForm'
import { Pagination } from '../components/Pagination'
import type { JobSearchRequestDto } from '../dtos/JobDto'
import { useJobSearch } from '../hooks/useJobs'
import {
  requestToForm,
  requestToSearchParams,
  searchParamsToRequest,
} from '../mappers/jobSearchMapper'

export function JobSearchPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const request = useMemo(() => searchParamsToRequest(searchParams), [searchParams])
  const search = useJobSearch(request)
  const searchQuery = searchParams.toString()

  const showSearch = (next: JobSearchRequestDto) => {
    setSearchParams(requestToSearchParams(next))
  }

  return (
    <main className="mx-auto grid max-w-4xl gap-6 p-6">
      <h1 className="text-2xl font-semibold">Find jobs</h1>
      <JobSearchForm
        key={searchQuery}
        initial={requestToForm(request)}
        errors={validationErrors(search.error)}
        isSearching={search.isFetching}
        onSearch={showSearch}
      />
      <section aria-label="Search results" className="grid gap-4">
        {request === null ? (
          <p className="text-slate-600">Search by keywords or location to find jobs.</p>
        ) : search.isPending ? (
          <p role="status" className="text-slate-500">
            Searching for jobs…
          </p>
        ) : search.isError ? (
          <div role="alert" className="rounded border border-red-300 bg-red-50 p-4 text-red-800">
            <p>{jobErrorMessage(search.error)}</p>
            {!(search.error instanceof ApiError && search.error.status === 422) && (
              <button
                type="button"
                onClick={() => void search.refetch()}
                disabled={search.isFetching}
                className="mt-2 rounded bg-red-700 px-3 py-1 text-white disabled:opacity-50"
              >
                Retry
              </button>
            )}
          </div>
        ) : search.data.data.length === 0 ? (
          <p className="text-slate-600">No jobs match your search. Try broader criteria.</p>
        ) : (
          <>
            <p role="status" className="text-slate-600">
              {search.isPlaceholderData
                ? 'Updating results…'
                : `${search.data.meta.total.toLocaleString('en-GB')} ${search.data.meta.total === 1 ? 'job' : 'jobs'} found`}
            </p>
            <ol className="grid gap-3" aria-busy={search.isPlaceholderData}>
              {search.data.data.map((job) => (
                <li key={job.id}>
                  <JobCard job={job} searchQuery={searchQuery} />
                </li>
              ))}
            </ol>
            <Pagination
              page={search.data.meta.page}
              totalPages={search.data.meta.total_pages}
              disabled={search.isFetching}
              onPageChange={(page) => {
                showSearch({ ...request, page })
              }}
            />
          </>
        )}
      </section>
    </main>
  )
}
