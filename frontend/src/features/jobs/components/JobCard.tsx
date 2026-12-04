import { Link } from 'react-router'
import type { JobSummaryDto } from '../dtos/JobDto'
import { formatDate } from '../../../shared/formatting/formatters'
import { formatSalary } from '../../../shared/salary/salary'

interface JobCardProps {
  job: JobSummaryDto
  searchQuery: string
}

export function JobCard({ job, searchQuery }: JobCardProps) {
  const details = [job.employer_name, job.location].filter((value) => value !== null).join(' · ')

  return (
    <article
      aria-labelledby={`job-${job.id}`}
      className="grid gap-1 rounded border border-slate-200 p-4"
    >
      <h2 id={`job-${job.id}`} className="text-lg font-semibold">
        <Link
          to={`/jobs/${encodeURIComponent(job.id)}`}
          state={{ searchQuery }}
          className="hover:underline"
        >
          {job.title}
        </Link>
      </h2>
      {details !== '' && <p className="text-slate-700">{details}</p>}
      <p className="text-sm text-slate-600">
        {formatSalary(job.salary)}
        {job.posted_on !== null && ` · Posted ${formatDate(job.posted_on)}`}
      </p>
      {job.summary !== null && <p className="mt-1 line-clamp-3 text-slate-700">{job.summary}</p>}
    </article>
  )
}
