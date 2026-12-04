import { useSearchParams } from 'react-router'
import { ErrorAlert } from '../../../shared/components/ErrorAlert'
import { LoadingStatus } from '../../../shared/components/LoadingStatus'
import { PageTitle } from '../../../shared/components/PageTitle'
import { validationErrors } from '../../../shared/api/validationErrors'
import { JobCard } from '../components/JobCard'
import { jobErrorMessage } from '../components/jobErrorMessage'
import { JobSearchForm } from '../components/JobSearchForm'
import { Pagination } from '../../../shared/components/Pagination'
import type { JobSearchRequestDto } from '../dtos/JobDto'
import { useJobSearch } from '../hooks/useJobs'
import { useRetryCountdown } from '../hooks/useRetryCountdown'
import {
  requestToForm,
  requestToSearchParams,
  searchParamsToRequest,
} from '../mappers/jobSearchMapper'

export function JobSearchPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const request = searchParamsToRequest(searchParams)
  const search = useJobSearch(request)
  const retryInSeconds = useRetryCountdown(search.error, search.errorUpdatedAt)
  const searchQuery = searchParams.toString()

  const handleSearch = (next: JobSearchRequestDto) => {
    const nextParams = requestToSearchParams(next)
    if (request !== null && nextParams.toString() === requestToSearchParams(request).toString()) {
      void search.refetch()
      return
    }
    setSearchParams(nextParams)
  }

  return (
    <main className="mx-auto grid max-w-4xl gap-6 p-6">
      <PageTitle>Find jobs</PageTitle>
      <h1 className="text-2xl font-semibold">Find jobs</h1>
      <JobSearchForm
        key={searchQuery}
        initial={requestToForm(request)}
        errors={validationErrors(search.error)}
        isSearching={search.isFetching}
        retryInSeconds={retryInSeconds}
        onSearch={handleSearch}
      />
      <section aria-label="Search results" className="grid gap-4">
        {request === null ? (
          <p className="text-slate-600">Search by keywords or location to find jobs.</p>
        ) : search.isPending ? (
          <LoadingStatus>Searching for jobs…</LoadingStatus>
        ) : search.isError ? (
          <ErrorAlert>{jobErrorMessage(search.error)}</ErrorAlert>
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
                handleSearch({ ...request, page })
              }}
            />
          </>
        )}
      </section>
    </main>
  )
}
