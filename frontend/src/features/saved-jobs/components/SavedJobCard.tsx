import { Link } from 'react-router'
import { formatDate } from '../../../shared/formatting/formatters'
import { formatSalary } from '../../../shared/salary/salary'
import type { SavedJobSummaryDto } from '../dtos/SavedJobDto'

export function SavedJobCard({ job }: { job: SavedJobSummaryDto }) {
  const details = [job.employer_name, job.location].filter((value) => value !== null).join(' · ')
  const headingId = `saved-job-${String(job.id)}`

  return (
    <article aria-labelledby={headingId} className="grid gap-1 rounded border border-slate-200 p-4">
      <h2 id={headingId} className="text-lg font-semibold">
        <Link to={`/saved-jobs/${String(job.id)}`} className="hover:underline">
          {job.title}
        </Link>
      </h2>
      {details !== '' && <p className="text-slate-700">{details}</p>}
      <p className="text-sm text-slate-600">
        {formatSalary(job.salary)}
        {job.expires_on !== null && ` · Closes ${formatDate(job.expires_on)}`}
      </p>
      <p className="text-sm text-slate-500">
        {job.source_name} · Saved {formatDate(job.saved_at.slice(0, 10))}
      </p>
    </article>
  )
}
