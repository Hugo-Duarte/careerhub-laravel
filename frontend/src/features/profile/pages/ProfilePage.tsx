import type { ReactNode } from 'react'
import { Link } from 'react-router'
import {
  skillCategories,
  type EmploymentDto,
  type JobPreferencesDto,
  type SkillDto,
} from '../dtos/ProfessionalProfileDto'
import { PageTitle } from '../../../shared/components/PageTitle'
import { useProfile } from '../hooks/useProfile'
import { contractTypeLabels, workingHoursLabels } from '../../../shared/employment/employmentTerms'
import { skillCategoryLabels, workingArrangementLabels } from '../components/profileLabels'

const linkButtonClass = 'rounded bg-slate-900 px-4 py-2 font-medium text-white'

export function ProfilePage() {
  const { data: profile, isPending, isError, refetch, isFetching } = useProfile()

  return (
    <main className="mx-auto grid max-w-3xl gap-6 p-6">
      <PageTitle>Professional profile</PageTitle>
      <h1 className="text-2xl font-semibold">Professional profile</h1>
      {isPending ? (
        <p role="status" className="text-slate-500">
          Loading your profile…
        </p>
      ) : isError ? (
        <div role="alert" className="rounded border border-red-300 bg-red-50 p-4 text-red-800">
          <p>Your profile could not be loaded.</p>
          <button
            type="button"
            onClick={() => void refetch()}
            disabled={isFetching}
            className="mt-2 rounded bg-red-700 px-3 py-1 text-white disabled:opacity-50"
          >
            Retry
          </button>
        </div>
      ) : profile === null ? (
        <section className="grid justify-items-start gap-3 rounded border border-slate-200 p-6">
          <p>You have not created a professional profile yet.</p>
          <Link to="/profile/edit" className={linkButtonClass}>
            Create your profile
          </Link>
        </section>
      ) : (
        <>
          <section className="grid gap-1">
            <p className="text-xl font-medium">{profile.headline}</p>
            {profile.current_role && <p className="text-slate-600">{profile.current_role}</p>}
            {profile.summary && <p className="mt-2 whitespace-pre-line">{profile.summary}</p>}
          </section>
          <Skills skills={profile.skills} />
          <Employments employments={profile.employments} />
          <Preferences preferences={profile.preferences} />
          <Link to="/profile/edit" className={`${linkButtonClass} justify-self-start`}>
            Edit profile
          </Link>
        </>
      )}
    </main>
  )
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="grid gap-2" aria-label={title}>
      <h2 className="text-lg font-semibold">{title}</h2>
      {children}
    </section>
  )
}

function Skills({ skills }: { skills: SkillDto[] }) {
  if (skills.length === 0) {
    return (
      <Section title="Skills">
        <p className="text-slate-500">No skills added yet.</p>
      </Section>
    )
  }
  return (
    <Section title="Skills">
      <dl className="grid gap-2">
        {skillCategories
          .filter((category) => skills.some((skill) => skill.category === category))
          .map((category) => (
            <div key={category}>
              <dt className="font-medium">{skillCategoryLabels[category]}</dt>
              <dd>
                {skills
                  .filter((skill) => skill.category === category)
                  .map((skill) =>
                    skill.years_of_experience === null
                      ? skill.name
                      : `${skill.name} (${String(skill.years_of_experience)} yrs)`,
                  )
                  .join(', ')}
              </dd>
            </div>
          ))}
      </dl>
    </Section>
  )
}

function Employments({ employments }: { employments: EmploymentDto[] }) {
  return (
    <Section title="Employment history">
      {employments.length === 0 ? (
        <p className="text-slate-500">No employment history added yet.</p>
      ) : (
        <ol className="grid gap-4">
          {employments.map((employment, index) => (
            <li key={index} className="rounded border border-slate-200 p-3">
              <p className="font-medium">
                {employment.job_title}, {employment.employer}
              </p>
              <p className="text-sm text-slate-600">
                {employment.start_month} – {employment.end_month ?? 'present'}
                {employment.location && ` · ${employment.location}`}
              </p>
              <List title="Responsibilities" items={employment.responsibilities} />
              <List title="Achievements" items={employment.achievements} />
            </li>
          ))}
        </ol>
      )}
    </Section>
  )
}

function List({ title, items }: { title: string; items: string[] }) {
  if (items.length === 0) {
    return null
  }
  return (
    <div className="mt-2">
      <p className="text-sm font-medium">{title}</p>
      <ul className="list-disc pl-5">
        {items.map((item, index) => (
          <li key={index}>{item}</li>
        ))}
      </ul>
    </div>
  )
}

function formatSalary(minimum: number | null, maximum: number | null): string {
  const format = (value: number) => `£${value.toLocaleString('en-GB')}`
  if (minimum !== null && maximum !== null) {
    return `${format(minimum)} – ${format(maximum)}`
  }
  if (minimum !== null) {
    return `From ${format(minimum)}`
  }
  if (maximum !== null) {
    return `Up to ${format(maximum)}`
  }
  return 'Not specified'
}

function Preferences({ preferences }: { preferences: JobPreferencesDto }) {
  const join = (values: string[]) => (values.length === 0 ? 'Not specified' : values.join(', '))

  return (
    <Section title="Job preferences">
      <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
        <dt className="font-medium">Target roles</dt>
        <dd>{join(preferences.target_roles)}</dd>
        <dt className="font-medium">Preferred locations</dt>
        <dd>{join(preferences.preferred_locations)}</dd>
        <dt className="font-medium">Contract types</dt>
        <dd>{join(preferences.contract_types.map((type) => contractTypeLabels[type]))}</dd>
        <dt className="font-medium">Working hours</dt>
        <dd>{join(preferences.working_hours.map((hours) => workingHoursLabels[hours]))}</dd>
        <dt className="font-medium">Working arrangements</dt>
        <dd>
          {join(
            preferences.working_arrangements.map(
              (arrangement) => workingArrangementLabels[arrangement],
            ),
          )}
        </dd>
        <dt className="font-medium">Annual salary</dt>
        <dd>{formatSalary(preferences.salary_min_annual, preferences.salary_max_annual)}</dd>
      </dl>
    </Section>
  )
}
