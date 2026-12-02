import { useState, type SubmitEvent } from 'react'
import type { ValidationErrors } from '../../../shared/api/validationErrors'
import { Button } from '../../../shared/components/Button'
import { CheckboxGroup, TextField } from '../../../shared/components/FormFields'
import {
  contractTypeLabels,
  contractTypes,
  workingHoursLabels,
  workingHoursOptions,
} from '../../../shared/employment/employmentTerms'
import type { JobSearchRequestDto } from '../dtos/JobDto'
import { formToRequest, type JobSearchFormState } from '../mappers/jobSearchMapper'

interface JobSearchFormProps {
  initial: JobSearchFormState
  errors: ValidationErrors
  isSearching: boolean
  retryInSeconds: number
  onSearch: (request: JobSearchRequestDto) => void
}

export function JobSearchForm({
  initial,
  errors,
  isSearching,
  retryInSeconds,
  onSearch,
}: JobSearchFormProps) {
  const [form, setForm] = useState(initial)
  const [isCriteriaMissing, setIsCriteriaMissing] = useState(false)
  const update = (changes: Partial<JobSearchFormState>) => {
    setForm((current) => ({ ...current, ...changes }))
  }

  const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault()
    const request = formToRequest(form)
    if (request.keywords === undefined && request.location === undefined) {
      setIsCriteriaMissing(true)
      return
    }
    setIsCriteriaMissing(false)
    onSearch(request)
  }

  return (
    <form
      onSubmit={handleSubmit}
      aria-label="Job search"
      className="grid gap-4 rounded border border-slate-200 p-4"
      noValidate
    >
      <div className="grid gap-4 sm:grid-cols-2">
        <TextField
          label="Keywords"
          value={form.keywords}
          onChange={(keywords) => {
            update({ keywords })
          }}
          errors={errors.keywords}
          maxLength={200}
        />
        <TextField
          label="Location"
          value={form.location}
          onChange={(location) => {
            update({ location })
          }}
          errors={errors.location}
          maxLength={100}
        />
        <TextField
          label="Distance (miles)"
          type="number"
          min={0}
          max={100}
          step={1}
          value={form.distanceMiles}
          onChange={(distanceMiles) => {
            update({ distanceMiles })
          }}
          errors={errors.distance_miles}
          hint="Used with a location."
        />
        <div className="grid grid-cols-2 gap-4">
          <TextField
            label="Minimum salary"
            type="number"
            min={0}
            step={0.01}
            value={form.salaryMin}
            onChange={(salaryMin) => {
              update({ salaryMin })
            }}
            errors={errors.salary_min}
          />
          <TextField
            label="Maximum salary"
            type="number"
            min={0}
            step={0.01}
            value={form.salaryMax}
            onChange={(salaryMax) => {
              update({ salaryMax })
            }}
            errors={errors.salary_max}
          />
        </div>
      </div>
      <div className="flex flex-wrap gap-8">
        <CheckboxGroup
          legend="Contract type"
          options={contractTypes}
          labels={contractTypeLabels}
          orientation="vertical"
          selected={form.contractTypes}
          onChange={(selected) => {
            update({ contractTypes: selected })
          }}
        />
        <CheckboxGroup
          legend="Working hours"
          options={workingHoursOptions}
          labels={workingHoursLabels}
          orientation="vertical"
          selected={form.workingHours}
          onChange={(selected) => {
            update({ workingHours: selected })
          }}
        />
      </div>
      {isCriteriaMissing && (
        <p role="alert" className="text-sm text-red-700">
          Enter keywords or a location to search.
        </p>
      )}
      <Button
        type="submit"
        variant="primary"
        disabled={isSearching || retryInSeconds > 0}
        className="justify-self-start"
      >
        {retryInSeconds > 0 ? `Search again in ${String(retryInSeconds)} s` : 'Search jobs'}
      </Button>
    </form>
  )
}
