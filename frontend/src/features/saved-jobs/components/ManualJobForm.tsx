import { useState, type SubmitEvent } from 'react'
import type { ValidationErrors } from '../../../shared/api/validationErrors'
import { Button } from '../../../shared/components/Button'
import { SelectField, TextAreaField, TextField } from '../../../shared/components/FormFields'
import type { ManualJobRequestDto } from '../dtos/SavedJobDto'
import {
  contractTypeOptions,
  salaryPeriodOptions,
  toManualJobRequest,
  workingHoursFormOptions,
  type ManualJobFormState,
} from '../mappers/manualJobFormMapper'
import {
  contractTypeFormLabels,
  salaryPeriodFormLabels,
  workingHoursFormLabels,
} from './savedJobLabels'

const sectionClass = 'grid gap-4 rounded border border-slate-200 p-4'

interface ManualJobFormProps {
  initial: ManualJobFormState
  submitLabel: string
  isSubmitting: boolean
  errors: ValidationErrors
  onSubmit: (request: ManualJobRequestDto) => void
  onCancel: () => void
}

export function ManualJobForm({
  initial,
  submitLabel,
  isSubmitting,
  errors,
  onSubmit,
  onCancel,
}: ManualJobFormProps) {
  const [form, setForm] = useState(initial)

  const update = (changes: Partial<ManualJobFormState>) => {
    setForm((current) => ({ ...current, ...changes }))
  }

  const errorsFor = (field: string): string[] | undefined => errors[field]

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    onSubmit(toManualJobRequest(form))
  }

  return (
    <form onSubmit={handleSubmit} className="grid gap-6" aria-label="Job details">
      <section className={sectionClass} aria-labelledby="job-basics">
        <h2 id="job-basics" className="text-lg font-semibold">
          The job
        </h2>
        <TextField
          label="Job title"
          value={form.title}
          required
          maxLength={255}
          errors={errorsFor('title')}
          onChange={(title) => {
            update({ title })
          }}
        />
        <div className="grid gap-4 sm:grid-cols-2">
          <TextField
            label="Employer"
            value={form.employerName}
            maxLength={255}
            errors={errorsFor('employer_name')}
            onChange={(employerName) => {
              update({ employerName })
            }}
          />
          <TextField
            label="Location"
            value={form.location}
            maxLength={255}
            errors={errorsFor('location')}
            onChange={(location) => {
              update({ location })
            }}
          />
          <SelectField
            label="Contract type"
            value={form.contractType}
            options={contractTypeOptions}
            labels={contractTypeFormLabels}
            errors={errorsFor('contract_type')}
            onChange={(contractType) => {
              update({ contractType })
            }}
          />
          <SelectField
            label="Working hours"
            value={form.workingHours}
            options={workingHoursFormOptions}
            labels={workingHoursFormLabels}
            errors={errorsFor('working_hours')}
            onChange={(workingHours) => {
              update({ workingHours })
            }}
          />
        </div>
        <TextField
          label="Link to the job advert"
          type="url"
          value={form.listingUrl}
          hint="An https address."
          errors={errorsFor('listing_url')}
          onChange={(listingUrl) => {
            update({ listingUrl })
          }}
        />
      </section>

      <section className={sectionClass} aria-labelledby="job-salary">
        <h2 id="job-salary" className="text-lg font-semibold">
          Salary
        </h2>
        <div className="grid gap-4 sm:grid-cols-2">
          <TextField
            label="Minimum salary"
            type="number"
            min={0}
            step={0.01}
            value={form.salaryMinimum}
            errors={errorsFor('salary.minimum')}
            onChange={(salaryMinimum) => {
              update({ salaryMinimum })
            }}
          />
          <TextField
            label="Maximum salary"
            type="number"
            min={0}
            step={0.01}
            value={form.salaryMaximum}
            errors={errorsFor('salary.maximum')}
            onChange={(salaryMaximum) => {
              update({ salaryMaximum })
            }}
          />
          <TextField
            label="Currency"
            value={form.salaryCurrency}
            maxLength={3}
            hint="A three-letter code, such as GBP."
            errors={errorsFor('salary.currency')}
            onChange={(salaryCurrency) => {
              update({ salaryCurrency })
            }}
          />
          <SelectField
            label="Salary period"
            value={form.salaryPeriod}
            options={salaryPeriodOptions}
            labels={salaryPeriodFormLabels}
            errors={errorsFor('salary.period')}
            onChange={(salaryPeriod) => {
              update({ salaryPeriod })
            }}
          />
        </div>
      </section>

      <section className={sectionClass} aria-labelledby="job-dates">
        <h2 id="job-dates" className="text-lg font-semibold">
          Dates and description
        </h2>
        <div className="grid gap-4 sm:grid-cols-2">
          <TextField
            label="Posted on"
            type="date"
            value={form.postedOn}
            errors={errorsFor('posted_on')}
            onChange={(postedOn) => {
              update({ postedOn })
            }}
          />
          <TextField
            label="Closing date"
            type="date"
            value={form.expiresOn}
            errors={errorsFor('expires_on')}
            onChange={(expiresOn) => {
              update({ expiresOn })
            }}
          />
        </div>
        <TextAreaField
          label="Description"
          value={form.description}
          rows={8}
          errors={errorsFor('description')}
          onChange={(description) => {
            update({ description })
          }}
        />
      </section>

      <div className="flex gap-3">
        <Button type="submit" disabled={isSubmitting} variant="primary">
          {isSubmitting ? 'Saving…' : submitLabel}
        </Button>
        <Button onClick={onCancel} disabled={isSubmitting}>
          Cancel
        </Button>
      </div>
    </form>
  )
}
